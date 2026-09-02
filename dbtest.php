<?php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'product-catalog');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo '<p style="color:green;font-size:20px">✅ Connected successfully!</p>';

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo '<p>Tables found: ' . (count($tables) ? implode(', ', $tables) : 'NONE — database is empty!') . '</p>';
} catch (PDOException $e) {
    echo '<p style="color:red;font-size:18px">❌ Connection failed:</p>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
}
