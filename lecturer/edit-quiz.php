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

$pageTitle = 'Edit Quiz';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get quiz details
$quizStmt = $pdo->prepare("SELECT * FROM quizzes WHERE quiz_id = ? AND lecturer_id = ?");
$quizStmt->execute([$quiz_id, $userId]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    header('Location: manage-quizzes.php');
    exit();
}

// Get courses for dropdown
$courseStmt = $pdo->query("SELECT * FROM courses ORDER BY name");
$courses = $courseStmt->fetchAll();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $course_id = $_POST['course_id'] ?? '';
    $time_limit = $_POST['time_limit'] ?? 30;
    $passing_score = $_POST['passing_score'] ?? 50;
    $status = $_POST['status'] ?? 'draft';
    $description = $_POST['description'] ?? '';

    if (empty($title) || empty($course_id)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        $stmt = $pdo->prepare("
            UPDATE quizzes 
            SET title = ?, course_id = ?, time_limit = ?, passing_score = ?, status = ?, description = ?
            WHERE quiz_id = ? AND lecturer_id = ?
        ");
        $stmt->execute([
            $title,
            $course_id,
            $time_limit,
            $passing_score,
            $status,
            $description,
            $quiz_id,
            $userId
        ]);
        $message = 'Quiz updated successfully!';
        $messageType = 'success';
    }
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-edit"></i> Edit Quiz</h1>
            <p>Update quiz details.</p>
        </div>
        <a href="manage-quizzes.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-grid">

                    <div class="form-group">
                        <label for="title">Quiz Title <span class="required">*</span></label>
                        <input type="text" name="title" id="title" class="form-control" value="<?php echo htmlspecialchars($quiz['title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="course_id">Course <span class="required">*</span></label>
                        <select name="course_id" id="course_id" class="form-control" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" <?php echo $course['id'] == $quiz['course_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['code'] . ' - ' . $course['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="time_limit">Time Limit (minutes)</label>
                        <input type="number" name="time_limit" id="time_limit" class="form-control" value="<?php echo $quiz['time_limit']; ?>" min="1" max="180">
                    </div>

                    <div class="form-group">
                        <label for="passing_score">Passing Score (%)</label>
                        <input type="number" name="passing_score" id="passing_score" class="form-control" value="<?php echo $quiz['passing_score']; ?>" min="0" max="100">
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="draft" <?php echo $quiz['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo $quiz['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="archived" <?php echo $quiz['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3"><?php echo htmlspecialchars($quiz['description']); ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Quiz</button>
                        <a href="view-quiz.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-secondary">Cancel</a>
                    </div>

                </div>
            </form>
        </div>
    </div>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }

.alert { padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 500; }
.alert-success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5; }

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; }
.card-body { padding: 28px 32px 32px 32px; }

.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 6px; }
.form-group .required { color: #dc2626; }
.form-control { width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; font-family: inherit; color: #0f172a; background: #ffffff; }
.form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
textarea.form-control { resize: vertical; min-height: 80px; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: 1; } .card-body { padding: 20px; } .page-header h1 { font-size: 22px; } }
</style>

<?php include '../includes/footer.php'; ?>