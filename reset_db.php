<?php
require_once 'config.php';
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("DROP DATABASE IF EXISTS " . DB_NAME);
    echo "Database " . DB_NAME . " dropped successfully.\n";
} catch (PDOException $e) {
    die("DB Drop failed: " . $e->getMessage() . "\n");
}
?>