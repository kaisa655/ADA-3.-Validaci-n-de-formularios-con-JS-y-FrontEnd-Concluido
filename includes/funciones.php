<?php
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.gc_maxlifetime', '1800');
    session_start();
}

// Cierre automático por 30 minutos de inactividad.
if (!empty($_SESSION['usuario_id'])) {
    $ultimaActividad = (int)($_SESSION['ultima_actividad'] ?? time());
    if (time() - $ultimaActividad > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['tipo' => 'warning', 'texto' => 'Tu sesión expiró por inactividad. Inicia sesión nuevamente.'];
    }
}
$_SESSION['ultima_actividad'] = time();

// Encabezados básicos de protección para las respuestas HTML.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

require_once __DIR__ . '/conexion.php';

function e(?string $valor): string {
    return htmlspecialchars($valor ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirigir(string $ruta): never {
    header('Location: ' . $ruta);
    exit;
}

function usuario_autenticado(): bool {
    return isset($_SESSION['usuario_id']) && (int)$_SESSION['usuario_id'] > 0;
}

function requerir_login(): void {
    if (!usuario_autenticado()) {
        $_SESSION['flash'] = ['tipo' => 'warning', 'texto' => 'Inicia sesión para realizar esa acción.'];
        redirigir('login.php');
    }
}

function flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $tipos = ['success', 'danger', 'warning', 'info'];
        $tipo = in_array($f['tipo'] ?? '', $tipos, true) ? $f['tipo'] : 'info';
        echo '<div class="alert alert-' . e($tipo) . ' alert-dismissible fade show" role="alert">'
            . e($f['texto'] ?? '') . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>';
        unset($_SESSION['flash']);
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function validar_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(403);
            exit('Solicitud no válida. Actualiza la página e inténtalo de nuevo.');
        }
    }
}

function url_http_valida(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $esquema = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($esquema, ['http', 'https'], true);
}

/** Guarda una portada después de validar error, tamaño, MIME y contenido real. */
function guardar_portada(array $archivo, array &$errores): ?string {
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errores[] = 'No se pudo subir la imagen. Verifica el archivo e inténtalo de nuevo.';
        return null;
    }
    if (!is_uploaded_file($archivo['tmp_name'] ?? '')) {
        $errores[] = 'El archivo recibido no es una carga válida.';
        return null;
    }
    if (($archivo['size'] ?? 0) <= 0 || $archivo['size'] > MAX_UPLOAD_SIZE) {
        $errores[] = 'La portada debe pesar como máximo 5 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $infoImagen = @getimagesize($archivo['tmp_name']);
    if (!isset($extensiones[$mime]) || $infoImagen === false) {
        $errores[] = 'La portada debe ser una imagen JPG, PNG o WEBP válida.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        $errores[] = 'No se pudo preparar la carpeta de portadas.';
        return null;
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $extensiones[$mime];
    if (!move_uploaded_file($archivo['tmp_name'], UPLOAD_DIR . '/' . $nombre)) {
        $errores[] = 'No se pudo guardar la portada en el servidor.';
        return null;
    }
    return $nombre;
}

function eliminar_portada(?string $nombre): void {
    if (!$nombre) return;
    $nombreSeguro = basename($nombre);
    $ruta = UPLOAD_DIR . '/' . $nombreSeguro;
    if (is_file($ruta)) @unlink($ruta);
}

function portada_url(?string $nombre): string {
    if ($nombre) return 'uploads/portadas/' . rawurlencode(basename($nombre));
    return 'https://placehold.co/640x360/171717/ff3434?text=PublicArcade';
}
