<?php
require 'functions.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) $errors[] = "Solicitud inválida.";
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = filter_var(trim($_POST['correo'] ?? ''), FILTER_SANITIZE_EMAIL);
    $clave = $_POST['clave'] ?? '';
    if (!$nombre) $errors[] = "Nombre requerido.";
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $errors[] = "Correo inválido.";
    if (strlen($clave) < 6) $errors[] = "La contraseña debe tener al menos 6 caracteres.";
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $stmt->execute([$correo]);
        if ($stmt->fetch()) $errors[] = "Correo ya registrado.";
        else {
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO usuarios (nombre, correo, clave) VALUES (?,?,?)");
            $ins->execute([$nombre, $correo, $hash]);
            $_SESSION['flash'] = "Cuenta creada. Inicia sesión.";
            header("Location: login.php"); exit;
        }
    }
}
?>
<!DOCTYPE html><html lang="es">
  <head><meta charset="utf-8">
  <link rel="stylesheet" href="css/styles.css"><title>Registro</title></head><body>
<div class="form-card">
  <h2>Crear cuenta</h2>
  <?php if($errors) foreach($errors as $e) echo "<div class='error'>".e($e)."</div>"; ?>
  <form method="POST">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input name="nombre" placeholder="Tu nombre" required>
    <input name="correo" type="email" placeholder="Correo" required>
    <input name="clave" type="password" placeholder="Contraseña (mín 6)" required>
    <button class="btn btn-primary">Registrar</button>
  </form>
  <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</div>
</body></html>
