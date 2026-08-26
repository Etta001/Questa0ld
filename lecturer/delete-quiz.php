<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$question_id = $_GET['id'] ?? 0;
$quiz_id = $_GET['quiz_id'] ?? 0;

if ($question_id && $quiz_id) {
    $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE id = ? AND quiz_id = ?");
    $stmt->execute([$question_id, $quiz_id]);
}

header('Location: add-questions.php?quiz_id=' . $quiz_id);
exit();
?>