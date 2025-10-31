<?php
require 'functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf($_POST['csrf'] ?? '')) {
    header("Location: index.php"); exit;
}
$id = (int)($_POST['juego_id'] ?? 0);
$cant = max(1, (int)($_POST['cantidad'] ?? 1));
$stmt = $pdo->prepare("SELECT stock FROM juegos WHERE id = ?");
$stmt->execute([$id]); $g = $stmt->fetch();
if(!$g || $g['stock'] < 1) { $_SESSION['flash'] = "Ya no hay stock."; header("Location: index.php"); exit; }
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if(!isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id] = 0;
$_SESSION['cart'][$id] += $cant;
$_SESSION['flash'] = "Agregado al carrito.";
header("Location: cart.php");
exit;
