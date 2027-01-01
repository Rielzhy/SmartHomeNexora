<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('judul') | Smart Home Alert</title>
<link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<style>
:root{--bg:#f3f4f6;--card:#fff;--tx:#1f2937;--mu:#6b7280;--bd:#e5e7eb;--navy:#1e3a5f;--navy2:#1e3a5f;--bad:#b91c1c;--badbg:#fef2f2;--logo:#1b2b4b}
@media(prefers-color-scheme:dark){:root{--bg:#0f1724;--card:#17223a;--tx:#e8eefb;--mu:#9aa9c4;--bd:#2a3a58;--bad:#fca5a5;--badbg:#3a1d22;--logo:#cfe0ff}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;background:var(--bg);color:var(--tx);font:15px/1.5 Inter,"Segoe UI",system-ui,sans-serif;display:grid;grid-template-columns:520px 1fr}
.kiri{background:linear-gradient(160deg,#1e3a5f,#2b5a8f);color:#fff;padding:48px;display:flex;flex-direction:column;justify-content:space-between}
.merek{display:flex;align-items:center;gap:12px;font-weight:600;font-size:18px}
.merek .ub{width:44px;height:44px;border-radius:14px;background:#fff;display:grid;place-items:center}
.merek svg,.logo svg{width:28px;height:34px}
.kiri h1{font-size:40px;line-height:1.15;font-weight:700;letter-spacing:-1px;margin:0 0 14px}
.kiri p{margin:0;color:#cfdcef;font-size:16px;max-width:36ch}
.kiri small{color:#9db4d3}
.kanan{display:grid;place-items:center;padding:24px}
form{width:100%;max-width:420px;background:var(--card);border-radius:28px;padding:36px;box-shadow:0 12px 40px rgba(30,58,95,.12)}
.logo{width:64px;height:64px;border-radius:20px;background:#eef3fa;display:grid;place-items:center;margin-bottom:20px}
.logo svg{width:36px;height:44px}
h2{margin:0 0 4px;font-size:28px;font-weight:700;letter-spacing:-.5px}
form>p{margin:0 0 24px;color:var(--mu);font-size:14px}
label{display:block;font-weight:500;font-size:14px;margin-bottom:6px}
.isian{position:relative}
input{font:inherit;width:100%;height:52px;border-radius:14px;border:1.5px solid var(--bd);background:var(--bg);color:var(--tx);padding:0 52px 0 16px}
input:focus{outline:0;border-color:#4f86c6;box-shadow:0 0 0 4px rgba(79,134,198,.2)}
.mata{position:absolute;right:6px;top:6px;width:40px;height:40px;border:0;background:none;color:var(--mu);border-radius:10px;cursor:pointer;display:grid;place-items:center;margin:0;padding:0}
.mata svg{width:20px;height:20px}
.masuk{width:100%;height:52px;margin-top:20px;border:0;border-radius:14px;font:inherit;font-weight:600;font-size:16px;color:#fff;background:linear-gradient(90deg,#1e3a5f,#4a7fc1);cursor:pointer;box-shadow:0 8px 20px rgba(30,58,95,.25)}
.masuk:active{transform:translateY(1px)}
:focus-visible{outline:3px solid #4f86c6;outline-offset:2px}
.alt{margin:18px 0 0;text-align:center;font-size:14px;color:var(--mu)}.alt a{color:var(--navy);font-weight:600}
.err{display:flex;gap:8px;align-items:center;margin-top:12px;padding:10px 14px;border-radius:12px;background:var(--badbg);color:var(--bad);font-size:13px;font-weight:500}
input.salah{border-color:var(--bad)}
@media(max-width:800px){body{grid-template-columns:1fr;grid-template-rows:auto 1fr}
.kiri{padding:28px 24px 56px;border-radius:0 0 32px 32px;gap:20px}.kiri h1{font-size:28px}.kiri small{display:none}
.kanan{padding:0 16px 24px;margin-top:-32px;align-items:start}form{padding:28px 22px}.logo{display:none}}
</style></head><body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="logo" viewBox="30 33 52 63" fill="none"><path d="M55.9997 35.0967L79.7417 44.387V62.9676C79.7417 76.9031 70.7094 87.2257 55.9997 93.9354C41.2901 87.2257 32.2578 76.9031 32.2578 62.9676V44.387L55.9997 35.0967Z" stroke="#1B2B4B" stroke-width="2.58" stroke-linecap="round" stroke-linejoin="round"/><path d="M41.5483 59.8705L56 47.4834L70.4516 59.8705M44.6451 57.806V76.3866H67.3548V57.806" stroke="#1B2B4B" stroke-width="2.58" stroke-linecap="round" stroke-linejoin="round"/><path d="M56.2582 60.6455C56.7743 64.5165 60.6453 65.8068 60.6453 69.1616C60.6453 70.3936 60.1559 71.5751 59.2848 72.4463C58.4136 73.3174 57.2321 73.8068 56.0001 73.8068C54.7682 73.8068 53.5867 73.3174 52.7155 72.4463C51.8444 71.5751 51.355 70.3936 51.355 69.1616C51.355 67.0971 52.3872 65.2907 53.9356 63.7423C53.9356 65.5487 54.7098 66.581 55.7421 67.0971C57.0324 65.5487 57.0324 63.2262 56.2582 60.6455Z" fill="#F97316"/></symbol></defs></svg>
<section class="kiri">
  <div class="merek"><span class="ub"><svg aria-hidden="true"><use href="#logo"/></svg></span>Smart Home Alert</div>
  <div><h1>Rumahmu, selalu terjaga</h1><p>Pantau suhu dan gerakan di rumah, dan dapatkan peringatan secepatnya saat ada yang tidak biasa.</p></div>
  <small>Smart Home Alert · Versi 1.0.0</small>
</section>
<section class="kanan">
@yield('form')
</section>

<script>
document.querySelectorAll('.mata').forEach(function(m){m.onclick=function(){var i=document.getElementById(m.dataset.untuk),t=i.type==='password';i.type=t?'text':'password';m.setAttribute('aria-label',t?'Sembunyikan kata sandi':'Tampilkan kata sandi')}});
</script>
</body></html>
