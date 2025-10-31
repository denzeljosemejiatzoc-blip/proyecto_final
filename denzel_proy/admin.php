<?php
require 'functions.php';
if (empty($_SESSION['user']) || $_SESSION['user']['rol'] !== 'admin') { header("Location: login.php"); exit; }
$cats = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$games = $pdo->query("SELECT j.*, c.nombre as cat FROM juegos j LEFT JOIN categorias c ON j.categoria_id=c.id ORDER BY j.creado DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="es">
  <head><meta charset="utf-8">
  <link rel="stylesheet" href="css/styles.css">
  <title>Admin</title>
</head><body>
<div class="admin-wrap">
  <h2>Panel Admin</h2>
  <div class="form-card">
    <h3>Añadir categoría</h3>
    <form method="POST" action="admin_actions.php">
      <input type="hidden" name="action" value="add_cat">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input name="cat" placeholder="Nombre categoría" required>
      <button class="btn btn-primary">Añadir</button>
    </form>
  </div>

  <div class="form-card">
    <h3>Añadir juego</h3>
    <form method="POST" action="admin_actions.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add_game">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input name="titulo" placeholder="Título" required>
      <textarea name="descripcion" placeholder="Descripción"></textarea>
      <textarea name="requisitos" placeholder="Requisitos"></textarea>
      <input name="peso" placeholder="Peso (ej. 2 GB)">
      <input name="precio" type="number" step="0.01" placeholder="Precio" required>
      <input name="stock" type="number" placeholder="Stock" required>
      <select name="categoria">
        <option value="">Sin categoría</option>
        <?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?>
      </select>
      <label>Imagen (jpg/png/webp/avif, max 2MB)</label>
      <input type="file" name="imagen" accept="image/*">
      <button class="btn btn-primary">Agregar juego</button>
    </form>
  </div>

  <h3>Juegos existentes</h3>
  <?php foreach($games as $g): ?>
    <div class="admin-item">
      <img src="<?= $g['imagen'] ? 'uploads/'.e($g['imagen']) : 'assets/fallback.png' ?>" alt="" style="width:120px;height:80px;object-fit:cover;">
      <div class="meta">
        <strong><?= e($g['titulo']) ?></strong><br>
        Q <?= number_format($g['precio'],2) ?> — Stock: <?= (int)$g['stock'] ?> — Cat: <?= e($g['cat']) ?>
      </div>
      <div>
        <form method="POST" action="admin_actions.php" onsubmit="return confirm('Eliminar?')">
          <input type="hidden" name="action" value="delete_game">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="id" value="<?= $g['id'] ?>">
          <button class="btn btn-outline">Eliminar</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
</body></html>
