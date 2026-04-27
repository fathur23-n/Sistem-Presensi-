<?php
Auth::guard();
$curUser = Auth::user();
$role    = $curUser['role'];
$isManager  = in_array($role, ['hrd','kanit','kabid','direktur','superadmin']);
$isDirektur = $role === 'direktur';
$isKabid    = $role === 'kabid';
$isKanit    = $role === 'kanit';
$isHrd      = in_array($role, ['hrd','superadmin']);
?>

<div class="page-header">
  <h2><i class="fas fa-umbrella-beach"></i> Cuti</h2>
  <button class="btn btn-primary" onclick="openFormCuti()">
    <i class="fas fa-plus"></i> Ajukan Cuti
  </button>
</div>

<!-- Saldo Cuti -->
<div style="display:grid;grid-template-columns:1fr<?php if($isManager): ?> auto<?php endif; ?>;gap:12px;margin-bottom:16px;align-items:start">

  <!-- Card Saldo Pribadi -->
  <div class="card" id="saldo-card">
    <div class="card-body" style="padding:14px 16px">
      <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px">
        <i class="fas fa-umbrella-beach" style="margin-right:5px;color:var(--tema)"></i>Saldo Cuti Tahunan Saya
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <div class="saldo-box" style="background:#EFF6FF;border-color:#BFDBFE">
          <div class="saldo-num" style="color:#1D4ED8" id="saldo-total">—</div>
          <div class="saldo-lbl">Total Jatah</div>
        </div>
        <div class="saldo-box" style="background:#FFF7ED;border-color:#FED7AA">
          <div class="saldo-num" style="color:#C2410C" id="saldo-terpakai">—</div>
          <div class="saldo-lbl">Terpakai</div>
        </div>
        <div class="saldo-box" style="background:#F0FDF4;border-color:#BBF7D0">
          <div class="saldo-num" style="color:#15803D" id="saldo-sisa">—</div>
          <div class="saldo-lbl">Sisa Cuti</div>
        </div>
        <div class="saldo-box" style="background:#FEF3C7;border-color:#FDE68A">
          <div class="saldo-num" style="color:#92400E" id="saldo-pending-saya">—</div>
          <div class="saldo-lbl">Pengajuan Saya</div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($isManager): ?>
  <!-- Card Manajerial — perlu tindakan -->
  <div class="card" id="card-manajerial">
    <div class="card-body" style="padding:14px 16px;min-width:160px">
      <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px">
        <i class="fas fa-tasks" style="margin-right:5px;color:#f59e0b"></i>Perlu Tindakan
      </div>
      <div style="display:flex;flex-direction:column;gap:8px">
        <div style="display:flex;align-items:center;gap:10px">
          <div style="background:#FEF3C7;border:1.5px solid #FDE68A;border-radius:10px;padding:8px 14px;text-align:center;min-width:52px">
            <div style="font-size:1.6rem;font-weight:800;color:#92400E;line-height:1" id="saldo-pending">—</div>
            <div style="font-size:10px;color:#92400E;font-weight:600;margin-top:2px">Menunggu</div>
          </div>
          <div style="font-size:12px;color:var(--text-muted);line-height:1.4">
            Cuti karyawan yang<br>menunggu persetujuan<br><b style="color:var(--text)">dari kamu</b>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div>

<!-- Filter (manager) -->
<?php if ($isManager): ?>
<div class="card mb-3">
  <div class="card-body">
    <div class="cuti-filter-grid">
      <!-- Cari Nama -->
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Cari Karyawan</label>
        <div style="position:relative">
          <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;pointer-events:none"></i>
          <input id="fil-search" class="form-control" style="padding-left:30px"
                 placeholder="Nama karyawan..." oninput="loadCuti()">
        </div>
      </div>

      <!-- Filter Unit — Kabid: binaan saja | HRD: semua dept -->
      <?php if ($isKabid): ?>
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Unit Binaan</label>
        <div class="searchable-select" id="wrap-cuti-dept">
          <div class="ss-display" id="display-cuti-dept" onclick="toggleCutiDept()">
            <span id="label-cuti-dept" class="ss-placeholder">📋 Riwayat Saya</span>
            <i class="fas fa-chevron-down ss-arrow" id="arrow-cuti-dept"></i>
          </div>
          <div class="ss-dropdown" id="dropdown-cuti-dept" style="display:none">
            <input class="ss-search" id="search-cuti-dept" placeholder="🔍 Cari unit..." oninput="filterCutiDept()" autocomplete="off">
            <div class="ss-list" id="list-cuti-dept"></div>
          </div>
        </div>
        <input type="hidden" id="fil-unit-kabid" value="">
      </div>
      <?php elseif ($isKanit): ?>
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Tampilkan</label>
        <select id="fil-kanit-show" class="form-control" onchange="loadCuti()">
          <option value="">📋 Riwayat Saya</option>
          <option value="unit">🏢 Semua Unit Saya</option>
        </select>
      </div>
      <?php elseif ($isHrd): ?>
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Departemen</label>
        <div class="searchable-select" id="wrap-cuti-dept">
          <div class="ss-display" id="display-cuti-dept" onclick="toggleCutiDept()">
            <span id="label-cuti-dept" class="ss-placeholder">Semua Departemen</span>
            <i class="fas fa-chevron-down ss-arrow" id="arrow-cuti-dept"></i>
          </div>
          <div class="ss-dropdown" id="dropdown-cuti-dept" style="display:none">
            <input class="ss-search" id="search-cuti-dept" placeholder="🔍 Cari departemen..." oninput="filterCutiDept()" autocomplete="off">
            <div class="ss-list" id="list-cuti-dept"></div>
          </div>
        </div>
        <input type="hidden" id="fil-show-hrd" value="">
      </div>
      <?php elseif ($isDirektur): ?>
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Departemen</label>
        <div class="searchable-select" id="wrap-cuti-dept">
          <div class="ss-display" id="display-cuti-dept" onclick="toggleCutiDept()">
            <span id="label-cuti-dept" class="ss-placeholder">Semua Departemen</span>
            <i class="fas fa-chevron-down ss-arrow" id="arrow-cuti-dept"></i>
          </div>
          <div class="ss-dropdown" id="dropdown-cuti-dept" style="display:none">
            <input class="ss-search" id="search-cuti-dept" placeholder="🔍 Cari departemen..." oninput="filterCutiDept()" autocomplete="off">
            <div class="ss-list" id="list-cuti-dept"></div>
          </div>
        </div>
        <input type="hidden" id="fil-unit-hrd" value="">
      </div>
      <?php endif; ?>

      <!-- Status -->
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Status</label>
        <select id="fil-status" class="form-control" onchange="loadCuti()">
          <option value="">Semua Status</option>
          <option value="menunggu">⏳ Menunggu</option>
          <option value="disetujui">✅ Disetujui</option>
          <option value="ditolak">❌ Ditolak</option>
        </select>
      </div>

      <!-- Tahun -->
      <div class="form-group mb-0">
        <label class="cuti-filter-label">Tahun</label>
        <select id="fil-tahun" class="form-control" onchange="loadCuti()">
          <?php for($y=date('Y'); $y>=date('Y')-2; $y--): ?>
          <option value="<?= $y ?>" <?= $y==date('Y')?'selected':'' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <!-- Reset -->
      <div class="form-group mb-0" style="display:flex;align-items:flex-end">
        <button class="btn btn-outline btn-block" onclick="resetFilterCuti()" title="Reset filter">
          <i class="fas fa-undo"></i> Reset
        </button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Tabel -->
<div class="card">
  <div class="card-header">
    <h3>Riwayat Pengajuan Cuti</h3>
    <?php if (!$isManager): ?>
    <select id="fil-tahun" class="form-control" style="width:110px" onchange="loadCuti()">
      <?php for($y=date('Y'); $y>=date('Y')-2; $y--): ?>
      <option value="<?= $y ?>" <?= $y==date('Y')?'selected':'' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <?php endif; ?>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr>
          <th>Tanggal</th>
          <th>Kategori</th>
          <th>Durasi</th>
          <th>Alasan</th>
          <?php if ($isManager): ?><th>Karyawan</th><?php endif; ?>
          <th>Pengganti</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr></thead>
        <tbody id="cuti-tbody">
          <tr><td colspan="7" class="text-center py-4"><div class="spinner-sm"></div></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
/* Searchable select (reuse dari tukar jadwal) */
.searchable-select { position: relative; }
.ss-display {
  display: flex; align-items: center; justify-content: space-between;
  padding: 7px 11px; border: 1px solid var(--border); border-radius: 7px;
  background: var(--card-bg); cursor: pointer; font-size: 14px; color: var(--text);
  min-height: 38px; transition: border-color .15s; user-select: none;
}
.ss-display:hover { border-color: var(--tema); }
.ss-placeholder { color: var(--text-muted); }
.ss-arrow { font-size: 10px; color: var(--text-muted); transition: transform .2s; flex-shrink: 0; margin-left: 6px; }
.ss-arrow.ss-open { transform: rotate(180deg); color: var(--tema); }
.ss-dropdown {
  position: absolute; top: calc(100% + 3px); left: 0; right: 0; z-index: 999;
  background: var(--card-bg); border: 1px solid var(--border);
  border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.15); overflow: hidden; min-width: 200px;
}
.ss-search {
  width: 100%; padding: 8px 12px; border: none; border-bottom: 1px solid var(--border);
  background: var(--bg, #f8fafc); color: var(--text); font-size: 13px; outline: none;
}
.ss-list { max-height: 200px; overflow-y: auto; }
.ss-item { padding: 9px 13px; cursor: pointer; font-size: 13px; color: var(--text); transition: background .1s; }
.ss-item:hover { background: var(--tema-light, #EFF6FF); color: var(--tema); }
.ss-item.active { background: var(--tema-light, #EFF6FF); color: var(--tema); font-weight: 700; }
.ss-empty { padding: 10px 13px; color: var(--text-muted); font-size: 13px; text-align: center; }
/* Filter grid cuti */
.cuti-filter-label {
  font-size:11px; font-weight:700; color:var(--text-muted);
  text-transform:uppercase; letter-spacing:.05em; display:block; margin-bottom:5px;
}
.cuti-filter-grid {
  display: grid;
  grid-template-columns: 1.8fr 1.2fr 1fr 100px 80px;
  gap: 10px; align-items: end;
}
@media (max-width: 960px) {
  .cuti-filter-grid { grid-template-columns: 1fr 1fr 1fr; }
}
@media (max-width: 600px) {
  .cuti-filter-grid { grid-template-columns: 1fr 1fr; }
}
.saldo-box{flex:1;min-width:120px;border:1.5px solid;border-radius:12px;padding:14px 16px;text-align:center}
.saldo-num{font-size:2rem;font-weight:800;line-height:1}
.saldo-lbl{font-size:11px;color:var(--text-muted);margin-top:4px;font-weight:500}
.badge-cuti{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;display:inline-block}
</style>

<script>
const IS_MANAGER  = <?= $isManager  ? 'true' : 'false' ?>;
const IS_DIREKTUR = <?= $isDirektur ? 'true' : 'false' ?>;
const IS_KABID_C  = <?= $isKabid    ? 'true' : 'false' ?>;
const IS_KANIT_C  = <?= $isKanit    ? 'true' : 'false' ?>;
const IS_HRD_C    = <?= $isHrd      ? 'true' : 'false' ?>;
const MY_ROLE_C   = '<?= $role ?>';
const MY_USER_ID  = <?= $curUser['id'] ?>;
const COLS       = IS_MANAGER ? 8 : 7;

// Searchable dept untuk cuti
let _cutiDeptData = [];

async function _initCutiDept() {
  let items = [];
  if (IS_KABID_C) {
    const j = await api('GET', '/app/tukar_jadwal/kabid-units');
    items = [{ value:'', label:'📋 Riwayat Saya' }]
      .concat((j.data||[]).map(u=>({ value:String(u.id), label:u.nama })));
  } else if (IS_HRD_C) {
    const j = await api('GET', '/app/laporan/units');
    items = [
      { value:'all',  label:'Semua Departemen' },
      { value:'self', label:'📋 Riwayat Saya' },
    ].concat((j.data||[]).map(u=>({ value:String(u.id), label:u.nama })));
  } else if (IS_DIREKTUR) {
    const j = await api('GET', '/app/laporan/units');
    items = [{ value:'', label:'Semua Departemen' }]
      .concat((j.data||[]).map(u=>({ value:String(u.id), label:u.nama })));
  }
  _cutiDeptData = items;
  _renderCutiDeptList('');
}

function _renderCutiDeptList(q) {
  const list = document.getElementById('list-cuti-dept');
  if (!list) return;
  const cur   = _getCutiDeptValue();
  const items = _cutiDeptData.filter(it => it.label.toLowerCase().includes(q.toLowerCase()));
  list.innerHTML = !items.length
    ? '<div class="ss-empty">Tidak ditemukan</div>'
    : items.map(it => `<div class="ss-item ${cur===it.value?'active':''}"
        data-val="${it.value}" data-label="${it.label.replace(/"/g,'&quot;')}"
        onclick="selectCutiDept(this)">${it.label}</div>`).join('');
}

function _getCutiDeptValue() {
  return (document.getElementById('fil-unit-kabid') ||
          document.getElementById('fil-show-hrd')   ||
          document.getElementById('fil-unit-hrd'))?.value || '';
}

function _setCutiDeptValue(val) {
  const el = document.getElementById('fil-unit-kabid') ||
             document.getElementById('fil-show-hrd')   ||
             document.getElementById('fil-unit-hrd');
  if (el) el.value = val;
}

function toggleCutiDept() {
  const dd  = document.getElementById('dropdown-cuti-dept');
  const arr = document.getElementById('arrow-cuti-dept');
  const open = dd.style.display === 'none';
  if (open) {
    dd.style.display = 'block'; arr?.classList.add('ss-open');
    document.getElementById('search-cuti-dept').value = '';
    _renderCutiDeptList('');
    setTimeout(() => document.getElementById('search-cuti-dept')?.focus(), 40);
  } else {
    dd.style.display = 'none'; arr?.classList.remove('ss-open');
  }
}

function filterCutiDept() {
  _renderCutiDeptList(document.getElementById('search-cuti-dept')?.value || '');
}

function selectCutiDept(el) {
  const val   = el.dataset.val;
  const label = el.dataset.label.replace(/&quot;/g,'"');
  _setCutiDeptValue(val);
  const span = document.getElementById('label-cuti-dept');
  if (span) { span.textContent = label; span.classList.toggle('ss-placeholder', !val || val==='all'); }
  document.getElementById('dropdown-cuti-dept').style.display = 'none';
  document.getElementById('arrow-cuti-dept')?.classList.remove('ss-open');
  loadCuti();
}

// Tutup dropdown saat klik luar
document.addEventListener('click', e => {
  if (!e.target.closest('#wrap-cuti-dept')) {
    const dd = document.getElementById('dropdown-cuti-dept');
    if (dd) dd.style.display = 'none';
    document.getElementById('arrow-cuti-dept')?.classList.remove('ss-open');
  }
});

if (IS_MANAGER) _initCutiDept();

const KATEGORI_LABEL = {
  tahunan:                 'Cuti Tahunan',
  melahirkan:              'Cuti Melahirkan',
  menikah:                 'Menikah',
  menikahkan_anak:         'Menikahkan Anak',
  khitanan:                'Khitanan Anak',
  baptis:                  'Baptis Anak',
  keluarga_inti_meninggal: 'Keluarga Inti Meninggal',
  anggota_rumah_meninggal: 'Anggota Rumah Meninggal',
};
const STATUS_STYLE = {
  menunggu:  ['#FEF3C7','#92400E','⏳'],
  disetujui: ['#DCFCE7','#166534','✅'],
  ditolak:   ['#FEE2E2','#991B1B','❌'],
};

function cutiStatusBadge(status) {
  const [bg, fc, icon] = STATUS_STYLE[status] || ['#F1F5F9','#475569','❓'];
  return `<span class="badge-cuti" style="background:${bg};color:${fc}">${icon} ${status}</span>`;
}

// ── Load tabel ─────────────────────────────────────
async function loadCuti() {
  const tahun  = document.getElementById('fil-tahun')?.value || new Date().getFullYear();
  const status = document.getElementById('fil-status')?.value || '';
  const search = document.getElementById('fil-search')?.value || '';
  const tbody  = document.getElementById('cuti-tbody');

  tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center py-4"><div class="spinner-sm"></div></td></tr>`;

  const unitKabid  = document.getElementById('fil-unit-kabid')?.value  || '';
  const unitHrd    = document.getElementById('fil-unit-hrd')?.value    || '';
  const kanitShow  = document.getElementById('fil-kanit-show')?.value  || '';
  const hrdShow    = document.getElementById('fil-show-hrd')?.value    || '';
  let cutiUrl      = `/app/cuti/index?tahun=${tahun}`;
  if (unitKabid)  cutiUrl += `&unit_id=${unitKabid}`;
  if (unitHrd)    cutiUrl += `&unit_id=${unitHrd}`;
  if (kanitShow)  cutiUrl += `&show=${kanitShow}`;
  if (hrdShow === 'self') cutiUrl += `&show=self`;
  else if (hrdShow && hrdShow !== 'all') cutiUrl += `&unit_id=${hrdShow}`;
  const j    = await api('GET', cutiUrl);
  let rows   = j.data?.data || j.data || [];

  // Filter client-side
  if (status) rows = rows.filter(r => r.status_kanit === status);
  if (search) rows = rows.filter(r => (r.nama_karyawan||'').toLowerCase().includes(search.toLowerCase()));

  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center text-muted py-4">Belum ada pengajuan cuti</td></tr>`;
    return;
  }

  window._cutiRows = rows; // simpan untuk akses modal
  tbody.innerHTML = rows.map(c => {
    const tglStr = '<b>' + fmt(c.tgl_mulai) + '</b>'
      + (c.tgl_mulai !== c.tgl_selesai ? '<br><small class="text-muted">s/d ' + fmt(c.tgl_selesai) + '</small>' : '');

    const pggCol = (() => {
      if (c.status_pengganti === 'tidak_perlu' || !c.pengganti_id)
        return '<span style="color:var(--text-muted)">—</span>';
      const bg   = c.status_pengganti==='disetujui'?'#DCFCE7':c.status_pengganti==='ditolak'?'#FEE2E2':'#FEF3C7';
      const fc   = c.status_pengganti==='disetujui'?'#166534':c.status_pengganti==='ditolak'?'#991B1B':'#92400E';
      const icon = c.status_pengganti==='disetujui'?'✅':c.status_pengganti==='ditolak'?'❌':'⏳';
      return '<div style="font-weight:600">' + (c.nama_pengganti||'—') + '</div>'
           + '<span style="padding:1px 7px;border-radius:10px;font-size:10px;background:'+bg+';color:'+fc+'">'
           + icon + ' ' + c.status_pengganti + '</span>';
    })();

    const statusCol = (() => {
      if (c.role_pengaju === 'kabid' && c.status_direktur != null)
        return cutiStatusBadge(c.status_direktur) + '<br><small style="color:#3730a3;font-size:10px">Direktur</small>';
      return cutiStatusBadge(c.status_kanit || 'menunggu');
    })();

    const aksiCol = (() => {
      const btnStyle = (bg,fc) => 'class="btn btn-sm" style="background:'+bg+';color:'+fc+';border:none;border-radius:6px;padding:3px 10px;cursor:pointer"';
      if (c.role_pengaju === 'kabid' && c.status_direktur === 'menunggu'
          && (IS_DIREKTUR || MY_ROLE_C === 'hrd' || MY_ROLE_C === 'superadmin'))
        return '<button '+btnStyle('#E0E7FF','#3730a3')+' style="background:#E0E7FF;color:#3730a3;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px;font-weight:600"'
             + ' onclick="responDirekturCuti('+c.id+',\'disetujui\')">✓ Approve Direktur</button>'
             + '<button '+btnStyle('#FEE2E2','#991B1B')+' onclick="responDirekturCuti('+c.id+',\'ditolak\')">✗ Tolak</button>';
      if (c.status_kanit === 'menunggu' && IS_MANAGER && c.status_direktur !== 'menunggu'
          && c.status_pengganti !== 'menunggu')
        return '<button '+btnStyle('#DCFCE7','#166534')+' style="background:#DCFCE7;color:#166534;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px"'
             + ' onclick="responCuti('+c.id+',\'disetujui\')">✓ Setuju</button>'
             + '<button '+btnStyle('#FEE2E2','#991B1B')+' onclick="responCuti('+c.id+',\'ditolak\')">✗ Tolak</button>';
      if (c.status_pengganti === 'menunggu' && c.pengganti_id == MY_USER_ID)
        return '<div style="display:flex;flex-direction:column;gap:5px;min-width:110px">'
             + '<button style="background:#DCFCE7;color:#166534;border:1.5px solid #86EFAC;border-radius:8px;padding:5px 12px;cursor:pointer;font-weight:700;font-size:12px;width:100%"'
             + ' onclick="responPengganti('+c.id+',\'disetujui\')"><i class="fas fa-check" style="margin-right:5px"></i>Bersedia</button>'
             + '<button style="background:#FEE2E2;color:#991B1B;border:1.5px solid #FCA5A5;border-radius:8px;padding:5px 12px;cursor:pointer;font-weight:700;font-size:12px;width:100%"'
             + ' onclick="responPengganti('+c.id+',\'ditolak\')"><i class="fas fa-times" style="margin-right:5px"></i>Tolak</button>'
             + '</div>';
      if (c.status_pengganti === 'ditolak' && c.user_id == MY_USER_ID && c.status_kanit === 'menunggu')
        return '<button class="btn btn-sm btn-outline" style="font-size:11px" onclick="gantiPengganti('+c.id+')">'
             + '<i class="fas fa-user-edit"></i> Ganti Pengganti</button>';
      if (c.status_kanit === 'menunggu' && c.status_pengganti !== 'disetujui'
          && !IS_MANAGER && c.user_id == MY_USER_ID)
        return '<button class="btn btn-sm btn-outline" onclick="batalCuti('+c.id+')" style="font-size:11px">Batalkan</button>';
      return '—';
    })();

    const catatanStr = c.catatan_kanit
      ? '<br><small class="text-muted" title="'+c.catatan_kanit+'">📝 Ada catatan</small>' : '';

    return '<tr>'
      + '<td>' + tglStr + '</td>'
      + '<td>' + (KATEGORI_LABEL[c.kategori] || c.kategori || 'Tahunan') + '</td>'
      + '<td><b>' + c.jumlah_hari + '</b> hari</td>'
      + '<td style="max-width:200px;word-break:break-word">' + (c.alasan||'—') + '</td>'
      + (IS_MANAGER ? '<td><b>' + (c.nama_karyawan||'—') + '</b></td>' : '')
      + '<td style="font-size:12px">' + pggCol + '</td>'
      + '<td>' + statusCol + '</td>'
      + '<td style="white-space:nowrap">' + aksiCol + catatanStr + '</td>'
      + '</tr>';
  }).join('');
}

function resetFilterCuti() {
  ['fil-search','fil-status','fil-unit-kabid','fil-unit-hrd','fil-kanit-show','fil-show-hrd'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = id === 'fil-show-hrd' ? 'all' : '';
  });
  // Reset searchable dept label
  const span = document.getElementById('label-cuti-dept');
  if (span) {
    span.textContent = IS_KABID_C ? '📋 Riwayat Saya' : 'Semua Departemen';
    span.classList.add('ss-placeholder');
  }
  const th = document.getElementById('fil-tahun');
  if (th) th.value = new Date().getFullYear().toString();
  loadCuti();
}

function fmt(tgl) {
  if (!tgl) return '—';
  const d = new Date(tgl);
  return d.toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'});
}

// ── Saldo ────────────────────────────────────────────
async function loadSaldo() {
  const j = await api('GET', '/app/cuti/saldo');
  const list = j.data || [];
  const s = Array.isArray(list)
    ? list.find(x => x.kategori === 'tahunan' && x.tahun == new Date().getFullYear()) || list[0] || {}
    : list;

  document.getElementById('saldo-total').textContent    = s.total_hari ?? '—';
  document.getElementById('saldo-terpakai').textContent = s.terpakai   ?? '—';
  document.getElementById('saldo-sisa').textContent     = s.sisa       ?? '—';

  // Hitung pending dari data cuti
  const jc   = await api('GET', `/app/cuti/index?tahun=${new Date().getFullYear()}`);
  const rows = jc.data?.data || jc.data || [];

  // Pending SAYA (pengajuan milik saya yang belum diproses)
  const pendingSaya = rows.filter(r => r.user_id == MY_USER_ID && r.status_kanit === 'menunggu').length;
  const elPendingSaya = document.getElementById('saldo-pending-saya');
  if (elPendingSaya) elPendingSaya.textContent = pendingSaya;

  // Pending MANAJERIAL (cuti orang lain yang butuh ACC dari saya)
  const pendingMgr = rows.filter(r => r.user_id != MY_USER_ID && r.status_kanit === 'menunggu'
    && r.status_pengganti !== 'menunggu').length;
  const elPendingMgr = document.getElementById('saldo-pending');
  if (elPendingMgr) elPendingMgr.textContent = pendingMgr;
}

// ── Form Ajukan Cuti ──────────────────────────────────
async function openFormCuti() {
  const today = new Date().toISOString().substring(0,10);

  // Load calon pengganti (se-unit, bukan karyawan biasa saja — kabid skip)
  let pggOpts = '<option value="">— Tidak ada pengganti —</option>';
  if (!IS_KABID_C) {
    const jp = await api('GET', '/app/cuti/pengganti');
    pggOpts += (jp.data||[]).map(p => `<option value="${p.id}">${p.nama} (${p.role})</option>`).join('');
  }

  _loadDurasiKategori(); // preload
  openModal('🏖️ Ajukan Cuti', `
    <div class="form-group">
      <label>Kategori Cuti <span style="color:red">*</span></label>
      <select id="c-kategori" class="form-control" onchange="onKategoriChange()">
        <option value="tahunan">🗓️ Cuti Tahunan</option>
        <option value="melahirkan">🤱 Cuti Melahirkan</option>
        <option value="menikah">💍 Menikah</option>
        <option value="menikahkan_anak">👰 Menikahkan Anak</option>
        <option value="khitanan">✂️ Khitanan Anak</option>
        <option value="baptis">✝️ Baptis Anak</option>
        <option value="keluarga_inti_meninggal">🕊️ Keluarga Inti Meninggal</option>
        <option value="anggota_rumah_meninggal">🕊️ Anggota Rumah Meninggal</option>
      </select>
      <div id="kat-info" style="margin-top:5px;font-size:12px;color:#0d9488;display:none"></div>
    </div>
    <div class="row-2">
      <div class="form-group">
        <label>Tanggal Mulai <span style="color:red">*</span></label>
        <input id="c-mulai" type="date" class="form-control" value="${today}" min="${today}" oninput="hitungDurasi()">
      </div>
      <div class="form-group">
        <label>Tanggal Selesai <span style="color:red">*</span></label>
        <input id="c-selesai" type="date" class="form-control" value="${today}" min="${today}" oninput="hitungDurasi()">
      </div>
    </div>
    <div id="durasi-info" style="background:var(--bg);border-radius:8px;padding:8px 12px;font-size:13px;margin-bottom:12px;display:none">
      📅 Durasi: <b id="durasi-val">—</b> hari
      <span id="saldo-warning" style="color:#ef4444;margin-left:8px;display:none">⚠️ Melebihi sisa saldo!</span>
    </div>
    <div class="form-group">
      <label>Alasan / Keterangan <span style="color:red">*</span></label>
      <textarea id="c-alasan" class="form-control" rows="3" placeholder="Jelaskan alasan pengajuan cuti..."></textarea>
    </div>
    ${!IS_KABID_C ? `
    <div class="form-group">
      <label>Pengganti <span style="font-size:12px;color:var(--text-muted)">(opsional)</span></label>
      <select id="c-pengganti" class="form-control">
        ${pggOpts}
      </select>
      <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
        Jika dipilih, pengganti akan dikonfirmasi terlebih dahulu sebelum lanjut ke Kabid
      </div>
    </div>` : ''}
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-primary flex-1" onclick="submitCuti(this)"><i class="fas fa-paper-plane"></i> Ajukan Cuti</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);
}

function hitungDurasi() {
  const mulai   = document.getElementById('c-mulai')?.value;
  const selesai = document.getElementById('c-selesai')?.value;
  if (!mulai || !selesai) return;
  const d1 = new Date(mulai), d2 = new Date(selesai);
  if (d2 < d1) { document.getElementById('c-selesai').value = mulai; return; }
  const durasi = Math.floor((d2 - d1) / 86400000) + 1;
  const infoEl = document.getElementById('durasi-info');
  const valEl  = document.getElementById('durasi-val');
  if (infoEl) infoEl.style.display = 'block';
  if (valEl)  valEl.textContent    = durasi;
  const sisa = parseInt(document.getElementById('saldo-sisa').textContent) || 0;
  const warnEl = document.getElementById('saldo-warning');
  if (warnEl) warnEl.style.display = (sisa > 0 && durasi > sisa) ? 'inline' : 'none';
}

async function submitCuti(btn) {
  const payload = {
    kategori:      document.getElementById('c-kategori').value,
    tgl_mulai:     document.getElementById('c-mulai').value,
    tgl_selesai:   document.getElementById('c-selesai').value,
    alasan:        document.getElementById('c-alasan').value.trim(),
    pengganti_id:  document.getElementById('c-pengganti')?.value || null,
  };
  if (!payload.tgl_mulai || !payload.tgl_selesai) { showToast('Tanggal wajib diisi','error'); return; }
  if (!payload.alasan) { showToast('Alasan wajib diisi','error'); return; }
  if (new Date(payload.tgl_selesai) < new Date(payload.tgl_mulai)) { showToast('Tanggal selesai harus setelah tanggal mulai','error'); return; }

  const restore = btnLoading(btn, 'Mengirim');
  const j = await api('POST', '/app/cuti/store', payload);
  restore();
  if (j.status === 'success') {
    showToast('✅ ' + j.message);
    closeModal();
    loadCuti();
    loadSaldo();
  } else {
    showToast(j.message, 'error');
  }
}

// ── Respon (manager) ──────────────────────────────────
// ── Respon Direktur Cuti ───────────────────────────
async function responDirekturCuti(id, respon) {
  if (respon === 'ditolak') {
    openModal('✗ Tolak Cuti (Direktur)',
      '<div class="form-group"><label>Alasan penolakan <span style="color:red">*</span></label>'
      +'<textarea id="catatan-direktur-cuti" class="form-control" rows="3" placeholder="Masukkan alasan..."></textarea></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-danger flex-1" onclick="submitDirekturCuti('+id+',\'ditolak\')">'
          +'<i class="fas fa-times"></i> Tolak</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
      +'</div>'
    );
    return;
  }
  openModal('✅ Konfirmasi Approve Cuti (Direktur)',
    '<div style="background:#EEF2FF;border:1.5px solid #C7D2FE;border-radius:10px;padding:12px 14px;margin-bottom:12px">'
      +'<div style="font-size:13px;font-weight:700;color:#3730a3;margin-bottom:6px">'
        +'<i class="fas fa-user-tie" style="margin-right:6px"></i>Approve Cuti Kabid'
      +'</div>'
      +'<div style="font-size:12px;color:#374151">Setelah disetujui, pengajuan akan diteruskan ke HRD untuk finalisasi.</div>'
    +'</div>'
    +'<div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label>'
      +'<textarea id="catatan-direktur-cuti" class="form-control" rows="2" placeholder="Catatan dari direktur..."></textarea>'
    +'</div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" style="background:#4338ca;border-color:#4338ca"'
        +' onclick="submitDirekturCuti('+id+',\'disetujui\')">'
        +'<i class="fas fa-check-circle"></i> Approve</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function submitDirekturCuti(id, respon) {
  const btn     = document.querySelector(`[onclick*="submitDirekturCuti(${id}"]`)
               || document.querySelector(`button[onclick*="submitDirekturCuti"]`);
  const restore = btnLoading(btn, respon === 'disetujui' ? 'Approving' : 'Menolak');
  const catatan = document.getElementById('catatan-direktur-cuti')?.value || '';
  const j = await api('POST', '/app/cuti/respon-direktur', { cuti_id: id, respon, catatan });
  restore();
  if (j.status === 'success') { showToast(j.message); closeModal(); loadCuti(); }
  else showToast(j.message, 'error');
}

// ── Respon Pengganti ──────────────────────────────
async function responPengganti(id, respon) {
  // Cari data cuti dari baris tabel
  const rows = window._cutiRows || [];
  const c = rows.find(r => r.id == id) || {};
  const pemohon  = c.nama_karyawan || '—';
  const tglMulai = c.tgl_mulai ? fmt(c.tgl_mulai) : '—';
  const tglSls   = c.tgl_selesai && c.tgl_selesai !== c.tgl_mulai ? ' s/d ' + fmt(c.tgl_selesai) : '';
  const durasi   = c.jumlah_hari ? c.jumlah_hari + ' hari' : '—';
  const alasan   = c.alasan || '—';

  if (respon === 'ditolak') {
    openModal('❌ Tolak Permintaan Pengganti',
      '<div style="background:#FEF3C7;border:1.5px solid #FDE68A;border-radius:10px;padding:12px;margin-bottom:14px;font-size:13px">'
        +'<div style="font-weight:700;color:#92400E;margin-bottom:6px"><i class="fas fa-user-clock" style="margin-right:6px"></i>Detail Cuti yang Diminta</div>'
        +'<div style="display:grid;grid-template-columns:auto 1fr;gap:4px 10px;font-size:12px;color:#374151">'
          +'<span style="color:#92400E;font-weight:600">Pemohon</span><span>'+pemohon+'</span>'
          +'<span style="color:#92400E;font-weight:600">Tanggal</span><span>'+tglMulai+tglSls+'</span>'
          +'<span style="color:#92400E;font-weight:600">Durasi</span><span>'+durasi+'</span>'
          +'<span style="color:#92400E;font-weight:600">Alasan</span><span>'+alasan+'</span>'
        +'</div>'
      +'</div>'
      +'<div class="form-group"><label>Alasan penolakan <span style="font-size:11px;color:var(--text-muted)">(opsional)</span></label>'
        +'<textarea id="catatan-pgg" class="form-control" rows="2" placeholder="Jelaskan alasan..."></textarea></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-outline flex-1" onclick="closeModal()">Kembali</button>'
        +'<button class="btn btn-danger flex-1" onclick="submitPengganti('+id+',\'ditolak\')">'
          +'<i class="fas fa-times"></i> Tolak</button>'
      +'</div>'
    );
    return;
  }

  // Modal consent Bersedia — info lengkap
  openModal('✅ Konfirmasi Kesediaan Pengganti',
    '<div style="background:#EFF6FF;border:1.5px solid #BFDBFE;border-radius:10px;padding:14px;margin-bottom:14px">'
      +'<div style="font-weight:700;color:#1e3a8a;margin-bottom:8px;font-size:14px">'
        +'<i class="fas fa-info-circle" style="margin-right:6px;color:#1D4ED8"></i>Detail Cuti yang Perlu Digantikan'
      +'</div>'
      +'<div style="display:grid;grid-template-columns:auto 1fr;gap:5px 12px;font-size:13px">'
        +'<span style="color:#1D4ED8;font-weight:600">Pemohon</span><span style="color:#1e3a5f">'+pemohon+'</span>'
        +'<span style="color:#1D4ED8;font-weight:600">Tanggal</span><span style="color:#1e3a5f"><b>'+tglMulai+tglSls+'</b></span>'
        +'<span style="color:#1D4ED8;font-weight:600">Durasi</span><span style="color:#1e3a5f"><b>'+durasi+'</b></span>'
        +'<span style="color:#1D4ED8;font-weight:600">Alasan</span><span style="color:#1e3a5f">'+alasan+'</span>'
      +'</div>'
    +'</div>'
    +'<div style="background:#FEF9C3;border:1.5px solid #FDE047;border-radius:10px;padding:12px;margin-bottom:14px;font-size:12px;color:#713F12">'
      +'<i class="fas fa-exclamation-triangle" style="margin-right:6px;color:#CA8A04"></i>'
      +'<b>Perhatian:</b> Dengan menyetujui, kamu menyatakan <b>bersedia menggantikan tugas</b> rekanmu selama periode cuti tersebut. '
      +'Keputusan ini <b>tidak dapat dibatalkan</b> setelah dikonfirmasi.'
    +'</div>'
    +'<div class="form-group"><label>Catatan <span style="font-size:11px;color:var(--text-muted)">(opsional)</span></label>'
      +'<textarea id="catatan-pgg" class="form-control" rows="2" placeholder="Catatan tambahan..."></textarea></div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-outline flex-1" onclick="closeModal()">Kembali</button>'
      +'<button class="btn btn-primary flex-1" onclick="submitPengganti('+id+',\'disetujui\')">'
        +'<i class="fas fa-check"></i> Ya, Saya Bersedia</button>'
    +'</div>'
  );
}

async function submitPengganti(id, respon) {
  const btn     = document.querySelector(`[onclick*="submitPengganti(${id}"]`);
  const restore = btnLoading(btn, respon === 'disetujui' ? 'Menyetujui' : 'Menolak');
  const catatan = document.getElementById('catatan-pgg')?.value || '';
  const j = await api('POST', '/app/cuti/respon-pengganti', { cuti_id: id, respon, catatan });
  restore();
  if (j.status === 'success') { showToast(j.message); closeModal(); loadCuti(); }
  else showToast(j.message, 'error');
}

async function gantiPengganti(id) {
  const jp = await api('GET', '/app/cuti/pengganti');
  const opts = '<option value="">— Lanjut tanpa pengganti —</option>'
    + (jp.data||[]).map(p => `<option value="${p.id}">${p.nama}</option>`).join('');
  openModal('🔄 Pilih Pengganti Baru',
    '<div class="form-group"><label>Pengganti baru</label>'
      +'<select id="pgg-baru" class="form-control">'+opts+'</select></div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" onclick="submitGantiPengganti('+id+')">'
        +'<i class="fas fa-check"></i> Konfirmasi</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function submitGantiPengganti(id) {
  const pggId = document.getElementById('pgg-baru')?.value || null;
  const j = await api('POST', '/app/cuti/ganti-pengganti', { cuti_id: id, pengganti_id: pggId });
  if (j.status === 'success') { showToast(j.message); closeModal(); loadCuti(); }
  else showToast(j.message, 'error');
}

async function responCuti(id, respon) {
  let catatan = '';
  if (respon === 'ditolak') {
    catatan = prompt('Alasan penolakan (opsional):') || '';
  }
  const j = await api('POST', '/app/cuti/respon-kanit', { cuti_id: id, respon, catatan });
  if (j.status === 'success') { showToast(j.message); loadCuti(); loadSaldo(); }
  else showToast(j.message, 'error');
}

// ── Batalkan (karyawan) ───────────────────────────────
async function batalCuti(id) {
  if (!confirm('Batalkan pengajuan cuti ini?')) return;
  const j = await api('POST', '/app/cuti/batal', { cuti_id: id });
  if (j.status === 'success') { showToast(j.message); loadCuti(); loadSaldo(); }
  else showToast(j.message, 'error');
}

// ── Init ──────────────────────────────────────────────
loadCuti();
loadSaldo();
</script>
