<?php Auth::guard(); $curUser = Auth::user(); $role = $curUser['role']; ?>

<div class="page-header">
  <h2><i class="fas fa-calendar-alt"></i> Jadwal Kerja</h2>
  <?php if (in_array($role,['kanit','hrd','superadmin'])): ?>
  <div class="d-flex gap-2">
    <button class="btn btn-outline" onclick="openCopyModal()"><i class="fas fa-copy"></i> Copy Jadwal</button>
    <button class="btn btn-primary" id="btn-simpan-bulk" onclick="simpanBulk()" style="display:none">
      <i class="fas fa-save"></i> Simpan Jadwal
    </button>
  </div>
  <?php endif; ?>
</div>

<!-- Filter -->
<div class="card mb-3">
  <div class="card-body">
    <div class="row-flex gap-3 flex-wrap align-items-end">
      <?php if (in_array($role,['kanit','hrd','superadmin','kabid','direktur'])): ?>

      <!-- Searchable Unit -->
      <div class="form-group mb-0" style="min-width:200px;flex:2">
        <label>Unit / Departemen</label>
        <?php if ($role === 'kanit'): ?>
        <input type="text" class="form-control" id="fil-unit-display" readonly
               style="background:var(--bg);cursor:not-allowed;color:var(--text-muted)"
               placeholder="Memuat unit...">
        <input type="hidden" id="fil-unit" value="">
        <?php else: ?>
        <div class="searchable-select" id="wrap-jdl-unit">
          <div class="ss-display" id="display-jdl-unit" onclick="toggleJdlUnit()">
            <span id="label-jdl-unit" class="ss-placeholder">Semua Unit</span>
            <i class="fas fa-chevron-down ss-arrow" id="arrow-jdl-unit"></i>
          </div>
          <div class="ss-dropdown" id="dropdown-jdl-unit" style="display:none">
            <input class="ss-search" id="search-jdl-unit" placeholder="🔍 Cari unit..."
                   oninput="filterJdlUnit()" autocomplete="off">
            <div class="ss-list" id="list-jdl-unit"></div>
          </div>
        </div>
        <input type="hidden" id="fil-unit" value="">
        <?php endif; ?>
      </div>

      <!-- Searchable Karyawan -->
      <div class="form-group mb-0" style="min-width:220px;flex:2">
        <label>Karyawan <span style="color:red">*</span></label>
        <div class="searchable-select" id="wrap-jdl-kar">
          <div class="ss-display" id="display-jdl-kar" onclick="toggleJdlKar()">
            <span id="label-jdl-kar" class="ss-placeholder">— Pilih Karyawan —</span>
            <i class="fas fa-chevron-down ss-arrow" id="arrow-jdl-kar"></i>
          </div>
          <div class="ss-dropdown" id="dropdown-jdl-kar" style="display:none">
            <input class="ss-search" id="search-jdl-kar" placeholder="🔍 Cari nama karyawan..."
                   oninput="filterJdlKar()" autocomplete="off">
            <div class="ss-list" id="list-jdl-kar"></div>
          </div>
        </div>
        <input type="hidden" id="fil-user" value="">
      </div>

      <?php endif; ?>
      <div class="form-group mb-0">
        <label>Bulan</label>
        <select id="fil-bulan" class="form-control" onchange="loadJadwal()">
          <?php for($m=1;$m<=12;$m++): ?>
          <option value="<?=$m?>" <?=$m==date('n')?'selected':''?>><?=date('F',mktime(0,0,0,$m,1))?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group mb-0">
        <label>Tahun</label>
        <select id="fil-tahun" class="form-control" onchange="loadJadwal()">
          <?php for($y=date('Y')-1;$y<=date('Y')+1;$y++): ?>
          <option value="<?=$y?>" <?=$y==date('Y')?'selected':''?>><?=$y?></option>
          <?php endfor; ?>
        </select>
      </div>
    </div>
  </div>
</div>

<!-- Info karyawan terpilih -->
<div id="karyawan-info" style="display:none" class="card mb-3">
  <div class="card-body" style="padding:12px 20px">
    <div class="d-flex align-items-center justify-between flex-wrap gap-2">
      <div class="d-flex align-items-center gap-3">
        <div id="kar-avatar" style="width:40px;height:40px;border-radius:50%;background:var(--tema);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;flex-shrink:0">?</div>
        <div>
          <div id="kar-nama" style="font-weight:700;font-size:15px"></div>
          <div id="kar-unit" style="font-size:12px;color:var(--text-muted)"></div>
        </div>
      </div>
      <div class="d-flex gap-3">
        <div style="text-align:center">
          <div id="stat-hadir" style="font-size:22px;font-weight:700;color:var(--tema)">—</div>
          <div style="font-size:11px;color:var(--text-muted)">Shift Dijadwal</div>
        </div>
        <div style="text-align:center">
          <div id="stat-libur" style="font-size:22px;font-weight:700;color:#ef4444">—</div>
          <div style="font-size:11px;color:var(--text-muted)">Hari Libur</div>
        </div>
        <div style="text-align:center">
          <div id="stat-kosong" style="font-size:22px;font-weight:700;color:#f59e0b">—</div>
          <div style="font-size:11px;color:var(--text-muted)">Belum Diisi</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Jadwal Canvas -->
<div class="card">
  <div class="card-header">
    <h3 id="jadwal-title">Kalender Jadwal</h3>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-outline" id="btn-fill-all" onclick="fillSemua()" style="display:none">
        <i class="fas fa-magic"></i> Isi Semua Hari
      </button>
    </div>
  </div>
  <div class="card-body" id="jadwal-wrap">
    <?php if(in_array($role,['kanit','hrd','superadmin'])): ?>
    <div class="text-center" style="padding:60px 20px;color:var(--text-muted)">
      <i class="fas fa-user-clock" style="font-size:3.5rem;opacity:.15;display:block;margin-bottom:16px"></i>
      <div style="font-size:15px;font-weight:600;margin-bottom:6px">Pilih karyawan untuk membuat jadwal</div>
      <div style="font-size:13px;opacity:.7">Pilih unit & karyawan di atas, kemudian atur shift per hari di kalender</div>
    </div>
    <?php else: ?>
    <div class="text-center py-4"><div class="spinner-sm"></div></div>
    <?php endif; ?>
  </div>
</div>

<!-- Legend -->
<div class="card mt-3" id="legend-card" style="display:none">
  <div class="card-body" style="padding:10px 16px">
    <div class="d-flex gap-3 flex-wrap align-items-center">
      <span style="font-size:11px;font-weight:700;color:var(--text-muted);letter-spacing:.5px">SHIFT:</span>
      <div id="legend-shifts" class="d-flex gap-2 flex-wrap"></div>
      <span style="margin-left:8px" class="shift-tag" style="background:#FEE2E2;color:#991B1B;border-color:#FECACA">🔴 Libur</span>
      <span class="shift-tag" style="background:#F8FAFC;color:#94A3B8;border-color:#E2E8F0;border-style:dashed">Kosong</span>
    </div>
  </div>
</div>

<!-- MODAL PILIH SHIFT (global per tgl) -->
<div id="shift-picker" style="display:none;position:fixed;inset:0;z-index:2000;background:rgba(0,0,0,.4)" onclick="closeShiftPicker(event)">
  <div id="shift-picker-box" style="position:absolute;background:var(--card-bg);border-radius:12px;min-width:240px;max-width:280px;box-shadow:0 8px 32px rgba(0,0,0,.2);padding:4px">
    <div style="padding:8px 12px;font-size:12px;font-weight:700;color:var(--text-muted);border-bottom:1px solid var(--border)" id="shift-picker-title"></div>
    <div id="shift-picker-list" style="padding:4px;max-height:300px;overflow-y:auto"></div>
  </div>
</div>

<script>
// ═══════════════════════════════════════════════════
//  STATE
// ═══════════════════════════════════════════════════
let jamKerjaList  = [];
let jadwalData    = {}; // tgl => [{id, jam_kerja_id, shift, is_libur}]
let draftChanges  = {}; // tgl => [{jam_kerja_id}] — perubahan belum disimpan
let currentUserId = <?= in_array($role,['kanit','hrd','superadmin']) ? 0 : (int)$curUser['id'] ?>;
let currentUserNama = '';
let currentUserUnit = '';
const isManager   = <?= in_array($role,['kanit','hrd','superadmin']) ? 'true' : 'false' ?>;
const canAdd      = <?= in_array($role,['kanit','hrd','superadmin']) ? 'true' : 'false' ?>;
const canDelete   = <?= $role === 'superadmin' ? 'true' : 'false' ?>;
const MY_ROLE_J   = '<?= $role ?>';
const bulanNames  = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

const SHIFT_COLORS = [
  {bg:'#DBEAFE',fc:'#1D4ED8',bc:'#BFDBFE'},
  {bg:'#FEF3C7',fc:'#92400E',bc:'#FDE68A'},
  {bg:'#F3E8FF',fc:'#6D28D9',bc:'#DDD6FE'},
  {bg:'#DCFCE7',fc:'#166534',bc:'#BBF7D0'},
  {bg:'#FEE2E2',fc:'#991B1B',bc:'#FECACA'},
  {bg:'#F0FDF4',fc:'#15803D',bc:'#BBF7D0'},
];

function getShiftColor(idx) {
  return SHIFT_COLORS[idx % SHIFT_COLORS.length];
}

// ── Init ──────────────────────────────────────────
async function init() {
  if (isManager) {
    await loadJamKerja();   // generic dulu, reload pas pilih karyawan
    await loadUnits();
  } else {
    currentUserId = <?= (int)$curUser['id'] ?>;
    await loadJamKerja(currentUserId); // langsung load jam kerja unit karyawan ini
    await loadJadwal();
  }
}

let _noJamJaga = false; // flag jika unit tidak punya jam jaga

async function loadJamKerja(userId = 0) {
  const param = userId ? `?user_id=${userId}` : '';
  const j = await api('GET', `/app/jadwal/jam-kerja${param}`);
  _noJamJaga   = !!(j.no_jam_jaga); // backend kirim flag ini jika tidak ada
  jamKerjaList = j.data || [];
  renderLegend();
}

function renderLegend() {
  const el = document.getElementById('legend-shifts');
  if (!el) return;

  if (_noJamJaga) {
    el.innerHTML = `<div style="background:#FEF3C7;border:1.5px solid #FDE68A;border-radius:8px;padding:8px 14px;font-size:13px;color:#92400E">
      <i class="fas fa-exclamation-triangle" style="margin-right:6px"></i>
      Unit ini belum memiliki jam kerja departemen. Hubungi HRD untuk penambahan jam kerja.
    </div>`;
    return;
  }

  if (!jamKerjaList.length) {
    el.innerHTML = '<span style="font-size:13px;color:var(--text-muted)">Belum ada shift tersedia</span>';
    return;
  }

  el.innerHTML = jamKerjaList.map((jk, i) => {
    const c = getShiftColor(i);
    return `<span class="shift-tag" style="background:${c.bg};color:${c.fc};border-color:${c.bc}">${jk.shift} <span style="font-weight:400;opacity:.7">${jk.jam_masuk.substring(0,5)}-${jk.jam_pulang.substring(0,5)}</span></span>`;
  }).join('');
}

// ── Data cache ──────────────────────────────────────
let _jdlUnitData = [];
let _jdlKarData  = [];
const ROLE_JDL   = '<?= $role ?>';

// ── Searchable Unit ──────────────────────────────────
async function loadUnits() {
  const j = await api('GET', '/app/jadwal/units');
  const units = j.data || [];

  if (ROLE_JDL === 'kanit') {
    // Kanit: lock ke unit sendiri, tampil di input readonly
    const u = units[0];
    if (u) {
      document.getElementById('fil-unit').value = u.kode || u.id;
      const disp = document.getElementById('fil-unit-display');
      if (disp) disp.value = u.nama;
    }
    loadKaryawan();
    return;
  }

  // HRD/superadmin/kabid/direktur: searchable select
  _jdlUnitData = [{ kode:'', nama:'Semua Unit' }, ...units];
  _renderJdlUnitList('');
}

function _renderJdlUnitList(q) {
  const list = document.getElementById('list-jdl-unit');
  if (!list) return;
  const cur   = document.getElementById('fil-unit').value;
  const items = _jdlUnitData.filter(u => u.nama.toLowerCase().includes(q.toLowerCase()));
  list.innerHTML = !items.length
    ? '<div class="ss-empty">Tidak ditemukan</div>'
    : items.map(u => `<div class="ss-item ${cur===u.kode?'active':''}"
        data-kode="${u.kode}" data-nama="${u.nama.replace(/"/g,'&quot;')}"
        onclick="selectJdlUnit(this)">${u.nama}</div>`).join('');
}

function toggleJdlUnit() {
  const dd  = document.getElementById('dropdown-jdl-unit');
  const arr = document.getElementById('arrow-jdl-unit');
  const open = dd.style.display === 'none';
  if (open) {
    dd.style.display='block'; arr?.classList.add('ss-open');
    document.getElementById('search-jdl-unit').value='';
    _renderJdlUnitList('');
    setTimeout(()=>document.getElementById('search-jdl-unit')?.focus(),40);
  } else {
    dd.style.display='none'; arr?.classList.remove('ss-open');
  }
}

function filterJdlUnit() {
  _renderJdlUnitList(document.getElementById('search-jdl-unit')?.value||'');
}

function selectJdlUnit(el) {
  const kode  = el.dataset.kode;
  const nama  = el.dataset.nama.replace(/&quot;/g,'"');
  document.getElementById('fil-unit').value = kode;
  const span = document.getElementById('label-jdl-unit');
  if (span) { span.textContent=nama; span.classList.toggle('ss-placeholder',!kode); }
  document.getElementById('dropdown-jdl-unit').style.display='none';
  document.getElementById('arrow-jdl-unit')?.classList.remove('ss-open');
  loadKaryawan();
}

// ── Searchable Karyawan ──────────────────────────────
async function loadKaryawan() {
  const unitKode = document.getElementById('fil-unit')?.value || '';
  const j = await api('GET', `/app/jadwal/karyawan-unit?unit_id=${unitKode}`);
  _jdlKarData = j.data || [];
  _renderJdlKarList('');
  // Reset jadwal
  currentUserId = 0;
  document.getElementById('fil-user').value = '';
  document.getElementById('label-jdl-kar').textContent = '— Pilih Karyawan —';
  document.getElementById('label-jdl-kar').classList.add('ss-placeholder');
  document.getElementById('jadwal-wrap').innerHTML = '<div class="text-center" style="padding:60px 20px;color:var(--text-muted)"><i class="fas fa-user-clock" style="font-size:3.5rem;opacity:.15;display:block;margin-bottom:16px"></i><div style="font-size:15px;font-weight:600;margin-bottom:6px">Pilih karyawan untuk membuat jadwal</div></div>';
  document.getElementById('karyawan-info').style.display='none';
  document.getElementById('btn-simpan-bulk').style.display='none';
  if (document.getElementById('btn-fill-all')) document.getElementById('btn-fill-all').style.display='none';
  if (document.getElementById('legend-card')) document.getElementById('legend-card').style.display='none';
}

function _renderJdlKarList(q) {
  const list = document.getElementById('list-jdl-kar');
  if (!list) return;
  const cur   = document.getElementById('fil-user').value;
  const items = _jdlKarData.filter(u => u.nama.toLowerCase().includes(q.toLowerCase())
    || (u.nip||'').toLowerCase().includes(q.toLowerCase()));
  list.innerHTML = !items.length
    ? '<div class="ss-empty">Tidak ada karyawan</div>'
    : items.map(u => `<div class="ss-item ${cur==u.id?'active':''}"
        data-id="${u.id}" data-nama="${u.nama.replace(/"/g,'&quot;')}"
        data-unit="${(u.nama_unit||'').replace(/"/g,'&quot;')}"
        onclick="selectJdlKar(this)">
        <div style="font-weight:600;font-size:13px">${u.nama}</div>
        <div style="font-size:11px;color:var(--text-muted)">${u.nama_unit||''}</div>
      </div>`).join('');
}

function toggleJdlKar() {
  const dd  = document.getElementById('dropdown-jdl-kar');
  const arr = document.getElementById('arrow-jdl-kar');
  const open = dd.style.display==='none';
  if (open) {
    dd.style.display='block'; arr?.classList.add('ss-open');
    document.getElementById('search-jdl-kar').value='';
    _renderJdlKarList('');
    setTimeout(()=>document.getElementById('search-jdl-kar')?.focus(),40);
  } else {
    dd.style.display='none'; arr?.classList.remove('ss-open');
  }
}

function filterJdlKar() {
  _renderJdlKarList(document.getElementById('search-jdl-kar')?.value||'');
}

function selectJdlKar(el) {
  const id   = el.dataset.id;
  const nama = el.dataset.nama.replace(/&quot;/g,'"');
  const unit = el.dataset.unit.replace(/&quot;/g,'"');
  document.getElementById('fil-user').value = id;
  const span = document.getElementById('label-jdl-kar');
  if (span) { span.textContent=nama; span.classList.remove('ss-placeholder'); }
  document.getElementById('dropdown-jdl-kar').style.display='none';
  document.getElementById('arrow-jdl-kar')?.classList.remove('ss-open');
  // Update info card
  document.getElementById('kar-nama').textContent = nama;
  document.getElementById('kar-unit').textContent = unit;
  document.getElementById('karyawan-info').style.display='';
  currentUserId = parseInt(id);
  onKaryawanChange();
}



function onKaryawanChange() {
  const userId = document.getElementById('fil-user')?.value || '';
  if (!userId) {
    currentUserId = 0;
    document.getElementById('karyawan-info').style.display = 'none';
    document.getElementById('btn-simpan-bulk').style.display = 'none';
    if (document.getElementById('btn-fill-all')) document.getElementById('btn-fill-all').style.display = 'none';
    if (document.getElementById('legend-card')) document.getElementById('legend-card').style.display = 'none';
    document.getElementById('jadwal-wrap').innerHTML = '<div class="text-center" style="padding:60px 20px;color:var(--text-muted)"><i class="fas fa-user-clock" style="font-size:3.5rem;opacity:.15;display:block;margin-bottom:16px"></i><div style="font-size:15px;font-weight:600">Pilih karyawan untuk membuat jadwal</div></div>';
    return;
  }

  // Ambil dari cache _jdlKarData
  const user = _jdlKarData.find(u => u.id == userId);
  currentUserId   = parseInt(userId);
  currentUserNama = user?.nama || '';
  currentUserUnit = user?.nama_unit || '';

  // Update info bar
  if (document.getElementById('kar-avatar')) document.getElementById('kar-avatar').textContent = currentUserNama.charAt(0).toUpperCase();
  document.getElementById('kar-nama').textContent = currentUserNama;
  document.getElementById('kar-unit').textContent = currentUserUnit || 'Tanpa Unit';
  document.getElementById('karyawan-info').style.display = 'block';

  // Reload jam kerja sesuai unit karyawan yang dipilih, baru load jadwal
  loadJamKerja(currentUserId).then(() => loadJadwal());
}

async function loadJadwal() {
  const uid = currentUserId;
  if (!uid) return;

  const bulan = document.getElementById('fil-bulan').value;
  const tahun = document.getElementById('fil-tahun').value;

  document.getElementById('jadwal-wrap').innerHTML = '<div class="text-center py-4"><div class="spinner-sm"></div></div>';

  const j = await api('GET', `/app/jadwal/index?user_id=${uid}&bulan=${bulan}&tahun=${tahun}`);
  jadwalData   = {};
  draftChanges = {};

  (j.data || []).forEach(row => {
    const tgl = row.tanggal;
    if (!jadwalData[tgl]) jadwalData[tgl] = [];
    jadwalData[tgl].push(row);
  });

  renderGrid(parseInt(bulan), parseInt(tahun));
  updateStats(parseInt(bulan), parseInt(tahun));

  if (isManager) {
    document.getElementById('btn-simpan-bulk').style.display = 'none'; // hanya tampil kalau ada draft
    document.getElementById('btn-fill-all').style.display = 'inline-flex';
    document.getElementById('legend-card').style.display = 'block';
  }
}

// ── Render Grid ───────────────────────────────────
function renderGrid(bulan, tahun) {
  const lastDay = new Date(tahun, bulan, 0).getDate();
  const today   = new Date().toISOString().substring(0, 10);
  const wrap    = document.getElementById('jadwal-wrap');
  const bNama   = bulanNames[bulan];

  document.getElementById('jadwal-title').textContent = `Kalender Jadwal — ${bNama} ${tahun}`;

  let html = `<div class="jadwal-grid" id="jadwal-grid">`;
  let emptyCount = 0;
  for (let d = 1; d <= lastDay; d++) {
    const tgl     = `${tahun}-${String(bulan).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const dayIdx  = new Date(tgl).getDay();
    const dayName = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'][dayIdx];
    const isSun   = dayIdx === 0;
    const isToday = tgl === today;
    const slots   = jadwalData[tgl] || [];
    const isLibur = slots.some(s => s.is_libur);
    const isEmpty = slots.length === 0 && !isLibur;
    if (isEmpty) emptyCount++;

    const isPast    = tgl < today; // tanggal lampau — tidak bisa diedit
    const canEdit   = canAdd && !isPast;
    const canDel    = canDelete && !isPast;

    html += `<div class="jadwal-cell ${isLibur ? 'is-libur' : ''} ${isToday ? 'today' : ''} ${isEmpty && canEdit ? 'cell-empty' : ''} ${isPast ? 'cell-past' : ''}" data-tgl="${tgl}">`;
    html += `<div class="cell-date" style="${isSun ? 'color:#ef4444' : ''}">${String(d).padStart(2,'0')} <span style="font-weight:400">${dayName}</span>${isPast ? '<span style="font-size:9px;color:#94a3b8;margin-left:4px">✓</span>' : ''}</div>`;
    html += `<div class="cell-slots" id="slots-${tgl}">`;

    if (isLibur) {
      html += `<span class="shift-tag" style="background:#FEE2E2;color:#991B1B;border-color:#FECACA;font-size:10px;justify-content:space-between">
        🔴 Libur
        ${canDel ? `<span onclick="hapusSlot('${tgl}')" style="cursor:pointer;margin-left:4px;font-size:11px;color:#ef4444" title="Hapus">×</span>` : ''}
      </span>`;
    } else {
      slots.forEach((s, si) => {
        const idx = jamKerjaList.findIndex(jk => jk.id == s.jam_kerja_id);
        const c   = getShiftColor(idx >= 0 ? idx : si);
        const jamInfo = s.jam_masuk ? s.jam_masuk.substring(0,5) + '–' + (s.jam_pulang||'').substring(0,5) : '';
        html += `<span class="shift-tag" style="background:${c.bg};color:${c.fc};border-color:${c.bc};font-size:10px;justify-content:space-between" title="${jamInfo}">
          <span>${s.shift_nama || s.shift || s.jam_masuk?.substring(0,5)}</span>
          ${canDel ? `<span onclick="hapusSlotId(${s.id},'${tgl}','${s.shift_nama||s.shift||''}','${jamInfo}')" style="cursor:pointer;margin-left:4px;font-size:11px;color:#ef4444" title="Hapus shift ini">×</span>` : ''}
        </span>`;
      });

      if (canEdit) {
        if (slots.length < 3)
          html += `<button class="add-slot-btn" onclick="openShiftPicker('${tgl}', this)" title="Tambah shift"><i class="fas fa-plus" style="font-size:8px"></i> Shift</button>`;
        if (slots.length === 0)
          html += `<button class="add-slot-btn libur-btn" onclick="setLibur('${tgl}')" title="Tandai libur">🔴 Libur</button>`;
      }

      if (!canEdit && slots.length === 0) {
        html += `<span style="font-size:10px;color:var(--text-muted);opacity:.5">Belum ada</span>`;
      }
    }

    html += `</div></div>`;
  }
  html += `</div>`;
  wrap.innerHTML = html;
}

function updateStats(bulan, tahun) {
  const lastDay = new Date(tahun, bulan, 0).getDate();
  let shiftCount = 0, liburCount = 0, kosongCount = 0;
  for (let d = 1; d <= lastDay; d++) {
    const tgl   = `${tahun}-${String(bulan).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const slots = jadwalData[tgl] || [];
    if (slots.some(s => s.is_libur)) liburCount++;
    else if (slots.length > 0) shiftCount += slots.length;
    else kosongCount++;
  }
  document.getElementById('stat-hadir').textContent  = shiftCount;
  document.getElementById('stat-libur').textContent  = liburCount;
  document.getElementById('stat-kosong').textContent = kosongCount;
}

// ── Shift Picker (popup per cell) ─────────────────
let pickerTgl = null;

function openShiftPicker(tgl, btn) {
  pickerTgl = tgl;
  const existing  = (jadwalData[tgl] || []).map(s => s.jam_kerja_id).filter(Boolean);
  const available = jamKerjaList.filter(jk => jk.is_active != 0 && !existing.includes(jk.id));

  document.getElementById('shift-picker-title').textContent = `Pilih Shift — ${tgl}`;

  if (_noJamJaga) {
    document.getElementById('shift-picker-list').innerHTML =
      `<div style="padding:14px;text-align:center;font-size:13px;color:#92400E">
        <i class="fas fa-exclamation-triangle" style="font-size:1.5rem;display:block;margin-bottom:8px;color:#F59E0B"></i>
        Unit ini belum memiliki jam kerja.<br>
        <span style="font-size:12px;color:#64748b">Hubungi HRD untuk penambahan jam kerja departemen</span>
      </div>`;
    const picker = document.getElementById('shift-picker');
    const box    = document.getElementById('shift-picker-box');
    picker.style.display = 'block';
    const rect = btn.getBoundingClientRect();
    box.style.top  = (rect.bottom + window.scrollY + 4) + 'px';
    box.style.left = (rect.left + window.scrollX) + 'px';
    return;
  }

  if (_noJamJaga) {
    document.getElementById('shift-picker-title').textContent = `Pilih Shift — ${tgl}`;
    document.getElementById('shift-picker-list').innerHTML =
      `<div style="padding:14px;text-align:center;font-size:13px;color:#92400E">
        <i class="fas fa-exclamation-triangle" style="font-size:1.5rem;display:block;margin-bottom:8px;color:#F59E0B"></i>
        Unit ini belum memiliki jam kerja.<br>
        <span style="font-size:12px;color:#64748b">Hubungi HRD untuk penambahan jam kerja departemen</span>
      </div>`;
    const picker = document.getElementById('shift-picker');
    const box    = document.getElementById('shift-picker-box');
    picker.style.display = 'block';
    const rect2  = btn.getBoundingClientRect();
    box.style.top  = (rect2.bottom + window.scrollY + 4) + 'px';
    box.style.left = Math.min(rect2.left + window.scrollX, window.innerWidth - 288) + 'px';
    return;
  }

  if (!available.length) {
    showToast('Semua shift sudah ditambahkan untuk hari ini', 'warning');
    return;
  }

  const listEl = document.getElementById('shift-picker-list');
  listEl.innerHTML = available.map((jk, i) => {
    const c = getShiftColor(jamKerjaList.indexOf(jk));
    // Encode data sebagai JSON untuk dikirim ke pilihShift
    const dataStr = encodeURIComponent(JSON.stringify({id:jk.id, shift:jk.shift, jam_masuk:jk.jam_masuk, jam_pulang:jk.jam_pulang}));
    return `<div onclick="pilihShift('${dataStr}')"
      style="padding:9px 12px;border-radius:8px;cursor:pointer;display:flex;align-items:center;gap:10px;transition:background .1s"
      onmouseover="this.style.background='var(--tema-light)'" onmouseout="this.style.background=''">
      <span style="width:10px;height:10px;border-radius:50%;background:${c.fc};flex-shrink:0"></span>
      <div>
        <div style="font-weight:600;font-size:13px">${jk.shift}</div>
        <div style="font-size:11px;color:var(--text-muted)">${jk.jam_masuk.substring(0,5)} — ${jk.jam_pulang.substring(0,5)}</div>
      </div>
    </div>`;
  }).join('');

  // Position picker near button
  const picker = document.getElementById('shift-picker');
  const box    = document.getElementById('shift-picker-box');
  picker.style.display = 'block';

  const rect      = btn.getBoundingClientRect();
  const boxH      = box.offsetHeight || 320;
  const boxW      = 280;
  const vpH       = window.innerHeight;
  const vpW       = window.innerWidth;

  // Horizontal — jangan sampai keluar kanan
  let left = rect.left + window.scrollX;
  if (left + boxW > vpW - 8) left = vpW - boxW - 8;
  if (left < 8) left = 8;

  // Vertical — tampilkan di atas jika bawah tidak cukup
  let top;
  const spaceBelow = vpH - rect.bottom;
  const spaceAbove = rect.top;
  if (spaceBelow < boxH + 8 && spaceAbove > spaceBelow) {
    top = rect.top + window.scrollY - boxH - 4; // muncul di atas
  } else {
    top = rect.bottom + window.scrollY + 4; // muncul di bawah
  }

  box.style.top  = top  + 'px';
  box.style.left = left + 'px';
}

function closeShiftPicker(e) {
  if (!e || e.target === document.getElementById('shift-picker')) {
    document.getElementById('shift-picker').style.display = 'none';
    pickerTgl = null;
  }
}

async function pilihShift(dataEncoded) {
  document.getElementById('shift-picker').style.display = 'none';
  if (!currentUserId || !pickerTgl) return;

  let payload = { user_id: currentUserId, tanggal: pickerTgl };
  try {
    const d = JSON.parse(decodeURIComponent(dataEncoded));
    payload.jam_kerja_id = d.id;
    payload.shift        = d.shift;
    payload.jam_masuk    = d.jam_masuk;
    payload.jam_pulang   = d.jam_pulang;
  } catch(e) {
    payload.jam_kerja_id = parseInt(dataEncoded) || null;
  }

  const j = await api('POST', '/app/jadwal/store', payload);
  if (j.status === 'success') {
    showToast('Shift ditambahkan');
    await reloadCell(pickerTgl);
  } else {
    showToast(j.message, 'error');
  }
  pickerTgl = null;
}

async function hapusSlotId(id, tgl, shiftNama='', jamInfo='') {
  // Ambil dari jadwalData jika tidak ada dari parameter
  if (!shiftNama) {
    const slot = (jadwalData[tgl]||[]).find(s=>s.id==id);
    shiftNama  = slot?.shift_nama || slot?.shift || '—';
    if (!jamInfo && slot?.jam_masuk)
      jamInfo = slot.jam_masuk.substring(0,5) + '–' + (slot.jam_pulang||'').substring(0,5);
  }
  const tglFmt = new Date(tgl).toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

  const result = await Swal.fire({
    title: 'Hapus Shift?',
    html:  `<div style="font-size:14px;color:#374151;text-align:left">
              <div style="margin-bottom:10px">Kamu akan menghapus shift berikut dari jadwal <b>${currentUserNama}</b>:</div>
              <div style="background:#FEF2F2;border:1.5px solid #FCA5A5;border-radius:8px;padding:12px 14px">
                <div style="font-weight:700;color:#991B1B;font-size:15px">📅 ${tglFmt}</div>
                <div style="color:#374151;margin-top:4px">🕐 ${shiftNama} ${jamInfo ? '('+jamInfo+')' : ''}</div>
              </div>
              <div style="margin-top:10px;font-size:12px;color:#9CA3AF">⚠️ Aksi ini tidak dapat dibatalkan</div>
            </div>`,
    icon:        'warning',
    showCancelButton:  true,
    confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
    cancelButtonText:  'Batal',
    confirmButtonColor: '#ef4444',
    cancelButtonColor:  '#6B7280',
    reverseButtons: true,
  });
  if (!result.isConfirmed) return;

  const j = await api('POST', '/app/jadwal/delete', { id });
  if (j.status === 'success') {
    showToast('Shift dihapus');
    await reloadCell(tgl);
  } else {
    Swal.fire('Gagal', j.message, 'error');
  }
}

async function hapusSlot(tgl) {
  const tglFmt  = new Date(tgl).toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
  const slots   = jadwalData[tgl] || [];
  const shiftList = slots.map(s => `<li>${s.shift_nama||s.shift||'—'} (${(s.jam_masuk||'').substring(0,5)}–${(s.jam_pulang||'').substring(0,5)})</li>`).join('');
  const result = await Swal.fire({
    title: 'Hapus Semua Shift?',
    html:  `<div style="font-size:14px;color:#374151;text-align:left">
              <div style="margin-bottom:10px">Kamu akan menghapus <b>seluruh shift</b> milik <b>${currentUserNama}</b> pada:</div>
              <div style="background:#FEF2F2;border:1.5px solid #FCA5A5;border-radius:8px;padding:12px 14px">
                <div style="font-weight:700;color:#991B1B;font-size:15px">📅 ${tglFmt}</div>
                ${shiftList ? `<ul style="margin:6px 0 0 16px;padding:0;color:#374151">${shiftList}</ul>` : ''}
              </div>
              <div style="margin-top:10px;font-size:12px;color:#9CA3AF">⚠️ Aksi ini tidak dapat dibatalkan</div>
            </div>`,
    icon:        'warning',
    showCancelButton:  true,
    confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus Semua',
    cancelButtonText:  'Batal',
    confirmButtonColor: '#ef4444',
    cancelButtonColor:  '#6B7280',
    reverseButtons: true,
  });
  if (!result.isConfirmed) return;

  const j = await api('POST', '/app/jadwal/delete-tanggal', { user_id: currentUserId, tanggal: tgl });
  if (j.status === 'success') {
    showToast('Jadwal dihapus');
    await reloadCell(tgl);
  } else {
    Swal.fire('Gagal', j.message, 'error');
  }
}

// ── Partial reload — hanya re-render 1 cell tanggal ─────────
async function reloadCell(tgl) {
  const bulan = document.getElementById('fil-bulan').value;
  const tahun = document.getElementById('fil-tahun').value;
  // Fetch ulang jadwal untuk tanggal ini saja
  const j = await api('GET', `/app/jadwal/index?user_id=${currentUserId}&bulan=${bulan}&tahun=${tahun}`);
  jadwalData = {};
  (j.data || []).forEach(row => {
    if (!jadwalData[row.tanggal]) jadwalData[row.tanggal] = [];
    jadwalData[row.tanggal].push(row);
  });
  // Re-render hanya cell tgl ini
  const cellEl = document.querySelector(`.jadwal-cell[data-tgl="${tgl}"]`);
  if (!cellEl) return;
  const slotsEl  = document.getElementById(`slots-${tgl}`);
  if (!slotsEl) return;
  const slots    = jadwalData[tgl] || [];
  const isLibur  = slots.some(s => s.is_libur);
  // Update class cell
  cellEl.classList.toggle('is-libur', isLibur);
  // Re-render slots
  let html = '';
  if (isLibur) {
    html = `<span class="shift-tag" style="background:#FEE2E2;color:#991B1B;border-color:#FECACA;font-size:10px;justify-content:space-between">
      🔴 Libur
      ${canDelete ? `<span onclick="hapusSlot('${tgl}')" style="cursor:pointer;margin-left:4px;font-size:11px;color:#ef4444" title="Hapus">×</span>` : ''}
    </span>`;
  } else {
    slots.forEach((s, si) => {
      const idx = jamKerjaList.findIndex(jk => jk.id == s.jam_kerja_id);
      const c   = getShiftColor(idx >= 0 ? idx : si);
      html += `<span class="shift-tag" style="background:${c.bg};color:${c.fc};border-color:${c.bc};font-size:10px;justify-content:space-between">
        <span>${s.shift_nama || s.shift || s.jam_masuk?.substring(0,5)}</span>
        ${canDelete ? `<span onclick="hapusSlotId(${s.id},'${tgl}')" style="cursor:pointer;margin-left:4px;font-size:11px;color:#ef4444" title="Hapus shift ini">×</span>` : ''}
      </span>`;
    });
    const _isPast = tgl < new Date().toISOString().slice(0,10);
    if (canAdd && !_isPast) {
      if (slots.length < 3)
        html += `<button class="add-slot-btn" onclick="openShiftPicker('${tgl}', this)" title="Tambah shift"><i class="fas fa-plus" style="font-size:8px"></i> Shift</button>`;
      if (slots.length === 0)
        html += `<button class="add-slot-btn libur-btn" onclick="setLibur('${tgl}')" title="Tandai libur">🔴 Libur</button>`;
    }
  }
  slotsEl.innerHTML = html;
  updateStats(parseInt(bulan), parseInt(tahun));
}

async function setLibur(tgl) {
  if (!currentUserId) { showToast('Pilih karyawan terlebih dahulu', 'error'); return; }
  const j = await api('POST', '/app/jadwal/store', {user_id: currentUserId, tanggal: tgl, jam_kerja_id: null, is_libur: 1});
  if (j.status === 'success') { showToast('Hari ditandai libur'); await loadJadwal(); }
  else showToast(j.message, 'error');
}

// ── Isi Semua Hari (pilih 1 shift untuk semua hari kosong) ───
function fillSemua() {
  if (!currentUserId) { showToast('Pilih karyawan terlebih dahulu', 'error'); return; }
  if (!jamKerjaList.length) { showToast('Tidak ada jam kerja tersedia', 'warning'); return; }

  const opts = jamKerjaList.filter(jk => jk.is_active != 0).map((jk, i) => {
    const c = getShiftColor(i);
    return `<div onclick="doFillSemua(${jk.id})"
      style="padding:10px 14px;border:1px solid var(--border);border-radius:8px;cursor:pointer;margin-bottom:6px;display:flex;align-items:center;gap:10px"
      onmouseover="this.style.background='var(--tema-light)';this.style.borderColor='var(--tema)'"
      onmouseout="this.style.background='';this.style.borderColor='var(--border)'">
      <span style="width:12px;height:12px;border-radius:50%;background:${c.fc};flex-shrink:0"></span>
      <div>
        <div style="font-weight:600">${jk.shift}</div>
        <div style="font-size:12px;color:var(--text-muted)">${jk.jam_masuk.substring(0,5)} — ${jk.jam_pulang.substring(0,5)}</div>
      </div>
    </div>`;
  }).join('');

  openModal('🪄 Isi Semua Hari Kosong', `
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px">
      Pilih shift yang akan diisi ke semua hari yang <b>belum memiliki jadwal</b> di bulan ini.
    </p>
    <div style="max-height:320px;overflow-y:auto">${opts}</div>
    <button class="btn btn-outline mt-3 w-100" onclick="closeModal()">Batal</button>`);
}

async function doFillSemua(jamKerjaId) {
  closeModal();
  const bulan = parseInt(document.getElementById('fil-bulan').value);
  const tahun = parseInt(document.getElementById('fil-tahun').value);
  const lastDay = new Date(tahun, bulan, 0).getDate();

  const kosong = [];
  for (let d = 1; d <= lastDay; d++) {
    const tgl = `${tahun}-${String(bulan).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    if (!jadwalData[tgl] || jadwalData[tgl].length === 0) kosong.push(tgl);
  }

  if (!kosong.length) { showToast('Tidak ada hari kosong di bulan ini', 'info'); return; }

  showToast(`Mengisi ${kosong.length} hari...`, 'info');

  let ok = 0;
  for (const tgl of kosong) {
    const j = await api('POST', '/app/jadwal/store', {
      user_id: currentUserId, tanggal: tgl, jam_kerja_id: jamKerjaId
    });
    if (j.status === 'success') ok++;
  }

  showToast(`${ok} hari berhasil diisi`);
  await loadJadwal();
}

// ── Simpan Bulk ───────────────────────────────────
async function simpanBulk() {
  // (opsional: untuk future draft mode)
  showToast('Jadwal sudah tersimpan otomatis', 'info');
}

// ── Copy Jadwal Modal ─────────────────────────────
async function openCopyModal() {
  const bulan = document.getElementById('fil-bulan').value;
  const tahun = document.getElementById('fil-tahun').value;

  openModal('📋 Copy Jadwal', `<div class="text-center py-4"><div class="spinner-sm"></div> Memuat daftar karyawan...</div>`);

  let karOpts = '<option value="">— Pilih Karyawan —</option>';
  try {
    const jk = await api('GET', '/sys/users/index?per_page=999');
    const users = jk.data?.data || jk.data || [];
    users.filter(u => u.is_active != 0).forEach(u => {
      karOpts += `<option value="${u.id}">${u.nama}</option>`;
    });
  } catch(e) {}

  openModal('📋 Copy Jadwal', `
    <p class="text-muted mb-3" style="font-size:13px">Salin semua shift dari satu periode ke periode lain.</p>
    <div class="row-2">
      <div class="form-group"><label>Dari Karyawan</label><select id="cp-from-user" class="form-control">${karOpts}</select></div>
      <div class="form-group"><label>Ke Karyawan</label><select id="cp-to-user" class="form-control">${karOpts}</select></div>
    </div>
    <div class="row-2">
      <div class="form-group"><label>Dari Bulan / Tahun</label>
        <div class="d-flex gap-2">
          <select id="cp-from-bulan" class="form-control">${[1,2,3,4,5,6,7,8,9,10,11,12].map(m=>`<option value="${m}" ${m==bulan?'selected':''}>${bulanNames[m]}</option>`).join('')}</select>
          <input id="cp-from-tahun" type="number" class="form-control" value="${tahun}" style="width:90px">
        </div></div>
      <div class="form-group"><label>Ke Bulan / Tahun</label>
        <div class="d-flex gap-2">
          <select id="cp-to-bulan" class="form-control">${[1,2,3,4,5,6,7,8,9,10,11,12].map(m=>`<option value="${m}" ${m==bulan?'selected':''}>${bulanNames[m]}</option>`).join('')}</select>
          <input id="cp-to-tahun" type="number" class="form-control" value="${tahun}" style="width:90px">
        </div></div>
    </div>
    <div class="form-group">
      <label><input type="checkbox" id="cp-overwrite"> Timpa jadwal yang sudah ada</label>
    </div>
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-primary flex-1" onclick="doCopy()"><i class="fas fa-copy"></i> Copy Sekarang</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);
}

async function doCopy() {
  const payload = {
    from_user_id: parseInt(document.getElementById('cp-from-user').value),
    to_user_id:   parseInt(document.getElementById('cp-to-user').value),
    from_bulan:   parseInt(document.getElementById('cp-from-bulan').value),
    from_tahun:   parseInt(document.getElementById('cp-from-tahun').value),
    to_bulan:     parseInt(document.getElementById('cp-to-bulan').value),
    to_tahun:     parseInt(document.getElementById('cp-to-tahun').value),
    overwrite:    document.getElementById('cp-overwrite').checked,
  };
  if (!payload.from_user_id || !payload.to_user_id) { showToast('Pilih karyawan sumber dan tujuan', 'error'); return; }
  const j = await api('POST', '/app/jadwal/copy', payload);
  if (j.status === 'success') {
    showToast(j.message);
    closeModal();
    if (payload.to_user_id === currentUserId) loadJadwal();
  } else {
    showToast(j.message, 'error');
  }
}

init();
</script>

<style>
.jadwal-cell.cell-empty { border-style: dashed; opacity: .75; }
.jadwal-cell.cell-empty:hover { opacity: 1; border-color: var(--tema); }
.jadwal-cell.cell-past { opacity: .6; background: var(--bg); }
.jadwal-cell.cell-past .cell-date { color: var(--text-muted) !important; }
.add-slot-btn {
  display: block; width: 100%; padding: 3px 6px; font-size: 10px;
  background: none; border: 1px dashed var(--border); border-radius: 4px;
  cursor: pointer; color: var(--text-muted); text-align: center;
  transition: all .15s; margin-top: 2px;
}
.add-slot-btn:hover { border-color: var(--tema); color: var(--tema); background: var(--tema-light); }
.add-slot-btn.libur-btn:hover { border-color: #ef4444; color: #ef4444; background: #FEF2F2; }
.w-100 { width: 100%; }
</style>