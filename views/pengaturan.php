<?php Auth::guard(); if (!Auth::is('superadmin','hrd')) { header('Location: ?page=dashboard'); exit; }
$isSuperadmin = Auth::is('superadmin'); ?>

<div class="page-header">
  <h2><i class="fas fa-cog"></i> Pengaturan Sistem</h2>
</div>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">

<!-- TABS -->
<div class="d-flex gap-0 mb-3" style="border-bottom:2px solid var(--border)">
  <button class="tab-btn active"  onclick="switchPengTab('umum')">     <i class="fas fa-sliders-h"></i> Umum</button>
  <?php if ($isSuperadmin): ?>
  <button class="tab-btn"         onclick="switchPengTab('lokasi')">   <i class="fas fa-map-marker-alt"></i> Lokasi Absensi</button>
  <?php endif; ?>
  <button class="tab-btn"         onclick="switchPengTab('whatsapp')"> <i class="fab fa-whatsapp"></i> WhatsApp</button>
  <button class="tab-btn"         onclick="switchPengTab('kabid')">    <i class="fas fa-user-shield"></i> Mapping Kabid</button>
  <?php if ($isSuperadmin): ?>
  <button class="tab-btn"         onclick="switchPengTab('tema')">     <i class="fas fa-palette"></i> Tema</button>
  <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════ TAB UMUM -->
<div id="ptab-umum" class="peng-tab">
<div class="card">
  <div class="card-header"><h3><i class="fas fa-sliders-h"></i> Pengaturan Umum</h3></div>
  <div class="card-body" id="form-umum">
    <div class="text-center py-3"><div class="spinner-sm"></div></div>
  </div>
</div>
</div>

<!-- ═══════════════════════════════════════ TAB LOKASI -->
<div id="ptab-lokasi" class="peng-tab" style="display:none">

  <!-- Toggle GPS & Face -->
  <div class="card mb-3">
    <div class="card-header"><h3><i class="fas fa-shield-alt"></i> Pengaturan Verifikasi Absensi</h3></div>
    <div class="card-body">
      <div class="row-2">
        <label class="toggle-card" id="card-gps-wajib">
          <div class="toggle-card-icon" style="background:#DBEAFE;color:#2563EB"><i class="fas fa-map-marker-alt"></i></div>
          <div class="toggle-card-body">
            <div class="toggle-card-title">Wajib GPS</div>
            <div class="toggle-card-desc">Karyawan harus berada dalam radius lokasi yang ditentukan</div>
          </div>
          <div class="toggle-switch" style="flex-shrink:0">
            <input type="checkbox" id="tog-gps-wajib" onchange="simpanToggle()">
            <span class="toggle-track"></span>
          </div>
        </label>
        <label class="toggle-card" id="card-face-wajib">
          <div class="toggle-card-icon" style="background:#F3E8FF;color:#7C3AED"><i class="fas fa-user-check"></i></div>
          <div class="toggle-card-body">
            <div class="toggle-card-title">Wajib Face Recognition</div>
            <div class="toggle-card-desc">Verifikasi wajah diwajibkan saat absensi</div>
          </div>
          <div class="toggle-switch" style="flex-shrink:0">
            <input type="checkbox" id="tog-face-wajib" onchange="simpanToggle()">
            <span class="toggle-track"></span>
          </div>
        </label>
        <label class="toggle-card" id="card-blink-wajib">
          <div class="toggle-card-icon" style="background:#FEF9C3;color:#92400E"><i class="fas fa-eye"></i></div>
          <div class="toggle-card-body">
            <div class="toggle-card-title">Wajib Kedip Mata (Liveness)</div>
            <div class="toggle-card-desc">Karyawan harus kedip mata saat absensi — mencegah spoofing via foto/video</div>
          </div>
          <div class="toggle-switch" style="flex-shrink:0">
            <input type="checkbox" id="tog-blink-wajib" onchange="simpanToggle()">
            <span class="toggle-track"></span>
          </div>
        </label>
      </div>
      <div id="toggle-saved" style="display:none;font-size:12px;color:#22c55e;margin-top:8px">✅ Tersimpan</div>
    </div>
  </div>

  <!-- Kiosk Absensi Mandiri -->
  <div class="card mb-3">
    <div class="card-header"><h3><i class="fas fa-tablet-alt"></i> Kiosk Absensi Mandiri</h3></div>
    <div class="card-body">
      <p class="text-muted" style="font-size:13px;margin-bottom:14px">
        Halaman kiosk bisa diakses di <code>?page=onsite</code> tanpa login.
        Akses dibatasi hanya dari IP yang terdaftar di bawah.
      </p>
      <div class="form-group">
        <label style="font-weight:600">Teks Berjalan Footer Kiosk</label>
        <input id="kiosk-footer" class="form-control" placeholder="Selamat datang di RS Emma Mojokerto..."
               style="font-size:13px">
        <small class="text-muted">Ditampilkan sebagai ticker berjalan di bagian bawah layar kiosk.</small>
      </div>
      <div class="form-group">
        <label style="font-weight:600">IP yang Diizinkan <small class="text-muted">(pisah koma)</small></label>
        <input id="kiosk-ip" class="form-control" placeholder="127.0.0.1, 192.168.1.50, 192.168.1.51"
               style="font-family:monospace;font-size:13px">
        <small class="text-muted">
          Kosongkan = tolak semua akses kiosk. Isi <code>*</code> untuk izinkan semua IP (tidak disarankan).<br>
          IP device kiosk akan ditampilkan saat mencoba akses halaman onsite sebelum di-whitelist.
        </small>
      </div>
      <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:10px 14px;font-size:12px;margin-bottom:14px">
        <b style="color:#1D4ED8">💡 Cara mendapatkan IP device kiosk:</b><br>
        Buka browser di device kiosk → akses <code><?= htmlspecialchars(($_SERVER['HTTP_HOST'] ?? '') . '/absensi/?page=onsite') ?></code>
        → muncul pesan error beserta IP → copy ke field di atas.
      </div>
      <div class="d-flex gap-2 align-items-center">
        <button class="btn btn-primary" onclick="simpanKiosk()"><i class="fas fa-save"></i> Simpan</button>
        <button class="btn btn-outline btn-sm" onclick="tambahIpSaya()">
          <i class="fas fa-plus"></i> Tambah IP Saya Sekarang
        </button>
        <span id="kiosk-saved" style="display:none;font-size:12px;color:#22c55e">✅ Tersimpan</span>
      </div>
    </div>
  </div>

  <!-- Daftar & Peta Lokasi -->
  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-map-marked-alt"></i> Titik Lokasi Absensi</h3>
      <button class="btn btn-primary btn-sm" onclick="openFormLokasi()">
        <i class="fas fa-plus"></i> Tambah Lokasi
      </button>
    </div>
    <div class="card-body p-0">
      <!-- Peta -->
      <div id="peta-lokasi" style="height:420px;width:100%;border-radius:0"></div>
      <!-- Tabel -->
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr>
            <th>Nama Lokasi</th><th>Koordinat</th><th>Radius</th><th>Keterangan</th><th>Status</th><th>Aksi</th>
          </tr></thead>
          <tbody id="lokasi-tbody">
            <tr><td colspan="6" class="text-center py-4"><div class="spinner-sm"></div></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════ TAB WA -->
<div id="ptab-whatsapp" class="peng-tab" style="display:none">

  <!-- Device Status Card -->
  <div class="card mb-3" id="wa-device-card">
    <div class="card-body" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
      <div style="width:48px;height:48px;background:#DCFCE7;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0">
        <i class="fab fa-whatsapp" style="color:#25d366"></i>
      </div>
      <div style="flex:1">
        <div style="font-weight:700;font-size:15px">Status Device Fonnte</div>
        <div id="wa-device-detail" style="font-size:13px;color:#64748b;margin-top:2px">Memuat...</div>
      </div>
      <div style="display:flex;gap:8px;align-items:center">
        <div id="wa-status-badge" class="wa-status off"><span class="wa-dot off"></span> Tidak Aktif</div>
        <button class="btn btn-outline btn-sm" onclick="cekDeviceStatus()" title="Refresh status">
          <i class="fas fa-sync-alt"></i>
        </button>
        <button id="btn-disconnect" class="btn btn-sm" onclick="disconnectDevice()"
          style="display:none;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA">
          <i class="fas fa-unlink"></i> Disconnect
        </button>
      </div>
    </div>
  </div>

  <!-- Config Card -->
  <div class="card mb-3">
    <div class="card-header"><h3><i class="fas fa-cog"></i> Konfigurasi Fonnte</h3></div>
    <div class="card-body">
      <div class="form-group"><label>API Token Fonnte <span style="color:red">*</span></label>
        <div class="d-flex gap-2">
          <input id="wa-token" type="password" class="form-control" placeholder="Masukkan token dari dashboard.fonnte.com">
          <button class="btn btn-outline" onclick="togglePassWA()" title="Tampilkan token"><i class="fas fa-eye"></i></button>
        </div>
        <small class="text-muted">Dapatkan token di <a href="https://dashboard.fonnte.com" target="_blank">dashboard.fonnte.com</a> → Device → Token</small>
      </div>
      <div class="form-group"><label>Nomor WA Device (opsional, untuk info saja)</label>
        <input id="wa-device-nomor" class="form-control" placeholder="08xxxxxxxxxx">
      </div>
      <div class="form-group">
        <label class="toggle-card" style="padding:12px 16px">
          <div class="toggle-card-icon" style="background:#DCFCE7;color:#16A34A"><i class="fab fa-whatsapp"></i></div>
          <div class="toggle-card-body">
            <div class="toggle-card-title">Aktifkan Integrasi WhatsApp</div>
            <div class="toggle-card-desc">Sistem akan mengirim notifikasi WA ke karyawan</div>
          </div>
          <div class="toggle-switch" style="flex-shrink:0">
            <input type="checkbox" id="wa-active">
            <span class="toggle-track"></span>
          </div>
        </label>
      </div>
      <div class="d-flex gap-2 mt-2">
        <button class="btn btn-primary" onclick="simpanWA()"><i class="fas fa-save"></i> Simpan</button>
        <button class="btn btn-outline" onclick="testWA()"><i class="fas fa-paper-plane"></i> Test Kirim WA</button>
        <button class="btn btn-outline" onclick="cekNomor()"><i class="fas fa-check-circle"></i> Cek Nomor WA</button>
      </div>
    </div>
  </div>

  <!-- Notifikasi Otomatis -->
  <div class="card mb-3">
    <div class="card-header"><h3><i class="fas fa-bell"></i> Notifikasi Otomatis</h3></div>
    <div class="card-body">
      <div class="row-2">
        <label class="d-flex align-items-center gap-2 p-3" style="border:1px solid var(--border);border-radius:8px;cursor:pointer">
          <input type="checkbox" id="wa-notif-terlambat">
          <div><b>Terlambat</b><br><small class="text-muted">Kirim WA saat karyawan terlambat masuk</small></div>
        </label>
        <label class="d-flex align-items-center gap-2 p-3" style="border:1px solid var(--border);border-radius:8px;cursor:pointer">
          <input type="checkbox" id="wa-notif-izin">
          <div><b>Izin/Cuti Disetujui</b><br><small class="text-muted">Notifikasi status persetujuan ke karyawan</small></div>
        </label>
        <label class="d-flex align-items-center gap-2 p-3" style="border:1px solid var(--border);border-radius:8px;cursor:pointer">
          <input type="checkbox" id="wa-notif-cuti">
          <div><b>Pengajuan Cuti Masuk</b><br><small class="text-muted">Notif ke HRD/Kanit saat ada pengajuan cuti</small></div>
        </label>
        <label class="d-flex align-items-center gap-2 p-3" style="border:1px solid var(--border);border-radius:8px;cursor:pointer">
          <input type="checkbox" id="wa-notif-lembur">
          <div><b>Lembur Disetujui</b><br><small class="text-muted">Konfirmasi persetujuan lembur ke karyawan</small></div>
        </label>
        <label class="d-flex align-items-center gap-2 p-3" style="border:1px solid var(--border);border-radius:8px;cursor:pointer">
          <input type="checkbox" id="wa-notif-tukar">
          <div><b>Tukar Jadwal</b><br><small class="text-muted">Notif ke karyawan saat ada permintaan/hasil tukar jadwal</small></div>
        </label>
        <label class="d-flex align-items-center gap-2 p-3" style="border:1px solid var(--border);border-radius:8px;cursor:pointer">
          <input type="checkbox" id="wa-notif-absen-missed">
          <div><b>Lupa Absen</b><br><small class="text-muted">Reminder ke karyawan yang belum absen masuk</small></div>
        </label>
      </div>
      <hr>
      <h4 style="font-size:13px;font-weight:700;margin-bottom:8px">Template Pesan Terlambat</h4>
      <textarea id="wa-pesan-terlambat" class="form-control" rows="3"
        placeholder="Halo {nama}, Anda tercatat terlambat pada {tanggal} pukul {jam}. Harap lebih tepat waktu. - RS Emma"></textarea>
      <small class="text-muted">Variabel: <code>{nama}</code>, <code>{tanggal}</code>, <code>{jam}</code>, <code>{unit}</code></small>
      <div class="mt-3">
        <button class="btn btn-primary" onclick="simpanWANotif()"><i class="fas fa-save"></i> Simpan Pengaturan Notifikasi</button>
      </div>
    </div>
  </div>
  <!-- Queue Monitor -->
  <div class="card mb-3">
    <div class="card-header d-flex justify-between align-items-center">
      <h3><i class="fas fa-list-ol"></i> Antrian WA</h3>
      <div class="d-flex gap-2">
        <button class="btn btn-outline btn-sm" onclick="loadQueueStatus()"><i class="fas fa-sync-alt"></i> Refresh</button>
        <button class="btn btn-sm" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE" onclick="processQueue()">
          <i class="fas fa-play"></i> Proses Manual
        </button>
        <button class="btn btn-sm" style="background:#FEF9C3;color:#854D0E;border:1px solid #FDE68A" onclick="retryFailed()">
          <i class="fas fa-redo"></i> Retry Gagal
        </button>
      </div>
    </div>
    <div class="card-body">
      <!-- Summary badges -->
      <div class="d-flex gap-3 mb-3 flex-wrap" id="queue-summary">
        <div class="queue-badge pending">⏳ Pending: <b id="q-pending">—</b></div>
        <div class="queue-badge sent">✅ Terkirim: <b id="q-sent">—</b></div>
        <div class="queue-badge failed">❌ Gagal: <b id="q-failed">—</b></div>
        <div class="queue-badge processing">🔄 Diproses: <b id="q-processing">—</b></div>
      </div>
      <!-- Cron info -->
      <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:10px 14px;font-size:12px;margin-bottom:12px">
        <b style="color:#166534">⚙️ Setup Cron (disarankan):</b>
        <code style="display:block;margin-top:4px;color:#166534;background:#DCFCE7;padding:4px 8px;border-radius:4px">
          * * * * * php /var/www/html/absensi/sys/wa/wa_queue_processor.php >> /var/log/wa_queue.log 2>&1
        </code>
        <span style="color:#4ADE80">Atau gunakan tombol "Proses Manual" di atas kalau tidak bisa akses crontab.</span>
      </div>
      <!-- Recent queue table -->
      <div style="overflow-x:auto">
        <table class="table table-sm" id="queue-table">
          <thead><tr>
            <th>#</th><th>Nomor</th><th>Pesan</th><th>Status</th><th>Modul</th><th>Waktu</th>
          </tr></thead>
          <tbody id="queue-tbody"><tr><td colspan="6" class="text-center text-muted">Klik Refresh untuk memuat</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════ TAB KABID -->
<div id="ptab-kabid" class="peng-tab" style="display:none">
<div class="card">
  <div class="card-header">
    <h3><i class="fas fa-user-shield"></i> Mapping Kabid ke Unit</h3>
  </div>
  <div class="card-body">
    <p style="font-size:13px;color:#64748b;margin-bottom:16px">
      Atur kabid mana yang bertanggung jawab atas unit mana. Satu unit hanya bisa memiliki satu kabid.
      Ketika kanit mengajukan tukar jadwal, yang menyetujui adalah kabid unit tersebut.
    </p>
    <div id="kabid-list-wrap">
      <div class="text-center py-3"><div class="spinner-sm"></div></div>
    </div>
  </div>
</div>
</div>

<!-- ═══════════════════════════════════════ TAB TEMA -->
<div id="ptab-tema" class="peng-tab" style="display:none">
<div class="card">
  <div class="card-header"><h3>Pilih Tema Tampilan</h3></div>
  <div class="card-body">
    <p class="text-muted mb-4">Pilih tema warna default untuk seluruh aplikasi.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px" id="tema-cards"></div>
    <div class="mt-4">
      <button class="btn btn-primary" onclick="simpanTemaGlobal()"><i class="fas fa-save"></i> Simpan Tema Default</button>
    </div>
  </div>
</div>
</div>

<style>
.tab-btn{padding:10px 20px;border:none;background:none;cursor:pointer;font-weight:500;font-size:13px;color:var(--text-muted);border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.tab-btn.active{color:var(--tema);border-color:var(--tema)}
.tema-card{border:2px solid var(--border);border-radius:12px;overflow:hidden;cursor:pointer;transition:all .2s}
.tema-card.active,.tema-card:hover{border-color:var(--tema);transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.1)}
.tema-preview{height:60px}
.tema-name{padding:8px;font-size:12px;font-weight:600;text-align:center}
/* toggle verifikasi card */
.toggle-card{display:flex;align-items:center;gap:14px;padding:16px;border:1.5px solid var(--border);border-radius:12px;cursor:pointer;transition:border-color .2s}
.toggle-card:hover{border-color:var(--tema)}
.toggle-card-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
.toggle-card-body{flex:1}
.toggle-card-title{font-weight:700;font-size:14px;margin-bottom:2px}
.toggle-card-desc{font-size:12px;color:var(--text-muted);line-height:1.4}
/* WA status */
.wa-status{display:flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600}
.queue-badge{padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600}
.queue-badge.pending{background:#FEF9C3;color:#854D0E}
.queue-badge.sent{background:#DCFCE7;color:#166534}
.queue-badge.failed{background:#FEE2E2;color:#DC2626}
.queue-badge.processing{background:#EFF6FF;color:#1D4ED8}
.wa-status.on{background:#DCFCE7;color:#166534}
.wa-status.off{background:#F1F5F9;color:#64748B}
.wa-dot{width:7px;height:7px;border-radius:50%;flex-shrink:0}
.wa-dot.on{background:#22c55e}
.wa-dot.off{background:#94A3B8}
/* toggle switch (reuse from karyawan) */
.toggle-switch{position:relative;display:inline-block;width:44px;height:24px;cursor:pointer}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-track{position:absolute;inset:0;background:#CBD5E1;border-radius:22px;transition:.3s}
.toggle-track::before{content:'';position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.3s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.toggle-switch input:checked+.toggle-track{background:var(--tema)}
.toggle-switch input:checked+.toggle-track::before{transform:translateX(20px)}
/* Leaflet circle popup */
.leaflet-popup-content b{color:#1D4ED8}
@media (max-width: 860px) {
  #pdf-template-grid + div { display: none; }
}
#pdf-template-grid::-webkit-scrollbar { width: 4px; }
#pdf-template-grid::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }
</style>

<!-- Leaflet JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<script>
const TABS = ['umum','lokasi','whatsapp','kabid','tema'];
const TEMA_LIST = [
  {kode:'biru',   label:'Biru',        grad:'linear-gradient(135deg,#2563EB,#06B6D4)'},
  {kode:'hijau',  label:'Hijau Medis', grad:'linear-gradient(135deg,#059669,#0D9488)'},
  {kode:'ungu',   label:'Ungu Elegan', grad:'linear-gradient(135deg,#7C3AED,#EC4899)'},
  {kode:'merah',  label:'Merah',       grad:'linear-gradient(135deg,#DC2626,#F97316)'},
  {kode:'oranye', label:'Oranye',      grad:'linear-gradient(135deg,#EA580C,#EAB308)'},
  {kode:'teal',   label:'Teal Modern', grad:'linear-gradient(135deg,#0D9488,#0EA5E9)'},
  {kode:'dark',   label:'Dark Mode',   grad:'linear-gradient(135deg,#4F46E5,#7C3AED)'},
  {kode:'pink',   label:'Pink Soft',   grad:'linear-gradient(135deg,#DB2777,#9333EA)'},
  {kode:'coklat', label:'Coklat',      grad:'linear-gradient(135deg,#92400E,#D97706)'},
  {kode:'cyan',   label:'Cyan Fresh',  grad:'linear-gradient(135deg,#0284C7,#0D9488)'},
];

let selectedTema = localStorage.getItem('tema') || 'biru';
let petaMap      = null;  // Leaflet map instance
let petaMarkers  = [];    // [{marker, circle}]
let editLokasiId = null;
let pickMode     = false; // sedang memilih titik di peta

// ── Tab switching ─────────────────────────────────
let waLoaded    = false;
let kabidLoaded = false;

function switchPengTab(name) {
  document.querySelectorAll('.tab-btn').forEach((b, i) => b.classList.toggle('active', TABS[i] === name));
  document.querySelectorAll('.peng-tab').forEach(t => t.style.display = 'none');
  document.getElementById('ptab-' + name).style.display = 'block';
  if (name === 'lokasi'    && !petaMap)      initPeta();
  if (name === 'whatsapp'  && !waLoaded)   { waLoaded = true; loadWA(); }
  if (name === 'kabid'     && !kabidLoaded){ kabidLoaded = true; loadKabidMapping(); }
}

// ══════════════════════════════════════════════════
//  TAB UMUM
// ══════════════════════════════════════════════════
async function loadUmum() {
  const j = await api('GET', '/sys/settings/index');
  const s = j.data || {};
  document.getElementById('form-umum').innerHTML =
    '<div class="form-group"><label>Nama Instansi</label>'
    +'<input id="s-nama" class="form-control" value="'+(s.nama_instansi||'')+'"></div>'

    // ── Absensi ──────────────────────────────────────
    +'<div style="margin:16px 0 8px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px">'
      +'<i class="fas fa-clock" style="margin-right:5px"></i>Pengaturan Absensi'
    +'</div>'
    +'<div class="row-2">'
      +'<div class="form-group"><label>Toleransi Terlambat <small class="text-muted">(menit)</small></label>'
        +'<input id="s-toleransi" type="number" class="form-control" value="'+(s.toleransi_telat_menit||15)+'" min="0" max="120"></div>'
      +'<div class="form-group"><label>Minimal Lembur <small class="text-muted">(menit)</small></label>'
        +'<input id="s-min-lembur" type="number" class="form-control" value="'+(s.min_lembur_menit||60)+'" min="0"></div>'
    +'</div>'

    // ── Cuti ─────────────────────────────────────────
    +'<div style="margin:16px 0 8px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px">'
      +'<i class="fas fa-umbrella-beach" style="margin-right:5px"></i>Pengaturan Cuti'
    +'</div>'
    +'<div class="row-2">'
      +'<div class="form-group"><label>Maks Cuti Tahunan <small class="text-muted">(hari)</small></label>'
        +'<input id="s-max-cuti" type="number" class="form-control" value="'+(s.max_cuti_tahunan||12)+'" min="0"></div>'
      +'<div class="form-group"><label>Cuti Melahirkan <small class="text-muted">(hari)</small></label>'
        +'<input id="s-max-melahirkan" type="number" class="form-control" value="'+(s.max_cuti_melahirkan||90)+'" min="0"></div>'
    +'</div>'
    +'<div style="margin:10px 0 6px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px">Durasi Cuti Khusus (hari)</div>'
    +'<div class="row-2">'
      +'<div class="form-group"><label>Menikah</label>'
        +'<input id="s-durasi-menikah" type="number" class="form-control" value="'+(s.durasi_menikah||3)+'" min="1"></div>'
      +'<div class="form-group"><label>Menikahkan Anak</label>'
        +'<input id="s-durasi-menikahkan-anak" type="number" class="form-control" value="'+(s.durasi_menikahkan_anak||2)+'" min="1"></div>'
    +'</div>'
    +'<div class="row-2">'
      +'<div class="form-group"><label>Khitanan Anak</label>'
        +'<input id="s-durasi-khitanan" type="number" class="form-control" value="'+(s.durasi_khitanan||2)+'" min="1"></div>'
      +'<div class="form-group"><label>Baptis Anak</label>'
        +'<input id="s-durasi-baptis" type="number" class="form-control" value="'+(s.durasi_baptis||2)+'" min="1"></div>'
    +'</div>'
    +'<div class="row-2">'
      +'<div class="form-group"><label>Keluarga Inti Meninggal</label>'
        +'<input id="s-durasi-kel-inti" type="number" class="form-control" value="'+(s.durasi_keluarga_inti_meninggal||2)+'" min="1"></div>'
      +'<div class="form-group"><label>Anggota Rumah Meninggal</label>'
        +'<input id="s-durasi-anggota-rumah" type="number" class="form-control" value="'+(s.durasi_anggota_rumah_meninggal||1)+'" min="1"></div>'
    +'</div>'
    +'<div class="form-group">'
      +'<label>Minimal H- Pengajuan Cuti <small class="text-muted">(hari sebelum tanggal mulai)</small></label>'
      +'<div style="display:flex;align-items:center;gap:8px;margin-top:4px">'
        +'<span style="font-size:13px;color:#0d9488;font-weight:600">H-</span>'
        +'<input id="s-min-cuti" type="number" class="form-control" value="'+(s.min_cuti_hari||0)+'" min="0" max="30"'
          +' style="width:80px;text-align:center;font-size:18px;font-weight:700;color:#0d9488">'
        +'<span style="font-size:13px;color:#374151">'
          +( (s.min_cuti_hari||0) === 0
            ? '<span style="color:#94a3b8">Tidak ada batasan minimal — karyawan bisa ajukan kapan saja</span>'
            : 'hari — karyawan wajib mengajukan minimal <b>'+(s.min_cuti_hari||0)+'</b> hari sebelum tanggal mulai'
          )
        +'</span>'
      +'</div>'
    +'</div>'

    // ── Tukar Jadwal ─────────────────────────────────
    +'<div style="margin:16px 0 8px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px">'
      +'<i class="fas fa-exchange-alt" style="margin-right:5px"></i>Pengaturan Tukar Jadwal'
    +'</div>'
    +'<div style="background:#EFF6FF;border:1.5px solid #BFDBFE;border-radius:12px;padding:14px 16px">'
      +'<div class="row-2" style="gap:20px">'
        +'<div class="form-group mb-0">'
          +'<label style="font-weight:600">Batas Minimal Pengajuan (H-)</label>'
          +'<div style="display:flex;align-items:center;gap:8px;margin-top:8px">'
            +'<span style="font-size:13px;color:#1D4ED8;font-weight:600;white-space:nowrap">Min</span>'
            +'<input id="s-min-tukar" type="number" class="form-control" value="'+(s.min_tukar_hari||1)+'" min="0" max="30"'
              +' style="width:80px;text-align:center;font-size:18px;font-weight:700;color:#1D4ED8"'
              +' oninput="updateTukarLabel()">'
            +'<span style="font-size:13px;color:#1D4ED8;font-weight:600;white-space:nowrap">hari sebelum jadwal</span>'
          +'</div>'
        +'</div>'
        +'<div class="form-group mb-0">'
          +'<label style="font-weight:600">Maks Pengajuan Tukar per Bulan</label>'
          +'<div style="display:flex;align-items:center;gap:8px;margin-top:8px">'
            +'<span style="font-size:13px;color:#7C3AED;font-weight:600;white-space:nowrap">Maks</span>'
            +'<input id="s-max-tukar" type="number" class="form-control" value="'+(s.max_tukar_bulan||2)+'" min="1" max="12"'
              +' style="width:80px;text-align:center;font-size:18px;font-weight:700;color:#7C3AED"'
              +' oninput="updateTukarLabel()">'
            +'<span style="font-size:13px;color:#7C3AED;font-weight:600;white-space:nowrap">pengajuan per bulan (pemohon)</span>'
          +'</div>'
        +'</div>'
      +'</div>'
      +'<div id="tukar-label" style="margin-top:12px;font-size:12px;color:#374151;line-height:1.8"></div>'
    +'</div>'

    // ── Kabid Tukar Jadwal ──────────────────────────────
    +'<div class="mt-3" style="background:#EDE9FE;border:1.5px solid #DDD6FE;border-radius:12px;padding:14px 16px">'
      +'<div style="font-size:13px;font-weight:700;color:#5b21b6;margin-bottom:12px">'
        +'<i class="fas fa-user-shield" style="margin-right:6px"></i>Tukar Jadwal Kabid'
      +'</div>'
      +'<div class="form-group mb-2">'
        +'<div style="display:flex;align-items:center;gap:10px">'
          +'<label class="switch" style="margin-bottom:0">'
            +'<input type="checkbox" id="s-allow-kabid-tukar" '+(s.allow_kabid_tukar==1?'checked':'')+' onchange="updateAllowKabidLabel()">'
            +'<span class="slider round"></span>'
          +'</label>'
          +'<span style="font-size:13px;color:#374151">Izinkan <b>Kabid</b> mengajukan tukar jadwal (di-approve HRD)</span>'
        +'</div>'
      +'</div>'
      +'<div id="allow-kabid-label" style="font-size:11px;color:#7c3aed;margin-top:4px;padding:0 2px"></div>'
    +'</div>'

    // ── Direktur Approval ───────────────────────────────
    +'<div class="mt-3" style="background:#EEF2FF;border:1.5px solid #C7D2FE;border-radius:12px;padding:14px 16px">'
      +'<div style="font-size:13px;font-weight:700;color:#3730a3;margin-bottom:12px">'
        +'<i class="fas fa-user-tie" style="margin-right:6px"></i>Persetujuan Direktur'
      +'</div>'
      +'<div class="form-group mb-2">'
        +'<div style="display:flex;align-items:center;gap:10px">'
          +'<label class="switch" style="margin-bottom:0">'
            +'<input type="checkbox" id="s-require-direktur" '+(s.require_direktur_approval==1?'checked':'')+' onchange="updateDirekturLabel()">'
            +'<span class="slider round"></span>'
          +'</label>'
          +'<span style="font-size:13px;color:#374151">Wajibkan persetujuan <b>Direktur</b> untuk pengajuan cuti/tukar jadwal Kabid</span>'
        +'</div>'
      +'</div>'
      +'<div id="direktur-label" style="font-size:11px;color:#4338ca;margin-top:4px;padding:0 2px"></div>'
    +'</div>'

    +'<div class="mt-3" style="background:#F5F3FF;border:1.5px solid #DDD6FE;border-radius:12px;padding:14px 16px">'
      +'<div class="form-group mb-0">'
        +'<label style="font-weight:600">Durasi Kerja Default (jam)</label>'
        +'<div style="display:flex;align-items:center;gap:8px;margin-top:8px">'
          +'<input id="s-durasi-default" type="number" class="form-control" value="'+(s.durasi_default_jam||8)+'" min="1" max="24"'
            +' style="width:80px;text-align:center;font-size:18px;font-weight:700;color:#7C3AED">'
          +'<span style="font-size:13px;color:#374151">jam — estimasi jam pulang untuk karyawan <b>tanpa jadwal</b> yang tidak absen pulang</span>'
        +'</div>'
      +'</div>'
    +'</div>'

    // ── Template PDF ──────────────────────────────────
    +'<div style="margin:16px 0 8px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px">'
      +'<i class="fas fa-file-pdf" style="margin-right:5px;color:#ef4444"></i>Template PDF Laporan'
    +'</div>'
    +'<div style="background:#FFF5F5;border:1.5px solid #FECACA;border-radius:12px;padding:14px 16px">'
      +'<div style="font-size:12px;color:#374151;margin-bottom:12px">Klik template untuk melihat preview tampilan PDF laporan.</div>'
      +'<input type="hidden" id="s-pdf-template" value="'+(s.pdf_template||1)+'">'
      +'<div style="display:grid;grid-template-columns:1fr 1.6fr;gap:16px;align-items:start">'
        +'<div id="pdf-template-grid" style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;max-height:460px;overflow-y:auto;padding-right:4px"></div>'
        +'<div id="pdf-preview-wrap" style="position:sticky;top:0;background:#f1f5f9;border-radius:10px;padding:14px;border:1px solid #e2e8f0">'
          +'<div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">'
            +'<i class="fas fa-eye" style="margin-right:4px"></i>Preview: <span id="pdf-preview-name">—</span>'
          +'</div>'
          +'<div id="pdf-preview-doc" style="background:#fff;border-radius:6px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.12);font-family:sans-serif;font-size:10px"></div>'
        +'</div>'
      +'</div>'
    +'</div>'

    +'<div class="mt-4">'
      +'<button class="btn btn-primary" onclick="simpanUmum()"><i class="fas fa-save"></i> Simpan Pengaturan</button>'
    +'</div>';

  updateTukarLabel();
  updateAllowKabidLabel();
  updateDirekturLabel();
  const initTpl = parseInt(s.pdf_template || 1);
  _renderPdfTemplates(initTpl);
  _renderPdfPreview(initTpl);
}

const PDF_TEMPLATES = [
  { id:1,  name:'Profesional Biru',   primary:'#1a73e8', secondary:'#EFF6FF', accent:'#0d47a1', header:'gradient', tableHead:'#1a73e8' },
  { id:2,  name:'Elegan Hijau',       primary:'#16a34a', secondary:'#F0FDF4', accent:'#14532d', header:'solid',    tableHead:'#16a34a' },
  { id:3,  name:'Formal Abu',         primary:'#475569', secondary:'#F8FAFC', accent:'#1e293b', header:'gradient', tableHead:'#334155' },
  { id:4,  name:'Minimalis Putih',    primary:'#0ea5e9', secondary:'#F0F9FF', accent:'#0369a1', header:'border',   tableHead:'#0ea5e9' },
  { id:5,  name:'Medis Teal',         primary:'#0d9488', secondary:'#F0FDFA', accent:'#134e4a', header:'gradient', tableHead:'#0d9488' },
  { id:6,  name:'Klasik Merah',       primary:'#dc2626', secondary:'#FFF5F5', accent:'#7f1d1d', header:'solid',    tableHead:'#dc2626' },
  { id:7,  name:'Modern Ungu',        primary:'#7c3aed', secondary:'#F5F3FF', accent:'#4c1d95', header:'gradient', tableHead:'#7c3aed' },
  { id:8,  name:'Tropis Oranye',      primary:'#ea580c', secondary:'#FFF7ED', accent:'#7c2d12', header:'solid',    tableHead:'#ea580c' },
  { id:9,  name:'Gelap Navy',         primary:'#1e3a5f', secondary:'#EFF6FF', accent:'#0f172a', header:'dark',     tableHead:'#1e3a5f' },
  { id:10, name:'Soft Rose',          primary:'#e11d48', secondary:'#FFF1F2', accent:'#881337', header:'gradient', tableHead:'#e11d48' },
];

function _renderPdfTemplates(selected) {
  const grid = document.getElementById('pdf-template-grid');
  if (!grid) return;
  grid.innerHTML = PDF_TEMPLATES.map(t => {
    const isActive = t.id === selected;
    return `<div id="tpl-card-${t.id}" style="
        border:${isActive ? '2.5px solid '+t.primary : '1.5px solid #e2e8f0'};
        border-radius:10px;overflow:hidden;
        box-shadow:${isActive ? '0 0 0 3px '+t.primary+'33' : '0 1px 3px rgba(0,0,0,.08)'};
        transition:all .2s;background:#fff;
      ">
      <!-- Mini thumbnail — klik = pilih -->
      <div onclick="selectPdfTemplate(${t.id})" style="cursor:pointer">
        <div style="background:${t.header==='dark'?'#0f172a':t.primary};padding:7px 8px">
          <div style="background:${t.header==='dark'?'#fff':'rgba(255,255,255,.9)'};border-radius:2px;height:5px;width:70%;margin-bottom:3px"></div>
          <div style="background:rgba(255,255,255,.5);border-radius:2px;height:3px;width:45%"></div>
        </div>
        <div style="padding:6px 8px;background:${t.secondary}">
          <div style="display:flex;gap:3px;margin-bottom:4px">
            ${[1,2,3].map(i=>`<div style="flex:1;background:${t.primary}22;border-radius:2px;height:12px"></div>`).join('')}
          </div>
          <div style="background:${t.tableHead};border-radius:2px 2px 0 0;height:7px;margin-bottom:1px"></div>
          ${[1,2,3].map(i=>`<div style="background:${i%2===0?t.secondary:'#fff'};height:6px;margin-bottom:1px;border-radius:1px"></div>`).join('')}
          <div style="margin-top:4px;background:${t.primary}22;border:1px solid ${t.primary}44;border-radius:3px;height:10px"></div>
        </div>
      </div>
      <!-- Footer card -->
      <div style="padding:6px 8px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:4px">
        <span onclick="selectPdfTemplate(${t.id})" style="font-size:10px;font-weight:700;color:${isActive?t.primary:'#374151'};cursor:pointer;flex:1">
          ${isActive ? `<i class="fas fa-check-circle" style="color:${t.primary};margin-right:3px"></i>` : ''}${t.name}
        </span>
        <button onclick="previewPdfTemplate(${t.id})"
          style="background:${t.primary}15;color:${t.primary};border:1px solid ${t.primary}44;border-radius:5px;padding:2px 7px;font-size:10px;cursor:pointer;white-space:nowrap;font-weight:600">
          <i class="fas fa-eye"></i>
        </button>
      </div>
    </div>`;
  }).join('');
}

function selectPdfTemplate(id) {
  document.getElementById('s-pdf-template').value = id;
  _renderPdfTemplates(id);
  _renderPdfPreview(id);
}

function previewPdfTemplate(id) {
  // Alias untuk selectPdfTemplate — scroll ke preview setelah pilih
  selectPdfTemplate(id);
  const el = document.getElementById('pdf-preview-wrap');
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function _renderPdfPreview(id) {
  const t = PDF_TEMPLATES.find(x => x.id === id);
  if (!t) return;
  const nameEl = document.getElementById('pdf-preview-name');
  const docEl  = document.getElementById('pdf-preview-doc');
  if (!nameEl || !docEl) return;
  nameEl.textContent = t.name;

  const p=t.primary, sec=t.secondary, acc=t.accent, br=t.border, sbd=t.border, th=t.tableHead;

  const css = `
    <style>
    .pv *{margin:0;padding:0;box-sizing:border-box}
    .pv{font-family:sans-serif;font-size:9px;color:#1e293b;background:#fff;padding:12px 14px}
    .pv .doc-header{display:table;width:100%;padding-bottom:10px;margin-bottom:14px;border-bottom:1px solid #e2e8f0}
    .pv .dh-left{display:table-cell;vertical-align:top;width:70%}
    .pv .dh-right{display:table-cell;text-align:right;vertical-align:top}
    .pv .rs-name{font-size:14px;font-weight:bold;color:#334155}
    .pv .rs-sub{font-size:8.5px;color:#64748b;margin-top:2px}
    .pv .doc-type{font-size:10px;font-weight:bold;color:#334155;letter-spacing:.5px}
    .pv .pill-wrap{margin-top:6px}
    .pv .periode-pill{display:inline;font-size:8.5px;font-weight:bold;color:${p};background:${sec};padding:3px 10px;border-radius:4px;border:1px solid ${br}}
    .pv .emp-card{width:100%;margin-bottom:12px;border:1px solid #e2e8f0;border-radius:6px;overflow:hidden}
    .pv .emp-card-title{background:${p};color:#fff;font-size:8px;font-weight:bold;padding:6px 12px;text-transform:uppercase}
    .pv .emp-table{width:100%;border-collapse:collapse;background:#fff}
    .pv .emp-table td{padding:9px 12px;border-right:1px solid #f1f5f9;vertical-align:top}
    .pv .ef-lbl{font-size:7px;color:#94a3b8;text-transform:uppercase;margin-bottom:3px;font-weight:bold}
    .pv .ef-val{font-size:10px;font-weight:bold;color:#1e293b}
    .pv .tol-note{font-size:8px;color:#64748b;margin-bottom:12px;padding:0 2px;line-height:1.5}
    .pv .tol-note span{color:${p};font-weight:bold}
    .pv table.dt{width:100%;border-collapse:collapse;margin-bottom:14px}
    .pv table.dt thead tr{background:${th}}
    .pv table.dt thead th{color:#fff;padding:8px 9px;font-size:8.5px;font-weight:bold;text-align:center;border:none}
    .pv table.dt thead th.tl{text-align:left}
    .pv table.dt tbody td{padding:8px 9px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:8.5px}
    .pv table.dt tbody tr:nth-child(even){background:#fafafa}
    .pv .sum-box{border:1px solid #e2e8f0;border-radius:6px;overflow:hidden;margin-top:10px}
    .pv .sum-title{background:${p};color:#fff;font-size:8px;font-weight:bold;padding:6px 12px;text-transform:uppercase}
    .pv .sum-grid{width:100%;border-collapse:collapse}
    .pv .sum-cell{text-align:center;padding:12px 5px;border-right:1px solid #f1f5f9;width:20%}
    .pv .sum-num{font-size:18px;font-weight:bold;margin-bottom:3px}
    .pv .sum-lbl{font-size:7.5px;color:#64748b;font-weight:bold}
    .pv .sum-note{font-size:7.5px;color:#94a3b8;margin-top:2px}
    .pv .doc-footer{display:table;width:100%;margin-top:14px;padding-top:8px;border-top:1px solid #f1f5f9}
    .pv .df-left{display:table-cell;font-size:7.5px;color:#94a3b8}
    .pv .df-right{display:table-cell;text-align:right;font-size:7.5px;color:#94a3b8}
    </style>`;

  // Sample rows identik dengan format di PHP
  const sampleRows = [
    {tgl:'01 Mar 2026',hari:'Min',shift:'Pagi',jam:'07:00–14:00',masuk:'07:05',pulang:'14:10',
     st:'Hadir',stBg:'#DCFCE7',stFc:'#166534',telat:'—',ket:''},
    {tgl:'02 Mar 2026',hari:'Sen',shift:'Siang',jam:'14:00–21:00',masuk:'14:22',pulang:'21:05',
     st:'Terlambat',stBg:'#FEF3C7',stFc:'#92400E',telat:'7 m',ket:'Terlambat 7m (setelah toleransi 15m)'},
    {tgl:'03 Mar 2026',hari:'Sel',shift:'Pagi',jam:'07:00–14:00',masuk:'07:00',pulang:'—',
     st:'Tidak Absen Pulang',stBg:'#FFEDD5',stFc:'#C2410C',telat:'—',ket:'Tidak absen pulang'},
    {tgl:'04 Mar 2026',hari:'Rab',shift:'—',jam:'',masuk:'—',pulang:'—',
     st:'Absen',stBg:'#FEE2E2',stFc:'#991B1B',telat:'—',ket:''},
    {tgl:'05 Mar 2026',hari:'Kam',shift:'Malam',jam:'21:00–07:00',masuk:'21:00',pulang:'07:05',
     st:'Hadir',stBg:'#DCFCE7',stFc:'#166534',telat:'—',ket:''},
  ];

  const rowsHtml = sampleRows.map(r => `
    <tr>
      <td><b>${r.tgl}</b><br><span style="color:#64748b;font-size:7px">${r.hari}</span></td>
      <td>${r.shift && r.shift!=='—' ? `<b>${r.shift}</b><br><span style="font-size:7px;color:#64748b">${r.jam}</span>` : '—'}</td>
      <td style="text-align:center;font-weight:600">${r.masuk}</td>
      <td style="text-align:center">${r.pulang}</td>
      <td style="text-align:center">
        <span style="background:${r.stBg};color:${r.stFc};padding:2px 5px;border-radius:8px;font-size:7.5px;font-weight:700;white-space:nowrap">${r.st}</span>
      </td>
      <td style="text-align:center;color:${r.telat!=='—'?'#92400E':'#94a3b8'};font-weight:${r.telat!=='—'?700:400}">${r.telat}</td>
      <td style="font-size:7.5px;color:#64748b;font-style:italic">${r.ket}</td>
    </tr>`).join('');

  // HTML identik dengan struktur PHP — sama persis kelas dan urutan elemen
  docEl.innerHTML = css + `
  <div class="pv">
    <div class="doc-header">
      <div class="dh-left">
        <div class="rs-name">RS Emma Kota Mojokerto</div>
        <div class="rs-sub">Laporan Kehadiran Karyawan &mdash; Unit: Perawat IGD</div>
        <div class="pill-wrap"><span class="periode-pill">Maret 2026</span></div>
      </div>
      <div class="dh-right">
        <div class="doc-type">LAPORAN ABSENSI</div>
        <div class="rs-sub" style="margin-top:3px">01 Mar 2026 s/d 31 Mar 2026</div>
      </div>
    </div>

    <div class="emp-card">
      <div class="emp-card-title">Data Karyawan</div>
      <table class="emp-table">
        <tr>
          <td style="width:35%"><div class="ef-lbl">Nama Lengkap</div><div class="ef-val">Windi Yanuarti, S.Kep</div></td>
          <td style="width:15%"><div class="ef-lbl">NIP</div><div class="ef-val">030218</div></td>
          <td style="width:30%"><div class="ef-lbl">Unit / Departemen</div><div class="ef-val">Perawat IGD</div></td>
          <td style="width:20%;border-right:none"><div class="ef-lbl">Toleransi Telat</div><div class="ef-val">15 menit</div></td>
        </tr>
      </table>
    </div>

    <div class="tol-note">
      Catatan: Keterlambatan dihitung setelah toleransi 15 menit. Contoh: masuk pukul 07:20 dengan jadwal 07:00 = <span>terlambat 5 menit</span> (setelah dikurangi toleransi).
    </div>

    <table class="dt">
      <thead>
        <tr>
          <th class="tl" style="width:15%">Tanggal</th>
          <th class="tl" style="width:17%">Shift / Jadwal</th>
          <th style="width:11%">Jam Masuk</th>
          <th style="width:11%">Jam Pulang</th>
          <th style="width:14%">Status</th>
          <th style="width:9%">Telat</th>
          <th class="tl">Keterangan</th>
        </tr>
      </thead>
      <tbody>${rowsHtml}</tbody>
    </table>

    <div class="sum-box">
      <div class="sum-title">Ringkasan Kehadiran &mdash; Maret 2026</div>
      <table class="sum-grid"><tr>
        <td class="sum-cell"><div class="sum-num" style="color:#22c55e">4</div><div class="sum-lbl">Hari Hadir</div></td>
        <td class="sum-cell"><div class="sum-num" style="color:#f59e0b">1</div><div class="sum-lbl">Terlambat</div><div class="sum-note">Total: 7m</div></td>
        <td class="sum-cell"><div class="sum-num" style="color:#ef4444">1</div><div class="sum-lbl">Hari Absen</div></td>
        <td class="sum-cell"><div class="sum-num" style="color:#f97316">1</div><div class="sum-lbl">Tidak Absen Pulang</div></td>
        <td class="sum-cell" style="border-right:none"><div class="sum-num" style="color:#6366f1">4</div><div class="sum-lbl">Total Hari Tercatat</div></td>
      </tr></table>
    </div>

    <div class="doc-footer">
      <div class="df-left">Dokumen digenerate otomatis oleh Sistem Absensi RS Emma</div>
      <div class="df-right">Dicetak: ${new Date().toLocaleDateString('id-ID')}</div>
    </div>
  </div>`;
}
function updateTukarLabel() {
  const min = parseInt(document.getElementById('s-min-tukar')?.value || 1);
  const max = parseInt(document.getElementById('s-max-tukar')?.value || 2);
  const el  = document.getElementById('tukar-label');
  if (!el) return;

  const tglMin = new Date(); tglMin.setDate(tglMin.getDate() + min);
  const fmt = d => d.toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'});

  let html = '';
  if (min === 0) {
    html += '<div style="color:#DC2626"><i class="fas fa-exclamation-triangle" style="margin-right:4px"></i>'
      + 'H-0 berarti karyawan boleh mengajukan tukar di hari yang sama. <b>Tidak disarankan.</b></div>';
  } else {
    html += '<div><i class="fas fa-arrow-right" style="color:#1D4ED8;margin-right:4px"></i>'
      + 'Minimal: Pengajuan hari ini hanya berlaku untuk jadwal <b>' + fmt(tglMin) + '</b> ke atas.</div>';
  }
  html += '<div style="margin-top:4px"><i class="fas fa-check-circle" style="color:#7C3AED;margin-right:4px"></i>'
    + 'Maksimal: Pemohon hanya bisa memiliki <b>' + max + ' tukar jadwal yang disetujui per bulan</b>. '
    + 'Berlaku untuk bulan ini, bulan depan, dan seterusnya.</div>';

  el.innerHTML = html;
}

async function simpanUmum() {
  const j = await api('POST', '/sys/settings/update', {
    nama_instansi:       document.getElementById('s-nama').value,
    toleransi_telat_menit: parseInt(document.getElementById('s-toleransi').value),
    min_lembur_menit:    parseInt(document.getElementById('s-min-lembur').value),
    max_cuti_tahunan:    parseInt(document.getElementById('s-max-cuti').value),
    max_cuti_melahirkan: parseInt(document.getElementById('s-max-melahirkan').value),
    min_tukar_hari:      parseInt(document.getElementById('s-min-tukar').value),
    max_tukar_bulan:     parseInt(document.getElementById('s-max-tukar').value),
    min_cuti_hari:              parseInt(document.getElementById('s-min-cuti')?.value || 0),
    durasi_melahirkan:          parseInt(document.getElementById('s-max-melahirkan')?.value || 90),
    durasi_menikah:             parseInt(document.getElementById('s-durasi-menikah')?.value || 3),
    durasi_menikahkan_anak:     parseInt(document.getElementById('s-durasi-menikahkan-anak')?.value || 2),
    durasi_khitanan:            parseInt(document.getElementById('s-durasi-khitanan')?.value || 2),
    durasi_baptis:              parseInt(document.getElementById('s-durasi-baptis')?.value || 2),
    durasi_keluarga_inti_meninggal: parseInt(document.getElementById('s-durasi-kel-inti')?.value || 2),
    durasi_anggota_rumah_meninggal: parseInt(document.getElementById('s-durasi-anggota-rumah')?.value || 1),
    allow_kabid_tukar:          document.getElementById('s-allow-kabid-tukar')?.checked ? 1 : 0,
    require_direktur_approval:  document.getElementById('s-require-direktur')?.checked  ? 1 : 0,
    durasi_default_jam:  parseInt(document.getElementById('s-durasi-default')?.value || 8),
    pdf_template:        parseInt(document.getElementById('s-pdf-template')?.value   || 1),
  });
  if (j.status === 'success') showToast('Pengaturan disimpan');
  else showToast(j.message, 'error');
}

// ══════════════════════════════════════════════════
//  TAB LOKASI — Toggle GPS/Face
// ══════════════════════════════════════════════════
async function loadLokasiSettings() {
  const j = await api('GET', '/sys/settings/index');
  const s = j.data || {};
  document.getElementById('tog-gps-wajib').checked   = !!s.gps_wajib;
  document.getElementById('tog-face-wajib').checked  = !!s.face_wajib;
  document.getElementById('tog-blink-wajib').checked = !!s.blink_wajib;
  // Kiosk IP — default 127.0.0.1 kalau kosong
  document.getElementById('kiosk-ip').value = s.kiosk_ip_whitelist || '127.0.0.1';
  document.getElementById('kiosk-footer').value = s.kiosk_footer_text || '';
}

let saveToggleTimer;
function simpanToggle() {
  clearTimeout(saveToggleTimer);
  saveToggleTimer = setTimeout(async () => {
    const j = await api('POST', '/sys/settings/update', {
      gps_wajib:   document.getElementById('tog-gps-wajib').checked   ? 1 : 0,
      face_wajib:  document.getElementById('tog-face-wajib').checked  ? 1 : 0,
      blink_wajib: document.getElementById('tog-blink-wajib').checked ? 1 : 0,
    });
    if (j.status === 'success') {
      const el = document.getElementById('toggle-saved');
      el.style.display = 'block';
      setTimeout(() => el.style.display = 'none', 2000);
    }
  }, 500);
}

// ══════════════════════════════════════════════════
//  TAB LOKASI — Peta Leaflet
// ══════════════════════════════════════════════════
function initPeta() {
  // Default center: Mojokerto
  petaMap = L.map('peta-lokasi').setView([-7.4797, 112.4376], 15);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(petaMap);

  // Klik peta → mode pick titik
  petaMap.on('click', function(e) {
    if (!pickMode) return;
    document.getElementById('lok-lat').value = e.latlng.lat.toFixed(7);
    document.getElementById('lok-lng').value = e.latlng.lng.toFixed(7);
    updatePreviewCircle(e.latlng.lat, e.latlng.lng);
    setPickMode(false);
    showToast('Titik dipilih! Sesuaikan radius lalu simpan.', 'info');
  });

  loadLokasi();
  loadLokasiSettings();
}

let previewMarker = null;
let previewCircle = null;

function updatePreviewCircle(lat, lng) {
  const radius = parseInt(document.getElementById('lok-radius')?.value || 100);
  if (previewMarker) petaMap.removeLayer(previewMarker);
  if (previewCircle) petaMap.removeLayer(previewCircle);
  previewMarker = L.marker([lat, lng], {
    icon: L.divIcon({
      html: '<div style="background:var(--tema,#3B82F6);width:14px;height:14px;border-radius:50%;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3)"></div>',
      iconSize: [14,14], iconAnchor: [7,7]
    })
  }).addTo(petaMap);
  previewCircle = L.circle([lat, lng], {
    radius: radius, color: '#3B82F6', fillColor: '#3B82F6', fillOpacity: 0.12, weight: 2
  }).addTo(petaMap);
  petaMap.setView([lat, lng], 17);
}

function setPickMode(on) {
  pickMode = on;
  petaMap.getContainer().style.cursor = on ? 'crosshair' : '';
  const btn = document.getElementById('btn-pick-map');
  if (btn) {
    btn.style.background = on ? '#3B82F6' : '';
    btn.style.color      = on ? '#fff' : '';
    btn.textContent      = on ? '🎯 Klik di peta...' : '📍 Pilih di Peta';
  }
}

async function loadLokasi() {
  const j = await api('GET', '/sys/settings/lokasi');
  const list = j.data || [];
  renderLokasiTable(list);
  renderLokasiMarkers(list);
}

function renderLokasiTable(list) {
  const tbody = document.getElementById('lokasi-tbody');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Belum ada lokasi — klik "+ Tambah Lokasi"</td></tr>';
    return;
  }
  tbody.innerHTML = list.map(l => `<tr>
    <td><b>${l.nama}</b></td>
    <td style="font-size:12px;color:var(--text-muted)">${parseFloat(l.lat).toFixed(5)}, ${parseFloat(l.lng).toFixed(5)}</td>
    <td><span style="background:#DBEAFE;color:#1D4ED8;padding:2px 8px;border-radius:20px;font-size:12px">${l.radius_meter}m</span></td>
    <td style="font-size:12px">${l.keterangan||'—'}</td>
    <td>
      <label class="toggle-switch">
        <input type="checkbox" ${l.is_active?'checked':''} onchange="toggleLokasi(${l.id},this.checked)">
        <span class="toggle-track"></span>
      </label>
    </td>
    <td>
      <button class="btn btn-sm btn-outline" onclick="focusLokasi(${l.lat},${l.lng})" title="Lihat di peta"><i class="fas fa-crosshairs"></i></button>
      <button class="btn btn-sm btn-outline" onclick="openFormLokasi(${JSON.stringify(l).replace(/"/g,'&quot;')})" title="Edit"><i class="fas fa-edit"></i></button>
      <button class="btn btn-sm btn-outline" onclick="hapusLokasi(${l.id},'${l.nama}')" title="Hapus"><i class="fas fa-trash" style="color:#ef4444"></i></button>
    </td>
  </tr>`).join('');
}

function renderLokasiMarkers(list) {
  petaMarkers.forEach(m => { petaMap.removeLayer(m.marker); petaMap.removeLayer(m.circle); });
  petaMarkers = [];

  list.forEach((l, idx) => {
    const colors = ['#3B82F6','#10B981','#8B5CF6','#F59E0B','#EF4444','#06B6D4'];
    const c = colors[idx % colors.length];

    const marker = L.marker([l.lat, l.lng], {
      icon: L.divIcon({
        html: `<div style="background:${c};color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3)">${idx+1}</div>`,
        iconSize: [28,28], iconAnchor: [14,14]
      })
    }).addTo(petaMap).bindPopup(`<b>${l.nama}</b><br>Radius: ${l.radius_meter}m<br><small>${l.keterangan||''}</small>`);

    const circle = L.circle([l.lat, l.lng], {
      radius: l.radius_meter, color: c, fillColor: c, fillOpacity: 0.12, weight: 2
    }).addTo(petaMap);

    petaMarkers.push({marker, circle});
  });

  if (list.length) {
    const bounds = L.latLngBounds(list.map(l => [l.lat, l.lng]));
    petaMap.fitBounds(bounds.pad(0.3));
  }
}

function focusLokasi(lat, lng) {
  petaMap.setView([lat, lng], 18);
  // scroll to peta
  document.getElementById('peta-lokasi').scrollIntoView({behavior:'smooth'});
}

// ── Form Tambah/Edit Lokasi ─────────────────────
function openFormLokasi(lokasi = null) {
  editLokasiId = lokasi?.id || null;
  const lat = lokasi?.lat || '';
  const lng = lokasi?.lng || '';

  openModal(editLokasiId ? '✏️ Edit Lokasi Absensi' : '📍 Tambah Lokasi Absensi', `
    <div class="form-group">
      <label>Nama Lokasi <span style="color:red">*</span></label>
      <input id="lok-nama" class="form-control" placeholder="Contoh: Gedung Utama RS Emma, Poliklinik, IGD..." value="${lokasi?.nama||''}">
    </div>
    <!-- Search box -->
    <div class="form-group">
      <label>🔍 Cari Lokasi</label>
      <div style="position:relative">
        <div class="d-flex gap-2">
          <input id="lok-search" class="form-control" placeholder="Ketik nama tempat, alamat, RS, dll..." oninput="debounceSearch()" autocomplete="off">
          <button class="btn btn-outline" onclick="cariLokasi()" title="Cari"><i class="fas fa-search"></i></button>
        </div>
        <div id="lok-search-results" style="display:none;position:absolute;top:100%;left:0;right:0;background:var(--card-bg);border:1px solid var(--border);border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.15);z-index:9999;max-height:220px;overflow-y:auto;margin-top:4px"></div>
      </div>
    </div>
    <!-- Paste Google Maps link -->
    <div class="form-group">
      <label>📎 Atau Paste Link Google Maps</label>
      <div class="d-flex gap-2">
        <input id="lok-gmaps" class="form-control" placeholder="https://maps.google.com/... atau https://goo.gl/maps/...">
        <button class="btn btn-outline" onclick="parseGmapsLink()" style="white-space:nowrap"><i class="fas fa-map-pin"></i> Extract</button>
      </div>
      <small class="text-muted">Buka Google Maps → cari lokasi → klik kanan → "Salin koordinat" atau share link</small>
    </div>
    <div class="row-2">
      <div class="form-group">
        <label>Latitude <span style="color:red">*</span></label>
        <input id="lok-lat" class="form-control" placeholder="-7.4797000" value="${lat}" oninput="onKoordInput()">
      </div>
      <div class="form-group">
        <label>Longitude <span style="color:red">*</span></label>
        <input id="lok-lng" class="form-control" placeholder="112.4376000" value="${lng}" oninput="onKoordInput()">
      </div>
    </div>
    <div class="form-group">
      <label>Radius (meter) — area yang diizinkan untuk absensi</label>
      <div class="d-flex align-items-center gap-2">
        <input id="lok-radius" type="range" min="30" max="1000" step="10" value="${lokasi?.radius_meter||100}"
          oninput="document.getElementById('lok-radius-val').textContent=this.value+'m'; onKoordInput()"
          style="flex:1">
        <span id="lok-radius-val" style="font-weight:700;color:var(--tema);min-width:50px">${lokasi?.radius_meter||100}m</span>
      </div>
    </div>
    <div class="form-group">
      <label>Keterangan <small class="text-muted">(opsional)</small></label>
      <input id="lok-ket" class="form-control" placeholder="Contoh: Pintu masuk utama" value="${lokasi?.keterangan||''}">
    </div>
    <div style="background:var(--bg);border-radius:8px;padding:10px 12px;margin-bottom:12px;font-size:12px;color:var(--text-muted)">
      <i class="fas fa-lightbulb" style="color:#F59E0B"></i>
      <b>Tips:</b> Cari via kotak pencarian di atas, atau klik langsung di peta (tutup modal → klik 📍 Pilih di Peta).
    </div>
    <div class="d-flex gap-2 mt-3">
      <button class="btn btn-primary flex-1" onclick="simpanLokasi()"><i class="fas fa-save"></i> Simpan</button>
      <button class="btn btn-outline" onclick="closeModal()">Batal</button>
    </div>`);

  // Preview di peta kalau koordinat sudah ada
  if (lat && lng) setTimeout(() => updatePreviewCircle(parseFloat(lat), parseFloat(lng)), 100);
}

function onKoordInput() {
  const lat = parseFloat(document.getElementById('lok-lat')?.value);
  const lng = parseFloat(document.getElementById('lok-lng')?.value);
  if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
    updatePreviewCircle(lat, lng);
  }
}

// ══════════════════════════════════════════════════
//  SEARCH LOKASI — Nominatim + Google Maps paste
// ══════════════════════════════════════════════════
let searchTimer;
function debounceSearch() {
  clearTimeout(searchTimer);
  const q = document.getElementById('lok-search').value.trim();
  if (q.length < 2) { document.getElementById('lok-search-results').style.display='none'; return; }
  searchTimer = setTimeout(cariLokasi, 500);
}

async function cariLokasi() {
  const q = document.getElementById('lok-search').value.trim();
  if (!q) return;
  const resEl = document.getElementById('lok-search-results');
  resEl.style.display = 'block';
  resEl.innerHTML = '<div style="padding:10px 14px;font-size:13px;color:var(--text-muted)"><i class="fas fa-circle-notch fa-spin"></i> Mencari...</div>';

  // Coba beberapa strategi pencarian
  const queries = [
    q + ' Mojokerto Indonesia',
    q + ' Jawa Timur Indonesia',
    q + ' Indonesia',
    q,
  ];

  let results = [];
  for (const query of queries) {
    try {
      const resp = await fetch(
        `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&limit=8&addressdetails=1&dedupe=1`,
        { headers: { 'Accept-Language': 'id,en', 'User-Agent': 'AbsensiRSEmma/1.0' } }
      );
      results = await resp.json();
      if (results.length) break; // Dapat hasil, stop
    } catch(e) { break; }
  }

  if (!results.length) {
    resEl.innerHTML = `
      <div style="padding:12px 14px;font-size:13px;color:var(--text-muted)">
        <div>Tidak ditemukan di database peta.</div>
        <div style="margin-top:6px;font-size:12px">💡 Coba paste link Google Maps di bawah, atau klik langsung di peta.</div>
      </div>`;
    return;
  }

  resEl.innerHTML = results.map(r => {
    const addr = r.address || {};
    const sub  = [addr.road, addr.suburb, addr.city || addr.town || addr.village, addr.state].filter(Boolean).join(', ');
    const name = r.display_name.split(',')[0];
    return `<div onclick="pilihHasilSearch(${r.lat},${r.lon},${JSON.stringify(name)})"
      style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--border);transition:background .12s;display:flex;gap:10px;align-items:flex-start"
      onmouseover="this.style.background='var(--tema-light)'" onmouseout="this.style.background=''">
      <i class="fas fa-map-marker-alt" style="color:var(--tema);margin-top:2px;flex-shrink:0"></i>
      <div>
        <div style="font-size:13px;font-weight:600">${name}</div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:1px">${sub || r.display_name.substring(0,70)}</div>
        <div style="font-size:10px;color:var(--text-muted);opacity:.7">${parseFloat(r.lat).toFixed(5)}, ${parseFloat(r.lon).toFixed(5)}</div>
      </div>
    </div>`;
  }).join('');
}

function pilihHasilSearch(lat, lng, nama) {
  document.getElementById('lok-lat').value   = parseFloat(lat).toFixed(7);
  document.getElementById('lok-lng').value   = parseFloat(lng).toFixed(7);
  document.getElementById('lok-search').value = nama;
  document.getElementById('lok-search-results').style.display = 'none';
  const namaInput = document.getElementById('lok-nama');
  if (!namaInput.value) namaInput.value = nama.split(',')[0].trim();
  updatePreviewCircle(parseFloat(lat), parseFloat(lng));
  showToast('Lokasi dipilih! Sesuaikan radius lalu simpan.', 'info');
}

// ── Parse Google Maps link ────────────────────────
function parseGmapsLink() {
  const raw = document.getElementById('lok-gmaps').value.trim();
  if (!raw) { showToast('Paste link Google Maps dulu', 'warning'); return; }

  // Pola 1: @lat,lng,zoom
  let m = raw.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
  if (m) { applyKoord(m[1], m[2]); return; }

  // Pola 2: ?q=lat,lng
  m = raw.match(/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/);
  if (m) { applyKoord(m[1], m[2]); return; }

  // Pola 3: /place/lat,lng
  m = raw.match(/\/place\/(-?\d+\.\d+),(-?\d+\.\d+)/);
  if (m) { applyKoord(m[1], m[2]); return; }

  // Pola 4: koordinat langsung "-7.123, 112.456"
  m = raw.match(/(-?\d+\.\d+)[,\s]+(-?\d+\.\d+)/);
  if (m) { applyKoord(m[1], m[2]); return; }

  // Pola 5: link pendek goo.gl → harus di-expand dulu, beritahu user
  if (raw.includes('goo.gl') || raw.includes('maps.app.goo.gl')) {
    showToast('Link pendek tidak bisa di-extract langsung. Buka dulu di browser → copy URL panjangnya.', 'warning');
    return;
  }

  showToast('Format link tidak dikenali. Coba copy URL dari address bar browser.', 'error');
}

function applyKoord(lat, lng) {
  document.getElementById('lok-lat').value = parseFloat(lat).toFixed(7);
  document.getElementById('lok-lng').value = parseFloat(lng).toFixed(7);
  document.getElementById('lok-gmaps').value = '';
  updatePreviewCircle(parseFloat(lat), parseFloat(lng));
  showToast(`Koordinat berhasil diambil: ${parseFloat(lat).toFixed(5)}, ${parseFloat(lng).toFixed(5)}`, 'success');
}

// Tutup dropdown klik di luar
document.addEventListener('click', function(e) {
  if (!e.target.closest('#lok-search') && !e.target.closest('#lok-search-results')) {
    const el = document.getElementById('lok-search-results');
    if (el) el.style.display = 'none';
  }
});

async function simpanLokasi() {
  const nama   = document.getElementById('lok-nama').value.trim();
  const lat    = parseFloat(document.getElementById('lok-lat').value);
  const lng    = parseFloat(document.getElementById('lok-lng').value);
  const radius = parseInt(document.getElementById('lok-radius').value);
  const ket    = document.getElementById('lok-ket').value.trim();

  if (!nama)       { showToast('Nama lokasi wajib diisi', 'error'); return; }
  if (isNaN(lat) || isNaN(lng)) { showToast('Koordinat tidak valid', 'error'); return; }

  const payload = {nama, lat, lng, radius_meter: radius, keterangan: ket};
  let url = '/sys/settings/store-lokasi';
  if (editLokasiId) { payload.id = editLokasiId; url = '/sys/settings/update-lokasi'; }

  const j = await api('POST', url, payload);
  if (j.status === 'success') {
    showToast(j.message);
    closeModal();
    if (previewMarker) petaMap.removeLayer(previewMarker);
    if (previewCircle) petaMap.removeLayer(previewCircle);
    previewMarker = previewCircle = null;
    loadLokasi();
  } else {
    showToast(j.message, 'error');
  }
}

async function hapusLokasi(id, nama) {
  if (!confirm(`Hapus lokasi "${nama}"?`)) return;
  const j = await api('POST', '/sys/settings/delete-lokasi', {id});
  if (j.status === 'success') { showToast('Lokasi dihapus'); loadLokasi(); }
  else showToast(j.message, 'error');
}

async function toggleLokasi(id, aktif) {
  await api('POST', '/sys/settings/update-lokasi', {id, is_active: aktif?1:0, _partial:true});
}

// ══════════════════════════════════════════════════
//  TAB WHATSAPP
// ══════════════════════════════════════════════════
async function loadWA() {
  const j = await api('GET', '/sys/wa/index');
  const w = j.data || {};
  console.log('[WA] data dari server:', w); // debug — hapus kalau sudah normal

  // Helper aman set value/checked
  const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value   = val; };
  const setChk = (id, val) => { const el = document.getElementById(id); if (el) el.checked = !!val; };

  const elTok = document.getElementById('wa-token');
  if (elTok) {
    elTok.value       = w.token || '';
    elTok.placeholder = 'Masukkan token dari dashboard.fonnte.com';
  }

  setVal('wa-device-nomor',    w.device          || '');
  setChk('wa-active',          w.is_active);
  setChk('wa-notif-terlambat', w.notif_terlambat);
  setChk('wa-notif-izin',      w.notif_izin);
  setChk('wa-notif-cuti',      w.notif_cuti);
  setChk('wa-notif-lembur',       w.notif_lembur);
  setChk('wa-notif-tukar',        w.notif_tukar);
  setChk('wa-notif-absen-missed', w.notif_absen_missed);
  setVal('wa-pesan-terlambat',    w.pesan_terlambat || '');

  updateWABadge(w.is_active, null); // device_info null dulu, tidak blocking
}

function updateWABadge(isActive, deviceInfo) {
  const badge  = document.getElementById('wa-status-badge');
  const detail = document.getElementById('wa-device-detail');
  const btnDc  = document.getElementById('btn-disconnect');
  const conn   = deviceInfo?.connected;

  if (conn) {
    badge.className = 'wa-status on';
    badge.innerHTML = '<span class="wa-dot on"></span> Terhubung';
    if (btnDc) btnDc.style.display = 'inline-flex';
    if (detail) detail.innerHTML = '<i class="fas fa-mobile-alt" style="color:#25d366;margin-right:4px"></i>'
      + (deviceInfo.name ? '<b>'+deviceInfo.name+'</b> — ' : '')
      + 'Device aktif & siap mengirim pesan';
  } else if (isActive) {
    badge.className = 'wa-status off';
    badge.innerHTML = '<span class="wa-dot off"></span> Aktif tapi Terputus';
    if (btnDc) btnDc.style.display = 'none';
    if (detail) detail.innerHTML = '<i class="fas fa-exclamation-triangle" style="color:#F59E0B;margin-right:4px"></i>'
      + 'Integrasi aktif tapi device tidak terhubung — scan QR di <a href="https://dashboard.fonnte.com" target="_blank">dashboard.fonnte.com</a>';
  } else {
    badge.className = 'wa-status off';
    badge.innerHTML = '<span class="wa-dot off"></span> Tidak Aktif';
    if (btnDc) btnDc.style.display = 'none';
    if (detail) detail.innerHTML = 'Integrasi WhatsApp belum diaktifkan';
  }
}

async function cekDeviceStatus() {
  const btn = document.querySelector('[onclick="cekDeviceStatus()"]');
  if (btn) { btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i>'; }
  const j = await api('GET', '/sys/wa/device-status');
  if (btn) { btn.disabled=false; btn.innerHTML='<i class="fas fa-sync-alt"></i>'; }
  if (j.status === 'success') {
    updateWABadge(document.getElementById('wa-active').checked, j.data);
    showToast(j.data.connected ? '✅ Device terhubung' : '⚠️ Device tidak terhubung', j.data.connected ? 'success' : 'warning');
  } else {
    showToast(j.message, 'error');
  }
}

async function disconnectDevice() {
  if (!confirm('Disconnect device WhatsApp dari Fonnte?')) return;
  const j = await api('POST', '/sys/wa/disconnect');
  if (j.status === 'success') { showToast(j.message); loadWA(); }
  else showToast(j.message, 'error');
}

async function simpanWA() {
  const payload = {
    device:    document.getElementById('wa-device-nomor').value,
    is_active: document.getElementById('wa-active').checked ? 1 : 0,
  };
  const tok = document.getElementById('wa-token').value.trim();
  if (tok) payload.token = tok;
  const j = await api('POST', '/sys/wa/update', payload);
  if (j.status === 'success') { showToast(j.message); loadWA(); }
  else showToast(j.message, 'error');
}

async function simpanWANotif() {
  const payload = {
    notif_terlambat:    document.getElementById('wa-notif-terlambat').checked    ? 1 : 0,
    notif_izin:         document.getElementById('wa-notif-izin').checked         ? 1 : 0,
    notif_cuti:         document.getElementById('wa-notif-cuti').checked         ? 1 : 0,
    notif_lembur:       document.getElementById('wa-notif-lembur').checked       ? 1 : 0,
    notif_tukar:        document.getElementById('wa-notif-tukar').checked        ? 1 : 0,
    notif_absen_missed: document.getElementById('wa-notif-absen-missed').checked ? 1 : 0,
  };
  const j = await api('POST', '/sys/wa/update', payload);
  if (j.status === 'success') showToast('Pengaturan notifikasi disimpan');
  else showToast(j.message, 'error');
}

function togglePassWA() {
  const inp = document.getElementById('wa-token');
  inp.type  = inp.type === 'password' ? 'text' : 'password';
}

function testWA() {
  openModal('📲 Test Kirim WhatsApp',
    '<div class="form-group"><label>Nomor Tujuan <span style="color:red">*</span></label>'
    +'<input id="test-nomor" class="form-control" placeholder="08xxxxxxxxxx">'
    +'<small class="text-muted">Gunakan nomor yang terdaftar di WhatsApp</small></div>'
    +'<div class="form-group"><label>Pesan</label>'
    +'<textarea id="test-pesan" class="form-control" rows="3">Test pesan dari Sistem Absensi RS Emma 👋\nWaktu: '+new Date().toLocaleString('id-ID')+'</textarea></div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-outline" style="background:#DCFCE7;color:#166534;border-color:#BBF7D0" onclick="cekNomorModal()">'
        +'<i class="fas fa-check-circle"></i> Cek Nomor Dulu</button>'
      +'<button class="btn btn-success flex-1" onclick="doTestWA()"><i class="fab fa-whatsapp"></i> Kirim Test</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Batal</button>'
    +'</div>'
  );
}

async function doTestWA() {
  const nomor = document.getElementById('test-nomor').value.trim();
  const pesan = document.getElementById('test-pesan').value.trim();
  if (!nomor) { showToast('Nomor tujuan wajib diisi', 'error'); return; }
  if (!pesan) { showToast('Pesan wajib diisi', 'error'); return; }
  const j = await api('POST', '/sys/wa/test', { nomor, pesan });
  if (j.status === 'success') {
    showToast('✅ Pesan test berhasil dikirim!');
    closeModal();
    if (j.data?.message_id) showToast('Message ID: ' + j.data.message_id, 'info');
  } else {
    showToast('Gagal: ' + (j.message || 'Cek token & koneksi device'), 'error');
  }
}

// Cek nomor dari luar modal test
function cekNomor() {
  openModal('🔍 Cek Nomor WhatsApp',
    '<div class="form-group"><label>Nomor HP <small class="text-muted">(bisa lebih dari satu, pisah koma)</small></label>'
    +'<input id="cek-nomor-input" class="form-control" placeholder="08123456789, 08987654321"></div>'
    +'<div id="cek-nomor-result"></div>'
    +'<div class="mt-3 d-flex gap-2">'
      +'<button class="btn btn-primary flex-1" onclick="doCekNomor()"><i class="fas fa-search"></i> Cek</button>'
      +'<button class="btn btn-outline" onclick="closeModal()">Tutup</button>'
    +'</div>'
  );
}

// Cek nomor dari dalam modal test
function cekNomorModal() {
  const nomor = document.getElementById('test-nomor')?.value;
  if (nomor) {
    openModal('🔍 Cek Nomor WhatsApp',
      '<div class="form-group"><label>Nomor HP</label>'
      +'<input id="cek-nomor-input" class="form-control" value="'+nomor+'"></div>'
      +'<div id="cek-nomor-result"></div>'
      +'<div class="mt-3 d-flex gap-2">'
        +'<button class="btn btn-primary flex-1" onclick="doCekNomor()"><i class="fas fa-search"></i> Cek</button>'
        +'<button class="btn btn-outline" onclick="closeModal()">Tutup</button>'
      +'</div>'
    );
  }
}

async function doCekNomor() {
  const nomor = document.getElementById('cek-nomor-input').value.trim();
  if (!nomor) { showToast('Nomor wajib diisi', 'error'); return; }
  const res = document.getElementById('cek-nomor-result');
  res.innerHTML = '<div class="text-center py-2"><div class="spinner-sm"></div></div>';
  const j = await api('POST', '/sys/wa/validate-nomor', { nomor });
  if (j.status === 'success') {
    const reg    = j.data.registered     || [];
    const notReg = j.data.not_registered || [];
    res.innerHTML =
      (reg.length    ? '<div style="background:#DCFCE7;border-radius:8px;padding:10px 12px;margin-top:8px;font-size:13px">'
        +'<b style="color:#166534">✅ Terdaftar di WhatsApp:</b><br>'+reg.join('<br>')+'</div>' : '')
      +(notReg.length ? '<div style="background:#FEE2E2;border-radius:8px;padding:10px 12px;margin-top:8px;font-size:13px">'
        +'<b style="color:#DC2626">❌ Tidak terdaftar:</b><br>'+notReg.join('<br>')+'</div>' : '');
  } else {
    res.innerHTML = '<div style="color:#DC2626;font-size:13px;margin-top:8px">'+j.message+'</div>';
  }
}

// ══════════════════════════════════════════════════
//  TAB KABID MAPPING
// ══════════════════════════════════════════════════
let _allUnits = [];

async function loadKabidMapping() {
  const wrap = document.getElementById('kabid-list-wrap');
  if (!wrap) return;
  wrap.innerHTML = '<div class="text-center py-3"><div class="spinner-sm"></div></div>';

  const [jKabid, jUnits] = await Promise.all([
    api('GET', '/app/tukar_jadwal/kabid-list'),
    api('GET', '/app/tukar_jadwal/units'),
  ]);
  _allUnits = jUnits.data || [];

  const kabids = jKabid.data || [];
  if (!kabids.length) {
    wrap.innerHTML = '<div class="text-center py-4 text-muted">'
      + '<i class="fas fa-user-slash" style="font-size:32px;margin-bottom:8px;display:block;opacity:.3"></i>'
      + 'Belum ada user dengan role <b>kabid</b>.<br>'
      + '<small>Tambahkan user baru dan set role-nya ke <b>kabid</b> terlebih dahulu.</small></div>';
    return;
  }

  wrap.innerHTML = kabids.map(k => {
    // Normalize ke string agar includes() tidak gagal karena type mismatch int vs string
    const selectedIds = (k.unit_ids || []).map(id => String(id));

    // Unit yang sudah di-assign ke kabid LAIN — tidak ditampilkan
    const usedByOthers = new Set(
      kabids
        .filter(other => other.id !== k.id)
        .flatMap(other => (other.unit_ids || []).map(id => String(id)))
    );

    const unitChips = _allUnits
      .filter(u => !usedByOthers.has(String(u.id))) // sembunyikan unit milik kabid lain
      .map(u => {
        const uid     = String(u.id);
        const checked = selectedIds.includes(uid);
        const bg      = checked ? '#EDE9FE' : '#F8FAFC';
        const border  = checked ? '#DDD6FE' : '#e2e8f0';
        return `<label style="display:flex;align-items:center;gap:5px;font-size:12px;cursor:pointer;`
          + `background:${bg};border:1px solid ${border};`
          + `padding:4px 10px;border-radius:20px;transition:all .15s;user-select:none">`
          + `<input type="checkbox" value="${uid}" ${checked ? 'checked' : ''}`
          + ` style="accent-color:#7c3aed;cursor:pointer" onchange="toggleUnitChip(this)">`
          + `${u.nama}</label>`;
      }).join('');

    return `<div class="card mb-3" style="border:1.5px solid #DDD6FE">`
      + `<div class="card-header" style="background:#EDE9FE;padding:10px 14px;display:flex;align-items:center;justify-content:space-between">`
        + `<div><i class="fas fa-user-shield" style="color:#7c3aed;margin-right:6px"></i>`
        + `<b style="color:#4c1d95">${k.nama}</b>`
        + `<span style="font-size:11px;color:#7c3aed;margin-left:8px">${k.nip||''}</span></div>`
        + `<button class="btn btn-sm" style="background:#7c3aed;color:#fff;border:none;border-radius:6px;padding:4px 12px;font-size:12px"`
        + ` onclick="saveKabidMapping(${k.id}, this)"><i class="fas fa-save"></i> Simpan</button>`
      + `</div>`
      + `<div class="card-body" style="padding:12px 14px">`
        + `<label style="font-size:12px;color:#64748b;margin-bottom:8px;display:block">`
        + `Unit yang diawasi <span style="color:#7c3aed;font-weight:600">(${selectedIds.length} dipilih)</span>:</label>`
        + `<div style="display:flex;flex-wrap:wrap;gap:8px" id="units-kabid-${k.id}">${unitChips}</div>`
      + `</div></div>`;
  }).join('');
}

function toggleUnitChip(cb) {
  const label = cb.closest('label');
  if (cb.checked) {
    label.style.background = '#EDE9FE';
    label.style.borderColor = '#DDD6FE';
  } else {
    label.style.background = '#F8FAFC';
    label.style.borderColor = '#e2e8f0';
  }
}

async function saveKabidMapping(kabidId, btn) {
  const wrap    = document.getElementById('units-kabid-' + kabidId);
  const checked = [...wrap.querySelectorAll('input[type=checkbox]:checked')].map(c => parseInt(c.value));
  const restore = btnLoading(btn, 'Menyimpan');
  const j = await api('POST', '/app/tukar_jadwal/save-kabid-mapping', { kabid_id: kabidId, unit_ids: checked });
  restore();
  if (j.status === 'success') {
    showToast('Mapping kabid berhasil disimpan');
    // Reload ulang seluruh mapping agar unit yg sudah dipilih hilang dari kabid lain
    kabidLoaded = false;
    loadKabidMapping();
  } else {
    showToast(j.message, 'error');
  }
}

function updateAllowKabidLabel() {
  const el  = document.getElementById('allow-kabid-label');
  const on  = document.getElementById('s-allow-kabid-tukar')?.checked;
  if (!el) return;
  el.innerHTML = on
    ? '<i class="fas fa-check-circle" style="color:#7c3aed;margin-right:4px"></i>Kabid <b>dapat</b> mengajukan tukar jadwal. Persetujuan oleh HRD.'
    : '<i class="fas fa-info-circle" style="color:#94a3b8;margin-right:4px"></i>Kabid <b>tidak bisa</b> mengajukan tukar jadwal saat ini.';
}

function updateDirekturLabel() {
  const el = document.getElementById('direktur-label');
  const on = document.getElementById('s-require-direktur')?.checked;
  if (!el) return;
  el.innerHTML = on
    ? '<i class="fas fa-check-circle" style="color:#4338ca;margin-right:4px"></i>Pengajuan cuti/tukar jadwal Kabid <b>wajib</b> disetujui Direktur sebelum ke HRD.'
    : '<i class="fas fa-info-circle" style="color:#94a3b8;margin-right:4px"></i>Direktur <b>tidak dilibatkan</b> — HRD langsung approve pengajuan Kabid.';
}

// ══════════════════════════════════════════════════
//  TAB TEMA
// ══════════════════════════════════════════════════
function renderTemaCards() {
  document.getElementById('tema-cards').innerHTML = TEMA_LIST.map(t => `
    <div class="tema-card ${t.kode===selectedTema?'active':''}" onclick="pilihTema('${t.kode}')">
      <div class="tema-preview" style="background:${t.grad}"></div>
      <div class="tema-name" style="${t.kode===selectedTema?'color:var(--tema)':''}">${t.kode===selectedTema?'✓ ':''}${t.label}</div>
    </div>`).join('');
}

function pilihTema(kode) {
  selectedTema = kode;
  setTema(kode);
  renderTemaCards();
}

async function simpanTemaGlobal() {
  const j = await api('POST', '/sys/settings/update', {tema_kode: selectedTema});
  if (j.status === 'success') showToast('Tema default disimpan');
  else showToast(j.message, 'error');
}

// ── Init ──────────────────────────────────────────
async function loadQueueStatus() {
  const j = await api('GET', '/sys/wa/queue-status');
  if (j.status !== 'success') return;
  const s = j.data.summary || {};
  document.getElementById('q-pending').textContent    = s.pending    ?? 0;
  document.getElementById('q-sent').textContent       = s.sent       ?? 0;
  document.getElementById('q-failed').textContent     = s.failed     ?? 0;
  document.getElementById('q-processing').textContent = s.processing ?? 0;

  const rows = (j.data.recent || []).map(r => {
    const statusColor = {sent:'#166534',failed:'#DC2626',pending:'#854D0E',processing:'#1D4ED8'}[r.status] || '#374151';
    const statusBg    = {sent:'#DCFCE7',failed:'#FEE2E2',pending:'#FEF9C3',processing:'#EFF6FF'}[r.status] || '#F3F4F6';
    const pesan       = (r.pesan || '').replace(/\n/g,'↵').substring(0, 50) + ((r.pesan||'').length > 50 ? '…' : '');
    const tgl         = r.created_at ? r.created_at.substring(0,16) : '—';
    return `<tr>
      <td>${r.id}</td>
      <td style="font-family:monospace;font-size:12px">${r.nomor}</td>
      <td style="max-width:200px;font-size:12px" title="${(r.pesan||'').replace(/"/g,'&quot;')}">${pesan}</td>
      <td><span style="background:${statusBg};color:${statusColor};padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600">${r.status}</span>${r.reason ? '<br><small style="color:#EF4444;font-size:10px">'+r.reason+'</small>' : ''}</td>
      <td style="font-size:11px">${r.modul || '—'}</td>
      <td style="font-size:11px;white-space:nowrap">${tgl}</td>
    </tr>`;
  });
  document.getElementById('queue-tbody').innerHTML = rows.length
    ? rows.join('')
    : '<tr><td colspan="6" class="text-center text-muted">Antrian kosong</td></tr>';
}

async function processQueue() {
  const btn = document.querySelector('[onclick="processQueue()"]');
  if (btn) { btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Memproses...'; }
  const j = await api('POST', '/sys/wa/process-queue');
  if (btn) { btn.disabled=false; btn.innerHTML='<i class="fas fa-play"></i> Proses Manual'; }
  showToast(j.message, j.status === 'success' ? 'success' : 'error');
  if (j.status === 'success') loadQueueStatus();
}

async function retryFailed() {
  const j = await api('POST', '/sys/wa/retry-failed');
  showToast(j.message, j.status === 'success' ? 'success' : 'error');
  if (j.status === 'success') loadQueueStatus();
}

// ══════════════════════════════════════════════════
//  KIOSK
// ══════════════════════════════════════════════════
async function simpanKiosk() {
  const ip     = document.getElementById('kiosk-ip').value.trim();
  const footer = document.getElementById('kiosk-footer').value.trim();
  const j = await api('POST', '/sys/settings/update', {
    kiosk_ip_whitelist: ip,
    kiosk_footer_text : footer,
  });
  if (j.status === 'success') {
    const el = document.getElementById('kiosk-saved');
    el.style.display = 'inline';
    setTimeout(() => el.style.display = 'none', 2000);
  } else {
    showToast(j.message, 'error');
  }
}

// Tambahkan IP client saat ini ke whitelist
async function tambahIpSaya() {
  const j = await api('GET', '/sys/settings/my-ip');
  if (j.status !== 'success') { showToast('Gagal deteksi IP', 'error'); return; }
  const myIp  = j.data.ip;
  const input = document.getElementById('kiosk-ip');
  const curr  = input.value.trim();
  const list  = curr ? curr.split(',').map(s => s.trim()).filter(Boolean) : [];
  if (!list.includes(myIp)) {
    list.push(myIp);
    input.value = list.join(', ');
    showToast(`IP ${myIp} ditambahkan. Klik Simpan untuk menyimpan.`, 'info');
  } else {
    showToast(`IP ${myIp} sudah ada di daftar.`, 'info');
  }
}

loadUmum();
renderTemaCards();
</script>