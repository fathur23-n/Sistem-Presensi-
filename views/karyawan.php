<?php Auth::guard(); if (!Auth::is('superadmin','hrd')) { header('Location: ?page=dashboard'); exit; } ?>

<div class="page-header">
  <h2><i class="fas fa-users"></i> Manajemen Karyawan & Akun</h2>
  <button class="btn btn-primary" onclick="openFormUser()"><i class="fas fa-user-plus"></i> Buat Akun</button>
</div>

<!-- Filter & Search -->
<div class="card mb-3">
  <div class="card-body">
    <div class="row-flex gap-3 flex-wrap align-items-end">
      <div class="form-group mb-0" style="flex:3;min-width:180px">
        <label>Cari Nama / NIP</label>
        <input id="kar-search" class="form-control" placeholder="Ketik nama atau NIP..." oninput="debounceLoad()">
      </div>
      <div class="form-group mb-0" style="flex:2;min-width:140px">
        <label>Unit</label>
        <select id="kar-unit" class="form-control" onchange="loadKaryawan()">
          <option value="">Semua Unit</option>
        </select>
      </div>
      <div class="form-group mb-0" style="min-width:130px">
        <label>Role</label>
        <select id="kar-role" class="form-control" onchange="loadKaryawan()">
          <option value="">Semua Role</option>
          <!-- diisi dinamis dari get_roles -->
        </select>
      </div>
      <div class="form-group mb-0" style="min-width:120px">
        <label>Status</label>
        <select id="kar-status" class="form-control" onchange="loadKaryawan()">
          <option value="">Semua</option>
          <option value="1" selected>Aktif</option>
          <option value="0">Nonaktif</option>
        </select>
      </div>
    </div>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr>
        <th>Nama & NIP</th><th>Unit</th><th>Role</th><th>No. HP</th><th>Status</th><th>Aksi</th>
      </tr></thead>
      <tbody id="kar-tbody"><tr><td colspan="6" class="text-center py-5"><div class="spinner-sm"></div></td></tr></tbody>
    </table>
    </div>
    <div id="kar-pagination" class="card-footer d-flex justify-between align-items-center"></div>
  </div>
</div>

<script>
let karPage = 1;
let debounceTimer;
let allUnits = [];
let allRoles = []; // dari DB enum

// Role color mapping — tambah role baru otomatis dapat warna default
const ROLE_COLORS = {
  karyawan  : '#DBEAFE:#1D4ED8',
  kanit     : '#DCFCE7:#166534',
  kabid     : '#EDE9FE:#5b21b6',
  direktur  : '#EEF2FF:#3730a3',
  hrd       : '#FEF3C7:#92400E',
  superadmin: '#FEE2E2:#991B1B',
};

function roleColor(role) {
  return (ROLE_COLORS[role] || '#F1F5F9:#475569').split(':');
}

async function initKaryawan() {
  // Fetch units dan roles secara paralel
  const [jUnits, jRoles] = await Promise.all([
    api('GET', '/app/laporan/units'),
    api('GET', '/sys/users/roles'),
  ]);

  // Populate unit filter
  allUnits = jUnits.data || [];
  const selUnit = document.getElementById('kar-unit');
  allUnits.forEach(u => {
    const o = document.createElement('option');
    o.value = u.id; o.textContent = u.nama;
    selUnit.appendChild(o);
  });

  // Populate role filter dari DB enum
  allRoles = jRoles.data || [];
  const selRole = document.getElementById('kar-role');
  allRoles.forEach(r => {
    const o = document.createElement('option');
    o.value = r.value; o.textContent = r.label;
    selRole.appendChild(o);
  });

  loadKaryawan();
}

function debounceLoad() { clearTimeout(debounceTimer); debounceTimer = setTimeout(loadKaryawan, 400); }

async function loadKaryawan() {
  const search = document.getElementById('kar-search').value;
  const unit   = document.getElementById('kar-unit').value;
  const role   = document.getElementById('kar-role').value;
  const status = document.getElementById('kar-status').value;
  let url = `/sys/users/index?page=${karPage}`;
  if (search) url += `&search=${encodeURIComponent(search)}`;
  if (unit)   url += `&unit_id=${unit}`;
  if (role)   url += `&role=${role}`;
  if (status !== '') url += `&is_active=${status}`;

  const j = await api('GET', url);
  const tbody = document.getElementById('kar-tbody');
  const data  = j.data?.data || [];
  const meta  = j.data || {};

  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-5">Tidak ada data</td></tr>';
    return;
  }

  tbody.innerHTML = data.map(u => {
    const [rbg, rfc] = roleColor(u.role);
    const roleLabel  = allRoles.find(r => r.value === u.role)?.label || u.role;
    const av = `<div style="width:38px;height:38px;border-radius:50%;background:var(--tema);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;flex-shrink:0">${u.nama.charAt(0).toUpperCase()}</div>`;
    return `<tr>
      <td><div class="d-flex align-items-center gap-2">${av}<div>
        <div style="font-weight:600">${u.nama}</div>
        <div style="font-size:11px;color:var(--text-muted)">${u.nip || u.email}</div>
      </div></div></td>
      <td>${u.nama_unit || '—'}</td>
      <td><span style="padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;background:${rbg};color:${rfc}">${roleLabel}</span></td>
      <td>${u.no_hp || '—'}</td>
      <td>
        <label class="toggle-switch" title="${u.is_active ? 'Aktif' : 'Nonaktif'}">
          <input type="checkbox" ${u.is_active ? 'checked' : ''} onchange="toggleAktif(${u.id}, this.checked)">
          <span class="toggle-track"></span>
        </label>
      </td>
      <td>
        <button class="btn btn-sm btn-outline" onclick="editUser(${u.id})" title="Edit"><i class="fas fa-edit"></i></button>
        <button class="btn btn-sm btn-outline" onclick="resetPassword(${u.id},'${u.nama.replace(/'/g,"\\'")}')"><i class="fas fa-key"></i></button>
        <button class="btn btn-sm btn-outline" onclick="kirimWAUser(${u.id},'${u.nama.replace(/'/g,"\\'")}')"><i class="fab fa-whatsapp" style="color:#25d366"></i></button>
      </td>
    </tr>`;
  }).join('');

  const pg = document.getElementById('kar-pagination');
  pg.innerHTML = `<span style="font-size:13px;color:var(--text-muted)">Halaman ${meta.current_page||1} dari ${meta.last_page||1} (${meta.total||0} data)</span>
    <div class="d-flex gap-2">
      ${karPage > 1 ? `<button class="btn btn-sm btn-outline" onclick="goPage(${karPage-1})">‹ Prev</button>` : ''}
      ${karPage < (meta.last_page||1) ? `<button class="btn btn-sm btn-outline" onclick="goPage(${karPage+1})">Next ›</button>` : ''}
    </div>`;
}

function goPage(p) { karPage = p; loadKaryawan(); }

// Build role <option> dari allRoles (dinamis)
function buildRoleOptions(selectedRole = '') {
  return allRoles.map(r =>
    `<option value="${r.value}" ${selectedRole === r.value ? 'selected' : ''}>${r.label}</option>`
  ).join('');
}

function openFormUser(u = null) {
  const unitOpts = allUnits.map(un =>
    `<option value="${un.id}" ${u?.unit_id == un.id ? 'selected' : ''}>${un.nama}</option>`
  ).join('');

  openModal(u ? 'Edit Akun Karyawan' : 'Buat Akun Karyawan', `
    <input type="hidden" id="u-id" value="${u?.id || ''}">
    <div class="form-group"><label>Nama Lengkap <span style="color:red">*</span></label>
      <input id="u-nama" class="form-control" value="${u?.nama || ''}" placeholder="Nama lengkap"></div>
    <div class="row-2">
      <div class="form-group"><label>NIP</label>
        <input id="u-nip" class="form-control" value="${u?.nip || ''}" placeholder="Nomor Induk Pegawai"></div>
      <div class="form-group"><label>No. HP (WhatsApp)</label>
        <input id="u-hp" class="form-control" value="${u?.no_hp || ''}" placeholder="08xxxxxxxxxx"></div>
    </div>
    <div class="form-group"><label>Email <span style="color:red">*</span></label>
      <input id="u-email" type="email" class="form-control" value="${u?.email || ''}" placeholder="email@rsemma.id"></div>
    ${!u ? `<div class="form-group"><label>Password <span style="color:red">*</span></label>
      <input id="u-pass" type="password" class="form-control" placeholder="Min. 8 karakter"></div>` : ''}
    <div class="row-2">
      <div class="form-group"><label>Unit / Departemen</label>
        <select id="u-unit" class="form-control"><option value="">— Pilih Unit —</option>${unitOpts}</select></div>
      <div class="form-group"><label>Role / Hak Akses <span style="color:red">*</span></label>
        <select id="u-role" class="form-control">
          ${buildRoleOptions(u?.role || 'karyawan')}
        </select></div>
    </div>
    <div class="row-2">
      <div class="form-group"><label>Jenis Kelamin</label>
        <select id="u-jk" class="form-control">
          <option value="">— Pilih —</option>
          <option value="Pria"   ${u?.jenis_kelamin === 'Pria'   ? 'selected' : ''}>Pria</option>
          <option value="Wanita" ${u?.jenis_kelamin === 'Wanita' ? 'selected' : ''}>Wanita</option>
        </select></div>
      <div class="form-group"><label>Status</label>
        <select id="u-active" class="form-control">
          <option value="1" ${(!u || u.is_active) ? 'selected' : ''}>Aktif</option>
          <option value="0" ${u && !u.is_active   ? 'selected' : ''}>Nonaktif</option>
        </select></div>
    </div>
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-primary flex-1" onclick="simpanUser()"><i class="fas fa-save"></i> Simpan</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);
}

async function editUser(id) {
  const j = await api('GET', `/sys/users/show?id=${id}`);
  if (j.status === 'success') openFormUser(j.data);
  else showToast('Gagal memuat data', 'error');
}

async function simpanUser() {
  const id    = document.getElementById('u-id').value;
  const nama  = document.getElementById('u-nama').value.trim();
  const email = document.getElementById('u-email').value.trim();
  const role  = document.getElementById('u-role').value;
  if (!nama || !email || !role) { showToast('Nama, email, dan role wajib', 'error'); return; }

  const payload = {
    nama, email, role,
    nip:           document.getElementById('u-nip').value.trim(),
    no_hp:         document.getElementById('u-hp').value.trim(),
    unit_id:       document.getElementById('u-unit').value || null,
    jenis_kelamin: document.getElementById('u-jk').value || null,
    is_active:     parseInt(document.getElementById('u-active').value),
  };

  let url;
  if (id) { payload.id = id; url = '/sys/users/update'; }
  else    { payload.password = document.getElementById('u-pass').value; url = '/sys/users/store'; }

  const j = await api('POST', url, payload);
  if (j.status === 'success') { showToast(j.message); closeModal(); loadKaryawan(); }
  else showToast(j.message, 'error');
}

async function toggleAktif(id, aktif) {
  const j = await api('POST', '/sys/users/toggle-active', { id, is_active: aktif ? 1 : 0 });
  if (j.status === 'success') showToast(aktif ? 'Akun diaktifkan' : 'Akun dinonaktifkan');
  else { showToast(j.message, 'error'); loadKaryawan(); }
}

function resetPassword(id, nama) {
  openModal(`Reset Password — ${nama}`, `
    <div class="form-group"><label>Password Baru</label>
      <input id="rp-pass" type="password" class="form-control" placeholder="Min. 8 karakter"></div>
    <div class="form-group"><label>Konfirmasi Password</label>
      <input id="rp-pass2" type="password" class="form-control"></div>
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-danger flex-1" onclick="doResetPass(${id})"><i class="fas fa-key"></i> Reset</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);
}

async function doResetPass(id) {
  const p1 = document.getElementById('rp-pass').value;
  const p2 = document.getElementById('rp-pass2').value;
  if (p1.length < 8) { showToast('Password minimal 8 karakter', 'error'); return; }
  if (p1 !== p2)     { showToast('Password tidak cocok', 'error'); return; }
  const j = await api('POST', '/sys/users/ganti-password', { id, password: p1, force: true });
  if (j.status === 'success') { showToast('Password berhasil direset'); closeModal(); }
  else showToast(j.message, 'error');
}

function kirimWAUser(id, nama) {
  openModal(`📱 Kirim WhatsApp — ${nama}`, `
    <div class="form-group"><label>Pesan</label>
      <textarea id="wa-pesan" class="form-control" rows="4" placeholder="Tulis pesan..."></textarea></div>
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-success flex-1" onclick="doKirimWA(${id})"><i class="fab fa-whatsapp"></i> Kirim WA</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);
}

async function doKirimWA(id) {
  const pesan = document.getElementById('wa-pesan').value.trim();
  if (!pesan) { showToast('Pesan wajib diisi', 'error'); return; }
  const j = await api('POST', '/sys/wa/kirim-manual', { user_id: id, pesan });
  if (j.status === 'success') { showToast('Pesan berhasil dikirim'); closeModal(); }
  else showToast(j.message, 'error');
}

initKaryawan();
</script>
<style>
.toggle-switch{position:relative;display:inline-block;width:40px;height:22px;cursor:pointer}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-track{position:absolute;inset:0;background:#CBD5E1;border-radius:22px;transition:.3s}
.toggle-track::before{content:'';position:absolute;width:16px;height:16px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.3s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.toggle-switch input:checked+.toggle-track{background:var(--tema)}
.toggle-switch input:checked+.toggle-track::before{transform:translateX(18px)}
</style>
