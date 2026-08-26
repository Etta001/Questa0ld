<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$quiz_id = $_GET['quiz_id'] ?? 0;

if (!$quiz_id) {
    header('Location: manage-quizzes.php');
    exit();
}

$pageTitle = 'View Quiz';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get quiz details
$quizStmt = $pdo->prepare("
    SELECT q.*, c.name AS course_name, c.code AS course_code
    FROM quizzes q
    INNER JOIN courses c ON q.course_id = c.id
    WHERE q.quiz_id = ? AND q.lecturer_id = ?
");
$quizStmt->execute([$quiz_id, $userId]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    header('Location: manage-quizzes.php');
    exit();
}

// Get questions for this quiz
$qStmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
$qStmt->execute([$quiz_id]);
$questions = $qStmt->fetchAll();

// Get attempt stats
$attemptStmt = $pdo->prepare("
    SELECT COUNT(*) AS total_attempts,
           AVG(score) AS avg_score,
           MAX(score) AS highest_score
    FROM quiz_attempts
    WHERE quiz_id = ?
");
$attemptStmt->execute([$quiz_id]);
$stats = $attemptStmt->fetch();

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-eye"></i> View Quiz</h1>
            <p>
                <strong><?php echo htmlspecialchars($quiz['title']); ?></strong>
                &bull; <?php echo htmlspecialchars($quiz['course_code']); ?>
                &bull; <span class="status-badge status-<?php echo $quiz['status']; ?>"><?php echo ucfirst($quiz['status']); ?></span>
            </p>
        </div>
        <div class="header-actions">
            <a href="edit-quiz.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
            <a href="add-questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary"><i class="fas fa-plus"></i> Add Questions</a>
            <a href="manage-quizzes.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <!-- Quiz Info -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <h3><?php echo $quiz['time_limit']; ?> min</h3>
                <p>Time Limit</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-percentage"></i></div>
            <div class="stat-info">
                <h3><?php echo $quiz['passing_score']; ?>%</h3>
                <p>Passing Score</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_attempts'] ?? 0); ?></h3>
                <p>Total Attempts</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-question-circle"></i></div>
            <div class="stat-info">
                <h3><?php echo count($questions); ?></h3>
                <p>Questions</p>
            </div>
        </div>
    </div>

    <!-- Description -->
    <?php if (!empty($quiz['description'])): ?>
    <div class="card">
        <div class="card-body">
            <h4><i class="fas fa-align-left"></i> Description</h4>
            <p><?php echo nl2br(htmlspecialchars($quiz['description'])); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Questions List -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Questions (<?php echo count($questions); ?>)</h3>
            <a href="add-questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Add</a>
        </div>
        <div class="card-body">
            <?php if (empty($questions)): ?>
                <div class="empty-state">
                    <i class="fas fa-question-circle"></i>
                    <h3>No questions added yet</h3>
                    <p>Add questions to make this quiz ready for students.</p>
                    <a href="add-questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary">Add First Question</a>
                </div>
            <?php else: ?>
                <?php $count = 1; ?>
                <?php foreach ($questions as $q): ?>
                    <div class="question-item">
                        <span class="q-number"><?php echo $count++; ?>.</span>
                        <span class="q-text"><?php echo htmlspecialchars($q['question_text']); ?></span>
                        <span class="q-type"><?php echo str_replace('_', ' ', $q['question_type']); ?></span>
                        <span class="q-answer">Answer: <?php echo htmlspecialchars($q['correct_answer']); ?></span>
                        <span class="q-points"><?php echo $q['points']; ?> pts</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }
.header-actions { display: flex; gap: 10px; flex-wrap: wrap; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-warning { background: #d97706; color: #fff; }
.btn-warning:hover { background: #b45309; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(217, 119, 6, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }
.btn-sm { padding: 6px 14px; font-size: 12px; }

.status-badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: capitalize; }
.status-draft { background: #f1f5f9; color: #64748b; }
.status-published { background: #ecfdf5; color: #059669; }
.status-archived { background: #fef2f2; color: #dc2626; }

.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-card { background: #ffffff; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; border: 1px solid #e9edf4; }
.stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.stat-icon.blue { background: #eff6ff; color: #2563eb; }
.stat-icon.green { background: #ecfdf5; color: #059669; }
.stat-icon.yellow { background: #fffbeb; color: #d97706; }
.stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
.stat-info h3 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0; }
.stat-info p { font-size: 13px; color: #64748b; margin: 2px 0 0 0; }

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; margin-bottom: 20px; }
.card-header { padding: 14px 22px; border-bottom: 1px solid #e9edf4; display: flex; justify-content: space-between; align-items: center; }
.card-header h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0; }
.card-header h3 i { margin-right: 8px; color: #64748b; }
.card-body { padding: 20px 22px 22px 22px; }
.card-body h4 { font-size: 14px; font-weight: 600; color: #0f172a; margin: 0 0 8px 0; }
.card-body h4 i { margin-right: 8px; color: #64748b; }
.card-body p { font-size: 14px; color: #475569; margin: 0; }

.question-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; background: #f8fafc; border-radius: 10px; margin-bottom: 8px; flex-wrap: wrap; }
.question-item:last-child { margin-bottom: 0; }
.q-number { font-weight: 700; color: #2563eb; min-width: 30px; }
.q-text { flex: 1; font-size: 13px; color: #0f172a; min-width: 150px; }
.q-type { font-size: 11px; color: #64748b; background: #f1f5f9; padding: 2px 10px; border-radius: 20px; }
.q-answer { font-size: 12px; font-weight: 600; color: #059669; background: #ecfdf5; padding: 2px 12px; border-radius: 20px; }
.q-points { font-size: 11px; color: #64748b; background: #f1f5f9; padding: 2px 10px; border-radius: 20px; }

.empty-state { text-align: center; padding: 40px 20px; color: #94a3b8; }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.4; }
.empty-state h3 { font-size: 18px; color: #0f172a; margin: 0 0 4px 0; }
.empty-state p { margin: 0 0 16px 0; }

@media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .page-header { flex-direction: column; align-items: flex-start; } .page-header h1 { font-size: 22px; } .header-actions { width: 100%; } .header-actions .btn { flex: 1; justify-content: center; } }
@media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
</style>

<?php include '../includes/footer.php'; ?>