<?php
require 'functions.php';
if (empty($_SESSION['user'])) { $_SESSION['flash'] = "Debes iniciar sesión para comprar."; header("Location: login.php"); exit; }

$cart = $_SESSION['cart'] ?? [];
if (!$cart) { header("Location: cart.php"); exit; }

$ids = array_keys($cart);
$in = implode(',', array_fill(0,count($ids),'?'));
$stmt = $pdo->prepare("SELECT * FROM juegos WHERE id IN ($in)");
$stmt->execute($ids);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = 0; foreach($rows as $r) $total += $r['precio'] * $cart[$r['id']];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) $errors[] = "Solicitud inválida.";
    $nombre = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if (!$nombre || !$telefono || !$direccion || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Completa todos los campos correctamente.";
    if (!$errors) {
        // crear orden
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare("INSERT INTO ordenes (usuario_id,nombre_envio,direccion,telefono,email,total) VALUES (?,?,?,?,?,?)");
            $ins->execute([$_SESSION['user']['id'], $nombre, $direccion, $telefono, $email, $total]);
            $orderId = $pdo->lastInsertId();
            $insItem = $pdo->prepare("INSERT INTO orden_items (orden_id,juego_id,cantidad,precio) VALUES (?,?,?,?)");
            $upd = $pdo->prepare("UPDATE juegos SET stock = stock - ?, ventas = ventas + ? WHERE id = ?");
            foreach($rows as $r) {
                $qty = $cart[$r['id']];
                $insItem->execute([$orderId, $r['id'], $qty, $r['precio']]);
                $upd->execute([$qty, $qty, $r['id']]);
            }
            $pdo->commit();

            // enviar pedido por WhatsApp
            $merchant = MERCHANT_PHONE; // define en functions.php
            $msg = "Nuevo pedido%0AOrden#: $orderId%0ACliente: ".rawurlencode($nombre)."%0ATel: ".rawurlencode($telefono)."%0ADirección: ".rawurlencode($direccion)."%0AItems:%0A";
            foreach($rows as $r) {
                $qty = $cart[$r['id']];
                $msg .= rawurlencode("- ".$r['titulo']." x".$qty." (Q".number_format($r['precio'],2).")%0A");
            }
            $msg .= rawurlencode("Total: Q".number_format($total,2));
            // limpiar carrito
            $_SESSION['cart'] = [];
            // redirigir a WhatsApp (web / app)
            $wa = "https://api.whatsapp.com/send?phone={$merchant}&text=".$msg;
            header("Location: $wa");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Error al procesar el pedido.";
        }
    }
}
?>
<!DOCTYPE html><html lang="es">
    <head>
    <meta charset="utf-8">
<link rel="stylesheet" href="css/styles.css">
<title>Checkout</title>
</head><body>
<div class="form-card">
  <h2>Información de envío y contacto</h2>
  <?php if($errors) foreach($errors as $er) echo "<div class='error'>".e($er)."</div>"; ?>
  <form method="POST">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input name="nombre" placeholder="Nombre completo" required>
    <input name="telefono" placeholder="Teléfono" required>
    <input name="email" type="email" placeholder="Correo" required>
    <textarea name="direccion" placeholder="Dirección de entrega" required></textarea>
    <p>Total a pagar: <strong>Q <?= number_format($total,2) ?></strong></p>
    <button class="btn btn-primary">Pedir pedido (Enviar por WhatsApp)</button>
  </form>
</div>
</body></html>
