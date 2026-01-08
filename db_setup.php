<?php
require_once __DIR__ . '/config.php';

// Simple CLI importer for database.sql

$sqlFile = __DIR__ . '/database.sql';
if (!file_exists($sqlFile)) {
    fwrite(STDERR, "database.sql not found at $sqlFile\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "database.sql is empty or unreadable\n");
    exit(1);
}

$host = DB_HOST;
$port = DB_PORT;
$user = DB_USER;
$pass = DB_PASS;
$dbName = DB_NAME;

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

// Allow multiple statements so CREATE DATABASE + USE + CREATE TABLE work in one call
if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
    $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;
}

try {
    // First connect without a DB to allow CREATE DATABASE
    $dsnNoDb = "mysql:host=$host;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsnNoDb, $user, $pass, $options);
    $pdo->exec($sql);
    // Reconnect to target DB to ensure it exists and seed admin
    $dsnWithDb = "mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4";
    $pdo = new PDO($dsnWithDb, $user, $pass, $options);
    ensureDefaultAdmin();

    // Auto-link PDFs if the script exists
    $linkScript = __DIR__ . '/link_pdfs.php';
    if (file_exists($linkScript)) {
        echo "Auto-linking PDF files...\n";
        include $linkScript;
    }

    echo "Database setup completed successfully.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Database setup failed: " . $e->getMessage() . "\n");
    exit(1);
}
