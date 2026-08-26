<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    exit('Unauthorized');
}

$question_id = $_POST['question_id'] ?? 0;
$selected_answer = $_POST['selected_answer'] ?? '';

if (!$question_id) {
    exit('Invalid question');
}

$userId = $_SESSION['user_id'];

// Find active attempt
$attemptStmt = $pdo->prepare("
    SELECT attempt_id FROM quiz_attempts 
    WHERE student_id = ? AND status = 'in_progress'
    ORDER BY attempt_id DESC LIMIT 1
");
$attemptStmt->execute([$userId]);
$attempt = $attemptStmt->fetch();

if (!$attempt) {
    exit('No active attempt found');
}

$attempt_id = $attempt['attempt_id'];

// Check if response exists
$checkResp = $pdo->prepare("SELECT * FROM quiz_responses WHERE attempt_id = ? AND question_id = ?");
$checkResp->execute([$attempt_id, $question_id]);

if ($checkResp->fetch()) {
    // Update existing response
    $updateResp = $pdo->prepare("
        UPDATE quiz_responses SET selected_answer = ?, answer = ? WHERE attempt_id = ? AND question_id = ?
    ");
    $updateResp->execute([$selected_answer, $selected_answer, $attempt_id, $question_id]);
} else {
    // Insert new response
    $insertResp = $pdo->prepare("
        INSERT INTO quiz_responses (attempt_id, question_id, selected_answer, answer, is_correct)
        VALUES (?, ?, ?, ?, 0)
    ");
    $insertResp->execute([$attempt_id, $question_id, $selected_answer, $selected_answer]);
}

echo 'success';
?>