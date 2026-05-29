<?php
/**
 * index.php — точка входа.
 * При первом запуске автоматически создаёт БД (через setup.php),
 * затем продолжает работу как обычно.
 */
require 'db.php';

// Проверяем, инициализирована ли БД (таблица products существует?)
$initialized = false;
try {
    $pdo->query("SELECT 1 FROM products LIMIT 1");
    $initialized = true;
} catch (PDOException $e) {
    // Таблица не существует — запускаем setup
}

if (!$initialized) {
    require 'setup.php';
    exit;
}

// ── Здесь начинается основная логика сайта ────────────────────────────────────
// Например, роутинг или подключение фронтенда:
// require 'router.php';

echo json_encode(['status' => 'ok', 'message' => 'Cosmetic Shop API is running']);
?>
