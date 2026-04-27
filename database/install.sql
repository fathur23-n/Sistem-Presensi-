-- ============================================================
--  Absensi RS Emma Mojokerto — Install SQL
--  Jalankan file ini sekali saat pertama install
--  MySQL 5.7 / 8.0
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── units ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `units` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`      VARCHAR(100) NOT NULL,
  `kode`      VARCHAR(20)  DEFAULT NULL,
  `is_active` TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME    DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`            VARCHAR(100) NOT NULL,
  `email`           VARCHAR(100) NOT NULL UNIQUE,
  `password`        VARCHAR(255) NOT NULL,
  `nip`             VARCHAR(30)  DEFAULT NULL,
  `no_hp`           VARCHAR(20)  DEFAULT NULL,
  `role`            ENUM('superadmin','hrd','direktur','kabid','kanit','karyawan') NOT NULL DEFAULT 'karyawan',
  `unit_id`         INT UNSIGNED DEFAULT NULL,
  `is_active`       TINYINT(1)   NOT NULL DEFAULT 1,
  `face_descriptor` TEXT         DEFAULT NULL COMMENT 'JSON array 128-dim face embedding',
  `has_face`        TINYINT(1)   NOT NULL DEFAULT 0,
  `remember_token`  VARCHAR(64)  DEFAULT NULL,
  `last_login`      DATETIME     DEFAULT NULL,
  `created_at`      DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_unit` (`unit_id`),
  KEY `idx_role` (`role`),
  CONSTRAINT `fk_users_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── global_settings ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `global_settings` (
  `id`                          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_instansi`               VARCHAR(100) NOT NULL DEFAULT 'RS Emma Mojokerto',
  `toleransi_telat_menit`       INT          NOT NULL DEFAULT 15,
  `gps_wajib`                   TINYINT(1)   NOT NULL DEFAULT 1,
  `face_wajib`                  TINYINT(1)   NOT NULL DEFAULT 1,
  `blink_wajib`                 TINYINT(1)   NOT NULL DEFAULT 1,
  `durasi_default_jam`          INT          NOT NULL DEFAULT 8,
  -- Kiosk
  `kiosk_footer_text`           VARCHAR(500) NOT NULL DEFAULT 'Selamat datang di RS Emma Mojokerto',
  `kiosk_ip_whitelist`          VARCHAR(500) NOT NULL DEFAULT '127.0.0.1',
  -- Cuti
  `max_cuti_tahunan`            INT          NOT NULL DEFAULT 12,
  `max_cuti_melahirkan`         INT          NOT NULL DEFAULT 90,
  `min_cuti_hari`               INT          NOT NULL DEFAULT 3  COMMENT 'Minimal H- sebelum tanggal mulai cuti',
  `durasi_melahirkan`           INT          NOT NULL DEFAULT 90,
  `durasi_menikah`              INT          NOT NULL DEFAULT 3,
  `durasi_menikahkan_anak`      INT          NOT NULL DEFAULT 2,
  `durasi_khitanan`             INT          NOT NULL DEFAULT 2,
  `durasi_baptis`               INT          NOT NULL DEFAULT 2,
  `durasi_keluarga_inti_meninggal` INT       NOT NULL DEFAULT 2,
  `durasi_anggota_rumah_meninggal` INT       NOT NULL DEFAULT 1,
  -- Tukar Jadwal
  `max_tukar_bulan`             INT          NOT NULL DEFAULT 2,
  `min_tukar_hari`              INT          NOT NULL DEFAULT 1  COMMENT 'Minimal H- sebelum jadwal ditukar',
  `allow_kabid_tukar`           TINYINT(1)   NOT NULL DEFAULT 0,
  `require_direktur_approval`   TINYINT(1)   NOT NULL DEFAULT 0,
  -- PDF
  `pdf_template`                INT          NOT NULL DEFAULT 1,
  `created_at`                  DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`                  DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── jam_kerja ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `jam_kerja` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(50)  NOT NULL COMMENT 'Nama shift, e.g. Pagi, Siang, Malam',
  `shift`      VARCHAR(50)  NOT NULL,
  `jam_masuk`  TIME         NOT NULL,
  `jam_pulang` TIME         NOT NULL,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── jadwal_karyawan ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `jadwal_karyawan` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `tanggal`      DATE         NOT NULL,
  `jam_kerja_id` INT UNSIGNED DEFAULT NULL,
  `shift`        VARCHAR(50)  DEFAULT NULL,
  `jam_masuk`    TIME         DEFAULT NULL,
  `jam_pulang`   TIME         DEFAULT NULL,
  `is_libur`     TINYINT(1)   NOT NULL DEFAULT 0,
  `tipe`         ENUM('normal','rangkap','oncall') NOT NULL DEFAULT 'normal',
  `keterangan`   VARCHAR(255) DEFAULT NULL,
  `created_at`   DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_tanggal` (`user_id`, `tanggal`),
  KEY `idx_tanggal` (`tanggal`),
  CONSTRAINT `fk_jadwal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jadwal_jam`  FOREIGN KEY (`jam_kerja_id`) REFERENCES `jam_kerja` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── presensi ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `presensi` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `tipe`            ENUM('masuk','pulang') NOT NULL,
  `waktu`           DATETIME     NOT NULL,
  `status`          ENUM('hadir','terlambat','tanpa_jadwal','lupa_pulang') NOT NULL DEFAULT 'hadir',
  `terlambat_menit` INT          NOT NULL DEFAULT 0,
  `lat`             DECIMAL(10,7) DEFAULT NULL,
  `lng`             DECIMAL(10,7) DEFAULT NULL,
  `lokasi_id`       INT UNSIGNED DEFAULT NULL,
  `jarak_meter`     INT          DEFAULT NULL,
  `face_verified`   TINYINT(1)   NOT NULL DEFAULT 0,
  `metode`          ENUM('web','kiosk','onsite') NOT NULL DEFAULT 'web',
  `keterangan`      VARCHAR(255) DEFAULT NULL,
  `created_at`      DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_waktu` (`user_id`, `waktu`),
  KEY `idx_waktu` (`waktu`),
  CONSTRAINT `fk_presensi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── lokasi_absensi ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `lokasi_absensi` (
  `id`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nama`      VARCHAR(100)  NOT NULL,
  `lat`       DECIMAL(10,7) NOT NULL,
  `lng`       DECIMAL(10,7) NOT NULL,
  `radius`    INT           NOT NULL DEFAULT 100 COMMENT 'Radius dalam meter',
  `is_active` TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── cuti ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `cuti` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`           INT UNSIGNED NOT NULL,
  `kategori`          ENUM('tahunan','melahirkan','menikah','menikahkan_anak','khitanan','baptis',
                           'keluarga_inti_meninggal','anggota_rumah_meninggal')
                      NOT NULL DEFAULT 'tahunan',
  `tgl_mulai`         DATE         NOT NULL,
  `tgl_selesai`       DATE         NOT NULL,
  `jumlah_hari`       INT          NOT NULL DEFAULT 1,
  `alasan`            TEXT         DEFAULT NULL,
  -- Pengganti
  `pengganti_id`      INT UNSIGNED DEFAULT NULL,
  `status_pengganti`  ENUM('tidak_perlu','menunggu','disetujui','ditolak') NOT NULL DEFAULT 'tidak_perlu',
  `catatan_pengganti` TEXT         DEFAULT NULL,
  `tgl_pengganti`     DATETIME     DEFAULT NULL,
  -- Approval
  `status_kanit`      ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_kanit`     TEXT         DEFAULT NULL,
  `status_direktur`   ENUM('menunggu','disetujui','ditolak') DEFAULT NULL,
  `catatan_direktur`  TEXT         DEFAULT NULL,
  `approved_at`       DATETIME     DEFAULT NULL,
  `created_at`        DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_pengganti` (`pengganti_id`),
  CONSTRAINT `fk_cuti_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── saldo_cuti ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `saldo_cuti` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `tahun`      YEAR         NOT NULL,
  `kategori`   VARCHAR(50)  NOT NULL DEFAULT 'tahunan',
  `total_hari` INT          NOT NULL DEFAULT 12,
  `terpakai`   INT          NOT NULL DEFAULT 0,
  `sisa`       INT          NOT NULL DEFAULT 12,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_tahun_kat` (`user_id`, `tahun`, `kategori`),
  CONSTRAINT `fk_saldo_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── lembur ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `lembur` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `tgl_lembur`   DATE         NOT NULL,
  `jam_mulai`    TIME         NOT NULL,
  `jam_selesai`  TIME         NOT NULL,
  `durasi_menit` INT          NOT NULL DEFAULT 0,
  `alasan`       TEXT         DEFAULT NULL,
  `status`       ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_kanit` TEXT        DEFAULT NULL,
  `approved_by`  INT UNSIGNED DEFAULT NULL,
  `approved_at`  DATETIME     DEFAULT NULL,
  `created_at`   DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_lembur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── tukar_jadwal ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tukar_jadwal` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pemohon_id`       INT UNSIGNED NOT NULL,
  `lawan_id`         INT UNSIGNED NOT NULL,
  `jadwal_pemohon_id` INT UNSIGNED NOT NULL,
  `jadwal_lawan_id`  INT UNSIGNED NOT NULL,
  `tipe_tukar`       ENUM('shift','libur') NOT NULL DEFAULT 'shift',
  `alasan`           TEXT         DEFAULT NULL,
  `role_pemohon`     VARCHAR(20)  NOT NULL DEFAULT 'karyawan',
  -- Approval lawan
  `status_lawan`     ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_lawan`    TEXT         DEFAULT NULL,
  `tgl_lawan`        DATETIME     DEFAULT NULL,
  -- Approval kanit
  `status_kanit`     ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_kanit`    TEXT         DEFAULT NULL,
  `tgl_kanit`        DATETIME     DEFAULT NULL,
  -- Approval kabid
  `status_kabid`     ENUM('menunggu','disetujui','ditolak') DEFAULT NULL,
  `catatan_kabid`    TEXT         DEFAULT NULL,
  `tgl_kabid`        DATETIME     DEFAULT NULL,
  -- Approval direktur
  `status_direktur`  ENUM('menunggu','disetujui','ditolak') DEFAULT NULL,
  `catatan_direktur` TEXT         DEFAULT NULL,
  `tgl_direktur`     DATETIME     DEFAULT NULL,
  `created_at`       DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pemohon` (`pemohon_id`),
  KEY `idx_lawan`   (`lawan_id`),
  CONSTRAINT `fk_tj_pemohon` FOREIGN KEY (`pemohon_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tj_lawan`   FOREIGN KEY (`lawan_id`)   REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── kabid_unit_mapping ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `kabid_unit_mapping` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kabid_id` INT UNSIGNED NOT NULL,
  `unit_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_unit` (`unit_id`),
  CONSTRAINT `fk_kum_kabid` FOREIGN KEY (`kabid_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kum_unit`  FOREIGN KEY (`unit_id`)  REFERENCES `units` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── notifikasi ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED NOT NULL,
  `judul`          VARCHAR(100) NOT NULL,
  `pesan`          TEXT         NOT NULL,
  `tipe`           VARCHAR(30)  NOT NULL DEFAULT 'info' COMMENT 'cuti, tukar_jadwal, lembur, evaluasi, info',
  `referensi_id`   INT UNSIGNED DEFAULT NULL,
  `referensi_tipe` VARCHAR(30)  DEFAULT NULL,
  `is_read`        TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`     DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── wa_settings ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `wa_settings` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `token`            VARCHAR(255) NOT NULL DEFAULT '',
  `device`           VARCHAR(100) DEFAULT NULL,
  `is_active`        TINYINT(1)   NOT NULL DEFAULT 0,
  `notif_terlambat`  TINYINT(1)   NOT NULL DEFAULT 0,
  `notif_izin`       TINYINT(1)   NOT NULL DEFAULT 0,
  `notif_cuti`       TINYINT(1)   NOT NULL DEFAULT 0,
  `notif_lembur`     TINYINT(1)   NOT NULL DEFAULT 0,
  `notif_tukar`      TINYINT(1)   NOT NULL DEFAULT 0,
  `notif_absen_missed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`       DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── wa_queue ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `wa_queue` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor`      VARCHAR(20)  NOT NULL,
  `pesan`      TEXT         NOT NULL,
  `modul`      VARCHAR(50)  DEFAULT NULL,
  `ref_id`     INT UNSIGNED DEFAULT NULL,
  `status`     ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts`   INT          NOT NULL DEFAULT 0,
  `sent_at`    DATETIME     DEFAULT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── evaluasi_log ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `evaluasi_log` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED NOT NULL,
  `tipe`             VARCHAR(30)  NOT NULL COMMENT 'terlambat, absen, lupa_pulang, dll',
  `tanggal`          DATE         NOT NULL,
  `keterangan`       TEXT         DEFAULT NULL,
  `poin`             INT          NOT NULL DEFAULT 0,
  -- Tindak Kanit
  `catatan_kanit`    TEXT         DEFAULT NULL,
  `ditangani_kanit`  TINYINT(1)   NOT NULL DEFAULT 0,
  `tgl_kanit`        DATETIME     DEFAULT NULL,
  -- Resolve HRD
  `is_resolved`      TINYINT(1)   NOT NULL DEFAULT 0,
  `catatan_hrd`      TEXT         DEFAULT NULL,
  `resolved_by`      INT UNSIGNED DEFAULT NULL,
  `resolved_at`      DATETIME     DEFAULT NULL,
  `created_at`       DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_resolved` (`is_resolved`),
  CONSTRAINT `fk_eval_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── activity_log ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `aksi`       VARCHAR(100) NOT NULL,
  `modul`      VARCHAR(50)  DEFAULT NULL,
  `deskripsi`  VARCHAR(500) DEFAULT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `device`     VARCHAR(20)  DEFAULT NULL,
  `browser`    VARCHAR(20)  DEFAULT NULL,
  `os`         VARCHAR(20)  DEFAULT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  DATA AWAL
-- ============================================================

-- Global settings (1 row saja)
INSERT IGNORE INTO `global_settings` (`id`) VALUES (1);

-- WA settings (1 row saja)
INSERT IGNORE INTO `wa_settings` (`id`) VALUES (1);

-- Akun default (password: password123)
INSERT IGNORE INTO `users` (`id`, `nama`, `email`, `password`, `role`, `is_active`) VALUES
(1, 'Super Admin',   'superadmin@rsemma.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', 1),
(2, 'HRD',           'hrd@rsemma.id',        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hrd',        1),
(3, 'Direktur',      'direktur@rsemma.id',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'direktur',   1),
(4, 'Kepala Bidang', 'kabid@rsemma.id',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kabid',      1),
(5, 'Kepala Unit',   'kanit@rsemma.id',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kanit',      1),
(6, 'Karyawan',      'karyawan@rsemma.id',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'karyawan',   1);

-- Shift default
INSERT IGNORE INTO `jam_kerja` (`id`, `nama`, `shift`, `jam_masuk`, `jam_pulang`) VALUES
(1, 'Pagi',  'Pagi',  '07:00:00', '14:00:00'),
(2, 'Siang', 'Siang', '14:00:00', '21:00:00'),
(3, 'Malam', 'Malam', '21:00:00', '07:00:00');

SET FOREIGN_KEY_CHECKS = 1;
