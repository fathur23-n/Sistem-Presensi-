<?php
// sys/wa/wa_helper.php
// Helper WA global — di-require dari index.php agar tersedia di semua modul

if (!function_exists('kirimWA')):

// ══════════════════════════════════════════════════
//  deferWA — simpan ke antrian memory, kirim setelah
//  response ke browser sudah dikirim (shutdown hook)
//
//  Cara kerja:
//  1. deferWA() kumpulkan WA yang mau dikirim
//  2. Response::success() → exit dipanggil
//  3. PHP shutdown function otomatis jalan SETELAH exit
//  4. fastcgi_finish_request() tutup koneksi browser dulu
//  5. Baru kirimWA() satu per satu — user tidak kena delay
// ══════════════════════════════════════════════════

$_WA_DEFERRED = [];  // Antrian di-memory selama 1 request

function deferWA(string $nomor, string $pesan): void {
    global $_WA_DEFERRED;

    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) return;

    $nomor = preg_replace('/[^0-9]/', '', $nomor);
    if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
    if (strlen($nomor) < 10) return;

    $_WA_DEFERRED[] = ['nomor' => $nomor, 'pesan' => $pesan];
    _registerWAShutdown();
}

function deferWABulk(array $targets, string $pesan): void {
    foreach ($targets as $t) {
        deferWA($t['nomor'] ?? '', $pesan);
    }
}

function _registerWAShutdown(): void {
    static $registered = false;
    if ($registered) return;
    $registered = true;

    register_shutdown_function(function () {
        global $_WA_DEFERRED;
        if (empty($_WA_DEFERRED)) return;

        // Tutup koneksi browser sebelum proses WA
        // fastcgi_finish_request() tersedia di PHP-FPM (SLEMP/OpenResty/Nginx)
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        ignore_user_abort(true);
        set_time_limit(120);

        foreach ($_WA_DEFERRED as $wa) {
            kirimWA($wa['nomor'], $wa['pesan']);
        }
    });
}

// ══════════════════════════════════════════════════
//  kirimWA — kirim langsung via Fonnte
//  Delay ditangani Fonnte di sisi mereka (parameter delay)
//  Default delay 3-7 detik — aman dari rate limit WA
// ══════════════════════════════════════════════════
function kirimWA(string $nomor, string $pesan, array $extra = [], string $modul = '', ?int $refId = null): array {
    $cfg = DB::table('wa_settings')->first();

    if (!$cfg || empty($cfg['token'])) {
        return ['success' => false, 'message' => 'Token Fonnte belum dikonfigurasi'];
    }
    if (!(bool)$cfg['is_active']) {
        return ['success' => false, 'message' => 'Integrasi WhatsApp tidak aktif'];
    }

    // Normalisasi nomor
    $nomor = preg_replace('/[^0-9]/', '', $nomor);
    if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
    if (strlen($nomor) < 10) return ['success' => false, 'message' => 'Nomor tidak valid'];

    $fields = array_merge([
        'target'      => $nomor,
        'message'     => $pesan,
        'countryCode' => '62',
        'delay'       => '3-7',  // Fonnte delay 3-7 detik sebelum kirim — aman anti-ban
        'typing'      => true,   // Simulasi mengetik biar lebih natural
    ], $extra);

    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $fields,
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => 'cURL error: ' . $err];

    $json = json_decode($resp, true);
    $ok   = ($json['status'] ?? false) === true;

    // Log opsional ke wa_log kalau tabelnya ada
    try {
        DB::table('wa_log')->insert([
            'nomor'  => $nomor,
            'pesan'  => mb_substr($pesan, 0, 255),
            'status' => $ok ? 'sent' : 'failed',
            'reason' => $json['reason'] ?? null,
            'id_msg' => $json['id']     ?? null,
        ]);
    } catch (\Throwable $e) {}

    return [
        'success' => $ok,
        'message' => $json['reason'] ?? '',
        'id'      => $json['id']     ?? null,
        'raw'     => $json,
    ];
}

// ══════════════════════════════════════════════════
//  kirimWABulk — kirim ke banyak nomor
//  Fonnte handle delay antar target di sisi mereka
// ══════════════════════════════════════════════════
function kirimWABulk(array $targets, string $pesan, string $modul = ''): array {
    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) {
        return ['success' => false, 'message' => 'WA tidak aktif'];
    }

    // Format target Fonnte: "628xx|Nama,628xx|Nama2"
    // Fonnte kirim satu-satu ke tiap target dengan delay yang diset
    $targetStr = implode(',', array_filter(array_map(function($t) {
        $nomor = preg_replace('/[^0-9]/', '', $t['nomor'] ?? '');
        if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
        if (strlen($nomor) < 10) return null;
        $nama = $t['nama'] ?? '';
        return $nama ? "{$nomor}|{$nama}" : $nomor;
    }, $targets)));

    if (!$targetStr) return ['success' => false, 'message' => 'Tidak ada nomor valid'];

    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => [
            'target'      => $targetStr,
            'message'     => $pesan,
            'countryCode' => '62',
            'delay'       => '300', // 5 menit antar penerima — Fonnte stagger otomatis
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
    if (!($json['status'] ?? false)) return null;
    return in_array($nomor, $json['registered'] ?? []);
}

function _fonnte_reason(string $reason): string {
    return match(strtolower(trim($reason))) {
        'token invalid'               => 'Token tidak valid — cek kembali token di dashboard Fonnte',
        'device disconnected',
        'device already disconnected' => 'Device WhatsApp tidak terhubung — scan ulang QR Code di dashboard Fonnte',
        'device already connect'      => 'Device sudah terhubung',
        'target required'             => 'Nomor tujuan tidak boleh kosong',
        'target invalid'              => 'Nomor tujuan tidak valid',
        'id required'                 => 'ID pesan wajib diisi',
        'not registered'              => 'Nomor tidak terdaftar di WhatsApp',
        default                       => $reason ?: 'Terjadi kesalahan, coba lagi',
    };
}


// ══════════════════════════════════════════════════
//  queueWA — push ke wa_queue (non-blocking)
//  Response ke user langsung, WA dikirim background
// ══════════════════════════════════════════════════
function queueWA(string $nomor, string $pesan, string $modul = '', ?int $refId = null): bool {
    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) return false;

    $nomor = preg_replace('/[^0-9]/', '', $nomor);
    if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
    if (strlen($nomor) < 10) return false;

    try {
        DB::table('wa_queue')->insert([
            'nomor'      => $nomor,
            'pesan'      => $pesan,
            'modul'      => $modul ?: null,
            'ref_id'     => $refId,
            'status'     => 'pending',
            'attempts'   => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        _triggerQueueBackground();
        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

function queueWABulk(array $targets, string $pesan, string $modul = ''): int {
    $cfg = DB::table('wa_settings')->first();
    if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) return 0;

    $count = 0;
    foreach ($targets as $t) {
        $nomor = preg_replace('/[^0-9]/', '', $t['nomor'] ?? '');
        if (str_starts_with($nomor, '0')) $nomor = '62' . substr($nomor, 1);
        if (strlen($nomor) < 10) continue;
        try {
            DB::table('wa_queue')->insert([
                'nomor'      => $nomor,
                'pesan'      => $pesan,
                'modul'      => $modul ?: null,
                'status'     => 'pending',
                'attempts'   => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $count++;
        } catch (\Throwable $e) {}
    }
    if ($count > 0) _triggerQueueBackground();
    return $count;
}

// ── Trigger processor di background (fire and forget) ──
function _triggerQueueBackground(): void {
    $script = dirname(__DIR__) . '/wa/wa_queue_processor.php';
    if (!file_exists($script)) return;
    // Cek apakah ada lock (sudah berjalan)
    $lockFile = sys_get_temp_dir() . '/wa_queue_processor.lock';
    if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 60) return; // sudah running
    // Fire & forget — tidak tunggu output
    $cmd = PHP_BINARY . ' ' . escapeshellarg($script) . ' > /dev/null 2>&1 &';
    exec($cmd);
}

endif;
