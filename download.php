<?php
require_once 'config.php';

// Get file path and name from query parameters
$filePath = $_GET['file'] ?? '';
$fileName = $_GET['name'] ?? '';

if (empty($filePath)) {
    die('Datei nicht gefunden.');
}

// Security: Only allow files from uploads or pdfs directory
if (strpos($filePath, 'uploads/') !== 0 && strpos($filePath, 'pdfs/') !== 0) {
    die('Ungültiger Dateipfad.');
}

// Check if file exists
if (!file_exists($filePath)) {
    die('Datei existiert nicht.');
}

// Get the actual filename if not provided
if (empty($fileName)) {
    $fileName = basename($filePath);
}

// Set headers to force download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . htmlspecialchars($fileName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: must-revalidate');
header('Pragma: public');

// Output the file
readfile($filePath);
exit;
?>