<?php
// db.php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'videojuegos_store';
$DB_USER = 'root';
$DB_PASS = ''; // si usas XAMPP por defecto vacío

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
