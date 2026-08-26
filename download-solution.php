<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role'])) {
    header('Location: login.php');
    exit();
}

$paper_id = $_GET['id'] ?? 0;

if (!$paper_id) {
    header('Location: question-bank.php');
    exit();
}

// Get paper solution path
$stmt = $pdo->prepare("SELECT solution_file_path, title FROM question_papers WHERE id = ?");
$stmt->execute([$paper_id]);
$paper = $stmt->fetch();

if (!$paper || empty($paper['solution_file_path'])) {
    header('Location: view-paper.php?id=' . $paper_id);
    exit();
}

$filePath = $paper['solution_file_path'];
$fileName = basename($filePath);

if (!file_exists($filePath)) {
    die('Solution file not found.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit();
?>