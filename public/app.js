const $ = id => document.getElementById(id);

let currentUser = null;
let appConfig = { supportWhatsapp: '6281234567890', supportName: 'Tim Bantuan', hasServerTelegramBot: false };
let contacts = [];
let alerts = [];

let espIp = '';
let demoMode = false;
let simOffline = false;
const ROOMS = [['Dapur', 'Kitchen', 28], ['Ruang Tamu', 'Living Room', 26], ['Kamar', 'Bedroom', 25], ['Teras', 'Porch', 29], ['Garasi', 'Garage', 27], ['Lorong', 'Hallway', 26]];
let demoEvents = [['ev_active', '10:20'], ['ev_kitchen', '10:15'], ['ev_porch', '09:42']];
let simStep = 0;
let simDangerUntil = 0;
let simMuteUntil = 0;
let busy = false;
let lastCloudPoll = 0;
const isCloud = () => espIp.toLowerCase() === 'cloud';
let failCount = 0;
let lastStatusName = '';
let lastAlertId = null;
let lastRecordTime = 0;
let tempHistory = [];
let distHistory = [];
let latestSensor = null;
let currentPage = 'beranda';

let sessionStat = {
  AMAN: 0, WASPADA: 0, 'SUHU TINGGI': 0, GERAKAN: 0,
  alarmSuhu: 0, alarmGerak: 0, suhuSum: 0, suhuCount: 0, suhuMax: null, startedAt: null
};

let currentLang = localStorage.getItem('sha_lang') || 'id';

const I18N = {
  id: {
    auth_subtitle: 'Pantau keamanan rumah, bot Telegram otomatis & kontak darurat.',
    auth_login_tab: 'Masuk',
    auth_register_tab: 'Daftar',
    label_email: 'Email',
    label_password: 'Kata Sandi',
    ph_password: 'Minimal 6 karakter',
    btn_login: 'Masuk',
    label_full_name: 'Nama Lengkap',
    label_wa_optional: 'No. WhatsApp (opsional)',
    label_tg_optional: 'Telegram Chat ID (opsional)',
    ph_tg_chat_id: 'Contoh: 123456789 (dari @userinfobot)',
    btn_create_account: 'Buat Akun',
    auth_demo_prompt: 'Ingin langsung mencoba?',
    btn_demo_login: 'Masuk dengan Akun Demo (budi@mail.com)',
    nav_home: 'Beranda',
    nav_monitoring: 'Pemantauan',
    nav_alerts: 'Peringatan',
    nav_contacts: 'Kontak Darurat',
    nav_settings: 'Pengaturan',
    nav_help: 'Bantuan',
    mob_home: 'Beranda',
    mob_monitoring: 'Pantau',
    mob_alerts: 'Riwayat',
    mob_contacts: 'Kontak',
    mob_settings: 'Profil',
    hero_waiting: 'Menunggu data sensor',
    hero_wait_desc: 'Hubungkan ESP32/ESP8266 atau aktifkan Mode Demo untuk memantau rumah.',
    btn_demo_mode: 'Mode Demo',
    btn_sim_fire: 'Simulasi Bahaya',
    btn_mark_safe: 'Tandai Aman',
    hero_not_updated: 'Belum diperbarui',
    quick_contacts: 'Kontak',
    quick_sensors: 'Sensor',
    quick_history: 'Riwayat',
    esp_conn_title: 'Koneksi Perangkat ESP32 / ESP8266',
    ph_esp_ip: 'IP ESP, mis. 192.168.1.25 (atau ketik: cloud)',
    btn_connect: 'Hubungkan',
    btn_mute_60: 'Bisukan 60d',
    btn_test_buzzer: 'Tes Buzzer',
    recent_alerts_title: 'Peringatan Terbaru',
    btn_view_all: 'Lihat Semua',
    chart_temp_title: 'Grafik Suhu (60 detik)',
    chart_temp_limit: 'Garis putus-putus: batas alarm suhu',
    chart_dist_title: 'Grafik Jarak Sensor (60 detik)',
    chart_dist_limit: 'Garis putus-putus: batas alarm gerakan',
    score_title: 'Skor Keamanan Sesi Ini',
    score_no_data: 'Belum ada data sesi.',
    session_summary_title: 'Ringkasan Sesi',
    btn_reset_session: 'Mulai Sesi Baru',
    alerts_history_title: 'Riwayat Peringatan (Database Supabase)',
    filter_all: 'Semua Status',
    btn_export_csv: 'Unduh CSV',
    btn_clear_alerts: 'Hapus Semua',
    fire_dept_label: 'Pemadam Kebakaran Darurat',
    btn_call_113: 'Hubungi 113',
    contacts_title: 'Kontak Darurat Keluarga & Tetangga',
    btn_add_contact: '+ Tambah Kontak',
    contacts_desc: 'Klik tombol Chat WhatsApp untuk mengirim pesan darurat otomatis beserta status suhu rumah terkini.',
    profile_title: 'User Info & Profil Akun',
    btn_logout: 'Keluar',
    label_wa_number: 'No. WhatsApp',
    btn_save_profile: 'Simpan Profil',
    tg_card_title: 'Bot Telegram Otomatis (Per User)',
    tg_card_desc: 'Setiap kali alarm SUHU TINGGI atau GERAKAN aktif, bot @EyeGuardian_nexora_bot otomatis mengirim pesan ke Telegram kamu. Buka @EyeGuardian_nexora_bot lalu klik Start, dan cek Chat ID kamu lewat @userinfobot.',
    label_tg_enabled: 'Aktifkan pesan otomatis Telegram',
    label_tg_chat_id: 'Telegram Chat ID',
    btn_save_tg: 'Simpan Pengaturan Telegram',
    btn_test_tg: 'Tes Kirim Telegram',
    tg_logs_title: 'Log Pengiriman Telegram Terakhir',
    tg_logs_empty: 'Belum ada log pengiriman.',
    settings_prefs_title: 'Batas Alarm & Preferensi Aplikasi',
    label_temp_limit: 'Batas suhu tinggi (°C)',
    label_dist_limit: 'Batas jarak gerakan (cm)',
    label_motion_armed: 'Deteksi gerakan aktif',
    label_theme: 'Tema Tampilan',
    theme_light: 'Terang',
    theme_dark: 'Gelap',
    theme_auto: 'Ikuti Perangkat',
    label_lang: 'Bahasa / Language',
    label_sound: 'Bunyi alarm di web',
    label_notif: 'Notifikasi browser',
    btn_save_settings: 'Simpan Pengaturan',
    btn_open_help: 'Pusat Bantuan (WhatsApp)',
    help_wa_title: 'Kontak Bantuan via WhatsApp',
    help_wa_desc: 'Butuh bantuan pemasangan ESP32/ESP8266, pengaturan Bot Telegram, atau kendala aplikasi? Hubungi tim bantuan langsung via WhatsApp.',
    label_help_topic: 'Pilih Topik Bantuan',
    topic_esp: 'Setup Perangkat ESP32 / ESP8266',
    topic_tg: 'Konfigurasi Bot Telegram Otomatis',
    topic_app: 'Kendala Aplikasi Web',
    topic_other: 'Pertanyaan Lainnya',
    label_help_note: 'Catatan Tambahan (opsional)',
    ph_help_note: 'Contoh: Sensor suhu tidak terbaca',
    btn_wa_support: 'Chat Bantuan WhatsApp Sekarang',
    wiring_title: 'Panduan Kabel & Setup ESP32 / ESP8266',
    wiring_echo: 'HC-SR04 ECHO (pembagi tegangan 1k+2k)',
    wiring_buzzer: 'Buzzer Aktif',
    dlg_add_contact_title: 'Tambah Kontak Darurat',
    label_contact_name: 'Nama Kontak',
    label_contact_relation: 'Hubungan',
    ph_contact_relation: 'Contoh: Ibu / Tetangga / Keamanan',
    label_contact_phone: 'Nomor WhatsApp / Telepon',
    btn_save_contact: 'Simpan Kontak',
    btn_call_fire: 'Hubungi Pemadam Kebakaran (113)',
    btn_send_wa_emergency: 'Kirim Pesan Darurat WhatsApp',
    btn_mark_safe_full: 'Tandai Kondisi Aman',
    // Dynamic strings
    conn_none: 'Belum terhubung',
    conn_connecting: 'Menghubungkan...',
    conn_demo: 'Mode Demo Aktif',
    conn_cloud: 'Terhubung (Cloud ESP)',
    conn_ok: 'Terhubung',
    conn_lost: 'Terputus',
    hello: 'Halo',
    joined: 'Terdaftar',
    tg_active: 'Telegram: Aktif',
    tg_not_ready: 'Telegram: Belum siap',
    tg_badge_ok: 'Terhubung',
    tg_badge_warn: 'Belum lengkap',
    house_safe: '✓ Rumahmu aman',
    updated_at: 'Diperbarui',
    no_alerts_yet: 'Belum ada riwayat peringatan.',
    no_contacts_yet: 'Belum ada kontak darurat. Tambahkan kontak keluarga atau tetangga.',
    chat_wa: 'Chat WhatsApp',
    delete_btn: 'Hapus',
    sent_ok: 'Terkirim',
    sent_fail: 'Gagal'
  },
  en: {
    auth_subtitle: 'Monitor home safety, automated Telegram alerts & emergency contacts.',
    auth_login_tab: 'Sign In',
    auth_register_tab: 'Sign Up',
    label_email: 'Email',
    label_password: 'Password',
    ph_password: 'At least 6 characters',
    btn_login: 'Sign In',
    label_full_name: 'Full Name',
    label_wa_optional: 'WhatsApp Number (optional)',
    label_tg_optional: 'Telegram Chat ID (optional)',
    ph_tg_chat_id: 'Example: 123456789 (from @userinfobot)',
    btn_create_account: 'Create Account',
    auth_demo_prompt: 'Want to try it right away?',
    btn_demo_login: 'Sign In with Demo Account (budi@mail.com)',
    nav_home: 'Home',
    nav_monitoring: 'Monitoring',
    nav_alerts: 'Alerts',
    nav_contacts: 'Emergency Contacts',
    nav_settings: 'Settings',
    nav_help: 'Help',
    mob_home: 'Home',
    mob_monitoring: 'Monitor',
    mob_alerts: 'History',
    mob_contacts: 'Contacts',
    mob_settings: 'Profile',
    hero_waiting: 'Waiting for sensor data',
    hero_wait_desc: 'Connect your ESP32/ESP8266 device or enable Demo Mode to start monitoring.',
    btn_demo_mode: 'Demo Mode',
    btn_sim_fire: 'Simulate Danger',
    btn_mark_safe: 'Mark as Safe',
    hero_not_updated: 'Not updated yet',
    quick_contacts: 'Contacts',
    quick_sensors: 'Sensors',
    quick_history: 'History',
    esp_conn_title: 'ESP32 / ESP8266 Device Connection',
    ph_esp_ip: 'ESP IP, e.g. 192.168.1.25 (or type: cloud)',
    btn_connect: 'Connect',
    btn_mute_60: 'Mute 60s',
    btn_test_buzzer: 'Test Buzzer',
    recent_alerts_title: 'Recent Alerts',
    btn_view_all: 'View All',
    chart_temp_title: 'Temperature Chart (60 seconds)',
    chart_temp_limit: 'Dashed line: high temperature threshold',
    chart_dist_title: 'Distance Sensor Chart (60 seconds)',
    chart_dist_limit: 'Dashed line: motion detection threshold',
    score_title: 'Current Session Safety Score',
    score_no_data: 'No session data yet.',
    session_summary_title: 'Session Summary',
    btn_reset_session: 'Start New Session',
    alerts_history_title: 'Alert History (Supabase Database)',
    filter_all: 'All Statuses',
    btn_export_csv: 'Download CSV',
    btn_clear_alerts: 'Clear All',
    fire_dept_label: 'Emergency Fire Department',
    btn_call_113: 'Call 113',
    contacts_title: 'Family & Neighbor Emergency Contacts',
    btn_add_contact: '+ Add Contact',
    contacts_desc: 'Click WhatsApp Chat to send an automatic emergency message with the latest home temperature status.',
    profile_title: 'User Info & Account Profile',
    btn_logout: 'Sign Out',
    label_wa_number: 'WhatsApp Number',
    btn_save_profile: 'Save Profile',
    tg_card_title: 'Automated Telegram Bot (Per User)',
    tg_card_desc: 'Whenever a HIGH TEMPERATURE or MOTION alarm triggers, @EyeGuardian_nexora_bot automatically sends a message to your Telegram. Open @EyeGuardian_nexora_bot, tap Start, and get your Chat ID from @userinfobot.',
    label_tg_enabled: 'Enable automatic Telegram alerts',
    label_tg_chat_id: 'Telegram Chat ID',
    btn_save_tg: 'Save Telegram Settings',
    btn_test_tg: 'Send Test Telegram',
    tg_logs_title: 'Recent Telegram Delivery Logs',
    tg_logs_empty: 'No Telegram delivery logs yet.',
    settings_prefs_title: 'Alarm Thresholds & App Preferences',
    label_temp_limit: 'High temperature limit (°C)',
    label_dist_limit: 'Motion distance limit (cm)',
    label_motion_armed: 'Motion detection enabled',
    label_theme: 'Appearance Theme',
    theme_light: 'Light',
    theme_dark: 'Dark',
    theme_auto: 'Follow Device',
    label_lang: 'Language / Bahasa',
    label_sound: 'Play alarm sound in web app',
    label_notif: 'Browser notifications',
    btn_save_settings: 'Save Settings',
    btn_open_help: 'Help Center (WhatsApp)',
    help_wa_title: 'WhatsApp Support Contact',
    help_wa_desc: 'Need help setting up your ESP32/ESP8266, configuring the Telegram Bot, or troubleshooting the app? Message our support team directly on WhatsApp.',
    label_help_topic: 'Select Support Topic',
    topic_esp: 'ESP32 / ESP8266 Device Setup',
    topic_tg: 'Automated Telegram Bot Configuration',
    topic_app: 'Web Application Troubleshooting',
    topic_other: 'Other Questions',
    label_help_note: 'Additional Notes (optional)',
    ph_help_note: 'Example: Temperature sensor is not reading',
    btn_wa_support: 'Chat Support on WhatsApp',
    wiring_title: 'ESP32 / ESP8266 Wiring & Setup Guide',
    wiring_echo: 'HC-SR04 ECHO (1k+2k voltage divider)',
    wiring_buzzer: 'Active Buzzer',
    dlg_add_contact_title: 'Add Emergency Contact',
    label_contact_name: 'Contact Name',
    label_contact_relation: 'Relationship',
    ph_contact_relation: 'Example: Mother / Neighbor / Security',
    label_contact_phone: 'WhatsApp / Phone Number',
    btn_save_contact: 'Save Contact',
    btn_call_fire: 'Call Fire Department (113)',
    btn_send_wa_emergency: 'Send Emergency WhatsApp Message',
    btn_mark_safe_full: 'Mark Condition as Safe',
    // Dynamic strings
    conn_none: 'Not connected',
    conn_connecting: 'Connecting...',
    conn_demo: 'Demo Mode Active',
    conn_cloud: 'Connected (Cloud ESP)',
    conn_ok: 'Connected',
    conn_lost: 'Disconnected',
    hello: 'Hello',
    joined: 'Joined',
    tg_active: 'Telegram: Active',
    tg_not_ready: 'Telegram: Incomplete',
    tg_badge_ok: 'Connected',
    tg_badge_warn: 'Incomplete',
    house_safe: '✓ Your home is safe',
    updated_at: 'Updated',
    no_alerts_yet: 'No alert history yet.',
    no_contacts_yet: 'No emergency contacts yet. Add family or neighbor contacts.',
    chat_wa: 'WhatsApp Chat',
    delete_btn: 'Delete',
    sent_ok: 'Sent',
    sent_fail: 'Failed'
  }
};

Object.assign(I18N.id, {
  sim_title: 'Simulasi sensor', sim_fire: 'Kebakaran', sim_offline: 'Offline', sim_normal: 'Normal',
  more_detail: 'Detail sensor dan grafik', mode_light: 'Mode terang', mode_dark: 'Mode gelap',
  status_safe: 'AMAN', status_warning: 'WASPADA', status_high_temp: 'SUHU TINGGI', status_motion: 'GERAKAN', status_test: 'TES', status_resolved: 'SELESAI',
  ev_active: 'Semua sensor aktif', ev_kitchen: 'Suhu Dapur normal · 28°C', ev_porch: 'Gerakan terdeteksi di Teras', ev_fire: 'Suhu tinggi di Dapur', ev_offline: 'Sensor terputus',
  sensor_offline: '⚠ Sensor offline', demo_hint: 'Menjalankan data simulasi. Tekan "Kebakaran" di Beranda untuk menguji alarm dan bot Telegram.'
});
Object.assign(I18N.en, {
  sim_title: 'Sensor simulation', sim_fire: 'Fire', sim_offline: 'Offline', sim_normal: 'Normal',
  more_detail: 'Sensor details and charts', mode_light: 'Light mode', mode_dark: 'Dark mode',
  status_safe: 'SAFE', status_warning: 'WARNING', status_high_temp: 'HIGH TEMPERATURE', status_motion: 'MOTION', status_test: 'TEST', status_resolved: 'RESOLVED',
  ev_active: 'All sensors active', ev_kitchen: 'Kitchen temperature normal · 28°C', ev_porch: 'Motion detected on the porch', ev_fire: 'High temperature in the kitchen', ev_offline: 'Sensors disconnected',
  sensor_offline: '⚠ Sensors offline', demo_hint: 'Running simulated data. Press "Fire" on Home to test the alarm and Telegram bot.'
});

const STATUS_KEYS = { AMAN: 'status_safe', WASPADA: 'status_warning', 'SUHU TINGGI': 'status_high_temp', GERAKAN: 'status_motion', TEST: 'status_test', RESOLVED: 'status_resolved' };
const statusLabel = s => STATUS_KEYS[s] ? t(STATUS_KEYS[s]) : s;

// Pesan di database tersimpan dalam bahasa saat kejadian, jadi disusun ulang sesuai bahasa aktif.
function alertMessage(a) {
  const en = currentLang === 'en';
  const temp = a.temperature != null ? `${Number(a.temperature).toFixed(1)} °C` : null;
  if (a.status === 'AMAN') return en ? 'All sensors active · Temperature normal and no motion detected.' : 'Semua sensor aktif · Suhu normal dan tidak ada gerakan.';
  if (a.status === 'SUHU TINGGI' && temp) return en ? `Temperature ${temp} exceeded the limit!` : `Suhu ${temp} melewati batas!`;
  if (a.status === 'GERAKAN' && a.distance != null) return en ? `Motion detected at ${Math.round(a.distance)} cm!` : `Gerakan terdeteksi pada jarak ${Math.round(a.distance)} cm!`;
  if (a.status === 'WASPADA') return temp ? (en ? `Temperature ${temp} is approaching the limit.` : `Suhu ${temp} mendekati batas.`) : (en ? 'Temperature sensor is unreadable.' : 'Sensor suhu tidak terbaca.');
  return a.message || '-';
}

const PAGE_TITLES_MAP = {
  id: {
    beranda: 'Beranda',
    pemantauan: 'Pemantauan',
    peringatan: 'Riwayat Peringatan',
    kontak: 'Kontak Darurat',
    pengaturan: 'Pengaturan & User Info',
    bantuan: 'Pusat Bantuan'
  },
  en: {
    beranda: 'Home',
    pemantauan: 'Sensor Monitoring',
    peringatan: 'Alert History',
    kontak: 'Emergency Contacts',
    pengaturan: 'Settings & User Info',
    bantuan: 'Help Center'
  }
};

function t(key) {
  return I18N[currentLang]?.[key] || I18N.id[key] || key;
}

function applyLanguage(lang) {
  currentLang = lang === 'en' ? 'en' : 'id';
  localStorage.setItem('sha_lang', currentLang);
  document.documentElement.lang = currentLang;

  document.querySelectorAll('[data-i18n]').forEach(el => {
    const key = el.dataset.i18n;
    if (I18N[currentLang][key]) el.textContent = I18N[currentLang][key];
  });
  document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
    const key = el.dataset.i18nPlaceholder;
    if (I18N[currentLang][key]) el.placeholder = I18N[currentLang][key];
  });

  if ($('page-title')) $('page-title').textContent = PAGE_TITLES_MAP[currentLang][currentPage] || 'Smart Home Alert';
  if ($('set-lang')) $('set-lang').value = currentLang;

  applyTheme();
  if (currentUser) {
    if (demoMode) { $('esp-hint').textContent = t('demo_hint'); tickSensor(); }
    else renderRooms(latestSensor);
    syncUserUI();
    renderAlerts();
    renderContacts();
    renderSessionStats();
    loadTelegramLogs();
    if (latestSensor) processSensorData(latestSensor, demoMode ? 'demo' : 'esp', true);
    else setConnPill(demoMode ? t('conn_demo') : espIp ? t('conn_connecting') : t('conn_none'), demoMode ? 'ok' : '');
  }
}

// ---- Helpers ----
const fmt = n => typeof n === 'number' && isFinite(n) ? `${Number.isInteger(n) ? n : n.toFixed(1)}°C` : '--°C';
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const clock = d => d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':');

// Ruangan selain Dapur hanya punya data di mode simulasi (alat asli cuma 1 sensor).
function renderRooms(d, offline = false) {
  const en = currentLang === 'en';
  const rooms = ROOMS.map(([id, eng, sample], i) => {
    const has = !offline && (i === 0 ? typeof d?.suhu === 'number' : demoMode);
    const temp = has ? (i === 0 ? d.suhu : sample) : null;
    const danger = has && i === 0 && (d.api || d.gerak);
    const status = offline ? 'Offline' : !has ? (en ? 'No sensor' : 'Belum ada sensor') : danger ? (en ? 'Danger' : 'Bahaya') : (en ? 'Safe' : 'Aman');
    const link = offline ? 'Offline' : !has ? (en ? 'No sensor' : 'Belum ada sensor') : (en ? 'Connected' : 'Terhubung');
    return { name: en ? eng : id, temp, danger, status, link };
  });
  $('room-cards').innerHTML = rooms.map(r => `<div class="glass room${r.danger ? ' danger' : ''}"><div><span>${r.name}</span><strong>${fmt(r.temp)}</strong></div><small>${r.status}</small></div>`).join('');
  $('room-list').innerHTML = rooms.map(r => `<div class="glass room line${r.danger ? ' danger' : ''}"><div><b>${r.name}</b><small>${r.link}</small></div><strong>${fmt(r.temp)}</strong></div>`).join('');
  $('limit-note').textContent = `${en ? 'Alert limit' : 'Batas peringatan'} ${currentUser?.temp_limit ?? 45}°C`;
  $('sim-note').textContent = demoMode
    ? (en ? 'Sample data, not connected to a real device' : 'Data contoh, belum terhubung ke alat asli')
    : (en ? 'Using data from your ESP device' : 'Memakai data dari alat ESP');
}

function renderEvents() {
  const items = demoMode ? demoEvents.map(([key, time]) => [t(key), time]) : alerts.slice(0, 3).map(a => [alertMessage(a), formatDate(a.created_at)]);
  $('recent-alerts-list').innerHTML = items.slice(0, 3).map(([title, time]) => `<div class="glass event"><b>${esc(title)}</b><small>${esc(time)}</small></div>`).join('') || `<p class="mu">${t('no_alerts_yet')}</p>`;
}

function addDemoEvent(title) {
  demoEvents = [[title, clock(new Date())], ...demoEvents].slice(0, 3);
  renderEvents();
}
function showToast(msg) {
  const el = $('toast');
  el.textContent = msg;
  el.hidden = false;
  clearTimeout(showToast._t);
  showToast._t = setTimeout(() => { el.hidden = true; }, 3500);
}

async function api(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    throw new Error(data.error || `Error ${res.status}`);
  }
  return data;
}

function normalizeWaPhone(raw) {
  let digits = String(raw || '').replace(/\D/g, '');
  if (digits.startsWith('0')) digits = '62' + digits.slice(1);
  return digits;
}

function openWhatsApp(phone, text) {
  const waNum = normalizeWaPhone(phone);
  if (!waNum) {
    showToast(currentLang === 'en' ? 'Invalid WhatsApp number' : 'Nomor WhatsApp tidak valid');
    return;
  }
  const url = `https://wa.me/${waNum}?text=${encodeURIComponent(text)}`;
  window.open(url, '_blank', 'noopener,noreferrer');
}

function initials(name) {
  const parts = String(name || 'U').trim().split(/\s+/);
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || 'U';
}

function formatDate(iso) {
  if (!iso) return '-';
  const d = new Date(iso.endsWith('Z') || iso.includes('+') ? iso : iso + 'Z');
  return isNaN(d.getTime()) ? iso : d.toLocaleString(currentLang === 'en' ? 'en-US' : 'id-ID');
}

// ---- Theme & Audio/Notification ----
const sysDark = matchMedia('(prefers-color-scheme: dark)');
function applyTheme(themeVal) {
  if (themeVal) localStorage.setItem('sha_theme', themeVal);
  const v = localStorage.getItem('sha_theme') || 'terang';
  const dark = v === 'gelap' || (v === 'auto' && sysDark.matches);
  document.documentElement.classList.toggle('gelap', dark);
  $('set-theme').value = v;
  $('btn-mode').textContent = t(dark ? 'mode_light' : 'mode_dark');
}
sysDark.onchange = () => applyTheme();
$('btn-mode').onclick = () => applyTheme(document.documentElement.classList.contains('gelap') ? 'terang' : 'gelap');
$('set-theme').onchange = () => applyTheme($('set-theme').value);

$('set-lang').onchange = () => {
  applyLanguage($('set-lang').value);
};

let audioCtx = null;
function playBeep(force = false) {
  if (!force && !currentUser?.sound_enabled) return;
  try {
    audioCtx = audioCtx || new AudioContext();
    audioCtx.resume();
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    osc.frequency.value = 880;
    gain.gain.value = 0.15;
    osc.connect(gain).connect(audioCtx.destination);
    osc.start();
    osc.stop(audioCtx.currentTime + 0.35);
  } catch {}
}

async function sendBrowserNotif(title, body) {
  if (!currentUser?.notif_enabled || !('Notification' in window) || Notification.permission !== 'granted') return;
  try {
    const reg = await navigator.serviceWorker?.getRegistration();
    if (reg) reg.showNotification(title, { body, tag: 'sha' });
    else new Notification(title, { body, tag: 'sha' });
  } catch {}
}

// ---- Auth Flow ----
function setAuthTab(mode) {
  const isLogin = mode === 'login';
  $('tab-login').setAttribute('aria-selected', String(isLogin));
  $('tab-register').setAttribute('aria-selected', String(!isLogin));
  $('login-form').hidden = !isLogin;
  $('register-form').hidden = isLogin;
  $('auth-error').hidden = true;
}

$('tab-login').onclick = () => setAuthTab('login');
$('tab-register').onclick = () => setAuthTab('register');

function showAuthError(msg) {
  $('auth-error').textContent = msg;
  $('auth-error').hidden = false;
}

$('login-form').onsubmit = async e => {
  e.preventDefault();
  $('auth-error').hidden = true;
  try {
    const res = await api('/api/auth/login', {
      method: 'POST',
      body: JSON.stringify({
        email: $('login-email').value.trim(),
        password: $('login-password').value
      })
    });
    await enterApp(res.user);
  } catch (err) {
    showAuthError(err.message);
  }
};

$('register-form').onsubmit = async e => {
  e.preventDefault();
  $('auth-error').hidden = true;
  try {
    const res = await api('/api/auth/register', {
      method: 'POST',
      body: JSON.stringify({
        name: $('reg-name').value.trim(),
        email: $('reg-email').value.trim(),
        phone: $('reg-phone').value.trim(),
        telegram_chat_id: $('reg-tg').value.trim(),
        password: $('reg-password').value
      })
    });
    if (res.requiresConfirmation) {
      showToast(res.message);
      setAuthTab('login');
      return;
    }
    await enterApp(res.user);
    showToast(currentLang === 'en' ? 'Account created successfully!' : 'Akun berhasil dibuat!');
  } catch (err) {
    showAuthError(err.message);
  }
};

$('btn-demo-login').onclick = async () => {
  $('auth-error').hidden = true;
  try {
    const res = await api('/api/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email: 'budi@mail.com', password: 'demo1234' })
    });
    await enterApp(res.user);
    startDemoMode();
  } catch (err) {
    showAuthError(err.message);
  }
};

$('btn-logout').onclick = async () => {
  await api('/api/auth/logout', { method: 'POST' }).catch(() => {});
  currentUser = null;
  demoMode = false;
  espIp = '';
  $('app-shell').hidden = true;
  $('mobile-nav').hidden = true;
  $('auth-screen').hidden = false;
  applyTheme();
};

// ---- Enter App & Sync User Info ----
async function enterApp(user, botConfigured) {
  currentUser = user;
  $('auth-screen').hidden = true;
  $('app-shell').hidden = false;
  $('mobile-nav').hidden = false;

  syncUserUI(botConfigured);
  applyTheme();
  applyLanguage(currentLang);

  // Di website online (HTTPS) IP lokal tidak bisa diakses, pakai mode cloud.
  if (location.protocol === 'https:' && user.esp_ip) user.esp_ip = 'cloud';

  if (user.esp_ip) {
    $('esp-ip-input').value = user.esp_ip;
    espIp = user.esp_ip;
    setConnPill(t('conn_connecting'), '');
  } else {
    startDemoMode();
  }

  await Promise.all([loadContacts(), loadAlerts(), loadTelegramLogs()]);
  navigateTo('beranda');
}

function syncUserUI(botConfigured) {
  if (!currentUser) return;
  const init = initials(currentUser.name);
  $('side-avatar').textContent = init;
  $('side-name').textContent = currentUser.name;
  $('side-email').textContent = currentUser.email;
  $('hero-greeting').textContent = `${t('hello')}, ${currentUser.name}`;

  $('profile-avatar').textContent = init;
  $('profile-display-name').textContent = currentUser.name;
  $('profile-display-email').textContent = currentUser.email;
  $('profile-display-joined').textContent = `${t('joined')}: ${formatDate(currentUser.created_at)}`;

  $('prof-name').value = currentUser.name;
  $('prof-phone').value = currentUser.phone || '';

  $('tg-enabled').checked = Boolean(currentUser.telegram_enabled);
  $('tg-chat-id').value = currentUser.telegram_chat_id || '';

  const hasBot = botConfigured ?? appConfig.hasServerTelegramBot;
  const tgReady = currentUser.telegram_enabled && currentUser.telegram_chat_id && hasBot;
  $('tg-status-pill').textContent = tgReady ? t('tg_active') : t('tg_not_ready');
  $('tg-config-badge').textContent = tgReady ? t('tg_badge_ok') : t('tg_badge_warn');
  $('tg-config-badge').className = 'pill ' + (tgReady ? 'ok' : 'wn');

  $('set-temp-limit').value = currentUser.temp_limit ?? 45;
  $('set-dist-limit').value = currentUser.dist_limit ?? 30;
  $('set-motion-armed').checked = Boolean(currentUser.motion_armed);
  $('set-theme').value = localStorage.getItem('sha_theme') || 'terang';
  $('set-sound').checked = Boolean(currentUser.sound_enabled);
  $('set-notif').checked = Boolean(currentUser.notif_enabled);
}

// ---- Navigation ----
function navigateTo(page) {
  currentPage = page;
  document.body.dataset.page = page;
  document.querySelectorAll('[data-section]').forEach(sec => {
    sec.hidden = sec.dataset.section !== page;
  });
  document.querySelectorAll('[data-page]').forEach(btn => {
    btn.setAttribute('aria-current', btn.dataset.page === page ? 'page' : 'false');
  });
  $('page-title').textContent = PAGE_TITLES_MAP[currentLang][page] || 'Smart Home Alert';
  window.scrollTo(0, 0);
}

$('side-nav').onclick = e => {
  const btn = e.target.closest('[data-page]');
  if (btn) navigateTo(btn.dataset.page);
};
$('mobile-nav').onclick = e => {
  const btn = e.target.closest('[data-page]');
  if (btn) navigateTo(btn.dataset.page);
};
document.addEventListener('click', e => {
  const jump = e.target.closest('[data-jump]');
  if (jump) navigateTo(jump.dataset.jump);
});
$('btn-user-card').onclick = () => navigateTo('pengaturan');
$('btn-bell').onclick = () => navigateTo('peringatan');

// ---- Sensor & Demo Logic ----
function setConnPill(text, cls) {
  const pill = $('conn-pill');
  pill.textContent = text;
  pill.className = 'pill' + (cls ? ' ' + cls : '');
}

function resetSession() {
  sessionStat = {
    AMAN: 0, WASPADA: 0, 'SUHU TINGGI': 0, GERAKAN: 0,
    alarmSuhu: 0, alarmGerak: 0, suhuSum: 0, suhuCount: 0, suhuMax: null, startedAt: null
  };
  renderSessionStats();
}
$('btn-reset-session').onclick = resetSession;

function startDemoMode() {
  demoMode = true;
  simOffline = false;
  simDangerUntil = 0;
  espIp = '';
  tempHistory = [];
  distHistory = [];
  lastStatusName = '';
  resetSession();
  setConnPill(t('conn_demo'), 'ok');
  $('esp-hint').textContent = t('demo_hint');
  tickSensor();
  renderEvents();
}

$('btn-demo-mode').onclick = () => {
  if ($('dialog-fire').open) $('dialog-fire').close();
  startDemoMode();
  addDemoEvent('ev_active');
};

$('btn-sim-offline').onclick = () => {
  if (!demoMode) startDemoMode();
  simDangerUntil = 0;
  simOffline = true;
  lastStatusName = '';
  addDemoEvent('ev_offline');
  tickSensor();
};

$('btn-sim-fire').onclick = () => {
  if (!demoMode) startDemoMode();
  simOffline = false;
  simMuteUntil = 0;
  addDemoEvent('ev_fire');
  simDangerUntil = Date.now() + 15000;
  showToast(currentLang === 'en' ? 'Danger simulation active for 15 seconds!' : 'Simulasi bahaya diaktifkan selama 15 detik!');
  tickSensor();
};

$('esp-connect-form').onsubmit = async e => {
  e.preventDefault();
  const ip = $('esp-ip-input').value.trim().replace(/^https?:\/\//i, '').replace(/\/.*$/, '');
  if (!/^[A-Za-z0-9.-]+(:\d{1,5})?$/.test(ip)) {
    $('esp-hint').textContent = currentLang === 'en'
      ? 'Enter a valid ESP IP address, e.g. 192.168.1.25'
      : 'Masukkan IP ESP yang valid, contoh: 192.168.1.25';
    return;
  }
  demoMode = false;
  espIp = ip;
  lastCloudPoll = 0;
  failCount = 0;
  tempHistory = [];
  distHistory = [];
  lastStatusName = '';
  resetSession();
  setConnPill(t('conn_connecting'), '');
  $('esp-hint').textContent = '';

  await api('/api/me', { method: 'PUT', body: JSON.stringify({ esp_ip: ip }) }).catch(() => {});
  tickSensor();
};

function generateDemoData() {
  simStep++;
  const tempLimit = currentUser?.temp_limit ?? 45;
  const distLimit = currentUser?.dist_limit ?? 30;
  const armed = currentUser?.motion_armed ?? true;

  let suhu = 28;
  let jarak = 165 + 15 * Math.sin(simStep / 6);

  if (Date.now() < simDangerUntil) {
    suhu = Math.max(tempLimit + 8, 56.4);
  }

  suhu = Math.round(suhu * 10) / 10;
  jarak = Math.round(jarak * 10) / 10;
  const apiFlag = suhu >= tempLimit;
  const gerakFlag = Boolean(armed) && jarak <= distLimit;
  const diam = Date.now() < simMuteUntil;

  return {
    suhu,
    lembap: Math.round(60 + 3 * Math.sin(simStep / 15)),
    jarak,
    api: apiFlag,
    gerak: gerakFlag,
    alarm: (apiFlag || gerakFlag) && !diam,
    diam,
    batas_suhu: tempLimit,
    batas_jarak: distLimit,
    siaga: Boolean(armed),
    rssi: -56,
    ip: 'demo',
    uptime: simStep
  };
}

function evaluateStatus(d) {
  const en = currentLang === 'en';
  if (d.api) {
    return ['bad', 'SUHU TINGGI', en ? `Temperature ${d.suhu.toFixed(1)} °C exceeded ${d.batas_suhu} °C limit!` : `Suhu ${d.suhu.toFixed(1)} °C melewati batas ${d.batas_suhu} °C!`];
  }
  if (d.gerak) {
    return ['bad', 'GERAKAN', en ? `Motion detected at ${Math.round(d.jarak)} cm!` : `Gerakan terdeteksi pada jarak ${Math.round(d.jarak)} cm!`];
  }
  if (typeof d.suhu !== 'number' || !isFinite(d.suhu)) {
    return ['wn', 'WASPADA', en ? 'DHT22 temperature sensor is unreadable.' : 'Sensor suhu DHT22 tidak terbaca.'];
  }
  if (d.suhu >= d.batas_suhu - 5) {
    return ['wn', 'WASPADA', en ? `Temperature ${d.suhu.toFixed(1)} °C is approaching ${d.batas_suhu} °C limit.` : `Suhu ${d.suhu.toFixed(1)} °C mendekati batas ${d.batas_suhu} °C.`];
  }
  return ['ok', 'AMAN', en ? 'All sensors active · Temperature normal and no motion detected.' : 'Semua sensor aktif · Suhu normal dan tidak ada gerakan.'];
}

async function tickSensor() {
  if (!currentUser) return;
  if (demoMode) {
    if (simOffline) {
      latestSensor = null;
      $('hero-banner').className = 'hero-banner wn';
      $('hero-temp').textContent = '--°C';
      $('hero-badge').textContent = t('sensor_offline');
      $('btn-mark-safe').hidden = true;
      $('sensor-tiles').innerHTML = '';
      setConnPill('Offline', 'bad');
      renderRooms(null, true);
      return;
    }
    setConnPill(t('conn_demo'), 'ok');
    processSensorData(generateDemoData(), 'demo');
    return;
  }
  if (!espIp || busy) return;
  // Mode cloud dipoll tiap 5 detik supaya hemat kuota Netlify.
  if (isCloud() && Date.now() - lastCloudPoll < 5000) return;
  lastCloudPoll = Date.now();
  busy = true;
  try {
    const d = espIp.toLowerCase() === 'cloud'
      ? await api('/api/esp/latest')
      : await api(`/api/esp/proxy?ip=${encodeURIComponent(espIp)}&path=/data`);
    failCount = 0;
    setConnPill(espIp.toLowerCase() === 'cloud' ? t('conn_cloud') : `${t('conn_ok')} (${espIp})`, 'ok');
    $('esp-hint').textContent = '';
    processSensorData(d, 'esp');
  } catch (err) {
    failCount++;
    if (failCount >= 3) {
      setConnPill(t('conn_lost'), 'bad');
      $('esp-hint').textContent = isCloud() ? err.message : currentLang === 'en'
        ? `Failed to reach ${espIp}. Make sure the ESP is powered on and on the same Wi-Fi network.`
        : `Gagal menghubungi ${espIp}. Pastikan ESP menyala dan satu Wi-Fi dengan komputer ini.`;
    }
  } finally {
    busy = false;
  }
}

async function processSensorData(d, source, skipRecord = false) {
  latestSensor = d;
  const en = currentLang === 'en';
  const [level, statusName, desc] = evaluateStatus(d);

  const hero = $('hero-banner');
  hero.className = 'hero-banner' + (level === 'ok' ? '' : ' ' + level);
  $('hero-temp').textContent = fmt(d.suhu);
  renderRooms(d);
  const badge = $('hero-badge');
  badge.className = 'hero-badge ' + level;
  badge.textContent = level === 'ok' ? t('house_safe') : `⚠ ${statusLabel(statusName)}`;
  $('hero-desc').textContent = desc;
  $('hero-updated').textContent = `${t('updated_at')} ` + new Date().toLocaleTimeString(en ? 'en-US' : 'id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  $('btn-mark-safe').hidden = level !== 'bad';

  const tiles = en ? [
    ['Temperature', typeof d.suhu === 'number' ? `${d.suhu.toFixed(1)} °C` : '-', d.api ? 'Limit exceeded' : 'Normal'],
    ['Humidity', typeof d.lembap === 'number' ? `${Math.round(d.lembap)} %` : '-', 'Air humidity'],
    ['Distance', d.jarak >= 999 ? '-' : `${Math.round(d.jarak)} cm`, d.gerak ? 'Object nearby' : 'Clear'],
    ['Buzzer', d.alarm ? 'Ringing' : d.diam ? 'Muted' : 'Silent', `Limits ${d.batas_suhu}°C / ${d.batas_jarak}cm`],
    ['Motion Detection', d.siaga ? 'Active' : 'Disabled', d.siaga ? 'Monitoring distance' : 'Ignored']
  ] : [
    ['Suhu', typeof d.suhu === 'number' ? `${d.suhu.toFixed(1)} °C` : '-', d.api ? 'Melewati batas' : 'Normal'],
    ['Kelembapan', typeof d.lembap === 'number' ? `${Math.round(d.lembap)} %` : '-', 'Kelembapan udara'],
    ['Jarak Sensor', d.jarak >= 999 ? '-' : `${Math.round(d.jarak)} cm`, d.gerak ? 'Objek dekat' : 'Aman'],
    ['Buzzer', d.alarm ? 'Bunyi' : d.diam ? 'Dibisukan' : 'Diam', `Batas ${d.batas_suhu}°C / ${d.batas_jarak}cm`],
    ['Deteksi Gerak', d.siaga ? 'Aktif' : 'Nonaktif', d.siaga ? 'Memantau jarak' : 'Diabaikan']
  ];

  $('sensor-tiles').innerHTML = tiles.map(([label, val, note]) => `
    <div class="card">
      <div class="mu">${label}</div>
      <div class="tile-val">${val}</div>
      <div class="mu small">${note}</div>
    </div>
  `).join('');

  if (!skipRecord) {
    tempHistory.push(typeof d.suhu === 'number' ? d.suhu : 0);
    if (tempHistory.length > 60) tempHistory.shift();
    distHistory.push(Math.min(d.jarak ?? 200, 200));
    if (distHistory.length > 60) distHistory.shift();
  }

  const maxTemp = Math.max(60, d.batas_suhu + 10);
  $('chart-temp').setAttribute('points', toPolyline(tempHistory, 15, maxTemp));
  const yTemp = 100 - ((d.batas_suhu - 15) / (maxTemp - 15)) * 100;
  $('line-temp-limit').setAttribute('y1', yTemp);
  $('line-temp-limit').setAttribute('y2', yTemp);
  $('label-temp-limit').textContent = `${t('chart_temp_limit')} (${d.batas_suhu} °C)`;

  $('chart-dist').setAttribute('points', toPolyline(distHistory, 0, 200));
  const yDist = 100 - (Math.min(d.batas_jarak, 200) / 200) * 100;
  $('line-dist-limit').setAttribute('y1', yDist);
  $('line-dist-limit').setAttribute('y2', yDist);
  $('label-dist-limit').textContent = `${t('chart_dist_limit')} (${d.batas_jarak} cm)`;

  if (skipRecord) {
    renderSessionStats();
    return;
  }

  sessionStat.startedAt = sessionStat.startedAt || Date.now();
  sessionStat[statusName] = (sessionStat[statusName] || 0) + 1;
  if (typeof d.suhu === 'number') {
    sessionStat.suhuSum += d.suhu;
    sessionStat.suhuCount++;
    sessionStat.suhuMax = sessionStat.suhuMax == null ? d.suhu : Math.max(sessionStat.suhuMax, d.suhu);
  }

  if (statusName !== lastStatusName) {
    if (statusName === 'SUHU TINGGI') {
      sessionStat.alarmSuhu++;
      playBeep();
      sendBrowserNotif('Smart Home Alert: HIGH TEMPERATURE', desc);
      openFireDialog(statusName, desc);
    } else if (statusName === 'GERAKAN') {
      sessionStat.alarmGerak++;
      playBeep();
      sendBrowserNotif('Smart Home Alert: MOTION DETECTED', desc);
      openFireDialog(statusName, desc);
    }
    lastStatusName = statusName;
  }
  renderSessionStats();

  const isDanger = statusName === 'SUHU TINGGI' || statusName === 'GERAKAN';
  const now = Date.now();
  if (isDanger && (now - lastRecordTime > 10000)) {
    lastRecordTime = now;
    recordAlert(d, statusName, desc, source);
  } else if (!isDanger && source !== 'demo' && (now - lastRecordTime > 60000)) {
    lastRecordTime = now;
    recordAlert(d, statusName, desc, source);
  }
}

function toPolyline(arr, min, max) {
  return arr.map((v, i) => {
    const x = (i * 300) / 59;
    const pct = Math.max(0, Math.min(100, ((v - min) / (max - min)) * 100));
    return `${x.toFixed(1)},${(100 - pct).toFixed(1)}`;
  }).join(' ');
}

function renderSessionStats() {
  const en = currentLang === 'en';
  const a = sessionStat.AMAN, w = sessionStat.WASPADA;
  const b = sessionStat['SUHU TINGGI'] + sessionStat.GERAKAN;
  const total = a + w + b;
  const score = total ? Math.round(((a + w * 0.5) / total) * 100) : null;

  $('score-num').textContent = score ?? '-';
  $('score-ring').style.setProperty('--p', score ?? 0);
  $('score-ring').style.setProperty('--c', score == null ? 'var(--ac)' : score >= 80 ? 'var(--ok)' : score >= 50 ? 'var(--wn)' : 'var(--bad)');
  $('score-advice').textContent = score == null
    ? t('score_no_data')
    : score >= 80
      ? (en ? 'Home is safe, keep it up.' : 'Rumah aman, pertahankan.')
      : score >= 50
        ? (en ? 'Caution, some incidents need attention.' : 'Waspada, ada beberapa kejadian.')
        : (en ? 'Frequent alarms triggered, check your home immediately!' : 'Sering terjadi alarm, segera periksa rumah!');

  const mins = sessionStat.startedAt ? Math.floor((Date.now() - sessionStat.startedAt) / 60000) : 0;
  const avg = sessionStat.suhuCount ? (sessionStat.suhuSum / sessionStat.suhuCount).toFixed(1) + ' °C' : '-';
  const max = sessionStat.suhuMax != null ? sessionStat.suhuMax.toFixed(1) + ' °C' : '-';
  $('session-summary').innerHTML = en ? `
    <div class="row"><span>Data Source</span><b>${demoMode ? 'Demo Mode' : 'ESP Device'}</b></div>
    <div class="row"><span>Session Duration</span><b>${mins} min</b></div>
    <div class="row"><span>High Temperature Alarms</span><b>${sessionStat.alarmSuhu} times</b></div>
    <div class="row"><span>Motion Alarms</span><b>${sessionStat.alarmGerak} times</b></div>
    <div class="row"><span>Average / Max Temp</span><b>${avg} / ${max}</b></div>
  ` : `
    <div class="row"><span>Sumber Data</span><b>${demoMode ? 'Mode Demo' : 'Perangkat ESP'}</b></div>
    <div class="row"><span>Durasi Sesi</span><b>${mins} menit</b></div>
    <div class="row"><span>Alarm Suhu Tinggi</span><b>${sessionStat.alarmSuhu} kali</b></div>
    <div class="row"><span>Alarm Gerakan</span><b>${sessionStat.alarmGerak} kali</b></div>
    <div class="row"><span>Suhu Rata-rata / Maks</span><b>${avg} / ${max}</b></div>
  `;
}

async function recordAlert(d, statusName, desc, source) {
  try {
    const res = await api('/api/alerts', {
      method: 'POST',
      body: JSON.stringify({
        status: statusName,
        temperature: typeof d.suhu === 'number' ? d.suhu : null,
        humidity: typeof d.lembap === 'number' ? d.lembap : null,
        distance: d.jarak >= 999 ? null : d.jarak,
        source,
        message: desc
      })
    });
    if (res.alert) lastAlertId = res.alert.id;
    if (res.telegram?.ok) {
      showToast(currentLang === 'en' ? 'Automatic alert sent to Telegram!' : 'Peringatan otomatis terkirim ke Telegram!');
      loadTelegramLogs();
    }
    loadAlerts();
  } catch {}
}

// ---- ESP Commands ----
function espCommand(action, extra = {}) {
  if (isCloud()) {
    return api('/api/esp/command', { method: 'POST', body: JSON.stringify({ action, ...extra }) });
  }
  const path = action === 'set' ? `/set?suhu=${extra.suhu}&jarak=${extra.jarak}&siaga=${extra.siaga ? 1 : 0}` : `/${action}`;
  return api(`/api/esp/proxy?ip=${encodeURIComponent(espIp)}&path=${encodeURIComponent(path)}`);
}

$('btn-mute-60').onclick = async () => {
  if (demoMode) {
    simMuteUntil = Date.now() + 60000;
    showToast(currentLang === 'en' ? 'Demo buzzer muted for 60 seconds' : 'Buzzer demo dibisukan 60 detik');
    return;
  }
  if (!espIp) return showToast(currentLang === 'en' ? 'Connect an ESP device first' : 'Hubungkan ESP terlebih dahulu');
  try {
    await espCommand('diam');
    showToast(currentLang === 'en' ? 'Buzzer muted for 60 seconds' : 'Buzzer dibisukan 60 detik');
  } catch (err) {
    showToast(err.message);
  }
};

$('btn-test-buzzer').onclick = async () => {
  if (demoMode) {
    playBeep(true);
    showToast(currentLang === 'en' ? 'Testing buzzer sound (Demo)' : 'Tes bunyi buzzer (Demo)');
    return;
  }
  if (!espIp) return showToast(currentLang === 'en' ? 'Connect an ESP device first' : 'Hubungkan ESP terlebih dahulu');
  try {
    await espCommand('tes');
    showToast(currentLang === 'en' ? 'Test buzzer command sent to ESP' : 'Perintah tes buzzer dikirim ke ESP');
  } catch (err) {
    showToast(err.message);
  }
};

// ---- Fire Alert Dialog & Mark as Safe ----
function openFireDialog(statusName, desc) {
  const en = currentLang === 'en';
  $('fire-dialog-title').textContent = en ? `Emergency Alert: ${statusLabel(statusName)}!` : `Peringatan: ${statusLabel(statusName)}!`;
  $('fire-dialog-desc').textContent = desc + (en ? ' Please check your home immediately or contact an emergency contact.' : ' Segera periksa kondisi rumah atau hubungi kontak darurat.');
  const dlg = $('dialog-fire');
  if (!dlg.open) dlg.showModal();
}

$('close-fire-dialog').onclick = () => $('dialog-fire').close();

$('btn-fire-wa').onclick = () => {
  const target = contacts[0]?.phone || appConfig.supportWhatsapp;
  const tempTxt = latestSensor?.suhu ? `${latestSensor.suhu.toFixed(1)} °C` : '-';
  const msg = currentLang === 'en'
    ? `EMERGENCY! Smart Home Alert detected danger at ${currentUser?.name || 'our'} home. Current temperature: ${tempTxt}. Please help immediately!`
    : `DARURAT! Smart Home Alert mendeteksi bahaya di rumah ${currentUser?.name || ''}. Suhu terkini: ${tempTxt}. Mohon bantuan segera!`;
  openWhatsApp(target, msg);
};

async function markSafe() {
  simDangerUntil = 0;
  simMuteUntil = Date.now() + 60000;
  if (lastAlertId) {
    await api(`/api/alerts/${lastAlertId}/resolve`, {
      method: 'PATCH',
      body: JSON.stringify({ notifyTelegram: true, temperature: latestSensor?.suhu })
    }).catch(() => {});
  }
  $('dialog-fire').close();
  showToast(currentLang === 'en' ? 'Condition marked as safe.' : 'Kondisi ditandai aman.');
  loadAlerts();
  loadTelegramLogs();
  tickSensor();
}
$('btn-fire-safe').onclick = markSafe;
$('btn-mark-safe').onclick = markSafe;

// ---- Alerts History ----
async function loadAlerts() {
  try {
    const status = $('alert-filter').value;
    const res = await api(`/api/alerts?status=${encodeURIComponent(status)}`);
    alerts = res.alerts || [];
    renderAlerts();
  } catch {}
}

function renderAlerts() {
  const histEl = $('alerts-history-list');

  const renderItem = a => {
    const cls = a.status === 'AMAN' ? 'ok' : a.status === 'WASPADA' ? 'wn' : 'bad';
    return `
      <div class="alert-item">
        <div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <span class="pill ${cls}">${statusLabel(a.status)}</span>
            <span class="small mu">${formatDate(a.created_at)}</span>
          </div>
          <div class="small" style="margin-top:4px">${esc(alertMessage(a))}</div>
        </div>
        <div style="text-align:right;white-space:nowrap">
          <div style="font-weight:700">${a.temperature != null ? a.temperature.toFixed(1) + ' °C' : '-'}</div>
          <div class="mu small">${a.distance != null ? Math.round(a.distance) + ' cm' : '-'}</div>
        </div>
      </div>
    `;
  };

  renderEvents();
  histEl.innerHTML = alerts.map(renderItem).join('') || `<p class="mu">${t('no_alerts_yet')}</p>`;
}

$('alert-filter').onchange = loadAlerts;
$('btn-export-csv').onclick = () => { window.location.href = '/api/alerts/export'; };
$('btn-clear-alerts').onclick = async () => {
  const msg = currentLang === 'en' ? 'Delete all alert history from the database?' : 'Hapus seluruh riwayat peringatan dari database?';
  if (!confirm(msg)) return;
  await api('/api/alerts', { method: 'DELETE' });
  await loadAlerts();
  showToast(currentLang === 'en' ? 'Alert history cleared' : 'Riwayat berhasil dihapus');
};

// ---- Contacts & WhatsApp ----
async function loadContacts() {
  try {
    const res = await api('/api/contacts');
    contacts = res.contacts || [];
    renderContacts();
  } catch {}
}

function renderContacts() {
  const listEl = $('contacts-list');
  if (!contacts.length) {
    listEl.innerHTML = `<p class="mu">${t('no_contacts_yet')}</p>`;
    return;
  }
  listEl.innerHTML = '';
  for (const c of contacts) {
    const card = document.createElement('div');
    card.className = 'contact-card';

    const left = document.createElement('div');
    left.className = 'contact-left';
    const av = document.createElement('div');
    av.className = 'avatar';
    av.textContent = initials(c.name);
    const info = document.createElement('div');
    const nm = document.createElement('div');
    nm.style.fontWeight = '700';
    nm.textContent = c.name;
    const sub = document.createElement('div');
    sub.className = 'mu small';
    sub.textContent = `${c.relation || (currentLang === 'en' ? 'Contact' : 'Kontak')} · ${c.phone}`;
    info.append(nm, sub);
    left.append(av, info);

    const actions = document.createElement('div');
    actions.className = 'contact-actions';

    const waBtn = document.createElement('button');
    waBtn.type = 'button';
    waBtn.className = 'wa-btn';
    waBtn.textContent = t('chat_wa');
    waBtn.onclick = () => {
      const tempTxt = latestSensor?.suhu ? `${latestSensor.suhu.toFixed(1)} °C` : '-';
      const msg = currentLang === 'en'
        ? `Hello ${c.name}, this is a message from Smart Home Alert (${currentUser?.name || ''}). Current home status: ${lastStatusName ? statusLabel(lastStatusName) : 'SAFE'}, Temperature: ${tempTxt}.`
        : `Halo ${c.name}, ini pesan dari aplikasi Smart Home Alert (${currentUser?.name || ''}). Status rumah saat ini: ${lastStatusName || 'AMAN'}, Suhu: ${tempTxt}.`;
      openWhatsApp(c.phone, msg);
    };

    const delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'outline-bahaya';
    delBtn.textContent = t('delete_btn');
    delBtn.onclick = async () => {
      const q = currentLang === 'en' ? `Delete contact ${c.name}?` : `Hapus kontak ${c.name}?`;
      if (!confirm(q)) return;
      await api(`/api/contacts/${c.id}`, { method: 'DELETE' });
      await loadContacts();
      showToast(currentLang === 'en' ? 'Contact deleted' : 'Kontak dihapus');
    };

    actions.append(waBtn, delBtn);
    card.append(left, actions);
    listEl.appendChild(card);
  }
}

$('btn-open-add-contact').onclick = () => $('dialog-contact').showModal();
$('close-contact-dialog').onclick = () => $('dialog-contact').close();

$('contact-form').onsubmit = async e => {
  e.preventDefault();
  try {
    await api('/api/contacts', {
      method: 'POST',
      body: JSON.stringify({
        name: $('c-name').value.trim(),
        relation: $('c-relation').value.trim(),
        phone: $('c-phone').value.trim()
      })
    });
    $('contact-form').reset();
    $('dialog-contact').close();
    await loadContacts();
    showToast(currentLang === 'en' ? 'Emergency contact saved' : 'Kontak darurat disimpan ke database');
  } catch (err) {
    showToast(err.message);
  }
};

// ---- Profile, Telegram, & Settings ----
$('profile-form').onsubmit = async e => {
  e.preventDefault();
  try {
    const res = await api('/api/me', {
      method: 'PUT',
      body: JSON.stringify({
        name: $('prof-name').value.trim(),
        phone: $('prof-phone').value.trim()
      })
    });
    currentUser = res.user;
    syncUserUI(res.botConfigured);
    showToast(currentLang === 'en' ? 'Profile updated' : 'Profil user diperbarui');
  } catch (err) {
    showToast(err.message);
  }
};

$('telegram-form').onsubmit = async e => {
  e.preventDefault();
  try {
    const res = await api('/api/me', {
      method: 'PUT',
      body: JSON.stringify({
        telegram_enabled: $('tg-enabled').checked,
        telegram_chat_id: $('tg-chat-id').value.trim()
      })
    });
    currentUser = res.user;
    syncUserUI(res.botConfigured);
    showToast(currentLang === 'en' ? 'Telegram Bot settings saved' : 'Pengaturan Bot Telegram disimpan');
  } catch (err) {
    showToast(err.message);
  }
};

$('btn-test-telegram').onclick = async () => {
  try {
    const res = await api('/api/telegram/test', { method: 'POST' });
    showToast(res.message || (currentLang === 'en' ? 'Test message sent!' : 'Pesan tes terkirim!'));
    loadTelegramLogs();
  } catch (err) {
    showToast(err.message);
    loadTelegramLogs();
  }
};

async function loadTelegramLogs() {
  try {
    const res = await api('/api/telegram/logs');
    const logs = res.logs || [];
    const el = $('telegram-logs-list');
    if (!logs.length) {
      el.textContent = t('tg_logs_empty');
      return;
    }
    el.innerHTML = '';
    for (const l of logs.slice(0, 5)) {
      const row = document.createElement('div');
      row.className = 'row';
      const left = document.createElement('span');
      left.textContent = `${statusLabel(l.event_type)} · ${formatDate(l.created_at)}`;
      const right = document.createElement('span');
      right.className = 'pill ' + (l.success ? 'ok' : 'bad');
      right.textContent = l.success ? t('sent_ok') : `${t('sent_fail')}: ${l.response_info}`;
      row.append(left, right);
      el.appendChild(row);
    }
  } catch {}
}

$('settings-form').onsubmit = async e => {
  e.preventDefault();
  const notifChecked = $('set-notif').checked;
  if (notifChecked && window.Notification && Notification.permission !== 'granted') {
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') {
      $('set-notif').checked = false;
      showToast(currentLang === 'en' ? 'Browser notification permission denied' : 'Izin notifikasi browser ditolak');
    } else {
      navigator.serviceWorker?.register('/sw.js').catch(() => {});
    }
  }

  const tempLimit = Number($('set-temp-limit').value);
  const distLimit = Number($('set-dist-limit').value);
  const motionArmed = $('set-motion-armed').checked;

  try {
    const res = await api('/api/me', {
      method: 'PUT',
      body: JSON.stringify({
        temp_limit: tempLimit,
        dist_limit: distLimit,
        motion_armed: motionArmed,
        theme: $('set-theme').value,
        sound_enabled: $('set-sound').checked,
        notif_enabled: $('set-notif').checked
      })
    });
    currentUser = res.user;
    syncUserUI(res.botConfigured);

    if (espIp && !demoMode) {
      await espCommand('set', { suhu: tempLimit, jarak: distLimit, siaga: motionArmed }).catch(() => {});
    }
    showToast(currentLang === 'en' ? 'Settings saved' : 'Pengaturan disimpan');
  } catch (err) {
    showToast(err.message);
  }
};

// ---- WhatsApp Support ----
$('btn-wa-support').onclick = () => {
  const sel = $('wa-help-topic');
  const topic = sel.options[sel.selectedIndex]?.textContent || sel.value;
  const note = $('wa-help-note').value.trim();
  const msg = currentLang === 'en'
    ? [
        `Hello ${appConfig.supportName}, I am ${currentUser?.name || 'User'} (${currentUser?.email || '-'}).`,
        `Topic: ${topic}`,
        note ? `Notes: ${note}` : ''
      ].filter(Boolean).join('\n')
    : [
        `Halo ${appConfig.supportName}, saya ${currentUser?.name || 'Pengguna'} (${currentUser?.email || '-'}).`,
        `Topik: ${topic}`,
        note ? `Catatan: ${note}` : ''
      ].filter(Boolean).join('\n');
  openWhatsApp(appConfig.supportWhatsapp, msg);
};

// ---- Boot ----
(async function init() {
  applyTheme();
  applyLanguage(currentLang);
  try {
    appConfig = await api('/api/config');
  } catch {}
  try {
    const me = await api('/api/me');
    await enterApp(me.user, me.botConfigured);
  } catch {
    $('auth-screen').hidden = false;
  }
  setInterval(tickSensor, 1000);
})();
