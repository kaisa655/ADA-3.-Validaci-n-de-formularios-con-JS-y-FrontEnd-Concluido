<?php
declare(strict_types=1);

/*
 * Configuración de PublicArcade.
 * Local: XAMPP suele utilizar localhost / root / contraseña vacía.
 * Hosting: define DB_HOST, DB_NAME, DB_USER y DB_PASS como variables de entorno.
 * No publiques contraseñas reales en GitHub.
 */
function variable_entorno(string $nombre, string $predeterminado = ''): string {
    $valor = getenv($nombre);
    return $valor === false ? $predeterminado : $valor;
}

define('DB_HOST', variable_entorno('DB_HOST', 'localhost'));
define('DB_NAME', variable_entorno('DB_NAME', 'publicarcade'));
define('DB_USER', variable_entorno('DB_USER', 'root'));
define('DB_PASS', variable_entorno('DB_PASS', ''));
define('BASE_URL', variable_entorno('BASE_URL', ''));
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/portadas');

// Configuración segura de sesiones antes de session_start().
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('PUBLICARCADESESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}
