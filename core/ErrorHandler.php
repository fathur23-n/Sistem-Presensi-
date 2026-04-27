<?php
class ErrorHandler {
    private static bool $debug=false; private static bool $isApi=false;
    public static function register(bool $debug=false, bool $isApi=false): void {
        self::$debug=$debug; self::$isApi=$isApi;
        set_error_handler([self::class,'handleError']);
        set_exception_handler([self::class,'handleException']);
        register_shutdown_function([self::class,'handleShutdown']);
    }
    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool {
        if (!(error_reporting()&$errno)) return false;
        throw new \ErrorException($errstr,0,$errno,$errfile,$errline);
    }
    public static function handleException(\Throwable $e): void {
        $msg=self::$debug?$e->getMessage().' in '.$e->getFile().':'.$e->getLine():'Terjadi kesalahan pada server.';
        if (self::$isApi) {
            if (!headers_sent()) { http_response_code(500); header('Content-Type: application/json'); }
            echo json_encode(['status'=>'error','message'=>$msg]);
        } else { http_response_code(500); echo "<h3>500</h3><p>".htmlspecialchars($msg)."</p>"; }
        exit;
    }
    public static function handleShutdown(): void {
        $e=error_get_last();
        if ($e&&in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR]))
            self::handleException(new \ErrorException($e['message'],0,$e['type'],$e['file'],$e['line']));
    }
}
