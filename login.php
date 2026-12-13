<?php
// Acceso al panel del taller
include_once __DIR__ . '/db.php';

session_start();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, 'SELECT id, nombre, email, password FROM personal WHERE email = ?');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $fila = $res ? mysqli_fetch_assoc($res) : null;

    $ok = false;
    if ($fila) {
        $hash = $fila['password'];
        if (preg_match('/^[a-f0-9]{32}$/', $hash)) {
            // hash legado en MD5: validar y migrar a password_hash si coincide
            if (hash_equals($hash, md5($password))) {
                $ok = true;
                $nuevo = password_hash($password, PASSWORD_DEFAULT);
                $upd = mysqli_prepare($conn, 'UPDATE personal SET password = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'si', $nuevo, $fila['id']);
                mysqli_stmt_execute($upd);
            }
        } else {
            $ok = password_verify($password, $hash);
        }
    }

    if ($ok) {
        $_SESSION['usuario'] = $fila['nombre'];
        $_SESSION['usuario_id'] = $fila['id'];
        header('Location: panel.php');
        exit;
    }
    $error = 'Credenciales incorrectas';
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Acceso — Taller Moreno</title></head>
<body>
  <h2>Panel del taller — acceso</h2>
  <?php if ($error) { echo '<p style="color:red">' . $error . '</p>'; } ?>
  <form method="post" action="login.php">
    Email: <input type="text" name="email"><br><br>
    Clave: <input type="password" name="password"><br><br>
    <button type="submit">Entrar</button>
  </form>
  <p>Terminal del mostrador: <a href="/panel.php">entrar directo</a></p>
</body>
</html>
