<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Quiz Progress';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get all quizzes with attempt stats - using correct column names: student_id
$stmt = $pdo->prepare("
    SELECT q.quiz_id, q.title, q.status, c.code AS course_code,
           COUNT(DISTINCT qa.student_id) AS students,
           COUNT(qa.attempt_id) AS total_attempts,
           AVG(qa.score) AS avg_score,
           MAX(qa.score) AS highest_score
    FROM quizzes q
    INNER JOIN courses c ON q.course_id = c.id
    LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
    WHERE q.lecturer_id = ?
    GROUP BY q.quiz_id
    ORDER BY q.created_at DESC
");
$stmt->execute([$userId]);
$quizProgress = $stmt->fetchAll();

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <h1><i class="fas fa-chart-line"></i> Quiz Progress</h1>
        <p>Track student performance on your quizzes.</p>
    </div>

    <?php if (empty($quizProgress)): ?>
        <div class="empty-state">
            <i class="fas fa-chart-line"></i>
            <h3>No quiz data available</h3>
            <p>Create quizzes and wait for students to attempt them.</p>
            <a href="create-quiz.php" class="btn btn-primary">Create First Quiz</a>
        </div>
    <?php else: ?>

    <div class="stats-grid">
        <?php
        $totalStudents = 0;
        $totalAttempts = 0;
        $avgScores = [];
        foreach ($quizProgress as $quiz) {
            $totalStudents += $quiz['students'];
            $totalAttempts += $quiz['total_attempts'];
            if ($quiz['avg_score'] !== null) $avgScores[] = $quiz['avg_score'];
        }
        $overallAvg = !empty($avgScores) ? array_sum($avgScores) / count($avgScores) : 0;
        ?>
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            <div class="stat-info"><h3><?php echo $totalStudents; ?></h3><p>Total Students</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-pencil-alt"></i></div>
            <div class="stat-info"><h3><?php echo $totalAttempts; ?></h3><p>Total Attempts</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-percentage"></i></div>
            <div class="stat-info"><h3><?php echo round($overallAvg); ?>%</h3><p>Average Score</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-trophy"></i></div>
            <div class="stat-info"><h3><?php echo count($quizProgress); ?></h3><p>Total Quizzes</p></div>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="progress-table">
            <thead>
                <tr>
                    <th>Quiz</th>
                    <th>Course</th>
                    <th>Status</th>
                    <th>Students</th>
                    <th>Attempts</th>
                    <th>Avg Score</th>
                    <th>Highest</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($quizProgress as $quiz): ?>
                    <tr>
                        <td class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></td>
                        <td><?php echo htmlspecialchars($quiz['course_code']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $quiz['status']; ?>">
                                <?php echo ucfirst($quiz['status']); ?>
                            </span>
                        </td>
                        <td><?php echo number_format($quiz['students']); ?></td>
                        <td><?php echo number_format($quiz['total_attempts']); ?></td>
                        <td>
                            <?php if ($quiz['avg_score'] !== null): ?>
                                <span class="score-badge"><?php echo round($quiz['avg_score']); ?>%</span>
                            <?php else: ?>
                                <span class="score-badge no-data">No data</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($quiz['highest_score'] !== null): ?>
                                <span class="score-badge high"><?php echo round($quiz['highest_score']); ?>%</span>
                            <?php else: ?>
                                <span class="score-badge no-data">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="view-quiz-progress.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="action-btn view" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 0; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }

.empty-state { text-align: center; padding: 60px 20px; background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; }
.empty-state i { font-size: 48px; color: #94a3b8; margin-bottom: 16px; }
.empty-state h3 { font-size: 20px; color: #0f172a; margin: 0 0 8px 0; }
.empty-state p { color: #64748b; margin: 0 0 20px 0; }

.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-card { background: #ffffff; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; border: 1px solid #e9edf4; }
.stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.stat-icon.blue { background: #eff6ff; color: #2563eb; }
.stat-icon.green { background: #ecfdf5; color: #059669; }
.stat-icon.yellow { background: #fffbeb; color: #d97706; }
.stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
.stat-info h3 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0; }
.stat-info p { font-size: 13px; color: #64748b; margin: 2px 0 0 0; }

.table-wrapper { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: auto; }
.progress-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 800px; }
.progress-table thead { background: #f8fafc; border-bottom: 1px solid #e9edf4; }
.progress-table th { text-align: left; padding: 14px 16px; font-weight: 600; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
.progress-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; color: #0f172a; }
.progress-table tbody tr:hover { background: #f8fafc; }
.quiz-title { font-weight: 600; }

.status-badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: capitalize; }
.status-draft { background: #f1f5f9; color: #64748b; }
.status-published { background: #ecfdf5; color: #059669; }
.status-archived { background: #fef2f2; color: #dc2626; }

.score-badge { display: inline-block; padding: 2px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.score-badge { background: #ecfdf5; color: #059669; }
.score-badge.high { background: #dbeafe; color: #2563eb; }
.score-badge.no-data { background: #f1f5f9; color: #94a3b8; }

.action-btn { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; text-decoration: none; transition: all 0.2s ease; font-size: 13px; background: #eff6ff; color: #2563eb; }
.action-btn:hover { background: #2563eb; color: #fff; }

@media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .page-header h1 { font-size: 22px; } .progress-table { min-width: 600px; } }
@media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
</style>

<?php include '../includes/footer.php'; ?>