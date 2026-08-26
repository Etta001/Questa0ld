<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php');
    exit();
}

$quiz_id = $_GET['quiz_id'] ?? 0;

if (!$quiz_id) {
    header('Location: student-quiz.php');
    exit();
}

$pageTitle = 'Quiz Details';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get quiz details
$quizStmt = $pdo->prepare("
    SELECT q.*, c.name AS course_name, c.code AS course_code
    FROM quizzes q
    INNER JOIN courses c ON q.course_id = c.id
    WHERE q.quiz_id = ? AND q.status = 'published'
");
$quizStmt->execute([$quiz_id]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    header('Location: student-quiz.php');
    exit();
}

// Get questions with answers
$qStmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
$qStmt->execute([$quiz_id]);
$questions = $qStmt->fetchAll();

// Get student's best attempt
$attemptStmt = $pdo->prepare("
    SELECT * FROM quiz_attempts 
    WHERE quiz_id = ? AND student_id = ? AND status = 'completed'
    ORDER BY score DESC LIMIT 1
");
$attemptStmt->execute([$quiz_id, $userId]);
$bestAttempt = $attemptStmt->fetch();

// Get responses for best attempt
$responses = [];
if ($bestAttempt) {
    $respStmt = $pdo->prepare("SELECT * FROM quiz_responses WHERE attempt_id = ?");
    $respStmt->execute([$bestAttempt['attempt_id']]);
    $responses = $respStmt->fetchAll(PDO::FETCH_ASSOC);
    $responsesMap = [];
    foreach ($responses as $r) {
        $responsesMap[$r['question_id']] = $r['selected_answer'];
    }
}

include 'includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-eye"></i> <?php echo htmlspecialchars($quiz['title']); ?></h1>
            <p><?php echo htmlspecialchars($quiz['course_code']); ?> - <?php echo htmlspecialchars($quiz['course_name']); ?></p>
        </div>
        <a href="student-quiz.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> All Quizzes</a>
    </div>

    <?php if ($bestAttempt): ?>
        <div class="result-card">
            <div class="result-icon <?php echo $bestAttempt['score'] >= $quiz['passing_score'] ? 'pass' : 'fail'; ?>">
                <i class="fas <?php echo $bestAttempt['score'] >= $quiz['passing_score'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
            </div>
            <div class="result-info">
                <h2>Your Best Score: <?php echo round($bestAttempt['score']); ?>%</h2>
                <p>Passing score: <?php echo $quiz['passing_score']; ?>%</p>
                <a href="take-quiz.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary"><i class="fas fa-redo"></i> Retake Quiz</a>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> You haven't attempted this quiz yet. <a href="take-quiz.php?quiz_id=<?php echo $quiz_id; ?>" class="alert-link">Start now</a>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Questions & Answers</h3>
        </div>
        <div class="card-body">
            <?php $qNum = 1; ?>
            <?php foreach ($questions as $question): ?>
                <div class="review-question">
                    <div class="review-header">
                        <span class="review-number">Q<?php echo $qNum++; ?>.</span>
                        <span class="review-text"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></span>
                    </div>
                    <div class="review-answer">
                        <?php
                        $userAnswer = isset($responsesMap[$question['id']]) ? $responsesMap[$question['id']] : null;
                        $isCorrect = ($userAnswer && $userAnswer == $question['correct_answer']);
                        ?>
                        <span class="review-label">Your answer:</span>
                        <?php if ($userAnswer): ?>
                            <span class="review-value <?php echo $isCorrect ? 'correct' : 'incorrect'; ?>">
                                <?php echo htmlspecialchars($userAnswer); ?>
                                <i class="fas <?php echo $isCorrect ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                            </span>
                        <?php else: ?>
                            <span class="review-value not-answered">Not answered</span>
                        <?php endif; ?>
                        <span class="review-label">Correct answer:</span>
                        <span class="review-value correct"><?php echo htmlspecialchars($question['correct_answer']); ?></span>
                    </div>
                    <?php if (!empty($question['explanation'])): ?>
                        <div class="review-explanation">
                            <i class="fas fa-lightbulb"></i> <?php echo htmlspecialchars($question['explanation']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }

.alert { padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; }
.alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
.alert-link { color: #2563eb; font-weight: 600; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

.result-card { display: flex; align-items: center; gap: 24px; background: #ffffff; border-radius: 16px; padding: 24px 30px; border: 1px solid #e9edf4; margin-bottom: 24px; }
.result-icon { font-size: 48px; }
.result-icon.pass { color: #059669; }
.result-icon.fail { color: #dc2626; }
.result-info h2 { font-size: 20px; font-weight: 700; color: #0f172a; margin: 0; }
.result-info p { color: #64748b; margin: 4px 0 12px 0; }

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: hidden; }
.card-header { padding: 14px 22px; border-bottom: 1px solid #e9edf4; }
.card-header h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0; }
.card-header h3 i { margin-right: 8px; color: #64748b; }
.card-body { padding: 20px 22px 22px 22px; }

.review-question { padding: 14px 0; border-bottom: 1px solid #f1f5f9; }
.review-question:last-child { border-bottom: none; padding-bottom: 0; }
.review-header { display: flex; gap: 10px; margin-bottom: 6px; }
.review-number { font-weight: 700; color: #2563eb; }
.review-text { font-size: 14px; color: #0f172a; }
.review-answer { display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; }
.review-label { font-size: 12px; color: #94a3b8; }
.review-value { font-size: 13px; font-weight: 600; padding: 2px 10px; border-radius: 6px; }
.review-value.correct { color: #059669; background: #ecfdf5; }
.review-value.incorrect { color: #dc2626; background: #fef2f2; }
.review-value.not-answered { color: #94a3b8; background: #f1f5f9; }
.review-value i { margin-left: 4px; }
.review-explanation { margin-top: 6px; font-size: 13px; color: #64748b; background: #f8fafc; padding: 8px 12px; border-radius: 8px; }
.review-explanation i { color: #f59e0b; margin-right: 6px; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .result-card { flex-direction: column; text-align: center; } .page-header h1 { font-size: 22px; } }
</style>

<?php include 'includes/footer.php'; ?>