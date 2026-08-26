<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Manage Quizzes';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get all quizzes by this lecturer - using correct column names
$stmt = $pdo->prepare("
    SELECT q.quiz_id, q.title, q.time_limit, q.passing_score, q.status, q.created_at,
           c.name AS course_name, c.code AS course_code
    FROM quizzes q
    INNER JOIN courses c ON q.course_id = c.id
    WHERE q.lecturer_id = ?
    ORDER BY q.created_at DESC
");
$stmt->execute([$userId]);
$quizzes = $stmt->fetchAll();

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-list"></i> Manage Quizzes</h1>
            <p>View and manage all your created quizzes.</p>
        </div>
        <a href="create-quiz.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create New</a>
    </div>

    <?php if (empty($quizzes)): ?>
        <div class="empty-state">
            <i class="fas fa-question-circle"></i>
            <h3>No quizzes created yet</h3>
            <p>Create your first quiz to test your students.</p>
            <a href="create-quiz.php" class="btn btn-primary">Create First Quiz</a>
        </div>
    <?php else: ?>

    <div class="table-wrapper">
        <table class="quiz-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Time Limit</th>
                    <th>Passing Score</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $count = 1; ?>
                <?php foreach ($quizzes as $quiz): ?>
                    <tr>
                        <td><?php echo $count++; ?></td>
                        <td class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></td>
                        <td><?php echo htmlspecialchars($quiz['course_code']); ?></td>
                        <td><?php echo $quiz['time_limit']; ?> min</td>
                        <td><?php echo $quiz['passing_score']; ?>%</td>
                        <td>
                            <span class="status-badge status-<?php echo $quiz['status']; ?>">
                                <?php echo ucfirst($quiz['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($quiz['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="add-questions.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="action-btn add" title="Add Questions">
                                    <i class="fas fa-plus"></i>
                                </a>
                                <a href="edit-quiz.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="action-btn edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="view-quiz.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="action-btn view" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="delete-quiz.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="action-btn delete" onclick="return confirm('Delete this quiz?')" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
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
.page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 0; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }

.empty-state { text-align: center; padding: 60px 20px; background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; }
.empty-state i { font-size: 48px; color: #94a3b8; margin-bottom: 16px; }
.empty-state h3 { font-size: 20px; color: #0f172a; margin: 0 0 8px 0; }
.empty-state p { color: #64748b; margin: 0 0 20px 0; }

.table-wrapper { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: auto; }
.quiz-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 700px; }
.quiz-table thead { background: #f8fafc; border-bottom: 1px solid #e9edf4; }
.quiz-table th { text-align: left; padding: 14px 16px; font-weight: 600; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
.quiz-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; color: #0f172a; }
.quiz-table tbody tr:hover { background: #f8fafc; }
.quiz-title { font-weight: 600; }

.status-badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: capitalize; }
.status-draft { background: #f1f5f9; color: #64748b; }
.status-published { background: #ecfdf5; color: #059669; }
.status-archived { background: #fef2f2; color: #dc2626; }

.action-buttons { display: flex; gap: 6px; }
.action-btn { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; text-decoration: none; transition: all 0.2s ease; font-size: 13px; }
.action-btn.view { background: #eff6ff; color: #2563eb; }
.action-btn.view:hover { background: #2563eb; color: #fff; }
.action-btn.edit { background: #fffbeb; color: #d97706; }
.action-btn.edit:hover { background: #d97706; color: #fff; }
.action-btn.delete { background: #fef2f2; color: #dc2626; }
.action-btn.delete:hover { background: #dc2626; color: #fff; }
.action-btn.add { background: #ecfdf5; color: #059669; }
.action-btn.add:hover { background: #059669; color: #fff; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .page-header { flex-direction: column; align-items: flex-start; } .page-header .btn { width: 100%; justify-content: center; } }
</style>

<?php include '../includes/footer.php'; ?>