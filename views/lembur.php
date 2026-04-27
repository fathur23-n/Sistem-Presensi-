<?php
Auth::guard();
$u    = Auth::user();
$role = $u['role'];
$isManager = in_array($role, ['hrd','kanit','superadmin']);
?>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <div>
    <h2><i class="fas fa-business-time"></i> Lembur</h2>
    <p class="text-muted">Pengajuan dan rekap lembur</p>
  </div>
  <button class="btn btn-primary" onclick="openFormLembur()">
    <i class="fas fa-plus"></i> Ajukan Lembur
  </button>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr>
        <th>Tanggal</th>
        <?php if ($isManager): ?><th>Karyawan</th><?php endif; ?>
        <th>Jam Mulai</th><th>Jam Selesai</th>
        <th>Durasi</th><th>Alasan</th><th>Status</th><th>Aksi</th>
      </tr></thead>
      <tbody id="lembur-tbody">
        <tr><td colspan="8" class="text-center py-4"><div class="spinner-sm"></div></td></tr>
      </tbody>
    </table>
  </div>
</div>
<script>
const IS_MGR_L = <?= $isManager ? 'true' : 'false' ?>;
const COLS_L   = IS_MGR_L ? 8 : 7;

async function loadLembur() {
  const tahun = new Date().getFullYear();
  const j = await api('GET', `/app/lembur/index?tahun=${tahun}`);
  const rows = j.data?.data || j.data || [];
  const tbody = document.getElementById('lembur-tbody');
  if (!rows.length) { tbody.innerHTML=`<tr><td colspan="${COLS_L}" class="text-center py-4 text-muted">Belum ada pengajuan lembur</td></tr>`; return; }
  const ST = { menunggu:['#FEF3C7','#92400E','⏳'], disetujui:['#DCFCE7','#166534','✅'], ditolak:['#FEE2E2','#991B1B','❌'] };
  tbody.innerHTML = rows.map(r => {
    const [bg,fc,ic] = ST[r.status] || ['#F1F5F9','#64748b','—'];
    const dur = r.durasi_menit >= 60 ? Math.floor(r.durasi_menit/60)+'j '+(r.durasi_menit%60)+'m' : r.durasi_menit+'m';
    let aksi = '—';
    if (IS_MGR_L && r.status === 'menunggu') {
      aksi = `<button class="btn btn-sm" style="background:#DCFCE7;color:#166534;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px" onclick="responLembur(${r.id},'disetujui')">✓ Setuju</button>
              <button class="btn btn-sm" style="background:#FEE2E2;color:#991B1B;border:none;border-radius:6px;padding:3px 10px;cursor:pointer" onclick="responLembur(${r.id},'ditolak')">✗ Tolak</button>`;
    }
    return `<tr>
      <td>${r.tgl_lembur}</td>
      ${IS_MGR_L ? `<td><b>${r.nama_karyawan||'—'}</b></td>` : ''}
      <td>${r.jam_mulai}</td><td>${r.jam_selesai}</td>
      <td>${dur}</td>
      <td style="max-width:150px;word-break:break-word">${r.alasan||'—'}</td>
      <td><span style="padding:3px 10px;border-radius:20px;font-size:12px;background:${bg};color:${fc}">${ic} ${r.status}</span></td>
      <td>${aksi}</td>
    </tr>`;
  }).join('');
}

function openFormLembur() {
  const today = new Date().toISOString().slice(0,10);
  openModal('➕ Ajukan Lembur', `
    <div class="form-group"><label>Tanggal Lembur</label><input id="l-tgl" type="date" class="form-control" value="${today}"></div>
    <div class="row-2">
      <div class="form-group"><label>Jam Mulai</label><input id="l-mulai" type="time" class="form-control" value="17:00"></div>
      <div class="form-group"><label>Jam Selesai</label><input id="l-selesai" type="time" class="form-control" value="20:00"></div>
    </div>
    <div class="form-group"><label>Alasan</label><textarea id="l-alasan" class="form-control" rows="3" placeholder="Jelaskan alasan lembur..."></textarea></div>
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-primary flex-1" onclick="submitLembur(this)"><i class="fas fa-paper-plane"></i> Ajukan</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);
}

async function submitLembur(btn) {
  const restore = btnLoading(btn,'Mengirim');
  const j = await api('POST','/app/lembur/store',{
    tgl_lembur: document.getElementById('l-tgl').value,
    jam_mulai:  document.getElementById('l-mulai').value,
    jam_selesai:document.getElementById('l-selesai').value,
    alasan:     document.getElementById('l-alasan').value,
  });
  restore();
  if (j.status==='success') { showToast('✅ '+j.message); closeModal(); loadLembur(); }
  else showToast(j.message,'error');
}

async function responLembur(id, respon) {
  let catatan = '';
  if (respon === 'ditolak') { catatan = prompt('Alasan penolakan (opsional):') || ''; }
  const j = await api('POST','/app/lembur/respon',{ id, respon, catatan });
  if (j.status==='success') { showToast(j.message); loadLembur(); }
  else showToast(j.message,'error');
}

loadLembur();
</script>
