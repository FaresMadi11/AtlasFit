<?php
// index.php – Router principal de Xprod Fit
declare(strict_types=1);
// OPcache permanece activo entre peticiones para respuesta instantánea en producción.

// ── 1. Cargar variables de entorno (PRIMERO de todo) ──────────
require __DIR__ . '/core/env.php';
loadEnv(__DIR__ . '/.env');

// ── 2. Detección temprana de HTTPS (Render / Cloudflare proxy) ─
$isHttps = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
    (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower((string)$_SERVER['HTTP_FRONT_END_HTTPS']) !== 'off') ||
    (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
);

// ── 3. Configuración de sesión segura y persistente (90 días como app nativa) ─
$sessionLifetime = 7776000; // 90 días
ini_set('session.use_strict_mode',   '1');
ini_set('session.cookie_httponly',   '1');
ini_set('session.cookie_samesite',   'Lax');
ini_set('session.cookie_lifetime',   (string)$sessionLifetime);
ini_set('session.gc_maxlifetime',    (string)$sessionLifetime);
if ($isHttps) {
    ini_set('session.cookie_secure', '1');
}
session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();
$_SESSION['_initiated'] = true;
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── 4. Constantes globales y detección dinámica de entorno ──────
$protocol = $isHttps ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Detectar automáticamente la subcarpeta del proyecto (ej: /Xprod Fit o '' si está en la raíz)
$rawScriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir    = str_replace('\\', '/', $rawScriptDir);
$basePath     = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
$autoUrl      = $protocol . $host . $basePath;

$envUrl       = env('APP_URL', '');
$finalUrl     = !empty($envUrl) ? rtrim($envUrl, '/') : rtrim($autoUrl, '/');

define('APP_URL',   $finalUrl);
define('BASE_URL',  $finalUrl);
define('BASE_PATH', $basePath);
define('BASE_DIR',  __DIR__);
define('APP_ENV',   env('APP_ENV', 'development'));

// Zona horaria ÚNICA (fuente de verdad de "hoy" para PHP y MySQL; ver getDB()).
// Sobrescribible con APP_TIMEZONE en .env si el servidor/usuarios cambian de región.
define('APP_TIMEZONE', env('APP_TIMEZONE', 'America/Caracas'));
date_default_timezone_set(APP_TIMEZONE);

// ── 4. Núcleo de la aplicación (servicios pesados con carga perezosa bajo demanda) ──
require BASE_DIR . '/config/database.php';
require BASE_DIR . '/core/helpers.php';
require BASE_DIR . '/core/media_storage.php';
require BASE_DIR . '/core/csrf.php';
require BASE_DIR . '/core/rate_limiter.php';
require BASE_DIR . '/core/security.php';

spl_autoload_register(static function (string $class): void {
    static $map = [
        'DocumentParser'     => '/core/DocumentParser.php',
        'GeminiService'      => '/core/GeminiService.php',
        'BackupService'      => '/core/BackupService.php',
        'ExcelExportService' => '/core/ExcelExportService.php',
        'CatalogoService'    => '/core/CatalogoService.php',
        'ImportadorService'  => '/core/ImportadorService.php',
        'WebAuthnService'    => '/core/WebAuthnService.php',
        'SimpleXLSX'         => '/core/SimpleXLSX.php',
    ];
    if (isset($map[$class])) {
        $file = BASE_DIR . $map[$class];
        if (is_file($file)) {
            require_once $file;
        }
    }
});

// Compresión Gzip de respaldo para respuestas HTML/JSON cuando el servidor web no la aplica
$rawRouteCheck = trim((string)($_GET['route'] ?? ''), '/');
$isBinaryRoute = str_starts_with($rawRouteCheck, 'uploads/')
    || str_starts_with($rawRouteCheck, 'public/uploads/')
    || str_starts_with($rawRouteCheck, 'assets/img/tienda/');
if (
    !$isBinaryRoute
    && PHP_SAPI !== 'cli'
    && extension_loaded('zlib')
    && !ini_get('zlib.output_compression')
    && !headers_sent()
    && ob_get_level() === 0
    && str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')
) {
    ob_start('ob_gzhandler');
}

addSecurityHeaders($isHttps);

// Restaurar sesión persistente automáticamente si el usuario cerró la app de "Recientes"
xpRestoreRememberSession();

// ── 5. Router ──────────────────────────────────────────────────
$route   = trim($_GET['route'] ?? '', '/');

// Cerrar o bloquear sesión automáticamente tras 15 minutos de inactividad real
// (antes de servir comprobantes privados respaldados)
xpEnforceIdleTimeout($route);

if ($route !== '') {
    intentarServirMediaRespaldado($route);
}
if ($route === '') {
    if (!empty($_SESSION['user_id'])) {
        $rolSes = $_SESSION['rol'] ?? '';
        $route = $rolSes === 'admin'
            ? 'admin/dashboard'
            : ($rolSes === 'entrenador' ? 'entrenador/dashboard' : 'cliente/dashboard');
    } else {
        $route = 'auth/login';
    }
}

$segment = explode('/', $route);
$area    = $segment[0] ?? '';   // auth | admin | entrenador | cliente | legal
$action  = $segment[1] ?? '';   // login | dashboard | privacidad | etc.

try {
    match($area) {
        'auth'       => (require BASE_DIR . '/controllers/AuthController.php'),
        'admin'      => (require BASE_DIR . '/controllers/AdminController.php'),
        'entrenador' => (require BASE_DIR . '/controllers/EntrenadorController.php'),
        'cliente'    => (require BASE_DIR . '/controllers/ClienteController.php'),
        'public'     => (require BASE_DIR . '/controllers/PublicController.php'),
        'legal'      => (require BASE_DIR . '/controllers/LegalController.php'),
        default      => http_response_code(404) && require BASE_DIR . '/views/errors/404.php',
    };
} catch (Throwable $e) {
    error_log('[Xprod Fit] Error no capturado: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

    if (env('APP_DEBUG', false)) {
        echo '<pre style="background:#1a1a2e;color:#e94560;padding:20px;font-size:13px;">';
        echo '<strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . "\n";
        echo '<strong>Archivo:</strong> ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . "\n";
        echo htmlspecialchars($e->getTraceAsString());
        echo '</pre>';
    } else {
        http_response_code(500);
        require BASE_DIR . '/views/errors/500.php';
    }
}
