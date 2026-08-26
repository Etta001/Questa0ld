<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Quiz';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id']; // This is likely the students.id



// Get student's department from students table
// If students table doesn't have department_id, we need to get it from the course
$studentStmt = $pdo->prepare("
    SELECT s.* 
    FROM students s
    WHERE s.id = ?
");
$studentStmt->execute([$userId]);
$student = $studentStmt->fetch();

// If student has a course, get the department from the course
$departmentId = null;
if (!empty($student['course'])) {
    $courseDeptStmt = $pdo->prepare("
        SELECT department_id FROM courses WHERE name LIKE ? OR code LIKE ? LIMIT 1
    ");
    $searchTerm = '%' . $student['course'] . '%';
    $courseDeptStmt->execute([$searchTerm, $searchTerm]);
    $courseDept = $courseDeptStmt->fetch();
    if ($courseDept) {
        $departmentId = $courseDept['department_id'];
    }
}

// Get quizzes for student's department
if ($departmentId) {
    $quizStmt = $pdo->prepare("
        SELECT q.*, c.name AS course_name, c.code AS course_code,
               u.name AS lecturer_name,
               (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.quiz_id) AS total_questions,
               (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND student_id = ?) AS user_attempts,
               (SELECT MAX(score) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND student_id = ?) AS best_score
        FROM quizzes q
        INNER JOIN courses c ON q.course_id = c.id
        INNER JOIN users u ON q.lecturer_id = u.id
        WHERE q.status = 'published'
        AND q.department_id = ?
        ORDER BY q.created_at DESC
    ");
    $quizStmt->execute([$userId, $userId, $departmentId]);
} else {
    // If no department found, show all published quizzes
    $quizStmt = $pdo->prepare("
        SELECT q.*, c.name AS course_name, c.code AS course_code,
               u.name AS lecturer_name,
               (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.quiz_id) AS total_questions,
               (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND student_id = ?) AS user_attempts,
               (SELECT MAX(score) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND student_id = ?) AS best_score
        FROM quizzes q
        INNER JOIN courses c ON q.course_id = c.id
        INNER JOIN users u ON q.lecturer_id = u.id
        WHERE q.status = 'published'
        ORDER BY q.created_at DESC
    ");
    $quizStmt->execute([$userId, $userId]);
}
$quizzes = $quizStmt->fetchAll();

// Get student's course/department from students table
$studentStmt = $pdo->prepare("
    SELECT s.* 
    FROM students s
    WHERE s.id = ?
");
$studentStmt->execute([$userId]);
$student = $studentStmt->fetch();

// If student not found by id, try by student_id
if (!$student) {
    $studentStmt = $pdo->prepare("
        SELECT s.* 
        FROM students s
        WHERE s.student_id = ?
    ");
    $studentStmt->execute([$userId]);
    $student = $studentStmt->fetch();
}

// Get department/course name
$courseName = $student['course'] ?? 'General';

// Get available quizzes (published) - show all quizzes since we don't have department mapping
$quizStmt = $pdo->prepare("
    SELECT q.*, c.name AS course_name, c.code AS course_code,
           u.name AS lecturer_name,
           (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.quiz_id) AS total_questions,
           (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND student_id = ?) AS user_attempts,
           (SELECT MAX(score) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND student_id = ?) AS best_score
    FROM quizzes q
    INNER JOIN courses c ON q.course_id = c.id
    INNER JOIN users u ON q.lecturer_id = u.id
    WHERE q.status = 'published'
    ORDER BY q.created_at DESC
");
$quizStmt->execute([$userId, $userId]);
$quizzes = $quizStmt->fetchAll();

include 'includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <h1><i class="fas fa-puzzle-piece"></i> Practice Quizzes</h1>
        <p>Test your knowledge with interactive quizzes. Get instant feedback and explanations.</p>
        <?php if (!empty($student)): ?>
            <p style="font-size: 13px; color: #94a3b8; margin-top: 4px;">
                <i class="fas fa-user-graduate"></i> <?php echo htmlspecialchars($student['full_name']); ?> 
                <?php if (!empty($student['course'])): ?>
                    &bull; <?php echo htmlspecialchars($student['course']); ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if (empty($quizzes)): ?>
        <div class="empty-state">
            <i class="fas fa-question-circle"></i>
            <h3>No quizzes available</h3>
            <p>Your lecturers haven't published any quizzes yet.</p>
            <div class="empty-state-actions">
                <a href="question-bank.php" class="btn btn-primary"><i class="fas fa-book"></i> Browse Question Bank</a>
                <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
            </div>
        </div>
    <?php else: ?>

    <div class="quiz-grid">
        <?php foreach ($quizzes as $quiz): ?>
            <div class="quiz-card">
                <div class="quiz-card-header">
                    <span class="quiz-status"><?php echo $quiz['total_questions']; ?> Questions</span>
                    <span class="quiz-time"><i class="fas fa-clock"></i> <?php echo $quiz['time_limit']; ?> min</span>
                </div>
                <div class="quiz-card-body">
                    <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                    <p class="quiz-course"><?php echo htmlspecialchars($quiz['course_code']); ?> - <?php echo htmlspecialchars($quiz['course_name']); ?></p>
                    <p class="quiz-lecturer"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($quiz['lecturer_name']); ?></p>
                    <div class="quiz-progress">
                        <?php if ($quiz['user_attempts'] > 0): ?>
                            <span class="attempts-badge"><i class="fas fa-check-circle" style="color: #059669;"></i> Attempted (<?php echo $quiz['user_attempts']; ?>x)</span>
                            <?php if ($quiz['best_score'] !== null): ?>
                                <span class="score-badge">Best: <?php echo round($quiz['best_score']); ?>%</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="attempts-badge"><i class="fas fa-hourglass-half"></i> Not attempted</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="quiz-card-footer">
                    <a href="take-quiz.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-primary">
                        <i class="fas fa-play"></i> <?php echo $quiz['user_attempts'] > 0 ? 'Retake Quiz' : 'Start Quiz'; ?>
                    </a>
                    <a href="view-quiz-details.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-secondary">
                        <i class="fas fa-eye"></i> Details
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

.empty-state { text-align: center; padding: 60px 20px; background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; }
.empty-state i { font-size: 48px; color: #94a3b8; margin-bottom: 16px; }
.empty-state h3 { font-size: 20px; color: #0f172a; margin: 0 0 8px 0; }
.empty-state p { color: #64748b; margin: 0 0 20px 0; }
.empty-state-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }

.quiz-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
.quiz-card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: hidden; transition: box-shadow 0.2s ease; }
.quiz-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.07); }
.quiz-card-header { padding: 14px 20px; background: #f8fafc; border-bottom: 1px solid #e9edf4; display: flex; justify-content: space-between; align-items: center; }
.quiz-status { font-size: 12px; font-weight: 600; color: #2563eb; background: #eff6ff; padding: 2px 12px; border-radius: 20px; }
.quiz-time { font-size: 12px; color: #64748b; }
.quiz-time i { margin-right: 4px; }
.quiz-card-body { padding: 18px 20px; }
.quiz-card-body h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0 0 6px 0; }
.quiz-card-body .quiz-course { font-size: 13px; color: #64748b; margin: 0 0 4px 0; }
.quiz-card-body .quiz-lecturer { font-size: 12px; color: #94a3b8; margin: 0 0 12px 0; }
.quiz-progress { display: flex; gap: 12px; flex-wrap: wrap; }
.attempts-badge { font-size: 12px; color: #64748b; }
.score-badge { font-size: 12px; font-weight: 600; color: #059669; background: #ecfdf5; padding: 2px 10px; border-radius: 20px; }
.quiz-card-footer { padding: 14px 20px; border-top: 1px solid #e9edf4; display: flex; gap: 10px; }
.quiz-card-footer .btn { flex: 1; justify-content: center; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .quiz-grid { grid-template-columns: 1fr; } .page-header h1 { font-size: 22px; } }
</style>

<?php include 'includes/footer.php'; ?>