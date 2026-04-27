<?php
/**
 * app/kiosk/kiosk.php — Modul kiosk absensi mandiri
 * Pola mengikuti absensi.php — tanpa tabel shift, jadwal di jadwal_karyawan.
 *
 * Routes (tanpa auth session — IP guard):
 *   GET  /app/kiosk/rekap         → rekap absen masuk + pulang hari ini
 *   GET  /app/kiosk/user?nip=...  → cari user + jadwal + status
 *   POST /app/kiosk/checkin       → absen masuk
 *   POST /app/kiosk/checkout      → absen pulang
 */

// ── IP Guard ───────────────────────────────────────────────────
function _kiosk_ip_guard(): void
{
    $setting   = DB::table('global_settings')->first();
    $whitelist = trim($setting['kiosk_ip_whitelist'] ?? '');

    if (!$whitelist) {
        Response::json(['status'=>'error','message'=>'Kiosk belum dikonfigurasi. Hubungi admin.','ip'=>_kiosk_client_ip()], 403);
        exit;
    }

    $allowed  = array_map('trim', explode(',', $whitelist));
    $clientIp = _kiosk_client_ip();
    if (in_array('*', $allowed, true)) return;

    if (!in_array($clientIp, $allowed, true)) {
        Response::json([
            'status'  => 'error',
            'message' => 'Akses kiosk tidak diizinkan. IP Anda: ' . $clientIp,
            'ip'      => $clientIp,
        ], 403);
        exit;
    }
}

function _kiosk_client_ip(): string
{
    foreach (['HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

// ══════════════════════════════════════════════════════════════
//  GET /app/kiosk/rekap
// ══════════════════════════════════════════════════════════════
// ── Helper: format tanggal bahasa Indonesia ───────────────────
function _tgl_id(string $date = ''): string
{
    $ts   = $date ? strtotime($date) : time();
    $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][date('w', $ts)];
    $bln  = ['','Januari','Februari','Maret','April','Mei','Juni',
             'Juli','Agustus','September','Oktober','November','Desember'][(int)date('n', $ts)];
    return "{$hari}, " . date('d', $ts) . " {$bln} " . date('Y', $ts);
}

function get_rekap(): void
{
    _kiosk_ip_guard();

    // Filter periode — default 5 hari terakhir, max 60 hari
    $dari  = $_GET['dari']  ?? date('Y-m-d', strtotime('-4 days'));
    $sampai = $_GET['sampai'] ?? date('Y-m-d');
    $cari  = trim($_GET['cari'] ?? '');

    // Batasi max 60 hari
    $diffDays = (strtotime($sampai) - strtotime($dari)) / 86400;
    if ($diffDays > 60) { $dari = date('Y-m-d', strtotime($sampai . ' -60 days')); }

    $cariWhere = $cari ? "AND (u.nama LIKE ? OR u.nip LIKE ?)" : '';
    $cariParams = $cari ? ["%{$cari}%", "%{$cari}%"] : [];

    $masuk = DB::query("
        SELECT u.nama, u.nip, COALESCE(un.nama,'—') AS unit,
               p.waktu, p.status, p.terlambat_menit, p.keterangan,
               jk.shift, jk.jam_masuk AS jadwal_masuk, jk.jam_pulang AS jadwal_pulang
        FROM presensi p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN units un ON un.id = u.unit_id
        LEFT JOIN jadwal_karyawan jk ON jk.id = p.jadwal_id
        WHERE p.tipe = 'masuk'
          AND DATE(p.waktu) BETWEEN ? AND ?
          {$cariWhere}
        ORDER BY p.waktu DESC
        LIMIT 200
    ", array_merge([$dari, $sampai], $cariParams));

    $pulang = DB::query("
        SELECT u.nama, u.nip, COALESCE(un.nama,'—') AS unit,
               p.waktu, p.status, p.keterangan,
               jk.shift, jk.jam_masuk AS jadwal_masuk, jk.jam_pulang AS jadwal_pulang
        FROM presensi p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN units un ON un.id = u.unit_id
        LEFT JOIN jadwal_karyawan jk ON jk.id = p.jadwal_id
        WHERE p.tipe = 'pulang'
          AND DATE(p.waktu) BETWEEN ? AND ?
          {$cariWhere}
        ORDER BY p.waktu DESC
        LIMIT 200
    ", array_merge([$dari, $sampai], $cariParams));

    Response::json([
        'status' => 'success',
        'data'   => [
            'masuk'        => $masuk  ?: [],
            'pulang'       => $pulang ?: [],
            'total_masuk'  => count($masuk  ?: []),
            'total_pulang' => count($pulang ?: []),
            'dari'         => $dari,
            'sampai'       => $sampai,
            'hari_ini'     => _tgl_id(),
        ],
    ]);
}

// ══════════════════════════════════════════════════════════════
//  GET /app/kiosk/user?nip=...
// ══════════════════════════════════════════════════════════════
// ── Auto Tidak Absen Pulang — dipanggil saat karyawan scan NIP ──────
function _autoLupaPulang(int $userId, array $setting): void
{
    $sekarang    = date('Y-m-d H:i:s');
    $hariIni     = date('Y-m-d');
    $durasiJam   = (int)($setting['durasi_default_jam'] ?? 8);

    // Ambil absen masuk 3 hari ke belakang yang belum punya pasangan pulang
    $absenMasuk = DB::query("
        SELECT p.*, jk.jam_pulang AS jadwal_jam_pulang, jk.tanggal AS jadwal_tanggal,
               jk.shift AS jadwal_shift
        FROM presensi p
        LEFT JOIN jadwal_karyawan jk ON jk.id = p.jadwal_id
        WHERE p.user_id = ?
          AND p.tipe = 'masuk'
          AND DATE(p.waktu) < ?
          AND DATE(p.waktu) >= DATE_SUB(?, INTERVAL 3 DAY)
        ORDER BY p.waktu ASC
    ", [$userId, $hariIni, $hariIni]);

    if (!$absenMasuk) return;

    foreach ($absenMasuk as $masuk) {
        $tglMasuk = substr($masuk['waktu'], 0, 10);

        // Cek apakah sudah ada absen pulang di hari itu
        $sudahPulang = DB::table('presensi')
            ->where('user_id', $userId)
            ->where('tipe', 'pulang')
            ->whereDate('waktu', $tglMasuk)
            ->count();

        if ($sudahPulang > 0) continue;

        // Hitung jam pulang estimasi
        if (!empty($masuk['jadwal_jam_pulang'])) {
            // Ada jadwal — gunakan jam pulang jadwal sebagai referensi
            $jamPulangJadwal = $masuk['jadwal_tanggal'] . ' ' . $masuk['jadwal_jam_pulang'];

            // Untuk shift malam (jam pulang < jam masuk = overnight), tambah 1 hari
            $jamMasukJadwal  = $masuk['jadwal_tanggal'] . ' '
                . (DB::table('jadwal_karyawan')->where('id', $masuk['jadwal_id'])->first()['jam_masuk'] ?? '00:00:00');
            if ($masuk['jadwal_jam_pulang'] < substr($jamMasukJadwal, 11, 8)) {
                // Shift malam — jam pulang esok hari
                $jamPulangEst = date('Y-m-d', strtotime($masuk['jadwal_tanggal'] . ' +1 day'))
                    . ' ' . $masuk['jadwal_jam_pulang'];
            } else {
                $jamPulangEst = $jamPulangJadwal;
            }
        } else {
            // Tanpa jadwal — jam masuk + durasi default
            $jamPulangEst = date('Y-m-d H:i:s',
                strtotime($masuk['waktu']) + ($durasiJam * 3600));
        }

        // Cek apakah jam pulang estimasi sudah lewat
        if (strtotime($jamPulangEst) >= strtotime($sekarang)) continue;

        // Cek sudah ada record tidak_absen_pulang untuk hari ini agar tidak duplikat
        $sudahLupa = DB::table('presensi')
            ->where('user_id', $userId)
            ->where('tipe', 'pulang')
            ->where('status', 'lupa_pulang')
            ->whereDate('waktu', $tglMasuk)
            ->count();

        if ($sudahLupa > 0) continue;

        // Catat tidak_absen_pulang
        DB::table('presensi')->insert([
            'user_id'     => $userId,
            'jadwal_id'   => $masuk['jadwal_id'] ?? null,
            'tipe'        => 'pulang',
            'waktu'       => $jamPulangEst,
            'status'      => 'lupa_pulang',
            'keterangan'  => 'Auto: Tidak absen pulang (tercatat sistem)',
            'created_at'  => $sekarang,
        ]);

        // Notif sistem ke karyawan
        $tglFmt = date('d/m/Y', strtotime($tglMasuk));
        kirimNotif($userId, '⚠️ Tidak Absen Pulang',
            "Absen pulang tgl {$tglFmt} tidak ditemukan. Sistem otomatis mencatat tidak_absen_pulang.",
            'absensi');

        // Notif WA ke karyawan
        $user = DB::table('users')->where('id', $userId)->first();
        $waSetting = DB::table('wa_settings')->first();
        if (!empty($waSetting['is_active']) && !empty($user['no_hp'])) {
            $shiftInfo = !empty($masuk['jadwal_shift']) ? $masuk['jadwal_shift'] : 'Tanpa Jadwal';
            $pesanWA = "⚠️ *Peringatan Absensi RS Emma*\n\n"
                . "Halo *{$user['nama']}*,\n\n"
                . "Sistem mendeteksi Anda *tidak absen pulang* pada:\n"
                . "📅 Tanggal : {$tglFmt}\n"
                . "📋 Shift   : {$shiftInfo}\n\n"
                . "Absensi pulang telah dicatat otomatis oleh sistem.\n"
                . "Jika ada kekeliruan, hubungi HRD untuk koreksi.\n\n"
                . "_Pesan otomatis sistem absensi._";
            deferWA($user['no_hp'], $pesanWA);
        }

        // Evaluasi ke-2 — tidak_absen_pulang
        $sudahEval = DB::table('evaluasi_log')
            ->where('user_id', $userId)
            ->where('tipe', 'lupa_pulang')
            ->where('is_resolved', 0)
            ->whereRaw('DATE(created_at) = ?', [$tglMasuk])
            ->count();

        if (!$sudahEval) {
            $isTanpaJadwal = empty($masuk['jadwal_id']);
            $deskripsi = $isTanpaJadwal
                ? "Karyawan absen masuk tgl {$tglFmt} tanpa jadwal dan tidak absen pulang."
                : "Karyawan absen masuk tgl {$tglFmt} (shift: {$masuk['jadwal_shift']}) tidak absen pulang.";

            DB::table('evaluasi_log')->insert([
                'user_id'       => $userId,
                'tipe'          => 'lupa_pulang',
                'deskripsi'     => $deskripsi,
            ]);

            // Notif ke HRD/kanit
            $hrds = DB::table('users')->whereIn('role', ['hrd','superadmin','kanit'])->get();
            foreach ($hrds as $h) {
                if ($h['role'] === 'kanit' && !empty($user['unit_id']) && $h['unit_id'] != $user['unit_id']) continue;
                kirimNotif((int)$h['id'], '⚠️ Tidak Absen Pulang',
                    "{$user['nama']} tidak absen pulang tgl {$tglFmt}.",
                    'evaluasi', $userId, 'user');
            }
        }
    }
}

function get_user(): void
{
    _kiosk_ip_guard();

    $nip = trim($_GET['nip'] ?? '');
    if (!$nip) { Response::error('NIP tidak boleh kosong'); }

    $user = DB::table('users')
        ->where('nip', $nip)
        ->where('is_active', 1)
        ->first();

    if (!$user) { Response::error("NIP '{$nip}' tidak ditemukan atau tidak aktif"); }

    $unit = '—';
    if (!empty($user['unit_id'])) {
        $unitRow = DB::table('units')->where('id', $user['unit_id'])->first();
        $unit    = $unitRow['nama'] ?? '—';
    }

    $hari_ini = date('Y-m-d');
    $setting  = DB::table('global_settings')->first();

    // ── Auto deteksi tidak_absen_pulang hari-hari sebelumnya ─────────
    _autoLupaPulang($user['id'], $setting ?? []);

    // Jadwal hari ini (tidak termasuk hari libur)
    $jadwals = DB::table('jadwal_karyawan')
        ->where('user_id', $user['id'])
        ->where('tanggal', $hari_ini)
        ->where('is_libur', 0)
        ->orderBy('jam_masuk')
        ->get();

    // Semua absensi hari ini
    $absensi = DB::table('presensi')
        ->where('user_id', $user['id'])
        ->whereDate('waktu', $hari_ini)
        ->orderBy('waktu', 'ASC')
        ->get();

    // Status per jadwal (match berdasarkan urutan shift)
    $absenMasuk  = array_values(array_filter($absensi, fn($a) => $a['tipe'] === 'masuk'));
    $absenPulang = array_values(array_filter($absensi, fn($a) => $a['tipe'] === 'pulang'));

    $jadwalDenganStatus = [];
    foreach ($jadwals as $i => $j) {
        $masukI  = $absenMasuk[$i]  ?? null;
        $pulangI = $absenPulang[$i] ?? null;
        $jadwalDenganStatus[] = array_merge($j, [
            'status_absen' => ($masukI && $pulangI) ? 'selesai' : ($masukI ? 'sebagian' : 'belum'),
            'waktu_masuk'  => $masukI  ? $masukI['waktu']  : null,
            'waktu_pulang' => $pulangI ? $pulangI['waktu'] : null,
        ]);
    }

    $totalMasuk  = count($absenMasuk);
    $totalPulang = count($absenPulang);
    $totalJadwal = count($jadwals);

    // Bisa masuk: semua masuk sudah ada pasangan pulang DAN masih ada jadwal tersisa
    $bisa_masuk  = ($totalMasuk === $totalPulang) && ($totalMasuk < $totalJadwal);
    // Bisa pulang: ada masuk yang belum ada pasangan pulangnya
    $bisa_pulang = $totalMasuk > $totalPulang;

    $has_face = !empty($user['has_face']);
    $faceDesc = ($has_face && !empty($user['face_descriptor'])) ? $user['face_descriptor'] : null;

    Response::json([
        'status' => 'success',
        'data'   => [
            'user' => [
                'id'    => $user['id'],
                'nip'   => $user['nip'],
                'nama'  => $user['nama'],
                'unit'  => $unit,
                'role'  => $user['role'],
                'no_hp' => $user['no_hp'] ?? null,
            ],
            'has_face'        => $has_face,
            'face_descriptor' => $faceDesc,
            'jadwal_hari_ini' => $jadwalDenganStatus,
            'absen_hari_ini'  => $absensi ?: [],
            'bisa_masuk'      => $bisa_masuk,
            'bisa_pulang'     => $bisa_pulang,
            'tanpa_jadwal'    => $totalJadwal === 0,
            'total_masuk'     => $totalMasuk,
            'total_pulang'    => $totalPulang,
            'total_jadwal'    => $totalJadwal,
            'waktu_masuk'     => $absenMasuk[0]['waktu'] ?? null,
            'hari_ini'        => $hari_ini,
            'validasi' => [
                'face_wajib'  => !empty($setting['face_wajib']),
                'blink_wajib' => !empty($setting['blink_wajib']),
            ],
        ],
    ]);
}


// ══════════════════════════════════════════════════════════════
//  POST /app/kiosk/checkin | checkout
// ══════════════════════════════════════════════════════════════
function post_checkin():  void { _kiosk_proses('masuk');  }
function post_checkout(): void { _kiosk_proses('pulang'); }

function _kiosk_proses(string $tipe): void
{
    _kiosk_ip_guard();

    $data   = Request::json();
    $userId = (int)($data['user_id'] ?? 0);
    $nip    = trim($data['nip'] ?? '');
    if (!$userId && !$nip) { Response::error('user_id atau nip diperlukan'); }

    $user = $userId
        ? DB::table('users')->where('id', $userId)->where('is_active', 1)->first()
        : DB::table('users')->where('nip', $nip)->where('is_active', 1)->first();

    if (!$user) { Response::error('User tidak ditemukan'); }

    $unitNama = '—';
    if (!empty($user['unit_id'])) {
        $unitRow  = DB::table('units')->where('id', $user['unit_id'])->first();
        $unitNama = $unitRow['nama'] ?? '—';
    }

    $setting  = DB::table('global_settings')->first();
    $hari_ini = date('Y-m-d');
    $sekarang = date('Y-m-d H:i:s');
    $isOncall = !empty($data['is_oncall']);

    // Hitung absensi hari ini
    $absenMasukCount  = DB::table('presensi')
        ->where('user_id', $user['id'])->where('tipe', 'masuk')
        ->whereDate('waktu', $hari_ini)->count();
    $absenPulangCount = DB::table('presensi')
        ->where('user_id', $user['id'])->where('tipe', 'pulang')
        ->whereDate('waktu', $hari_ini)->count();

    // Jadwal hari ini
    $semuaJadwal = DB::table('jadwal_karyawan')
        ->where('user_id', $user['id'])
        ->where('tanggal', $hari_ini)
        ->where('is_libur', 0)
        ->orderBy('jam_masuk')
        ->get();

    $totalJadwal = count($semuaJadwal);

    // Jadwal yang relevan untuk absen ini
    $jadwalIdx = $tipe === 'masuk' ? $absenMasukCount : $absenPulangCount;
    $jadwal    = $semuaJadwal[$jadwalIdx] ?? ($semuaJadwal[0] ?? null);

    // ── Validasi per-shift ────────────────────────────────────
    if ($tipe === 'masuk' && !$isOncall) {
        if ($absenMasukCount > $absenPulangCount) {
            Response::error('Anda belum absen pulang dari shift sebelumnya.');
        }
        if ($absenMasukCount >= $totalJadwal && $totalJadwal > 0) {
            Response::error('Semua jadwal hari ini sudah diabsen masuk.');
        }
    }
    if ($tipe === 'pulang') {
        if ($absenMasukCount <= $absenPulangCount) {
            Response::error('Anda belum absen masuk untuk shift ini.');
        }
    }

    // ── Validasi window 60 menit sebelum jadwal ───────────────
    if ($tipe === 'masuk' && $jadwal && !$isOncall) {
        $jamMasukTs   = strtotime($hari_ini . ' ' . $jadwal['jam_masuk']);
        $bolehMasukTs = $jamMasukTs - 3600; // 60 menit sebelum
        if (strtotime($sekarang) < $bolehMasukTs) {
            $bolehJam = date('H:i', $bolehMasukTs);
            Response::error("Belum waktunya absen. Absen masuk bisa mulai pukul {$bolehJam} (60 menit sebelum shift).");
        }
    }

    // ── Validasi face ─────────────────────────────────────────
    $faceScore = null;
    if (!empty($setting['face_wajib']) && !empty($user['has_face'])) {
        $score     = $data['face_score'] ?? null;
        $threshold = (float)($setting['face_threshold'] ?? 0.45);
        if ($score === null || $score < (1 - $threshold)) {
            Response::error('Verifikasi wajah gagal.', 422, ['face_score' => $score]);
        }
        $faceScore = $score;
    }

    // ── Hitung status & terlambat ─────────────────────────────
    $status         = 'hadir';
    $terlambatMenit = 0;
    $keterangan     = 'Kiosk Onsite';

    if ($isOncall) {
        $keterangan = 'On Call / Kiosk Onsite';
    } elseif (!$jadwal) {
        $status     = 'tanpa_jadwal';
        $keterangan = 'Kiosk Onsite (Tanpa Jadwal)';
    } elseif ($tipe === 'masuk') {
        $jamMasukJadwal = $hari_ini . ' ' . $jadwal['jam_masuk'];
        $toleransi      = (int)($setting['toleransi_telat_menit'] ?? 15);
        $batasWaktu     = date('Y-m-d H:i:s', strtotime($jamMasukJadwal) + ($toleransi * 60));
        if ($sekarang > $batasWaktu) {
            // Terlambat dihitung dari batas toleransi, bukan dari jam jadwal
            $terlambatMenit = (int)floor((strtotime($sekarang) - strtotime($batasWaktu)) / 60);
            $status         = 'terlambat';
        }
    }

    // ── Simpan presensi ───────────────────────────────────────
    DB::table('presensi')->insert([
        'user_id'         => $user['id'],
        'jadwal_id'       => $jadwal['id'] ?? null,
        'tipe'            => $tipe,
        'waktu'           => $sekarang,
        'status'          => $status,
        'terlambat_menit' => $terlambatMenit,
        'face_score'      => $faceScore,
        'foto'            => $data['foto_base64'] ?? null,
        'gps_valid'       => 0,
        'keterangan'      => $keterangan,
        'created_at'      => $sekarang,
    ]);

    // ── Notifikasi sistem ─────────────────────────────────────
    $tipeLabel   = $tipe === 'masuk' ? 'Masuk' : 'Pulang';
    $jamFmt      = date('H:i', strtotime($sekarang));
    $statusLabel = match($status) {
        'terlambat'    => "⚠️ Terlambat {$terlambatMenit} menit",
        'tanpa_jadwal' => '📋 Tanpa jadwal',
        default        => '✅ Tepat waktu',
    };
    kirimNotif($user['id'], "Absen {$tipeLabel} Kiosk", "Absen {$tipeLabel} via Kiosk pukul {$jamFmt} — {$statusLabel}", 'absensi');

    // ── Evaluasi: absen tanpa jadwal ──────────────────────────
    if ($status === 'tanpa_jadwal' && $tipe === 'masuk') {
        $tglFmtEval = date('d/m/Y', strtotime($sekarang));
        $sudahEvalTanpaJadwal = DB::table('evaluasi_log')
            ->where('user_id', $user['id'])
            ->where('tipe', 'tanpa_jadwal')
            ->where('is_resolved', 0)
            ->whereRaw('DATE(created_at) = ?', [$hari_ini])
            ->count();

        if (!$sudahEvalTanpaJadwal) {
            DB::table('evaluasi_log')->insert([
                'user_id'      => $user['id'],
                'tipe'         => 'tanpa_jadwal',
                'deskripsi'    => "Karyawan melakukan absensi masuk via Kiosk tgl {$tglFmtEval} tanpa jadwal terdaftar. Bukan On Call.",
            ]);

            // Notif ke HRD + kanit unit bersangkutan
            $manajer = DB::table('users')
                ->whereIn('role', ['hrd', 'superadmin', 'kanit'])
                ->get();
            foreach ($manajer as $m) {
                if ($m['role'] === 'kanit' && !empty($user['unit_id']) && $m['unit_id'] != $user['unit_id']) continue;
                kirimNotif((int)$m['id'], '⚠️ Absen Tanpa Jadwal',
                    "{$user['nama']} absen masuk via Kiosk tgl {$tglFmtEval} tanpa jadwal.",
                    'evaluasi', $user['id'], 'user');
            }
        }
    }

    // ── WA ke karyawan ────────────────────────────────────────
    $waSetting = DB::table('wa_settings')->first();
    if (!empty($waSetting['is_active']) && !empty($user['no_hp'])) {
        $tglFmt  = date('d/m/Y', strtotime($sekarang));
        $pesanWA = "🏥 *Absensi RS Emma*\n\n"
            . "Halo *{$user['nama']}*,\n\n"
            . "✅ Absen *{$tipeLabel}* via Kiosk berhasil.\n\n"
            . "📅 Tanggal : {$tglFmt}\n"
            . "🕐 Jam     : {$jamFmt}\n"
            . "📋 Shift   : " . ($jadwal ? $jadwal['shift'] : ($isOncall ? 'On Call' : 'Tanpa Jadwal')) . "\n"
            . ($jadwal ? "⏰ Jadwal  : " . substr($jadwal['jam_masuk'],0,5) . " — " . substr($jadwal['jam_pulang'],0,5) . "\n" : '')
            . "📊 Status  : {$statusLabel}\n\n"
            . ($terlambatMenit > 0 ? "⚠️ Harap lebih tepat waktu.\n\n" : '')
            . "_Pesan otomatis sistem absensi._";
        deferWA($user['no_hp'], $pesanWA);
    }

    // ── Response ──────────────────────────────────────────────
    $allJadwal = DB::table('jadwal_karyawan')
        ->where('user_id', $user['id'])->where('tanggal', $hari_ini)
        ->orderBy('jam_masuk')->get();

    $cekPulang = DB::table('presensi')
        ->where('user_id', $user['id'])->where('tipe', 'pulang')
        ->whereDate('waktu', $hari_ini)->first();

    Response::json([
        'status'  => 'success',
        'message' => "Absen {$tipe} berhasil",
        'data'    => [
            'user'               => ['id' => $user['id'], 'nama' => $user['nama'], 'nip' => $user['nip'], 'unit' => $unitNama],
            'tipe'               => $tipe,
            'waktu'              => $sekarang,
            'waktu_fmt'          => date('H:i', strtotime($sekarang)),
            'tanggal_fmt'        => _tgl_id($hari_ini),
            'status_absen'       => $status,
            'terlambat_menit'    => $terlambatMenit,
            'is_oncall'          => $isOncall,
            'jadwal_hari_ini'    => $allJadwal ?: [],
            'ada_jadwal_lagi'    => $absenMasukCount + 1 < $totalJadwal,
            'sudah_pulang'       => !empty($cekPulang),
            'perlu_absen_pulang' => $tipe === 'masuk' && empty($cekPulang),
        ],
    ]);
}
