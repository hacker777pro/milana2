<?php
require 'db.php';

// ── ОДИН ТОВАР ПО ID ──────────────────────────────────────────────────────────
if (!empty($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $product = $stmt->fetch();

    if (!$product) {
        jsonResponse(['error' => 'Товар не найден'], 404);
    }

    jsonResponse($product);
}

// ── СПИСОК ТОВАРОВ С ФИЛЬТРАМИ ────────────────────────────────────────────────
$sql    = "SELECT * FROM products WHERE 1=1";
$params = [];

if (!empty($_GET['category'])) {
    $sql     .= " AND category = ?";
    $params[] = $_GET['category'];
}

if (!empty($_GET['brand'])) {
    $sql     .= " AND brand = ?";
    $params[] = $_GET['brand'];
}

if (!empty($_GET['search'])) {
    $sql     .= " AND (name ILIKE ? OR brand ILIKE ? OR description ILIKE ?)";
    $like     = '%' . $_GET['search'] . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// Сортировка
$allowed_sort = ['price_asc' => 'price ASC', 'price_desc' => 'price DESC', 'newest' => 'created_at DESC'];
$sort_key     = $_GET['sort'] ?? 'newest';
$sql         .= " ORDER BY " . ($allowed_sort[$sort_key] ?? 'created_at DESC');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
jsonResponse($stmt->fetchAll());
?>
