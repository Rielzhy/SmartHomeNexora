<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Smart Home Alert</title>
<link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap">@verbatim<style>
:root{--bg:#f3f4f6;--card:#fff;--tx:#1f2937;--mu:#6b7280;--bd:#e5e7eb;--ac:#4f86c6;--navy:#1e3a5f;--ok:#1e7f4f;--okbg:#e7f3ec;--wn:#b45309;--wnbg:#fef3c7;--bad:#b91c1c;--badbg:#fee2e2;--soft:#e5ecf5;--idle:#6b7280;--sh:0 2px 12px rgba(30,58,95,.08);--logo:#1b2b4b}
.gelap{--bg:#0f1724;--card:#17223a;--tx:#e8eefb;--mu:#9aa9c4;--bd:#2a3a58;--ac:#7fb0ea;--ok:#7fd6a6;--okbg:#173628;--wn:#f0bd68;--wnbg:#3a2f14;--bad:#fca5a5;--badbg:#3a1d22;--soft:#22345a;--idle:#9aa9c4;--sh:0 2px 12px rgba(0,0,0,.35)}
*{box-sizing:border-box}[hidden]{display:none!important}
body{margin:0;background:var(--bg);color:var(--tx);font:15px/1.5 Inter,"Segoe UI",system-ui,sans-serif;display:grid;grid-template-columns:224px minmax(0,1fr);min-height:100vh}
h1,h2,h3,p{margin:0}
.i{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
button,input,select{font:inherit;color:var(--tx)}
button{cursor:pointer}
:focus-visible{outline:3px solid var(--ac);outline-offset:2px}
.mu{color:var(--mu);font-size:13px}
.mono{font-family:"JetBrains Mono",ui-monospace,Menlo,Consolas,monospace}

/* sidebar */
.side{position:sticky;top:0;height:100vh;background:var(--card);padding:24px 16px;display:flex;flex-direction:column;gap:28px;box-shadow:var(--sh)}
.brand{display:flex;align-items:center;gap:10px;font-weight:600;font-size:15px;line-height:1.2;padding:0 8px}
.brand svg{width:30px;height:36px;flex:none}
.nvlist{display:flex;flex-direction:column;gap:6px}
.nv{display:flex;align-items:center;gap:12px;border:0;background:none;border-radius:14px;padding:12px 14px;font-weight:500;color:var(--mu);text-align:left;width:100%}
.nv[aria-current=page]{background:var(--soft);color:var(--navy);box-shadow:0 2px 8px rgba(30,58,95,.1);font-weight:600}
.gelap .nv[aria-current=page]{color:#fff}
.gelap .brand svg{background:#fff;border-radius:10px;padding:4px;box-sizing:content-box;width:22px;height:28px}
.bawah{display:none}

/* kerangka halaman */
.main{padding:32px 40px 64px;max-width:1600px;width:100%;min-width:0;margin:0 auto}
.ph{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}
.ph h1{font-size:28px;font-weight:700;letter-spacing:-.5px}
.pill{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:500;padding:6px 14px;border-radius:99px;background:var(--card);box-shadow:var(--sh);white-space:nowrap}
.card{background:var(--card);border-radius:20px;padding:20px;box-shadow:var(--sh)}
.card+.card{margin-top:16px}
h2{font-size:16px;font-weight:600;margin-bottom:12px}
.bgrid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:24px;align-items:start}
.kol>*+*{margin-top:16px}

/* hero */
.hero{--s:var(--idle);position:relative;border-radius:28px;overflow:hidden;min-height:340px;color:#fff;background:linear-gradient(135deg,#1e3a5f,#2b5a8f);display:flex;flex-direction:column;justify-content:space-between;padding:24px}
.foto{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.hero::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(10,20,40,.55),rgba(10,20,40,.05) 40%,rgba(10,20,40,.7))}
.hero>*:not(img){position:relative}
.hbar{display:flex;justify-content:space-between;align-items:center}
.hmerek{display:flex;align-items:center;gap:10px;font-weight:600}
.hmerek .ub{width:36px;height:36px;border-radius:12px;background:#fff;display:grid;place-items:center}
.hmerek svg{width:20px;height:24px}
.lonceng{position:relative;width:44px;height:44px;border-radius:50%;border:0;background:rgba(255,255,255,.92);color:var(--navy);display:grid;place-items:center}
.dot{position:absolute;top:9px;right:10px;width:10px;height:10px;border-radius:50%;background:#dc2626;border:2px solid #fff}
.hbawah{display:flex;flex-direction:column;gap:10px;align-items:flex-start}
.suhu{font-size:72px;font-weight:700;line-height:1;letter-spacing:-2px;font-variant-numeric:tabular-nums}
.suhu small{font-size:36px;font-weight:600;letter-spacing:0;margin-left:2px}
.spill{display:inline-flex;align-items:center;gap:8px;padding:7px 16px;border-radius:99px;font-weight:600;font-size:14px;background:#e7f3ec;color:#1e7f4f}
.spill::before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}
.hero.wn .spill{background:#fef3c7;color:#b45309}.hero.bad .spill{background:#fee2e2;color:#b91c1c}
.hero:not(.ok):not(.wn):not(.bad) .spill{background:rgba(255,255,255,.9);color:#6b7280}
.hinfo{font-size:13px;color:#e2e8f0}
.hero.bad,.hero.wn{background:linear-gradient(135deg,#1e3a5f,#2b4e7a)}
.hero.bad .foto,.hero.wn .foto{display:none}.hero.bad::before,.hero.wn::before{display:none}
.hero.bad .suhu,.hero.wn .suhu{background:#fff;border-radius:20px;padding:14px 22px;color:var(--bad);font-size:56px}
.hero.wn .suhu{color:#b45309}
.hero.bad .lonceng{animation:getar .6s infinite}
@keyframes getar{0%,100%{transform:rotate(0)}25%{transform:rotate(-12deg)}75%{transform:rotate(12deg)}}
@media(prefers-reduced-motion:reduce){.hero.bad .lonceng{animation:none}}
.bn{display:flex;align-items:center;gap:14px;border-radius:20px;padding:16px 18px;background:var(--badbg);color:var(--bad)}
.bn.wn{background:var(--wnbg);color:var(--wn)}
.bn .bul{background:rgba(255,255,255,.7);color:inherit}
.bn div{flex:1;min-width:0}.bn b{display:block;font-weight:600}.bn span.t{font-size:13px;color:inherit;opacity:.85}
.bn-btn{border:0;border-radius:12px;padding:10px 16px;background:#fff;color:inherit;font-weight:600;white-space:nowrap}
.gelap .bn-btn{background:var(--card)}

/* koneksi */
.conn{display:flex;gap:10px;flex-wrap:wrap}
input[type=text],input:not([type]),input[type=number],input[type=password],select{height:46px;border-radius:14px;border:1.5px solid var(--bd);background:var(--bg);padding:0 14px;color:var(--tx)}
.conn input{flex:1;min-width:180px}.conn select{flex:1 1 100%}
input:focus,select:focus{outline:0;border-color:var(--ac);box-shadow:0 0 0 4px rgba(79,134,198,.2)}
.btn{height:46px;border-radius:14px;border:1.5px solid var(--bd);background:var(--card);padding:0 20px;font-weight:600}
.btn.utama{border:0;color:#fff;background:linear-gradient(90deg,#1e3a5f,#4a7fc1)}
.btn.bahaya{border-color:var(--bad);color:var(--bad)}
#hint{margin-top:10px}#hint:empty{display:none}

/* kartu cepat */
.cepat{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.cepat button{border:0;background:var(--card);border-radius:20px;box-shadow:var(--sh);padding:18px 12px;display:flex;flex-direction:column;align-items:center;gap:10px;font-weight:600;font-size:14px}
.bul{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:var(--soft);color:var(--ac);flex:none}
.bul.ok{background:var(--okbg);color:var(--ok)}.bul.wn{background:var(--wnbg);color:var(--wn)}.bul.bad{background:var(--badbg);color:var(--bad)}
.cepat .bul{border-radius:50%}

/* daftar kejadian */
.grp{font-size:12px;font-weight:600;letter-spacing:.06em;color:var(--mu);display:flex;justify-content:space-between;margin:16px 0 8px}
.grp:first-child{margin-top:0}
.kej{display:flex;align-items:center;gap:12px;padding:12px;border-radius:16px;background:var(--bg);margin-bottom:8px}
.kej .bul{border-radius:50%;width:40px;height:40px}
.kt{flex:1;min-width:0}.kt b{display:block;font-weight:600;font-size:14px}.kt span{font-size:12px;color:var(--mu)}
.jam{font-family:"JetBrains Mono",ui-monospace,Menlo,Consolas,monospace;font-size:13px;color:var(--mu)}
.kosong{color:var(--mu);font-size:14px;padding:8px 0}

/* header gradient subhalaman */
.gh{border-radius:28px;background:linear-gradient(135deg,#1e3a5f,#2b5a8f);color:#fff;padding:22px 26px 24px;margin-bottom:20px}
.gh .atas{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
.gh .tl{display:flex;align-items:center;gap:10px;font-weight:600;font-size:14px}
.gh .tl .ub{width:32px;height:32px;border-radius:10px;background:#fff;display:grid;place-items:center}
.gh .tl svg.lg{width:18px;height:22px}
.gh h1{font-size:28px;font-weight:700;letter-spacing:-.5px}
.gh p{color:#cfdcef;font-size:14px;margin-top:2px}
.gh .st{margin-top:12px;display:inline-flex;gap:8px;align-items:center;background:rgba(255,255,255,.14);padding:6px 14px;border-radius:99px;font-size:13px;font-weight:500}
.kembali{width:40px;height:40px;border-radius:50%;border:0;background:rgba(255,255,255,.18);color:#fff;display:grid;place-items:center}
.gh .lonceng{width:40px;height:40px}

/* pemantauan */
.stale .tiles,.stale .duo,.stale>.card{opacity:.5}
.tiles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:16px}
.tile{display:flex;align-items:center;gap:12px;background:var(--card);border-radius:20px;box-shadow:var(--sh);padding:16px}
.tile .tm{flex:1;min-width:0;display:flex;flex-direction:column;gap:6px;align-items:flex-start}
.tile .tm b{font-weight:600}
.tv{text-align:right;white-space:nowrap}.v{font-size:26px;font-weight:700;font-variant-numeric:tabular-nums}.tv small{font-size:13px;color:var(--mu);margin-left:2px}
.chip{display:inline-block;font-size:12px;font-weight:600;padding:3px 10px;border-radius:99px;background:var(--soft);color:var(--mu)}
.chip.ok{background:var(--okbg);color:var(--ok)}.chip.wn{background:var(--wnbg);color:var(--wn)}.chip.bad{background:var(--badbg);color:var(--bad)}
.duo{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:16px;margin-bottom:16px}.duo .card+.card{margin-top:0}
.chart{width:100%;height:120px;display:block}
.row{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:11px 0;border-bottom:1px solid var(--bd)}.row:last-child{border:0}
.aksi{display:flex;gap:10px;flex-wrap:wrap}
details.row{display:block}summary{cursor:pointer;font-weight:600}
.cincin{--p:0;--c:var(--ac);width:160px;height:160px;border-radius:50%;margin:0 auto 10px;display:grid;place-items:center;background:radial-gradient(closest-side,var(--card) 80%,transparent 81%),conic-gradient(var(--c) calc(var(--p)*1%),var(--bd) 0)}
.skor{font-size:48px;font-weight:700}
.bar{display:flex;height:10px;border-radius:99px;overflow:hidden;background:var(--bd);margin:14px 0 8px}

/* peringatan */
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.fc{border:0;border-radius:99px;padding:9px 18px;background:var(--card);box-shadow:var(--sh);font-weight:500;font-size:14px}
.fc[aria-pressed=true]{background:linear-gradient(90deg,#1e3a5f,#2b5a8f);color:#fff}
.tools{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
.tools .btn{display:inline-flex;align-items:center;gap:8px}

/* pengaturan */
.user{display:flex;align-items:center;gap:14px}
.ava{width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#1e3a5f,#4a7fc1);color:#fff;display:grid;place-items:center;font-weight:700;font-size:20px}
.user b{display:block;font-weight:600}
.sec{font-size:12px;font-weight:600;letter-spacing:.06em;color:var(--mu);margin:24px 0 8px 4px}
.daftar{background:var(--card);border-radius:20px;box-shadow:var(--sh);overflow:hidden}
.srow{display:flex;align-items:center;gap:14px;padding:14px 16px;border-bottom:1px solid var(--bd);width:100%;background:none;border-left:0;border-right:0;border-top:0;text-align:left;border-radius:0}
.srow:last-child{border-bottom:0}
.srow .bul{width:40px;height:40px;border-radius:12px}
.srow .st{flex:1;min-width:0}.srow .st b{display:block;font-weight:600;font-size:15px}.srow .st span{font-size:12px;color:var(--mu)}
.srow>.i:last-child{color:var(--mu)}
.srow.merah{color:var(--bad)}.srow.merah .bul{background:var(--badbg);color:var(--bad)}
.srow{flex-wrap:wrap}.srow input[type=number]{width:96px}.srow input[type=text],.srow input:not([type]){width:150px}
.sw{appearance:none;-webkit-appearance:none;width:48px;height:28px;border-radius:99px;background:var(--bd);position:relative;cursor:pointer;border:0;padding:0;flex:none;transition:background .2s}
.sw::after{content:"";position:absolute;top:3px;left:3px;width:22px;height:22px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);transition:transform .2s}
.sw:checked{background:var(--ac)}.sw:checked::after{transform:translateX(20px)}
.simpan{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;flex-wrap:wrap}
.versi{text-align:center;color:var(--mu);font-size:12px;margin-top:28px}
.wa{display:inline-flex;gap:8px;align-items:center;text-decoration:none;padding:12px 20px;border-radius:14px;background:linear-gradient(90deg,#1e3a5f,#4a7fc1);color:#fff;font-weight:600}

/* form dan daftar perangkat/kontak */
.fgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
.fld label{display:block;font-size:13px;font-weight:500;margin-bottom:6px}
.fld input{width:100%}
.mini{height:36px;padding:0 12px;border-radius:12px;font-size:13px;display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--tx);justify-content:center}
.mini .i{width:16px;height:16px}
.acts{display:flex;gap:6px;align-items:center;flex-wrap:wrap;justify-content:flex-end}
.srow.tanpa-garis{border:0}
.ph2{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}.ph2 h2{margin:0}
.ph2 select{height:38px;font-size:13px}
.kosong2{padding:18px 16px;color:var(--mu);font-size:14px}
.pesan-ok{color:var(--ok)}.pesan-err{color:var(--bad)}
.emergency-card{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 20px;margin-bottom:20px;border:1px solid var(--bad);border-radius:20px;background:var(--badbg);color:var(--bad)}
.emergency-card strong{display:block;font-size:28px;line-height:1.2}
.emergency-call{display:inline-flex;align-items:center;justify-content:center;height:42px;padding:0 18px;border-radius:12px;background:var(--bad);color:#fff;text-decoration:none;font-weight:600;white-space:nowrap}
.contact-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 12px}
.contact-heading h2{margin:0}
.contact-list{display:grid;gap:10px}
.contact-card{padding:14px;border-radius:18px;background:var(--card);box-shadow:var(--sh)}
.contact-top,.contact-bottom,.contact-person{display:flex;align-items:center;gap:12px}
.contact-top,.contact-bottom{justify-content:space-between}
.contact-person{min-width:0}
.contact-avatar{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:var(--soft);color:var(--navy);font-size:12px;font-weight:700;flex:none}
.gelap .contact-avatar{color:#fff}
.contact-info{min-width:0}
.contact-info b,.contact-info span{display:block}
.contact-info b{font-size:14px;font-weight:600}
.contact-info span,.contact-phone{font-size:12px;color:var(--mu)}
.contact-bottom{margin-top:10px;flex-wrap:wrap}
.contact-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.contact-active{display:inline-flex;align-items:center;gap:6px;color:var(--mu);font-size:12px;cursor:pointer}
.contact-active .sw{width:40px;height:24px}
.contact-active .sw::after{width:18px;height:18px}
.contact-active .sw:checked::after{transform:translateX(16px)}

/* dialog */
dialog{border:0;border-radius:28px;padding:28px 24px 22px;width:calc(100% - 48px);max-width:340px;text-align:center;background:var(--card);color:var(--tx);box-shadow:0 20px 60px rgba(15,23,42,.35)}
dialog::backdrop{background:rgba(15,23,42,.5)}
dialog .pk{width:60px;height:60px;border-radius:50%;background:var(--badbg);color:var(--bad);display:grid;place-items:center;margin:0 auto 14px}
dialog .pk .i{width:28px;height:28px}
dialog h3{font-size:18px;font-weight:700;margin-bottom:6px}dialog p{color:var(--mu);font-size:14px;margin-bottom:20px}
dialog .btn{display:block;width:100%;margin-top:10px}
dialog .merah{background:#dc2626;border-color:#dc2626;color:#fff}

@media(max-width:800px){
body{display:block}
.side{display:none}
.main{padding:16px 16px 120px}
.bgrid{grid-template-columns:1fr}
.hero{min-height:300px;padding:18px;border-radius:24px}.suhu{font-size:60px}
.tiles{grid-template-columns:1fr}
.cepat{gap:10px}.cepat button{padding:14px 6px;font-size:13px}
.ph h1{font-size:24px}
.gh{padding:18px 18px 20px;border-radius:24px}.gh h1{font-size:24px}
.bn{flex-wrap:wrap}.bn-btn{width:100%}
.bawah{display:flex;position:fixed;left:16px;right:16px;bottom:16px;z-index:5;background:var(--card);border-radius:28px;padding:8px;gap:4px;box-shadow:0 8px 30px rgba(30,58,95,.2)}
.bawah .nv{flex-direction:column;gap:2px;padding:8px 2px;font-size:11px;text-align:center;border-radius:20px;align-items:center}
.srow input[type=text],.srow input:not([type]){width:120px}
.conn input{flex:1 1 100%}.conn .btn{flex:1}
.srow .acts{flex:1 1 100%;justify-content:flex-start;padding-left:54px}
}
</style>@endverbatim<link rel="stylesheet" href="{{ asset('design.css') }}"></head><body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="logo" viewBox="30 33 52 63" fill="none"><path d="M55.9997 35.0967L79.7417 44.387V62.9676C79.7417 76.9031 70.7094 87.2257 55.9997 93.9354C41.2901 87.2257 32.2578 76.9031 32.2578 62.9676V44.387L55.9997 35.0967Z" stroke="#1B2B4B" stroke-width="2.58" stroke-linecap="round" stroke-linejoin="round"/><path d="M41.5483 59.8705L56 47.4834L70.4516 59.8705M44.6451 57.806V76.3866H67.3548V57.806" stroke="#1B2B4B" stroke-width="2.58" stroke-linecap="round" stroke-linejoin="round"/><path d="M56.2582 60.6455C56.7743 64.5165 60.6453 65.8068 60.6453 69.1616C60.6453 70.3936 60.1559 71.5751 59.2848 72.4463C58.4136 73.3174 57.2321 73.8068 56.0001 73.8068C54.7682 73.8068 53.5867 73.3174 52.7155 72.4463C51.8444 71.5751 51.355 70.3936 51.355 69.1616C51.355 67.0971 52.3872 65.2907 53.9356 63.7423C53.9356 65.5487 54.7098 66.581 55.7421 67.0971C57.0324 65.5487 57.0324 63.2262 56.2582 60.6455Z" fill="#F97316"/></symbol>
<symbol id="i-home" viewBox="0 0 24 24"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></symbol>
<symbol id="i-activity" viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></symbol>
<symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></symbol>
<symbol id="i-settings" viewBox="0 0 24 24"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></symbol>
<symbol id="i-thermometer" viewBox="0 0 24 24"><path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/></symbol>
<symbol id="i-droplet" viewBox="0 0 24 24"><path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/></symbol>
<symbol id="i-ruler" viewBox="0 0 24 24"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.4 2.4 0 0 1 0-3.4l2.6-2.6a2.4 2.4 0 0 1 3.4 0z"/><path d="m14.5 12.5 2-2M11.5 9.5l2-2M8.5 6.5l2-2M17.5 15.5l2-2"/></symbol>
<symbol id="i-wifi" viewBox="0 0 24 24"><path d="M5 13a10 10 0 0 1 14 0M8.5 16.5a5 5 0 0 1 7 0M2 8.82a15 15 0 0 1 20 0M12 20h.01"/></symbol>
<symbol id="i-volume" viewBox="0 0 24 24"><path d="M11 5 6 9H2v6h4l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/></symbol>
<symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
<symbol id="i-alert" viewBox="0 0 24 24"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></symbol>
<symbol id="i-chev" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
<symbol id="i-back" viewBox="0 0 24 24"><path d="m12 19-7-7 7-7M19 12H5"/></symbol>
<symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
<symbol id="i-chart" viewBox="0 0 24 24"><path d="M12 20V10M18 20V4M6 20v-4"/></symbol>
<symbol id="i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/></symbol>
<symbol id="i-send" viewBox="0 0 24 24"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
<symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></symbol>
<symbol id="i-sliders" viewBox="0 0 24 24"><path d="M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3M14 2v4M8 10v4M16 18v4"/></symbol>
<symbol id="i-download" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></symbol>
<symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></symbol>
<symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></symbol>
<symbol id="i-cpu" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2"/></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
<symbol id="i-edit" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></symbol>
<symbol id="i-plug" viewBox="0 0 24 24"><path d="M12 22v-5M9 8V2M15 8V2M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/></symbol>
<symbol id="i-vol-on" viewBox="0 0 24 24"><path d="M11 5 6 9H2v6h4l5 4z"/></symbol>
</defs></svg>

<aside class="side">
<div class="brand"><svg aria-hidden="true"><use href="#logo"/></svg><span>Smart Home<br>Alert</span></div>
<nav class="nvlist" id="nav" aria-label="Menu utama">
<button class="nv" data-ke="beranda" aria-current="page"><svg class="i"><use href="#i-home"/></svg>Beranda</button>
<button class="nv" data-ke="pemantauan"><svg class="i"><use href="#i-activity"/></svg>Pemantauan</button>
<button class="nv" data-ke="peringatan"><svg class="i"><use href="#i-bell"/></svg>Peringatan</button>
<button class="nv" data-ke="pengaturan"><svg class="i"><use href="#i-settings"/></svg>Pengaturan</button>
</nav></aside>

<div class="main"><main id="app">

<!-- BERANDA -->
<section data-hal="beranda">
<div class="ph"><h1 id="siapa">Dashboard</h1><span class="pill" id="mode">Belum terhubung</span></div>
<div class="bgrid"><div class="kol">
<div class="hero" id="hero">
<img class="foto" src="{{ asset('img/rumah.jpg') }}" alt="">
<div class="hbar"><div class="hmerek"><span class="ub"><svg aria-hidden="true"><use href="#logo"/></svg></span>Smart Home Alert</div>
<button class="lonceng" data-ke="peringatan" aria-label="Lihat peringatan"><svg class="i"><use href="#i-bell"/></svg><span class="dot" id="dot" hidden></span></button></div>
<div class="hbawah"><div class="suhu"><span id="htemp">--</span><small>°C</small></div>
<span class="spill" id="st">Belum terhubung</span>
<div class="hinfo" id="stx">Hubungkan alat untuk mulai</div>
<div class="hinfo">Terakhir diperbarui <span id="tgl" class="mono">-</span></div><div class="hinfo" id="hdev" hidden></div></div>
</div>
<div class="bn" id="bn" hidden><span class="bul"><svg class="i"><use href="#i-alert"/></svg></span><div><b id="bn-judul"></b><span class="t" id="bn-teks"></span></div><button class="bn-btn" data-ke="pemantauan">Lihat Detail</button></div>
<div class="card"><h2>Hubungkan alat</h2>
<form class="conn" id="f"><select id="dev" aria-label="Perangkat tersimpan" hidden></select><input id="ip" placeholder="IP ESP32, mis. 192.168.1.25" aria-label="IP ESP32" autocomplete="off"><button class="btn utama">Hubungkan</button><button type="button" class="btn" id="bd">Demo</button></form>
<div class="mu" id="hint"></div></div>
<div class="cepat">
<button data-ke="kontak"><span class="bul"><svg class="i"><use href="#i-users"/></svg></span>Kontak Darurat</button>
<button data-ke="peringatan"><span class="bul"><svg class="i"><use href="#i-clock"/></svg></span>Riwayat</button>
<button data-ke="perangkat"><span class="bul"><svg class="i"><use href="#i-cpu"/></svg></span>Sensor</button>
</div></div>
<aside class="card"><h2>Peringatan Terbaru</h2><div id="terbaru"><div class="kosong">Belum ada peringatan.</div></div></aside>
</div></section>

<!-- PEMANTAUAN -->
<section data-hal="pemantauan" hidden>
<div class="gh"><div class="atas"><span class="tl"><span class="ub"><svg class="lg" aria-hidden="true"><use href="#logo"/></svg></span>Smart Home Alert</span><button class="lonceng" data-ke="peringatan" aria-label="Lihat peringatan"><svg class="i"><use href="#i-bell"/></svg><span class="dot" id="dot2" hidden></span></button></div>
<h1>Pemantauan</h1><p>Kondisi rumah secara langsung</p><div class="st" id="pm-status">Belum terhubung</div></div>
<div id="isi" class="stale">
<div class="tiles" id="sens"></div>
<div class="duo">
<div class="card"><h2>Suhu, 60 detik</h2><svg class="chart" viewBox="0 0 300 100" preserveAspectRatio="none"><line id="bs" x1="0" x2="300" y1="30" y2="30" style="stroke:var(--bad)" stroke-dasharray="4 4"/><polyline id="chs" fill="none" style="stroke:var(--ac)" stroke-width="2.5"/></svg><div class="mu" id="ks">Garis putus-putus: batas alarm suhu</div></div>
<div class="card"><h2>Jarak sensor, 60 detik</h2><svg class="chart" viewBox="0 0 300 100" preserveAspectRatio="none"><line id="bj" x1="0" x2="300" y1="85" y2="85" style="stroke:var(--bad)" stroke-dasharray="4 4"/><polyline id="chj" fill="none" style="stroke:var(--ac)" stroke-width="2.5"/></svg><div class="mu" id="kj">Garis putus-putus: batas alarm gerakan</div></div></div>
<div class="card"><h2>Kontrol alat</h2><div class="aksi"><button class="btn bahaya" id="diam">Matikan alarm 60 detik</button><button class="btn" id="tes">Tes buzzer</button></div><div class="mu" id="ket-aksi" style="margin-top:8px"></div><div id="out"></div></div>
</div>
<div class="card" style="margin-top:16px"><div class="ph2"><h2>Riwayat suhu</h2><select id="hjam" aria-label="Rentang waktu"><option value="1">1 jam</option><option value="6">6 jam</option><option value="24" selected>24 jam</option><option value="168">7 hari</option></select></div>
<svg class="chart" id="hist" viewBox="0 0 300 100" preserveAspectRatio="none" style="height:150px"><polyline id="chh" fill="none" style="stroke:var(--ac)" stroke-width="2.5" vector-effect="non-scaling-stroke"/></svg><div class="mu" id="hist-ket">Belum ada data.</div></div>
</section>

<!-- PERINGATAN -->
<section data-hal="peringatan" hidden>
<div class="gh"><div class="atas"><span class="tl"><span class="ub"><svg class="lg" aria-hidden="true"><use href="#logo"/></svg></span>Smart Home Alert</span></div>
<h1>Peringatan</h1><p>Riwayat kejadian di rumahmu</p><div class="st" id="jml">0 kejadian tersimpan</div></div>
<select id="filter" aria-label="Saring status" hidden><option value="">Semua status</option><option>AMAN</option><option>WASPADA</option><option>SUHU TINGGI</option><option>GERAKAN</option></select>
<div class="chips" id="chips" role="group" aria-label="Saring status">
<button class="fc" data-f="" aria-pressed="true">Semua</button><button class="fc" data-f="AMAN" aria-pressed="false">Aman</button><button class="fc" data-f="WASPADA" aria-pressed="false">Waspada</button><button class="fc" data-f="SUHU TINGGI" aria-pressed="false">Suhu tinggi</button><button class="fc" data-f="GERAKAN" aria-pressed="false">Gerakan</button></div>
<div class="card"><div id="riw"></div><div class="mu" id="asal"></div>
<div class="tools"><button class="btn" id="csv"><svg class="i"><use href="#i-download"/></svg>Unduh CSV</button><button class="btn bahaya" id="hapus"><svg class="i"><use href="#i-trash"/></svg>Hapus riwayat</button></div></div>
</section>

<!-- PENGATURAN -->
<section data-hal="pengaturan" hidden>
<div class="gh"><div class="atas"><span class="tl"><span class="ub"><svg class="lg" aria-hidden="true"><use href="#logo"/></svg></span>Smart Home Alert</span></div>
<h1>Pengaturan</h1><p>Atur alat, notifikasi, dan tampilan</p></div>
<div class="card user"><span class="ava" id="avatar">S</span><div><b id="unama">Pengguna</b><span class="mu" id="uemail"></span></div></div>

<div class="sec">PERANGKAT DAN KONTAK</div>
<div class="daftar">
<button class="srow" data-ke="perangkat"><span class="bul"><svg class="i"><use href="#i-cpu"/></svg></span><span class="st"><b>Perangkat</b><span id="cnt-dev">-</span></span><svg class="i"><use href="#i-chev"/></svg></button>
<button class="srow" data-ke="kontak"><span class="bul"><svg class="i"><use href="#i-users"/></svg></span><span class="st"><b>Kontak Darurat</b><span id="cnt-kon">-</span></span><svg class="i"><use href="#i-chev"/></svg></button>
</div>

<div class="sec">BATAS ALARM</div>
<form id="fs" class="daftar">
<div class="srow"><span class="bul wn"><svg class="i"><use href="#i-thermometer"/></svg></span><label class="st" for="bsuhu"><b>Alarm suhu tinggi</b><span>Mulai berbunyi di atas (°C)</span></label><input type="number" id="bsuhu" min="20" max="100" step="0.5" value="45"></div>
<div class="srow"><span class="bul"><svg class="i"><use href="#i-ruler"/></svg></span><label class="st" for="bjarak"><b>Alarm gerakan</b><span>Jika jarak sama atau kurang dari (cm)</span></label><input type="number" id="bjarak" min="2" max="400" step="1" value="30"></div>
<div class="srow"><span class="bul"><svg class="i"><use href="#i-eye"/></svg></span><label class="st" for="bsiaga"><b>Deteksi gerakan aktif</b><span>Pantau jarak dari sensor</span></label><input type="checkbox" class="sw" id="bsiaga" checked></div>
<div class="simpan"><span class="mu" id="pesan-set">Hubungkan alat dulu agar nilai terbaca dari alat.</span><button class="btn utama" id="simpan-set">Simpan ke alat</button></div></form>

<div class="sec">PREFERENSI</div>
<div class="daftar">
<div class="srow"><span class="bul"><svg class="i"><use href="#i-sun"/></svg></span><label class="st" for="tema"><b>Tema</b><span>Terang, gelap, atau ikut perangkat</span></label><select id="tema"><option value="auto">Ikuti perangkat</option><option value="terang">Terang</option><option value="gelap">Gelap</option></select></div>
<div class="srow"><span class="bul"><svg class="i"><use href="#i-volume"/></svg></span><label class="st" for="suara"><b>Bunyi di web saat alarm</b><span>Bip dari browser</span></label><input type="checkbox" class="sw" id="suara"></div>
<div class="srow"><span class="bul"><svg class="i"><use href="#i-bell"/></svg></span><label class="st" for="notif"><b>Notifikasi browser</b><span>Saat alarm berbunyi</span></label><input type="checkbox" class="sw" id="notif"></div>
<div class="srow"><span class="bul"><svg class="i"><use href="#i-user"/></svg></span><label class="st" for="pnama"><b>Nama panggilan</b><span>Tampil di beranda</span></label><input id="pnama" maxlength="80"></div>
</div>

<div class="sec">BOT TELEGRAM</div>
<div class="daftar">
<div class="srow"><span class="bul"><svg class="i"><use href="#i-send"/></svg></span><div class="st"><b id="tg-status">-</b><span id="tg-pesan">Tambahkan TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID di Variables Railway, atau tambahkan kontak Telegram aktif.</span></div><button class="btn" id="tg-tes">Kirim pesan tes</button></div>
</div>

<div class="sec">DUKUNGAN</div>
<div class="daftar">
<button class="srow" data-ke="statistik"><span class="bul"><svg class="i"><use href="#i-chart"/></svg></span><span class="st"><b>Statistik</b><span>Skor keamanan sesi ini</span></span><svg class="i"><use href="#i-chev"/></svg></button>
<button class="srow" data-ke="bantuan"><span class="bul"><svg class="i"><use href="#i-help"/></svg></span><span class="st"><b>Bantuan</b><span>Cara menyambungkan dan kendala</span></span><svg class="i"><use href="#i-chev"/></svg></button>
<button class="srow merah" id="keluar"><span class="bul"><svg class="i"><use href="#i-logout"/></svg></span><span class="st"><b>Keluar</b><span>Akhiri sesi dashboard</span></span></button>
</div>
<div class="versi">Smart Home Alert · Versi 1.0.0</div>
</section>

<!-- PERANGKAT -->
<section data-hal="perangkat" hidden>
<div class="gh"><div class="atas"><button class="kembali" data-ke="pengaturan" aria-label="Kembali"><svg class="i"><use href="#i-back"/></svg></button></div><h1>Perangkat</h1><p>Alat ESP yang terhubung ke rumahmu</p></div>
<div class="daftar" id="dvlist"></div>
<form class="card" id="dvf" style="margin-top:16px"><h2 id="dvf-j">Tambah perangkat</h2>
<div class="fgrid"><div class="fld"><label for="dv-nama">Nama</label><input id="dv-nama" maxlength="80" required placeholder="mis. ESP Dapur"></div>
<div class="fld"><label for="dv-ruang">Ruangan</label><input id="dv-ruang" maxlength="80" placeholder="mis. Dapur"></div>
<div class="fld"><label for="dv-ip">Alamat IP</label><input id="dv-ip" maxlength="100" placeholder="192.168.1.25" autocomplete="off"></div></div>
<div class="aksi" style="margin-top:14px"><button class="btn utama" id="dv-simpan">Tambah</button><button type="button" class="btn" id="dv-batal" hidden>Batal</button></div>
<div class="mu" id="dv-pesan" style="margin-top:8px"></div></form>
</section>

<!-- KONTAK -->
<section data-hal="kontak" hidden>
<div class="gh"><div class="atas"><button class="kembali" data-ke="pengaturan" aria-label="Kembali"><svg class="i"><use href="#i-back"/></svg></button></div><h1>Kontak Darurat</h1><p>Hubungi layanan darurat atau orang terdekat</p></div>
<div class="emergency-card"><div><span>Pemadam Kebakaran</span><strong>113</strong></div><a class="emergency-call" href="tel:113">Hubungi</a></div>
<div class="contact-heading"><h2>Kontak pribadi</h2><button type="button" class="btn utama" id="kn-tambah">+ Tambah Kontak</button></div>
<div class="mu" id="kn-pesan" style="margin-bottom:10px"></div>
<div class="contact-list" id="konlist"></div>
<form class="card" id="kf" style="margin-top:16px" hidden><h2 id="kf-j">Tambah kontak darurat</h2>
<div class="fgrid"><div class="fld"><label for="kn-nama">Nama</label><input id="kn-nama" maxlength="80" required placeholder="mis. Siti Santoso"></div>
<div class="fld"><label for="kn-hubungan">Hubungan</label><input id="kn-hubungan" maxlength="80" placeholder="mis. Ibu, tetangga, keamanan"></div>
<div class="fld"><label for="kn-wa">Nomor telepon / WhatsApp</label><input id="kn-wa" maxlength="20" inputmode="tel" placeholder="mis. 081234567890" autocomplete="off"></div>
<div class="fld"><label for="kn-tg">Chat ID Telegram (opsional)</label><input id="kn-tg" maxlength="21" inputmode="numeric" placeholder="mis. 123456789" autocomplete="off"></div></div>
<div class="mu" style="margin-top:8px">Nomor telepon dipakai untuk tombol Hubungi dan WhatsApp. Kontak aktif dengan Chat ID menerima pesan alarm Telegram. Isi nomor telepon atau Chat ID.</div>
<div class="aksi" style="margin-top:14px"><button class="btn utama" id="kn-simpan">Tambah</button><button type="button" class="btn" id="kn-batal">Batal</button></div>
</form>
</section>

<!-- STATISTIK -->
<section data-hal="statistik" hidden>
<div class="gh"><div class="atas"><button class="kembali" data-ke="beranda" aria-label="Kembali"><svg class="i"><use href="#i-back"/></svg></button></div><h1>Statistik</h1><p>Ringkasan kondisi sesi ini</p></div>
<div class="duo"><div class="card"><h2>Skor keamanan sesi ini</h2><div class="cincin" id="cincin"><div class="skor" id="skor">-</div></div><div class="mu" id="saran">Belum ada data.</div>
<div class="bar"><i id="b1" style="background:var(--ok)"></i><i id="b2" style="background:var(--wn)"></i><i id="b3" style="background:var(--bad)"></i></div><div class="mu" id="ket"></div></div>
<div class="card"><h2>Ringkasan</h2><div id="ring"></div><button class="btn" id="reset" style="margin-top:8px">Mulai sesi baru</button></div></div>
<div class="card"><h2>Tips keamanan rumah</h2><div class="row">Jangan tinggalkan setrika, kompor, atau pemanas menyala saat rumah kosong.</div><div class="row">Letakkan sensor suhu jauh dari jendela dan sinar matahari langsung agar bacaan akurat.</div><div class="row">Alat ini pelengkap, bukan pengganti detektor asap atau alarm kebakaran bersertifikat.</div><div class="row">Uji buzzer dan koneksi secara berkala, terutama setelah listrik padam.</div></div></section>

<!-- BANTUAN -->
<section data-hal="bantuan" hidden>
<div class="gh"><div class="atas"><button class="kembali" data-ke="pengaturan" aria-label="Kembali"><svg class="i"><use href="#i-back"/></svg></button></div><h1>Bantuan</h1><p>Panduan dan kontak</p></div>
<div class="card"><h2>Hubungi kami</h2><p style="margin-bottom:14px">Ada pertanyaan atau kendala dengan website atau alat? Chat kami lewat WhatsApp.</p><a class="wa" id="wa" href="#" target="_blank" rel="noopener" hidden><svg class="i"><use href="#i-chat"/></svg>Chat WhatsApp</a><div class="mu" id="wa-kosong" hidden>Nomor WhatsApp belum diisi (WA_NUMBER di file .env).</div></div>
<div class="card"><h2>Cara menyambungkan</h2>
<div class="row"><span>1. Isi Wi-Fi di <b>config.h</b>, upload <b>SmartHomeAlert.ino</b> ke ESP.</span></div>
<div class="row"><span>2. Buka Serial Monitor (115200), catat IP pada tulisan "Dashboard di:".</span></div>
<div class="row"><span>3. Buka web ini dari komputer yang satu Wi-Fi dengan alat, isi IP, tekan Hubungkan.</span></div></div>
<div class="card"><h2>Sambungan kabel</h2>
<div class="row"><span>DHT22 data</span><b>GPIO4 / D2</b></div><div class="row"><span>HC-SR04 TRIG</span><b>GPIO5 / D5</b></div><div class="row"><span>HC-SR04 ECHO (lewat pembagi tegangan)</span><b>GPIO18 / D6</b></div><div class="row"><span>Buzzer aktif</span><b>GPIO19 / D7</b></div>
<div class="mu">Pin pertama untuk ESP32, pin kedua untuk ESP8266.</div></div>
<div class="card"><h2>Kendala yang sering terjadi</h2>
<details class="row"><summary>Web tidak bisa terhubung ke alat</summary><p class="mu">Pastikan alat menyala, laptop atau HP satu Wi-Fi dengan alat, dan IP sama dengan yang tampil di Serial Monitor. Gunakan Chrome atau Edge dan izinkan akses jaringan lokal bila diminta.</p></details>
<details class="row"><summary>Web dibuka dari https (mis. Netlify) lalu gagal</summary><p class="mu">Chrome dan Edge terbaru akan menampilkan izin "akses jaringan lokal" saat pertama kali menghubungkan. Klik Izinkan. Kalau sudah terlanjur menolak, klik ikon gembok di address bar, buka pengaturan situs, lalu izinkan jaringan lokal. Firefox dan Safari belum tentu mendukung, jadi di sana buka web lewat file langsung atau VS Code Live Server.</p></details>
<details class="row"><summary>Serial Monitor menampilkan Wi-Fi gagal</summary><p class="mu">Alat hanya mendukung Wi-Fi 2,4 GHz. Periksa nama dan password di config.h, lalu nyalakan ulang alat.</p></details>
<details class="row"><summary>Suhu tampil tanda minus atau kosong</summary><p class="mu">DHT22 tidak terbaca. Periksa kabel data, catu 3,3 V, dan arah pemasangan sensor.</p></details>
<details class="row"><summary>Batas alarm kembali ke awal setelah ESP restart</summary><p class="mu">Batas disimpan di memori sementara alat. Ubah nilai awalnya di config.h agar permanen.</p></details>
<details class="row"><summary>Telegram tidak masuk</summary><p class="mu">Isi TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID di file .env server, tekan Start di bot lebih dulu, lalu coba tombol "Kirim pesan tes" di menu Pengaturan. Notifikasi hanya terkirim saat dashboard terbuka dan terhubung ke alat. Jangan isi Telegram di config.h alat kalau server sudah mengirim, agar pesan tidak dobel.</p></details></div></section>

</main></div>

<nav class="bawah" id="nav2" aria-label="Menu utama">
<button class="nv" data-ke="beranda" aria-current="page"><svg class="i"><use href="#i-home"/></svg>Beranda</button>
<button class="nv" data-ke="pemantauan"><svg class="i"><use href="#i-activity"/></svg>Pemantauan</button>
<button class="nv" data-ke="peringatan"><svg class="i"><use href="#i-bell"/></svg>Peringatan</button>
<button class="nv" data-ke="pengaturan"><svg class="i"><use href="#i-settings"/></svg>Pengaturan</button>
</nav>

<dialog id="dlg" aria-labelledby="dlg-j"><div class="pk"><svg class="i"><use href="#i-alert"/></svg></div><h3 id="dlg-j"></h3><p id="dlg-t"></p>
<button class="btn merah" id="dlg-ya"></button><button class="btn" id="dlg-batal">Batal</button></dialog>

<script>window.CFG=@json($config);</script>
@verbatim<script>
const $=id=>document.getElementById(id);
const simpan=(k,v)=>{try{localStorage.setItem('sha_'+k,JSON.stringify(v))}catch(e){}};
const ambil=(k,d)=>{try{return JSON.parse(localStorage.getItem('sha_'+k))??d}catch(e){return d}};
let devs=[],devId=null,edDev=null,kons=[],edKon=null,tBaca=0;
let alamat='',demo=false,sibuk=false,sesi=0,gagal=0,t=0,lama='',data_=[],formSinkron=false,filterAktif='';
let hs=[],hj=[],stat,tCatat=0,stAkhir='',ipTersimpan='';
function resetStat(){stat={AMAN:0,WASPADA:0,'SUHU TINGGI':0,GERAKAN:0,alarmSuhu:0,alarmGerak:0,suhu:0,suhuMaks:null,n:0,mulai:null};tampilStat()}
const num=v=>typeof v==='number'&&isFinite(v);
const ik=n=>`<svg class="i"><use href="#i-${n}"/></svg>`;

function status(d){
if(d.api)return['bad','SUHU TINGGI','Suhu '+d.suhu.toFixed(1)+' °C melewati batas '+d.batas_suhu+' °C'+(d.gerak?', dan ada gerakan':'')];
if(d.gerak)return['bad','GERAKAN','Objek terdeteksi '+Math.round(d.jarak)+' cm dari sensor'];
if(!num(d.suhu))return['wn','WASPADA','Sensor suhu DHT22 tidak terbaca, cek kabel'];
if(d.suhu>=d.batas_suhu-5)return['wn','WASPADA','Suhu '+d.suhu.toFixed(1)+' °C mendekati batas '+d.batas_suhu+' °C'];
return['ok','AMAN','Suhu normal dan tidak ada gerakan']}
const LABEL={AMAN:'Rumahmu aman',WASPADA:'Perlu diperhatikan','SUHU TINGGI':'Suhu tinggi','GERAKAN':'Ada gerakan'};
const JUDUL={WASPADA:'Perlu diperhatikan','SUHU TINGGI':'Potensi kebakaran terdeteksi',GERAKAN:'Gerakan terdeteksi'};
function baris(a,b){const r=document.createElement('div');r.className='row';for(const x of[a,b]){const s=document.createElement('span');s.textContent=x;r.appendChild(s)}return r}
function nt(id,teks,nada){const e=$(id);e.textContent=teks;e.className='chip '+(nada||'')}

const S=[['suhu','Suhu','°C','thermometer'],['lembap','Kelembapan','%','droplet'],['jarak','Jarak sensor','cm','ruler'],['rssi','Sinyal Wi-Fi','dBm','wifi'],['alarm','Buzzer','','volume'],['siaga','Deteksi gerak','','eye']];
$('sens').innerHTML=S.map(s=>`<div class="tile"><span class="bul">${ik(s[3])}</span><div class="tm"><b>${s[1]}</b><span class="chip" id="n_${s[0]}">&nbsp;</span></div><div class="tv"><span class="v" id="s_${s[0]}">-</span>${s[2]?`<small>${s[2]}</small>`:''}</div></div>`).join('');
function garis(arr,min,max){return arr.map((v,i)=>(i*300/59).toFixed(1)+','+(100-Math.max(0,Math.min(100,(v-min)/(max-min)*100))).toFixed(1)).join(' ')}
function render(d){const s=status(d);$('hero').className='hero '+s[0];$('st').textContent=LABEL[s[1]];$('stx').textContent=s[2];
$('htemp').textContent=num(d.suhu)?d.suhu.toFixed(1):'--';
$('tgl').textContent=new Date().toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'});
$('bn').hidden=s[0]==='ok';$('bn').className='bn '+(s[0]==='wn'?'wn':'');$('bn-judul').textContent=JUDUL[s[1]]||'';$('bn-teks').textContent=s[2];
$('dot').hidden=$('dot2').hidden=s[0]!=='bad';
$('pm-status').textContent='✓ '+(demo?'Mode demo':'Alat terhubung')+' · Batas alarm '+d.batas_suhu+' °C / '+d.batas_jarak+' cm';
$('s_suhu').textContent=num(d.suhu)?d.suhu.toFixed(1):'-';$('s_lembap').textContent=num(d.lembap)?Math.round(d.lembap):'-';
$('s_jarak').textContent=d.jarak>=999?'-':Math.round(d.jarak);$('s_rssi').textContent=d.rssi;
$('s_alarm').textContent=d.alarm?'Bunyi':d.diam?'Dibisukan':'Diam';$('s_siaga').textContent=d.siaga?'Aktif':'Mati';
nt('n_suhu',!num(d.suhu)?'Tidak terbaca':d.api?'Melewati batas':d.suhu>=d.batas_suhu-5?'Mendekati batas':'Normal',!num(d.suhu)||d.suhu>=d.batas_suhu-5?(d.api?'bad':'wn'):'ok');
nt('n_lembap',!num(d.lembap)?'Tidak terbaca':d.lembap<30||d.lembap>80?'Tidak ideal':'Ideal',!num(d.lembap)||d.lembap<30||d.lembap>80?'wn':'ok');
nt('n_jarak',d.jarak>=999?'Tidak terbaca':d.gerak?'Ada objek dekat':'Aman',d.jarak>=999?'wn':d.gerak?'bad':'ok');
nt('n_rssi',d.rssi>-67?'Kuat':d.rssi>-80?'Cukup':'Lemah',d.rssi>-67?'ok':d.rssi>-80?'wn':'bad');
nt('n_alarm','Batas '+d.batas_suhu+' °C / '+d.batas_jarak+' cm',d.alarm?'bad':'');nt('n_siaga',d.siaga?'Memantau jarak':'Jarak diabaikan',d.siaga?'ok':'');
$('out').replaceChildren(baris('Alamat alat',d.ip),baris('Menyala sejak',Math.floor(d.uptime/60)+' menit lalu'));
hs.push(num(d.suhu)?d.suhu:0);if(hs.length>60)hs.shift();hj.push(Math.min(d.jarak,200));if(hj.length>60)hj.shift();
const maxS=Math.max(60,d.batas_suhu+10);$('chs').setAttribute('points',garis(hs,15,maxS));
const ys=100-(d.batas_suhu-15)/(maxS-15)*100;$('bs').setAttribute('y1',ys);$('bs').setAttribute('y2',ys);
$('chj').setAttribute('points',garis(hj,0,200));const yj=100-Math.min(d.batas_jarak,200)/200*100;$('bj').setAttribute('y1',yj);$('bj').setAttribute('y2',yj);
$('ks').textContent='Garis putus-putus: batas alarm suhu ('+d.batas_suhu+' °C)';$('kj').textContent='Garis putus-putus: batas alarm gerakan ('+d.batas_jarak+' cm)';
if(!formSinkron){formSinkron=true;$('bsuhu').value=d.batas_suhu;$('bjarak').value=d.batas_jarak;$('bsiaga').checked=d.siaga;$('pesan-set').textContent='Nilai dibaca dari alat.'}}

function tampilStat(){const a=stat.AMAN,w=stat.WASPADA,b=stat['SUHU TINGGI']+stat.GERAKAN,tot=a+w+b,sk=tot?Math.round((a+w*.5)/tot*100):null;
$('skor').textContent=sk??'-';$('cincin').style.setProperty('--p',sk??0);$('cincin').style.setProperty('--c',sk==null?'var(--ac)':sk>=80?'var(--ok)':sk>=50?'var(--wn)':'var(--bad)');
$('saran').textContent=sk==null?'Belum ada data.':sk>=80?'Rumah aman, pertahankan.':sk>=50?'Cukup. Ada beberapa kejadian yang perlu dicek.':'Sering ada alarm. Periksa kondisi rumah.';
[a,w,b].forEach((x,i)=>$('b'+(i+1)).style.width=(tot?x/tot*100:0)+'%');
$('ket').textContent=tot?`Aman ${Math.round(a/tot*100)}%, waspada ${Math.round(w/tot*100)}%, alarm ${Math.round(b/tot*100)}%`:'';
const m=stat.mulai?Math.floor((Date.now()-stat.mulai)/60000):0;
$('ring').replaceChildren(baris('Sumber data',demo?'Demo (data contoh)':'Alat'),baris('Lama sesi',m+' menit'),baris('Alarm suhu tinggi',stat.alarmSuhu+' kali'),baris('Alarm gerakan',stat.alarmGerak+' kali'),baris('Suhu rata-rata',stat.n?(stat.suhu/stat.n).toFixed(1)+' °C':'-'),baris('Suhu tertinggi',stat.suhuMaks==null?'-':stat.suhuMaks.toFixed(1)+' °C'))}

// ---- bunyi dan notifikasi ----
let audio=null;
function bip(paksa){if(!paksa&&!$('suara').checked)return;try{audio=audio||new AudioContext();audio.resume();const o=audio.createOscillator(),g=audio.createGain();o.frequency.value=880;g.gain.value=.15;o.connect(g).connect(audio.destination);o.start();o.stop(audio.currentTime+.35)}catch(e){}}
async function beritahu(judul,isi){if(!$('notif').checked||!('Notification'in window)||Notification.permission!=='granted')return;
try{const r=await navigator.serviceWorker.getRegistration();r?r.showNotification(judul,{body:isi,tag:'sha'}):new Notification(judul,{body:isi,tag:'sha'})}catch(e){}}

function terimaData(d){render(d);$('isi').classList.remove('stale');const s=status(d),nama=s[1];
if(nama!==lama){if(nama==='SUHU TINGGI'){stat.alarmSuhu++;bip();beritahu('Smart Home Alert: SUHU TINGGI',s[2])}else if(nama==='GERAKAN'){stat.alarmGerak++;bip();beritahu('Smart Home Alert: GERAKAN',s[2])}lama=nama}
stat.mulai=stat.mulai||Date.now();stat[nama]++;if(num(d.suhu)){stat.suhu+=d.suhu;stat.n++;stat.suhuMaks=stat.suhuMaks==null?d.suhu:Math.max(stat.suhuMaks,d.suhu)}
tampilStat();if(!demo){simpanIp();catat(d,nama);catatBaca(d)}}

// ---- koneksi ke alat ----
function mode(x){$('mode').textContent=x;if(x!=='Terhubung ke ESP')$('pm-status').textContent=x}
function ganti(isDemo,x){devId=null;tBaca=0;demo=isDemo;alamat=x;sesi++;sibuk=false;gagal=0;hs=[];hj=[];lama='';stAkhir='';tCatat=0;formSinkron=false;$('isi').classList.add('stale');resetStat()}
function sambung(x,id){x=x.trim().replace(/^https?:\/\//i,'').replace(/\/.*$/,'');if(!/^[A-Za-z0-9.-]+(:\d{1,5})?$/.test(x)){$('hint').textContent='Isi IP yang tampil di Serial Monitor, contoh 192.168.1.25';return}
$('ip').value=x;$('hint').textContent='';ganti(false,x);devId=id!=null&&devs.some(d=>d.id==id)?+id:(devs.find(d=>d.ip===x)?.id??null);simpan('dev',devId);tampilDevs();muatHist();mode('Menghubungkan...');tick()}

// data contoh untuk mode demo
let simDev={batas_suhu:45,batas_jarak:30,siaga:true,diamSampai:0};
function sim(){t++;const p=t%80;let suhu=29+1.5*Math.sin(t/9);if(p>=50&&p<65)suhu=31+(p-50)/15*22;else if(p>=65)suhu=53-(p-65)/15*22;
let jarak=160+20*Math.sin(t/7);if(p>=20&&p<28)jarak=18+p%3;
suhu=Math.round(suhu*10)/10;jarak=Math.round(jarak*10)/10;
const api=suhu>=simDev.batas_suhu,gerak=simDev.siaga&&jarak<=simDev.batas_jarak,diam=Date.now()<simDev.diamSampai;
return{suhu,lembap:Math.round(60+4*Math.sin(t/20)),jarak,api,gerak,alarm:(api||gerak)&&!diam,diam,batas_suhu:simDev.batas_suhu,batas_jarak:simDev.batas_jarak,siaga:simDev.siaga,rssi:-58,ip:'demo',uptime:t}}
async function ambilJson(path,ms){const r=await fetch('http://'+alamat+path,{cache:'no-store',targetAddressSpace:'local',signal:AbortSignal.timeout(ms||8000)});if(!r.ok)throw 0;return r.json()}
const valid=d=>d&&num(d.batas_suhu)&&num(d.batas_jarak)&&num(d.jarak)&&typeof d.api==='boolean';
async function tick(){if(demo){terimaData(sim());return}if(!alamat||sibuk)return;sibuk=true;const id=sesi;
try{const d=await ambilJson('/data');if(!valid(d))throw 0;
if(id!==sesi)return;gagal=0;mode('Terhubung ke ESP');$('hint').textContent='';terimaData(d)}
catch(e){if(id===sesi&&++gagal>=3){$('isi').classList.add('stale');mode('Terputus');$('hint').textContent='Tidak bisa membaca '+alamat+'. Cek alat menyala, Wi-Fi sama, dan izin jaringan lokal di browser.'}}
finally{if(id===sesi)sibuk=false}}
// perintah ke alat: /diam, /tes, /set?...
async function perintah(path){
if(demo){const u=new URL(path,'http://x');if(u.pathname==='/diam')simDev.diamSampai=Date.now()+60000;else if(u.pathname==='/tes')bip(true);else if(u.pathname==='/set'){const p=u.searchParams;simDev.batas_suhu=+p.get('suhu');simDev.batas_jarak=+p.get('jarak');simDev.siaga=p.get('siaga')==='1'}return true}
if(!alamat){$('ket-aksi').textContent='Hubungkan alat dulu.';return false}
try{const d=await ambilJson(path,5000);if(!valid(d))throw 0;terimaData(d);return true}catch(e){$('ket-aksi').textContent='Perintah gagal dikirim ke alat.';return false}}
$('diam').onclick=async()=>{$('ket-aksi').textContent='';if(await perintah('/diam'))$('ket-aksi').textContent='Buzzer dibisukan 60 detik.'};
$('tes').onclick=async()=>{$('ket-aksi').textContent='';if(await perintah('/tes'))$('ket-aksi').textContent='Tes buzzer dikirim.'};
$('fs').onsubmit=async e=>{e.preventDefault();const su=+$('bsuhu').value,ja=+$('bjarak').value;
if(!(su>=20&&su<=100)||!(ja>=2&&ja<=400)){$('pesan-set').textContent='Suhu 20-100 °C dan jarak 2-400 cm.';return}
$('pesan-set').textContent='Mengirim...';
const ok=await perintah('/set?suhu='+su+'&jarak='+ja+'&siaga='+($('bsiaga').checked?1:0));
$('pesan-set').textContent=ok?'Tersimpan di alat.':'Gagal. Pastikan alat terhubung.';
const dv=devs.find(d=>d.id===devId);if(ok&&dv)KIRIM('PUT','/api/devices/'+dv.id,{nama:dv.nama,ruangan:dv.ruangan,ip:dv.ip,batas_suhu:su,batas_jarak:ja,siaga:$('bsiaga').checked}).then(muatDevs).catch(()=>{})};

// ---- riwayat tersimpan di database Laravel ----
const csrf=document.querySelector('meta[name=csrf-token]').content;
async function api(path,opt){opt=opt||{};const h={'Accept':'application/json','X-CSRF-TOKEN':csrf};if(opt.body)h['Content-Type']='application/json';
const r=await fetch(path,{...opt,headers:h});if(r.status===401||r.status===419){location.href='/login';throw 0}if(!r.ok){let j={};try{j=await r.json()}catch(_){}throw Object.assign(new Error('http'),{status:r.status,body:j})}return r.json()}
function simpanIp(){if(alamat===ipTersimpan)return;ipTersimpan=alamat;simpan('ip',alamat)}
function catat(d,nama){const kini=Date.now(),alarm=nama==='SUHU TINGGI'||nama==='GERAKAN';if(!(alarm&&nama!==stAkhir)&&kini-tCatat<(nama===stAkhir?60000:5000))return;stAkhir=nama;tCatat=kini;
api('/api/events',{method:'POST',body:JSON.stringify({device_id:devId,status:nama,suhu:num(d.suhu)?d.suhu:null,lembap:num(d.lembap)?d.lembap:null,jarak:d.jarak>=999?null:d.jarak})})
.then(muatRiwayat).catch(()=>{$('asal').textContent='Gagal menyimpan ke database. Cek koneksi server.'})}
function muatRiwayat(){return api('/api/events?limit=200').then(l=>{data_=l;$('asal').textContent='Tersimpan di database (200 terakhir)';tampilRiwayat()}).catch(()=>{$('asal').textContent='Gagal membaca riwayat dari database.'})}

const KEJ={AMAN:['ok','check','Kondisi aman'],WASPADA:['wn','thermometer','Perlu diperhatikan'],'SUHU TINGGI':['bad','alert','Potensi kebakaran'],GERAKAN:['bad','activity','Gerakan terdeteksi']};
function kartu(d){const k=KEJ[d.status]||KEJ.AMAN,e=document.createElement('div');e.className='kej';e.dataset.status=d.status;
const b=document.createElement('span');b.className='bul '+k[0];b.innerHTML=ik(k[1]);
const m=document.createElement('div');m.className='kt';const a=document.createElement('b');a.textContent=k[2];const c=document.createElement('span');
c.textContent=(d.suhu==null?'-':(+d.suhu).toFixed(1)+' °C')+' · '+(d.jarak==null?'-':Math.round(d.jarak)+' cm');m.append(a,c);
const w=document.createElement('time');w.className='jam';w.textContent=new Date(d.waktu).toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'});
e.append(b,m,w);return e}
function hari(w){const d=new Date(w),n=new Date(),sk=x=>new Date(x.getFullYear(),x.getMonth(),x.getDate()).getTime(),sel=Math.round((sk(n)-sk(d))/864e5);
return sel===0?'HARI INI':sel===1?'KEMARIN':d.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'}).toUpperCase()}
function daftarKej(el,l,kosong){const g=new Map();for(const d of l){const h=hari(d.waktu);if(!g.has(h))g.set(h,[]);g.get(h).push(d)}
const out=[];for(const[h,arr]of g){const t=document.createElement('div');t.className='grp';const a=document.createElement('span');a.textContent=h;const b=document.createElement('span');b.textContent=arr.length+' kejadian';t.append(a,b);out.push(t,...arr.map(kartu))}
if(!out.length){const e=document.createElement('div');e.className='kosong';e.textContent=kosong;out.push(e)}el.replaceChildren(...out)}
function tampilRiwayat(){const l=data_.filter(d=>!filterAktif||d.status===filterAktif);
daftarKej($('riw'),l,'Belum ada riwayat.');daftarKej($('terbaru'),data_.slice(0,5),'Belum ada peringatan.');
$('jml').textContent=data_.length+' kejadian tersimpan'}
$('filter').onchange=()=>{filterAktif=$('filter').value;for(const c of $('chips').children)c.setAttribute('aria-pressed',String(c.dataset.f===filterAktif));tampilRiwayat()};
$('chips').onclick=e=>{const c=e.target.closest('[data-f]');if(!c)return;$('filter').value=c.dataset.f;$('filter').onchange()};
$('csv').onclick=()=>{const k=['waktu','status','suhu','lembap','jarak'];const s=[k.join(','),...data_.map(d=>k.map(x=>d[x]??'').join(','))].join('\n');
const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([s],{type:'text/csv'}));a.download='riwayat-smart-home-alert.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)};

// ---- dialog konfirmasi ----
let aksiDlg=null;
function konfirmasi(judul,teks,tombol,fn){$('dlg-j').textContent=judul;$('dlg-t').textContent=teks;$('dlg-ya').textContent=tombol;aksiDlg=fn;$('dlg').showModal()}
$('dlg-ya').onclick=()=>{$('dlg').close();const f=aksiDlg;aksiDlg=null;if(f)f()};
$('dlg-batal').onclick=()=>$('dlg').close();
$('hapus').onclick=()=>konfirmasi('Hapus semua riwayat?','Semua riwayat di database akan dihapus dan tidak bisa dikembalikan.','Hapus',()=>{api('/api/events',{method:'DELETE'}).then(muatRiwayat).catch(()=>{$('asal').textContent='Gagal menghapus riwayat.'})});


// ---- perangkat, kontak, dan riwayat suhu (database) ----
const KIRIM=(m,u,b)=>api(u,{method:m,body:b?JSON.stringify(b):undefined});
function galat(e){const b=e&&e.body;if(b&&b.errors)return Object.values(b.errors)[0][0];return(b&&b.message)||'Gagal menyimpan. Cek koneksi server.'}
function pesan(id,teks,ok){const e=$(id);e.textContent=teks;e.className='mu '+(ok?'pesan-ok':'pesan-err')}
const namaDev=d=>d.nama+(d.ruangan?' · '+d.ruangan:'');
function tb(label,ikon,kls,fn,ikonSaja){const b=document.createElement('button');b.type='button';b.className='btn mini '+(kls||'');if(ikon)b.innerHTML=ik(ikon);if(ikonSaja)b.setAttribute('aria-label',label);else b.append(label);b.onclick=fn;return b}
function sr(ikon,judul,sub,acts){const r=document.createElement('div');r.className='srow';const b=document.createElement('span');b.className='bul';b.innerHTML=ik(ikon);
const st=document.createElement('div');st.className='st';const j=document.createElement('b');j.textContent=judul;const s=document.createElement('span');s.textContent=sub;st.append(j,s);
const a=document.createElement('div');a.className='acts';a.append(...acts);r.append(b,st,a);return r}
const jamStr=w=>new Date(w).toLocaleString('id-ID',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'});

async function muatDevs(){try{devs=await api('/api/devices')}catch(e){devs=[]}tampilDevs()}
function tampilDevs(){
if(devId&&!devs.some(d=>d.id===devId))devId=null;
const s=$('dev');s.replaceChildren(new Option('Pilih perangkat tersimpan',''),...devs.map(d=>new Option(namaDev(d),d.id)));s.value=devId==null?'':String(devId);s.hidden=!devs.length;
$('cnt-dev').textContent=devs.length?devs.length+' perangkat':'Belum ada perangkat';
const cur=devs.find(d=>d.id===devId);$('hdev').hidden=!cur;if(cur)$('hdev').textContent='Perangkat: '+namaDev(cur);
const l=$('dvlist');
if(!devs.length){const e=document.createElement('div');e.className='kosong2';e.textContent='Belum ada perangkat. Tambahkan alat ESP kamu di bawah.';l.replaceChildren(e);return}
l.replaceChildren(...devs.map(d=>sr('cpu',namaDev(d),(d.ip||'IP belum diisi')+(d.terakhir_terlihat?' · terlihat '+jamStr(d.terakhir_terlihat):''),[
tb('Gunakan','plug','',()=>{if(!d.ip){pesan('dv-pesan','Isi alamat IP perangkat ini dulu.',false);return}$('ip').value=d.ip;sambung(d.ip,d.id);pergi('beranda')}),
tb('Ubah','edit','',()=>ubahDev(d),true),
tb('Hapus','trash','bahaya',()=>konfirmasi('Hapus perangkat?','"'+d.nama+'" dihapus dari daftar. Riwayat kejadian tetap tersimpan.','Hapus',()=>KIRIM('DELETE','/api/devices/'+d.id).then(muatDevs).catch(e=>pesan('dv-pesan',galat(e),false))),true)])))}
function resetFormDev(){edDev=null;$('dvf').reset();$('dvf-j').textContent='Tambah perangkat';$('dv-simpan').textContent='Tambah';$('dv-batal').hidden=true}
function ubahDev(d){edDev=d.id;$('dv-nama').value=d.nama;$('dv-ruang').value=d.ruangan||'';$('dv-ip').value=d.ip||'';$('dvf-j').textContent='Ubah perangkat';$('dv-simpan').textContent='Simpan';$('dv-batal').hidden=false;$('dv-nama').focus()}
$('dv-batal').onclick=()=>{resetFormDev();$('dv-pesan').textContent=''};
$('dvf').onsubmit=async e=>{e.preventDefault();const b={nama:$('dv-nama').value.trim(),ruangan:$('dv-ruang').value.trim()||null,ip:$('dv-ip').value.trim().replace(/^https?:\/\//i,'').replace(/\/.*$/,'')||null};
try{if(edDev){const d=devs.find(x=>x.id===edDev);await KIRIM('PUT','/api/devices/'+edDev,{...b,batas_suhu:d&&d.batas_suhu,batas_jarak:d&&d.batas_jarak,siaga:d&&d.siaga})}else await KIRIM('POST','/api/devices',b);
resetFormDev();pesan('dv-pesan','Tersimpan.',true);await muatDevs()}catch(x){pesan('dv-pesan',galat(x),false)}};
$('dev').onchange=()=>{const d=devs.find(x=>String(x.id)===$('dev').value);if(!d)return;
if(d.ip){$('ip').value=d.ip;sambung(d.ip,d.id)}else{devId=d.id;tampilDevs();$('hint').textContent='Perangkat ini belum punya IP. Isi di Pengaturan > Perangkat.'}};

async function muatKons(){try{kons=await api('/api/contacts');tampilKons()}catch(e){$('cnt-kon').textContent='Gagal memuat kontak';const m=document.createElement('div');m.className='kosong2';m.textContent='Gagal memuat daftar kontak.';$('konlist').replaceChildren(m);pesan('kn-pesan',galat(e),false)}}
function tampilKons(){
$('cnt-kon').textContent=kons.length?kons.length+' kontak':'Belum ada kontak';
const l=$('konlist');
if(!kons.length){const e=document.createElement('div');e.className='kosong2';e.textContent='Belum ada kontak darurat. Tambahkan keluarga atau tetangga yang bisa dihubungi.';l.replaceChildren(e);return}
l.replaceChildren(...kons.map(k=>{
const sw=document.createElement('input');sw.type='checkbox';sw.className='sw';sw.checked=k.aktif;sw.setAttribute('aria-label','Aktif: '+k.nama);
sw.onchange=()=>KIRIM('PUT','/api/contacts/'+k.id,{nama:k.nama,hubungan:k.hubungan,telegram_chat_id:k.telegram_chat_id,whatsapp:k.whatsapp,aktif:sw.checked}).then(muatKons).catch(e=>{sw.checked=!sw.checked;pesan('kn-pesan',galat(e),false)});
const item=document.createElement('article');item.className='contact-card';
const top=document.createElement('div');top.className='contact-top';
const person=document.createElement('div');person.className='contact-person';
const avatar=document.createElement('span');avatar.className='contact-avatar';avatar.textContent=k.nama.trim().split(/\s+/).slice(0,2).map(n=>n.charAt(0)).join('').toUpperCase();
const info=document.createElement('div');info.className='contact-info';const name=document.createElement('b');name.textContent=k.nama;const relation=document.createElement('span');relation.textContent=k.hubungan||'Kontak darurat';info.append(name,relation);person.append(avatar,info);
const edit=tb('Ubah','edit','',()=>ubahKon(k),true);top.append(person,edit);
const bottom=document.createElement('div');bottom.className='contact-bottom';
const phone=document.createElement('span');phone.className='contact-phone';phone.textContent=k.whatsapp?(k.whatsapp.startsWith('62')?'0'+k.whatsapp.slice(2):k.whatsapp):'Nomor telepon belum diisi';
const actions=document.createElement('div');actions.className='contact-actions';
const active=document.createElement('label');active.className='contact-active';active.append(sw,document.createTextNode('Terima alarm'));
actions.append(active);
if(k.whatsapp){const call=document.createElement('a');call.className='btn mini utama';call.href='tel:'+k.whatsapp;call.textContent='Hubungi';actions.append(call)}
if(k.wa_url&&k.wa_url.startsWith('https://wa.me/')){const wa=document.createElement('a');wa.className='btn mini';wa.href=k.wa_url;wa.target='_blank';wa.rel='noopener';wa.textContent='WhatsApp';actions.append(wa)}
actions.append(tb('Hapus','trash','bahaya',()=>konfirmasi('Hapus kontak?','"'+k.nama+'" tidak akan menerima peringatan lagi.','Hapus',()=>KIRIM('DELETE','/api/contacts/'+k.id).then(muatKons).catch(e=>pesan('kn-pesan',galat(e),false))),true));
bottom.append(phone,actions);item.append(top,bottom);return item
}))}
function resetFormKon(){edKon=null;$('kf').reset();$('kf').hidden=true;$('kf-j').textContent='Tambah kontak darurat';$('kn-simpan').textContent='Tambah'}
function bukaFormKon(){resetFormKon();$('kf').hidden=false;$('kf').scrollIntoView({behavior:'smooth',block:'center'});$('kn-nama').focus()}
function ubahKon(k){edKon=k.id;$('kn-nama').value=k.nama;$('kn-hubungan').value=k.hubungan||'';$('kn-tg').value=k.telegram_chat_id||'';$('kn-wa').value=k.whatsapp||'';$('kf-j').textContent='Ubah kontak darurat';$('kn-simpan').textContent='Simpan';$('kf').hidden=false;$('kf').scrollIntoView({behavior:'smooth',block:'center'});$('kn-nama').focus()}
$('kn-tambah').onclick=bukaFormKon;
$('kn-batal').onclick=()=>{resetFormKon();$('kn-pesan').textContent=''};
$('kf').onsubmit=async e=>{e.preventDefault();const b={nama:$('kn-nama').value.trim(),hubungan:$('kn-hubungan').value.trim()||null,telegram_chat_id:$('kn-tg').value.trim()||null,whatsapp:$('kn-wa').value.trim()||null};
try{if(edKon){const k=kons.find(x=>x.id===edKon);await KIRIM('PUT','/api/contacts/'+edKon,{...b,aktif:k?k.aktif:true})}else await KIRIM('POST','/api/contacts',b);
resetFormKon();pesan('kn-pesan','Tersimpan.',true);await muatKons()}catch(x){pesan('kn-pesan',galat(x),false)}};

function catatBaca(d){const k=Date.now();if(k-tBaca<30000)return;tBaca=k;
KIRIM('POST','/api/readings',{device_id:devId,suhu:num(d.suhu)?d.suhu:null,lembap:num(d.lembap)?d.lembap:null,jarak:d.jarak>=999?null:d.jarak}).catch(()=>{})}
async function muatHist(){try{const l=await api('/api/readings?jam='+$('hjam').value+(devId?'&device_id='+devId:''));gambarHist(l)}catch(e){}}
function gambarHist(l){const p=l.filter(x=>num(x.suhu));
if(!p.length){$('chh').setAttribute('points','');$('hist-ket').textContent='Belum ada data. Data tersimpan tiap 30 detik saat alat terhubung.';return}
const v=p.map(x=>x.suhu),mn=Math.min(...v),mx=Math.max(...v),r=(mx-mn)||1,n=p.length;
const pts=n===1?[[0,50],[300,50]]:p.map((x,i)=>[i*300/(n-1),90-(x.suhu-mn)/r*80]);
$('chh').setAttribute('points',pts.map(a=>a[0].toFixed(1)+','+a[1].toFixed(1)).join(' '));
const maks=Math.max(...p.map(x=>num(x.suhu_maks)?x.suhu_maks:x.suhu));
$('hist-ket').textContent='Terendah '+mn.toFixed(1)+' °C · Tertinggi '+maks.toFixed(1)+' °C · '+n+' titik'}
$('hjam').onchange=muatHist;

// ---- tampilan dan pengaturan ----
const gelapSistem=matchMedia('(prefers-color-scheme:dark)');
function tema(){const v=$('tema').value;document.documentElement.classList.toggle('gelap',v==='gelap'||(v==='auto'&&gelapSistem.matches))}
$('tema').value=ambil('tema','terang');gelapSistem.onchange=tema;tema();
$('tema').onchange=()=>{simpan('tema',$('tema').value);tema()};
$('suara').checked=ambil('suara',false);$('suara').onchange=()=>{simpan('suara',$('suara').checked);bip()};
$('notif').checked=ambil('notif',false)&&window.Notification?.permission==='granted';
$('notif').onchange=async()=>{const c=$('notif');if(c.checked){if(!window.Notification||await Notification.requestPermission()!=='granted'){c.checked=false;alert('Notifikasi tidak diizinkan atau tidak didukung browser ini.')}else await navigator.serviceWorker?.register('/sw.js').catch(()=>{})}simpan('notif',c.checked)};
function sapa(n){const nm=n||CFG.user.nama;$('siapa').textContent=n?'Halo, '+n:'Dashboard';$('pnama').value=n;$('unama').textContent=nm;$('uemail').textContent=CFG.user.email;$('avatar').textContent=nm.trim().charAt(0).toUpperCase()||'S'}
$('pnama').onchange=()=>{const n=$('pnama').value.trim();sapa(n);simpan('nama',n)};
const INDUK={statistik:'beranda',bantuan:'pengaturan',perangkat:'pengaturan',kontak:'pengaturan'};
function pergi(k){document.querySelectorAll('[data-hal]').forEach(s=>s.hidden=s.dataset.hal!==k);
document.querySelectorAll('.nv').forEach(b=>b.toggleAttribute('aria-current',b.dataset.ke===(INDUK[k]||k)));
document.querySelectorAll('.nv[aria-current]').forEach(b=>b.setAttribute('aria-current','page'));scrollTo(0,0)}
document.addEventListener('click',e=>{const b=e.target.closest('[data-ke]');if(b)pergi(b.dataset.ke)});
$('f').onsubmit=e=>{e.preventDefault();$('ip').blur();sambung($('ip').value)};
$('bd').onclick=()=>{ganti(true,'');tampilDevs();mode('Mode demo');$('hint').textContent='Ini data contoh, bukan dari alatmu. Tidak disimpan ke riwayat.';tick()};
$('reset').onclick=resetStat;
$('tg-status').textContent=CFG.tg?'Bot Telegram aktif':'Konfigurasi Telegram belum lengkap';
$('tg-tes').onclick=async()=>{$('tg-pesan').textContent='Mengirim...';try{const r=await api('/api/telegram/test',{method:'POST'});
$('tg-pesan').textContent={terkirim:'Pesan tes terkirim. Cek Telegram kamu.',nonaktif:'Tambahkan TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID di Variables Railway, atau tambahkan kontak Telegram aktif.',gagal:'Gagal mengirim. Cek token, Chat ID, dan pastikan sudah menekan Start di bot.'}[r.hasil]||'Selesai.'}catch(e){$('tg-pesan').textContent='Gagal menghubungi server.'}};
$('keluar').onclick=()=>konfirmasi('Keluar dari akun?','Kamu perlu memasukkan kata sandi lagi untuk membuka dashboard.','Keluar',async()=>{try{await fetch('/logout',{method:'POST',headers:{'X-CSRF-TOKEN':csrf}})}catch(e){}location.href='/login'});
if(CFG.wa){$('wa').href=CFG.wa;$('wa').hidden=false}else $('wa-kosong').hidden=false;

resetStat();sapa(ambil('nama',''));muatRiwayat();
Promise.all([muatDevs(),muatKons()]).then(()=>{ipTersimpan=ambil('ip','');if(ipTersimpan)sambung(ipTersimpan,ambil('dev',null));else{$('hint').textContent='Masukkan IP yang tampil di Serial Monitor, atau coba Demo.';muatHist()}});
setInterval(tick,1000);setInterval(muatHist,60000);
</script>@endverbatim
</body></html>
