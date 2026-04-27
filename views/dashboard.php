<?php
Auth::guard();
$u    = Auth::user();
$role = $u['role'];
?>
<div class="page-header">
  <h2><i class="fas fa-home"></i> Dashboard</h2>
  <p class="text-muted">Selamat datang, <b><?= htmlspecialchars($u['nama']) ?></b></p>
</div>
<div id="dashboard-content"><div class="spinner"></div></div>
<script>
(async () => {
  const r = await fetch('/absensi/app/absensi/dashboard');
  const j = await r.json();
  if (j.status !== 'success') return;
  const d = j.data;
  const el = document.getElementById('dashboard-content');

  // KPI cards
  const kpiHtml = `
    <div class="kpi-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px">
      <div class="card"><div class="card-body text-center">
        <div style="font-size:2rem;font-weight:800;color:var(--tema)">${d.hadir_bulan??0}</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Hari Hadir Bulan Ini</div>
      </div></div>
      <div class="card"><div class="card-body text-center">
        <div style="font-size:2rem;font-weight:800;color:#f59e0b">${d.terlambat_bulan??0}</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Kali Terlambat</div>
      </div></div>
      <div class="card"><div class="card-body text-center">
        <div style="font-size:2rem;font-weight:800;color:#22c55e">${d.saldo_cuti??0}</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Sisa Cuti</div>
      </div></div>
      <div class="card"><div class="card-body text-center">
        <div style="font-size:2rem;font-weight:800;color:#6366f1">${d.notif_unread??0}</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Notifikasi Baru</div>
      </div></div>
    </div>`;

  // Jadwal hari ini
  const jadwal = d.jadwal_hari_ini;
  const jadwalHtml = jadwal
    ? `<div class="card mb-3"><div class="card-body">
        <div style="font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:8px">
          <i class="fas fa-calendar-day" style="margin-right:5px"></i>Jadwal Hari Ini
        </div>
        <div style="font-size:1.1rem;font-weight:700;color:var(--tema)">${jadwal.shift??'—'}</div>
        <div style="color:var(--text-muted);font-size:13px">${jadwal.jam_masuk??'?'} — ${jadwal.jam_pulang??'?'}</div>
      </div></div>`
    : `<div class="card mb-3"><div class="card-body text-center" style="color:var(--text-muted);font-size:13px">
        <i class="fas fa-coffee" style="margin-right:5px"></i>Tidak ada jadwal hari ini
      </div></div>`;

  el.innerHTML = kpiHtml + jadwalHtml;
})();
</script>
