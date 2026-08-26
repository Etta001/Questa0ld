<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$quiz_id = $_GET['quiz_id'] ?? 0;

if (!$quiz_id) {
    header('Location: quiz-progress.php');
    exit();
}

$pageTitle = 'View Quiz Progress';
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
    header('Location: quiz-progress.php');
    exit();
}

// Get student attempts for this quiz
$attemptStmt = $pdo->prepare("
    SELECT qa.*, u.name AS student_name, u.email AS student_email
    FROM quiz_attempts qa
    INNER JOIN users u ON qa.student_id = u.id
    WHERE qa.quiz_id = ?
    ORDER BY qa.attempt_date DESC
");
$attemptStmt->execute([$quiz_id]);
$attempts = $attemptStmt->fetchAll();

// Get total students who attempted
$totalStudents = count($attempts);

// Calculate average score
$avgScore = 0;
if ($totalStudents > 0) {
    $totalScore = 0;
    foreach ($attempts as $a) {
        $totalScore += $a['score'] ?? 0;
    }
    $avgScore = $totalScore / $totalStudents;
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-chart-line"></i> Quiz Progress</h1>
            <p>
                <strong><?php echo htmlspecialchars($quiz['title']); ?></strong>
                &bull; <?php echo htmlspecialchars($quiz['course_code']); ?>
                &bull; <?php echo ucfirst($quiz['status']); ?>
            </p>
        </div>
        <a href="quiz-progress.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalStudents; ?></h3>
                <p>Total Students</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-percentage"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalStudents > 0 ? round($avgScore) . '%' : 'N/A'; ?></h3>
                <p>Average Score</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <h3><?php echo $quiz['time_limit']; ?> min</h3>
                <p>Time Limit</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3><?php echo $quiz['passing_score']; ?>%</h3>
                <p>Passing Score</p>
            </div>
        </div>
    </div>

    <!-- Attempts Table -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Student Attempts</h3>
        </div>
        <div class="card-body">
            <?php if (empty($attempts)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-graduate"></i>
                    <h3>No attempts yet</h3>
                    <p>Students haven't attempted this quiz yet.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="attempts-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Score</th>
                                <th>Status</th>
                                <th>Time Taken</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $count = 1; ?>
                            <?php foreach ($attempts as $attempt): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td class="student-name"><?php echo htmlspecialchars($attempt['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($attempt['student_email']); ?></td>
                                    <td>
                                        <?php if ($attempt['score'] !== null): ?>
                                            <span class="score-badge <?php echo $attempt['score'] >= $quiz['passing_score'] ? 'pass' : 'fail'; ?>">
                                                <?php echo round($attempt['score']); ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="score-badge no-data">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $attempt['status']; ?>">
                                            <?php echo ucfirst($attempt['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $attempt['time_taken'] ? $attempt['time_taken'] . ' sec' : 'N/A'; ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($attempt['attempt_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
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

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-card { background: #ffffff; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; border: 1px solid #e9edf4; }
.stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.stat-icon.blue { background: #eff6ff; color: #2563eb; }
.stat-icon.green { background: #ecfdf5; color: #059669; }
.stat-icon.yellow { background: #fffbeb; color: #d97706; }
.stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
.stat-info h3 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0; }
.stat-info p { font-size: 13px; color: #64748b; margin: 2px 0 0 0; }

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; }
.card-header { padding: 14px 22px; border-bottom: 1px solid #e9edf4; }
.card-header h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0; }
.card-header h3 i { margin-right: 8px; color: #64748b; }
.card-body { padding: 20px 22px 22px 22px; }

.table-wrapper { overflow: auto; }
.attempts-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 700px; }
.attempts-table thead { background: #f8fafc; border-bottom: 1px solid #e9edf4; }
.attempts-table th { text-align: left; padding: 12px 14px; font-weight: 600; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
.attempts-table td { padding: 10px 14px; border-bottom: 1px solid #f1f5f9; color: #0f172a; }
.attempts-table tbody tr:hover { background: #f8fafc; }
.student-name { font-weight: 600; }

.score-badge { display: inline-block; padding: 2px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.score-badge.pass { background: #ecfdf5; color: #059669; }
.score-badge.fail { background: #fef2f2; color: #dc2626; }
.score-badge.no-data { background: #f1f5f9; color: #94a3b8; }

.status-badge { display: inline-block; padding: 2px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: capitalize; }
.status-badge.in_progress { background: #fffbeb; color: #d97706; }
.status-badge.completed { background: #ecfdf5; color: #059669; }
.status-badge.abandoned { background: #fef2f2; color: #dc2626; }

.empty-state { text-align: center; padding: 40px 20px; color: #94a3b8; }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.4; }
.empty-state h3 { font-size: 18px; color: #0f172a; margin: 0 0 4px 0; }
.empty-state p { margin: 0; }

@media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .page-header { flex-direction: column; align-items: flex-start; } .page-header h1 { font-size: 22px; } .attempts-table { min-width: 600px; } }
@media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
</style>

<?php include '../includes/footer.php'; ?>