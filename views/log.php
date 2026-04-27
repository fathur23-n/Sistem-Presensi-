<?php
Auth::guard('hrd','superadmin');
?>
<div class="page-header">
  <h2><i class="fas fa-history"></i> Activity Log</h2>
  <p class="text-muted">Riwayat aktivitas pengguna</p>
</div>
<div class="card">
  <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input id="fil-search-log" class="form-control" style="flex:1;min-width:180px" placeholder="🔍 Cari nama / aksi..." oninput="loadLog()">
    <input id="fil-dari-log" type="date" class="form-control" style="width:140px" value="<?= date('Y-m-01') ?>" onchange="loadLog()">
    <input id="fil-sampai-log" type="date" class="form-control" style="width:140px" value="<?= date('Y-m-d') ?>" onchange="loadLog()">
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Modul</th><th>IP</th><th>Device</th></tr></thead>
      <tbody id="log-tbody">
        <tr><td colspan="6" class="text-center py-4"><div class="spinner-sm"></div></td></tr>
      </tbody>
    </table>
  </div>
  <div id="log-pagination" class="card-body" style="display:flex;justify-content:center;gap:8px"></div>
</div>
<script>
let _logPage = 1;
async function loadLog(page=1) {
  _logPage = page;
  const q       = document.getElementById('fil-search-log')?.value || '';
  const dari    = document.getElementById('fil-dari-log')?.value || '';
  const sampai  = document.getElementById('fil-sampai-log')?.value || '';
  const tbody   = document.getElementById('log-tbody');
  tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><div class="spinner-sm"></div></td></tr>';
  const j = await api('GET', `/app/absensi/log?q=${encodeURIComponent(q)}&dari=${dari}&sampai=${sampai}&page=${page}`);
  const rows = j.data?.data || [];
  if (!rows.length) { tbody.innerHTML='<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data</td></tr>'; return; }
  tbody.innerHTML = rows.map(r => `<tr>
    <td style="white-space:nowrap;font-size:12px">${r.created_at||'—'}</td>
    <td><b>${r.nama_user||'—'}</b><br><small style="color:var(--text-muted)">${r.role||''}</small></td>
    <td>${r.aksi||'—'}</td>
    <td><span style="font-size:12px;background:var(--bg);padding:2px 8px;border-radius:4px">${r.modul||'—'}</span></td>
    <td style="font-size:12px">${r.ip_address||'—'}</td>
    <td style="font-size:12px">${r.device||'—'} / ${r.browser||'—'}</td>
  </tr>`).join('');
  // Pagination
  const lp = j.data?.last_page || 1;
  const pag = document.getElementById('log-pagination');
  pag.innerHTML = '';
  for (let i=1; i<=lp; i++) {
    const b = document.createElement('button');
    b.className = 'btn btn-sm '+(i===_logPage?'btn-primary':'btn-outline');
    b.textContent = i; b.onclick = ()=>loadLog(i); pag.appendChild(b);
  }
}
loadLog();
</script>
