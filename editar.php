<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$uid = (int)$_SESSION['usuario_id'];
if (!$id || $id < 1) { http_response_code(404); exit('Identificador de juego no válido.'); }
$q = $conexion->prepare('SELECT * FROM juegos WHERE id=? AND usuario_id=?');
$q->bind_param('ii', $id, $uid);
$q->execute();
$j = $q->get_result()->fetch_assoc();
if (!$j) { http_response_code(404); exit('No se encontró el juego o no tienes permiso para editarlo.'); }

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $url = trim($_POST['url_juego'] ?? '');
    if (mb_strlen($titulo) < 3 || mb_strlen($titulo) > 120) $errores[] = 'El título debe tener entre 3 y 120 caracteres.';
    if (mb_strlen($descripcion) < 10 || mb_strlen($descripcion) > 3000) $errores[] = 'La descripción debe tener entre 10 y 3000 caracteres.';
    if (mb_strlen($categoria) < 2 || mb_strlen($categoria) > 50) $errores[] = 'La categoría no es válida.';
    if ($url !== '' && !url_http_valida($url)) $errores[] = 'El enlace debe comenzar con http:// o https://.';

    $nuevaPortada = null;
    if (!$errores && isset($_FILES['portada'])) $nuevaPortada = guardar_portada($_FILES['portada'], $errores);
    $portadaFinal = $nuevaPortada ?: $j['portada'];

    if (!$errores) {
        try {
            $u = $conexion->prepare('UPDATE juegos SET titulo=?,descripcion=?,categoria=?,url_juego=?,portada=? WHERE id=? AND usuario_id=?');
            $u->bind_param('sssssii', $titulo, $descripcion, $categoria, $url, $portadaFinal, $id, $uid);
            $u->execute();
            if ($nuevaPortada && $j['portada'] !== $nuevaPortada) eliminar_portada($j['portada']);
            $_SESSION['flash'] = ['tipo' => 'success', 'texto' => 'Los cambios se guardaron correctamente.'];
            redirigir('juego.php?id=' . $id);
        } catch (Throwable $e) {
            if ($nuevaPortada) eliminar_portada($nuevaPortada);
            error_log('PublicArcade update error: ' . $e->getMessage());
            $errores[] = 'No se pudieron guardar los cambios. Inténtalo nuevamente.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5"><div class="row justify-content-center"><div class="col-lg-8"><div class="info-card p-4 p-md-5"><p class="eyebrow">ADMINISTRAR PUBLICACIÓN</p><h1>Editar juego</h1>
<?php foreach ($errores as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label class="form-label">Nombre</label><input class="form-control mb-3" name="titulo" required maxlength="120" value="<?= e($_POST['titulo'] ?? $j['titulo']) ?>">
<label class="form-label">Descripción</label><textarea class="form-control mb-3" name="descripcion" rows="5" maxlength="3000" required><?= e($_POST['descripcion'] ?? $j['descripcion']) ?></textarea>
<label class="form-label">Categoría</label><input class="form-control mb-3" name="categoria" maxlength="50" required value="<?= e($_POST['categoria'] ?? $j['categoria']) ?>">
<label class="form-label">Enlace del juego</label><input class="form-control mb-3" type="url" name="url_juego" value="<?= e($_POST['url_juego'] ?? $j['url_juego']) ?>">
<label class="form-label">Cambiar portada (opcional)</label><input class="form-control mb-4" type="file" name="portada" accept="image/jpeg,image/png,image/webp">
<button class="btn btn-primary" type="submit">Guardar cambios</button> <a class="btn btn-outline-light" href="mis_juegos.php">Cancelar</a>
</form></div></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
