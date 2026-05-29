<?php
require 'db.php';

$data   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? '';

// ── REGISTER ──────────────────────────────────────────────────────────────────
if ($action === 'register') {
    if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
        jsonResponse(['error' => 'Заполните все поля'], 400);
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Некорректный email'], 400);
    }

    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$data['email']]);
    if ($check->fetch()) {
        jsonResponse(['error' => 'Этот email уже зарегистрирован'], 409);
    }

    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?) RETURNING id");
    $stmt->execute([$data['name'], $data['email'], $hash]);
    $userId = $stmt->fetchColumn();

    $_SESSION['user_id'] = $userId;
    jsonResponse(['ok' => true, 'name' => $data['name']]);
}

// ── LOGIN ─────────────────────────────────────────────────────────────────────
if ($action === 'login') {
    if (empty($data['email']) || empty($data['password'])) {
        jsonResponse(['error' => 'Введите email и пароль'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($data['password'], $user['password'])) {
        jsonResponse(['error' => 'Неверный email или пароль'], 401);
    }

    $_SESSION['user_id'] = $user['id'];
    jsonResponse(['ok' => true, 'name' => $user['name'], 'email' => $user['email']]);
}

// ── ME ────────────────────────────────────────────────────────────────────────
if ($action === 'me') {
    if (!isset($_SESSION['user_id'])) {
        jsonResponse(null);
    }

    $stmt = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    jsonResponse($stmt->fetch());
}

// ── LOGOUT ────────────────────────────────────────────────────────────────────
if ($action === 'logout') {
    session_destroy();
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Unknown action'], 400);
?>
