<?php
require 'functions.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) $err = "Solicitud inválida.";
    $correo = filter_var(trim($_POST['correo'] ?? ''), FILTER_SANITIZE_EMAIL);
    $clave = $_POST['clave'] ?? '';
    if ($correo && $clave) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ?");
        $stmt->execute([$correo]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($u && password_verify($clave, $u['clave'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $u;
            $_SESSION['flash'] = "Sesión iniciada como ".e($u['nombre']);
            header("Location: index.php"); exit;
        } else $err = "Correo o contraseña incorrectos.";
    } else $err = "Introduce tus credenciales.";
}
?>
<!DOCTYPE html><html lang="es">
  <head><meta charset="utf-8">
<link rel="stylesheet" href="css/styles.css">
<title>Login</title>
</head><body>
<div class="form-card">
  <h2>Iniciar sesión</h2>
  <?php if($err) echo "<div class='error'>".e($err)."</div>"; ?>
  <?php if(!empty($_SESSION['flash'])) { echo "<div class='success'>".e($_SESSION['flash'])."</div>"; unset($_SESSION['flash']); } ?>
  <form method="POST">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input name="correo" type="email" placeholder="Correo" required>
    <input name="clave" type="password" placeholder="Contraseña" required>
    <button class="btn btn-primary">Entrar</button>
  </form>
  <p>No tienes cuenta? <a href="register.php">Regístrate</a></p>
</div>
</body></html>
