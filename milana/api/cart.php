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
        SELECT c.id, c.qty,
               p.id AS product_id, p.name, p.brand, p.category,
               p.price, p.volume, p.image_url
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$user_id]);
    jsonResponse($stmt->fetchAll());
}

// ── ADD ───────────────────────────────────────────────────────────────────────
if ($action === 'add') {
    if (empty($data['product_id'])) {
        jsonResponse(['error' => 'product_id обязателен'], 400);
    }

    $qty = max(1, min(99, (int)($data['qty'] ?? 1)));

    $stmt = $pdo->prepare("
        INSERT INTO cart (user_id, product_id, qty)
        VALUES (?, ?, ?)
        ON CONFLICT (user_id, product_id)
        DO UPDATE SET qty = LEAST(cart.qty + EXCLUDED.qty, 99)
    ");
    $stmt->execute([$user_id, $data['product_id'], $qty]);
    jsonResponse(['ok' => true]);
}

// ── UPDATE ────────────────────────────────────────────────────────────────────
if ($action === 'update') {
    if (empty($data['cart_id']) || !isset($data['qty'])) {
        jsonResponse(['error' => 'cart_id и qty обязательны'], 400);
    }

    $qty = (int)$data['qty'];
    if ($qty < 1) {
        // qty = 0 → удаляем
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$data['cart_id'], $user_id]);
    } else {
        $qty  = min($qty, 99);
        $stmt = $pdo->prepare("UPDATE cart SET qty = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$qty, $data['cart_id'], $user_id]);
    }
    jsonResponse(['ok' => true]);
}

// ── REMOVE ────────────────────────────────────────────────────────────────────
if ($action === 'remove') {
    if (empty($data['cart_id'])) {
        jsonResponse(['error' => 'cart_id обязателен'], 400);
    }

    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$data['cart_id'], $user_id]);
    jsonResponse(['ok' => true]);
}

// ── CLEAR ─────────────────────────────────────────────────────────────────────
if ($action === 'clear') {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Invalid action'], 400);
?>
