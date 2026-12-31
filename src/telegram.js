import { restInsert, restSelect } from './supabase.js';

// Jeda dicek lewat tabel log, karena serverless function tidak menyimpan memori.
const COOLDOWN_MS = 60_000;

export function resolveBotToken() {
  return (process.env.TELEGRAM_BOT_TOKEN || '').trim();
}

async function sendTelegramMessage(token, chatId, text) {
  const url = `https://api.telegram.org/bot${token}/sendMessage`;
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      chat_id: chatId,
      text,
      parse_mode: 'HTML',
      disable_web_page_preview: true
    }),
    signal: AbortSignal.timeout(8000)
  });

  const data = await res.json().catch(() => ({}));
  if (!res.ok || !data.ok) {
    const desc = data.description || `HTTP ${res.status}`;
    throw new Error(desc);
  }
  return data;
}

async function logTelegram(userId, chatId, eventType, message, success, responseInfo, accessToken) {
  if (!accessToken) return;
  try {
    await restInsert('sha_telegram_logs', {
      user_id: userId,
      chat_id: chatId,
      event_type: eventType,
      message,
      success: Boolean(success),
      response_info: String(responseInfo || '').slice(0, 300)
    }, accessToken);
  } catch (err) {
    console.error('Gagal menyimpan log Telegram ke Supabase:', err.message);
  }
}

function escapeHtml(str) {
  return String(str || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function formatAlertText(user, payload) {
  const timeStr = new Date().toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' });
  const nama = user.name || 'Pengguna';
  const status = payload.status || 'PERINGATAN';
  const suhu = typeof payload.temperature === 'number' ? `${payload.temperature.toFixed(1)} °C` : '-';
  const lembap = typeof payload.humidity === 'number' ? `${Math.round(payload.humidity)}%` : '-';
  const jarak = typeof payload.distance === 'number' ? `${Math.round(payload.distance)} cm` : '-';
  const sumber = payload.source === 'demo' ? 'Simulasi / Demo' : 'Perangkat ESP';

  if (status === 'RESOLVED') {
    return [
      `<b>[AMAN] Smart Home Alert</b>`,
      `Halo <b>${escapeHtml(nama)}</b>, kondisi rumah telah ditandai <b>AMAN</b>.`,
      `• Suhu terkini: ${suhu}`,
      `• Waktu: ${timeStr}`,
      `• Sumber: ${sumber}`
    ].join('\n');
  }

  if (status === 'TEST') {
    return [
      `<b>[TES] Smart Home Alert</b>`,
      `Halo <b>${escapeHtml(nama)}</b>! Bot Telegram otomatis kamu sudah terhubung dengan benar.`,
      `• Waktu: ${timeStr}`,
      `• Notifikasi otomatis akan dikirim saat suhu tinggi atau gerakan mencurigakan terdeteksi.`
    ].join('\n');
  }

  const icon = status === 'SUHU TINGGI' ? '🔥' : '🚨';
  return [
    `${icon} <b>PERINGATAN: ${escapeHtml(status)}</b>`,
    `Halo <b>${escapeHtml(nama)}</b>, sensor mendeteksi kondisi berbahaya!`,
    `• Suhu: <b>${suhu}</b> (Batas: ${user.temp_limit ?? 45} °C)`,
    `• Kelembapan: ${lembap}`,
    `• Jarak sensor: <b>${jarak}</b> (Batas: ${user.dist_limit ?? 30} cm)`,
    `• Sumber: ${sumber}`,
    `• Waktu: ${timeStr}`,
    payload.message ? `• Keterangan: ${escapeHtml(payload.message)}` : '',
    `\nSegera periksa kondisi rumah atau hubungi kontak darurat.`
  ].filter(Boolean).join('\n');
}

export async function notifyUserTelegram(user, eventType, payload = {}, options = {}) {
  const force = Boolean(options.force);
  const accessToken = options.accessToken || '';
  if (!user) return { skipped: true, reason: 'User tidak ditemukan' };

  if (!force && !user.telegram_enabled) {
    return { skipped: true, reason: 'Notifikasi Telegram dinonaktifkan oleh user' };
  }

  const chatId = String(user.telegram_chat_id || '').trim();
  const token = resolveBotToken(user);

  if (!token) {
    return { skipped: true, reason: 'Token Bot Telegram belum diisi (server maupun profil user)' };
  }
  if (!chatId) {
    return { skipped: true, reason: 'Telegram Chat ID user belum diisi' };
  }

  if (!force && (eventType === 'SUHU TINGGI' || eventType === 'GERAKAN')) {
    const since = new Date(Date.now() - COOLDOWN_MS).toISOString();
    const recent = await restSelect('sha_telegram_logs',
      `event_type=eq.${encodeURIComponent(eventType)}&success=eq.true&created_at=gt.${encodeURIComponent(since)}&select=id&limit=1`,
      accessToken).catch(() => []);
    if (recent.length) {
      return { skipped: true, reason: 'Cooldown 60 detik aktif agar tidak spam' };
    }
  }

  const text = formatAlertText(user, { ...payload, status: eventType });
  try {
    const result = await sendTelegramMessage(token, chatId, text);
    await logTelegram(user.id, chatId, eventType, text, true, `message_id:${result.result?.message_id || 'ok'}`, accessToken);
    return { ok: true, chatId, messageId: result.result?.message_id };
  } catch (err) {
    await logTelegram(user.id, chatId, eventType, text, false, err.message, accessToken);
    return { ok: false, error: err.message };
  }
}

