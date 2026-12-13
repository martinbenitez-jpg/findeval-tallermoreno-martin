<?php
session_start();
// Subida de fotografías del vehículo que trae el cliente
include_once __DIR__ . '/config.php';

if (empty($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    $tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $tipo_real = finfo_file($finfo, $_FILES['foto']['tmp_name']);
    finfo_close($finfo);
    $nombre_seguro = basename($_FILES['foto']['name']);
    if (!in_array($tipo_real, $tipos_permitidos, true)) {
        $mensaje = 'Tipo de fichero no permitido';
    } else {
        $destino = RUTA_UPLOADS . '/' . $nombre_seguro;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
            $mensaje = 'Foto guardada: ' . htmlspecialchars($nombre_seguro);
        } else {
            $mensaje = 'No se pudo guardar la foto';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Subir foto — Taller Moreno</title></head>
<body>
  <h2>Foto del vehiculo</h2>
  <?php if ($mensaje) { echo '<p>' . $mensaje . '</p>'; } ?>
  <form method="post" action="subir.php" enctype="multipart/form-data">
    <input type="file" name="foto" accept="image/*">
    <button type="submit">Guardar</button>
  </form>
  <p><a href="panel.php">Volver al panel</a></p>
</body>
</html>
