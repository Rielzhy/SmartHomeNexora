// Tambahan tampilan sesuai desain Figma
(() => {
  const logo = "data:image/svg+xml," + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><path fill="#fff" stroke="#1e3a5f" stroke-width="3" d="M24 3l18 7v13c0 11-8 19-18 22C14 42 6 34 6 23V10z"/><path fill="none" stroke="#1e3a5f" stroke-width="3" d="M14 23l10-9 10 9v11H14z"/><path fill="#f97316" d="M24 21c6 6 5 11 0 11s-6-5 0-11z"/></svg>');
  const el = document.createElement('div');
  el.id = 'intro';
  el.innerHTML = `<img src="${logo}" alt=""><h1>Smart Home Alert</h1><div class="act"><p>Pantau rumah, di mana saja. Dapatkan peringatan kondisi rumah secara langsung.</p><button type="button" data-t="tab-register">Buat Akun</button><button type="button" data-t="tab-login">Saya Sudah Punya Akun</button></div>`;
  document.body.append(el);
  setTimeout(() => {
    if (document.getElementById('auth-screen').hidden) el.remove();
    else el.classList.add('welcome');
  }, 1500);
  el.onclick = e => {
    const id = e.target.dataset.t;
    if (id) { document.getElementById(id).click(); el.remove(); }
  };

  const section = document.querySelector('[data-section="peringatan"]');
  const stats = document.createElement('div');
  stats.className = 'stats';
  section.prepend(stats);
  const card = section.querySelector('.card');
  const update = () => {
    const day = n => new Date(Date.now() - n * 864e5).toDateString();
    const on = (a, n) => new Date(a.created_at).toDateString() === day(n);
    const en = currentLang === 'en';
    stats.innerHTML = [
      [alerts.filter(a => on(a, 0) && a.status !== 'AMAN').length, en ? 'Emergency' : 'Darurat'],
      [alerts.filter(a => on(a, 0)).length, en ? 'Today' : 'Hari ini'],
      [alerts.filter(a => on(a, 1)).length, en ? 'Yesterday' : 'Kemarin']
    ].map(([n, label]) => `<div><b>${n}</b>${label}</div>`).join('');
  };
  new MutationObserver(update).observe(card, { childList: true, subtree: true });
  update();
})();
// Tutup intro begitu sesi login selesai dimuat (koneksi lambat)
(() => {
  const auth = document.getElementById('auth-screen');
  const close = () => { if (auth.hidden) document.getElementById('intro')?.remove(); };
  new MutationObserver(close).observe(auth, { attributes: true });
  close();
})();
