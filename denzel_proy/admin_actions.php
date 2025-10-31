<?php
require 'functions.php';
if (empty($_SESSION['user']) || $_SESSION['user']['rol'] !== 'admin') { header("Location: login.php"); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf($_POST['csrf'] ?? '')) { header("Location: admin.php"); exit; }
$action = $_POST['action'] ?? '';
if ($action === 'add_cat') {
    $cat = trim($_POST['cat'] ?? '');
    if ($cat) {
        $ins = $pdo->prepare("INSERT IGNORE INTO categorias (nombre) VALUES (?)");
        $ins->execute([$cat]);
    }
    header("Location: admin.php"); exit;
}
if ($action === 'add_game') {
    $titulo = trim($_POST['titulo'] ?? '');
    $desc = trim($_POST['descripcion'] ?? '');
    $req = trim($_POST['requisitos'] ?? '');
    $peso = trim($_POST['peso'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $cat = $_POST['categoria'] ?: null;
    $imagenName = null;
    if (!empty($_FILES['imagen']['name'])) {
        $f = $_FILES['imagen'];
        $allowed = ['image/jpeg','image/png','image/webp','image/avif'];
        if ($f['error'] === 0 && in_array($f['type'],$allowed) && $f['size'] <= 2*1024*1024) {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $imagenName = bin2hex(random_bytes(8)).".".$ext;
            move_uploaded_file($f['tmp_name'], __DIR__.'/uploads/'.$imagenName);
        }
    }
    $ins = $pdo->prepare("INSERT INTO juegos (titulo, descripcion, requisitos, peso, precio, stock, categoria_id, imagen) VALUES (?,?,?,?,?,?,?,?)");
    $ins->execute([$titulo,$desc,$req,$peso,$precio,$stock,$cat,$imagenName]);
    header("Location: admin.php"); exit;
}
if ($action === 'delete_game') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        $s = $pdo->prepare("SELECT imagen FROM juegos WHERE id = ?");
        $s->execute([$id]); $g = $s->fetch();
        if ($g && $g['imagen'] && file_exists(__DIR__.'/uploads/'.$g['imagen'])) unlink(__DIR__.'/uploads/'.$g['imagen']);
        $d = $pdo->prepare("DELETE FROM juegos WHERE id = ?");
        $d->execute([$id]);
    }
    header("Location: admin.php"); exit;
}
