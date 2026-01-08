<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start session if not active
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'YOUR_PASSWORD');
define('DB_NAME', getenv('DB_NAME') ?: 'hsgg_school');
define('DB_PORT', getenv('DB_PORT') ?: '3306');

// Get database connection
function getDB()
{
    static $conn = null;

    if ($conn === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $conn;
}

// Find user by email
function findUserByEmail($email)
{
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Create new user
function createUser($email, $password, $role = 'student')
{
    $db = getDB();
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
    return $stmt->execute([$email, $hashedPassword, $role]);
}

// Ensure default admin exists
function ensureDefaultAdmin()
{
    $adminEmail = getenv('ADMIN_EMAIL') ?: 'itguy@hsgg.de';
    $adminPassword = getenv('ADMIN_PASSWORD') ?: 'admin123';
    if (!findUserByEmail($adminEmail)) {
        createUser($adminEmail, $adminPassword, 'admin');
    }
}

// Generate CSRF token
function getCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Check login status
function isLoggedIn()
{
    return isset($_SESSION['user_email']);
}

// Get current user data
function getCurrentUser()
{
    if (!isLoggedIn())
        return null;
    return findUserByEmail($_SESSION['user_email']) ?: null;
}

// Enforce login
function requireLogin()
{
    if (!getCurrentUser()) {
        header('Location: login.php');
        exit;
    }
}

// Create tables if missing
function ensureTables()
{
    $db = getDB();

    // Themes Table
    try {
        $db->query("SELECT 1 FROM themes LIMIT 1");
    } catch (PDOException $e) {
        $db->exec("CREATE TABLE IF NOT EXISTS themes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject VARCHAR(50) NOT NULL,
            name VARCHAR(255) NOT NULL,
            order_num INT DEFAULT 0,
            teacher_email VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_subject (subject)
        )");
    }

    // Topics Table
    try {
        $db->query("SELECT 1 FROM topics LIMIT 1");
    } catch (PDOException $e) {
        $db->exec("CREATE TABLE IF NOT EXISTS topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            theme_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            order_num INT DEFAULT 0,
            teacher_email VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_theme (theme_id)
        )");
    }

    // Add slugs to content/exercises/files if missing
    $tables = ['content', 'exercises', 'files'];
    foreach ($tables as $table) {
        try {
            $db->query("SELECT topic_slug FROM $table LIMIT 1");
        } catch (PDOException $e) {
            try {
                $db->exec("ALTER TABLE $table ADD COLUMN topic_slug VARCHAR(255) NULL, ADD INDEX idx_topic_slug (topic_slug)");
            } catch (PDOException $ex) {
            }
        }
    }
}

// Adjust hex color brightness
function adjustBrightness($hex, $steps)
{
    $steps = max(-255, min(255, $steps));
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
    }
    $color_parts = str_split($hex, 2);
    $return = '#';
    foreach ($color_parts as $color) {
        $color = hexdec($color);
        $color = max(0, min(255, $color + $steps));
        $return .= str_pad(dechex($color), 2, '0', STR_PAD_LEFT);
    }
    return $return;
}