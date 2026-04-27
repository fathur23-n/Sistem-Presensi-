<?php
date_default_timezone_set('Asia/Jakarta');
$setting    = DB::table('global_settings')->first() ?? [];
$faceWajib  = !empty($setting['face_wajib']);
$blinkWajib = !empty($setting['blink_wajib']);
$faceThres  = (float)($setting['face_threshold'] ?? 0.45);
$namaRs     = $setting['nama_instansi'] ?? 'RS Emma Mojokerto';
$footerText = $setting['kiosk_footer_text'] ?? 'Selamat datang di RS Emma Mojokerto — Layanan Kesehatan Terbaik untuk Anda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Absensi Mandiri — <?= htmlspecialchars($namaRs) ?></title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --primary: #1a73e8;
  --success: #22c55e;
  --warning: #f59e0b;
  --danger:  #ef4444;
  --info:    #06b6d4;
  --bg:      #060f1e;
  --surface: #0e1f3a;
  --card:    #152847;
  --card2:   #1a3055;
  --border:  #1e3d6e;
  --text:    #e8f0fe;
  --muted:   #6b8fc7;
}
html, body { height: 100%; background: var(--bg); color: var(--text);
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; overflow: hidden; }
#app { height: 100vh; display: flex; flex-direction: column; }

/* ══ TOPBAR ═══════════════════════════════════════════ */
.kiosk-top {
  background: linear-gradient(135deg, #1557b0 0%, #0d3d8c 100%);
  padding: 0 32px; height: 64px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: space-between;
  box-shadow: 0 4px 24px rgba(0,0,0,.5); z-index: 10;
}
.kiosk-brand { display: flex; align-items: center; gap: 12px; }
.kiosk-brand-icon { font-size: 28px; }
.kiosk-brand-text { font-size: 20px; font-weight: 800; color: #fff; line-height: 1; }
.kiosk-brand-text span { display: block; font-size: 12px; font-weight: 400; opacity: .7; margin-top: 2px; }
.kiosk-jam { font-size: 34px; font-weight: 900; color: #fff; font-variant-numeric: tabular-nums; letter-spacing: 2px; }

/* ══ TAB BAR ══════════════════════════════════════════ */
.kiosk-tabs {
  background: #08152a; border-bottom: 1px solid var(--border);
  display: flex; flex-shrink: 0; height: 56px;
}
.ktab {
  flex: 1; cursor: pointer; font-size: 14px; font-weight: 700;
  color: var(--muted); border: none; background: none;
  border-bottom: 3px solid transparent; margin-bottom: -1px;
  transition: all .2s; display: flex; align-items: center;
  justify-content: center; gap: 8px;
}
.ktab .ktab-icon { font-size: 18px; }
.ktab.active { color: #60a5fa; border-bottom-color: var(--primary); background: rgba(26,115,232,.07); }
.ktab .badge-count {
  background: var(--success); color: #fff; border-radius: 12px;
  padding: 2px 10px; font-size: 12px; font-weight: 800;
}

/* ══ CONTENT AREA ═════════════════════════════════════ */
.kiosk-content { flex: 1; overflow: hidden; display: flex; flex-direction: column; }
.ktab-panel    { display: none; flex: 1; overflow: hidden; }
.ktab-panel.active { display: flex; flex-direction: column; }

/* ══ PANEL ABSEN — SPLIT LAYOUT ═══════════════════════ */
#panel-absen { flex-direction: row !important; overflow: hidden; }

/* Left sidebar — branding + info */
.absen-sidebar {
  width: 300px; flex-shrink: 0; background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column; padding: 32px 24px;
  gap: 20px; overflow-y: auto;
}
.sidebar-datetime {
  text-align: center; padding: 20px 12px;
  background: linear-gradient(135deg, rgba(26,115,232,.15), rgba(6,182,212,.08));
  border-radius: 16px; border: 1px solid rgba(96,165,250,.2);
}
.sidebar-date  { font-size: 13px; color: var(--muted); font-weight: 600; margin-bottom: 6px; }
.sidebar-clock { font-size: 38px; font-weight: 900; color: #60a5fa; font-variant-numeric: tabular-nums; letter-spacing: 2px; line-height: 1; }

.sidebar-step {
  display: flex; align-items: flex-start; gap: 12px;
  padding: 12px; border-radius: 12px;
  background: rgba(255,255,255,.03); border: 1px solid var(--border);
}
.step-num {
  width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
  background: var(--primary); color: #fff; font-size: 13px; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
}
.step-text { font-size: 13px; color: var(--muted); line-height: 1.5; }
.step-text b { color: var(--text); font-weight: 700; }

.sidebar-tips {
  margin-top: auto; padding: 12px 14px;
  background: rgba(245,158,11,.08); border: 1px solid rgba(245,158,11,.2);
  border-radius: 12px; font-size: 12px; color: #fcd34d; line-height: 1.6;
}

/* Right content — main interaction */
.absen-main {
  flex: 1; overflow-y: auto; padding: 32px 40px;
  display: flex; flex-direction: column; justify-content: center;
}
.absen-main-inner { max-width: 600px; margin: 0 auto; width: 100%; }

/* ══ NIP INPUT ════════════════════════════════════════ */
.nip-hint {
  text-align: center; font-size: 14px; color: var(--muted);
  margin-top: -6px; margin-bottom: 16px; transition: all .2s;
}
.nip-field-wrap { position: relative; margin-bottom: 14px; }
.nip-input {
  width: 100%; background: var(--surface); border: 2px solid var(--border);
  border-radius: 16px; padding: 20px 60px 20px 24px;
  font-size: 32px; color: var(--text); font-weight: 900;
  letter-spacing: 10px; text-align: center; outline: none;
  transition: border-color .2s, box-shadow .2s; cursor: pointer;
}
.nip-input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(26,115,232,.2); }
.nip-input::placeholder { font-size: 16px; letter-spacing: 0; font-weight: 500; color: var(--muted); }
.nip-eye-btn {
  position: absolute; right: 20px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer; color: var(--muted);
  font-size: 24px; padding: 6px; transition: color .2s; line-height: 1;
}
.nip-eye-btn:hover { color: var(--text); }

/* ══ BUTTONS ══════════════════════════════════════════ */
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  padding: 16px 24px; border-radius: 14px; border: none; cursor: pointer;
  font-size: 17px; font-weight: 800; transition: all .15s; outline: none;
}
.btn-xl { padding: 20px 28px; font-size: 20px; border-radius: 16px; }
.btn-primary   { background: linear-gradient(135deg,#1a73e8,#1254cc); color: #fff; box-shadow: 0 4px 20px rgba(26,115,232,.35); }
.btn-success   { background: linear-gradient(135deg,#22c55e,#16a34a); color: #fff; box-shadow: 0 4px 20px rgba(34,197,94,.35); }
.btn-warning   { background: linear-gradient(135deg,#f59e0b,#d97706); color: #000; box-shadow: 0 4px 20px rgba(245,158,11,.3); }
.btn-danger    { background: linear-gradient(135deg,#ef4444,#b91c1c); color: #fff; }
.btn-secondary { background: var(--card2); color: var(--text); border: 1px solid var(--border); box-shadow: none; }
.btn-ghost     { background: transparent; color: var(--muted); border: 1px solid var(--border); }
.btn-block     { width: 100%; }
.btn:disabled  { opacity: .35; cursor: not-allowed; box-shadow: none; }
.btn:active:not(:disabled) { transform: scale(.97); box-shadow: none; }

/* ══ USER INFO SCREEN ════════════════════════════════ */
.user-header {
  display: flex; align-items: center; gap: 18px;
  padding: 20px 24px; background: var(--card2); border-radius: 16px;
  border: 1px solid var(--border); margin-bottom: 20px;
}
.user-avatar {
  width: 72px; height: 72px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, #1a73e8, #6366f1);
  display: flex; align-items: center; justify-content: center;
  font-size: 30px; font-weight: 900; box-shadow: 0 4px 16px rgba(26,115,232,.4);
}
.user-nama { font-size: 22px; font-weight: 900; line-height: 1.2; }
.user-sub  { font-size: 14px; color: var(--muted); margin-top: 5px; }
.user-status-tag {
  margin-left: auto; flex-shrink: 0;
  padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 800;
}
.status-tag-ok    { background: rgba(34,197,94,.15); color: #86efac; border: 1px solid rgba(34,197,94,.3); }
.status-tag-ready { background: rgba(26,115,232,.15); color: #93c5fd; border: 1px solid rgba(26,115,232,.3); }

/* Jadwal grid */
.jadwal-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; margin-bottom: 20px; }
.jadwal-card {
  padding: 16px 18px; border-radius: 14px; border: 1px solid var(--border);
  background: var(--card); position: relative; overflow: hidden;
}
.jadwal-card::before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; border-radius:4px 0 0 4px; }
.jadwal-card.selesai   { background: rgba(20,83,45,.25); border-color: rgba(34,197,94,.3); }
.jadwal-card.selesai::before { background: #22c55e; }
.jadwal-card.sebagian  { background: rgba(30,58,95,.35); border-color: rgba(59,130,246,.3); }
.jadwal-card.sebagian::before { background: #3b82f6; }
.jadwal-card.belum     { background: var(--card); }
.jadwal-card.belum::before { background: var(--border); }
.jadwal-shift { font-size: 17px; font-weight: 800; }
.jadwal-jam   { font-size: 14px; color: var(--muted); margin-top: 3px; }
.jadwal-boleh { font-size: 12px; color: #60a5fa; margin-top: 6px; font-weight: 600; }
.jadwal-badge {
  position: absolute; top: 12px; right: 12px;
  font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 20px;
}
.badge-selesai  { background: rgba(34,197,94,.2);  color: #86efac; }
.badge-sebagian { background: rgba(59,130,246,.2);  color: #93c5fd; }
.badge-belum    { background: rgba(107,143,199,.1); color: var(--muted); }
.jadwal-absen-info { font-size: 12px; color: #86efac; margin-top: 6px; font-weight: 600; }

/* Action buttons row */
.action-row { display: flex; gap: 12px; flex-wrap: wrap; }
.action-row .btn { flex: 1; min-width: 180px; }

/* ══ KAMERA ════════════════════════════════════════════ */
.face-wrap {
  position: relative; border-radius: 16px; overflow: hidden;
  background: #000; max-height: 55vh; aspect-ratio: 4/3;
  display: flex; align-items: center; justify-content: center;
}
.face-video  { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
.face-canvas { position: absolute; inset: 0; width: 100%; height: 100%; transform: scaleX(-1); }
.face-overlay {
  position: absolute; inset: 0; pointer-events: none;
  display: flex; flex-direction: column; align-items: center; justify-content: flex-end; pb-3;
  padding-bottom: 16px;
}
.face-guide {
  position: absolute; top: 50%; left: 50%; transform: translate(-50%,-55%);
  width: 36%; height: 50%; min-width: 130px;
  border: 3px solid rgba(255,255,255,.55); border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%;
  transition: border-color .3s, box-shadow .3s;
}
.face-status-bar {
  background: rgba(0,0,0,.8); backdrop-filter: blur(8px);
  border-radius: 24px; padding: 9px 20px; font-size: 15px; font-weight: 700;
  color: #fff; max-width: 90%; text-align: center;
}
.score-bar  { height: 8px; background: var(--border); border-radius: 4px; overflow: hidden; margin-top: 10px; display: none; }
.score-fill { height: 100%; border-radius: 4px; transition: width .3s, background .3s; }

/* ══ RESULT SCREEN ════════════════════════════════════ */
.result-container {
  display: flex; align-items: center; justify-content: center;
  flex: 1; padding: 20px; animation: fadeUp .35s ease;
}
@keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:none; } }
.result-card {
  background: var(--card); border: 1px solid var(--border);
  border-radius: 24px; padding: 32px; width: 100%; max-width: 640px;
  text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,.4);
}
.result-icon-big { font-size: 72px; margin-bottom: 4px; line-height: 1; }
.result-nama { font-size: 22px; font-weight: 900; }
.result-nip  { font-size: 14px; color: var(--muted); margin-top: 4px; margin-bottom: 20px; }
.result-jam  {
  font-size: 80px; font-weight: 900; font-variant-numeric: tabular-nums; line-height: 1;
  margin-bottom: 4px;
}
.result-jam.masuk  { color: #22c55e; filter: drop-shadow(0 0 20px rgba(34,197,94,.5)); }
.result-jam.pulang { color: #06b6d4; filter: drop-shadow(0 0 20px rgba(6,182,212,.5)); }
.result-jam.error  { color: var(--danger); }
.result-tgl  { font-size: 16px; color: var(--muted); font-weight: 600; margin-bottom: 20px; }
.result-grid {
  display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px;
}
.result-cell {
  background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px;
}
.result-cell.full { grid-column: 1/-1; }
.result-cell-label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .07em; margin-bottom: 6px; }
.result-cell-val   { font-size: 16px; font-weight: 800; }
.result-cell-val.ok   { color: #22c55e; }
.result-cell-val.warn { color: #f59e0b; }
.result-cell-val.info { color: #06b6d4; }
.result-notif {
  padding: 12px 16px; border-radius: 12px; font-size: 14px; font-weight: 600;
  display: flex; align-items: center; gap: 10px; margin-bottom: 8px; text-align: left;
}
.notif-warn { background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.3); color: #fcd34d; }
.notif-info { background: rgba(6,182,212,.1);  border: 1px solid rgba(6,182,212,.3);  color: #93c5fd; }
.notif-ok   { background: rgba(34,197,94,.1);  border: 1px solid rgba(34,197,94,.3);  color: #86efac; }
.countdown-bar  { height: 5px; background: var(--border); border-radius: 3px; overflow: hidden; margin: 14px 0; }
.countdown-fill { height: 100%; background: linear-gradient(90deg,#1a73e8,#06b6d4); border-radius: 3px; }

/* ══ REKAP TABS ════════════════════════════════════════ */
.rekap-info-panel {
  width: 260px; flex-shrink: 0; background: var(--surface);
  border-right: 1px solid var(--border);
  padding: 24px 20px; overflow-y: auto;
  display: flex; flex-direction: column; gap: 14px;
}
.rip-title  { font-size: 14px; font-weight: 800; color: #60a5fa; margin-bottom: 4px; }
.rip-item   { display: flex; gap: 12px; align-items: flex-start; font-size: 13px; color: var(--muted); line-height: 1.5; }
.rip-item b { color: var(--text); }
.rip-icon   { width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; }
.rip-divider{ border: none; border-top: 1px solid var(--border); margin: 2px 0; }
.rip-tip    { background: rgba(26,115,232,.08); border: 1px solid rgba(96,165,250,.2); border-radius: 10px; padding: 10px 12px; font-size: 12px; color: var(--muted); line-height: 1.6; }
.rip-tip b  { color: #93c5fd; }
.rekap-layout { display: flex; flex-direction: column; flex: 1; overflow: hidden; padding: 0; }
.rekap-top { padding: 20px 28px 0; flex-shrink: 0; }
.rekap-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.rekap-title  { font-size: 20px; font-weight: 900; }
.rekap-count  { font-size: 15px; font-weight: 800; padding: 6px 18px; border-radius: 20px; }
.rekap-count.masuk  { background: rgba(20,83,45,.4); color: #86efac; border: 1px solid rgba(34,197,94,.3); }
.rekap-count.pulang { background: rgba(30,58,95,.4); color: #93c5fd; border: 1px solid rgba(59,130,246,.3); }
.filter-bar {
  display: grid; grid-template-columns: 1fr auto auto; gap: 12px;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 16px; padding: 16px; margin-bottom: 12px;
  align-items: end;
}
.filter-group label { font-size: 11px; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: .07em; display: block; margin-bottom: 6px; }
.filter-input {
  background: var(--card); border: 2px solid var(--border); border-radius: 12px;
  padding: 11px 14px; color: var(--text); font-size: 15px; outline: none; width: 100%;
  transition: border-color .2s;
}
.filter-input:focus { border-color: var(--primary); }
.filter-info { font-size: 13px; color: var(--muted); font-weight: 600; padding: 0 4px 2px; }
.rekap-list { flex: 1; overflow-y: auto; padding: 0 28px 20px; }
.rekap-item {
  display: grid; grid-template-columns: auto 1fr auto; align-items: center;
  gap: 16px; background: var(--card); border: 1px solid var(--border);
  border-radius: 16px; padding: 16px 20px; margin-bottom: 10px;
  border-left: 5px solid transparent; transition: background .15s;
}
.rekap-item:hover { background: var(--card2); }
.rekap-item.masuk       { border-left-color: #22c55e; }
.rekap-item.pulang      { border-left-color: #06b6d4; }
.rekap-item.terlambat   { border-left-color: #f59e0b; }
.rekap-item.nojadwal    { border-left-color: #ef4444; }
.rekap-avatar {
  width: 52px; height: 52px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; font-weight: 900;
}
.rekap-avatar.masuk  { background: linear-gradient(135deg,#14532d,#166534); color: #86efac; }
.rekap-avatar.pulang { background: linear-gradient(135deg,#1e3a5f,#1d4ed8); color: #93c5fd; }
.rekap-info { flex: 1; min-width: 0; }
.rekap-nama  { font-size: 16px; font-weight: 800; line-height: 1.3; }
.rekap-sub   { font-size: 13px; color: var(--muted); margin-top: 3px; }
.rekap-shift { font-size: 12px; color: #60a5fa; margin-top: 4px; font-weight: 700; }
.rekap-time  { text-align: right; flex-shrink: 0; }
.rekap-jam   { font-size: 26px; font-weight: 900; }
.rekap-jam.masuk-ok  { color: #22c55e; }
.rekap-jam.pulang-ok { color: #06b6d4; }
.rekap-jam.telat     { color: #f59e0b; }
.rekap-tgl   { font-size: 12px; color: var(--muted); font-weight: 600; margin-top: 3px; }
.badge { font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: 10px; margin-left: 6px; }
.badge-telat   { background: rgba(120,53,15,.6); color: #fcd34d; }
.badge-oncall  { background: rgba(76,29,149,.6); color: #c4b5fd; }
.badge-nojadwal{ background: rgba(127,29,29,.6); color: #fca5a5; }
.empty-state { text-align: center; padding: 60px 20px; color: var(--muted); font-size: 16px; }
.empty-state .empty-icon { font-size: 56px; margin-bottom: 14px; }
.spinner { display: inline-block; width: 24px; height: 24px; border: 3px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* ══ NUMPAD OVERLAY ════════════════════════════════════ */
.numpad-overlay {
  position: fixed; inset: 0; z-index: 2000;
  display: none; align-items: flex-end; justify-content: center;
  background: rgba(0,0,0,.75); backdrop-filter: blur(6px);
}
.numpad-overlay.open { display: flex; }
.numpad-popup {
  background: var(--card); border-top: 2px solid var(--border);
  border-radius: 24px 24px 0 0; padding: 22px;
  width: 100%; max-width: 480px;
  animation: slideUp .2s ease; box-shadow: 0 -16px 60px rgba(0,0,0,.5);
}
@keyframes slideUp { from { transform: translateY(100%); opacity:0; } to { transform: translateY(0); opacity:1; } }
.np-display {
  background: var(--surface); border: 2px solid var(--border); border-radius: 14px;
  padding: 18px; font-size: 36px; font-weight: 900; letter-spacing: 12px;
  text-align: center; color: var(--text); margin-bottom: 18px;
  min-height: 76px; display: flex; align-items: center; justify-content: center;
  transition: border-color .2s;
}
.np-display.active { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,115,232,.2); }
.np-display .ph { font-size: 16px; font-weight: 500; color: var(--muted); letter-spacing: 0; }
.np-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; margin-bottom: 12px; }
.np-key {
  background: var(--card2); border: 1px solid var(--border); border-radius: 14px;
  padding: 18px 0; font-size: 28px; font-weight: 800; color: var(--text);
  cursor: pointer; text-align: center; transition: all .1s;
  user-select: none; box-shadow: 0 3px 0 rgba(0,0,0,.4);
}
.np-key:active { transform: scale(.92); box-shadow: none; background: var(--primary); }
.np-key.del   { color: #f59e0b; font-size: 22px; }
.np-key.close { background: #1a2744; color: var(--muted); font-size: 18px; }
.np-key.close:active { background: #2d3a50; }
.np-ok {
  width: 100%; padding: 18px; font-size: 20px; font-weight: 900; border-radius: 16px;
  background: linear-gradient(135deg,#22c55e,#16a34a); color: #fff; border: none;
  cursor: pointer; box-shadow: 0 6px 20px rgba(34,197,94,.35); transition: all .15s;
}
.np-ok:active { transform: scale(.97); box-shadow: none; }

/* ══ ALERTS ════════════════════════════════════════════ */
.alert { padding: 12px 16px; border-radius: 12px; font-size: 14px; font-weight: 600; margin-bottom: 10px; }
.alert-warning { background: rgba(120,53,15,.25); border: 1px solid rgba(245,158,11,.3); color: #fcd34d; }
.alert-success { background: rgba(20,83,45,.25);  border: 1px solid rgba(34,197,94,.3);  color: #86efac; }
.alert-danger  { background: rgba(127,29,29,.25); border: 1px solid rgba(239,68,68,.3);  color: #fca5a5; }
.alert-info    { background: rgba(30,58,95,.3);   border: 1px solid rgba(59,130,246,.3); color: #93c5fd; }

/* ══ FOOTER ════════════════════════════════════════════ */
.kiosk-footer { background: linear-gradient(90deg,#1254cc,#0e47a1); height: 38px; flex-shrink: 0; overflow: hidden; display: flex; align-items: center; }
.ticker-wrap  { flex: 1; overflow: hidden; white-space: nowrap; }
.ticker-text  { display: inline-block; color: #fff; font-size: 15px; font-weight: 700; padding-left: 100%; animation: ticker 32s linear infinite; letter-spacing: .3px; }
@keyframes ticker { 0% { transform: translateX(0); } 100% { transform: translateX(-100%); } }

.mt-2 { margin-top: 10px; }
.mt-3 { margin-top: 16px; }
</style>
</head>
<body>
<div id="app">

  <!-- TOPBAR -->
  <div class="kiosk-top">
    <div class="kiosk-brand">
      <div class="kiosk-brand-icon">🏥</div>
      <div class="kiosk-brand-text">
        <?= htmlspecialchars($namaRs) ?>
        <span>Absensi Mandiri Karyawan</span>
      </div>
    </div>
    <div class="kiosk-jam" id="jam-kiosk">--:--</div>
  </div>

  <!-- TABS -->
  <div class="kiosk-tabs">
    <button class="ktab active" onclick="switchTab('absen')" id="ktab-absen">
      <span class="ktab-icon">📋</span> Absen
    </button>
    <button class="ktab" onclick="switchTab('masuk')" id="ktab-masuk">
      <span class="ktab-icon">🌅</span> Sudah Masuk
      <span class="badge-count" id="badge-masuk">0</span>
    </button>
    <button class="ktab" onclick="switchTab('pulang')" id="ktab-pulang">
      <span class="ktab-icon">🌆</span> Sudah Pulang
      <span class="badge-count" id="badge-pulang" style="background:var(--info)">0</span>
    </button>
  </div>

  <!-- CONTENT -->
  <div class="kiosk-content">

    <!-- ═══ TAB ABSEN ═══════════════════════════════════ -->
    <div class="ktab-panel active" id="panel-absen">

      <!-- Sidebar kiri -->
      <div class="absen-sidebar">
        <!-- Tanggal & jam besar gantikan logo duplikat -->
        <div class="sidebar-datetime">
          <div class="sidebar-date" id="sidebar-date">—</div>
          <div class="sidebar-clock" id="sidebar-clock">--:--:--</div>
        </div>

        <div class="sidebar-step">
          <div class="step-num">1</div>
          <div class="step-text"><b>Masukkan NIP</b><br>Ketuk kolom NIP lalu masukkan nomor induk pegawai Anda</div>
        </div>
        <div class="sidebar-step">
          <div class="step-num">2</div>
          <div class="step-text"><b>Verifikasi Wajah</b><br>Hadapkan wajah ke kamera dan kedipkan mata sekali</div>
        </div>
        <div class="sidebar-step">
          <div class="step-num">3</div>
          <div class="step-text"><b>Selesai</b><br>Absensi tercatat otomatis dan notifikasi dikirim ke Anda</div>
        </div>

        <div class="sidebar-tips">
          ⚡ <b>Tips:</b> Pastikan wajah Anda dalam kondisi pencahayaan yang baik dan tidak terhalang.
        </div>
      </div>

      <!-- Area utama kanan -->
      <div class="absen-main">
        <div class="absen-main-inner">

          <!-- Step 1: NIP -->
          <div id="step-nip">
            <div style="display:flex;align-items:stretch;margin-bottom:10px;border-radius:16px;overflow:hidden;border:2px solid var(--border)">
              <div style="background:var(--card2);padding:0 20px;display:flex;align-items:center;flex-shrink:0;border-right:2px solid var(--border)">
                <div style="text-align:center">
                  <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;white-space:nowrap">NIP</div>
                  <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;white-space:nowrap">Pegawai</div>
                </div>
              </div>
              <div class="nip-field-wrap" style="flex:1;margin-bottom:0">
                <input type="password" id="nip-input" class="nip-input"
                       placeholder="Ketik NIP"
                       maxlength="20" autocomplete="off" readonly
                       onclick="bukaNumpad()"
                       style="border:none;border-radius:0;letter-spacing:4px;font-size:26px;padding-left:20px">
                <button class="nip-eye-btn" onclick="toggleNipVisibility()" id="nip-eye-btn">👁️</button>
              </div>
            </div>
            <div id="nip-hint" class="nip-hint">Ketuk kolom di atas lalu masukkan NIP Anda</div>
            <button class="btn btn-primary btn-block btn-xl" id="btn-cari" onclick="cariUser()"
                    style="display:none">
              🔍 &nbsp; Cari Karyawan
            </button>
            <div id="nip-error" class="alert alert-danger mt-2" style="display:none"></div>
          </div>

          <!-- Step 2: Info User -->
          <div id="step-user" style="display:none">
            <div class="user-header">
              <div class="user-avatar" id="u-avatar">?</div>
              <div style="flex:1;min-width:0">
                <div class="user-nama" id="u-nama">—</div>
                <div class="user-sub"  id="u-sub">—</div>
              </div>
              <div class="user-status-tag status-tag-ready" id="u-tag">Siap Absen</div>
            </div>

            <div class="card-title" style="font-size:12px;color:var(--muted);letter-spacing:.07em;margin-bottom:12px">JADWAL HARI INI</div>
            <div class="jadwal-grid" id="u-jadwal"></div>

            <div id="u-status" style="font-size:14px;color:var(--muted);margin-bottom:16px"></div>
            <div id="u-actions"></div>

          </div>

          <!-- Step 3: Kamera -->
          <div id="step-kamera" style="display:none">
            <div style="font-size:16px;font-weight:700;color:var(--muted);margin-bottom:12px" id="cam-label">📷 Verifikasi Wajah</div>
            <div class="face-wrap">
              <video id="k-video" autoplay playsinline muted class="face-video"></video>
              <canvas id="k-canvas" class="face-canvas"></canvas>
              <div class="face-overlay">
                <div class="face-guide" id="k-guide"></div>
                <div class="face-status-bar" id="k-status">Memulai kamera...</div>
              </div>
            </div>
            <div class="score-bar" id="k-score-bar"><div class="score-fill" id="k-score-fill"></div></div>
            <button class="btn btn-ghost btn-block mt-3" onclick="batalKamera()">✕ &nbsp; Batal</button>
          </div>

        </div><!-- /absen-main-inner -->
      </div><!-- /absen-main -->

      <!-- Step 4: Result (full width overlay dalam panel) -->
      <div id="step-result" style="display:none;position:absolute;inset:64px 0 38px;z-index:100;overflow-y:auto;background:rgba(6,15,30,.95);backdrop-filter:blur(8px)">
        <div class="result-container">
          <div class="result-card">
            <div class="result-icon-big" id="r-icon">✅</div>
            <div class="result-nama" id="r-nama">—</div>
            <div class="result-nip"  id="r-nip">—</div>
            <div class="result-jam"  id="r-waktu">--:--</div>
            <div class="result-tgl"  id="r-tgl">—</div>
            <div class="result-grid" id="r-grid"></div>
            <div id="r-notif"></div>
            <div class="countdown-bar"><div class="countdown-fill" id="r-countdown" style="width:100%"></div></div>
            <button class="btn btn-primary btn-block btn-xl mt-3" onclick="resetAbsen()">✓ &nbsp; Selesai</button>
          </div>
        </div>
      </div>

    </div><!-- /panel-absen -->

    <!-- ═══ TAB MASUK ════════════════════════════════════ -->
    <div class="ktab-panel" id="panel-masuk">
      <div style="display:flex;flex:1;overflow:hidden">
        <!-- Info Panel kiri -->
        <div class="rekap-info-panel">
          <div class="rip-title">📋 Panduan Absensi Masuk</div>
          <div class="rip-item">
            <div class="rip-icon" style="background:rgba(34,197,94,.15);color:#86efac">1</div>
            <div><b>Tepat Waktu</b><br>Absen masuk sebelum batas toleransi yang ditentukan</div>
          </div>
          <div class="rip-item">
            <div class="rip-icon" style="background:rgba(245,158,11,.15);color:#fcd34d">2</div>
            <div><b>Terlambat</b><br>Absen melebihi batas toleransi akan dicatat terlambat dan dilaporkan ke HRD</div>
          </div>
          <div class="rip-item">
            <div class="rip-icon" style="background:rgba(239,68,68,.15);color:#fca5a5">3</div>
            <div><b>Tanpa Jadwal</b><br>Absen tanpa jadwal tercatat dan masuk evaluasi HRD. Pastikan jadwal sudah diinput Kepala Unit</div>
          </div>
          <div class="rip-divider"></div>
          <div class="rip-tip">
            ⏰ <b>Jam Absen Masuk:</b><br>
            Diperbolehkan mulai <b>60 menit sebelum</b> jadwal shift dimulai.
          </div>
          <div class="rip-tip" style="margin-top:8px">
            🔄 <b>Multi Shift:</b><br>
            Karyawan dengan lebih dari 1 jadwal harus absen masuk dan pulang di setiap pergantian shift.
          </div>
        </div>
        <!-- List -->
        <div class="rekap-layout" style="flex:1">
          <div class="rekap-top">
            <div class="rekap-header">
              <div class="rekap-title">🌅 Absen Masuk</div>
              <span class="rekap-count masuk" id="total-masuk">0 orang</span>
            </div>
            <div class="filter-bar">
              <div class="filter-group">
                <label>Cari Karyawan</label>
                <input type="text" id="cari-masuk" class="filter-input"
                  placeholder="🔍 Ketik nama atau NIP..." oninput="filterRekap()">
              </div>
              <div class="filter-group">
                <label>Dari Tanggal</label>
                <input type="date" id="dari-masuk" class="filter-input" style="width:160px" onchange="filterRekap()">
              </div>
              <div class="filter-group">
                <label>Sampai Tanggal</label>
                <input type="date" id="sampai-masuk" class="filter-input" style="width:160px" onchange="filterRekap()">
              </div>
            </div>
            <div class="filter-info" id="rekap-info-masuk" style="padding-bottom:12px">—</div>
          </div>
          <div class="rekap-list" id="list-masuk">
            <div class="empty-state"><div class="spinner"></div><div class="mt-2">Memuat...</div></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ TAB PULANG ═══════════════════════════════════ -->
    <div class="ktab-panel" id="panel-pulang">
      <div style="display:flex;flex:1;overflow:hidden">
        <!-- Info Panel kiri -->
        <div class="rekap-info-panel">
          <div class="rip-title">📋 Panduan Absensi Pulang</div>
          <div class="rip-item">
            <div class="rip-icon" style="background:rgba(6,182,212,.15);color:#93c5fd">1</div>
            <div><b>Absen Pulang</b><br>Lakukan setelah selesai jam kerja sesuai jadwal shift Anda</div>
          </div>
          <div class="rip-item">
            <div class="rip-icon" style="background:rgba(245,158,11,.15);color:#fcd34d">2</div>
            <div><b>Tidak Absen Pulang</b><br>Jika tidak absen pulang, sistem akan mencatat sebagai "tidak absen pulang" dan dilaporkan ke HRD</div>
          </div>
          <div class="rip-item">
            <div class="rip-icon" style="background:rgba(139,92,246,.15);color:#c4b5fd">3</div>
            <div><b>Lembur</b><br>Jika bekerja melebihi jadwal, tetap absen pulang di waktu selesai bekerja. Lembur diinput terpisah</div>
          </div>
          <div class="rip-divider"></div>
          <div class="rip-tip">
            ⚠️ <b>Penting:</b><br>
            Absen pulang wajib dilakukan di kiosk ini atau melalui aplikasi. Jangan tidak absen pulang!
          </div>
          <div class="rip-tip" style="margin-top:8px">
            📱 <b>Notifikasi:</b><br>
            Konfirmasi absensi akan dikirim ke nomor WhatsApp yang terdaftar.
          </div>
        </div>
        <!-- List -->
        <div class="rekap-layout" style="flex:1">
          <div class="rekap-top">
            <div class="rekap-header">
              <div class="rekap-title">🌆 Absen Pulang</div>
              <span class="rekap-count pulang" id="total-pulang">0 orang</span>
            </div>
            <div class="filter-bar">
              <div class="filter-group">
                <label>Cari Karyawan</label>
                <input type="text" id="cari-pulang" class="filter-input"
                  placeholder="🔍 Ketik nama atau NIP..." oninput="filterRekap()">
              </div>
              <div class="filter-group">
                <label>Dari Tanggal</label>
                <input type="date" id="dari-pulang" class="filter-input" style="width:160px" onchange="filterRekap()">
              </div>
              <div class="filter-group">
                <label>Sampai Tanggal</label>
                <input type="date" id="sampai-pulang" class="filter-input" style="width:160px" onchange="filterRekap()">
              </div>
            </div>
            <div class="filter-info" id="rekap-info-pulang" style="padding-bottom:12px">—</div>
          </div>
          <div class="rekap-list" id="list-pulang">
            <div class="empty-state"><div class="spinner"></div><div class="mt-2">Memuat...</div></div>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /.kiosk-content -->

  <!-- FOOTER TICKER -->
  <div class="kiosk-footer">
    <div class="ticker-wrap">
      <div class="ticker-text"><?= htmlspecialchars($footerText) ?></div>
    </div>
  </div>

</div><!-- /#app -->

<!-- NUMPAD OVERLAY -->
<div class="numpad-overlay" id="numpad-overlay" onclick="tutupNumpad(event)">
  <div class="numpad-popup" onclick="event.stopPropagation()">
    <div class="np-display" id="np-display">
      <span class="ph">Masukkan NIP Anda</span>
    </div>
    <div class="np-grid">
      <button class="np-key" onclick="npInput('1')">1</button>
      <button class="np-key" onclick="npInput('2')">2</button>
      <button class="np-key" onclick="npInput('3')">3</button>
      <button class="np-key" onclick="npInput('4')">4</button>
      <button class="np-key" onclick="npInput('5')">5</button>
      <button class="np-key" onclick="npInput('6')">6</button>
      <button class="np-key" onclick="npInput('7')">7</button>
      <button class="np-key" onclick="npInput('8')">8</button>
      <button class="np-key" onclick="npInput('9')">9</button>
      <button class="np-key del" onclick="npInput('del')">⌫</button>
      <button class="np-key" onclick="npInput('0')">0</button>
      <button class="np-key close" onclick="tutupNumpad()">✕</button>
    </div>
    <button class="np-ok" onclick="npInput('ok')">🔍 &nbsp; Cari Karyawan</button>
  </div>
</div>

<script src="/absensi/assets/js/face-api.min.js"></script>
<script src="/absensi/assets/js/face.js"></script>
<script>
let FACE_WAJIB  = <?= $faceWajib  ? 'true' : 'false' ?>;
let BLINK_WAJIB = <?= $blinkWajib ? 'true' : 'false' ?>;
const FACE_THRES = <?= $faceThres ?>;

// ── State ────────────────────────────────────────────
let userData     = null;
let tipeAbsen    = null;
let _isOncall    = false;
let faceStream   = null;
let faceInterval = null;
let modelsLoaded = false;
let countdownTmr = null;
let activeTab    = 'absen';
let _nipVisible  = false;
let _nipValue    = '';  // nilai NIP asli (hidden input hanya tampilan)

// ── Jam ──────────────────────────────────────────────
(function tickJam() {
  const now = new Date();
  const tzOpt = { timeZone: 'Asia/Jakarta' };
  const jamStr = now.toLocaleTimeString('id-ID', { ...tzOpt, hour:'2-digit', minute:'2-digit' });
  const elTop = document.getElementById('jam-kiosk');
  if (elTop) elTop.textContent = jamStr;

  // Sidebar clock (detik) - zona Jakarta
  const elSide = document.getElementById('sidebar-clock');
  if (elSide) elSide.textContent = now.toLocaleTimeString('id-ID', { ...tzOpt, hour:'2-digit', minute:'2-digit', second:'2-digit' });

  // Sidebar date - zona Jakarta
  const elDate = document.getElementById('sidebar-date');
  if (elDate) {
    const hariList = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const blnList  = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
    // Dapatkan waktu lokal Jakarta
    const jakParts = new Intl.DateTimeFormat('id-ID', { ...tzOpt, weekday:'long', day:'numeric', month:'short', year:'numeric' }).formatToParts(now);
    const jakDay   = jakParts.find(p=>p.type==='weekday')?.value   || '';
    const jakDate  = jakParts.find(p=>p.type==='day')?.value       || '';
    const jakMonth = jakParts.find(p=>p.type==='month')?.value     || '';
    const jakYear  = jakParts.find(p=>p.type==='year')?.value      || '';
    elDate.textContent = `${jakDay}, ${jakDate} ${jakMonth} ${jakYear}`;
  }

  setTimeout(tickJam, 1000);
})();

// ── Tab switching ─────────────────────────────────────
function switchTab(name) {
  // Reset form jika pindah dari/ke tab absen
  if (activeTab === 'absen' && name !== 'absen') resetAbsen();
  if (activeTab !== 'absen' && name === 'absen') resetAbsen();

  activeTab = name;
  document.querySelectorAll('.ktab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.ktab-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('ktab-' + name).classList.add('active');
  document.getElementById('panel-' + name).classList.add('active');
  if (name !== 'absen') loadRekap();
}

// ── Numpad Overlay ────────────────────────────────────
function bukaNumpad() {
  document.getElementById('numpad-overlay').classList.add('open');
  updateNpDisplay();
}

function tutupNumpad(e) {
  if (!e || e.target === document.getElementById('numpad-overlay')) {
    document.getElementById('numpad-overlay').classList.remove('open');
  }
}

function npInput(v) {
  if (v === 'del') {
    _nipValue = _nipValue.slice(0, -1);
  } else if (v === 'ok') {
    document.getElementById('numpad-overlay').classList.remove('open');
    cariUser();
    return;
  } else {
    if (_nipValue.length < 20) _nipValue += v;
  }
  updateNpDisplay();
  updateNipInput();
}

function updateNpDisplay() {
  const el = document.getElementById('np-display');
  const btn = document.getElementById('btn-cari');
  const hint = document.getElementById('nip-hint');

  if (!_nipValue) {
    el.innerHTML = '<span class="ph">Masukkan NIP Anda</span>';
    el.classList.remove('active');
    if (btn)  btn.style.display  = 'none';
    if (hint) hint.style.display = 'block';
  } else {
    el.textContent = '●'.repeat(_nipValue.length);
    el.classList.add('active');
    if (btn)  btn.style.display  = 'block';
    if (hint) hint.style.display = 'none';
  }
}

function updateNipInput() {
  const inp  = document.getElementById('nip-input');
  inp.type   = _nipVisible ? 'text' : 'password';
  inp.value  = _nipValue;
  // Update placeholder based on whether there's a value
  inp.placeholder = _nipValue ? '' : '••••••••';
}

function toggleNipVisibility() {
  _nipVisible = !_nipVisible;
  document.getElementById('nip-eye-btn').textContent = _nipVisible ? '🙈' : '👁️';
  updateNipInput();
}

// Keyboard support (untuk device dengan keyboard)
document.addEventListener('keydown', e => {
  const overlay = document.getElementById('numpad-overlay');
  const isOpen  = overlay.classList.contains('open');
  if (isOpen) {
    if (e.key >= '0' && e.key <= '9') { npInput(e.key); }
    else if (e.key === 'Backspace')   { npInput('del'); }
    else if (e.key === 'Enter')       { npInput('ok'); }
    else if (e.key === 'Escape')      { tutupNumpad(null); document.getElementById('numpad-overlay').classList.remove('open'); }
  } else {
    if (e.key === 'Enter' && document.getElementById('step-nip').style.display !== 'none') cariUser();
  }
});

// ── Cari User ─────────────────────────────────────────
async function cariUser() {
  const nip    = _nipValue.trim();
  const errEl  = document.getElementById('nip-error');
  const btn    = document.getElementById('btn-cari');
  errEl.style.display = 'none';
  if (!nip) { errEl.textContent = '❌ Masukkan NIP terlebih dahulu'; errEl.style.display='block'; return; }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span>';

  try {
    const res = await _api('GET', `/app/kiosk/user?nip=${encodeURIComponent(nip)}`);
    if (res.status !== 'success') {
      errEl.textContent = '❌ ' + res.message;
      errEl.style.display = 'block';
      return;
    }
    userData = res.data;
    // Update validasi dari setting admin (real-time dari server)
    if (res.data.validasi) {
      FACE_WAJIB  = res.data.validasi.face_wajib;
      BLINK_WAJIB = res.data.validasi.blink_wajib;
      // GPS tidak dipakai di kiosk
    }
    tampilUser(userData);
  } catch(e) {
    errEl.textContent = '❌ Gagal terhubung ke server';
    errEl.style.display = 'block';
  } finally {
    btn.disabled = false;
    btn.innerHTML = '🔍 Cari';
  }
}

// ── Tampil Info User ──────────────────────────────────
function tampilUser(d) {
  const { user, jadwal_hari_ini, bisa_masuk, bisa_pulang, tanpa_jadwal,
          total_masuk, total_pulang, total_jadwal } = d;

  document.getElementById('u-avatar').textContent = user.nama.charAt(0).toUpperCase();
  document.getElementById('u-nama').textContent   = user.nama;
  document.getElementById('u-sub').textContent    = `NIP: ${user.nip}  •  ${user.unit || '—'}`;

  // ── Jadwal per-status ─────────────────────────────────
  const jadwalEl = document.getElementById('u-jadwal');
  if (!jadwal_hari_ini.length) {
    jadwalEl.innerHTML = '<div style="color:var(--muted);font-size:12px;padding:4px 0">⚠️ Tidak ada jadwal hari ini</div>';
  } else {
    jadwalEl.innerHTML = jadwal_hari_ini.map((j, i) => {
      const st = j.status_absen || 'belum';
      const bgMap   = { selesai: '#14532d', sebagian: '#1e3a5f', belum: '#0f172a' };
      const bdMap   = { selesai: '#22c55e', sebagian: '#3b82f6', belum: 'var(--border)' };
      const iconMap = { selesai: '✅', sebagian: '🔄', belum: '⏳' };
      const labelMap= {
        selesai : `<span style="background:#14532d;color:#86efac;font-size:10px;padding:2px 8px;border-radius:10px">✅ Selesai</span>`,
        sebagian: `<span style="background:#1e3a5f;color:#93c5fd;font-size:10px;padding:2px 8px;border-radius:10px">🔄 Sedang berjalan</span>`,
        belum   : `<span style="background:#1e293b;color:var(--muted);font-size:10px;padding:2px 8px;border-radius:10px">⏳ Belum absen</span>`,
      };
      const masukFmt  = j.waktu_masuk  ? j.waktu_masuk.substring(11,16)  : '—';
      const pulangFmt = j.waktu_pulang ? j.waktu_pulang.substring(11,16) : '—';

      // Hitung jam boleh absen (60 menit sebelum shift)
      const jamMasukStr = (j.jam_masuk||'').substring(0,5);
      let bolehInfo = '';
      if (st === 'belum' && jamMasukStr) {
        const [h,m] = jamMasukStr.split(':').map(Number);
        const bolehMnt = h*60 + m - 60;
        const bh = Math.floor(((bolehMnt % 1440) + 1440) % 1440 / 60);
        const bm = ((bolehMnt % 1440) + 1440) % 1440 % 60;
        bolehInfo = `<div style="font-size:10px;color:#60a5fa;margin-top:3px">⏰ Boleh absen mulai ${String(bh).padStart(2,'0')}:${String(bm).padStart(2,'0')}</div>`;
      }

      return `<div style="background:${bgMap[st]};border:1px solid ${bdMap[st]};border-radius:8px;padding:9px 12px;margin-bottom:6px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
          <div>
            <div class="jadwal-nama">${j.shift || '—'}</div>
            <div class="jadwal-jam">${(j.jam_masuk||'').substring(0,5)} — ${(j.jam_pulang||'').substring(0,5)}</div>
            ${bolehInfo}
          </div>
          ${labelMap[st]}
        </div>
        ${st !== 'belum' ? `<div style="font-size:11px;color:var(--muted);margin-top:2px">
          Masuk: <b style="color:#86efac">${masukFmt}</b>
          ${st === 'selesai' ? ` &nbsp; Pulang: <b style="color:#86efac">${pulangFmt}</b>` : ''}
        </div>` : ''}
      </div>`;
    }).join('');
  }

  // ── Status ringkas ────────────────────────────────────
  const statusEl = document.getElementById('u-status');
  statusEl.innerHTML = '';
  if (total_masuk > 0 && total_pulang > 0 && total_masuk === total_jadwal && total_pulang === total_jadwal) {
    statusEl.innerHTML = `<span style="color:var(--success)">✅ Semua jadwal sudah selesai</span>`;
  } else if (total_masuk > 0) {
    statusEl.innerHTML = `Absen masuk: <b>${total_masuk}x</b> &nbsp;|&nbsp; Pulang: <b>${total_pulang}x</b>`;
  }

  // ── Tombol aksi ───────────────────────────────────────
  const actEl = document.getElementById('u-actions');
  actEl.innerHTML = '';

  const resetBtn = `<button class="btn btn-ghost" style="padding:16px 24px;font-size:16px;font-weight:700;min-width:140px" onclick="resetAbsen()">↺ &nbsp;Reset</button>`;

  if (tanpa_jadwal) {
    actEl.innerHTML = `
      <div class="alert alert-warning" style="margin-bottom:10px">
        ⚠️ <b>Jadwal hari ini belum diinput oleh Kepala Unit.</b><br>
        <span style="font-size:13px">Absensi tanpa jadwal akan <b>otomatis masuk laporan evaluasi HRD</b>
        dan dapat mempengaruhi penilaian kehadiran Anda. Pastikan jadwal sudah diinput sesuai ketentuan.</span>
      </div>
      <div class="alert alert-info" style="margin-bottom:14px;font-size:13px">
        📞 Jika Anda bertugas <b>On Call</b> hari ini, pilih tombol <b>"On Call"</b> agar tercatat dengan benar.
        Jika bukan On Call, segera hubungi Kepala Unit untuk penginputan jadwal.
      </div>
      <div style="display:flex;gap:12px;width:100%">
        ${resetBtn}
        <button class="btn btn-warning" style="flex:1;font-size:17px;padding:16px" onclick="konfirmasiTanpaJadwal()">
          ⚠️ Lanjut Tanpa Jadwal
        </button>
        <button class="btn btn-success" style="flex:1;font-size:17px;padding:16px" onclick="mulaiAbsen('masuk', true)">
          📞 On Call
        </button>
      </div>`;
  } else {
    let absenBtn = '';

    if (bisa_masuk) {
      const shiftKe    = total_masuk + 1;
      const labelShift = total_jadwal > 1 ? ` (Shift ${shiftKe})` : '';
      absenBtn = `<button class="btn btn-success" style="flex:1;font-size:18px;padding:18px" onclick="mulaiAbsen('masuk', false)">
        🌅 Absen Masuk${labelShift}
      </button>`;
    } else if (bisa_pulang) {
      absenBtn = `<button class="btn btn-warning" style="flex:1;font-size:18px;padding:18px" onclick="mulaiAbsen('pulang', false)">
        🌆 Absen Pulang
      </button>`;
    }

    if (absenBtn) {
      actEl.innerHTML = `
        <div style="display:flex;gap:12px;align-items:stretch;margin-top:4px">
          ${resetBtn}
          ${absenBtn}
        </div>`;
    } else {
      actEl.innerHTML = `
        <div class="alert alert-success" style="text-align:center;margin-bottom:10px">
          ✅ Absensi hari ini sudah lengkap!
        </div>
        <div style="display:flex;justify-content:center">
          ${resetBtn}
        </div>`;
    }

    // Warning wajah belum terdaftar
    if (FACE_WAJIB && !d.has_face && (bisa_masuk || bisa_pulang)) {
      actEl.insertAdjacentHTML('afterbegin',
        `<div class="alert alert-warning" style="margin-bottom:10px">
          ⚠️ <b>Wajah belum terdaftar.</b> Verifikasi wajah dilewati — absen tetap dicatat.
        </div>`);
    }
  }

  document.getElementById('step-nip').style.display  = 'none';
  document.getElementById('step-user').style.display = 'block';
}

// ── Dialog konfirmasi tanpa jadwal ───────────────────────
function konfirmasiTanpaJadwal() {
  const actEl = document.getElementById('u-actions');
  actEl.innerHTML = `
    <div class="alert alert-danger" style="margin-bottom:12px">
      🚨 <b>Konfirmasi — Absen Tanpa Jadwal</b><br>
      <span style="font-size:13px">
        Jadwal Anda <b>belum diinput</b> oleh Kepala Unit.<br>
        Absensi ini akan dicatat sebagai <b>TANPA JADWAL</b> dan
        <b>otomatis dilaporkan ke HRD</b> untuk evaluasi kehadiran.<br>
        Harap segera koordinasikan dengan atasan agar jadwal Anda diinput sesuai ketentuan.
      </span>
    </div>
    <div style="display:flex;gap:12px;align-items:stretch">
      <button class="btn btn-ghost" style="min-width:110px;padding:16px 20px" onclick="resetAbsen()">↺ Batal</button>
      <button class="btn btn-danger" style="flex:1;font-size:16px" onclick="mulaiAbsen('masuk', false)">
        ⚠️ Lanjutkan &nbsp;(Tanpa Jadwal)
      </button>
    </div>`;
}

// ── Mulai Absen (buka kamera) ─────────────────────────
async function mulaiAbsen(tipe, isOncall = false) {
  tipeAbsen  = tipe;
  _isOncall  = isOncall;

  // Kalau tidak perlu verifikasi wajah sama sekali → langsung kirim
  const perluFace = FACE_WAJIB && userData?.has_face;
  const perluBlink = BLINK_WAJIB && userData?.has_face;

  if (!perluFace && !perluBlink) {
    // Tidak ada verifikasi wajah → langsung absen
    await kirimAbsen(null);
    return;
  }

  document.getElementById('step-user').style.display   = 'none';
  document.getElementById('step-kamera').style.display = 'block';
  document.getElementById('cam-label').textContent =
    tipe === 'masuk' ? '📷 Verifikasi Wajah — Absen Masuk' : '📷 Verifikasi Wajah — Absen Pulang';

  const video  = document.getElementById('k-video');
  const status = document.getElementById('k-status');

  try {
    faceStream = await FaceRecog.startCamera(video);
    status.textContent = '⏳ Memuat model AI...';
    if (!modelsLoaded) { await FaceRecog.loadModels(); modelsLoaded = true; }
    video.onloadedmetadata = () => { video.play(); jalanDeteksi(); };
    if (video.readyState >= 2) { video.play(); jalanDeteksi(); }
  } catch(e) {
    status.textContent = '❌ ' + (e.name==='NotAllowedError' ? 'Izin kamera ditolak' : 'Kamera tidak bisa dibuka');
    // Kamera gagal → kirim tanpa face score
    setTimeout(() => kirimAbsen(null), 2000);
  }
}

// ── Deteksi wajah + blink ─────────────────────────────
function jalanDeteksi() {
  const video    = document.getElementById('k-video');
  const canvas   = document.getElementById('k-canvas');
  const statusEl = document.getElementById('k-status');
  const scoreFil = document.getElementById('k-score-fill');
  const scoreBar = document.getElementById('k-score-bar');
  const guide    = document.getElementById('k-guide');

  const refRaw  = userData?.face_descriptor;
  const refDesc = refRaw ? new Float32Array(typeof refRaw==='string' ? JSON.parse(refRaw) : refRaw) : null;
  let blinkPhase = false;

  faceInterval = setInterval(async () => {
    if (blinkPhase) return;
    try {
      const det = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
        .withFaceLandmarks().withFaceDescriptor();

      const dims = faceapi.matchDimensions(canvas, video, true);
      faceapi.draw.drawDetections(canvas, faceapi.resizeResults(det ? [det] : [], dims));
      if (det) faceapi.draw.drawFaceLandmarks(canvas, faceapi.resizeResults([det], dims));

      if (!det) { statusEl.textContent = '❓ Posisikan wajah di tengah kamera'; statusEl.style.color=''; return; }

      // Passive liveness
      const lv = FaceRecog.passiveLiveness(video, det.detection.box);
      if (!lv.live) { statusEl.textContent = '⚠️ Terdeteksi foto/layar — gunakan wajah asli!'; statusEl.style.color='#f59e0b'; return; }

      let sim = 100;
      if (refDesc) {
        const dist = faceapi.euclideanDistance(refDesc, det.descriptor);
        sim = Math.max(0, Math.min(100, Math.round((1 - dist/0.8)*100)));
      }

      scoreBar.style.display = 'block';
      scoreFil.style.width   = sim + '%';
      scoreFil.style.background = sim>=70 ? '#22c55e' : sim>=50 ? '#f59e0b' : '#ef4444';

      if (sim >= 70 || (!refDesc)) {
        if (BLINK_WAJIB) {
          blinkPhase = true;
          clearInterval(faceInterval); faceInterval = null;
          statusEl.style.color = '#f59e0b';
          guide.style.borderColor = '#f59e0b';
          guide.style.boxShadow   = '0 0 14px #f59e0b88';
          for (const msg of ['😑 Bersiap...','😉 Kedipkan mata 1x sekarang!']) {
            statusEl.textContent = msg; await _sleep(600);
          }
          const blink = await FaceRecog.detectBlink(video, 5000);
          if (blink.detected) {
            statusEl.textContent = '✅ Kedip OK! Menyimpan...';
            statusEl.style.color  = '#22c55e';
            guide.style.borderColor = '#22c55e';
            guide.style.boxShadow   = '0 0 14px #22c55e88';
            await _sleep(400);
            await kirimAbsen(sim/100);
          } else {
            statusEl.textContent = '⚠️ Kedip tidak terdeteksi — coba lagi';
            statusEl.style.color  = '#ef4444';
            guide.style.borderColor = '';
            guide.style.boxShadow   = '';
            blinkPhase = false;
            await _sleep(1200); jalanDeteksi();
          }
        } else {
          clearInterval(faceInterval); faceInterval = null;
          statusEl.textContent = `✅ Wajah dikenali ${sim}% — Menyimpan...`;
          statusEl.style.color  = '#22c55e';
          await _sleep(800); await kirimAbsen(sim/100);
        }
      } else if (sim >= 50) {
        statusEl.textContent = `⚠️ Kemiripan ${sim}% — perbaiki posisi/cahaya`; statusEl.style.color='#f59e0b';
      } else {
        statusEl.textContent = `❌ Wajah tidak dikenali (${sim}%)`; statusEl.style.color='#ef4444';
      }
    } catch(e) { /* ignore */ }
  }, 900);
}

// ── Kirim absen ───────────────────────────────────────
async function kirimAbsen(score) {
  stopKamera();
  const video = document.getElementById('k-video');
  let foto = null;
  if (video && video.videoWidth > 0) foto = FaceRecog.capturePhoto(video);

  // GPS tidak diwajibkan di kiosk — sudah pasti di lokasi RS

  const endpoint = tipeAbsen === 'masuk' ? 'checkin' : 'checkout';
  try {
    const res = await _api('POST', `/app/kiosk/${endpoint}`, {
      user_id    : userData.user.id,
      nip        : userData.user.nip,
      face_score : score,
      foto_base64: foto,
      is_oncall  : _isOncall,
    });
    if (res.status === 'success') tampilResult(res.data);
    else tampilResultError(res.message);
  } catch(e) {
    tampilResultError('Gagal terhubung ke server. Hubungi admin.');
  }
}

// ── Tampil hasil absen ────────────────────────────────
function tampilResult(d) {
  document.getElementById('step-kamera').style.display = 'none';
  document.getElementById('step-user').style.display   = 'none';
  document.getElementById('step-result').style.display = 'block';

  const isMasuk  = d.tipe === 'masuk';
  const isTelat  = d.status_absen === 'terlambat';
  const isOncall = d.is_oncall;
  const noJadwal = d.status_absen === 'tanpa_jadwal';
  const cls      = isMasuk ? 'masuk' : 'pulang';

  // Icon (r-icon bukan r-avatar)
  const iconEl = document.getElementById('r-icon');
  if (iconEl) iconEl.textContent = isMasuk ? '🌅' : '🌆';

  document.getElementById('r-nama').textContent = d.user.nama;
  document.getElementById('r-nip').textContent  = `NIP: ${d.user.nip}  •  ${d.user.unit||'—'}`;

  // Jam + tanggal
  const jamEl = document.getElementById('r-waktu');
  if (jamEl) { jamEl.textContent = d.waktu_fmt; jamEl.className = `result-jam ${cls}`; }
  document.getElementById('r-tgl').textContent = d.tanggal_fmt;

  // Info grid (r-grid bukan r-info-grid)
  const jadwalTxt = d.jadwal_hari_ini?.length
    ? d.jadwal_hari_ini.map(j =>
        `${j.shift||'—'} (${(j.jam_masuk||'').substring(0,5)}–${(j.jam_pulang||'').substring(0,5)})`
      ).join(' · ')
    : isOncall ? 'On Call' : 'Tanpa Jadwal';

  const statusTxt = isTelat
    ? `⚠️ Terlambat ${d.terlambat_menit} menit`
    : noJadwal ? '📋 Tanpa jadwal' : isOncall ? '📞 On Call' : '✅ Tepat Waktu';
  const statusCls = isTelat || noJadwal ? 'warn' : 'ok';

  const gridEl = document.getElementById('r-grid');
  if (gridEl) gridEl.innerHTML = `
    <div class="result-cell">
      <div class="result-cell-label">Jenis Absen</div>
      <div class="result-cell-val">${isMasuk ? '🌅 Absen Masuk' : '🌆 Absen Pulang'}</div>
    </div>
    <div class="result-cell">
      <div class="result-cell-label">Status</div>
      <div class="result-cell-val ${statusCls}">${statusTxt}</div>
    </div>
    <div class="result-cell full">
      <div class="result-cell-label">Jadwal</div>
      <div class="result-cell-val">${jadwalTxt}</div>
    </div>`;

  // Notifikasi
  let notif = '';
  if (isTelat)
    notif += `<div class="result-notif notif-warn">⚠️ Anda terlambat <b>${d.terlambat_menit} menit</b>. Harap lebih tepat waktu.</div>`;
  if (isMasuk && d.perlu_absen_pulang)
    notif += `<div class="result-notif notif-info">🔔 Jangan lupa <b>absen pulang</b> setelah selesai bekerja.</div>`;
  if (d.ada_jadwal_lagi)
    notif += `<div class="result-notif notif-info">📋 Ada jadwal shift berikutnya hari ini.</div>`;
  if (!isMasuk && !d.perlu_absen_pulang)
    notif += `<div class="result-notif notif-ok">✅ Absensi hari ini sudah lengkap. Terima kasih!</div>`;
  document.getElementById('r-notif').innerHTML = notif;

  loadRekap();
  _startCountdown(12);
}

function tampilResultError(msg) {
  document.getElementById('step-kamera').style.display = 'none';
  document.getElementById('step-user').style.display   = 'none';
  document.getElementById('step-result').style.display = 'block';

  const iconEl2 = document.getElementById('r-icon');
  if (iconEl2) iconEl2.textContent = '❌';
  document.getElementById('r-nama').textContent   = 'Absen Gagal';
  document.getElementById('r-nip').textContent    = '';

  const jamEl = document.getElementById('r-waktu');
  if (jamEl) { jamEl.textContent = '--:--'; jamEl.className = 'result-jam error'; }
  document.getElementById('r-tgl').textContent    = new Date().toLocaleDateString('id-ID', {timeZone:'Asia/Jakarta',weekday:'long',day:'numeric',month:'long',year:'numeric'});
  const gridEl2 = document.getElementById('r-grid');
  if (gridEl2) gridEl2.innerHTML = '';
  document.getElementById('r-notif').innerHTML    = `<div class="result-notif notif-warn">❌ ${msg}</div>`;
  _startCountdown(10);
}

function _startCountdown(detik) {
  if (countdownTmr) clearInterval(countdownTmr);
  const fill = document.getElementById('r-countdown');
  let elapsed = 0;
  countdownTmr = setInterval(() => {
    elapsed += 100;
    fill.style.width = Math.max(0, 100 - (elapsed/(detik*1000)*100)) + '%';
    if (elapsed >= detik*1000) { clearInterval(countdownTmr); resetAbsen(); }
  }, 100);
}

// ── Reset ─────────────────────────────────────────────
function resetAbsen() {
  if (countdownTmr) { clearInterval(countdownTmr); countdownTmr = null; }
  stopKamera();
  userData = null; tipeAbsen = null; _isOncall = false;

  // Clear NIP
  _nipValue = '';
  const inp = document.getElementById('nip-input');
  if (inp) { inp.value = ''; inp.type = 'password'; inp.placeholder = '••••••••'; }
  _nipVisible = false;
  const eyeBtn = document.getElementById('nip-eye-btn');
  if (eyeBtn) eyeBtn.textContent = '👁️';
  updateNpDisplay();

  // Reset UI
  const errEl  = document.getElementById('nip-error');
  const cariBtn = document.getElementById('btn-cari');
  const hintEl = document.getElementById('nip-hint');
  if (errEl)   errEl.style.display   = 'none';
  if (cariBtn) cariBtn.style.display = 'none';
  if (hintEl)  hintEl.style.display  = 'block';

  document.getElementById('step-nip').style.display    = 'block';
  document.getElementById('step-user').style.display   = 'none';
  document.getElementById('step-kamera').style.display = 'none';
  document.getElementById('step-result').style.display = 'none';
  const scoreBar = document.getElementById('k-score-bar');
  if (scoreBar) scoreBar.style.display = 'none';
}

function batalKamera() {
  stopKamera();
  document.getElementById('step-kamera').style.display = 'none';
  document.getElementById('step-user').style.display   = 'block';
}

function stopKamera() {
  if (faceInterval) { clearInterval(faceInterval); faceInterval = null; }
  if (faceStream)   { FaceRecog.stopCamera(faceStream); faceStream = null; }
}

// ══════════════════════════════════════════════════
//  REKAP (Tab Masuk & Pulang)
// ══════════════════════════════════════════════════
// ── Init filter dates ──────────────────────────────────
function initFilterDates() {
  // Gunakan tanggal Jakarta (bukan UTC)
  const jakNow    = new Date(new Date().toLocaleString('en-US', {timeZone:'Asia/Jakarta'}));
  const today     = jakNow.toISOString().slice(0,10);
  const jakBefore = new Date(jakNow.getTime() - 4*86400000);
  const before    = jakBefore.toISOString().slice(0,10);
  ['masuk','pulang'].forEach(t => {
    document.getElementById(`dari-${t}`).value   = before;
    document.getElementById(`sampai-${t}`).value = today;
  });
}
initFilterDates();

let rekapTimer;
function filterRekap() {
  clearTimeout(rekapTimer);
  rekapTimer = setTimeout(loadRekap, 400);
}

async function loadRekap() {
  const tab   = activeTab === 'masuk' ? 'masuk' : 'pulang';
  const cari  = (document.getElementById(`cari-${tab}`)?.value || '').trim();
  const dari  = document.getElementById(`dari-${tab}`)?.value  || '';
  const sampai= document.getElementById(`sampai-${tab}`)?.value|| '';

  const params = new URLSearchParams({ cari, dari, sampai }).toString();
  try {
    const res = await _api('GET', `/app/kiosk/rekap?${params}`);
    if (res.status !== 'success') return;
    const d = res.data;

    // Badges
    document.getElementById('badge-masuk').textContent  = d.total_masuk;
    document.getElementById('badge-pulang').textContent = d.total_pulang;
    document.getElementById('total-masuk').textContent  = d.total_masuk + ' orang';
    document.getElementById('total-pulang').textContent = d.total_pulang + ' orang';

    const infoTxt = dari && sampai
      ? `${_fmtTgl(dari)} — ${_fmtTgl(sampai)}`
      : d.hari_ini;
    ['masuk','pulang'].forEach(t => {
      const el = document.getElementById(`rekap-info-${t}`);
      if (el) el.textContent = infoTxt;
    });

    // Render list masuk
    document.getElementById('list-masuk').innerHTML = d.masuk.length
      ? d.masuk.map(k => _rekapItem(k, 'masuk')).join('')
      : '<div class="empty-state"><div class="empty-icon">🌅</div><div>Belum ada data absen masuk</div></div>';

    // Render list pulang
    document.getElementById('list-pulang').innerHTML = d.pulang.length
      ? d.pulang.map(k => _rekapItem(k, 'pulang')).join('')
      : '<div class="empty-state"><div class="empty-icon">🌆</div><div>Belum ada data absen pulang</div></div>';

  } catch(e) { /* ignore */ }
}

function _fmtTgl(ymd) {
  if (!ymd) return '—';
  const [y,m,d] = ymd.split('-');
  const bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
  return `${d} ${bulan[parseInt(m)-1]} ${y}`;
}

function _rekapItem(k, tipe) {
  const jam   = (k.waktu||'').substring(11,16);
  const tgl   = _fmtTgl((k.waktu||'').substring(0,10));
  const telat = tipe==='masuk' && (k.terlambat_menit||0) > 0;
  const isOncall   = (k.keterangan||'').includes('On Call');
  const noJadwal   = k.status === 'tanpa_jadwal';
  const initial    = (k.nama||'?').charAt(0).toUpperCase();
  const shiftInfo  = k.shift ? `${k.shift} · ${(k.jadwal_masuk||'').substring(0,5)}–${(k.jadwal_pulang||'').substring(0,5)}` : '—';

  const itemClass  = noJadwal ? 'nojadwal' : telat ? 'terlambat' : tipe;
  const badge = noJadwal
    ? '<span class="badge-nojadwal">Tanpa Jadwal</span>'
    : isOncall
    ? '<span class="badge-oncall">On Call</span>'
    : telat
    ? `<span class="badge-terlambat">+${k.terlambat_menit}m</span>`
    : '';

  const waktuClass = tipe === 'pulang' ? 'pulang-ok' : telat ? 'terlambat' : 'tepat';

  return `<div class="rekap-item ${itemClass}">
    <div class="rekap-avatar ${tipe}">${initial}</div>
    <div class="rekap-info">
      <div class="rekap-nama">${k.nama} ${badge}</div>
      <div class="rekap-sub">${k.unit||'—'} &nbsp;·&nbsp; NIP: ${k.nip}</div>
      <div class="rekap-shift">📋 ${shiftInfo}</div>
    </div>
    <div class="rekap-time">
      <div class="rekap-jam ${waktuClass}">${jam}</div>
      <div class="rekap-tgl">${tgl}</div>
    </div>
  </div>`;
}

// Auto-refresh tiap 30 detik
setInterval(() => { if (activeTab !== 'absen') loadRekap(); }, 30000);
loadRekap();

// ── API helper (tanpa session) ────────────────────────
async function _api(method, url, body) {
  const opts = { method, headers: {'Content-Type':'application/json'} };
  if (body) opts.body = JSON.stringify(body);
  const res  = await fetch('/absensi' + url, opts);
  return res.json();
}
function _sleep(ms) { return new Promise(r => setTimeout(r, ms)); }
</script>
</body>
