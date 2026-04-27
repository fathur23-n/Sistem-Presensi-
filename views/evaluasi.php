<?php
Auth::guard();
$u    = Auth::user();
$role = $u['role'];
if (!in_array($role, ['superadmin','hrd','kanit'])) {
    header('Location: ?page=dashboard'); exit;
}
$isManager = in_array($role, ['hrd','superadmin']);
?>
<style>
.eval-tabs { display:flex; gap:0; border-bottom:2px solid var(--border); margin-bottom:0; }
.eval-tab {
  padding:11px 22px; border:none; background:none; cursor:pointer;
  font-size:14px; font-weight:600; color:var(--text-muted);
  border-bottom:3px solid transparent; margin-bottom:-2px;
  display:flex; align-items:center; gap:7px; transition:all .2s;
}
.eval-tab.active { color:var(--tema); border-bottom-color:var(--tema); }
.eval-tab:hover:not(.active) { color:var(--text); background:var(--bg); }
.eval-badge {
  background:#ef4444; color:#fff; border-radius:12px;
  padding:1px 9px; font-size:11px; font-weight:800; min-width:22px; text-align:center;
}
.eval-card {
  background:var(--card-bg); border:1px solid var(--border);
  border-radius:0 12px 12px 12px; overflow:hidden; margin-top:0;
}
.eval-filter {
  display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;
  padding:14px 18px; border-bottom:1px solid var(--border);
  background:var(--bg);
}
.eval-tipe-badge {
  padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700;
  display:inline-flex; align-items:center; gap:4px; white-space:nowrap;
}
.eval-row-new { background:rgba(239,68,68,.04); }
.eval-kanit-done {
  display:inline-flex; align-items:center; gap:5px;
  background:#DCFCE7; color:#166534; padding:3px 10px;
  border-radius:20px; font-size:11px; font-weight:700;
}
.eval-kanit-pending {
  display:inline-flex; align-items:center; gap:5px;
  background:#FEF3C7; color:#92400E; padding:3px 10px;
  border-radius:20px; font-size:11px; font-weight:700;
}
.eval-action-btn {
  padding:6px 14px; border-radius:8px; border:none; cursor:pointer;
  font-size:12px; font-weight:700; transition:all .15s;
}
.btn-tindak { background:#EFF6FF; color:#1D4ED8; border:1px solid #BFDBFE; }
.btn-tindak:hover { background:#DBEAFE; }
.btn-resolve { background:#DCFCE7; color:#166534; border:1px solid #BBF7D0; }
.btn-resolve:hover { background:#BBF7D0; }
.eval-empty { text-align:center; padding:60px 20px; color:var(--text-muted); }
.eval-empty .eval-empty-icon { font-size:52px; margin-bottom:12px; opacity:.5; }
.eval-pag { display:flex; align-items:center; justify-content:space-between; padding:12px 18px; border-top:1px solid var(--border); }
.eval-info-box {
  display:flex; gap:14px; padding:12px 18px; border-bottom:1px solid var(--border);
  background:linear-gradient(135deg,rgba(239,68,68,.04),rgba(245,158,11,.04));
  flex-wrap:wrap;
}
.eval-kpi {
  display:flex; align-items:center; gap:8px; padding:8px 14px;
  border-radius:10px; border:1px solid var(--border); background:var(--card-bg);
  font-size:13px;
}
.eval-kpi-num { font-size:20px; font-weight:900; line-height:1; }
.eval-kpi-lbl { font-size:11px; color:var(--text-muted); font-weight:600; }
</style>

<div class="page-header">
  <h2><i class="fas fa-exclamation-triangle" style="color:#f59e0b"></i> Evaluasi Karyawan</h2>
</div>

<!-- KPI strip -->
<div class="eval-info-box" id="eval-kpi-strip">
  <div class="eval-kpi"><div><div class="eval-kpi-num" id="kpi-aktif" style="color:#ef4444">—</div><div class="eval-kpi-lbl">Perlu Tindak Lanjut</div></div></div>
  <div class="eval-kpi"><div><div class="eval-kpi-num" id="kpi-kanit" style="color:#f59e0b">—</div><div class="eval-kpi-lbl">Menunggu HRD</div></div></div>
  <div class="eval-kpi"><div><div class="eval-kpi-num" id="kpi-selesai" style="color:#22c55e">—</div><div class="eval-kpi-lbl">Selesai</div></div></div>
</div>

<!-- Tabs -->
<div class="eval-tabs">
  <button class="eval-tab active" onclick="setEvalTab('aktif')" id="etab-aktif">
    <i class="fas fa-exclamation-circle" style="color:#ef4444"></i>
    Perlu Tindak Lanjut
    <span class="eval-badge" id="badge-aktif" style="display:none"></span>
  </button>
  <button class="eval-tab" onclick="setEvalTab('selesai')" id="etab-selesai">
    <i class="fas fa-check-circle" style="color:#22c55e"></i>
    Sudah Diselesaikan
  </button>
</div>

<div class="eval-card">
  <!-- Filter -->
  <div class="eval-filter">
    <div class="form-group mb-0" style="flex:1;min-width:160px">
      <label style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">Cari Karyawan</label>
      <input id="eval-search" class="form-control" placeholder="🔍 Nama / unit..." oninput="loadEval()">
    </div>
    <div class="form-group mb-0" style="min-width:180px">
      <label style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">Tipe Pelanggaran</label>
      <select id="eval-tipe" class="form-control" onchange="loadEval()">
        <option value="">Semua Tipe</option>
        <option value="terlambat_berturut">⏰ Telat Berturut</option>
        <option value="tanpa_jadwal">📋 Absen Tanpa Jadwal</option>
        <option value="lupa_pulang">🔓 Tidak Absen Pulang</option>
        <option value="tidak_hadir_berturut">🚫 Tidak Hadir Berturut</option>
      </select>
    </div>
    <?php if ($isManager): ?>
    <div class="form-group mb-0" style="min-width:80px">
      <label style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">&nbsp;</label>
      <button class="btn btn-outline btn-block" onclick="resetEvalFilter()" style="height:38px">
        <i class="fas fa-redo-alt"></i> Reset
      </button>
    </div>
    <?php endif; ?>
  </div>

  <!-- List -->
  <div id="eval-list">
    <div class="text-center py-4"><div class="spinner-sm"></div></div>
  </div>

  <!-- Pagination -->
  <div class="eval-pag" id="eval-pag" style="display:none">
    <div id="eval-pag-text" style="font-size:13px;color:var(--text-muted)">—</div>
    <div id="eval-pag-btns" style="display:flex;gap:6px;align-items:center"></div>
  </div>
</div>

<script>
const EVAL_ROLE   = '<?= $role ?>';
const EVAL_IS_MGR = <?= $isManager ? 'true' : 'false' ?>;
let evalTab  = 'aktif';
let evalPage = 1;

const tipeConf = {
  terlambat_berturut:        { icon:'⏰', label:'Telat Berturut',        bg:'#FEF3C7', fc:'#92400E' },
  tidak_hadir_berturut:      { icon:'🚫', label:'Tidak Hadir Berturut',  bg:'#FEE2E2', fc:'#991B1B' },
  lupa_pulang:               { icon:'🔓', label:'Tidak Absen Pulang',     bg:'#FFF7ED', fc:'#C2410C' },
  tanpa_jadwal:              { icon:'📋', label:'Absen Tanpa Jadwal',    bg:'#EFF6FF', fc:'#1D4ED8' },
};

function setEvalTab(tab) {
  evalTab  = tab;
  evalPage = 1;
  ['aktif','selesai'].forEach(t => {
    document.getElementById('etab-'+t).classList.toggle('active', t===tab);
  });
  loadEval();
}

function resetEvalFilter() {
  ['eval-search','eval-tipe'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  loadEval();
}

async function loadEval(page = 1) {
  evalPage = page;
  const resolved = evalTab === 'selesai' ? '1' : '0';
  const search   = (document.getElementById('eval-search')?.value || '').toLowerCase();
  const tipe     = document.getElementById('eval-tipe')?.value || '';
  const listEl   = document.getElementById('eval-list');
  const pagEl    = document.getElementById('eval-pag');

  listEl.innerHTML = '<div class="text-center py-4"><div class="spinner-sm"></div></div>';
  if (pagEl) pagEl.style.display = 'none';

  const params = new URLSearchParams({ resolved, page });
  const j = await api('GET', `/app/laporan/evaluasi?${params}`);
  let rows   = j.data?.data || j.data || [];
  const total    = j.data?.total    || rows.length;
  const perPage  = j.data?.per_page || 20;
  const lastPage = j.data?.last_page || Math.ceil(total/perPage) || 1;

  // Client filter
  if (search) rows = rows.filter(r =>
    (r.nama_user||'').toLowerCase().includes(search) ||
    (r.nama_unit||'').toLowerCase().includes(search));
  if (tipe) rows = rows.filter(r => r.tipe === tipe);

  // Update KPI (hanya saat tab aktif)
  if (evalTab === 'aktif') _updateKpi(rows);

  if (!rows.length) {
    listEl.innerHTML = `<div class="eval-empty">
      <div class="eval-empty-icon">${evalTab==='aktif' ? '✅' : '📋'}</div>
      <div style="font-size:16px;font-weight:700;margin-bottom:6px">
        ${evalTab==='aktif' ? 'Tidak ada evaluasi aktif' : 'Belum ada evaluasi selesai'}
      </div>
      <div style="font-size:13px">${evalTab==='aktif' ? 'Semua berjalan baik 🎉' : 'Selesaikan evaluasi aktif terlebih dahulu'}</div>
    </div>`;
    return;
  }

  // Badge
  const badgeEl = document.getElementById('badge-aktif');
  if (badgeEl) {
    badgeEl.textContent = evalTab==='aktif' && total > 0 ? total : '';
    badgeEl.style.display = (evalTab==='aktif' && total > 0) ? 'inline' : 'none';
  }

  listEl.innerHTML = _renderTable(rows);

  // Pagination
  if (pagEl && total > perPage) {
    pagEl.style.display = 'flex';
    const from = (page-1)*perPage+1, to = Math.min(page*perPage, total);
    document.getElementById('eval-pag-text').textContent = `${from}–${to} dari ${total} data`;
    document.getElementById('eval-pag-btns').innerHTML = `
      <button class="btn btn-outline btn-sm" onclick="loadEval(${page-1})" ${page<=1?'disabled':''}>
        <i class="fas fa-chevron-left"></i>
      </button>
      <span style="padding:4px 12px;font-weight:700;font-size:14px">${page} / ${lastPage}</span>
      <button class="btn btn-outline btn-sm" onclick="loadEval(${page+1})" ${page>=lastPage?'disabled':''}>
        <i class="fas fa-chevron-right"></i>
      </button>`;
  }
}

function _updateKpi(rows) {
  const belumKanit = rows.filter(r => !r.ditangani_kanit).length;
  const sudahKanit = rows.filter(r => r.ditangani_kanit && !r.is_resolved).length;
  document.getElementById('kpi-aktif').textContent = rows.length;
  document.getElementById('kpi-kanit').textContent = sudahKanit;
}

async function _loadKpiSelesai() {
  const j = await api('GET', '/app/laporan/evaluasi?resolved=1&page=1');
  const total = j.data?.total || (j.data?.data||j.data||[]).length;
  document.getElementById('kpi-selesai').textContent = total;
}

function _renderTable(rows) {
  const isSelesai = evalTab === 'selesai';
  return `<div style="overflow-x:auto">
  <table class="table table-hover mb-0">
    <thead>
      <tr>
        <th>Karyawan</th>
        <th>Unit</th>
        <th>Tipe</th>
        <th>Deskripsi</th>
        <th>Tanggal</th>
        ${isSelesai
          ? '<th>Diselesaikan Oleh</th><th>Catatan HRD</th>'
          : '<th>Status Kanit</th><th style="min-width:130px">Aksi</th>'}
      </tr>
    </thead>
    <tbody>
      ${rows.map(e => {
        const conf  = tipeConf[e.tipe] || { icon:'❓', label:e.tipe, bg:'#F1F5F9', fc:'#475569' };
        const tgl   = (e.created_at||'').substring(0,10);
        const tipeBadge = `<span class="eval-tipe-badge" style="background:${conf.bg};color:${conf.fc}">
          ${conf.icon} ${conf.label}
        </span>`;

        if (isSelesai) {
          return `<tr>
            <td><b>${e.nama_user||'—'}</b></td>
            <td style="font-size:12px;color:var(--text-muted)">${e.nama_unit||'—'}</td>
            <td>${tipeBadge}</td>
            <td style="font-size:12px;max-width:220px;color:var(--text-muted)">${e.deskripsi||'—'}</td>
            <td style="font-size:13px;white-space:nowrap">${tgl}</td>
            <td style="font-size:12px">
              ${e.nama_resolver
                ? `<b>${e.nama_resolver}</b><br><span style="color:var(--text-muted)">${(e.resolved_at||'').substring(0,16)}</span>`
                : '—'}
            </td>
            <td style="font-size:12px;max-width:200px;color:var(--text-muted);font-style:italic">
              ${e.catatan_hrd || '—'}
            </td>
          </tr>`;
        }

        // Kanit status cell
        let kanitCell = '';
        if (e.ditangani_kanit) {
          kanitCell = `<div class="eval-kanit-done">✅ Ditangani</div>`;
          if (e.catatan_kanit) kanitCell += `<div style="font-size:11px;color:var(--text-muted);margin-top:3px;max-width:160px">${e.catatan_kanit}</div>`;
          if (e.tgl_kanit) kanitCell += `<div style="font-size:10px;color:var(--text-muted)">${(e.tgl_kanit||'').substring(0,16)}</div>`;
        } else {
          kanitCell = `<span class="eval-kanit-pending">⏳ Belum ditangani</span>`;
        }

        // Action buttons
        let aksi = '';
        if (EVAL_ROLE === 'kanit' && !e.ditangani_kanit) {
          aksi = `<button class="eval-action-btn btn-tindak" onclick="tindakKanit(${e.id})">
            <i class="fas fa-clipboard-check"></i> Tindak Lanjut
          </button>`;
        } else if (EVAL_IS_MGR) {
          if (!e.ditangani_kanit) {
            aksi += `<div style="font-size:11px;color:#f59e0b;margin-bottom:5px">
              ⚠️ Kanit belum tindak lanjut
            </div>`;
          }
          aksi += `<button class="eval-action-btn btn-resolve" onclick="resolveEval(${e.id})">
            <i class="fas fa-check-double"></i> Resolve
          </button>`;
        }

        return `<tr class="${!e.ditangani_kanit && !isSelesai ? 'eval-row-new' : ''}">
          <td>
            <div style="font-weight:700">${e.nama_user||'—'}</div>
          </td>
          <td><span style="font-size:12px;background:var(--bg);padding:2px 8px;border-radius:8px;border:1px solid var(--border)">${e.nama_unit||'—'}</span></td>
          <td>${tipeBadge}</td>
          <td style="font-size:12px;color:var(--text-muted);max-width:220px">${e.deskripsi||'—'}</td>
          <td style="font-size:13px;white-space:nowrap;color:var(--text-muted)">${tgl}</td>
          <td>${kanitCell}</td>
          <td>${aksi || '—'}</td>
        </tr>`;
      }).join('')}
    </tbody>
  </table>
  </div>`;
}

async function tindakKanit(id) {
  const catatan = prompt('Catatan tindak lanjut Anda (wajib):', '');
  if (catatan === null || !catatan.trim()) { showToast('Catatan wajib diisi','error'); return; }
  const j = await api('POST', '/app/laporan/tindak-kanit', { id, catatan });
  if (j.status === 'success') { showToast('✅ ' + j.message); loadEval(evalPage); }
  else showToast(j.message, 'error');
}

async function resolveEval(id) {
  const catatan = prompt('Catatan penyelesaian (opsional):', '');
  if (catatan === null) return;
  const j = await api('POST', '/app/laporan/resolve-evaluasi', { id, catatan });
  if (j.status === 'success') { showToast('✅ ' + j.message); loadEval(evalPage); }
  else showToast(j.message, 'error');
}

// Load awal
loadEval();
_loadKpiSelesai();
</script>
