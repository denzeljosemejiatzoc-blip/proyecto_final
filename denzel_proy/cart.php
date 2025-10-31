<?php
require 'functions.php';
$cart = $_SESSION['cart'] ?? [];
$items = []; $total = 0.0;
if ($cart) {
    $ids = array_keys($cart);
    $in = implode(',', array_fill(0,count($ids),'?'));
    $stmt = $pdo->prepare("SELECT * FROM juegos WHERE id IN ($in)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $r){
        $qty = $cart[$r['id']];
        $r['qty'] = $qty;
        $r['subtotal'] = $qty * $r['precio'];
        $items[] = $r;
        $total += $r['subtotal'];
    }
}
?>
<!DOCTYPE html><html lang="es">
  <head><meta charset="utf-8">
<link rel="stylesheet" href="css/styles.css">
<title>Carrito</title></head>
<body>
<div class="cart-wrap">
  <h2>Carrito</h2>
  <?php if(!$items): ?>
    <p>Carrito vacío. <a href="index.php">Seguir comprando</a></p>
  <?php else: ?>
    <table style="width:100%; color:#fff;">
      <tr><th>Juego</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th>Acción</th></tr>
      <?php foreach($items as $it): ?>
        <tr>
          <td><?= e($it['titulo']) ?></td>
          <td>Q <?= number_format($it['precio'],2) ?></td>
          <td><?= (int)$it['qty'] ?></td>
          <td>Q <?= number_format($it['subtotal'],2) ?></td>
          <td>
            <form method="POST" action="cart.php" style="display:inline;">
              <input type="hidden" name="remove" value="<?= $it['id'] ?>">
              <button class="btn btn-outline">Quitar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr><td colspan="3"><strong>Total</strong></td><td colspan="2"><strong>Q <?= number_format($total,2) ?></strong></td></tr>
    </table>
    <a href="checkout.php" class="btn btn-primary">Finalizar compra</a>
  <?php endif; ?>
</div>
</body></html>

<?php
// manejar quitar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    $id = (int)$_POST['remove'];
    if (isset($_SESSION['cart'][$id])) unset($_SESSION['cart'][$id]);
    header("Location: cart.php"); exit;
}
?>
