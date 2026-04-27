<?php
Auth::guard();
$u    = Auth::user();
$role = $u['role'];
?>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <div>
    <h2><i class="fas fa-fingerprint"></i> Absensi</h2>
    <p class="text-muted">Rekap presensi karyawan</p>
  </div>
  <?php if (in_array($role, ['hrd','superadmin'])): ?>
  <button class="btn btn-primary" onclick="exportAbsensi()">
    <i class="fas fa-file-csv"></i> Export CSV
  </button>
  <?php endif; ?>
</div>
<div class="card">
  <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input id="fil-dari" type="date" class="form-control" style="width:140px" value="<?= date('Y-m-01') ?>" onchange="loadAbsensi()">
    <input id="fil-sampai" type="date" class="form-control" style="width:140px" value="<?= date('Y-m-d') ?>" onchange="loadAbsensi()">
    <?php if (in_array($role, ['hrd','superadmin'])): ?>
    <select id="fil-unit" class="form-control" style="width:180px" onchange="loadAbsensi()">
      <option value="">Semua Unit</option>
    </select>
    <?php endif; ?>
    <button class="btn btn-outline" onclick="resetAbsensi()"><i class="fas fa-undo"></i> Reset</button>
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr>
        <th>Tanggal</th>
        <th>Nama</th>
        <th>Unit</th>
        <th>Jam Masuk</th>
        <th>Jam Pulang</th>
        <th>Status</th>
        <th>Terlambat</th>
      </tr></thead>
      <tbody id="absensi-tbody">
        <tr><td colspan="7" class="text-center py-4"><div class="spinner-sm"></div></td></tr>
      </tbody>
    </table>
  </div>
</div>
<script>
async function loadAbsensi() {
  const dari   = document.getElementById('fil-dari')?.value || '';
  const sampai = document.getElementById('fil-sampai')?.value || '';
  const unit   = document.getElementById('fil-unit')?.value || '';
  const tbody  = document.getElementById('absensi-tbody');
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><div class="spinner-sm"></div></td></tr>';
  const j = await api('GET', `/app/absensi/rekap?dari=${dari}&sampai=${sampai}&unit_id=${unit}`);
  const rows = j.data?.detail || j.data || [];
  if (!rows.length) { tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data</td></tr>'; return; }
  const STATUS = { hadir:'✅ Hadir', terlambat:'⚠️ Terlambat', tanpa_jadwal:'🔵 Tanpa Jadwal', lupa_pulang:'🟠 Lupa Pulang' };
  tbody.innerHTML = rows.map(r => `<tr>
    <td>${r.tanggal??'—'}</td>
    <td><b>${r.nama??'—'}</b></td>
    <td>${r.nama_unit??'—'}</td>
    <td>${r.jam_masuk??'<span style="color:#ef4444">—</span>'}</td>
    <td>${r.jam_pulang??'<span style="color:#f97316">—</span>'}</td>
    <td>${STATUS[r.status_masuk]||r.status_masuk||'—'}</td>
    <td>${r.terlambat_menit>0?r.terlambat_menit+' mnt':'—'}</td>
  </tr>`).join('');
}
function resetAbsensi() {
  document.getElementById('fil-dari').value = new Date().toISOString().slice(0,7)+'-01';
  document.getElementById('fil-sampai').value = new Date().toISOString().slice(0,10);
  if (document.getElementById('fil-unit')) document.getElementById('fil-unit').value = '';
  loadAbsensi();
}
// Load units for HRD
(async () => {
  const sel = document.getElementById('fil-unit');
  if (sel) {
    const j = await api('GET', '/app/laporan/units');
    (j.data||[]).forEach(u => {
      const o = document.createElement('option'); o.value=u.id; o.textContent=u.nama; sel.appendChild(o);
    });
  }
  loadAbsensi();
})();
</script>
