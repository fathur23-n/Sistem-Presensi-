# 🏥 Sistem Absensi Digital — RS Emma Mojokerto

Sistem presensi digital berbasis PHP Native untuk RS Emma Mojokerto. Dibangun tanpa framework besar, ringan, dan mudah di-deploy di server SLEMP/OpenResty.

> ⚠️ **Status:** Dalam pengembangan aktif — belum semua fitur selesai

---

## 🛠 Stack Teknologi

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.1+ Native (zero framework) |
| Frontend | HTML + CSS + Vanilla JS |
| Database | MySQL 5.7 / 8.0 |
| Face Recognition | face-api.js (browser-side) |
| GPS Validation | Browser Geolocation API |
| WhatsApp Notif | Fonnte API |
| PDF Export | mPDF 8.x |

---

## 📁 Struktur Folder

```
absensi/
├── app/                    ← Endpoint API modules
│   ├── auth/               ← Login, logout, ganti password
│   ├── absensi/            ← Presensi masuk/pulang, kiosk
│   ├── cuti/               ← Pengajuan & approval cuti
│   ├── jadwal/             ← Jadwal kerja karyawan
│   ├── laporan/            ← Export laporan PDF/CSV
│   ├── lembur/             ← Pengajuan lembur
│   ├── notifikasi/         ← Notifikasi in-app
│   └── tukar_jadwal/       ← Tukar jadwal antar karyawan
├── assets/
│   ├── css/app.css         ← Global stylesheet + themes
│   └── js/
│       ├── app.js          ← Global helper functions
│       ├── face.js         ← Face recognition wrapper
│       └── models/         ← face-api.js models (download manual)
├── config/
│   ├── app.php             ← Konfigurasi aplikasi
│   └── database.php        ← ⚠️ Tidak di-commit (lihat .gitignore)
├── core/
│   ├── DB.php              ← Query Builder + PDO wrapper
│   ├── Core.php            ← Auth, Response, Request, Helper
│   └── ErrorHandler.php    ← Global error handler
├── database/
│   └── install.sql         ← ⚠️ Tidak di-commit (lihat .gitignore)
├── sys/                    ← System admin endpoints
│   ├── settings/           ← Global settings
│   ├── users/              ← Manajemen user
│   └── wa/                 ← WhatsApp Fonnte integration
├── views/                  ← Halaman PHP
│   ├── layout/
│   │   ├── header.php
│   │   └── footer.php
│   ├── login.php
│   ├── dashboard.php
│   ├── absensi.php
│   ├── jadwal.php
│   ├── jam-kerja.php
│   ├── cuti.php
│   ├── lembur.php
│   ├── tukar-jadwal.php
│   ├── laporan.php
│   ├── karyawan.php
│   ├── pengaturan.php
│   ├── evaluasi.php
│   ├── notifikasi.php
│   ├── profil.php
│   ├── log.php
│   ├── onsite.php
│   └── 404.php
├── .htaccess
├── .gitignore
├── composer.json
├── download-models.sh      ← Script download face-api.js models
└── index.php               ← Entry point + router
```

---

## 👥 Role Hierarchy

```
superadmin > hrd > direktur > kabid > kanit > karyawan
```

| Role | Keterangan |
|---|---|
| **superadmin** | Akses penuh, bisa hapus data |
| **hrd** | Kelola semua karyawan, approval cuti/lembur |
| **direktur** | Approval cuti/tukar jadwal kabid |
| **kabid** | Kepala bidang, kelola unit binaan |
| **kanit** | Kepala unit, kelola karyawan unitnya |
| **karyawan** | Presensi, ajukan cuti/lembur/tukar jadwal |

---

## ⚙️ Fitur

- ✅ Presensi masuk/pulang dengan Face Recognition + GPS
- ✅ Kiosk mode (touchscreen)
- ✅ Jadwal kerja per karyawan (shift dari SIMRS)
- ✅ Tukar jadwal (multi-level approval)
- ✅ Cuti dengan 8 kategori + fitur pengganti
- ✅ Lembur
- ✅ Laporan PDF & CSV
- ✅ Notifikasi in-app + WhatsApp (Fonnte)
- ✅ Evaluasi karyawan
- ✅ 10 tema warna
- ✅ Integrasi SIMRS (jam_jaga, departemen, pegawai)
- 🚧 Kiosk biometric (fingerprint)

---

## 🚀 Instalasi

### 1. Clone repo

```bash
git clone https://github.com/username/absensi-rsemma.git
cd absensi-rsemma
```

### 2. Install dependencies

```bash
composer install
```

### 3. Konfigurasi

Buat file konfigurasi dari template:

```bash
cp config/database.example.php config/database.php
cp config/app.example.php config/app.php
```

Edit `config/database.php`:

```php
return [
    'host'     => '127.0.0.1',
    'dbname'   => 'nama_database_kamu',
    'username' => 'user_db',
    'password' => 'password_db',
];
```

### 4. Import Database

```bash
mysql -u root -p nama_database < database/install.sql
```

> File `install.sql` tidak disertakan di repo. Hubungi developer untuk mendapatkan file SQL.

### 5. Download face-api.js Models

```bash
bash download-models.sh
```

### 6. Konfigurasi Web Server

Untuk **Apache** — `.htaccess` sudah disertakan.

Untuk **Nginx/SLEMP** — tambahkan konfigurasi:

```nginx
location /absensi {
    try_files $uri $uri/ /absensi/index.php?$query_string;
}
```

---

## 🔐 Akun Default

Setelah import SQL, akun default tersedia:

| Email | Role | Password |
|---|---|---|
| superadmin@rsemma.id | SuperAdmin | `password` |
| hrd@rsemma.id | HRD | `password` |

> ⚠️ Segera ganti password setelah login pertama!

---

## 📱 Integrasi SIMRS

Sistem ini terintegrasi dengan SIMRS (mLITE/Khanza). Tabel yang digunakan:

| Tabel SIMRS | Fungsi |
|---|---|
| `pegawai` | Import data karyawan |
| `departemen` | Daftar unit/departemen |
| `jam_jaga` | Shift kerja per departemen |

Jalankan script import pegawai setelah install:

```bash
mysql -u root -p nama_database < database/import_pegawai.sql
```

---

## 🤝 Kontribusi

Project ini dikembangkan untuk internal RS Emma Mojokerto. Untuk bug report atau feature request, hubungi tim IT.

---

## 📄 Lisensi

Internal use only — RS Emma Mojokerto © 2026
