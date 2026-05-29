<?php
require 'db.php';

$action = $_GET['action'] ?? 'get';

// ── ADD ───────────────────────────────────────────────────────────────────────
if ($action === 'add') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if (empty($data['product_id']) || empty($data['name']) || empty($data['rating']) || empty($data['text'])) {
        jsonResponse(['error' => 'Заполните все поля'], 400);
    }

    $rating = (int)$data['rating'];
    if ($rating < 1 || $rating > 5) {
        jsonResponse(['error' => 'Рейтинг должен быть от 1 до 5'], 400);
    }

    $stmt = $pdo->prepare("
        INSERT INTO reviews (product_id, name, rating, text)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$data['product_id'], $data['name'], $rating, $data['text']]);
    jsonResponse(['ok' => true]);
}

// ── GET (по product_id) ───────────────────────────────────────────────────────
$product_id = (int)($_GET['product_id'] ?? 0);

if ($product_id < 1) {
    jsonResponse(['error' => 'product_id обязателен'], 400);
}

$stmt = $pdo->prepare("
    SELECT id, name, rating, text, created_at
    FROM reviews
    WHERE product_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$product_id]);
jsonResponse($stmt->fetchAll());
?>
