<?php
// app/absensi/absensi.php — Modul Presensi + Kiosk Onsite
// POST /app/absensi/checkin
// POST /app/absensi/checkout  (alias)
// GET  /app/absensi/hari-ini

// Load onsite/kiosk functions
require_once __DIR__ . '/onsite.php';
// GET  /app/absensi/histori
// GET  /app/absensi/status-harian   (HRD/Kanit)

// ── Check In / Check Out ────────────────────────────────────
function post_checkin(): void  { _prosesAbsen('masuk'); }
function post_checkout(): void { _prosesAbsen('pulang'); }

function _prosesAbsen(string $tipe): void {
    $user = Auth::user();
    if (!$user) Response::unauthorized();

    $data      = Request::json();
    $setting   = DB::table('global_settings')->first();
    $sekarang  = date('Y-m-d H:i:s');
    $hari_ini  = date('Y-m-d');

    // ── Cek sudah absen hari ini (tipe sama) ──────────────────
    $sudahAbsen = DB::table('presensi')
        ->where('user_id', $user['id'])
        ->where('tipe', $tipe)
        ->whereDate('waktu', $hari_ini)
        ->first();

    if ($sudahAbsen) {
        Response::error("Kamu sudah absen {$tipe} hari ini pada " . date('H:i', strtotime($sudahAbsen['waktu'])));
    }

    // ── Validasi Face Recognition ─────────────────────────────
    $faceScore = null;
    if ($setting['face_wajib'] && !empty($user['has_face'])) {
        $score = $data['face_score'] ?? null;
        if ($score === null) Response::error('Data face recognition diperlukan');

        $threshold = (float)($setting['face_threshold'] ?? 0.45);
        if ($score < (1 - $threshold)) {
            Response::error('Wajah tidak dikenali. Pastikan pencahayaan cukup dan posisi wajah tepat.', 422, [
                'face_score' => $score,
                'threshold'  => $threshold,
            ]);
        }
        $faceScore = $score;
    } elseif ($setting['face_wajib'] && empty($user['has_face'])) {
        Response::error('Wajah belum didaftarkan. Daftarkan wajah dulu di menu Profil.');
    }

    // ── Validasi GPS ──────────────────────────────────────────
    $gpsValid  = false;
    $gpsDetail = [];

    if ($setting['gps_wajib']) {
        $lat = $data['lat'] ?? null;
        $lng = $data['lng'] ?? null;
        $acc = $data['accuracy'] ?? null;

        if (!$lat || !$lng) Response::error('Data GPS diperlukan');

        // Layer 1: Akurasi GPS
        if ($acc && $acc > 100) {
            $gpsDetail[] = ['layer' => 'accuracy', 'ok' => false, 'msg' => "Sinyal GPS lemah (akurasi: {$acc}m)"];
        } else {
            $gpsDetail[] = ['layer' => 'accuracy', 'ok' => true];
        }

        // Layer 2: Jarak dari kantor
        if ($setting['gps_lat_kantor'] && $setting['gps_lng_kantor']) {
            $jarak = haversineKm($lat, $lng, $setting['gps_lat_kantor'], $setting['gps_lng_kantor']);
            $radius = (int)$setting['gps_radius_meter'];
            if ($jarak > $radius) {
                Response::error("Kamu berada terlalu jauh dari lokasi kantor ({$jarak}m, maks {$radius}m).", 422, [
                    'jarak_meter' => round($jarak),
                    'radius_max'  => $radius,
                ]);
            }
            $gpsDetail[] = ['layer' => 'distance', 'ok' => true, 'jarak' => round($jarak)];
        }

        // Layer 3: Mock location flag dari client
        $mockFlag = $data['is_mock'] ?? false;
        if ($mockFlag) {
            Response::error('Terdeteksi lokasi palsu (mock location). Nonaktifkan developer tools GPS.', 422);
        }
        $gpsDetail[] = ['layer' => 'mock_check', 'ok' => !$mockFlag];

        $gpsValid = true;
    }

    // ── Cari jadwal hari ini ──────────────────────────────────
    $jadwal = DB::table('jadwal_karyawan')
        ->where('user_id', $user['id'])
        ->where('tanggal', $hari_ini)
        ->orderBy('jam_masuk')
        ->first();

    $status         = 'hadir';
    $terlambatMenit = 0;

    if (!$jadwal) {
        $status = 'tanpa_jadwal';
        // Log ke HRD monev via notifikasi
        $kanits = DB::table('users')
            ->whereIn('role', ['kanit', 'hrd'])
            ->where('unit_id', $user['unit_id'])
            ->pluck('id');
        foreach ($kanits as $kid) {
            kirimNotif($kid, 'Absen Tanpa Jadwal',
                "{$user['nama']} absen {$tipe} tanpa jadwal terdaftar hari ini.",
                'system', null, null);
        }
    } elseif ($tipe === 'masuk') {
        // Cek keterlambatan
        $jamMasukJadwal = date('Y-m-d') . ' ' . $jadwal['jam_masuk'];
        $toleransi      = (int)$jadwal['toleransi_menit'];
        $batasWaktu     = date('Y-m-d H:i:s', strtotime($jamMasukJadwal) + ($toleransi * 60));

        if ($sekarang > $batasWaktu) {
            $terlambatMenit = selisihMenit($jamMasukJadwal, $sekarang);
            $status         = 'terlambat';
        }
    }

    // ── Handle foto selfie ────────────────────────────────────
    $fotoSelfie = null;
    if (!empty($data['foto_base64'])) {
        // Decode base64 dan simpan
        $base64  = preg_replace('/^data:image\/\w+;base64,/', '', $data['foto_base64']);
        $imgData = base64_decode($base64);
        if ($imgData) {
            $uploadDir  = ROOT . '/assets/uploads/selfie/' . date('Y/m/');
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
            $filename   = 'selfie_' . $user['id'] . '_' . time() . '.jpg';
            $fotoSelfie = 'selfie/' . date('Y/m/') . $filename;
            file_put_contents($uploadDir . $filename, $imgData);
        }
    }

    // ── Simpan presensi ───────────────────────────────────────
    $presensiId = DB::table('presensi')->insert([
        'user_id'         => $user['id'],
        'jadwal_id'       => $jadwal['id'] ?? null,
        'tipe'            => $tipe,
        'waktu'           => $sekarang,
        'status'          => $status,
        'lat'             => $data['lat'] ?? null,
        'lng'             => $data['lng'] ?? null,
        'gps_valid'       => $gpsValid ? 1 : 0,
        'gps_detail'      => json_encode($gpsDetail),
        'face_score'      => $faceScore,
        'foto_selfie'     => $fotoSelfie,
        'terlambat_menit' => $terlambatMenit,
        'keterangan'      => $data['keterangan'] ?? null,
    ]);

    // ── Auto evaluasi: cek berturut-turut ─────────────────────
    if ($status === 'terlambat') _cekEvaluasiTerlambat($user['id']);

    Response::success([
        'presensi_id'     => $presensiId,
        'tipe'            => $tipe,
        'waktu'           => $sekarang,
        'status'          => $status,
        'terlambat_menit' => $terlambatMenit,
        'gps_valid'       => $gpsValid,
    ], "Absen {$tipe} berhasil dicatat");
}

// ── Status Hari Ini ──────────────────────────────────────────
function get_hari_ini(): void {
    $user    = Auth::user();
    if (!$user) Response::unauthorized();

    $hariIni = date('Y-m-d');

    $presensi = DB::table('presensi')
        ->where('user_id', $user['id'])
        ->whereDate('waktu', $hariIni)
        ->orderBy('waktu')
        ->get();

    $masuk  = null;
    $pulang = null;
    foreach ($presensi as $p) {
        if ($p['tipe'] === 'masuk')  $masuk  = $p;
        if ($p['tipe'] === 'pulang') $pulang = $p;
    }

    $jadwal = DB::table('jadwal_karyawan')
        ->where('user_id', $user['id'])
        ->where('tanggal', $hariIni)
        ->first();

    Response::success([
        'tanggal' => $hariIni,
        'jadwal'  => $jadwal,
        'masuk'   => $masuk,
        'pulang'  => $pulang,
        'bisa_masuk'  => $masuk === null,
        'bisa_pulang' => $masuk !== null && $pulang === null,
    ]);
}

// ── Histori Presensi ─────────────────────────────────────────
function get_histori(): void {
    $user = Auth::user();
    if (!$user) Response::unauthorized();

    $bulan = (int)Request::get('bulan', date('n'));
    $tahun = (int)Request::get('tahun', date('Y'));
    $page  = (int)Request::get('page', 1);

    $result = DB::table('presensi')
        ->where('user_id', (int)$user['id'])
        ->whereRaw('MONTH(waktu) = ? AND YEAR(waktu) = ?', [$bulan, $tahun])
        ->orderBy('waktu', 'DESC')
        ->paginate(20, $page);

    // Enrich dengan jadwal
    foreach ($result['data'] as &$row) {
        if ($row['jadwal_id']) {
            $j = DB::table('jadwal_karyawan')->where('id', (int)$row['jadwal_id'])->first();
            $row['shift']      = $j['shift'] ?? null;
            $row['jam_masuk']  = $j['jam_masuk'] ?? null;
            $row['jam_pulang'] = $j['jam_pulang'] ?? null;
        }
    }
    unset($row);

    Response::success($result);
}

// ── Status Harian untuk HRD/Kanit ────────────────────────────
function get_status_harian(): void {
    $user = Auth::user();
    if (!$user) Response::unauthorized();
    if (!Auth::is('hrd', 'kanit', 'superadmin')) Response::forbidden();

    $tanggal = Request::get('tanggal', date('Y-m-d'));
    $unitId  = Request::get('unit_id');

    $qb = DB::table('users')
        ->leftJoin('units', 'units.id = users.unit_id')
        ->select('users.id, users.nip, users.nama, units.nama as unit')
        ->where('users.role', 'karyawan')
        ->where('users.is_active', 1);

    // Kanit hanya lihat unitnya
    if (Auth::is('kanit')) $qb->where('users.unit_id', $user['unit_id']);
    elseif ($unitId) $qb->where('users.unit_id', $unitId);

    $karyawans = $qb->get();

    foreach ($karyawans as &$k) {
        $jadwal = DB::table('jadwal_karyawan')
            ->where('user_id', $k['id'])
            ->where('tanggal', $tanggal)
            ->first();

        $presensi = DB::table('presensi')
            ->where('user_id', $k['id'])
            ->whereDate('waktu', $tanggal)
            ->get();

        $masuk  = array_values(array_filter($presensi, fn($p) => $p['tipe'] === 'masuk'));
        $pulang = array_values(array_filter($presensi, fn($p) => $p['tipe'] === 'pulang'));

        $k['jadwal']   = $jadwal;
        $k['masuk']    = $masuk[0]  ?? null;
        $k['pulang']   = $pulang[0] ?? null;
        $k['status']   = _getStatusKaryawan($jadwal, $masuk[0] ?? null, $pulang[0] ?? null, $tanggal);
    }

    Response::success($karyawans);
}

function _getStatusKaryawan(?array $jadwal, ?array $masuk, ?array $pulang, string $tanggal): string {
    if (!$jadwal) return $masuk ? 'hadir_tanpa_jadwal' : 'tanpa_jadwal';
    if (!$masuk)  return $tanggal < date('Y-m-d') ? 'tidak_hadir' : 'belum_absen';
    if (!$pulang) return $tanggal < date('Y-m-d') ? 'lupa_pulang' : 'belum_pulang';
    return $masuk['status'] ?? 'hadir';
}

// ── Auto Evaluasi: Terlambat Berturut ────────────────────────
function _cekEvaluasiTerlambat(int $userId): void {
    // Ambil 2 hari kerja terakhir
    $riwayat = DB::table('presensi')
        ->where('user_id', $userId)
        ->where('tipe', 'masuk')
        ->orderBy('waktu', 'DESC')
        ->limit(3)
        ->get();

    $terlambatBerturut = array_filter($riwayat, fn($p) => $p['status'] === 'terlambat');

    if (count($terlambatBerturut) >= 2) {
        $sudahAda = DB::table('evaluasi_log')
            ->where('user_id', $userId)
            ->where('tipe', 'terlambat_berturut')
            ->where('is_resolved', 0)
            ->whereRaw('DATE(created_at) >= ?', [date('Y-m-d', strtotime('-7 days'))])
            ->count();

        if (!$sudahAda) {
            $tanggals = array_column($terlambatBerturut, 'waktu');
            DB::table('evaluasi_log')->insert([
                'user_id'         => $userId,
                'tipe'            => 'terlambat_berturut',
                'jumlah_berturut' => count($terlambatBerturut),
                'tanggal_flag'    => date('Y-m-d'),
                'detail_tanggal'  => json_encode($tanggals),
            ]);

            // Notif ke HRD
            $user = DB::table('users')->where('id', $userId)->first();
            $hrds = DB::table('users')->whereIn('role', ['hrd', 'superadmin'])->pluck('id');
            foreach ($hrds as $hrdId) {
                kirimNotif($hrdId, 'Peringatan Keterlambatan',
                    "{$user['nama']} terlambat " . count($terlambatBerturut) . "x berturut-turut.",
                    'evaluasi', $userId, 'user');
            }
        }
    }
}

// Kiosk onsite endpoints (tanpa auth — IP guard ada di handler)
require_once __DIR__ . '/onsite.php';
