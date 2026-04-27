<?php Auth::guard(); if (!Auth::is('superadmin','hrd')) { header('Location: ?page=dashboard'); exit; } ?>

<div class="page-header">
  <h2><i class="fas fa-business-time"></i> Jam Kerja</h2>
  <div style="display:flex;gap:8px">
    <button class="btn btn-outline" onclick="openFormJamJaga()"><i class="fas fa-plus"></i> Jam Kerja Departemen</button>
    <button class="btn btn-primary" onclick="openFormJam()"><i class="fas fa-plus"></i> Jam Kerja Umum</button>
  </div>
</div>

<!-- Tab -->
<div style="display:flex;gap:4px;margin-bottom:12px">
  <button id="tab-umum" class="btn btn-primary" onclick="switchTab('umum')">Jam Kerja Umum</button>
  <button id="tab-dept" class="btn btn-outline" onclick="switchTab('dept')">Jam Kerja Departemen</button>
</div>

<!-- Tabel Umum -->
<div id="panel-umum" class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover">
        <thead><tr><th>#</th><th>Shift</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Durasi</th><th>Keterangan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="jam-tbody"><tr><td colspan="8" class="text-center py-4"><div class="spinner-sm"></div></td></tr></tbody>
      </table>
    </div>
  </div>
  <div class="card-body" style="border-top:1px solid var(--border);padding:10px 16px" id="jam-pagination"></div>
</div>

<!-- Tabel Departemen -->
<div id="panel-dept" class="card" style="display:none">
  <div class="card-body" style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <div style="position:relative;flex:1;min-width:180px">
      <input id="fil-jaga-search" class="form-control" style="padding-right:30px" placeholder="🔍 Cari shift..." oninput="syncClearBtn('fil-jaga-search','clr-shift');renderJaga()">
      <button id="clr-shift" onclick="clearFilter('fil-jaga-search','clr-shift');renderJaga(1)" title="Hapus filter"
        style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);border:none;background:none;color:#94a3b8;cursor:pointer;font-size:15px;line-height:1;padding:0">✕</button>
    </div>
    <div style="position:relative;width:220px">
      <div class="searchable-select" id="wrap-jaga-unit">
        <div class="ss-display" id="display-jaga-unit" onclick="toggleJagaUnit()">
          <span id="label-jaga-unit" class="ss-placeholder">Semua Departemen</span>
          <i class="fas fa-chevron-down ss-arrow" id="arrow-jaga-unit"></i>
        </div>
        <div class="ss-dropdown" id="dropdown-jaga-unit" style="display:none">
          <input class="ss-search" id="search-jaga-unit" placeholder="🔍 Cari departemen..."
                 oninput="filterJagaUnit()" autocomplete="off">
          <div class="ss-list" id="list-jaga-unit"></div>
        </div>
      </div>
      <input type="hidden" id="fil-jaga-unit-val" value="">
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover">
        <thead><tr><th>#</th><th>Departemen</th><th>Shift</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Durasi</th><th>Aksi</th></tr></thead>
        <tbody id="jaga-tbody"><tr><td colspan="7" class="text-center py-4"><div class="spinner-sm"></div></td></tr></tbody>
      </table>
    </div>
  </div>
  <div class="card-body" style="border-top:1px solid var(--border);padding:10px 16px" id="jaga-pagination"></div>
</div>

<!-- Custom time picker styles -->
<style>
.time-picker-wrap { display:flex; gap:8px; align-items:center; }
.time-spinner { display:flex; flex-direction:column; align-items:center; gap:2px; }
.time-spinner input {
  width:64px; text-align:center; font-size:22px; font-weight:700;
  border:2px solid #CBD5E1; border-radius:10px; padding:6px 4px;
  color:#1e293b; background:#F8FAFC; outline:none;
}
.time-spinner input:focus { border-color:var(--tema,#3B82F6); background:#fff; }
.time-spinner button {
  width:64px; height:28px; border:1.5px solid #CBD5E1; border-radius:8px;
  background:#F1F5F9; cursor:pointer; font-size:14px; color:#475569;
  transition:all .15s;
}
.time-spinner button:hover { background:var(--tema,#3B82F6); color:#fff; border-color:var(--tema,#3B82F6); }
.time-colon { font-size:26px; font-weight:700; color:#94a3b8; margin-top:2px; padding-bottom:4px; }
.time-label { font-size:11px; color:#94a3b8; margin-top:2px; }
.preview-box {
  display:flex; align-items:center; gap:16px;
  background:linear-gradient(135deg,#EFF6FF,#F0FDF4);
  border:1.5px solid #BFDBFE; border-radius:12px;
  padding:12px 16px; margin-top:4px;
}
.preview-time { text-align:center; }
.preview-time .pt-label { font-size:11px; color:#64748b; margin-bottom:2px; }
.preview-time .pt-val { font-size:18px; font-weight:700; color:#1e40af; }
.preview-arrow { color:#94a3b8; font-size:18px; }
.preview-dur { margin-left:auto; background:#DBEAFE; color:#1D4ED8; padding:4px 12px; border-radius:20px; font-size:13px; font-weight:600; }
</style>

<script>
const PER_PAGE = 8;
let jamList  = [], jagaList = [], unitList = [];
let jamPage  = 1, jagaPage = 1;

// ── Tab ─────────────────────────────────────────────
function switchTab(tab) {
  document.getElementById('panel-umum').style.display = tab==='umum' ? '' : 'none';
  document.getElementById('panel-dept').style.display = tab==='dept' ? '' : 'none';
  document.getElementById('tab-umum').className = tab==='umum' ? 'btn btn-primary' : 'btn btn-outline';
  document.getElementById('tab-dept').className = tab==='dept' ? 'btn btn-primary' : 'btn btn-outline';
}

// ── Helpers ─────────────────────────────────────────
function hitungDurasi(masuk, pulang) {
  const [mh,mm] = masuk.split(':').map(Number);
  const [ph,pm] = pulang.split(':').map(Number);
  let d = (ph*60+pm)-(mh*60+mm); if(d<0) d+=24*60;
  return Math.floor(d/60)+'j '+(d%60)+'m';
}
function shiftBadge(s) {
  s = s||'';
  const m=[[ /pagi/i,'#DBEAFE','#1D4ED8'],[/siang/i,'#FEF3C7','#92400E'],[/malam/i,'#F3E8FF','#6D28D9'],[/midle/i,'#DCFCE7','#166534']];
  const [,bg,fc]=m.find(([r])=>r.test(s))||[null,'#F1F5F9','#475569'];
  return '<span style="padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;background:'+bg+';color:'+fc+'">'+s+'</span>';
}
function pagination(total, page, perPage, onPage, elId) {
  const last = Math.ceil(total/perPage);
  const el   = document.getElementById(elId);
  if (!el) return;
  if (last<=1) { el.innerHTML=''; return; }
  const from = (page-1)*perPage+1, to = Math.min(page*perPage, total);
  let html = '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">';
  html += '<button class="btn btn-sm btn-outline" '+(page<=1?'disabled':'')+' onclick="'+onPage+'('+(page-1)+')">‹ Prev</button>';
  const start = Math.max(1,page-2), end = Math.min(last, start+4);
  for(let i=start;i<=end;i++){
    html += '<button class="btn btn-sm '+(i===page?'btn-primary':'btn-outline')+'" onclick="'+onPage+'('+i+')">'+i+'</button>';
  }
  html += '<button class="btn btn-sm btn-outline" '+(page>=last?'disabled':'')+' onclick="'+onPage+'('+(page+1)+')">Next ›</button>';
  html += '<span style="margin-left:auto;font-size:13px;color:#64748b">'+from+'–'+to+' dari '+total+'</span>';
  html += '</div>';
  el.innerHTML = html;
}

// ── Jam Kerja Umum ───────────────────────────────────
async function loadJam() {
  const j = await api('GET', '/app/jadwal/jam-kerja');
  jamList = j.data || [];
  renderJam();
}
function renderJam(p) {
  if(p) jamPage=p;
  const tbody = document.getElementById('jam-tbody');
  if(!jamList.length){ tbody.innerHTML='<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data jam kerja</td></tr>'; return; }
  const slice = jamList.slice((jamPage-1)*PER_PAGE, jamPage*PER_PAGE);
  const offset = (jamPage-1)*PER_PAGE;
  tbody.innerHTML = slice.map((jk,i) =>
    '<tr><td>'+(offset+i+1)+'</td>'
    +'<td>'+shiftBadge(jk.shift)+'</td>'
    +'<td><b>'+jk.jam_masuk.substring(0,5)+'</b></td>'
    +'<td><b>'+jk.jam_pulang.substring(0,5)+'</b></td>'
    +'<td class="text-muted">'+hitungDurasi(jk.jam_masuk,jk.jam_pulang)+'</td>'
    +'<td>'+(jk.keterangan||'—')+'</td>'
    +'<td><span class="badge badge-'+(jk.is_active?'success':'secondary')+'">'+(jk.is_active?'Aktif':'Nonaktif')+'</span></td>'
    +'<td><button class="btn btn-sm btn-outline" onclick="editJam('+jk.id+')" title="Edit"><i class="fas fa-edit"></i></button> '
    +'<button class="btn btn-sm btn-danger-outline" onclick="hapusJam('+jk.id+',\''+jk.shift+'\')" title="Hapus"><i class="fas fa-trash"></i></button></td>'
    +'</tr>'
  ).join('');
  pagination(jamList.length, jamPage, PER_PAGE, 'renderJam', 'jam-pagination');
}

// ── Jam Jaga Departemen ──────────────────────────────
async function loadJamJaga() {
  const j = await api('GET', '/app/jadwal/jam-jaga-all');
  const raw = j.data || [];

  // Deduplicate: 1 entri per kombinasi dep_id + shift + jam_masuk + jam_pulang
  const seen = new Set();
  jagaList = raw.filter(x => {
    const key = `${x.dep_id}|${x.shift}|${x.jam_masuk}|${x.jam_pulang}`;
    if (seen.has(key)) return false;
    seen.add(key); return true;
  });

  // Populate searchable unit filter
  const units = [...new Map(jagaList.map(x => [x.dep_id, x.nama_unit||x.dep_id])).entries()];
  _jagaUnitData = [{ kode:'', nama:'Semua Departemen' }, ...units.map(([k,n])=>({kode:k,nama:n}))];
  _renderJagaUnitList('');

  renderJaga();
}

// ── Searchable unit filter untuk jam jaga ────────────
let _jagaUnitData = [];

function _renderJagaUnitList(q) {
  const list = document.getElementById('list-jaga-unit');
  if (!list) return;
  const cur   = document.getElementById('fil-jaga-unit-val')?.value || '';
  const items = _jagaUnitData.filter(u => u.nama.toLowerCase().includes(q.toLowerCase()));
  list.innerHTML = !items.length
    ? '<div class="ss-empty">Tidak ditemukan</div>'
    : items.map(u => `<div class="ss-item ${cur===u.kode?'active':''}"
        data-kode="${u.kode}" data-nama="${u.nama.replace(/"/g,'&quot;')}"
        onclick="selectJagaUnit(this)">${u.nama}</div>`).join('');
}

function toggleJagaUnit() {
  const dd  = document.getElementById('dropdown-jaga-unit');
  const arr = document.getElementById('arrow-jaga-unit');
  const open = dd.style.display === 'none';
  if (open) {
    dd.style.display='block'; arr?.classList.add('ss-open');
    document.getElementById('search-jaga-unit').value='';
    _renderJagaUnitList('');
    setTimeout(()=>document.getElementById('search-jaga-unit')?.focus(),40);
  } else {
    dd.style.display='none'; arr?.classList.remove('ss-open');
  }
}

function filterJagaUnit() {
  _renderJagaUnitList(document.getElementById('search-jaga-unit')?.value||'');
}

function selectJagaUnit(el) {
  const kode = el.dataset.kode;
  const nama = el.dataset.nama.replace(/&quot;/g,'"');
  document.getElementById('fil-jaga-unit-val').value = kode;
  const span = document.getElementById('label-jaga-unit');
  if (span) { span.textContent=nama; span.classList.toggle('ss-placeholder',!kode); }
  document.getElementById('dropdown-jaga-unit').style.display='none';
  document.getElementById('arrow-jaga-unit')?.classList.remove('ss-open');
  jagaPage = 1; renderJaga();
}

function renderJaga(p) {
  if(p!==undefined) jagaPage=p;
  const search  = (document.getElementById('fil-jaga-search')?.value||'').toLowerCase();
  const unit    = document.getElementById('fil-jaga-unit-val')?.value||'';
  let rows = jagaList;
  if(unit)   rows=rows.filter(x=>x.dep_id===unit);
  if(search) rows=rows.filter(x=>(x.shift||'').toLowerCase().includes(search)||(x.nama_unit||x.dep_id||'').toLowerCase().includes(search));
  const tbody = document.getElementById('jaga-tbody');
  if(!rows.length){ tbody.innerHTML='<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data</td></tr>'; pagination(0,1,PER_PAGE,'renderJaga','jaga-pagination'); return; }
  const slice  = rows.slice((jagaPage-1)*PER_PAGE, jagaPage*PER_PAGE);
  const offset = (jagaPage-1)*PER_PAGE;
  tbody.innerHTML = slice.map((jk,i) =>
    '<tr><td>'+(offset+i+1)+'</td>'
    +'<td><span style="padding:2px 8px;border-radius:12px;font-size:11px;background:#EFF6FF;color:#1D4ED8;font-weight:600">'+(jk.nama_unit||jk.dep_id)+'</span></td>'
    +'<td>'+shiftBadge(jk.shift)+'</td>'
    +'<td><b>'+jk.jam_masuk.substring(0,5)+'</b></td>'
    +'<td><b>'+jk.jam_pulang.substring(0,5)+'</b></td>'
    +'<td class="text-muted">'+hitungDurasi(jk.jam_masuk,jk.jam_pulang)+'</td>'
    +'<td><button class="btn btn-sm btn-outline" onclick="editJamJaga('+jk.id+')" title="Edit"><i class="fas fa-edit"></i></button> '
    +'<button class="btn btn-sm btn-danger-outline" onclick="hapusJamJaga('+jk.id+',\''+jk.shift+'\')" title="Hapus"><i class="fas fa-trash"></i></button></td>'
    +'</tr>'
  ).join('');
  pagination(rows.length, jagaPage, PER_PAGE, 'renderJaga', 'jaga-pagination');
}

// ── Load Units ───────────────────────────────────────
async function loadUnits() {
  if(unitList.length) return;
  const j = await api('GET', '/app/jadwal/units');
  unitList = j.data || [];
}
function toWIB(t){ return (t||'').substring(0,5)||'07:00'; }

// ── Clear button helpers ─────────────────────────────
function syncClearBtn(inputId, btnId) {
  const el  = document.getElementById(inputId);
  const btn = document.getElementById(btnId);
  if (!el || !btn) return;
  const hasVal = el.tagName === 'SELECT' ? el.value !== '' : el.value.trim() !== '';
  btn.style.display = hasVal ? 'inline-block' : 'none';
}
function clearFilter(inputId, btnId) {
  const el = document.getElementById(inputId);
  if (!el) return;
  if (el.tagName === 'SELECT') el.value = '';
  else el.value = '';
  syncClearBtn(inputId, btnId);
}
function clearDept() {
  document.getElementById('dept-search').value  = '';
  document.getElementById('jaga-dep-val').value = '';
  document.getElementById('clr-dept').style.display = 'none';
  const dd = document.getElementById('dept-dropdown');
  if (dd) { dd.style.display = 'block'; filterDeptOpts(); }
}
function clearShiftForm() {
  document.getElementById('jaga-shift-search').value    = '';
  document.getElementById('jaga-jam-masuk-val').value   = '';
  document.getElementById('jaga-jam-pulang-val').value  = '';
  document.getElementById('clr-shift-form').style.display = 'none';
  const prev = document.getElementById('jaga-preview');
  if (prev) prev.style.display = 'none';
  const dd = document.getElementById('shift-dropdown');
  if (dd) { dd.style.display = 'block'; filterShiftOpts(); }
}

// ── Custom Time Picker ───────────────────────────────
function makeTimePicker(prefix, label, initVal) {
  const [h,m] = (initVal||'07:00').split(':').map(Number);
  return '<div style="flex:1">'
    +'<div style="font-size:12px;font-weight:600;color:#374151;margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px">'+label+'</div>'
    +'<div class="time-picker-wrap" style="justify-content:center">'
      +'<div class="time-spinner">'
        +'<button type="button" onclick="adjTime(\''+prefix+'-h\',1,23)">▲</button>'
        +'<input id="'+prefix+'-h" type="text" value="'+String(h).padStart(2,'0')+'" maxlength="2"'
        +' onchange="clampTime(this,0,23)" oninput="onTimeInput(this,0,23,\''+prefix+'-m\')" onblur="padTime(this)">'
        +'<button type="button" onclick="adjTime(\''+prefix+'-h\',-1,23)">▼</button>'
        +'<div class="time-label">Jam</div>'
      +'</div>'
      +'<div class="time-colon">:</div>'
      +'<div class="time-spinner">'
        +'<button type="button" onclick="adjTime(\''+prefix+'-m\',5,59)">▲</button>'
        +'<input id="'+prefix+'-m" type="text" value="'+String(m).padStart(2,'0')+'" maxlength="2"'
        +' onchange="clampTime(this,0,59)" oninput="onTimeInput(this,0,59,null)" onblur="padTime(this)">'
        +'<button type="button" onclick="adjTime(\''+prefix+'-m\',-5,59)">▼</button>'
        +'<div class="time-label">Menit</div>'
      +'</div>'
    +'</div>'
  +'</div>';
}
function adjTime(id, delta, max) {
  const el = document.getElementById(id);
  let v = parseInt(el.value)||0;
  v += delta;
  if(v<0) v=max; if(v>max) v=0;
  el.value = String(v).padStart(2,'0');
  updateTimePreview();
}
function clampTime(el, min, max) {
  let v=parseInt(el.value); if(isNaN(v)) v=min;
  if(v<min) v=min; if(v>max) v=max;
  el.value=String(v).padStart(2,'0');
  updateTimePreview();
}
function onTimeInput(el, min, max, nextId) {
  el.value=el.value.replace(/[^0-9]/g,'');
  if(el.value.length===2 && nextId) document.getElementById(nextId)?.focus();
  updateTimePreview();
}
function padTime(el){ el.value=String(parseInt(el.value)||0).padStart(2,'0'); updateTimePreview(); }
function getPickerVal(prefix){ return (document.getElementById(prefix+'-h')?.value||'00')+':'+(document.getElementById(prefix+'-m')?.value||'00'); }
function updateTimePreview() {
  const prev = document.getElementById('jam-time-preview');
  if(!prev) return;
  const masuk  = getPickerVal('jm-masuk');
  const pulang = getPickerVal('jm-pulang');
  const dur    = hitungDurasi(masuk, pulang);
  prev.style.display='flex';
  document.getElementById('prev-jm-masuk').textContent  = masuk;
  document.getElementById('prev-jm-pulang').textContent = pulang;
  document.getElementById('prev-jm-dur').textContent    = dur;
}

// ── Form Jam Kerja Umum ──────────────────────────────
function openFormJam(jk=null) {
  const masukVal  = jk?.jam_masuk?.substring(0,5)||'07:00';
  const pulangVal = jk?.jam_pulang?.substring(0,5)||'14:00';
  const statusHtml = jk
    ? '<div class="form-group"><label>Status</label><select id="jam-active" class="form-control">'
      +'<option value="1"'+(jk.is_active?' selected':'')+'>Aktif</option>'
      +'<option value="0"'+(!jk.is_active?' selected':'')+'>Nonaktif</option>'
      +'</select></div>'
    : '';
  const durasi = hitungDurasi(masukVal, pulangVal);

  openModal(jk?'Edit Jam Kerja Umum':'Tambah Jam Kerja Umum',
    '<input type="hidden" id="jam-id" value="'+(jk?.id||'')+'">'
    +'<div class="form-group">'
      +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Nama Shift <span style="color:red">*</span></label>'
      +'<input id="jam-shift" class="form-control" value="'+(jk?.shift||'')+'" placeholder="Contoh: Pagi, Siang, Malam..." style="font-size:15px">'
    +'</div>'
    +'<div style="display:flex;gap:16px;margin-top:4px">'
      +makeTimePicker('jm-masuk','Jam Masuk',masukVal)
      +'<div style="width:1px;background:#E2E8F0;flex-shrink:0;margin-top:24px"></div>'
      +makeTimePicker('jm-pulang','Jam Pulang',pulangVal)
    +'</div>'
    +'<div id="jam-time-preview" class="preview-box" style="margin-top:12px">'
      +'<div class="preview-time"><div class="pt-label">Masuk</div><div class="pt-val" id="prev-jm-masuk">'+masukVal+'</div></div>'
      +'<div class="preview-arrow">→</div>'
      +'<div class="preview-time"><div class="pt-label">Pulang</div><div class="pt-val" id="prev-jm-pulang">'+pulangVal+'</div></div>'
      +'<div class="preview-dur" id="prev-jm-dur">'+durasi+'</div>'
    +'</div>'
    +'<div class="form-group" style="margin-top:12px"><label>Keterangan</label>'
      +'<input id="jam-ket" class="form-control" value="'+(jk?.keterangan||'')+'" placeholder="Opsional"></div>'
    +(jk
      ? '<div class="form-group"><label>Status</label><select id="jam-active" class="form-control">'
        +'<option value="1"'+(jk.is_active?' selected':'')+'>Aktif</option>'
        +'<option value="0"'+(!jk.is_active?' selected':'')+'>Nonaktif</option>'
        +'</select></div>'
      : '')
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" onclick="simpanJam()"><i class="fas fa-save"></i> Simpan</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}
function editJam(id){ const jk=jamList.find(j=>j.id==id); if(jk) openFormJam(jk); }
async function simpanJam() {
  const id    = document.getElementById('jam-id').value;
  const shift = document.getElementById('jam-shift').value.trim();
  const masuk = getPickerVal('jm-masuk');
  const pulang= getPickerVal('jm-pulang');
  if(!shift){ showToast('Nama shift wajib diisi','error'); return; }
  const payload={ id:id||undefined, shift, jam_masuk:masuk, jam_pulang:pulang,
    keterangan:document.getElementById('jam-ket').value,
    is_active:id?parseInt(document.getElementById('jam-active').value):1 };
  const j=await api('POST',id?'/app/jadwal/update-jam':'/app/jadwal/store-jam',payload);
  if(j.status==='success'){ showToast(j.message); closeModal(); loadJam(); }
  else showToast(j.message,'error');
}
async function hapusJam(id,nama){
  if(!confirm('Hapus jam kerja "'+nama+'"?')) return;
  const j=await api('POST','/app/jadwal/delete-jam',{id});
  if(j.status==='success'){ showToast(j.message); loadJam(); }
  else showToast(j.message,'error');
}

// ── Form Jam Jaga Departemen ─────────────────────────
async function openFormJamJaga(jk=null) {
  await loadUnits();
  const jkRes=await api('GET','/app/jadwal/jam-kerja');
  const opts=(jkRes.data||[]).filter(j=>j.is_active);

  const selDept  = jk?(unitList.find(u=>u.kode===jk.dep_id)?.nama||jk.dep_id):'';
  const selShift = jk?(jk.shift+' ('+jk.jam_masuk.substring(0,5)+'–'+jk.jam_pulang.substring(0,5)+')'):'';
  const pMasuk   = toWIB(jk?.jam_masuk||'');
  const pPulang  = toWIB(jk?.jam_pulang||'');
  const pDur     = jk?hitungDurasi(jk.jam_masuk,jk.jam_pulang):'';
  const pShow    = jk?'flex':'none';
  const ddStyle  = 'display:none;position:absolute;z-index:1000;width:100%;background:#fff;border:1px solid #CBD5E1;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:200px;overflow-y:auto;top:calc(100% + 4px)';

  const deptHtml = unitList.map(u=>
    '<div class="dept-opt" data-kode="'+u.kode+'" data-nama="'+u.nama+'"'
    +' style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #F8FAFC;font-size:13px;display:flex;align-items:center;gap:8px"'
    +' onmousedown="pilihDept(this)" onmouseover="this.style.background=\'#EFF6FF\'" onmouseout="this.style.background=\'\'">'
    +'<span style="width:28px;height:28px;background:#DBEAFE;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#1D4ED8;flex-shrink:0"><i class="fas fa-building"></i></span>'
    +'<span>'+u.nama+'</span>'
    +'<span style="margin-left:auto;font-size:11px;color:#94a3b8">'+u.kode+'</span>'
    +'</div>'
  ).join('');

  const shiftHtml = opts.map(j=>{
    const dur=hitungDurasi(j.jam_masuk,j.jam_pulang);
    const m=j.jam_masuk.substring(0,5), p=j.jam_pulang.substring(0,5);
    const [,bg,fc]=([ [/pagi/i,'#DBEAFE','#1D4ED8'],[/siang/i,'#FEF3C7','#92400E'],[/malam/i,'#F3E8FF','#6D28D9'],[/midle/i,'#DCFCE7','#166534'] ]).find(([r])=>r.test(j.shift))||[null,'#F1F5F9','#475569'];
    return '<div class="shift-opt" data-shift="'+j.shift+'" data-masuk="'+m+'" data-pulang="'+p+'"'
      +' style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #F8FAFC;font-size:13px;display:flex;align-items:center;gap:10px"'
      +' onmousedown="pilihShift(this)" onmouseover="this.style.background=\'#F8FAFC\'" onmouseout="this.style.background=\'\'">'
      +'<span style="padding:2px 8px;border-radius:20px;font-size:11px;font-weight:700;background:'+bg+';color:'+fc+';flex-shrink:0">'+j.shift+'</span>'
      +'<span style="color:#374151">'+m+' – '+p+'</span>'
      +'<span style="margin-left:auto;font-size:11px;background:#F1F5F9;color:#64748b;padding:2px 7px;border-radius:6px">'+dur+'</span>'
      +'</div>';
  }).join('');

  openModal(jk?'Edit Jam Kerja Departemen':'Tambah Jam Kerja Departemen',
    '<input type="hidden" id="jaga-id"             value="'+(jk?.id||'')+'">'
    +'<input type="hidden" id="jaga-dep-val"        value="'+(jk?.dep_id||'')+'">'
    +'<input type="hidden" id="jaga-jam-masuk-val"  value="'+pMasuk+'">'
    +'<input type="hidden" id="jaga-jam-pulang-val" value="'+pPulang+'">'

    // Dept search
    +'<div class="form-group" style="position:relative">'
    +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Departemen <span style="color:red">*</span></label>'
    +'<div style="position:relative">'
    +'<span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8"><i class="fas fa-building"></i></span>'
    +'<input id="dept-search" class="form-control" autocomplete="off" value="'+selDept+'"'
    +' placeholder="Ketik nama departemen..." oninput="filterDeptOpts();syncClearBtn(\'dept-search\',\'clr-dept\')" onfocus="showDeptOpts()"'
    +' style="padding-left:36px;padding-right:32px">'
    +'<button id="clr-dept" onclick="clearDept()" title="Hapus" '
    +' style="'+(selDept?'':'display:none;')+'position:absolute;right:10px;top:50%;transform:translateY(-50%);border:none;background:none;color:#94a3b8;cursor:pointer;font-size:15px;line-height:1;padding:0;z-index:2">✕</button>'
    +'</div>'
    +'<div id="dept-dropdown" style="'+ddStyle+'">'+deptHtml+'</div>'
    +'</div>'

    // Shift search
    +'<div class="form-group" style="position:relative;margin-top:4px">'
    +'<label style="font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.5px">Shift <span style="color:red">*</span></label>'
    +'<div style="position:relative">'
    +'<span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8"><i class="fas fa-clock"></i></span>'
    +'<input id="jaga-shift-search" class="form-control" autocomplete="off" value="'+selShift+'"'
    +' placeholder="Ketik atau pilih shift..." oninput="filterShiftOpts();syncClearBtn(\'jaga-shift-search\',\'clr-shift-form\')" onfocus="showShiftOpts()"'
    +' style="padding-left:36px;padding-right:32px">'
    +'<button id="clr-shift-form" onclick="clearShiftForm()" title="Hapus" '
    +' style="'+(selShift?'':'display:none;')+'position:absolute;right:10px;top:50%;transform:translateY(-50%);border:none;background:none;color:#94a3b8;cursor:pointer;font-size:15px;line-height:1;padding:0;z-index:2">✕</button>'
    +'</div>'
    +'<div id="shift-dropdown" style="'+ddStyle+'">'+shiftHtml+'</div>'
    +'</div>'

    // Preview card
    +'<div id="jaga-preview" class="preview-box" style="display:'+pShow+'">'
    +'<div class="preview-time"><div class="pt-label">Masuk</div><div class="pt-val" id="prev-masuk">'+pMasuk+'</div></div>'
    +'<div class="preview-arrow">→</div>'
    +'<div class="preview-time"><div class="pt-label">Pulang</div><div class="pt-val" id="prev-pulang">'+pPulang+'</div></div>'
    +'<div class="preview-dur" id="prev-durasi">'+pDur+'</div>'
    +'</div>'

    +'<div class="mt-3 d-flex gap-2">'
    +'<button class="btn btn-primary flex-1" onclick="simpanJamJaga()"><i class="fas fa-save"></i> Simpan</button>'
    +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

// Dept autocomplete
function showDeptOpts(){ const d=document.getElementById('dept-dropdown'); if(d){d.style.display='block';filterDeptOpts();} }
function filterDeptOpts(){
  const q=(document.getElementById('dept-search')?.value||'').toLowerCase();
  const d=document.getElementById('dept-dropdown'); if(!d) return;
  d.style.display='block';
  d.querySelectorAll('.dept-opt').forEach(el=>{ el.style.display=el.dataset.nama.toLowerCase().includes(q)?'':'none'; });
}
function pilihDept(el){
  document.getElementById('dept-search').value  = el.dataset.nama;
  document.getElementById('jaga-dep-val').value = el.dataset.kode;
  document.getElementById('dept-dropdown').style.display='none';
  syncClearBtn('dept-search','clr-dept');
}

// Shift autocomplete
function showShiftOpts(){ const d=document.getElementById('shift-dropdown'); if(d){d.style.display='block';filterShiftOpts();} }
function filterShiftOpts(){
  const q=(document.getElementById('jaga-shift-search')?.value||'').toLowerCase();
  const d=document.getElementById('shift-dropdown'); if(!d) return;
  d.style.display='block';
  let found=0;
  d.querySelectorAll('.shift-opt').forEach(el=>{ const ok=el.dataset.shift.toLowerCase().includes(q); el.style.display=ok?'':'none'; if(ok)found++; });
  let em=d.querySelector('.shift-empty');
  if(!found){ if(!em){em=document.createElement('div');em.className='shift-empty';em.style='padding:10px 14px;color:#94a3b8;font-size:13px';d.appendChild(em);} em.textContent='Shift tidak ditemukan'; }
  else if(em) em.remove();
}
function pilihShift(el){
  const s=el.dataset.shift, m=el.dataset.masuk, p=el.dataset.pulang;
  document.getElementById('jaga-shift-search').value  = s+' ('+m+'–'+p+')';
  document.getElementById('jaga-jam-masuk-val').value = m;
  document.getElementById('jaga-jam-pulang-val').value= p;
  document.getElementById('shift-dropdown').style.display='none';
  syncClearBtn('jaga-shift-search','clr-shift-form');
  const prev=document.getElementById('jaga-preview');
  prev.style.display='flex';
  document.getElementById('prev-masuk').textContent  = m;
  document.getElementById('prev-pulang').textContent = p;
  document.getElementById('prev-durasi').textContent = hitungDurasi(m,p);
}

// Tutup dropdown klik luar
document.addEventListener('click', e=>{
  if(!e.target.closest('#dept-dropdown')  && e.target.id!=='dept-search')       { const d=document.getElementById('dept-dropdown');  if(d) d.style.display='none'; }
  if(!e.target.closest('#shift-dropdown') && e.target.id!=='jaga-shift-search') { const d=document.getElementById('shift-dropdown'); if(d) d.style.display='none'; }
  if(!e.target.closest('#wrap-jaga-unit')) {
    const d=document.getElementById('dropdown-jaga-unit'); if(d) d.style.display='none';
    document.getElementById('arrow-jaga-unit')?.classList.remove('ss-open');
  }
});

function editJamJaga(id){ const jk=jagaList.find(j=>j.id==id); if(jk) openFormJamJaga(jk); }
async function simpanJamJaga(){
  const id    = document.getElementById('jaga-id').value;
  const dep   = document.getElementById('jaga-dep-val').value;
  const masuk = document.getElementById('jaga-jam-masuk-val').value;
  const pulang= document.getElementById('jaga-jam-pulang-val').value;
  const shift = document.getElementById('jaga-shift-search').value.trim().replace(/\s*\(.*\)$/,'').trim();
  if(!dep)   { showToast('Pilih departemen dulu','error'); return; }
  if(!shift) { showToast('Pilih shift dari daftar','error'); return; }
  if(!masuk) { showToast('Pilih shift agar jam terisi','error'); return; }
  const j=await api('POST',id?'/app/jadwal/update-jam-jaga':'/app/jadwal/store-jam-jaga',{id:id||undefined,dep_id:dep,shift,jam_masuk:masuk,jam_pulang:pulang});
  if(j.status==='success'){ showToast(j.message); closeModal(); loadJamJaga(); }
  else showToast(j.message,'error');
}
async function hapusJamJaga(id,nama){
  if(!confirm('Hapus jam kerja departemen "'+nama+'"?')) return;
  const j=await api('POST','/app/jadwal/delete-jam-jaga',{id});
  if(j.status==='success'){ showToast(j.message); loadJamJaga(); }
  else showToast(j.message,'error');
}

loadJam();
loadJamJaga();
</script>