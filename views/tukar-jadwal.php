<?php
Auth::guard();
$u       = Auth::user();
$role    = $u['role'];
$myId    = $u['id'];
$myUnitId = (int)($u['unit_id'] ?? 0);
$isManager = in_array($role, ['kanit','kabid','direktur','hrd','superadmin']);
$isKanit   = $role === 'kanit';
$isKabid    = $role === 'kabid';
$isDirektur = $role === 'direktur';
?>

<div class="page-header">
  <h2><i class="fas fa-exchange-alt"></i> Tukar Jadwal</h2>
  <button class="btn btn-primary" onclick="openFormTukar()">
    <i class="fas fa-plus"></i> Ajukan Tukar
  </button>
</div>

<!-- Info singkat -->
<div class="card mb-3" style="background:linear-gradient(135deg,#EFF6FF,#F0FDF4);border:1.5px solid #BFDBFE">
  <div class="card-body" style="font-size:13px;color:#1e40af;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <i class="fas fa-info-circle" style="font-size:18px;flex-shrink:0"></i>
    <div>
      Tukar jadwal memerlukan <b>persetujuan karyawan lawan</b> terlebih dahulu, kemudian baru disetujui oleh <b>Kanit/HRD</b>.
      Jadwal hanya ditukar setelah kedua pihak menyetujui.
    </div>
  </div>
</div>

<?php if ($isManager): ?>
<!-- Tab bar -->
<div class="tj-tabs mb-3">
  <button class="tj-tab active" onclick="setTab('riwayat')" id="tab-riwayat">
    <i class="fas fa-list"></i> Riwayat
  </button>
  <button class="tj-tab" onclick="setTab('grafik')" id="tab-grafik">
    <i class="fas fa-chart-bar"></i> Grafik Departemen
  </button>
</div>
<?php endif; ?>

<!-- PANEL RIWAYAT -->
<div id="panel-riwayat">
  <!-- Filter -->
  <div class="card mb-3">
    <div class="card-body">
      <div class="tj-filter-grid">
        <?php if ($isManager): ?>
        <div class="form-group mb-0">
          <label class="tj-filter-label">Cari Karyawan</label>
          <input id="fil-search" class="form-control" placeholder="🔍 Nama karyawan..." oninput="loadTukar(1)">
        </div>
        <div class="form-group mb-0">
          <label class="tj-filter-label">Departemen</label>
          <?php if ($isKanit): ?>
          <?php
            $unitKanit = $myUnitId ? DB::table('units')->where('id', $myUnitId)->first() : null;
            $namaUnitKanit = $unitKanit['nama'] ?? '—';
          ?>
          <div class="form-control" style="background:var(--bg);color:var(--text);font-weight:600;cursor:default">
            <i class="fas fa-building" style="color:var(--tema);margin-right:6px"></i><?= htmlspecialchars($namaUnitKanit) ?>
          </div>
          <input type="hidden" id="fil-dept" value="<?= $myUnitId ?>">
          <?php elseif ($isKabid): ?>
          <div class="searchable-select" id="wrap-dept">
            <div class="ss-display" id="display-dept" onclick="toggleSSDept()">
              <span id="label-dept" class="ss-placeholder">Riwayat Saya</span>
              <i class="fas fa-chevron-down ss-arrow" id="arrow-dept"></i>
            </div>
            <div class="ss-dropdown" id="dropdown-dept" style="display:none">
              <input type="text" class="ss-search" id="search-dept"
                     placeholder="🔍 Cari departemen..." oninput="filterSSDept()" autocomplete="off">
              <div class="ss-list" id="list-dept"></div>
            </div>
          </div>
          <input type="hidden" id="fil-dept" value="">
          <?php else: ?>
          <div class="searchable-select" id="wrap-dept">
            <div class="ss-display" id="display-dept" onclick="toggleSSDept()">
              <span id="label-dept" class="ss-placeholder">Semua Dept</span>
              <i class="fas fa-chevron-down ss-arrow" id="arrow-dept"></i>
            </div>
            <div class="ss-dropdown" id="dropdown-dept" style="display:none">
              <input type="text" class="ss-search" id="search-dept"
                     placeholder="🔍 Cari departemen..." oninput="filterSSDept()" autocomplete="off">
              <div class="ss-list" id="list-dept"></div>
            </div>
          </div>
          <input type="hidden" id="fil-dept" value="">
          <?php endif; ?>
        </div>
        <div class="form-group mb-0">
          <label class="tj-filter-label">Status</label>
          <select id="fil-status" class="form-control" onchange="loadTukar(1)">
            <option value="">Semua Status</option>
            <option value="menunggu">⏳ Menunggu</option>
            <option value="disetujui">✅ Disetujui</option>
            <option value="ditolak">❌ Ditolak</option>
          </select>
        </div>
        <?php endif; ?>
        <div class="form-group mb-0">
          <label class="tj-filter-label">Dari Tanggal</label>
          <input type="date" id="fil-dari" class="form-control" onchange="loadTukar(1)">
        </div>
        <div class="form-group mb-0">
          <label class="tj-filter-label">Sampai Tanggal</label>
          <input type="date" id="fil-sampai" class="form-control" onchange="loadTukar(1)">
        </div>
        <div class="form-group mb-0" style="display:flex;align-items:flex-end">
          <button class="btn btn-outline btn-block" onclick="resetFilter()" style="white-space:nowrap">
            <i class="fas fa-redo-alt"></i> Reset
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabel -->
  <div class="card">
    <div class="card-header">
      <h3>Riwayat Tukar Jadwal</h3>
      <span id="tj-info-page" style="font-size:12px;color:var(--text-muted)"></span>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr>
            <th>Pemohon</th>
            <?php if ($isManager): ?><th>Departemen</th><?php endif; ?>
            <th><?= $isManager ? 'Jadwal Pemohon' : 'Jadwal Saya' ?></th>
            <th>Karyawan Lawan</th>
            <th>Jadwal Lawan</th>
            <th>Status Lawan</th>
            <th id="th-status-approver">Status Kanit</th>
            <th>Aksi</th>
          </tr></thead>
          <tbody id="tukar-tbody">
            <tr><td colspan="<?= $isManager ? 8 : 7 ?>" class="text-center py-4"><div class="spinner-sm"></div></td></tr>
          </tbody>
        </table>
      </div>
    </div>
    <!-- Pagination -->
    <div class="card-body" style="border-top:1px solid var(--border);padding:10px 16px;display:flex;align-items:center;justify-content:space-between">
      <div id="tj-pag-info" style="font-size:13px;color:var(--text-muted)">—</div>
      <div style="display:flex;gap:8px">
        <button class="btn btn-outline btn-sm" id="btn-prev" onclick="loadTukar(currentPage-1)" disabled>
          <i class="fas fa-chevron-left"></i> Prev
        </button>
        <div id="tj-pag-pages" style="display:flex;gap:4px"></div>
        <button class="btn btn-outline btn-sm" id="btn-next" onclick="loadTukar(currentPage+1)" disabled>
          Next <i class="fas fa-chevron-right"></i>
        </button>
      </div>
    </div>
  </div>
</div>

<?php if ($isManager): ?>
<!-- PANEL GRAFIK -->
<div id="panel-grafik" style="display:none">

  <!-- ── Header Filter ─────────────────────────────── -->
  <div class="gr-header">
    <div class="gr-header-left">
      <div class="gr-title">📊 Analitik Tukar Jadwal</div>
      <div class="gr-subtitle" id="gr-period-label">Memuat data...</div>
    </div>
    <div class="gr-header-right">
      <div class="gr-filter-group">
        <label class="gr-filter-label">Dari</label>
        <input type="date" id="gr-dari" class="gr-date-input" onchange="loadGrafik()">
      </div>
      <div class="gr-filter-sep">—</div>
      <div class="gr-filter-group">
        <label class="gr-filter-label">Sampai</label>
        <input type="date" id="gr-sampai" class="gr-date-input" onchange="loadGrafik()">
      </div>
    </div>
  </div>

  <!-- ── KPI Strip ──────────────────────────────────── -->
  <div id="gr-kpi-strip" class="gr-kpi-strip">
    <!-- filled by JS -->
  </div>

  <!-- ── Charts Row ────────────────────────────────── -->
  <div class="gr-charts-grid">

    <!-- Bar chart — per departemen -->
    <div class="gr-card gr-card-bar">
      <div class="gr-card-head">
        <div>
          <div class="gr-card-title">Tukar Jadwal per Departemen</div>
          <div class="gr-card-sub">Distribusi pengajuan berdasarkan unit kerja</div>
        </div>
        <div class="gr-legend-inline" id="gr-bar-legend"></div>
      </div>
      <div class="gr-chart-wrap" style="height:300px">
        <canvas id="chart-bar"></canvas>
      </div>
    </div>

    <!-- Donut — distribusi status -->
    <div class="gr-card gr-card-donut">
      <div class="gr-card-head">
        <div>
          <div class="gr-card-title">Distribusi Status</div>
          <div class="gr-card-sub">Keseluruhan pengajuan</div>
        </div>
      </div>
      <div class="gr-donut-wrap">
        <div class="gr-donut-canvas">
          <canvas id="chart-pie"></canvas>
          <div class="gr-donut-center">
            <div id="pie-total" class="gr-donut-num">0</div>
            <div class="gr-donut-lbl">Total</div>
          </div>
        </div>
        <div id="pie-legend" class="gr-donut-legend"></div>
      </div>
    </div>

  </div><!-- /gr-charts-grid -->

  <!-- ── Detail Table ──────────────────────────────── -->
  <div class="gr-card" style="margin-top:0">
    <div class="gr-card-head">
      <div>
        <div class="gr-card-title">Ringkasan per Departemen</div>
        <div class="gr-card-sub">Detail angka dan tingkat persetujuan</div>
      </div>
    </div>
    <div class="gr-table-wrap">
      <table class="gr-table">
        <thead>
          <tr>
            <th>Departemen</th>
            <th class="tc">Total</th>
            <th class="tc">✅ Disetujui</th>
            <th class="tc">❌ Ditolak</th>
            <th class="tc">⏳ Menunggu</th>
            <th>Tingkat Setuju</th>
          </tr>
        </thead>
        <tbody id="grafik-tbody">
          <tr><td colspan="6" class="gr-loading"><div class="spinner-sm"></div></td></tr>
        </tbody>
      </table>
    </div>
  </div>

</div><!-- /panel-grafik -->
<?php endif; ?>

<script>
document.head.insertAdjacentHTML("beforeend","<script src=\"https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js\"><\/script>");
const MY_ID      = <?= $myId ?>;
const IS_MANAGER = <?= $isManager ? 'true' : 'false' ?>;
const IS_KANIT   = <?= $isKanit   ? 'true' : 'false' ?>;
const IS_KABID    = <?= $isKabid    ? 'true' : 'false' ?>;
const IS_DIREKTUR = <?= $isDirektur ? 'true' : 'false' ?>;
const MY_ROLE     = '<?= $role ?>';
const MY_UNIT_ID = <?= $myUnitId ?>;
const COL_COUNT  = IS_MANAGER ? 8 : 7;

// ── Init filter defaults ──────────────────────────
function _dateOffset(days) {
  const d = new Date();
  d.setDate(d.getDate() + days);
  return d.toISOString().slice(0,10);
}

(function initFilters() {
  const today = _dateOffset(0);
  const h7    = _dateOffset(-7);

  const fd = document.getElementById('fil-dari');
  const fs = document.getElementById('fil-sampai');
  if (fd && !fd.value) fd.value = h7;
  if (fs && !fs.value) fs.value = today;

  const gd = document.getElementById('gr-dari');
  const gs = document.getElementById('gr-sampai');
  const month1 = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0,10);
  if (gd && !gd.value) gd.value = month1;
  if (gs && !gs.value) gs.value = today;

  if (IS_MANAGER && !IS_KANIT) _loadDeptOptions();
  if (IS_KABID) loadGrafik(); // kabid: auto-load grafik unit binaan
})();

// ── Searchable select — Departemen ───────────────
let _deptData = [];

async function _loadDeptOptions() {
  try {
    // Kabid: hanya unit binaan + opsi "Riwayat Saya"
    // HRD/superadmin: semua unit
    const url = IS_KABID ? '/app/tukar_jadwal/kabid-units' : '/app/jadwal/units';
    const j = await api('GET', url);
    const emptyLabel = IS_KABID ? 'Riwayat Saya' : 'Semua Departemen';
    _deptData = [{ value: '', label: emptyLabel }].concat(
      (j.data || []).map(u => ({ value: String(u.id), label: u.nama }))
    );
    _renderDeptList('');
  } catch(e) {}
}

function _renderDeptList(q) {
  const list = document.getElementById('list-dept');
  if (!list) return;
  const cur  = document.getElementById('fil-dept')?.value || '';
  const items = _deptData.filter(it => it.label.toLowerCase().includes(q.toLowerCase()));
  if (!items.length) { list.innerHTML = '<div class="ss-empty">Tidak ditemukan</div>'; return; }
  list.innerHTML = items.map(it => {
    const safeLabel = it.label.replace(/'/g,"&#39;").replace(/"/g,'&quot;');
    return `<div class="ss-item ${cur === it.value ? 'active' : ''}"
      data-val="${it.value}" data-label="${safeLabel}" onclick="selectDept(this)">
      ${it.label}
    </div>`;
  }).join('');
}

function toggleSSDept() {
  const dd  = document.getElementById('dropdown-dept');
  const arr = document.getElementById('arrow-dept');
  const open = dd.style.display === 'none';
  // Tutup dulu semua dropdown lain
  document.querySelectorAll('.ss-dropdown').forEach(el => el.style.display = 'none');
  document.querySelectorAll('.ss-arrow').forEach(el => el.classList.remove('ss-open'));
  if (open) {
    dd.style.display = 'block';
    arr?.classList.add('ss-open');
    document.getElementById('search-dept').value = '';
    _renderDeptList('');
    setTimeout(() => document.getElementById('search-dept')?.focus(), 40);
  }
}

function filterSSDept() {
  const q = document.getElementById('search-dept')?.value || '';
  _renderDeptList(q);
}

function selectDept(el) {
  const value = el.dataset.val;
  const label = el.dataset.label.replace(/&#39;/g,"'").replace(/&quot;/g,'"');
  document.getElementById('fil-dept').value = value;
  const span = document.getElementById('label-dept');
  if (span) {
    span.textContent = label || (IS_KABID ? 'Riwayat Saya' : 'Semua Departemen');
    span.classList.toggle('ss-placeholder', !value);
  }
  document.getElementById('dropdown-dept').style.display = 'none';
  document.getElementById('arrow-dept')?.classList.remove('ss-open');
  loadTukar(1);
}

// Tutup dropdown saat klik di luar
document.addEventListener('click', e => {
  if (!e.target.closest('.searchable-select')) {
    document.querySelectorAll('.ss-dropdown').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.ss-arrow').forEach(el => el.classList.remove('ss-open'));
  }
});

// ── Tab ───────────────────────────────────────────
function setTab(name) {
  document.getElementById('panel-riwayat').style.display = name === 'riwayat' ? 'block' : 'none';
  const gEl = document.getElementById('panel-grafik');
  if (gEl) gEl.style.display = name === 'grafik' ? 'block' : 'none';
  document.querySelectorAll('.tj-tab').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + name)?.classList.add('active');
  if (name === 'grafik') loadGrafik();
}

// ── Pagination state ──────────────────────────────
let currentPage = 1;
let lastPage    = 1;

function resetFilter() {
  const today = _dateOffset(0);
  const h7    = _dateOffset(-7);
  ['fil-search','fil-status'].forEach(id => {
    const el = document.getElementById(id); if (el) el.value = '';
  });
  // Reset searchable dept
  if (!IS_KANIT) {
    document.getElementById('fil-dept').value = '';
    const span = document.getElementById('label-dept');
    const lbl  = IS_KABID ? 'Riwayat Saya' : 'Semua Departemen';
    if (span) { span.textContent = lbl; span.classList.add('ss-placeholder'); }
  }
  document.getElementById('fil-dari').value   = h7;
  document.getElementById('fil-sampai').value = today;
  loadTukar(1);
}

const STATUS_ST = {
  menunggu:  ['#FEF3C7','#92400E','⏳'],
  disetujui: ['#DCFCE7','#166534','✅'],
  ditolak:   ['#FEE2E2','#991B1B','❌'],
};

function tjBadge(status) {
  const [bg,fc,icon] = STATUS_ST[status] || ['#F1F5F9','#475569','❓'];
  return `<span class="badge-tj" style="background:${bg};color:${fc}">${icon} ${status||'—'}</span>`;
}

function fmtTgl(tgl) {
  if (!tgl || tgl === '—') return '—';
  return new Date(tgl).toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'});
}

// ── Load tabel ─────────────────────────────────────
async function loadTukar(page = 1) {
  currentPage = page;
  const tbody  = document.getElementById('tukar-tbody');
  const search = document.getElementById('fil-search')?.value?.toLowerCase() || '';
  const status = document.getElementById('fil-status')?.value || '';
  const dept   = document.getElementById('fil-dept')?.value   || '';
  const dari   = document.getElementById('fil-dari')?.value   || '';
  const sampai = document.getElementById('fil-sampai')?.value || '';

  tbody.innerHTML = `<tr><td colspan="${COL_COUNT}" class="text-center py-4"><div class="spinner-sm"></div></td></tr>`;

  const params = new URLSearchParams({ page, dari, sampai });
  if (dept) params.set('unit_id', dept);
  const j   = await api('GET', `/app/tukar_jadwal/index?${params}`);
  let rows  = j.data?.data || j.data || [];
  const total   = j.data?.total    || rows.length;
  const perPage = j.data?.per_page || 15;
  lastPage      = j.data?.last_page || Math.ceil(total / perPage) || 1;

  // Client-side filter search & status
  if (status) rows = rows.filter(r => r.status_kanit === status || r.status_lawan === status);
  if (search) rows = rows.filter(r =>
    (r.nama_pemohon||'').toLowerCase().includes(search) ||
    (r.nama_lawan||'').toLowerCase().includes(search) ||
    (r.unit_pemohon||'').toLowerCase().includes(search)
  );

  // Update pagination UI
  updatePagination(total, perPage, page);

  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="${COL_COUNT}" class="text-center text-muted py-4">Belum ada pengajuan tukar jadwal</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(t => {
    const isPemohon = t.pemohon_id == MY_ID;
    const isLawan   = t.lawan_id   == MY_ID;

    let aksi = '—';
    if (t.status_lawan === 'menunggu' && isLawan) {
      aksi = `
        <button class="btn btn-sm btn-setuju-lawan" id="btn-setuju-${t.id}"
          style="background:#DCFCE7;color:#166534;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px;transition:all .2s"
          onclick="responLawanWithLoading(this,${t.id},'disetujui')">✓ Setuju</button>
        <button class="btn btn-sm" style="background:#FEE2E2;color:#991B1B;border:none;border-radius:6px;padding:3px 10px;cursor:pointer"
          onclick="responLawan(${t.id},'ditolak')">✗ Tolak</button>`;
    } else if (IS_MANAGER && t.status_lawan === 'disetujui'
               && t.role_pemohon === 'kabid' && t.status_kanit === 'menunggu') {
      // Kabid tukar — 1 tombol sesuai role yang login, paralel
      if (IS_DIREKTUR && t.status_direktur === 'menunggu') {
        aksi = `
          <button class="btn btn-sm" style="background:#E0E7FF;color:#3730a3;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px;font-weight:600"
            onclick="responDirektur(${t.id},'disetujui')">✓ Approve</button>
          <button class="btn btn-sm" style="background:#FEE2E2;color:#991B1B;border:none;border-radius:6px;padding:3px 10px;cursor:pointer"
            onclick="responDirektur(${t.id},'ditolak')">✗ Tolak</button>`;
      } else if ((MY_ROLE === 'hrd' || MY_ROLE === 'superadmin')) {
        aksi = `
          <button class="btn btn-sm" style="background:#DCFCE7;color:#166534;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px;font-weight:600"
            onclick="responKanit(${t.id},'disetujui')">✓ Approve</button>
          <button class="btn btn-sm" style="background:#FEE2E2;color:#991B1B;border:none;border-radius:6px;padding:3px 10px;cursor:pointer"
            onclick="responKanit(${t.id},'ditolak')">✗ Tolak</button>`;
      }
    } else if (IS_MANAGER && t.status_lawan === 'disetujui'
               && t.role_pemohon === 'kanit' && t.status_kabid === 'menunggu'
               && (IS_KABID || MY_ROLE === 'hrd' || MY_ROLE === 'superadmin')) {
      // Kanit tukar → kabid/hrd approve
      aksi = `
        <button class="btn btn-sm" style="background:#EDE9FE;color:#5b21b6;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px;font-weight:600"
          onclick="responKabid(${t.id},'disetujui')">✓ Approve Kabid</button>
        <button class="btn btn-sm" style="background:#FEE2E2;color:#991B1B;border:none;border-radius:6px;padding:3px 10px;cursor:pointer"
          onclick="responKabid(${t.id},'ditolak')">✗ Tolak</button>`;
    } else if (IS_MANAGER && t.status_lawan === 'disetujui'
               && (t.role_pemohon !== 'kanit') && t.status_kanit === 'menunggu'
               && !IS_KABID) {
      // Karyawan biasa → kanit/hrd approve
      aksi = `
        <button class="btn btn-sm" style="background:#DCFCE7;color:#166534;border:none;border-radius:6px;padding:3px 10px;cursor:pointer;margin-right:4px"
          onclick="responKanit(${t.id},'disetujui')">✓ Approve</button>
        <button class="btn btn-sm" style="background:#FEE2E2;color:#991B1B;border:none;border-radius:6px;padding:3px 10px;cursor:pointer"
          onclick="responKanit(${t.id},'ditolak')">✗ Tolak</button>`;
    } else if (isPemohon && t.status_lawan === 'menunggu') {
      aksi = `<button class="btn btn-sm btn-outline" style="font-size:11px" onclick="batalTukar(${t.id})">Batalkan</button>`;
    }

    const unitCell = IS_MANAGER
      ? `<td><span style="font-size:12px;background:#EFF6FF;color:#1e40af;padding:2px 8px;border-radius:10px;white-space:nowrap">${t.unit_pemohon||'—'}</span></td>`
      : '';

    return `<tr>
      <td><b>${t.nama_pemohon||'—'}</b>${isPemohon ? ' <small style="color:var(--tema)">(Saya)</small>' : ''}</td>
      ${unitCell}
      <td>${fmtTgl(t.tgl_pemohon)}<br><small class="text-muted">${t.is_libur_pemohon ? '🏖 Libur' : (t.shift_pemohon||'')}</small></td>
      <td><b>${t.nama_lawan||'—'}</b>${isLawan ? ' <small style="color:var(--tema)">(Saya)</small>' : ''}</td>
      <td>${fmtTgl(t.tgl_lawan)}<br><small class="text-muted">${t.is_libur_lawan ? '🏖 Libur' : (t.shift_lawan||'')}</small></td>
      <td>${tjBadge(t.status_lawan)}</td>
      <td>${(() => {
        if (t.role_pemohon === 'kanit' && t.status_kabid != null)
          return tjBadge(t.status_kabid) + '<br><small style="color:#7c3aed;font-size:10px">Kabid</small>';
        if (t.role_pemohon === 'kabid' && t.status_direktur != null) {
          // Siapa yang approve duluan — yang satunya tidak perlu tampil
          if (t.status_direktur === 'disetujui')
            return tjBadge('disetujui') + '<br><small style="color:#3730a3;font-size:10px">oleh Direktur</small>';
          if (t.status_kanit === 'disetujui')
            return tjBadge('disetujui') + '<br><small style="color:#166534;font-size:10px">oleh HRD</small>';
          if (t.status_direktur === 'ditolak')
            return tjBadge('ditolak') + '<br><small style="color:#3730a3;font-size:10px">oleh Direktur</small>';
          if (t.status_kanit === 'ditolak')
            return tjBadge('ditolak') + '<br><small style="color:#166534;font-size:10px">oleh HRD</small>';
          return tjBadge('menunggu') + '<br><small style="color:#64748b;font-size:10px">Direktur/HRD</small>';
        }
        return tjBadge(t.status_kanit);
      })()}</td>
      <td style="white-space:nowrap">${aksi}</td>
    </tr>`;
  }).join('');
}

function updatePagination(total, perPage, page) {
  const info    = document.getElementById('tj-pag-info');
  const pages   = document.getElementById('tj-pag-pages');
  const btnPrev = document.getElementById('btn-prev');
  const btnNext = document.getElementById('btn-next');
  const infoTop = document.getElementById('tj-info-page');

  const from = total === 0 ? 0 : (page-1)*perPage + 1;
  const to   = Math.min(page*perPage, total);
  const pText = `${from}–${to} dari ${total} data`;

  if (info)    info.textContent = pText;
  if (infoTop) infoTop.textContent = total > 0 ? `Halaman ${page} / ${lastPage}` : '';
  if (btnPrev) btnPrev.disabled = page <= 1;
  if (btnNext) btnNext.disabled = page >= lastPage;

  if (pages) {
    // Tampilkan max 5 nomor halaman
    const range = [];
    const delta = 2;
    for (let i = Math.max(1, page-delta); i <= Math.min(lastPage, page+delta); i++) range.push(i);
    pages.innerHTML = range.map(p => `
      <button class="btn btn-sm ${p===page ? 'btn-primary' : 'btn-outline'}"
              onclick="loadTukar(${p})" style="min-width:34px;padding:4px 8px">${p}</button>
    `).join('');
  }
}

// ── Grafik ─────────────────────────────────────────
// ── Grafik ─────────────────────────────────────────
let chartBar = null, chartPie = null;

async function loadGrafik() {
  const dari   = document.getElementById('gr-dari')?.value   || '';
  const sampai = document.getElementById('gr-sampai')?.value || '';

  // Period subtitle
  const subtitleEl = document.querySelector('.gr-subtitle');
  if (subtitleEl && dari && sampai) {
    const fmt = d => new Date(d).toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'});
    subtitleEl.textContent = `${fmt(dari)} — ${fmt(sampai)}`;
  }

  const tbody = document.getElementById('grafik-tbody');
  if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="gr-loading"><div class="spinner-sm"></div></td></tr>';

  const params = new URLSearchParams({ dari, sampai });
  const j    = await api('GET', `/app/tukar_jadwal/grafik?${params}`);
  const rows = j.data || [];

  const totTotal     = rows.reduce((s,r) => s + parseInt(r.total    ||0), 0);
  const totDisetujui = rows.reduce((s,r) => s + parseInt(r.disetujui||0), 0);
  const totMenunggu  = rows.reduce((s,r) => s + parseInt(r.menunggu ||0), 0);
  const totDitolak   = rows.reduce((s,r) => s + parseInt(r.ditolak  ||0), 0);
  const pctGlobal    = totTotal > 0 ? Math.round(totDisetujui / totTotal * 100) : 0;

  // KPI Strip
  const kpiEl = document.getElementById('gr-kpi-strip');
  if (kpiEl) {
    const kpis = [
      { icon:'🔄', val: totTotal,         lbl:'Total Pengajuan', color:'#3b82f6', bg:'rgba(59,130,246,.13)'  },
      { icon:'✅', val: totDisetujui,     lbl:'Disetujui',       color:'#22c55e', bg:'rgba(34,197,94,.13)'   },
      { icon:'⏳', val: totMenunggu,      lbl:'Menunggu',        color:'#f59e0b', bg:'rgba(245,158,11,.13)'  },
      { icon:'❌', val: totDitolak,       lbl:'Ditolak',         color:'#ef4444', bg:'rgba(239,68,68,.13)'   },
      { icon:'📈', val: pctGlobal + '%',  lbl:'Tingkat Setuju',  color:'#a78bfa', bg:'rgba(167,139,250,.13)' },
    ];
    kpiEl.innerHTML = kpis.map(k => `
      <div class="gr-kpi" style="--kpi-color:${k.color};--kpi-bg:${k.bg}">
        <div class="gr-kpi-icon">${k.icon}</div>
        <div>
          <div class="gr-kpi-val">${k.val}</div>
          <div class="gr-kpi-lbl">${k.lbl}</div>
        </div>
      </div>`).join('');
  }

  // Bar legend
  const barLegEl = document.getElementById('gr-bar-legend');
  if (barLegEl) {
    barLegEl.innerHTML = [['#22c55e','Disetujui'],['#f59e0b','Menunggu'],['#ef4444','Ditolak']]
      .map(([c,l]) => `<div class="gr-legend-dot"><span style="background:${c}"></span>${l}</div>`).join('');
  }

  // Bar Chart — horizontal
  const canvasBar = document.getElementById('chart-bar');
  if (canvasBar) {
    if (chartBar) chartBar.destroy();
    if (rows.length) {
      chartBar = new Chart(canvasBar, {
        type: 'bar',
        data: {
          labels: rows.map(r => r.unit),
          datasets: [
            { label:'Disetujui', data: rows.map(r=>parseInt(r.disetujui||0)), backgroundColor:'rgba(34,197,94,.85)',  borderRadius:4, borderSkipped:false },
            { label:'Menunggu',  data: rows.map(r=>parseInt(r.menunggu||0)),  backgroundColor:'rgba(245,158,11,.85)', borderRadius:4, borderSkipped:false },
            { label:'Ditolak',   data: rows.map(r=>parseInt(r.ditolak||0)),   backgroundColor:'rgba(239,68,68,.85)',  borderRadius:4, borderSkipped:false },
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false, indexAxis: 'y',
          plugins: {
            legend: { display:false },
            tooltip: {
              backgroundColor:'#0d1829', borderColor:'#1e3a6e', borderWidth:1,
              titleColor:'#e2eaf8', bodyColor:'#6b8fc7', padding:12,
              callbacks: {
                footer: items => {
                  const idx   = items[0].dataIndex;
                  const total = items[0].chart.data.datasets.reduce((s,ds)=>s+(ds.data[idx]||0),0);
                  return `Total: ${total}`;
                }
              }
            }
          },
          scales: {
            x: { stacked:true, beginAtZero:true, ticks:{color:'#6b8fc7',font:{size:12},stepSize:1},
                 grid:{color:'rgba(30,58,110,.5)'}, border:{color:'#1e3a6e'} },
            y: { stacked:true, ticks:{color:'#e2eaf8',font:{size:13,weight:'600'}},
                 grid:{display:false}, border:{color:'#1e3a6e'} }
          }
        }
      });
    }
  }

  // Donut Chart
  const canvasPie   = document.getElementById('chart-pie');
  const pieTotalEl  = document.getElementById('pie-total');
  if (pieTotalEl) pieTotalEl.textContent = totTotal;

  if (canvasPie) {
    if (chartPie) chartPie.destroy();
    if (totTotal > 0) {
      chartPie = new Chart(canvasPie, {
        type: 'doughnut',
        data: {
          labels: ['Disetujui','Menunggu','Ditolak'],
          datasets: [{
            data: [totDisetujui, totMenunggu, totDitolak],
            backgroundColor: ['rgba(34,197,94,.9)','rgba(245,158,11,.9)','rgba(239,68,68,.9)'],
            borderColor: '#111f38', borderWidth:3, hoverOffset:6,
          }]
        },
        options: {
          responsive:true, maintainAspectRatio:false, cutout:'74%',
          plugins: {
            legend:{display:false},
            tooltip:{
              backgroundColor:'#0d1829', borderColor:'#1e3a6e', borderWidth:1,
              titleColor:'#e2eaf8', bodyColor:'#6b8fc7',
              callbacks:{ label: ctx => ` ${ctx.label}: ${ctx.raw} (${totTotal>0?Math.round(ctx.raw/totTotal*100):0}%)` }
            }
          }
        }
      });
    }
  }

  // Donut legend + mini bar
  const pieLegEl = document.getElementById('pie-legend');
  if (pieLegEl) {
    pieLegEl.innerHTML = '';  // clear dulu sebelum render
    [['Disetujui',totDisetujui,'#22c55e'],['Menunggu',totMenunggu,'#f59e0b'],['Ditolak',totDitolak,'#ef4444']].forEach(([lbl,val,col]) => {
      const pct = totTotal > 0 ? Math.round(val/totTotal*100) : 0;
      pieLegEl.innerHTML += `<div class="gr-donut-leg-item">
        <div style="width:10px;height:10px;border-radius:50%;background:${col};flex-shrink:0"></div>
        <span style="flex:1;font-size:13px;color:#e2eaf8">${lbl}</span>
        <div class="gr-donut-leg-bar"><div class="gr-donut-leg-fill" style="width:${pct}%;background:${col}"></div></div>
        <span class="gr-donut-leg-val" style="color:${col}">${val}</span>
        <span class="gr-donut-leg-pct">${pct}%</span>
      </div>`;
    });
  }

  // Detail table
  if (tbody) {
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="gr-loading" style="color:#6b8fc7">Tidak ada data untuk periode ini</td></tr>';
    } else {
      const rankBg = ['#f59e0b22','#94a3b822','#cd7c2c22'];
      const rankFc = ['#f59e0b','#94a3b8','#cd7c2c'];
      tbody.innerHTML = rows.map((r,i) => {
        const total = parseInt(r.total||0);
        const pct   = total>0 ? Math.round(parseInt(r.disetujui||0)/total*100) : 0;
        const barC  = pct>=70?'#22c55e':pct>=40?'#f59e0b':'#ef4444';
        const rank  = `<span class="gr-dept-rank" style="background:${rankBg[i]||'transparent'};color:${rankFc[i]||'#6b8fc7'}">${i+1}</span>`;
        return `<tr>
          <td><div style="display:flex;align-items:center">${rank}<span class="gr-dept-name">${r.unit||'—'}</span></div></td>
          <td class="tc"><b style="color:#3b82f6;font-size:16px">${total}</b></td>
          <td class="tc"><b style="color:#22c55e">${r.disetujui||0}</b></td>
          <td class="tc"><b style="color:#ef4444">${r.ditolak||0}</b></td>
          <td class="tc"><b style="color:#f59e0b">${r.menunggu||0}</b></td>
          <td><div class="gr-pct-bar">
            <div class="gr-pct-track"><div class="gr-pct-fill" style="width:${pct}%;background:${barC}"></div></div>
            <span class="gr-pct-val" style="color:${barC}">${pct}%</span>
          </div></td>
        </tr>`;
      }).join('');
    }
  }
}

// ── Form Ajukan ───────────────────────────────────
function openFormTukar() {
  const now = new Date();
  const bulanOpts = [-1, 0, 1, 2].map(d => {
    const dt = new Date(now.getFullYear(), now.getMonth() + d, 1);
    const val = dt.getFullYear()+'-'+(dt.getMonth()+1);
    const lbl = dt.toLocaleDateString('id-ID',{month:'long',year:'numeric'});
    return '<option value="'+val+'"'+(d===0?' selected':'')+'>'+lbl+'</option>';
  }).join('');

  openModal('🔄 Ajukan Tukar Jadwal',
    '<div class="form-group">'
    +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Jadwal Saya yang Ditukar <span style="color:red">*</span></label>'
    +'<div style="display:flex;gap:8px">'
      +'<select id="tj-bulan-saya" class="form-control" style="width:160px" onchange="loadJadwalSaya()">'
        +bulanOpts
      +'</select>'
      +'<select id="tj-jadwal-saya" class="form-control" style="flex:1">'
        +'<option value="">— Memuat... —</option>'
      +'</select>'
    +'</div>'
    +'</div>'

    +'<div id="tj-saya-preview" style="display:none;background:#EFF6FF;border:1.5px solid #BFDBFE;border-radius:10px;padding:10px 14px;margin-bottom:12px;font-size:13px">'
    +'</div>'

    +'<hr style="margin:4px 0 12px">'

    +'<div class="form-group">'
    +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Karyawan Lawan Tukar <span style="color:red">*</span></label>'
    +'<select id="tj-lawan" class="form-control" onchange="loadJadwalLawan()">'
      +'<option value="">— Memuat daftar karyawan... —</option>'
    +'</select>'
    +'</div>'

    +'<div class="form-group">'
    +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Jadwal Lawan yang Diambil <span style="color:red">*</span></label>'
    +'<select id="tj-jadwal-lawan" class="form-control" onchange="previewCrossDate()" disabled>'
      +'<option value="">— Pilih karyawan dulu —</option>'
    +'</select>'
    +'</div>'

    +'<div id="tj-cross-preview" style="display:none;border-radius:10px;padding:12px 14px;margin-bottom:8px;font-size:13px"></div>'

    +'<div class="form-group">'
    +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Alasan Tukar <span style="color:red">*</span></label>'
    +'<textarea id="tj-alasan" class="form-control" rows="2" placeholder="Alasan tukar jadwal..."></textarea>'
    +'</div>'

    +'<div class="mt-3 d-flex gap-2">'
    +'<button class="btn btn-primary flex-1" onclick="submitTukar(this)"><i class="fas fa-paper-plane"></i> Ajukan</button>'
    +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );

  loadJadwalSaya();
  loadKaryawanList();
}

let jadwalSayaCache = [], jadwalLawanCache = [];

async function loadJadwalSaya() {
  const bv  = document.getElementById('tj-bulan-saya')?.value || '';
  const [tahun, bulan] = bv.split('-').map(Number);
  const sel = document.getElementById('tj-jadwal-saya');
  if (!sel) return;
  sel.innerHTML = '<option value="">⏳ Memuat...</option>';
  const j   = await api('GET', '/app/tukar_jadwal/jadwal-user?user_id='+MY_ID+'&bulan='+bulan+'&tahun='+tahun);
  jadwalSayaCache = j.data || [];
  if (!jadwalSayaCache.length) {
    sel.innerHTML = '<option value="">— Tidak ada jadwal bulan ini —</option>';
    document.getElementById('tj-saya-preview').style.display = 'none';
    return;
  }
  sel.innerHTML = '<option value="">— Pilih jadwal —</option>'
    + jadwalSayaCache.map(jd => {
        const isLibur = jd.is_libur == 1;
        const label   = isLibur
          ? fmtTgl(jd.tanggal)+' — 🏖 Libur'
          : fmtTgl(jd.tanggal)+' — '+(jd.shift_nama||jd.shift||'')+' ('+(jd.jam_masuk||'').substring(0,5)+'–'+(jd.jam_pulang||'').substring(0,5)+')';
        return '<option value="'+jd.id+'" data-libur="'+jd.is_libur+'">'+label+'</option>';
      }).join('');
  sel.onchange = () => previewCrossDate();
}

async function loadKaryawanList() {
  // Gunakan endpoint khusus di tukar_jadwal — accessible oleh semua role
  const j   = await api('GET', '/app/tukar_jadwal/karyawan');
  const sel = document.getElementById('tj-lawan');
  if (!sel) return;
  const list = j.data || [];
  if (!list.length) {
    sel.innerHTML = '<option value="">— Tidak ada karyawan tersedia —</option>';
    return;
  }
  sel.innerHTML = '<option value="">— Pilih karyawan —</option>' +
    list.map(u => `<option value="${u.id}">${u.nama}${u.nama_unit && u.nama_unit !== '—' ? ' ('+u.nama_unit+')' : ''}</option>`).join('');
}

async function loadJadwalLawan() {
  const lawanId = document.getElementById('tj-lawan')?.value;
  const sel     = document.getElementById('tj-jadwal-lawan');
  if (!sel) return;
  if (!lawanId) {
    sel.innerHTML = '<option value="">— Pilih karyawan dulu —</option>';
    sel.disabled  = true;
    document.getElementById('tj-cross-preview').style.display = 'none';
    return;
  }
  sel.innerHTML = '<option value="">⏳ Memuat jadwal...</option>';
  sel.disabled  = true;

  // semua=1: ambil 3 bulan ke depan agar bisa cross-date
  const j = await api('GET', '/app/tukar_jadwal/jadwal-user?user_id='+lawanId+'&semua=1');
  jadwalLawanCache = j.data || [];

  if (!jadwalLawanCache.length) {
    sel.innerHTML = '<option value="">— Tidak ada jadwal tersedia —</option>';
    return;
  }
  sel.innerHTML = '<option value="">— Pilih jadwal lawan —</option>'
    + jadwalLawanCache.map(jd => {
        const isLibur = jd.is_libur == 1;
        const label   = isLibur
          ? fmtTgl(jd.tanggal)+' — 🏖 Libur'
          : fmtTgl(jd.tanggal)+' — '+(jd.shift_nama||jd.shift||'')+' ('+(jd.jam_masuk||'').substring(0,5)+'–'+(jd.jam_pulang||'').substring(0,5)+')';
        return '<option value="'+jd.id+'" data-libur="'+jd.is_libur+'">'+label+'</option>';
      }).join('');
  sel.disabled = false;
}

// ── Helper: cek overlap jam di frontend ──
function jamOverlap(j1, j2) {
  const toMin = t => {
    if (!t) return -1;
    const p = t.substring(0,5).split(':').map(Number);
    return p[0]*60 + (p[1]||0);
  };
  let s1 = toMin(j1.jam_masuk), e1 = toMin(j1.jam_pulang);
  let s2 = toMin(j2.jam_masuk), e2 = toMin(j2.jam_pulang);
  if (s1 < 0 || e1 < 0 || s2 < 0 || e2 < 0) return false;
  if (e1 <= s1) e1 += 1440; // overnight
  if (e2 <= s2) e2 += 1440;
  return s1 < e2 && s2 < e1;
}

function previewCrossDate() {
  const jSayaId  = parseInt(document.getElementById('tj-jadwal-saya')?.value  || 0);
  const jLawanId = parseInt(document.getElementById('tj-jadwal-lawan')?.value || 0);
  const prevSaya  = document.getElementById('tj-saya-preview');
  const prevCross = document.getElementById('tj-cross-preview');

  // Preview jadwal saya
  const jSaya = jadwalSayaCache.find(j => j.id == jSayaId);
  if (jSaya && prevSaya) {
    prevSaya.style.display = 'block';
    const isLiburSaya = jSaya.is_libur == 1;
    if (isLiburSaya) {
      prevSaya.style.background = '#FEF3C7';
      prevSaya.style.borderColor = '#FDE68A';
    } else {
      prevSaya.style.background = '#EFF6FF';
      prevSaya.style.borderColor = '#BFDBFE';
    }
    prevSaya.innerHTML = (isLiburSaya
      ? '<i class="fas fa-umbrella-beach" style="color:#92400E;margin-right:6px"></i>'
      : '<i class="fas fa-calendar-check" style="color:#1D4ED8;margin-right:6px"></i>')
      +'<b>Jadwal kamu:</b> '+fmtTgl(jSaya.tanggal)+' — '
      +(isLiburSaya
        ? '<b style="color:#92400E">🏖 Libur</b>'
          +'<span style="color:#92400E;font-size:11px;margin-left:8px">'
          +'Kamu akan menawarkan hari liburmu untuk ditukar (nyaur)</span>'
        : '<b>'+(jSaya.shift_nama||jSaya.shift||'')+'</b>'
          +' <span style="color:#64748b">('+( jSaya.jam_masuk||'').substring(0,5)+'–'+(jSaya.jam_pulang||'').substring(0,5)+')</span>'
      );
  } else if (prevSaya) {
    prevSaya.style.display = 'none';
  }

  if (!jSayaId || !jLawanId || !prevCross) return;
  const jLawan = jadwalLawanCache.find(j => j.id == jLawanId);
  if (!jLawan || !jSaya) { prevCross.style.display='none'; return; }

  const isCrossDate = jSaya.tanggal !== jLawan.tanggal;
  const shiftSaya  = jSaya.shift_nama  || jSaya.shift  || '';
  const shiftLawan = jLawan.shift_nama || jLawan.shift || '';

  // Cek shift sama persis (blok merah)
  const sameShift = !jSaya.is_libur && !jLawan.is_libur && (
    (jSaya.jam_kerja_id && jLawan.jam_kerja_id && jSaya.jam_kerja_id == jLawan.jam_kerja_id)
    || (jSaya.jam_masuk === jLawan.jam_masuk && jSaya.jam_pulang === jLawan.jam_pulang && jSaya.jam_masuk)
  );

  // Cek overlap jam dengan jadwal kamu yang lain di tgl lawan
  const jadwalKuDiTglLawan = jadwalSayaCache.filter(j =>
    j.tanggal === jLawan.tanggal && j.id != jSayaId && !j.is_libur
  );
  const overlapJadwal = !jSaya.is_libur && !jLawan.is_libur && isCrossDate
    ? jadwalKuDiTglLawan.find(ex => jamOverlap(ex, jLawan))
    : null;

  let bg, bord, icon;
  if (sameShift) {
    bg = '#FEE2E2'; bord = '#FECACA'; icon = '🚫';
  } else if (isCrossDate) {
    bg = '#FFFBEB'; bord = '#FDE68A'; icon = '⚠️';
  } else {
    bg = '#F0FDF4'; bord = '#BBF7D0'; icon = '✅';
  }

  // Blok MERAH: shift sama persis - tidak bisa tukar
  if (sameShift) {
    prevCross.style.display    = 'block';
    prevCross.style.background = '#FEE2E2';
    prevCross.style.border     = '1.5px solid #FECACA';
    prevCross.innerHTML =
      '<div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">'
      +'<div><div style="font-size:11px;color:#64748b">Jadwal kamu</div>'
        +'<b>'+fmtTgl(jSaya.tanggal)+'</b> — <span style="font-weight:600">'+shiftSaya+'</span></div>'
      +'<div style="font-size:20px;color:#94a3b8">⇄</div>'
      +'<div><div style="font-size:11px;color:#64748b">Jadwal lawan</div>'
        +'<b>'+fmtTgl(jLawan.tanggal)+'</b> — <span style="font-weight:600">'+shiftLawan+'</span></div>'
      +'<div style="margin-left:auto;font-size:18px">🚫</div>'
      +'</div>'
      +'<div style="margin-top:10px;background:#FEE2E2;border-radius:8px;padding:10px 12px;font-size:12px;color:#991B1B">'
        +'<i class="fas fa-ban" style="margin-right:6px"></i>'
        +'<b>Tidak bisa tukar jadwal ini</b> — shift kamu dan lawan sama persis ('
        +shiftSaya+', '+jSaya.jam_masuk.substring(0,5)+'–'+jSaya.jam_pulang.substring(0,5)+').'
        +' Tidak ada manfaatnya.'
      +'</div>';
    return;
  }

  // Deteksi tipe tukar berdasarkan is_libur
  const isLiburPemohon = jSaya.is_libur == 1;
  const isLiburLawan   = jLawan.is_libur == 1;

  // Cek apakah pemohon sudah punya jadwal LAIN di tgl lawan (potensi double shift)
  const jadwalDiTglLawan = jadwalSayaCache.find(j => j.tanggal === jLawan.tanggal && j.id != jSayaId);

  let infoBox = '';
  if (isCrossDate) {
    if (isLiburPemohon) {
      // ── TUKAR LIBUR / NYAUR ──
      // Pemohon pilih jadwal liburnya sendiri → menawarkan hari libur untuk ditukar
      infoBox = '<div style="margin-top:10px;background:#FEF3C7;border:1.5px solid #FDE68A;border-radius:10px;padding:12px 14px">'
        +'<div style="font-size:12px;font-weight:700;color:#92400E;margin-bottom:8px">'
          +'<i class="fas fa-exchange-alt" style="margin-right:6px"></i>Tukar Libur (Nyaur)'
        +'</div>'
        +'<div style="font-size:12px;color:#78350F;line-height:2.2">'
          +'📤 Hari liburmu tgl <b>'+fmtTgl(jSaya.tanggal)+'</b> diberikan ke lawan → kamu <b>kerja</b> menggantikan lawan (shift '+shiftLawan+')<br>'
          +'📥 Lawan akan <b>libur</b> tgl <b>'+fmtTgl(jLawan.tanggal)+'</b> sebagai gantinya'
        +'</div>'
      +'</div>';
    } else {
      // ── TUKAR SHIFT BIASA beda tanggal ──
      // Pemohon kasih jadwal tglSaya ke lawan → pemohon libur tgl itu
      // Pemohon dapat jadwal tglLawan dari lawan
      // overlapJadwal = jadwal existing yang jam-nya bentrok (dari variabel yg sudah dihitung di atas)
      const doubleShiftInfo = overlapJadwal
        ? '<div style="margin-top:8px;padding:8px 10px;background:#FEE2E2;border-radius:8px;font-size:11px;color:#991B1B">'
            +'<i class="fas fa-ban" style="margin-right:4px"></i>'
            +'<b>Tidak bisa tukar:</b> Jadwal yang kamu terima (<b>'+shiftLawan+'</b>) bentrok jam dengan shiftmu yang sudah ada '
            +'(<b>'+(overlapJadwal.shift_nama||overlapJadwal.shift||'')+'</b>) di tgl '+fmtTgl(jLawan.tanggal)+'.'
          +'</div>'
        : (jadwalDiTglLawan
          ? '<div style="margin-top:8px;padding:8px 10px;background:#FEF3C7;border-radius:8px;font-size:11px;color:#92400E">'
              +'<i class="fas fa-layer-group" style="margin-right:4px"></i>'
              +'<b>Perhatian:</b> Kamu sudah punya shift <b>'+(jadwalDiTglLawan.shift_nama||jadwalDiTglLawan.shift||'')+'</b> di tgl '+fmtTgl(jLawan.tanggal)+'. '
              +'Setelah tukar, kamu akan punya <b>2 shift di hari itu</b> (jam berbeda, diperbolehkan).'
            +'</div>'
          : '');

      infoBox = '<div style="margin-top:10px;background:#FFFBEB;border:1.5px solid #FDE68A;border-radius:10px;padding:12px 14px">'
        +'<div style="font-size:12px;font-weight:700;color:#92400E;margin-bottom:8px">'
          +'<i class="fas fa-exchange-alt" style="margin-right:6px"></i>Tukar Jadwal Beda Tanggal'
        +'</div>'
        +'<div style="font-size:12px;color:#78350F;line-height:2.2">'
          +'📤 Jadwal <b>'+shiftSaya+'</b> tgl <b>'+fmtTgl(jSaya.tanggal)+'</b> pindah ke lawan → kamu <b>libur</b> tgl itu<br>'
          +'📥 Kamu mendapat jadwal <b>'+shiftLawan+'</b> di tgl <b>'+fmtTgl(jLawan.tanggal)+'</b>'
        +'</div>'
        + doubleShiftInfo
      +'</div>';
    }
  }


  prevCross.style.display    = 'block';
  prevCross.style.background = bg;
  prevCross.style.border     = '1.5px solid '+bord;
  prevCross.innerHTML =
    '<div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">'
    +'<div><div style="font-size:11px;color:#64748b">Jadwal kamu</div>'
      +'<b>'+fmtTgl(jSaya.tanggal)+'</b> — <span style="font-weight:600">'+shiftSaya+'</span></div>'
    +'<div style="font-size:20px;color:#94a3b8">⇄</div>'
    +'<div><div style="font-size:11px;color:#64748b">Jadwal lawan</div>'
      +'<b>'+fmtTgl(jLawan.tanggal)+'</b> — <span style="font-weight:600">'+shiftLawan+'</span></div>'
    +'<div style="margin-left:auto;font-size:18px">'+icon+'</div>'
    +'</div>'
    + infoBox;
}

async function submitTukar(submitBtn) {
  if (_tjBusy) return; _tjBusy = true;
  const restore = btnLoading(submitBtn, 'Mengirim');
  const jadwalSaya  = parseInt(document.getElementById('tj-jadwal-saya')?.value  || 0);
  const lawanId     = parseInt(document.getElementById('tj-lawan')?.value         || 0);
  const jadwalLawan = parseInt(document.getElementById('tj-jadwal-lawan')?.value  || 0);
  const alasan      = document.getElementById('tj-alasan')?.value?.trim() || '';

  if (!jadwalSaya)  { restore(); _tjBusy=false; showToast('Pilih jadwal kamu dulu', 'error'); return; }
  if (!lawanId)     { restore(); _tjBusy=false; showToast('Pilih karyawan lawan', 'error'); return; }
  if (!jadwalLawan) { restore(); _tjBusy=false; showToast('Pilih jadwal lawan', 'error'); return; }
  if (!alasan)      { restore(); _tjBusy=false; showToast('Alasan wajib diisi', 'error'); return; }

  // ── Validasi frontend sebelum kirim ──
  const jSaya  = jadwalSayaCache.find(j => j.id == jadwalSaya);
  const jLawan = jadwalLawanCache.find(j => j.id == jadwalLawan);

  if (jSaya && jLawan) {
    // 1. Cek tukar shift yang sama persis (same jam_kerja_id atau same jam)
    const sameTgl   = jSaya.tanggal === jLawan.tanggal;
    const sameShift = jSaya.jam_kerja_id && jLawan.jam_kerja_id
      ? jSaya.jam_kerja_id == jLawan.jam_kerja_id
      : (jSaya.jam_masuk === jLawan.jam_masuk && jSaya.jam_pulang === jLawan.jam_pulang);

    if (!jSaya.is_libur && !jLawan.is_libur && sameShift) {
      restore(); _tjBusy=false; showToast('❌ Shift kamu dan lawan sama persis — tidak ada yang berubah dari tukar ini', 'error');
      return;
    }

    // 2. Cek overlap: jadwal yang kamu TERIMA (jadwal lawan) vs jadwal kamu sendiri yang sudah ada di tgl itu
    if (!jSaya.is_libur && !jLawan.is_libur && jSaya.tanggal !== jLawan.tanggal) {
      // Jadwal yang kamu terima = jadwal lawan di tanggal jLawan.tanggal
      // Cek apakah kamu sudah punya jadwal yang jam-nya bentrok di tgl itu
      const jadwalKuDiTglLawan = jadwalSayaCache.filter(j =>
        j.tanggal === jLawan.tanggal && j.id != jadwalSaya && !j.is_libur
      );
      for (const existing of jadwalKuDiTglLawan) {
        if (jamOverlap(existing, jLawan)) {
          restore(); _tjBusy=false; showToast('❌ Jadwal yang kamu terima (tgl '+fmtTgl(jLawan.tanggal)+') bentrok dengan shift '+
            (existing.shift_nama||existing.shift||'')+ ' milikmu di tanggal itu', 'error');
          return;
        }
      }
    }
  }

  const j = await api('POST', '/app/tukar_jadwal/store', {
    jadwal_pemohon_id: jadwalSaya,
    lawan_id:          lawanId,
    jadwal_lawan_id:   jadwalLawan,
    alasan,
  });

  restore(); _tjBusy = false;
  if (j.status === 'success') { showToast('✅ ' + j.message); closeModal(); loadTukar(); }
  else showToast(j.message, 'error');
}


// ── Wrapper tombol tabel dengan loading ───────────
let _tjBusy = false; // flag global — cegah double-click


// ── Consent + loading persistent untuk tombol Setuju lawan ──
async function responLawanWithLoading(btn, id, respon) {
  if (respon === 'ditolak') { responLawan(id, 'ditolak'); return; }

  // Fetch data tukar dulu untuk tampil di consent
  btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:4px"></i>Memuat...';
  btn.disabled  = true; btn.style.cursor = 'not-allowed'; btn.style.opacity = '.7';

  const res = await api('GET', '/app/tukar_jadwal/index');
  const all = res.data?.data || res.data || [];
  const t   = all.find(x => x.id == id);

  // Restore sementara sambil tampil modal consent
  btn.innerHTML = '✓ Setuju'; btn.disabled = false; btn.style.cursor = 'pointer'; btn.style.opacity = '';

  // Bangun isi modal consent — selalu tampil untuk semua kasus
  const isCross = t && isCrossDateSwap(t);
  const d = t ? infoDoubleShift(t) : null;

  let infoExtra = '';
  if (isCross && d) {
    infoExtra = '<div style="background:#FFFBEB;border:1.5px solid #FDE68A;border-radius:8px;padding:10px 12px;margin-bottom:10px;font-size:12px;color:#78350F">'
      + '<i class="fas fa-layer-group" style="color:#92400E;margin-right:6px"></i>'
      + '<b>Perhatian:</b> Kamu akan punya <b>2 shift dalam 1 hari</b> di tanggal <b>'+d.tglPemohon+'</b> setelah menyetujui.'
      + panduanPresensi2Shift()
      + '</div>';
  }

  openModal('🤝 Konfirmasi Persetujuan Tukar Jadwal',
    // Consent notice — selalu ada
    '<div style="background:#EFF6FF;border:1.5px solid #BFDBFE;border-radius:10px;padding:14px 16px;margin-bottom:12px">'
      +'<div style="font-size:13px;font-weight:700;color:#1D4ED8;margin-bottom:8px">'
        +'<i class="fas fa-shield-alt" style="margin-right:6px"></i>Persetujuan Tidak Dapat Dibatalkan'
      +'</div>'
      +'<div style="font-size:12px;color:#1e3a5f;line-height:1.8">'
        +'Dengan menekan <b>"Ya, Saya Setuju"</b> di bawah, kamu menyatakan:<br>'
        +'<div style="margin-top:6px;display:flex;flex-direction:column;gap:4px">'
          +'<div>✅ Bersedia menukar jadwal sesuai permintaan pemohon</div>'
          +'<div>✅ Memahami konsekuensi perubahan jadwal kerja</div>'
          +'<div>⚠️ <b>Persetujuan ini bersifat final dan tidak dapat dibatalkan</b></div>'
        +'</div>'
      +'</div>'
    +'</div>'
    + infoExtra
    +'<div class="form-group"><label style="font-size:12px;font-weight:600">Catatan <small class="text-muted">(opsional)</small></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="2" placeholder="Catatan tambahan..."></textarea>'
    +'</div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" id="btn-consent-setuju" onclick="submitConsentLawan('+id+', this)">'
        +'<i class="fas fa-handshake"></i> Ya, Saya Setuju'
      +'</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function submitConsentLawan(id, btn) {
  // Loading persistent di dalam modal — tidak bisa diklik lagi
  btn.innerHTML  = '<i class="fas fa-spinner fa-spin" style="margin-right:5px"></i>Memproses...';
  btn.disabled   = true;
  btn.style.cursor = 'not-allowed';
  // Matikan tombol Batal juga
  const batalBtn = btn.closest('.d-flex')?.querySelector('.btn-outline');
  if (batalBtn) { batalBtn.disabled = true; batalBtn.style.opacity = '.4'; }

  const catatan = document.getElementById('catatan-tolak')?.value || '';
  const j = await api('POST', '/app/tukar_jadwal/respon-lawan', { tukar_id: id, respon: 'disetujui', catatan });

  if (j.status === 'success') {
    // Ubah modal jadi sukses sebentar lalu tutup
    btn.innerHTML = '<i class="fas fa-check-circle" style="margin-right:5px"></i>Disetujui!';
    btn.style.background = '#16a34a';
    showToast(j.message);
    setTimeout(() => { closeModal(); loadTukar(); }, 800);
  } else {
    btn.innerHTML  = '<i class="fas fa-handshake"></i> Ya, Saya Setuju';
    btn.disabled   = false; btn.style.cursor = 'pointer';
    if (batalBtn) { batalBtn.disabled = false; batalBtn.style.opacity = ''; }
    showToast(j.message, 'error');
  }
}

// ── Respon lawan ───────────────────────────────────
// ── Helper: cek apakah tukar ini cross-date ────────
function isCrossDateSwap(t) {
  return t.tgl_pemohon && t.tgl_lawan && t.tgl_pemohon !== t.tgl_lawan;
}

// ── Helper: siapa yang dapat 2 shift & tanggalnya ──
function infoDoubleShift(t) {
  // Setelah swap: pemohon dapat jadwal lawan (tgl_lawan), lawan dapat jadwal pemohon (tgl_pemohon)
  // Yang dapat 2 shift = siapa yang di tgl itu sudah punya jadwal lain
  // Kita tampilkan keduanya saja karena kemungkinan bisa dua-duanya rangkap
  return {
    namaPemohon : t.nama_pemohon || '—',
    namaLawan   : t.nama_lawan   || '—',
    tglPemohon  : fmtTgl(t.tgl_pemohon),
    tglLawan    : fmtTgl(t.tgl_lawan),
    shiftPemohon: t.shift_pemohon || '—',
    shiftLawan  : t.shift_lawan   || '—',
  };
}

function panduanPresensi2Shift() {
  return '<div style="margin-top:10px;padding-top:10px;border-top:1px solid #FDE68A">'
    +'<div style="font-size:11px;font-weight:700;color:#92400E;margin-bottom:6px">'
      +'<i class="fas fa-fingerprint" style="margin-right:4px"></i>Cara presensi saat 2 shift dalam 1 hari:'
    +'</div>'
    +'<div style="display:flex;flex-direction:column;gap:5px;font-size:11px;color:#78350F">'
      +['Presensi <b>masuk shift pertama</b> saat mulai kerja shift ke-1',
        'Presensi <b>pulang shift pertama</b> saat selesai shift ke-1',
        'Presensi <b>masuk shift kedua</b> saat mulai kerja shift ke-2',
        'Presensi <b>pulang shift kedua</b> saat selesai — total <b>4x presensi</b> di hari itu'
       ].map((txt,i) =>
        '<div style="display:flex;align-items:flex-start;gap:8px">'
          +'<span style="background:#FEF3C7;color:#92400E;border-radius:50%;width:18px;height:18px;'
            +'display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;font-size:10px">'+(i+1)+'</span>'
          +'<span>'+txt+'</span>'
        +'</div>'
       ).join('')
    +'</div>'
  +'</div>';
}

// ── Respon lawan ───────────────────────────────────
async function responLawan(id, respon) {
  if (respon === 'ditolak') {
    // Tolak langsung pakai input catatan
    openModal('✗ Tolak Tukar Jadwal',
      '<div class="form-group"><label>Alasan penolakan <small class="text-muted">(opsional)</small></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="3" placeholder="Masukkan alasan..."></textarea></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-danger flex-1" onclick="submitResponLawan('+id+',\'ditolak\')"><i class="fas fa-times"></i> Tolak</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
      +'</div>'
    );
    return;
  }

  // Setuju — cek apakah cross-date, kalau iya tampilkan info 2 shift dulu
  const t = (await api('GET', '/app/tukar_jadwal/index')).data?.data?.find(x => x.id == id)
         || (await api('GET', '/app/tukar_jadwal/index')).data?.find?.(x => x.id == id);

  if (t && isCrossDateSwap(t)) {
    const d = infoDoubleShift(t);
    openModal('✅ Konfirmasi Setujui Tukar Jadwal',
      '<div style="background:#FFFBEB;border:1.5px solid #FDE68A;border-radius:10px;padding:12px 14px;margin-bottom:12px">'
        +'<div style="font-size:13px;font-weight:700;color:#92400E;margin-bottom:8px">'
          +'<i class="fas fa-layer-group" style="margin-right:6px"></i>Perhatian — Kamu akan punya 2 shift dalam 1 hari'
        +'</div>'
        +'<div style="font-size:12px;color:#78350F;line-height:1.8">'
          +'Dengan menyetujui tukar jadwal ini, kamu (<b>'+d.namaLawan+'</b>) akan mendapatkan jadwal '
          +'<b>'+d.shiftPemohon+'</b> milik <b>'+d.namaPemohon+'</b> di tanggal <b>'+d.tglPemohon+'</b>. '
          +'Karena kamu sudah memiliki shift <b>'+d.shiftLawan+'</b> di tanggal tersebut, '
          +'kamu akan bekerja <b>2 shift sekaligus</b> di hari itu.'
        +'</div>'
        + panduanPresensi2Shift()
      +'</div>'
      +'<div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label>'
        +'<textarea id="catatan-tolak" class="form-control" rows="2" placeholder="Catatan tambahan..."></textarea>'
      +'</div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-primary flex-1" onclick="submitResponLawan('+id+',\'disetujui\')"><i class="fas fa-check"></i> Saya Mengerti & Setuju</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
      +'</div>'
    );
  } else {
    // Same-date atau data tidak ditemukan — langsung submit
    submitResponLawan(id, 'disetujui');
  }
}

async function submitResponLawan(id, respon) {
  if (_tjBusy) return; _tjBusy = true;
  const btn     = document.querySelector(`[onclick*="submitResponLawan(${id}"]`) 
               || document.querySelector(`button[onclick*="submitResponLawan"]`);
  const restore = btnLoading(btn, respon === 'disetujui' ? 'Menyetujui' : 'Menolak');
  const catatan = document.getElementById('catatan-tolak')?.value || '';
  const j = await api('POST', '/app/tukar_jadwal/respon-lawan', { tukar_id: id, respon, catatan });
  restore();
  if (j.status === 'success') { showToast(j.message); closeModal(); loadTukar(); }
  else showToast(j.message, 'error');
}

// ── Respon kanit ───────────────────────────────────
async function responKanit(id, respon) {
  if (respon === 'ditolak') {
    openModal('✗ Tolak Tukar Jadwal',
      '<div class="form-group"><label>Alasan penolakan <span style="color:red">*</span></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="3" placeholder="Masukkan alasan penolakan..."></textarea></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-danger flex-1" onclick="submitResponKanit('+id+',\'ditolak\')"><i class="fas fa-times"></i> Tolak</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
      +'</div>'
    );
    return;
  }

  // Approve — selalu tampilkan info detail ke kanit
  const res = await api('GET', '/app/tukar_jadwal/index');
  const all = res.data?.data || res.data || [];
  const t   = all.find(x => x.id == id);

  if (!t) { submitResponKanit(id, 'disetujui'); return; }

  const d        = infoDoubleShift(t);
  const isCross  = isCrossDateSwap(t);

  const doubleBlock = isCross
    ? '<div style="margin-top:10px;padding-top:10px;border-top:1px solid #BBF7D0">'
        +'<div style="font-size:11px;font-weight:700;color:#166534;margin-bottom:6px">'
          +'<i class="fas fa-exclamation-triangle" style="margin-right:4px"></i>Dampak Tukar Jadwal Beda Tanggal'
        +'</div>'
        +'<div style="font-size:11px;color:#166534;line-height:1.8;display:flex;flex-direction:column;gap:4px">'
          +'<div>• <b>'+d.namaLawan+'</b> akan punya 2 shift di <b>'+d.tglPemohon+'</b> ('+d.shiftPemohon+' + '+d.shiftLawan+')</div>'
          +'<div>• <b>'+d.namaPemohon+'</b> kemungkinan juga punya 2 shift di <b>'+d.tglLawan+'</b></div>'
          +'<div>• Masing-masing karyawan perlu presensi <b>4x</b> di hari tersebut</div>'
        +'</div>'
      +'</div>'
    : '<div style="margin-top:8px;font-size:11px;color:#166534"><i class="fas fa-check-circle" style="margin-right:4px"></i>Tukar jadwal tanggal yang sama — tidak ada rangkap shift.</div>';

  openModal('✅ Konfirmasi Approve Tukar Jadwal',
    '<div style="background:#F0FDF4;border:1.5px solid #BBF7D0;border-radius:10px;padding:12px 14px;margin-bottom:12px">'
      +'<div style="font-size:13px;font-weight:700;color:#166534;margin-bottom:10px">'
        +'<i class="fas fa-exchange-alt" style="margin-right:6px"></i>Detail Pengajuan Tukar Jadwal'
      +'</div>'
      +'<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12px">'
        +'<div style="background:#fff;border-radius:8px;padding:8px 10px">'
          +'<div style="font-size:10px;color:#64748b;margin-bottom:3px">PEMOHON</div>'
          +'<b>'+d.namaPemohon+'</b>'
          +'<div style="color:#374151;margin-top:2px">'+d.tglPemohon+' — '+d.shiftPemohon+'</div>'
        +'</div>'
        +'<div style="background:#fff;border-radius:8px;padding:8px 10px">'
          +'<div style="font-size:10px;color:#64748b;margin-bottom:3px">KARYAWAN LAWAN</div>'
          +'<b>'+d.namaLawan+'</b>'
          +'<div style="color:#374151;margin-top:2px">'+d.tglLawan+' — '+d.shiftLawan+'</div>'
        +'</div>'
      +'</div>'
      +'<div style="margin-top:10px;padding:8px 10px;background:#fff;border-radius:8px;font-size:12px">'
        +'<div style="font-size:10px;color:#64748b;margin-bottom:3px">ALASAN TUKAR</div>'
        +'<span style="color:#374151;font-style:italic">"'+(t.alasan||'(tidak ada alasan)')+'"</span>'
      +'</div>'
      + doubleBlock
    +'</div>'
    +'<div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="2" placeholder="Catatan dari kanit..."></textarea>'
    +'</div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" onclick="submitResponKanit('+id+',\'disetujui\')"><i class="fas fa-check"></i> Approve</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function submitResponKanit(id, respon) {
  if (_tjBusy) return; _tjBusy = true;
  const btn     = document.querySelector(`[onclick*="submitResponKanit(${id}"]`)
               || document.querySelector(`button[onclick*="submitResponKanit"]`);
  const restore = btnLoading(btn, respon === 'disetujui' ? 'Approving' : 'Menolak');
  const catatan = document.getElementById('catatan-tolak')?.value || '';
  const j = await api('POST', '/app/tukar_jadwal/respon-kanit', { tukar_id: id, respon, catatan });
  restore(); _tjBusy = false;
  if (j.status === 'success') { showToast(j.message); closeModal(); loadTukar(); }
  else showToast(j.message, 'error');
}

// ── Respon Direktur ────────────────────────────────
async function responDirektur(id, respon) {
  if (respon === 'ditolak') {
    openModal('✗ Tolak Tukar Jadwal (Direktur)',
      '<div class="form-group"><label>Alasan penolakan <span style="color:red">*</span></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="3" placeholder="Masukkan alasan..."></textarea></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-danger flex-1" onclick="submitResponDirektur('+id+',\'ditolak\')">'
          +'<i class="fas fa-times"></i> Tolak</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
      +'</div>'
    );
    return;
  }

  const res = await api('GET', '/app/tukar_jadwal/index');
  const all = res.data?.data || res.data || [];
  const t   = all.find(x => x.id == id);
  const d   = t ? infoDoubleShift(t) : {};

  openModal('✅ Konfirmasi Approve Direktur',
    '<div style="background:#EEF2FF;border:1.5px solid #C7D2FE;border-radius:10px;padding:12px 14px;margin-bottom:12px">'
      +'<div style="font-size:13px;font-weight:700;color:#3730a3;margin-bottom:10px">'
        +'<i class="fas fa-user-tie" style="margin-right:6px"></i>Approve Tukar Jadwal Kabid'
      +'</div>'
      +'<div style="font-size:12px;color:#374151;line-height:1.8">'
        +'Pemohon: <b>'+(d.namaPemohon||'—')+'</b><br>'
        +'Lawan: <b>'+(d.namaLawan||'—')+'</b><br>'
        +'Jadwal: '+(d.tglPemohon||'—')+' ↔ '+(d.tglLawan||'—')+'<br>'
        +'Alasan: <i>'+(t?.alasan||'(tidak ada)')+'</i>'
      +'</div>'
      +'<div style="margin-top:10px;font-size:11px;color:#4338ca;background:#fff;border-radius:6px;padding:8px 10px">'
        +'<i class="fas fa-info-circle" style="margin-right:4px"></i>'
        +'Setelah disetujui, pengajuan akan diteruskan ke HRD untuk finalisasi.'
      +'</div>'
    +'</div>'
    +'<div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="2" placeholder="Catatan dari direktur..."></textarea>'
    +'</div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" style="background:#4338ca;border-color:#4338ca"'
        +' onclick="submitResponDirektur('+id+',\'disetujui\')">'
        +'<i class="fas fa-check-circle"></i> Approve</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function submitResponDirektur(id, respon) {
  if (_tjBusy) return; _tjBusy = true;
  const btn     = document.querySelector(`[onclick*="submitResponDirektur(${id}"]`)
               || document.querySelector(`button[onclick*="submitResponDirektur"]`);
  const restore = btnLoading(btn, respon === 'disetujui' ? 'Approving' : 'Menolak');
  const catatan = document.getElementById('catatan-tolak')?.value || '';
  const j = await api('POST', '/app/tukar_jadwal/respon-direktur', { tukar_id: id, respon, catatan });
  restore(); _tjBusy = false;
  if (j.status === 'success') { showToast(j.message); closeModal(); loadTukar(); }
  else showToast(j.message, 'error');
}

// ── Respon Kabid (untuk pengajuan dari Kanit) ──────
async function responKabid(id, respon) {
  if (respon === 'ditolak') {
    openModal('✗ Tolak Tukar Jadwal (Kabid)',
      '<div class="form-group"><label>Alasan penolakan <span style="color:red">*</span></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="3" placeholder="Masukkan alasan penolakan..."></textarea></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-danger flex-1" onclick="submitResponKabid('+id+',\'ditolak\')"><i class="fas fa-times"></i> Tolak</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
      +'</div>'
    );
    return;
  }

  // Approve — tampilkan detail + konfirmasi
  const res = await api('GET', '/app/tukar_jadwal/index');
  const all = res.data?.data || res.data || [];
  const t   = all.find(x => x.id == id);
  if (!t) { submitResponKabid(id, 'disetujui'); return; }

  const d       = infoDoubleShift(t);
  const isCross = isCrossDateSwap(t);
  const doubleBlock = isCross
    ? '<div style="margin-top:10px;padding-top:10px;border-top:1px solid #DDD6FE;font-size:11px;color:#4c1d95">'
        +'<i class="fas fa-exclamation-triangle" style="margin-right:4px;color:#7c3aed"></i>'
        +'<b>Tukar beda tanggal</b> — salah satu karyawan akan bekerja 2 shift dalam 1 hari.'
      +'</div>'
    : '<div style="margin-top:8px;font-size:11px;color:#166534"><i class="fas fa-check-circle" style="margin-right:4px"></i>Tukar jadwal tanggal yang sama — tidak ada rangkap shift.</div>';

  openModal('✅ Konfirmasi Approve Kabid',
    '<div style="background:#F5F3FF;border:1.5px solid #DDD6FE;border-radius:10px;padding:12px 14px;margin-bottom:12px">'
      +'<div style="font-size:13px;font-weight:700;color:#5b21b6;margin-bottom:10px">'
        +'<i class="fas fa-exchange-alt" style="margin-right:6px"></i>Detail Pengajuan Tukar Jadwal (Kanit)'
      +'</div>'
      +'<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12px">'
        +'<div style="background:#fff;border-radius:8px;padding:8px 10px">'
          +'<div style="font-size:10px;color:#64748b;margin-bottom:3px">PEMOHON (KANIT)</div>'
          +'<b>'+d.namaPemohon+'</b>'
          +'<div style="color:#374151;margin-top:2px">'+d.tglPemohon+' — '+d.shiftPemohon+'</div>'
        +'</div>'
        +'<div style="background:#fff;border-radius:8px;padding:8px 10px">'
          +'<div style="font-size:10px;color:#64748b;margin-bottom:3px">KARYAWAN LAWAN</div>'
          +'<b>'+d.namaLawan+'</b>'
          +'<div style="color:#374151;margin-top:2px">'+d.tglLawan+' — '+d.shiftLawan+'</div>'
        +'</div>'
      +'</div>'
      +'<div style="margin-top:10px;padding:8px 10px;background:#fff;border-radius:8px;font-size:12px">'
        +'<div style="font-size:10px;color:#64748b;margin-bottom:3px">ALASAN TUKAR</div>'
        +'<span style="color:#374151;font-style:italic">"'+(t.alasan||'(tidak ada alasan)') +'"</span>'
      +'</div>'
      + doubleBlock
    +'</div>'
    +'<div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label>'
      +'<textarea id="catatan-tolak" class="form-control" rows="2" placeholder="Catatan dari kabid..."></textarea>'
    +'</div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" style="background:#7c3aed;border-color:#7c3aed" onclick="submitResponKabid('+id+',\'disetujui\')"><i class="fas fa-check-circle"></i> Approve</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function submitResponKabid(id, respon) {
  if (_tjBusy) return; _tjBusy = true;
  const btn     = document.querySelector(`[onclick*="submitResponKabid(${id}"]`)
               || document.querySelector(`button[onclick*="submitResponKabid"]`);
  const restore = btnLoading(btn, respon === 'disetujui' ? 'Approving' : 'Menolak');
  const catatan = document.getElementById('catatan-tolak')?.value || '';
  const j = await api('POST', '/app/tukar_jadwal/respon-kabid', { tukar_id: id, respon, catatan });
  restore(); _tjBusy = false;
  if (j.status === 'success') { showToast(j.message); closeModal(); loadTukar(); }
  else showToast(j.message, 'error');
}

// ── Batalkan (pemohon) ─────────────────────────────
async function batalTukar(id) {
  if (!confirm('Batalkan pengajuan tukar jadwal ini?')) return;
  const j = await api('POST', '/app/tukar_jadwal/batal', { tukar_id: id });
  if (j.status === 'success') { showToast(j.message); loadTukar(); }
  else showToast(j.message, 'error');
}


loadTukar(1);
</script>

<style>
/* Tombol loading forbidden */
.btn-loading-forbidden { pointer-events:none !important; cursor:not-allowed !important; }
button:disabled:hover  { cursor:not-allowed !important; }
/* ═══ TAB BAR ═════════════════════════════════════ */
.tj-tabs { display:flex; gap:4px; margin-bottom:0; }
.tj-tab {
  padding:9px 20px; border-radius:8px 8px 0 0; border:1px solid var(--border);
  border-bottom:none; background:var(--card-bg); cursor:pointer; font-size:13px;
  font-weight:600; color:var(--text-muted); transition:all .18s;
  display:flex; align-items:center; gap:7px;
}
.tj-tab.active { background:var(--tema); color:#fff; border-color:var(--tema); }
.tj-tab:hover:not(.active) { background:var(--tema-light,#EFF6FF); color:var(--tema); }

/* ═══ GRAFIK PANEL ════════════════════════════════ */
:root {
  --gr-bg      : #080f1e;
  --gr-surface : #0d1829;
  --gr-card    : #111f38;
  --gr-card2   : #162847;
  --gr-border  : #1e3a6e;
  --gr-text    : #e2eaf8;
  --gr-muted   : #6b8fc7;
  --gr-blue    : #3b82f6;
  --gr-green   : #22c55e;
  --gr-amber   : #f59e0b;
  --gr-red     : #ef4444;
  --gr-purple  : #a78bfa;
}

#panel-grafik {
  background: var(--gr-bg);
  border-radius: 0 12px 12px 12px;
  padding: 24px;
  border: 1px solid var(--gr-border);
  border-top: none;
}

/* Header */
.gr-header {
  display: flex; align-items: flex-start; justify-content: space-between;
  flex-wrap: wrap; gap: 16px; margin-bottom: 24px;
}
.gr-title   { font-size: 20px; font-weight: 800; color: var(--gr-text); }
.gr-subtitle{ font-size: 13px; color: var(--gr-muted); margin-top: 3px; }
.gr-header-right {
  display: flex; align-items: center; gap: 8px;
  background: var(--gr-surface); border: 1px solid var(--gr-border);
  border-radius: 12px; padding: 8px 14px; flex-wrap: wrap;
}
.gr-filter-group { display: flex; flex-direction: column; gap: 3px; }
.gr-filter-label { font-size: 10px; font-weight: 700; color: var(--gr-muted); text-transform: uppercase; letter-spacing: .07em; }
.gr-date-input {
  background: var(--gr-card); border: 1px solid var(--gr-border); border-radius: 8px;
  padding: 6px 10px; color: var(--gr-text); font-size: 13px; outline: none;
  width: 140px; transition: border-color .2s;
}
.gr-date-input:focus { border-color: var(--gr-blue); }
.gr-filter-sep { color: var(--gr-muted); font-size: 16px; align-self: flex-end; padding-bottom: 4px; }

/* KPI Strip */
.gr-kpi-strip {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 12px; margin-bottom: 20px;
}
.gr-kpi {
  background: var(--gr-card); border: 1px solid var(--gr-border);
  border-radius: 14px; padding: 16px 18px;
  display: flex; align-items: center; gap: 14px;
  transition: transform .15s, box-shadow .15s;
  position: relative; overflow: hidden;
}
.gr-kpi::before {
  content:''; position:absolute; top:0; left:0; right:0; height:2px;
  background: var(--kpi-color, var(--gr-blue));
}
.gr-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.3); }
.gr-kpi-icon {
  width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; background: var(--kpi-bg, rgba(59,130,246,.12));
}
.gr-kpi-val  { font-size: 24px; font-weight: 900; color: var(--gr-text); line-height: 1; }
.gr-kpi-lbl  { font-size: 12px; color: var(--gr-muted); margin-top: 3px; font-weight: 600; }

/* Charts grid */
.gr-charts-grid {
  display: grid;
  grid-template-columns: 1.65fr 1fr;
  gap: 16px; margin-bottom: 16px;
}
.gr-card {
  background: var(--gr-card); border: 1px solid var(--gr-border);
  border-radius: 16px; overflow: hidden;
}
.gr-card-head {
  display: flex; align-items: flex-start; justify-content: space-between;
  padding: 16px 20px; border-bottom: 1px solid var(--gr-border); gap: 12px;
  flex-wrap: wrap;
}
.gr-card-title { font-size: 14px; font-weight: 800; color: var(--gr-text); }
.gr-card-sub   { font-size: 12px; color: var(--gr-muted); margin-top: 2px; }
.gr-legend-inline {
  display: flex; gap: 12px; align-items: center; flex-wrap: wrap;
  flex-shrink: 0;
}
.gr-legend-dot {
  display: flex; align-items: center; gap: 5px;
  font-size: 12px; color: var(--gr-muted); white-space: nowrap;
}
.gr-legend-dot span {
  width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0;
}
.gr-chart-wrap { padding: 16px 20px; }

/* Donut */
.gr-donut-wrap {
  display: flex; flex-direction: column; align-items: center;
  padding: 16px 20px 20px; gap: 16px;
}
.gr-donut-canvas {
  position: relative; width: 190px; height: 190px;
}
.gr-donut-center {
  position: absolute; inset: 0; display: flex; flex-direction: column;
  align-items: center; justify-content: center; pointer-events: none;
}
.gr-donut-num { font-size: 32px; font-weight: 900; color: var(--gr-text); line-height: 1; }
.gr-donut-lbl { font-size: 11px; color: var(--gr-blue); font-weight: 700; margin-top: 3px; text-transform: uppercase; letter-spacing: .07em; }
.gr-donut-legend {
  display: flex; flex-direction: column; gap: 10px; width: 100%; max-width: 220px;
}
.gr-donut-leg-item {
  display: flex; align-items: center; gap: 10px;
  font-size: 13px; color: var(--gr-text);
}
.gr-donut-leg-bar {
  flex: 1; height: 6px; background: var(--gr-surface); border-radius: 3px; overflow: hidden;
}
.gr-donut-leg-fill { height: 100%; border-radius: 3px; transition: width .5s ease; }
.gr-donut-leg-val  { font-weight: 800; font-size: 14px; min-width: 32px; text-align: right; }
.gr-donut-leg-pct  { font-size: 11px; color: var(--gr-muted); min-width: 36px; text-align: right; }

/* Table */
.gr-table-wrap { overflow-x: auto; }
.gr-table {
  width: 100%; border-collapse: collapse; font-size: 13px; color: var(--gr-text);
}
.gr-table thead tr { background: var(--gr-card2); }
.gr-table th {
  padding: 12px 16px; font-size: 11px; font-weight: 700; color: var(--gr-muted);
  text-transform: uppercase; letter-spacing: .06em; border-bottom: 1px solid var(--gr-border);
  white-space: nowrap;
}
.gr-table td {
  padding: 13px 16px; border-bottom: 1px solid var(--gr-border);
  vertical-align: middle;
}
.gr-table tr:last-child td { border-bottom: none; }
.gr-table tr:hover td { background: rgba(255,255,255,.025); }
.gr-table .tc { text-align: center; }
.gr-dept-name { font-weight: 700; font-size: 14px; }
.gr-dept-rank {
  display: inline-flex; align-items: center; justify-content: center;
  width: 22px; height: 22px; border-radius: 6px; font-size: 11px;
  font-weight: 800; margin-right: 8px; flex-shrink: 0;
}
.gr-pct-bar {
  display: flex; align-items: center; gap: 8px;
}
.gr-pct-track {
  flex: 1; height: 6px; background: var(--gr-surface); border-radius: 3px; overflow: hidden; min-width: 80px;
}
.gr-pct-fill { height: 100%; border-radius: 3px; transition: width .6s ease; }
.gr-pct-val  { font-weight: 800; font-size: 13px; min-width: 38px; text-align: right; }
.gr-loading  { text-align: center; padding: 40px; color: var(--gr-blue); }

/* Responsive */
@media (max-width: 1100px) {
  .gr-kpi-strip { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 860px) {
  .gr-charts-grid { grid-template-columns: 1fr; }
  .gr-kpi-strip   { grid-template-columns: repeat(2, 1fr); }
  .gr-date-input  { width: 120px; }
}
@media (max-width: 540px) {
  #panel-grafik   { padding: 14px; }
  .gr-kpi-strip   { grid-template-columns: 1fr 1fr; }
  .gr-kpi         { padding: 12px 14px; }
  .gr-kpi-icon    { width: 36px; height: 36px; font-size: 16px; }
  .gr-kpi-val     { font-size: 20px; }
  .gr-header      { flex-direction: column; }
  .gr-header-right{ width: 100%; justify-content: space-between; }
}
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
  border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.15); overflow: hidden;
  min-width: 200px;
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
/* Filter grid */
.tj-filter-label {
  font-size:11px; font-weight:700; color:var(--text-muted);
  text-transform:uppercase; letter-spacing:.05em; display:block; margin-bottom:5px;
}
.tj-filter-grid {
  display: grid;
  grid-template-columns: 1.5fr 1fr 1fr 140px 140px 90px;
  gap: 10px; align-items: end;
}
@media (max-width: 960px) {
  .tj-filter-grid { grid-template-columns: 1fr 1fr 1fr; }
}
@media (max-width: 600px) {
  .tj-filter-grid { grid-template-columns: 1fr 1fr; }
}
/* Tab bar */
.tj-tabs { display:flex; gap:4px; }
.tj-tab {
  padding:8px 18px; border-radius:8px 8px 0 0; border:1px solid var(--border);
  border-bottom:none; background:var(--card-bg); cursor:pointer; font-size:13px;
  font-weight:600; color:var(--text-muted); transition:all .2s;
}
.tj-tab.active { background:var(--tema); color:#fff; border-color:var(--tema); }
.tj-tab:hover:not(.active) { background:var(--tema-light); color:var(--tema); }
</style>
