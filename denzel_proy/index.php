<?php
require 'functions.php'; // inicia sesión y db
// buscar y filtros
$q = $_GET['q'] ?? '';
$cat = (int)($_GET['cat'] ?? 0);

// obtener categorias dinámicas
$cats = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// base sql
$sql = "SELECT j.*, c.nombre as categoria FROM juegos j LEFT JOIN categorias c ON j.categoria_id = c.id";
$where = [];
$params = [];
if ($q !== '') { $where[] = "(j.titulo LIKE :q OR j.descripcion LIKE :q)"; $params[':q'] = "%$q%"; }
if ($cat > 0) { $where[] = "j.categoria_id = :cat"; $params[':cat'] = $cat; }
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY j.creado DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$games = $stmt->fetchAll(PDO::FETCH_ASSOC);

// recientes (carrusel) - 8
$rec = $pdo->query("SELECT * FROM juegos ORDER BY creado DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
// mas comprados (por ventas)
$top = $pdo->query("SELECT * FROM juegos ORDER BY ventas DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>GameZone - Tienda</title>
<link rel="stylesheet" href="css/styles.css">
</head>
<body>
  <div class="topbar">
    <div class="logo">GameZone</div>
    <div class="searchbar">
      <form method="GET" action="index.php">
        <input type="search" name="q" placeholder="Buscar..." value="<?= e($q) ?>">
        <select name="cat">
          <option value="0">Todas las categorías</option>
          <?php foreach($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cat==$c['id']?'selected':'' ?>><?= e($c['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Buscar</button>
      </form>
    </div>
    <div class="nav">
      <?php if(!empty($_SESSION['user'])): ?>
        Hola, <?= e($_SESSION['user']['nombre']) ?> |
        <a href="cart.php">Carrito (<?= array_sum($_SESSION['cart'] ?? []) ?: 0 ?>)</a>
        <?php if($_SESSION['user']['rol']==='admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
        <a href="logout.php">Salir</a>
      <?php else: ?>
        <a href="login.php">Ingresar</a> <a href="register.php">Registrarse</a>
      <?php endif; ?>
    </div>
  </div>

  <section class="hero">
    <h1>Encuentra tu próximo videojuego</h1>
    <p>Explora, selecciona y compra — recibe tu pedido por WhatsApp</p>
  </section>

  <div class="section-title">Recientes</div>
  <div class="carousel">
    <?php foreach($rec as $r): ?>
      <div class="card" data-id="<?= $r['id'] ?>" data-desc="<?= e($r['descripcion']) ?>" data-req="<?= e($r['requisitos']) ?>" data-price="Q <?= number_format($r['precio'],2) ?>">
        <img src="<?= $r['imagen'] ? 'uploads/'.e($r['imagen']) : 'assets/fallback.png' ?>" alt="">
        <div class="card-body">
          <h3 class="title"><?= e($r['titulo']) ?></h3>
          <div class="price">Q <?= number_format($r['precio'],2) ?></div>
          <div class="meta"><?= e($r['stock']) ?> en stock</div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="section-title">Más comprados</div>
  <div class="carousel">
    <?php foreach($top as $r): ?>
      <div class="card" data-id="<?= $r['id'] ?>" data-desc="<?= e($r['descripcion']) ?>" data-req="<?= e($r['requisitos']) ?>" data-price="Q <?= number_format($r['precio'],2) ?>">
        <img src="<?= $r['imagen'] ? 'uploads/'.e($r['imagen']) : 'assets/fallback.png' ?>" alt="">
        <div class="card-body">
          <h3 class="title"><?= e($r['titulo']) ?></h3>
          <div class="price">Q <?= number_format($r['precio'],2) ?></div>
          <div class="meta"><?= e($r['stock']) ?> en stock</div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="section-title">Todos los juegos</div>
  <div class="grid">
    <?php foreach($games as $g): ?>
      <div class="product" data-id="<?= $g['id'] ?>" data-desc="<?= e($g['descripcion']) ?>" data-req="<?= e($g['requisitos']) ?>" data-price="Q <?= number_format($g['precio'],2) ?>">
        <img src="<?= $g['imagen'] ? 'uploads/'.e($g['imagen']) : 'assets/fallback.png' ?>" alt="">
        <div class="info">
          <h4 class="title"><?= e($g['titulo']) ?></h4>
          <div class="meta"><?= e($g['categoria'] ?: 'Sin categoría') ?> • <?= e($g['peso']) ?> • Stock: <?= (int)$g['stock'] ?></div>
          <div class="actions">
            <form action="add_to_cart.php" method="POST" style="display:inline;">
              <input type="hidden" name="juego_id" value="<?= $g['id'] ?>">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <button class="btn btn-primary" <?= ((int)$g['stock']<=0)?'disabled':''; ?>>Añadir</button>
            </form>
            <button class="btn btn-outline" onclick="openModal(<?= $g['id'] ?>)">Ver</button>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- product modal -->
  <div id="productModal" class="modal">
    <button class="close" onclick="closeModal()">×</button>
    <div class="inner">
      <img class="modal-img" src="" alt="">
      <div class="details">
        <h2 class="modal-title"></h2>
        <p class="modal-desc"></p>
        <h4>Requisitos</h4>
        <p class="modal-req"></p>
        <div class="modal-price"></div>
        <form action="add_to_cart.php" method="POST">
          <input type="hidden" name="juego_id" value="">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <label>Cantidad: <input type="number" name="cantidad" value="1" min="1" style="width:70px;"></label>
          <button class="btn btn-primary">Agregar al carrito</button>
        </form>
      </div>
    </div>
  </div>

<script src="js/main.js"></script>
<script>
function openModal(id){
  // encontrar elemento con data-id
  const el = document.querySelector('[data-id="'+id+'"]');
  if(!el) return;
  const modal = document.getElementById('productModal');
  modal.querySelector('.modal-img').src = el.querySelector('img').src;
  modal.querySelector('.modal-title').textContent = el.querySelector('.title').textContent;
  modal.querySelector('.modal-desc').textContent = el.dataset.desc || '';
  modal.querySelector('.modal-req').textContent = el.dataset.req || '';
  modal.querySelector('.modal-price').textContent = el.dataset.price || '';
  modal.querySelector('input[name="juego_id"]').value = id;
  modal.style.display = 'block';
}
function closeModal(){ document.getElementById('productModal').style.display = 'none'; }
</script>
</body>
</html>
