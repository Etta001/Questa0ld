<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_role'])) {
    header('Location: login.php');
    exit();
}

$paper_id = $_GET['id'] ?? 0;

if (!$paper_id) {
    header('Location: question-bank.php');
    exit();
}

// Get paper file path
$stmt = $pdo->prepare("SELECT file_path, title FROM question_papers WHERE id = ?");
$stmt->execute([$paper_id]);
$paper = $stmt->fetch();

if (!$paper) {
    header('Location: question-bank.php');
    exit();
}

// Increment download count
$updateStmt = $pdo->prepare("UPDATE question_papers SET downloads = downloads + 1 WHERE id = ?");
$updateStmt->execute([$paper_id]);

// Get file path
$filePath = $paper['file_path'];
$fileName = basename($filePath);

// Check if file exists
if (!file_exists($filePath)) {
    die('File not found.');
}

// Force download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit();
?>