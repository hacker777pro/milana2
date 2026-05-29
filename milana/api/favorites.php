<?php
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    jsonResponse(['error' => 'Необходима авторизация'], 401);
}

$data    = json_decode(file_get_contents('php://input'), true) ?? [];
$user_id = $_SESSION['user_id'];
$action  = $_GET['action'] ?? 'get';

// ── GET ───────────────────────────────────────────────────────────────────────
if ($action === 'get') {
    $stmt = $pdo->prepare("
        SELECT f.id AS favorite_id,
               p.id, p.name, p.brand, p.category, p.price, p.volume, p.image_url
        FROM favorites f
        JOIN products p ON f.product_id = p.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
    jsonResponse($stmt->fetchAll());
}

// ── TOGGLE (добавить / убрать) ────────────────────────────────────────────────
if ($action === 'toggle') {
    if (empty($data['product_id'])) {
        jsonResponse(['error' => 'product_id обязателен'], 400);
    }

    $check = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
    $check->execute([$user_id, $data['product_id']]);

    if ($check->fetch()) {
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $data['product_id']]);
        jsonResponse(['ok' => true, 'added' => false]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $data['product_id']]);
        jsonResponse(['ok' => true, 'added' => true]);
    }
}

jsonResponse(['error' => 'Invalid action'], 400);
?>
