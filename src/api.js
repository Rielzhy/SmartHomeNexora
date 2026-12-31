import * as sb from './supabase.js';
import { notifyUserTelegram, resolveBotToken } from './telegram.js';
import { store } from './store.js';

const ACCESS_COOKIE = 'sha_access';
const REFRESH_COOKIE = 'sha_refresh';
const ONLINE_MS = 45_000;

function sendJson(res, status, data, extraHeaders = {}) {
  const body = JSON.stringify(data);
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Cache-Control': 'no-store',
    ...extraHeaders
  });
  res.end(body);
}

function parseCookies(req) {
  const header = req.headers.cookie || '';
  const out = {};
  for (const part of header.split(';')) {
    const idx = part.indexOf('=');
    if (idx === -1) continue;
    const k = part.slice(0, idx).trim();
    const v = part.slice(idx + 1).trim();
    out[k] = decodeURIComponent(v);
  }
  return out;
}

function readBody(req, maxBytes = 1_048_576) {
  return new Promise((resolve, reject) => {
    let size = 0;
    const chunks = [];
    req.on('data', chunk => {
      size += chunk.length;
      if (size > maxBytes) {
        reject(new Error('Payload terlalu besar'));
        req.destroy();
        return;
      }
      chunks.push(chunk);
    });
    req.on('end', () => {
      const raw = Buffer.concat(chunks).toString('utf8').trim();
      if (!raw) return resolve({});
      try {
        resolve(JSON.parse(raw));
      } catch {
        reject(new Error('Format JSON tidak valid'));
      }
    });
    req.on('error', reject);
  });
}

function authCookies(accessToken, refreshToken, maxAge = 7 * 24 * 3600, secure = false) {
  const flags = `Path=/; HttpOnly; SameSite=Lax; Max-Age=${maxAge}${secure ? '; Secure' : ''}`;
  return [
    `${ACCESS_COOKIE}=${encodeURIComponent(accessToken || '')}; ${flags}`,
    `${REFRESH_COOKIE}=${encodeURIComponent(refreshToken || '')}; ${flags}`
  ];
}

const isHttps = req => String(req.headers['x-forwarded-proto'] || '').startsWith('https');

function sanitizeUser(profile) {
  if (!profile) return null;
  return {
    id: profile.id,
    name: profile.name,
    email: profile.email,
    phone: profile.phone || '',
    telegram_chat_id: profile.telegram_chat_id || '',
    has_custom_bot_token: Boolean((profile.telegram_bot_token || '').trim()),
    telegram_enabled: Boolean(profile.telegram_enabled),
    esp_ip: profile.esp_ip || '',
    temp_limit: Number(profile.temp_limit ?? 45),
    dist_limit: Number(profile.dist_limit ?? 30),
    motion_armed: Boolean(profile.motion_armed),
    theme: profile.theme || 'terang',
    sound_enabled: Boolean(profile.sound_enabled),
    notif_enabled: Boolean(profile.notif_enabled),
    created_at: profile.created_at
  };
}

async function ensureProfile(authUser, accessToken, fallbackMeta = {}) {
  const rows = await sb.restSelect('sha_profiles', `id=eq.${encodeURIComponent(authUser.id)}&select=*`, accessToken);
  if (Array.isArray(rows) && rows.length > 0) {
    return rows[0];
  }
  const meta = authUser.user_metadata || {};
  const newProfile = {
    id: authUser.id,
    name: fallbackMeta.name || meta.name || authUser.email.split('@')[0],
    email: authUser.email,
    phone: fallbackMeta.phone ?? meta.phone ?? '',
    telegram_chat_id: fallbackMeta.telegram_chat_id ?? meta.telegram_chat_id ?? ''
  };
  const inserted = await sb.restInsert('sha_profiles', newProfile, accessToken);
  return Array.isArray(inserted) ? inserted[0] : newProfile;
}

async function getSessionContext(req) {
  const cookies = parseCookies(req);
  let accessToken = cookies[ACCESS_COOKIE];
  const refreshToken = cookies[REFRESH_COOKIE];
  let refreshedCookies = null;

  if (!accessToken && !refreshToken) return null;

  let authUser = null;
  if (accessToken) {
    try {
      authUser = await sb.getAuthUser(accessToken);
    } catch {
      authUser = null;
    }
  }

  if (!authUser && refreshToken) {
    try {
      const refreshed = await sb.refreshSession(refreshToken);
      if (refreshed?.access_token && refreshed?.user) {
        accessToken = refreshed.access_token;
        authUser = refreshed.user;
        refreshedCookies = authCookies(refreshed.access_token, refreshed.refresh_token, undefined, isHttps(req));
      }
    } catch {
      return null;
    }
  }

  if (!authUser) return null;
  const profile = await ensureProfile(authUser, accessToken);
  return { authUser, profile, accessToken, refreshedCookies };
}

export async function handleApi(req, res, urlObj) {
  const { pathname, searchParams } = urlObj;
  const method = req.method.toUpperCase();

  // Healthcheck for cloud hosting (Render / Railway / Koyeb)
  if (method === 'GET' && pathname === '/api/health') {
    return sendJson(res, 200, { ok: true, uptime: process.uptime() });
  }

  // Cloud ESP32/ESP8266 Ingest (ESP pushes sensor JSON here when app is hosted online)
  if (method === 'POST' && pathname === '/api/esp/ingest') {
    const expectedKey = (process.env.ESP_INGEST_KEY || '').trim();
    const providedKey = String(req.headers['x-esp-key'] || searchParams.get('key') || '').trim();
    if (!expectedKey) {
      return sendJson(res, 503, { error: 'ESP_INGEST_KEY belum diisi di environment variables' });
    }
    if (providedKey !== expectedKey) {
      return sendJson(res, 401, { error: 'ESP key tidak valid' });
    }
    const body = await readBody(req);
    const reading = {
      suhu: typeof body.suhu === 'number' ? body.suhu : null,
      lembap: typeof body.lembap === 'number' ? body.lembap : null,
      jarak: typeof body.jarak === 'number' ? body.jarak : 999,
      api: Boolean(body.api),
      gerak: Boolean(body.gerak),
      alarm: Boolean(body.alarm),
      diam: Boolean(body.diam),
      batas_suhu: typeof body.batas_suhu === 'number' ? body.batas_suhu : 45,
      batas_jarak: typeof body.batas_jarak === 'number' ? body.batas_jarak : 30,
      siaga: body.siaga !== false,
      rssi: typeof body.rssi === 'number' ? body.rssi : -60,
      ip: String(body.ip || 'cloud'),
      uptime: typeof body.uptime === 'number' ? body.uptime : 0,
      receivedAt: new Date().toISOString()
    };
    await store.set('reading', reading);

    // Balasan berisi perintah dari dashboard untuk diambil ESP.
    const cmd = (await store.get('command')) || {};
    const limits = await store.get('limits');
    const fresh = t => (t && Date.now() - t < 60_000 ? 1 : 0);
    if (cmd.diam || cmd.tes) await store.set('command', {});
    return sendJson(res, 200, { ok: true, diam: fresh(cmd.diam), tes: fresh(cmd.tes), ...(limits || {}) });
  }

  // Public config
  if (method === 'GET' && pathname === '/api/config') {
    return sendJson(res, 200, {
      supportWhatsapp: (process.env.SUPPORT_WHATSAPP || '6281234567890').replace(/\D/g, ''),
      supportName: process.env.SUPPORT_NAME || 'Tim Bantuan Smart Home Alert',
      hasServerTelegramBot: Boolean((process.env.TELEGRAM_BOT_TOKEN || '').trim()),
      databaseProvider: 'Supabase (PostgreSQL)'
    });
  }

  // Auth: Register
  if (method === 'POST' && pathname === '/api/auth/register') {
    const body = await readBody(req);
    const name = String(body.name || '').trim();
    const email = String(body.email || '').trim().toLowerCase();
    const password = String(body.password || '');
    const phone = String(body.phone || '').trim();
    const telegramChatId = String(body.telegram_chat_id || '').trim();

    if (name.length < 2) return sendJson(res, 400, { error: 'Nama minimal 2 karakter' });
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return sendJson(res, 400, { error: 'Format email tidak valid' });
    if (password.length < 6) return sendJson(res, 400, { error: 'Kata sandi minimal 6 karakter' });

    let data;
    try {
      data = await sb.signUp(email, password, { name, phone, telegram_chat_id: telegramChatId });
    } catch (err) {
      const msg = String(err.message || '');
      if (msg.toLowerCase().includes('rate limit')) {
        return sendJson(res, 429, {
          error: 'Batas pengiriman email verifikasi Supabase tercapai. Matikan "Confirm email" di Supabase Dashboard (Authentication → Providers → Email) agar bisa daftar tanpa batas, atau gunakan Akun Demo.'
        });
      }
      return sendJson(res, err.status || 400, { error: msg || 'Gagal mendaftar' });
    }
    if (!data?.access_token || !data?.user) {
      return sendJson(res, 201, {
        requiresConfirmation: true,
        message: 'Pendaftaran berhasil! Silakan cek email untuk verifikasi lalu masuk.'
      });
    }

    const profile = await ensureProfile(data.user, data.access_token, {
      name,
      phone,
      telegram_chat_id: telegramChatId
    });

    return sendJson(res, 201, { user: sanitizeUser(profile) }, {
      'Set-Cookie': authCookies(data.access_token, data.refresh_token, undefined, isHttps(req))
    });
  }

  // Auth: Login
  if (method === 'POST' && pathname === '/api/auth/login') {
    const body = await readBody(req);
    const email = String(body.email || '').trim().toLowerCase();
    const password = String(body.password || '');

    let data;
    try {
      data = await sb.signIn(email, password);
    } catch (err) {
      return sendJson(res, 401, { error: err.message || 'Email atau kata sandi salah' });
    }

    const profile = await ensureProfile(data.user, data.access_token);
    return sendJson(res, 200, { user: sanitizeUser(profile) }, {
      'Set-Cookie': authCookies(data.access_token, data.refresh_token, undefined, isHttps(req))
    });
  }

  // Auth: Logout
  if (method === 'POST' && pathname === '/api/auth/logout') {
    const cookies = parseCookies(req);
    if (cookies[ACCESS_COOKIE]) {
      await sb.signOut(cookies[ACCESS_COOKIE]);
    }
    return sendJson(res, 200, { ok: true }, {
      'Set-Cookie': authCookies('', '', 0, isHttps(req))
    });
  }

  // Protected routes below
  const ctx = await getSessionContext(req);
  if (!ctx) {
    return sendJson(res, 401, { error: 'Silakan masuk terlebih dahulu' });
  }
  const { authUser, profile: user, accessToken, refreshedCookies } = ctx;
  if (refreshedCookies) res.setHeader('Set-Cookie', refreshedCookies);
  const owner = (process.env.ESP_OWNER_EMAIL || '').trim().toLowerCase();
  const isOwner = Boolean(owner) && String(authUser.email || '').toLowerCase() === owner;
  const extraHeaders = refreshedCookies ? { 'Set-Cookie': refreshedCookies } : {};

  // User Info: GET /api/me
  if (method === 'GET' && pathname === '/api/me') {
    return sendJson(res, 200, {
      user: sanitizeUser(user),
      botConfigured: Boolean(resolveBotToken(user))
    }, extraHeaders);
  }

  // User Info & Settings: PUT /api/me
  if (method === 'PUT' && pathname === '/api/me') {
    const body = await readBody(req);
    const patch = { updated_at: new Date().toISOString() };

    if (body.name !== undefined) {
      const name = String(body.name).trim();
      if (name.length < 2) return sendJson(res, 400, { error: 'Nama minimal 2 karakter' });
      patch.name = name;
    }
    if (body.phone !== undefined) patch.phone = String(body.phone).trim();
    if (body.telegram_chat_id !== undefined) patch.telegram_chat_id = String(body.telegram_chat_id).trim();
    if (body.telegram_bot_token !== undefined) patch.telegram_bot_token = String(body.telegram_bot_token).trim();
    if (body.telegram_enabled !== undefined) patch.telegram_enabled = Boolean(body.telegram_enabled);
    if (body.esp_ip !== undefined) patch.esp_ip = String(body.esp_ip).trim();
    if (body.temp_limit !== undefined) patch.temp_limit = Math.min(100, Math.max(20, Number(body.temp_limit) || 45));
    if (body.dist_limit !== undefined) patch.dist_limit = Math.min(400, Math.max(2, Number(body.dist_limit) || 30));
    if (body.motion_armed !== undefined) patch.motion_armed = Boolean(body.motion_armed);
    if (['terang', 'gelap', 'auto'].includes(body.theme)) patch.theme = body.theme;
    if (body.sound_enabled !== undefined) patch.sound_enabled = Boolean(body.sound_enabled);
    if (body.notif_enabled !== undefined) patch.notif_enabled = Boolean(body.notif_enabled);

    const updatedRows = await sb.restUpdate(
      'sha_profiles',
      `id=eq.${encodeURIComponent(user.id)}`,
      patch,
      accessToken
    );
    const updated = updatedRows[0] || { ...user, ...patch };
    return sendJson(res, 200, {
      user: sanitizeUser(updated),
      botConfigured: Boolean(resolveBotToken(updated))
    }, extraHeaders);
  }

  // Contacts CRUD
  if (method === 'GET' && pathname === '/api/contacts') {
    const contacts = await sb.restSelect('sha_contacts', 'order=id.desc&select=*', accessToken);
    return sendJson(res, 200, { contacts }, extraHeaders);
  }

  if (method === 'POST' && pathname === '/api/contacts') {
    const body = await readBody(req);
    const name = String(body.name || '').trim();
    const relation = String(body.relation || '').trim();
    const phone = String(body.phone || '').trim();
    const whatsapp_enabled = body.whatsapp_enabled !== false;
    if (!name || !phone) {
      return sendJson(res, 400, { error: 'Nama dan nomor telepon wajib diisi' });
    }
    const inserted = await sb.restInsert('sha_contacts', {
      user_id: user.id,
      name,
      relation,
      phone,
      whatsapp_enabled
    }, accessToken);
    return sendJson(res, 201, { contact: inserted[0] }, extraHeaders);
  }

  const contactMatch = pathname.match(/^\/api\/contacts\/(\d+)$/);
  if (contactMatch) {
    const cid = Number(contactMatch[1]);
    if (method === 'PUT') {
      const body = await readBody(req);
      const patch = {};
      if (body.name !== undefined) patch.name = String(body.name).trim();
      if (body.relation !== undefined) patch.relation = String(body.relation).trim();
      if (body.phone !== undefined) patch.phone = String(body.phone).trim();
      if (body.whatsapp_enabled !== undefined) patch.whatsapp_enabled = Boolean(body.whatsapp_enabled);
      const updated = await sb.restUpdate('sha_contacts', `id=eq.${cid}`, patch, accessToken);
      if (!updated.length) return sendJson(res, 404, { error: 'Kontak tidak ditemukan' });
      return sendJson(res, 200, { contact: updated[0] }, extraHeaders);
    }
    if (method === 'DELETE') {
      const deleted = await sb.restDelete('sha_contacts', `id=eq.${cid}`, accessToken);
      if (!deleted.length) return sendJson(res, 404, { error: 'Kontak tidak ditemukan' });
      return sendJson(res, 200, { ok: true }, extraHeaders);
    }
  }

  // Alerts History
  if (method === 'GET' && pathname === '/api/alerts') {
    const statusFilter = searchParams.get('status') || '';
    const limit = Math.min(500, Math.max(1, Number(searchParams.get('limit') || 200)));
    const q = `order=id.desc&limit=${limit}&select=*` + (statusFilter ? `&status=eq.${encodeURIComponent(statusFilter)}` : '');
    const rows = await sb.restSelect('sha_alerts', q, accessToken);
    return sendJson(res, 200, { alerts: rows }, extraHeaders);
  }

  if (method === 'POST' && pathname === '/api/alerts') {
    const body = await readBody(req);
    const status = String(body.status || 'AMAN').trim().toUpperCase();
    const temperature = typeof body.temperature === 'number' && Number.isFinite(body.temperature) ? body.temperature : null;
    const humidity = typeof body.humidity === 'number' && Number.isFinite(body.humidity) ? body.humidity : null;
    const distance = typeof body.distance === 'number' && Number.isFinite(body.distance) ? body.distance : null;
    const source = String(body.source || 'esp').slice(0, 20);
    const message = String(body.message || '').slice(0, 300);
    const isDanger = status === 'SUHU TINGGI' || status === 'GERAKAN';
    const resolved = !isDanger;

    const inserted = await sb.restInsert('sha_alerts', {
      user_id: user.id,
      status,
      temperature,
      humidity,
      distance,
      source,
      message,
      resolved
    }, accessToken);
    const alert = inserted[0];

    let telegramResult = null;
    if (isDanger && body.triggerTelegram !== false) {
      telegramResult = await notifyUserTelegram(user, status, {
        temperature,
        humidity,
        distance,
        source,
        message
      }, { accessToken });
    }

    return sendJson(res, 201, { alert, telegram: telegramResult }, extraHeaders);
  }

  const resolveMatch = pathname.match(/^\/api\/alerts\/(\d+)\/resolve$/);
  if (method === 'PATCH' && resolveMatch) {
    const aid = Number(resolveMatch[1]);
    const body = await readBody(req).catch(() => ({}));
    const updated = await sb.restUpdate(
      'sha_alerts',
      `id=eq.${aid}`,
      { resolved: true, resolved_at: new Date().toISOString() },
      accessToken
    );
    if (!updated.length) return sendJson(res, 404, { error: 'Riwayat tidak ditemukan' });

    const alert = updated[0];
    let telegramResult = null;
    if (body.notifyTelegram) {
      telegramResult = await notifyUserTelegram(user, 'RESOLVED', {
        temperature: body.temperature ?? alert.temperature,
        source: alert.source
      }, { force: true, accessToken });
    }
    return sendJson(res, 200, { alert, telegram: telegramResult }, extraHeaders);
  }

  if (method === 'DELETE' && pathname === '/api/alerts') {
    await sb.restDelete('sha_alerts', `user_id=eq.${encodeURIComponent(user.id)}`, accessToken);
    return sendJson(res, 200, { ok: true }, extraHeaders);
  }

  if (method === 'GET' && pathname === '/api/alerts/export') {
    const rows = await sb.restSelect('sha_alerts', 'order=id.desc&limit=500&select=created_at,status,temperature,humidity,distance,source,message,resolved', accessToken);
    const header = ['waktu', 'status', 'suhu_c', 'kelembapan_pct', 'jarak_cm', 'sumber', 'keterangan', 'selesai'];
    const csvLines = [
      header.join(','),
      ...rows.map(r => [
        r.created_at,
        r.status,
        r.temperature ?? '',
        r.humidity ?? '',
        r.distance ?? '',
        r.source,
        `"${String(r.message || '').replace(/"/g, '""')}"`,
        r.resolved ? 'Ya' : 'Belum'
      ].join(','))
    ];
    res.writeHead(200, {
      'Content-Type': 'text/csv; charset=utf-8',
      'Content-Disposition': 'attachment; filename="riwayat-smart-home-alert.csv"',
      ...extraHeaders
    });
    return res.end(csvLines.join('\n'));
  }

  // Telegram test & logs
  if (method === 'POST' && pathname === '/api/telegram/test') {
    const result = await notifyUserTelegram(user, 'TEST', {}, { force: true, accessToken });
    if (result.skipped) {
      return sendJson(res, 400, { ok: false, error: result.reason }, extraHeaders);
    }
    if (!result.ok) {
      return sendJson(res, 502, { ok: false, error: `Gagal mengirim ke Telegram: ${result.error}` }, extraHeaders);
    }
    return sendJson(res, 200, { ok: true, message: 'Pesan tes berhasil dikirim ke Telegram!' }, extraHeaders);
  }

  if (method === 'GET' && pathname === '/api/telegram/logs') {
    const logs = await sb.restSelect('sha_telegram_logs', 'order=id.desc&limit=20&select=*', accessToken);
    return sendJson(res, 200, { logs }, extraHeaders);
  }

  // Data & perintah perangkat (hanya pemilik alat)
  if (pathname === '/api/esp/latest' || pathname === '/api/esp/command') {
    if (!isOwner) {
      return sendJson(res, 403, { error: 'Akun ini bukan pemilik alat. Isi ESP_OWNER_EMAIL dengan email akunmu di Netlify.' });
    }
    const reading = await store.get('reading');
    const online = reading && Date.now() - Date.parse(reading.receivedAt) < ONLINE_MS;

    if (method === 'GET' && pathname === '/api/esp/latest') {
      if (!online) return sendJson(res, 503, { error: 'ESP belum mengirim data. Cek daya, Wi-Fi, CLOUD_URL, dan CLOUD_KEY.' });
      return sendJson(res, 200, reading);
    }

    if (method === 'POST' && pathname === '/api/esp/command') {
      const body = await readBody(req);
      if (body.action === 'set') {
        await store.set('limits', {
          batas_suhu: Math.min(100, Math.max(20, Number(body.suhu) || 45)),
          batas_jarak: Math.min(400, Math.max(2, Number(body.jarak) || 30)),
          siaga: body.siaga ? 1 : 0
        });
        return sendJson(res, 200, { ok: true });
      }
      if (body.action !== 'diam' && body.action !== 'tes') return sendJson(res, 400, { error: 'Perintah tidak dikenal' });
      if (!online) return sendJson(res, 503, { error: 'ESP sedang tidak online' });
      const cmd = (await store.get('command')) || {};
      await store.set('command', { ...cmd, [body.action]: Date.now() });
      return sendJson(res, 200, { ok: true });
    }
  }

  // Proxy ke IP lokal: hanya untuk server.js di komputer yang satu Wi-Fi dengan ESP
  if (method === 'GET' && pathname === '/api/esp/proxy') {
    if (!process.env.ALLOW_LOCAL_PROXY) {
      return sendJson(res, 400, { error: 'Website online tidak bisa mengakses IP lokal. Ketik: cloud' });
    }
    const ip = String(searchParams.get('ip') || '').trim().replace(/^https?:\/\//i, '').replace(/\/.*$/, '');
    const espPath = String(searchParams.get('path') || '/data');
    if (!/^[A-Za-z0-9.-]+(:\d{1,5})?$/.test(ip)) {
      return sendJson(res, 400, { error: 'Alamat IP ESP tidak valid' });
    }
    if (!/^\/(data|diam|tes|set(\?.*)?)$/.test(espPath)) {
      return sendJson(res, 400, { error: 'Endpoint ESP tidak diizinkan' });
    }
    try {
      const espRes = await fetch(`http://${ip}${espPath}`, {
        cache: 'no-store',
        signal: AbortSignal.timeout(5000)
      });
      if (!espRes.ok) throw new Error(`HTTP ${espRes.status}`);
      const json = await espRes.json();
      return sendJson(res, 200, json, extraHeaders);
    } catch (err) {
      return sendJson(res, 502, { error: `Tidak dapat menghubungi ESP (${ip}): ${err.message}` });
    }
  }

  return sendJson(res, 404, { error: 'Endpoint API tidak ditemukan' });
}

