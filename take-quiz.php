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

$pageTitle = 'Take Quiz';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get quiz details
$quizStmt = $pdo->prepare("
    SELECT q.*, c.name AS course_name, c.code AS course_code,
           u.name AS lecturer_name
    FROM quizzes q
    INNER JOIN courses c ON q.course_id = c.id
    INNER JOIN users u ON q.lecturer_id = u.id
    WHERE q.quiz_id = ? AND q.status = 'published'
");
$quizStmt->execute([$quiz_id]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    header('Location: student-quiz.php');
    exit();
}

// Check if already attempted
$attemptCheck = $pdo->prepare("SELECT * FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? AND status = 'in_progress'");
$attemptCheck->execute([$quiz_id, $userId]);
$existingAttempt = $attemptCheck->fetch();

// If in progress, continue, else create new attempt
if ($existingAttempt) {
    $attempt_id = $existingAttempt['attempt_id'];
} else {
    $insertStmt = $pdo->prepare("
        INSERT INTO quiz_attempts (quiz_id, student_id, status, attempt_date)
        VALUES (?, ?, 'in_progress', NOW())
    ");
    $insertStmt->execute([$quiz_id, $userId]);
    $attempt_id = $pdo->lastInsertId();
}

// Get questions
$qStmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
$qStmt->execute([$quiz_id]);
$questions = $qStmt->fetchAll();

// Get student's responses - using selected_answer
$respStmt = $pdo->prepare("SELECT * FROM quiz_responses WHERE attempt_id = ?");
$respStmt->execute([$attempt_id]);
$responses = $respStmt->fetchAll(PDO::FETCH_ASSOC);
$responsesMap = [];
foreach ($responses as $r) {
    $responsesMap[$r['question_id']] = trim($r['selected_answer'] ?? $r['answer'] ?? '');
}

$isCompleted = false;
$score = null;
$correct = 0;
$total = count($questions);

// Handle form submission (Submit Quiz)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    // Get all responses for this attempt
    $respStmt = $pdo->prepare("SELECT * FROM quiz_responses WHERE attempt_id = ?");
    $respStmt->execute([$attempt_id]);
    $updatedResponses = $respStmt->fetchAll();
    $updatedMap = [];
    foreach ($updatedResponses as $r) {
        $updatedMap[$r['question_id']] = trim($r['selected_answer'] ?? $r['answer'] ?? '');
    }
    
    // Calculate score and update is_correct for each response
    $correct = 0;
    foreach ($questions as $q) {
        $userAnswer = $updatedMap[$q['id']] ?? null;
        $correctAnswer = trim($q['correct_answer']);
        $isCorrect = 0;
        
        if ($userAnswer && strtoupper($userAnswer) === strtoupper($correctAnswer)) {
            $correct++;
            $isCorrect = 1;
        }
        
        // Update is_correct in database
        $updateCorrect = $pdo->prepare("
            UPDATE quiz_responses SET is_correct = ?, points_earned = ? 
            WHERE attempt_id = ? AND question_id = ?
        ");
        $updateCorrect->execute([$isCorrect, $isCorrect ? $q['points'] : 0, $attempt_id, $q['id']]);
    }
    
    $score = ($total > 0) ? ($correct / $total) * 100 : 0;
    
    // Update attempt as completed
    $updateStmt = $pdo->prepare("
        UPDATE quiz_attempts SET score = ?, status = 'completed' WHERE attempt_id = ?
    ");
    $updateStmt->execute([$score, $attempt_id]);
    
    $isCompleted = true;
}

// Handle AJAX save (auto-save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_save'])) {
    $question_id = $_POST['question_id'] ?? 0;
    $selected_answer = trim($_POST['selected_answer'] ?? '');
    
    if ($question_id && !empty($selected_answer)) {
        $checkResp = $pdo->prepare("SELECT * FROM quiz_responses WHERE attempt_id = ? AND question_id = ?");
        $checkResp->execute([$attempt_id, $question_id]);
        if ($checkResp->fetch()) {
            $updateResp = $pdo->prepare("
                UPDATE quiz_responses SET selected_answer = ?, answer = ? WHERE attempt_id = ? AND question_id = ?
            ");
            $updateResp->execute([$selected_answer, $selected_answer, $attempt_id, $question_id]);
        } else {
            $insertResp = $pdo->prepare("
                INSERT INTO quiz_responses (attempt_id, question_id, selected_answer, answer, is_correct)
                VALUES (?, ?, ?, ?, 0)
            ");
            $insertResp->execute([$attempt_id, $question_id, $selected_answer, $selected_answer]);
        }
    }
    exit('success');
}

include 'includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-pencil-alt"></i> <?php echo htmlspecialchars($quiz['title']); ?></h1>
            <p>
                <?php echo htmlspecialchars($quiz['course_code']); ?> - <?php echo htmlspecialchars($quiz['course_name']); ?>
                &bull; <?php echo $total; ?> Questions
                &bull; <?php echo $quiz['time_limit']; ?> min
            </p>
        </div>
        <div>
            <?php if ($isCompleted): ?>
                <span class="badge success"><i class="fas fa-check-circle"></i> Completed</span>
                <span class="badge info">Score: <?php echo round($score); ?>% (<?php echo $correct; ?>/<?php echo $total; ?> correct)</span>
            <?php else: ?>
                <span class="badge warning"><i class="fas fa-hourglass-half"></i> In Progress</span>
                <span class="badge info" id="answeredCount">0/<?php echo $total; ?> answered</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isCompleted): ?>
        <div class="result-card">
            <div class="result-icon <?php echo $score >= $quiz['passing_score'] ? 'pass' : 'fail'; ?>">
                <i class="fas <?php echo $score >= $quiz['passing_score'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
            </div>
            <div class="result-info">
                <h2><?php echo $score >= $quiz['passing_score'] ? '🎉 Congratulations!' : 'Keep Practicing!'; ?></h2>
                <p>You scored <strong><?php echo round($score); ?>%</strong> (<?php echo $correct; ?>/<?php echo $total; ?> correct)</p>
                <p>Passing score: <?php echo $quiz['passing_score']; ?>%</p>
                <div class="result-actions">
                    <a href="student-quiz.php" class="btn btn-primary"><i class="fas fa-list"></i> All Quizzes</a>
                    <a href="view-quiz-details.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-secondary"><i class="fas fa-eye"></i> Review Answers</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($questions) && !$isCompleted): ?>
        <form method="POST" id="quizForm">
            <input type="hidden" name="submit_quiz" value="1">
            
            <?php $qNum = 1; ?>
            <?php foreach ($questions as $question): ?>
                <div class="question-card" id="question-<?php echo $question['id']; ?>">
                    <div class="question-header">
                        <span class="question-number">Question <?php echo $qNum++; ?> of <?php echo $total; ?></span>
                        <span class="question-points"><?php echo $question['points']; ?> pts</span>
                    </div>
                    <div class="question-body">
                        <p class="question-text"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>

                        <?php if ($question['question_type'] === 'true_false'): ?>
                            <div class="options true-false">
                                <label class="option-label <?php echo (isset($responsesMap[$question['id']]) && $responsesMap[$question['id']] === 'true') ? 'selected' : ''; ?>">
                                    <input type="radio" name="q_<?php echo $question['id']; ?>" value="true"
                                        <?php echo (isset($responsesMap[$question['id']]) && $responsesMap[$question['id']] === 'true') ? 'checked' : ''; ?>
                                        onchange="saveAnswer(<?php echo $question['id']; ?>, this.value)">
                                    <span>True</span>
                                </label>
                                <label class="option-label <?php echo (isset($responsesMap[$question['id']]) && $responsesMap[$question['id']] === 'false') ? 'selected' : ''; ?>">
                                    <input type="radio" name="q_<?php echo $question['id']; ?>" value="false"
                                        <?php echo (isset($responsesMap[$question['id']]) && $responsesMap[$question['id']] === 'false') ? 'checked' : ''; ?>
                                        onchange="saveAnswer(<?php echo $question['id']; ?>, this.value)">
                                    <span>False</span>
                                </label>
                            </div>
                        <?php elseif ($question['question_type'] === 'fill_blank'): ?>
                            <div class="options fill-blank">
                                <input type="text" name="q_<?php echo $question['id']; ?>" class="form-control" placeholder="Type your answer..."
                                    value="<?php echo isset($responsesMap[$question['id']]) ? htmlspecialchars($responsesMap[$question['id']]) : ''; ?>"
                                    onchange="saveAnswerText(<?php echo $question['id']; ?>, this.value)">
                            </div>
                        <?php else: ?>
                            <?php
                            $options = json_decode($question['options'], true);
                            if (!$options) {
                                $options = ['A' => 'Option A', 'B' => 'Option B', 'C' => 'Option C', 'D' => 'Option D'];
                            }
                            ?>
                            <div class="options multiple-choice">
                                <?php foreach ($options as $key => $value): ?>
                                    <label class="option-label <?php echo (isset($responsesMap[$question['id']]) && $responsesMap[$question['id']] === $key) ? 'selected' : ''; ?>">
                                        <input type="radio" name="q_<?php echo $question['id']; ?>" value="<?php echo $key; ?>"
                                            <?php echo (isset($responsesMap[$question['id']]) && $responsesMap[$question['id']] === $key) ? 'checked' : ''; ?>
                                            onchange="saveAnswer(<?php echo $question['id']; ?>, this.value)">
                                        <span><strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($value); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="quiz-actions">
                <span class="progress-text" id="progressText">0/<?php echo $total; ?> questions answered</span>
                <button type="submit" class="btn btn-success" id="submitQuiz">
                    <i class="fas fa-check"></i> Submit Quiz
                </button>
            </div>
        </form>
    <?php elseif (empty($questions) && !$isCompleted): ?>
        <div class="empty-state">
            <i class="fas fa-question-circle"></i>
            <h3>No questions found</h3>
            <p>This quiz doesn't have any questions yet.</p>
            <a href="student-quiz.php" class="btn btn-primary">Back to Quizzes</a>
        </div>
    <?php endif; ?>

</div>

<script>
function saveAnswer(questionId, value) {
    fetch('save-quiz-answer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'ajax_save=1&question_id=' + questionId + '&selected_answer=' + encodeURIComponent(value)
    });
    updateProgress();
}

function saveAnswerText(questionId, value) {
    fetch('save-quiz-answer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'ajax_save=1&question_id=' + questionId + '&selected_answer=' + encodeURIComponent(value)
    });
    updateProgress();
}

function updateProgress() {
    const total = <?php echo $total; ?>;
    const radios = document.querySelectorAll('input[type="radio"]:checked');
    const texts = document.querySelectorAll('input[type="text"]');
    let answered = radios.length;
    texts.forEach(function(input) {
        if (input.value.trim() !== '') answered++;
    });
    
    const progressText = document.getElementById('progressText');
    if (progressText) {
        progressText.textContent = answered + '/' + total + ' questions answered';
    }
    
    const answeredCount = document.getElementById('answeredCount');
    if (answeredCount) {
        answeredCount.textContent = answered + '/' + total + ' answered';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    updateProgress();
});
</script>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }

.badge { display: inline-block; padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge.success { background: #ecfdf5; color: #059669; }
.badge.warning { background: #fffbeb; color: #d97706; }
.badge.info { background: #eff6ff; color: #2563eb; }

.result-card { display: flex; align-items: center; gap: 24px; background: #ffffff; border-radius: 16px; padding: 24px 30px; border: 1px solid #e9edf4; margin-bottom: 24px; }
.result-icon { font-size: 48px; }
.result-icon.pass { color: #059669; }
.result-icon.fail { color: #dc2626; }
.result-info h2 { font-size: 20px; font-weight: 700; color: #0f172a; margin: 0; }
.result-info p { color: #64748b; margin: 4px 0; }
.result-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }
.btn-success { background: #059669; color: #fff; }
.btn-success:hover { background: #047857; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25); }

.question-card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; margin-bottom: 16px; overflow: hidden; }
.question-header { padding: 12px 20px; background: #f8fafc; border-bottom: 1px solid #e9edf4; display: flex; justify-content: space-between; align-items: center; }
.question-number { font-size: 13px; font-weight: 600; color: #0f172a; }
.question-points { font-size: 12px; color: #94a3b8; }
.question-body { padding: 18px 20px; }
.question-text { font-size: 15px; color: #0f172a; margin: 0 0 16px 0; }

.options { display: flex; flex-direction: column; gap: 8px; }
.options.true-false { flex-direction: row; gap: 16px; }
.option-label { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border: 2px solid #e9edf4; border-radius: 10px; cursor: pointer; transition: all 0.2s ease; }
.option-label:hover { border-color: #94a3b8; }
.option-label.selected { border-color: #2563eb; background: #eff6ff; }
.option-label input[type="radio"] { display: none; }
.option-label span { font-size: 14px; color: #0f172a; }
.option-label.selected span { color: #2563eb; font-weight: 600; }
.true-false .option-label { flex: 1; justify-content: center; }
.fill-blank input { width: 100%; padding: 10px 14px; border: 2px solid #e9edf4; border-radius: 10px; font-size: 14px; }

.quiz-actions { display: flex; justify-content: space-between; align-items: center; padding: 16px 0; }
.progress-text { font-size: 14px; color: #64748b; }
.empty-state { text-align: center; padding: 40px 20px; background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; }
.empty-state i { font-size: 48px; color: #94a3b8; margin-bottom: 16px; }
.empty-state h3 { font-size: 18px; color: #0f172a; margin: 0 0 8px 0; }
.empty-state p { color: #64748b; margin: 0 0 16px 0; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .result-card { flex-direction: column; text-align: center; } .true-false { flex-direction: column; } .page-header h1 { font-size: 22px; } }
</style>

<?php include 'includes/footer.php'; ?>