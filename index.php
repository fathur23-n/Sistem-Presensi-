<?php
ob_start();

define('ROOT', __DIR__);
date_default_timezone_set('Asia/Jakarta');

// Load config & core dulu
$cfg = require_once ROOT . '/config/app.php';
$debug = (bool)($cfg['debug'] ?? false);

// Load ErrorHandler PERTAMA sebelum apapun
require ROOT . '/core/ErrorHandler.php';

// Deteksi apakah request API
$_uri_tmp = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$_uri_tmp = rtrim(preg_replace('#^/absensi#', '', $_uri_tmp), '/') ?: '/';
$_seg_tmp = array_values(array_filter(explode('/', ltrim($_uri_tmp, '/'))));
$_isApi   = in_array($_seg_tmp[0] ?? '', ['app', 'sys', 'v1']);

// Register error handler (sebelum require file lain)
ErrorHandler::register($debug, $_isApi);

require ROOT . '/core/DB.php';
require ROOT . '/core/Core.php';
require ROOT . '/sys/wa/wa_helper.php';

// ── Routing ──────────────────────────────────────────────────
Auth::start();

$uri      = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri      = rtrim(preg_replace('#^/absensi#', '', $uri), '/') ?: '/';
$method   = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$segments = array_values(array_filter(explode('/', ltrim($uri, '/'))));
$module   = $segments[0] ?? '';
$action   = $segments[1] ?? '';
$subact   = $segments[2] ?? '';

// ── API Endpoint ──────────────────────────────────────────────
if (in_array($module, ['app', 'sys', 'v1'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');

    if ($action !== 'auth' && !Auth::check()) {
        // Kiosk endpoints boleh tanpa session — IP guard ada di handler
        $isOnsiteRoute = ($action === 'absensi' && str_starts_with($subact, 'onsite'))
                      || ($action === 'kiosk');
        if (!$isOnsiteRoute) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang', 'data' => null]);
            exit;
        }
    }

    $handlerFile = $module === 'sys'
        ? ROOT . "/sys/{$action}/{$action}.php"
        : ROOT . "/app/{$action}/{$action}.php";

    if (!file_exists($handlerFile)) {
        echo json_encode(['status' => 'error', 'message' => "Modul '{$action}' tidak ditemukan", 'data' => null]);
        exit;
    }

    require $handlerFile;

    $subactClean = str_replace('-', '_', $subact);
    $fn1 = strtolower($method) . '_' . ($subactClean ?: 'index');
    $fn2 = 'handle_' . ($subactClean ?: 'index');

    // Log API call
    if ($method !== 'GET' && Auth::check() && $action !== 'auth') {
        try { logActivity(Auth::id(), strtoupper($method) . ' ' . $subact, $action, ''); } catch (\Throwable $e) {}
    }

    if (function_exists($fn1)) $fn1();
    elseif (function_exists($fn2)) $fn2();
    else echo json_encode(['status' => 'error', 'message' => "Aksi '{$subact}' tidak ditemukan di modul '{$action}'", 'data' => null]);
    exit;
}

// ── View / Page ───────────────────────────────────────────────
$page = $_GET['page'] ?? 'login';

if ($page === 'logout') {
    try { logActivity(Auth::id(), 'Logout', 'auth', ''); } catch (\Throwable $e) {}
    Auth::logout();
    header('Location: /absensi/?page=login');
    exit;
}

if (!in_array($page, ['login', 'onsite']) && !Auth::check()) {
    header('Location: /absensi/?page=login');
    exit;
}
if ($page === 'login' && Auth::check()) {
    header('Location: /absensi/?page=dashboard');
    exit;
}

// Log page visit
if (Auth::check() && !in_array($page, ['login', 'dashboard'])) {
    try { logActivity(Auth::id(), 'Visit ' . $page, $page, ''); } catch (\Throwable $e) {}
}

// Validasi nama page (cegah path traversal)
$page     = preg_replace('/[^a-z0-9\-]/', '', $page);
$viewFile = ROOT . "/views/{$page}.php";
if (!file_exists($viewFile)) {
    $viewFile = ROOT . '/views/404.php';
}

if (in_array($page, ['login', 'onsite'])) {
    ob_clean();
    require $viewFile;
    ob_end_flush();
    exit;
}

ob_clean();
require ROOT . '/views/layout/header.php';
require $viewFile;
require ROOT . '/views/layout/footer.php';
ob_end_flush();
