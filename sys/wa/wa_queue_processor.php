<?php
/**
 * sys/wa/wa_queue_processor.php
 * 
 * Cron processor — proses antrian WA satu per satu dengan delay aman
 * 
 * Setup cron (crontab -e):
 *   * * * * * php /var/www/html/absensi/sys/wa/wa_queue_processor.php >> /var/log/wa_queue.log 2>&1
 * 
 * Atau via web cron (kalau tidak bisa akses crontab):
 *   GET /sys/wa/process-queue  (dilindungi cron_token)
 */

// ── Bootstrap ─────────────────────────────────────────────────
define('ROOT', dirname(__DIR__, 2));
define('CRON_MODE', true);

require ROOT . '/config/app.php';
require ROOT . '/core/DB.php';
require ROOT . '/core/Core.php';

// ── Config ────────────────────────────────────────────────────
const BATCH_SIZE   = 10;    // Maksimal pesan diproses per run cron
const DELAY_MIN    = 4;     // Detik minimum delay antar pesan
const DELAY_MAX    = 8;     // Detik maksimum delay antar pesan
const MAX_ATTEMPTS = 3;     // Maksimal percobaan ulang kalau gagal

// ── Lock file — cegah double run ──────────────────────────────
$lockFile = sys_get_temp_dir() . '/wa_queue_processor.lock';
if (file_exists($lockFile)) {
    $lockAge = time() - filemtime($lockFile);
    if ($lockAge < 120) {
        echo "[" . date('Y-m-d H:i:s') . "] Queue processor sudah berjalan (lock age: {$lockAge}s), skip.\n";
        exit(0);
    }
    // Lock lama (>2 menit), hapus dan lanjut
    unlink($lockFile);
}
file_put_contents($lockFile, getmypid());
register_shutdown_function(fn() => @unlink($lockFile));

// ── Ambil config WA ───────────────────────────────────────────
$cfg = DB::table('wa_settings')->first();
if (!$cfg || empty($cfg['token']) || !(bool)$cfg['is_active']) {
    echo "[" . date('Y-m-d H:i:s') . "] WA tidak aktif atau token kosong, processor berhenti.\n";
    exit(0);
}
$token = $cfg['token'];

// ── Ambil pending queue ───────────────────────────────────────
$queue = DB::table('wa_queue')
    ->where('status', 'pending')
    ->whereRaw('attempts < ?', [MAX_ATTEMPTS])
    ->orderBy('created_at', 'ASC')
    ->limit(BATCH_SIZE)
    ->get();

if (empty($queue)) {
    echo "[" . date('Y-m-d H:i:s') . "] Tidak ada antrian WA, selesai.\n";
    exit(0);
}

$total   = count($queue);
$success = 0;
$failed  = 0;

echo "[" . date('Y-m-d H:i:s') . "] Memproses {$total} pesan WA...\n";

foreach ($queue as $i => $item) {
    $id    = (int)$item['id'];
    $nomor = $item['nomor'];
    $pesan = $item['pesan'];

    // Tandai sedang diproses
    DB::table('wa_queue')->where('id', $id)->update([
        'status'   => 'processing',
        'attempts' => (int)$item['attempts'] + 1,
    ]);

    // Kirim ke Fonnte
    $result = _kirimFonnte($nomor, $pesan, $token);

    if ($result['success']) {
        DB::table('wa_queue')->where('id', $id)->update([
            'status'  => 'sent',
            'id_msg'  => $result['id'] ?? null,
            'reason'  => null,
            'sent_at' => date('Y-m-d H:i:s'),
        ]);
        echo "  [✓] #{$id} → {$nomor} OK" . ($result['id'] ? " (msg_id: {$result['id']})" : '') . "\n";
        $success++;
    } else {
        $attempts = (int)$item['attempts'] + 1;
        $newStatus = ($attempts >= MAX_ATTEMPTS) ? 'failed' : 'pending';
        DB::table('wa_queue')->where('id', $id)->update([
            'status'   => $newStatus,
            'reason'   => mb_substr($result['message'] ?? 'unknown', 0, 255),
            'attempts' => $attempts,
        ]);
        echo "  [✗] #{$id} → {$nomor} GAGAL: {$result['message']} (attempt {$attempts}/" . MAX_ATTEMPTS . ")\n";
        $failed++;

        // Kalau device disconnected, stop semua — tidak ada gunanya lanjut
        if (stripos($result['message'] ?? '', 'disconnect') !== false) {
            echo "  [!] Device disconnected — processor berhenti, sisa pesan tetap di queue.\n";
            break;
        }
    }

    // Delay acak antar pesan — kecuali pesan terakhir
    if ($i < $total - 1) {
        $delay = rand(DELAY_MIN, DELAY_MAX);
        echo "  [~] Tunggu {$delay} detik...\n";
        sleep($delay);
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Selesai. Sukses: {$success}, Gagal: {$failed}\n";

// ── Helper kirim langsung ke Fonnte ───────────────────────────
function _kirimFonnte(string $nomor, string $pesan, string $token): array {
    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => [
            'target'      => $nomor,
            'message'     => $pesan,
            'countryCode' => '62',
        ],
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => 'cURL: ' . $err];
    $json = json_decode($resp, true);
    return [
        'success' => ($json['status'] ?? false) === true,
        'message' => $json['reason'] ?? '',
        'id'      => $json['id']     ?? null,
    ];
}
