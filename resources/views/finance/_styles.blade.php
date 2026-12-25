{{-- Gaya khusus halaman Project Finance; mode gelap mengikuti data-mode seperti halaman lain. --}}
<style>
.pf { --card:#fff; --ink:#111827; --muted:#5b6475; --line:#e8ebf1; --soft:#f5f7fb; --income:#257de0; --expense:#f47230;
      --good:#047857; --bad:#c81e1e; --good-bar:#10b981; --bad-bar:#ef4444; --good-soft:#ecfdf5; --bad-soft:#fef2f2;
      --warn:#92400e; --warn-soft:#fffbeb; --accent:#155dfc; color:var(--ink); }
html[data-mode="dark"] .pf { --card:#130a27; --ink:#f0ebff; --muted:#b3a6d6; --line:rgba(167,139,250,.16); --soft:rgba(167,139,250,.08);
      --income:#338ced; --expense:#e76624; --good:#34d399; --bad:#f87171; --good-soft:rgba(16,185,129,.12); --bad-soft:rgba(239,68,68,.12);
      --warn:#fcd34d; --warn-soft:rgba(245,158,11,.12); --accent:#7aa7ff; }
.pf a:focus-visible, .pf button:focus-visible, .pf select:focus-visible, .pf summary:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }
.pf-muted { color:var(--muted); } .pf-good { color:var(--good); } .pf-bad { color:var(--bad); }
.pf-num { font-variant-numeric:tabular-nums; white-space:nowrap; }
.pf-link { color:var(--accent); font-weight:600; } .pf-link:hover { text-decoration:underline; }

.pf-head { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:16px; }
.pf-head h1 { font-size:28px; line-height:1.15; font-weight:800; letter-spacing:-.025em; }
.pf-tools { display:flex; gap:8px; }
.pf-control { height:38px; padding:0 14px; border-radius:10px; border:1px solid var(--line); background:var(--card); color:var(--ink); font-size:13px; font-weight:600; display:inline-flex; align-items:center; cursor:pointer; }
.pf-primary { background:#155dfc; border-color:#155dfc; color:#fff; } .pf-primary:hover { background:#1447e6; }
.pf-tabs { display:flex; gap:24px; border-bottom:1px solid var(--line); }
.pf-tabs a { padding:10px 0; margin-bottom:-1px; font-size:14px; font-weight:600; color:var(--muted); border-bottom:2px solid transparent; }
.pf-tabs a[aria-current] { color:var(--ink); border-color:var(--accent); }
.pf-count { margin-left:4px; padding:1px 7px; border-radius:99px; background:var(--warn-soft); color:var(--warn); font-size:12px; }

.pf-card { background:var(--card); border:1px solid var(--line); border-radius:20px; }
.pf-card h2 { font-size:16px; font-weight:700; letter-spacing:-.01em; }
.pf-notice { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px 16px; padding:12px 18px; border-radius:12px; background:var(--warn-soft); color:var(--warn); font-size:13px; }
.pf-notice a { font-weight:700; text-decoration:underline; }

/* Pemasukan - Pengeluaran = Laba */
.pf-sum { display:grid; grid-template-columns:auto auto auto auto minmax(0,1fr); align-items:center; gap:20px; padding:24px; }
.pf-sum dt { display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:var(--muted); }
.pf-sum dd { margin-top:4px; font-size:22px; font-weight:700; letter-spacing:-.02em; }
.pf-op { font-size:24px; font-weight:500; color:var(--muted); }
.pf-key { width:10px; height:10px; border-radius:3px; flex:none; }
.pf-key-line { width:16px; height:2px; border-radius:2px; background:var(--ink); flex:none; }
.pf-result { padding:18px 22px; border-radius:14px; background:var(--soft); }
.pf-result.is-good { background:var(--good-soft); } .pf-result.is-bad { background:var(--bad-soft); }
.pf-result dd { font-size:clamp(28px,3.4vw,40px); line-height:1.1; font-weight:800; letter-spacing:-.035em; }
.pf-result p { margin-top:6px; font-size:13px; color:var(--muted); }
.pf-chart { padding:4px 24px 20px; } .pf-chart-box { height:300px; }
.pf-trio { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:20px; }
.pf-trio > section { padding:20px 24px; } .pf-trio .pf-hint { margin-top:2px; font-size:12px; color:var(--muted); }
.pf-big { margin-top:14px; font-size:24px; font-weight:800; letter-spacing:-.025em; }
.pf-stack { display:flex; gap:2px; height:10px; margin:12px 0 14px; border-radius:99px; background:var(--line); overflow:hidden; } .pf-stack i { min-width:3px; }
.pf-rows > div { display:flex; align-items:center; gap:8px; padding:5px 0; font-size:13px; } .pf-rows dt { flex:1; min-width:0; color:var(--muted); } .pf-rows dd { font-weight:600; }
.pf-cat { padding:6px 0; font-size:13px; } .pf-cat > div { display:flex; justify-content:space-between; gap:12px; }
.pf-cat .pf-meter { width:100%; } .pf-cat .pf-meter i { background:var(--expense); }
.pf-foot { padding:14px 24px; border-top:1px solid var(--line); font-size:13px; color:var(--muted); }
.pf-foot strong { color:var(--ink); }
.pf summary { cursor:pointer; font-size:13px; font-weight:600; color:var(--accent); }

.pf-table { width:100%; min-width:860px; font-size:13px; border-collapse:collapse; }
.pf .pf-table tr th { padding:10px 12px; text-align:right; font-size:12px; font-weight:600; color:var(--muted) !important; white-space:nowrap; }
.pf-table td { padding:14px 12px; text-align:right; border-top:1px solid var(--line); }
.pf .pf-table tr :is(th,td):first-child { text-align:left; padding-left:24px; } .pf .pf-table tr :is(th,td):last-child { padding-right:24px; }
.pf-table tfoot td { font-weight:700; background:var(--soft); }
.pf-table.is-compact { min-width:0; } .pf-table.is-compact td { padding-block:8px; }
.pf-name { font-weight:700; color:var(--ink); } a.pf-name:hover { color:var(--accent); }
/* Batang laba/rugi dari garis nol di tengah: kiri rugi, kanan untung */
.pf-bar { position:relative; display:block; width:160px; height:10px; margin-left:auto; }
.pf-bar::before { content:""; position:absolute; left:50%; top:-4px; bottom:-4px; width:1px; background:var(--muted); opacity:.5; }
.pf-bar i { position:absolute; top:0; bottom:0; }
.pf-bar .up { left:calc(50% + 1px); background:var(--good-bar); border-radius:0 4px 4px 0; }
.pf-bar .down { right:50%; background:var(--bad-bar); border-radius:4px 0 0 4px; }
.pf-meter { display:block; width:88px; height:6px; margin:6px 0 0 auto; border-radius:99px; background:var(--line); overflow:hidden; }
.pf-meter i { display:block; height:100%; border-radius:99px; background:var(--accent); } .pf-meter i.over { background:var(--bad-bar); }

.pf-list > li { display:flex; flex-wrap:wrap; align-items:center; gap:8px 16px; padding:14px 24px; border-top:1px solid var(--line); font-size:13px; }
.pf-section { padding:20px 24px 16px; } .pf-section p { margin-top:2px; font-size:13px; color:var(--muted); max-width:70ch; }
.pf-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr)); gap:20px; align-items:start; }
.pf-empty { padding:56px 24px; text-align:center; font-size:14px; color:var(--muted); } .pf-empty strong { display:block; margin-bottom:4px; font-size:16px; color:var(--ink); }

@media (max-width:1100px) {
    .pf-sum { grid-template-columns:auto auto minmax(0,1fr); } .pf-sum .pf-op-eq { display:none; } .pf-result { grid-column:1/-1; }
}
@media (max-width:560px) {
    .pf-sum { padding:18px; gap:12px; } .pf-sum dd { font-size:17px; } .pf-result dd { font-size:28px; } .pf-chart { padding-inline:12px; } .pf-chart-box { height:240px; }
    .pf-tools { width:100%; } .pf-tools .pf-control { flex:1; justify-content:center; }
}
</style>
