<?php
// sys/wa/wa.php — WhatsApp via Fonnte API

// ══════════════════════════════════════════════════
//  GET index — ambil config (tanpa expose token)
// ══════════════════════════════════════════════════
function get_index(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $raw = DB::table('wa_settings')->first() ?? [];
    $cfg = $raw;
    // Token ditampilkan ke frontend (di-mask oleh browser via type=password)
    $cfg['has_token']        = !empty($raw['token']);
    $cfg['device_info']      = null;
    $cfg['device_connected'] = false;
    // Catatan: cek status device TIDAK dilakukan di sini agar tidak blocking
    // Gunakan endpoint GET /sys/wa/device-status untuk cek realtime
    Response::success($cfg);
}

// ══════════════════════════════════════════════════
//  POST update — simpan konfigurasi
// ══════════════════════════════════════════════════
function post_update(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $data    = Request::json();
    $allowed = [
        'token', 'device', 'is_active',
        'notif_terlambat', 'notif_izin', 'notif_cuti', 'notif_lembur', 'notif_tukar', 'notif_absen_missed',
        'pesan_terlambat', 'pesan_izin',
    ];
    $upd = [];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $data)) $upd[$k] = $data[$k];
    }
    if (empty($upd)) Response::error('Tidak ada data yang diupdate');

    $exists = DB::table('wa_settings')->count();
    if ($exists) DB::table('wa_settings')->where('id', 1)->update($upd);
    else         DB::table('wa_settings')->insert(array_merge(['id' => 1], $upd));

    try { logActivity(Auth::id(), 'Update WA Settings', 'wa_settings', implode(',', array_keys($upd))); } catch (\Throwable $e) {}
    Response::success(null, 'Pengaturan WhatsApp disimpan');
}

// ══════════════════════════════════════════════════
//  POST test — kirim pesan test
// ══════════════════════════════════════════════════
function post_test(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $data  = Request::json();
    $nomor = preg_replace('/[^0-9]/', '', $data['nomor'] ?? '');
    $pesan = $data['pesan'] ?? 'Test pesan dari Sistem Absensi RS Emma 👋';

    if (strlen($nomor) < 9) Response::error('Nomor tidak valid — pastikan format 08xxxxxxxxxx');

    // Cek token & aktif dulu sebelum kirim
    $cfg = DB::table('wa_settings')->first();
    if (empty($cfg['token']))   Response::error('Token Fonnte belum dikonfigurasi');
    if (!(bool)$cfg['is_active']) Response::error('Integrasi WhatsApp belum diaktifkan — aktifkan dulu di toggle');

    // Langsung kirim tanpa validate (validate butuh device connected juga)
    $result = kirimWA($nomor, $pesan);

    if ($result['success']) {
        Response::success(['message_id' => $result['id'] ?? null], 'Pesan test berhasil dikirim ke ' . $nomor);
    } else {
        $reason = _fonnte_reason($result['message'] ?? '');
        // Tambah hint khusus kalau device disconnected
        if (stripos($result['message'] ?? '', 'disconnect') !== false) {
            $reason .= ' — Buka dashboard.fonnte.com dan scan ulang QR Code';
        }
        Response::error($reason);
    }
}

// ══════════════════════════════════════════════════
//  POST validate-nomor — cek apakah nomor terdaftar WA
// ══════════════════════════════════════════════════
function post_validate_nomor(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data   = Request::json();
    $nomors = $data['nomor'] ?? '';
    if (!$nomors) Response::error('Nomor wajib diisi');

    $cfg = DB::table('wa_settings')->first();
    if (empty($cfg['token'])) Response::error('Token Fonnte belum dikonfigurasi');

    // Bisa terima string tunggal atau array
    $list = is_array($nomors) ? $nomors : explode(',', $nomors);
    $list = array_map(fn($n) => preg_replace('/[^0-9]/', '', trim($n)), $list);
    $list = array_filter($list, fn($n) => strlen($n) >= 9);
    $target = implode(',', $list);

    $ch = curl_init('https://api.fonnte.com/validate');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => ['target' => $target, 'countryCode' => '62'],
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) Response::error('cURL error: ' . $err);
    $json = json_decode($resp, true);
    if (!($json['status'] ?? false)) Response::error(_fonnte_reason($json['reason'] ?? 'unknown'));
    Response::success([
        'registered'     => $json['registered']     ?? [],
        'not_registered' => $json['not_registered'] ?? [],
    ]);
}

// ══════════════════════════════════════════════════
//  GET device-status — cek status koneksi device
// ══════════════════════════════════════════════════
function get_device_status(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $cfg = DB::table('wa_settings')->first();
    if (empty($cfg['token'])) Response::error('Token belum dikonfigurasi');
    $status = _fonnte_device_status($cfg['token']);
    Response::success($status);
}

// ══════════════════════════════════════════════════
//  POST disconnect — putus koneksi device Fonnte
// ══════════════════════════════════════════════════
function post_disconnect(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $cfg = DB::table('wa_settings')->first();
    if (empty($cfg['token'])) Response::error('Token belum dikonfigurasi');

    $ch = curl_init('https://api.fonnte.com/disconnect');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) Response::error('cURL error: ' . $err);
    $json = json_decode($resp, true);
    if ($json['status'] ?? false) Response::success(null, 'Device berhasil diputus');
    else Response::error(_fonnte_reason($json['detail'] ?? $json['reason'] ?? 'Gagal disconnect'));
}

// ══════════════════════════════════════════════════
//  POST check-message — cek status pesan by ID
// ══════════════════════════════════════════════════
function post_check_message(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data = Request::json();
    $id   = (int)($data['id'] ?? 0);
    if (!$id) Response::error('ID pesan wajib');

    $cfg = DB::table('wa_settings')->first();
    if (empty($cfg['token'])) Response::error('Token belum dikonfigurasi');

    $ch = curl_init('https://api.fonnte.com/status');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => ['id' => $id],
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);

    $json = json_decode($resp, true);
    if (!($json['status'] ?? false)) Response::error(_fonnte_reason($json['reason'] ?? 'unknown'));
    Response::success([
        'id'             => $json['id'],
        'message_status' => $json['message_status'] ?? '—',
    ]);
}

// ══════════════════════════════════════════════════
//  POST kirim-manual — kirim ke karyawan tertentu
// ══════════════════════════════════════════════════
function post_kirim_manual(): void {
    if (!Auth::is('superadmin','hrd')) Response::forbidden();
    $data   = Request::json();
    $userId = (int)($data['user_id'] ?? 0);
    $pesan  = trim($data['pesan'] ?? '');
    if (!$userId || !$pesan) Response::error('user_id dan pesan wajib');

    $user  = DB::table('users')->where('id', $userId)->first();
    if (!$user) Response::notFound();
    $nomor = preg_replace('/[^0-9]/', '', $user['no_hp'] ?? '');
    if (strlen($nomor) < 9) Response::error('Nomor HP karyawan tidak valid atau belum diisi');

    $result = kirimWA($nomor, $pesan);
    if ($result['success']) Response::success(null, 'Pesan berhasil dikirim ke ' . $user['nama']);
    else Response::error('Gagal: ' . _fonnte_reason($result['message'] ?? ''));
}

// ══════════════════════════════════════════════════
//  GET queue-status — monitor antrian WA
// ══════════════════════════════════════════════════
function get_queue_status(): void {
    if (!Auth::is('superadmin')) Response::forbidden();

    $summary = [
        'pending'    => DB::table('wa_queue')->where('status', 'pending')->count(),
        'processing' => DB::table('wa_queue')->where('status', 'processing')->count(),
        'sent'       => DB::table('wa_queue')->where('status', 'sent')->count(),
        'failed'     => DB::table('wa_queue')->where('status', 'failed')->count(),
    ];

    $recent = DB::table('wa_queue')
        ->orderBy('created_at', 'DESC')
        ->limit(20)
        ->get();

    Response::success(['summary' => $summary, 'recent' => $recent]);
}

// ══════════════════════════════════════════════════
//  POST process-queue — trigger manual via web
//  (backup kalau crontab tidak tersedia)
// ══════════════════════════════════════════════════
function post_process_queue(): void {
    if (!Auth::is('superadmin')) Response::forbidden();

    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) {
        Response::error('WA tidak aktif atau token kosong');
    }

    $pending = DB::table('wa_queue')
        ->where('status', 'pending')
        ->whereRaw('attempts < ?', [3])
        ->orderBy('created_at', 'ASC')
        ->limit(5) // web trigger: max 5 per request agar tidak timeout
        ->get();

    if (empty($pending)) {
        Response::success(['processed' => 0], 'Tidak ada antrian');
    }

    $success = 0;
    $failed  = 0;
    $token   = $cfg['token'];

    foreach ($pending as $i => $item) {
        $id = (int)$item['id'];

        DB::table('wa_queue')->where('id', $id)->update([
            'status'   => 'processing',
            'attempts' => (int)$item['attempts'] + 1,
        ]);

        // Kirim ke Fonnte
        $ch = curl_init('https://api.fonnte.com/send');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => [
                'target'      => $item['nomor'],
                'message'     => $item['pesan'],
                'countryCode' => '62',
            ],
            CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
            CURLOPT_TIMEOUT        => 20,
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($err) {
            $result = ['success' => false, 'message' => $err];
        } else {
            $json   = json_decode($resp, true);
            $result = ['success' => ($json['status'] ?? false) === true, 'message' => $json['reason'] ?? '', 'id' => $json['id'] ?? null];
        }

        if ($result['success']) {
            DB::table('wa_queue')->where('id', $id)->update([
                'status'  => 'sent',
                'id_msg'  => $result['id'] ?? null,
                'sent_at' => date('Y-m-d H:i:s'),
            ]);
            $success++;
        } else {
            $attempts  = (int)$item['attempts'] + 1;
            DB::table('wa_queue')->where('id', $id)->update([
                'status'   => $attempts >= 3 ? 'failed' : 'pending',
                'reason'   => mb_substr($result['message'] ?? '', 0, 255),
                'attempts' => $attempts,
            ]);
            $failed++;
            // Stop kalau device disconnected
            if (stripos($result['message'] ?? '', 'disconnect') !== false) break;
        }

        // Delay 4-8 detik antar pesan
        if ($i < count($pending) - 1) sleep(rand(4, 8));
    }

    Response::success(
        ['processed' => $success + $failed, 'success' => $success, 'failed' => $failed],
        "Proses selesai: {$success} terkirim, {$failed} gagal"
    );
}

// ══════════════════════════════════════════════════
//  POST retry-failed — ulangi pesan yang gagal
// ══════════════════════════════════════════════════
function post_retry_failed(): void {
    if (!Auth::is('superadmin')) Response::forbidden();
    $updated = DB::table('wa_queue')
        ->where('status', 'failed')
        ->update(['status' => 'pending', 'attempts' => 0, 'reason' => null]);
    Response::success(['reset' => $updated], "{$updated} pesan gagal di-reset ke pending");
}

// ══════════════════════════════════════════════════
//  HELPER — kirimWA (dipakai oleh modul lain juga)
//  Usage: kirimWA('08123456789', 'pesan', ['delay'=>'2'])
// ══════════════════════════════════════════════════
function kirimWA(string $nomor, string $pesan, array $extra = []): array {
    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token'])) {
        return ['success' => false, 'message' => 'Token Fonnte belum dikonfigurasi'];
    }
    if (!(bool)$cfg['is_active']) {
        return ['success' => false, 'message' => 'Integrasi WhatsApp tidak aktif'];
    }

    // Normalisasi nomor → format internasional tanpa +
    $nomor = preg_replace('/[^0-9]/', '', $nomor);
    if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
    if (strlen($nomor) < 10) return ['success' => false, 'message' => 'Nomor tidak valid'];

    $fields = array_merge([
        'target'      => $nomor,
        'message'     => $pesan,
        'countryCode' => '62',
        'delay'       => '1',
        'typing'      => false,
    ], $extra);

    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $fields,
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => 'cURL error: ' . $err];

    $json = json_decode($resp, true);
    $ok   = ($json['status'] ?? false) === true;

    // Log ke tabel wa_log kalau ada
    try {
        DB::table('wa_log')->insert([
            'nomor'   => $nomor,
            'pesan'   => mb_substr($pesan, 0, 255),
            'status'  => $ok ? 'sent' : 'failed',
            'reason'  => $json['reason'] ?? null,
            'id_msg'  => $json['id']     ?? null,
        ]);
    } catch (\Throwable $e) {} // tabel opsional

    return [
        'success' => $ok,
        'message' => $json['reason'] ?? '',
        'id'      => $json['id']     ?? null,
        'raw'     => $json,
    ];
}

// ══════════════════════════════════════════════════
//  HELPER — kirimWA bulk (banyak nomor sekaligus)
//  $targets = [['nomor'=>'08xx','nama'=>'Budi'], ...]
// ══════════════════════════════════════════════════
function kirimWABulk(array $targets, string $pesan): array {
    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) {
        return ['success' => false, 'message' => 'WA tidak aktif'];
    }

    // Format target Fonnte: "08xx|Nama,08xx|Nama2"
    $targetStr = implode(',', array_map(function($t) {
        $nomor = preg_replace('/[^0-9]/', '', $t['nomor'] ?? '');
        if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
        $nama  = $t['nama'] ?? '';
        return $nama ? "{$nomor}|{$nama}" : $nomor;
    }, $targets));

    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => [
            'target'      => $targetStr,
            'message'     => $pesan,
            'countryCode' => '62',
            'delay'       => '2-5', // random delay 2-5 detik antar pesan
        ],
        CURLOPT_HTTPHEADER => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT    => 30,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => $err];
    $json = json_decode($resp, true);
    return [
        'success' => ($json['status'] ?? false) === true,
        'message' => $json['reason'] ?? '',
        'id'      => $json['id']     ?? null,
    ];
}

// ══════════════════════════════════════════════════
//  HELPER — device status check (internal)
// ══════════════════════════════════════════════════
function _fonnte_device_status(string $token): array {
    $ch = curl_init('https://api.fonnte.com/device');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
        CURLOPT_TIMEOUT        => 10,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err || !$resp) return ['connected' => false, 'error' => $err ?: 'no response'];
    $json = json_decode($resp, true);
    return [
        'connected' => ($json['status'] ?? false) === true,
        'reason'    => $json['reason']  ?? null,
        'device'    => $json['device']  ?? null,
        'name'      => $json['name']    ?? null,
    ];
}

// ══════════════════════════════════════════════════
//  HELPER — validate nomor (internal, return null kalau skip)
// ══════════════════════════════════════════════════
function _fonnte_validate(string $nomor): ?bool {
    $cfg = DB::table('wa_settings')->first();
    if (empty($cfg['token'])) return null;
    $nomor = preg_replace('/[^0-9]/', '', $nomor);
    if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);

    $ch = curl_init('https://api.fonnte.com/validate');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => ['target' => $nomor, 'countryCode' => '62'],
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT        => 10,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    if (!$resp) return null;
    $json = json_decode($resp, true);
    if (!($json['status'] ?? false)) return null; // device off, skip validasi
    return in_array($nomor, $json['registered'] ?? []);
}

// ══════════════════════════════════════════════════
//  HELPER — terjemahkan reason Fonnte ke bahasa Indonesia
// ══════════════════════════════════════════════════
function _fonnte_reason(string $reason): string {
    return match(strtolower(trim($reason))) {
        'token invalid'           => 'Token tidak valid — cek kembali token di dashboard Fonnte',
        'device disconnected',
        'device already disconnected' => 'Device WhatsApp tidak terhubung — scan ulang QR Code di dashboard Fonnte',
        'device already connect'  => 'Device sudah terhubung',
        'target required'         => 'Nomor tujuan tidak boleh kosong',
        'target invalid'          => 'Nomor tujuan tidak valid',
        'id required'             => 'ID pesan wajib diisi',
        'not registered'          => 'Nomor tidak terdaftar di WhatsApp',
        default                   => $reason ?: 'Terjadi kesalahan, coba lagi',
    };
}
