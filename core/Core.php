<?php
// ============================================================
//  core/Auth.php — Session Authentication
// ============================================================
class Auth {

    private static string $SESS_KEY = 'absensi_user';

    public static function start(): void {
        if (session_status() !== PHP_SESSION_NONE) return;

        // Simpan session di /tmp agar ringan & pasti writable
        $tmpPath = sys_get_temp_dir();
        if (is_writable($tmpPath)) session_save_path($tmpPath);

        $cfg = require __DIR__ . '/../config/app.php';
        ini_set('session.gc_maxlifetime', $cfg['session_expire']);
        ini_set('session.cookie_lifetime', $cfg['session_expire']);

        session_name($cfg['session_name'] ?? 'absensi_sess');
        session_set_cookie_params([
            'lifetime' => (int)$cfg['session_expire'],
            'path'     => '/',
            'secure'   => false,   // set true jika HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // ── Cookie remember login (7 hari) ───────────────────
        // Jika session hilang tapi cookie masih ada, restore
        if (empty($_SESSION[self::$SESS_KEY]) && !empty($_COOKIE['absensi_remember'])) {
            $token = $_COOKIE['absensi_remember'];
            $user  = DB::table('users')->where('remember_token', $token)->where('is_active', 1)->first();
            if ($user) {
                self::_setSession($user);
            }
        }
    }

    private static function _setSession(array $user): void {
        $_SESSION[self::$SESS_KEY] = [
            'id'      => $user['id'],
            'nama'    => $user['nama'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'nip'     => $user['nip']     ?? null,
            'unit_id' => $user['unit_id'] ?? null,
            'login_at'=> time(),
        ];
    }

    public static function login(array $user, bool $remember = false): void {
        self::start();
        session_regenerate_id(true);
        self::_setSession($user);

        // Cookie remember 7 hari
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            DB::table('users')->where('id', $user['id'])->update(['remember_token' => $token]);
            setcookie('absensi_remember', $token, [
                'expires'  => time() + (7 * 86400),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        // last_login — skip jika kolom belum ada
        try {
            DB::table('users')->where('id', $user['id'])->update(['last_login' => date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {}
    }

    public static function logout(): void {
        self::start();
        // Hapus remember cookie
        if (!empty($_COOKIE['absensi_remember'])) {
            $token = $_COOKIE['absensi_remember'];
            try { DB::table('users')->where('remember_token', $token)->update(['remember_token' => null]); } catch(\Throwable $e){}
            setcookie('absensi_remember', '', time() - 3600, '/');
        }
        $_SESSION = [];
        session_destroy();
    }

    public static function check(): bool {
        self::start();
        return !empty($_SESSION[self::$SESS_KEY]['id']);
    }

    public static function user(): ?array {
        if (!self::check()) return null;
        $id = (int)$_SESSION[self::$SESS_KEY]['id'];
        try {
            $u = DB::table('users')->where('id', $id)->where('is_active', 1)->first();
        } catch (\Throwable $e) { return null; }
        if (!$u) return null;
        try {
            $unit = $u['unit_id'] ? DB::table('units')->where('id', (int)$u['unit_id'])->first() : null;
            $u['nama_unit'] = $unit['nama'] ?? null;
        } catch (\Throwable $e) { $u['nama_unit'] = null; }
        // Simpan flag has_face sebelum unset descriptor
        $u['has_face'] = !empty($u['face_descriptor']);
        unset($u['password'], $u['face_descriptor']); // jangan expose descriptor ke view
        return $u;
    }

    public static function id(): ?int {
        return isset($_SESSION[self::$SESS_KEY]['id']) ? (int)$_SESSION[self::$SESS_KEY]['id'] : null;
    }

    public static function role(): ?string {
        return $_SESSION[self::$SESS_KEY]['role'] ?? null;
    }

    public static function is(string ...$roles): bool {
        return in_array(self::role(), $roles, true);
    }

    public static function guard(string ...$roles): void {
        if (!self::check()) {
            header('Location: /absensi/?page=login');
            exit;
        }
        if (!empty($roles) && !self::is(...$roles)) {
            header('Location: /absensi/?page=dashboard');
            exit;
        }
    }
}

// ============================================================
//  core/Response.php — HTTP Response Helper
// ============================================================
class Response {

    // ── JSON response (untuk endpoint) ───────────────────────
    public static function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'Berhasil'): void {
        self::json(['status' => 'success', 'message' => $message, 'data' => $data]);
    }

    public static function error(string $message = 'Terjadi kesalahan', int $code = 400, mixed $data = null): void {
        self::json(['status' => 'error', 'message' => $message, 'data' => $data], $code);
    }

    public static function unauthorized(string $msg = 'Tidak terautentikasi'): void {
        self::error($msg, 401);
    }

    public static function forbidden(string $msg = 'Akses ditolak'): void {
        self::error($msg, 403);
    }

    public static function notFound(string $msg = 'Data tidak ditemukan'): void {
        self::error($msg, 404);
    }

    // ── Redirect ─────────────────────────────────────────────
    public static function redirect(string $url): never {
        header("Location: $url");
        exit;
    }

    // ── Render view ──────────────────────────────────────────
    public static function view(string $view, array $data = []): void {
        extract($data);
        $file = __DIR__ . "/../views/{$view}.php";
        if (!file_exists($file)) {
            http_response_code(404);
            echo "View tidak ditemukan: $view";
            exit;
        }
        require $file;
        exit;
    }
}

// ============================================================
//  core/Request.php — Input Handler
// ============================================================
class Request {

    // ── GET / POST / semua ───────────────────────────────────
    public static function get(string $key, mixed $default = null): mixed {
        return $_GET[$key] ?? $default;
    }

    public static function post(string $key, mixed $default = null): mixed {
        return $_POST[$key] ?? $default;
    }

    public static function input(string $key, mixed $default = null): mixed {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public static function all(): array {
        return array_merge($_GET, $_POST);
    }

    // ── JSON body (dari fetch/AJAX) ───────────────────────────
    public static function json(): array {
        static $data = null;
        if ($data === null) {
            $raw  = file_get_contents('php://input');
            $data = json_decode($raw, true) ?? [];
        }
        return $data;
    }

    public static function jsonKey(string $key, mixed $default = null): mixed {
        return self::json()[$key] ?? $default;
    }

    // ── Method ───────────────────────────────────────────────
    public static function method(): string {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function isPost(): bool   { return self::method() === 'POST'; }
    public static function isGet(): bool    { return self::method() === 'GET'; }
    public static function isAjax(): bool   { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'; }

    // ── Sanitize ─────────────────────────────────────────────
    public static function clean(string $val): string {
        return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
    }

    public static function int(string $key, int $default = 0): int {
        return (int)self::input($key, $default);
    }

    // ── Validasi simpel ──────────────────────────────────────
    public static function validate(array $rules): array {
        $data   = array_merge($_POST, self::json());
        $errors = [];
        foreach ($rules as $field => $rule) {
            $ruleList = explode('|', $rule);
            $val      = $data[$field] ?? null;
            foreach ($ruleList as $r) {
                if ($r === 'required' && empty($val)) {
                    $errors[$field] = "$field wajib diisi";
                } elseif (str_starts_with($r, 'min:')) {
                    $min = (int)substr($r, 4);
                    if (strlen((string)$val) < $min)
                        $errors[$field] = "$field minimal $min karakter";
                } elseif ($r === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "$field harus berformat email";
                } elseif ($r === 'numeric' && !is_numeric($val)) {
                    $errors[$field] = "$field harus berupa angka";
                }
            }
        }
        return $errors;
    }

    // ── File upload ──────────────────────────────────────────
    public static function file(string $key): ?array {
        return $_FILES[$key] ?? null;
    }

    public static function uploadFile(string $key, string $destDir, array $allowedTypes = ['image/jpeg','image/png','image/webp']): array {
        $file = self::file($key);
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'File tidak valid'];
        }
        if (!in_array($file['type'], $allowedTypes)) {
            return ['ok' => false, 'message' => 'Tipe file tidak diizinkan'];
        }
        $cfg = require __DIR__ . '/../config/app.php';
        if ($file['size'] > $cfg['max_upload_mb'] * 1024 * 1024) {
            return ['ok' => false, 'message' => "Ukuran file maksimal {$cfg['max_upload_mb']}MB"];
        }
        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('upload_', true) . '.' . $ext;
        $destPath = rtrim($destDir, '/') . '/' . $filename;
        if (!is_dir($destDir)) mkdir($destDir, 0775, true);
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return ['ok' => false, 'message' => 'Gagal menyimpan file'];
        }
        return ['ok' => true, 'filename' => $filename, 'path' => $destPath];
    }
}

// ============================================================
//  core/Helper.php — Fungsi Pembantu
// ============================================================

// Hashing password
function hashPassword(string $pass): string {
    return password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
}
function verifyPassword(string $pass, string $hash): bool {
    return password_verify($pass, $hash);
}

// Format tanggal Indonesia
function tglIndo(string $date, bool $withTime = false): string {
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $ts    = strtotime($date);
    $str   = date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withTime ? $str . ' ' . date('H:i', $ts) : $str;
}

// Selisih menit antara dua waktu
function selisihMenit(string $dari, string $ke): int {
    return (int)round((strtotime($ke) - strtotime($dari)) / 60);
}

// Haversine distance (GPS)
function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $R    = 6371000; // meter
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a    = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng/2)**2;
    return $R * 2 * atan2(sqrt($a), sqrt(1-$a));
}

// Notifikasi helper
function kirimNotif(int $userId, string $judul, string $pesan, string $tipe, ?int $refId = null, ?string $refTipe = null): void {
    DB::table('notifikasi')->insert([
        'user_id'        => $userId,
        'judul'          => $judul,
        'pesan'          => $pesan,
        'tipe'           => $tipe,
        'referensi_id'   => $refId,
        'referensi_tipe' => $refTipe,
    ]);
}

// Flash message (simpan ke session)
function flash(string $type, string $message): void {
    Auth::start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash(): ?array {
    Auth::start();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ── Activity Log ─────────────────────────────────────────────
function logActivity(?int $userId, string $aksi, string $modul = '', string $deskripsi = ''): void {
    try {
        $ua      = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip      = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        $ip      = explode(',', $ip)[0];

        // Parse device/browser/os sederhana
        $device  = 'Desktop';
        $browser = 'Other';
        $os      = 'Other';

        if (preg_match('/(tablet|ipad|playbook|silk)/i', $ua)) $device = 'Tablet';
        elseif (preg_match('/(mobile|android|iphone|ipod|blackberry|phone)/i', $ua)) $device = 'Mobile';

        if (preg_match('/Chrome\/[\d.]+/i', $ua) && !preg_match('/Edg\//i', $ua)) $browser = 'Chrome';
        elseif (preg_match('/Firefox\/[\d.]+/i', $ua)) $browser = 'Firefox';
        elseif (preg_match('/Safari\/[\d.]+/i', $ua) && !preg_match('/Chrome/i', $ua)) $browser = 'Safari';
        elseif (preg_match('/Edg\/[\d.]+/i', $ua)) $browser = 'Edge';
        elseif (preg_match('/MSIE|Trident/i', $ua)) $browser = 'IE';

        if (preg_match('/windows/i', $ua)) $os = 'Windows';
        elseif (preg_match('/android/i', $ua)) $os = 'Android';
        elseif (preg_match('/iphone|ipad|ipod/i', $ua)) $os = 'iOS';
        elseif (preg_match('/linux/i', $ua)) $os = 'Linux';
        elseif (preg_match('/macintosh|mac os/i', $ua)) $os = 'macOS';

        DB::table('activity_log')->insert([
            'user_id'    => $userId,
            'aksi'       => mb_substr($aksi, 0, 100),
            'modul'      => mb_substr($modul, 0, 50),
            'deskripsi'  => mb_substr($deskripsi, 0, 500),
            'ip_address' => mb_substr($ip, 0, 45),
            'user_agent' => mb_substr($ua, 0, 255),
            'device'     => $device,
            'browser'    => $browser,
            'os'         => $os,
        ]);
    } catch (\Throwable $e) {
        // Jangan sampai log error merusak flow utama
    }
}
