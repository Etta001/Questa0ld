<?php
session_start();
require_once '../includes/config.php';  // FIXED: added ../

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');  // FIXED: added ../
    exit();
}

$pageTitle = 'Create Quiz';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

$message = '';
$messageType = '';

// Get departments for dropdown
$deptStmt = $pdo->query("SELECT * FROM departments ORDER BY name");
$departments = $deptStmt->fetchAll();

// Get courses for dropdown
$courseStmt = $pdo->query("SELECT * FROM courses ORDER BY name");
$allCourses = $courseStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $course_id = $_POST['course_id'] ?? '';
    $department_id = $_POST['department_id'] ?? '';
    $time_limit = $_POST['time_limit'] ?? 30;
    $passing_score = $_POST['passing_score'] ?? 50;
    $status = $_POST['status'] ?? 'draft';
    $description = $_POST['description'] ?? '';

    if (empty($title) || empty($course_id) || empty($department_id)) {
        $message = 'Please fill in all required fields (Title, Department, and Course).';
        $messageType = 'error';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO quizzes 
            (title, course_id, lecturer_id, description, time_limit, passing_score, status, created_by, department_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $title, 
            $course_id, 
            $userId, 
            $description, 
            $time_limit, 
            $passing_score, 
            $status,
            $userId,
            $department_id
        ]);
        $quizId = $pdo->lastInsertId();
        
        $message = 'Quiz created successfully! <a href="add-questions.php?quiz_id=' . $quizId . '">Click here to add questions</a>';
        $messageType = 'success';
    }
}

include '../includes/header.php';  // FIXED: added ../
include 'sidebar.php';  // This is in the same folder (lecturer/)
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-plus-circle"></i> Create Quiz</h1>
            <p>Create a new quiz with questions and answers for your students.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-grid">

                    <div class="form-group">
                        <label for="title">Quiz Title <span class="required">*</span></label>
                        <input type="text" name="title" id="title" class="form-control" placeholder="e.g., HND1 Programming Quiz" required>
                    </div>

                    <div class="form-group">
                        <label for="department_id">Department <span class="required">*</span></label>
                        <select name="department_id" id="department_id" class="form-control" required onchange="filterCourses()">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="course_id">Course <span class="required">*</span></label>
                        <select name="course_id" id="course_id" class="form-control" required>
                            <option value="">Select Course</option>
                            <?php foreach ($allCourses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" data-dept="<?php echo $course['department_id']; ?>">
                                    <?php echo htmlspecialchars($course['code'] . ' - ' . $course['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="time_limit">Time Limit (minutes)</label>
                        <input type="number" name="time_limit" id="time_limit" class="form-control" placeholder="30" min="1" max="180" value="30">
                    </div>

                    <div class="form-group">
                        <label for="passing_score">Passing Score (%)</label>
                        <input type="number" name="passing_score" id="passing_score" class="form-control" placeholder="50" min="0" max="100" value="50">
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3" placeholder="Describe the quiz content, topics covered, and instructions for students..."></textarea>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Quiz
                        </button>
                        <a href="manage-quizzes.php" class="btn btn-secondary">Cancel</a>
                    </div>

                    <div class="form-group full-width">
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <div>
                                <strong>After creating the quiz,</strong> you will be able to add questions with options and correct answers.
                            </div>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

</div>

<script>
function filterCourses() {
    const departmentId = document.getElementById('department_id').value;
    const courseSelect = document.getElementById('course_id');
    const options = courseSelect.querySelectorAll('option');
    
    courseSelect.innerHTML = '<option value="">Select Course</option>';
    
    options.forEach(function(option) {
        const deptId = option.getAttribute('data-dept');
        if (option.value && (deptId == departmentId || departmentId === '')) {
            courseSelect.appendChild(option.cloneNode(true));
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    filterCourses();
});
</script>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }

.alert { padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 500; }
.alert-success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.alert-success a { color: #059669; font-weight: 700; }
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

.info-box { display: flex; gap: 12px; padding: 16px 20px; background: #eff6ff; border-radius: 12px; border: 1px solid #bfdbfe; }
.info-box i { color: #2563eb; font-size: 20px; flex-shrink: 0; margin-top: 2px; }
.info-box div { font-size: 14px; color: #1e293b; }

@media (max-width: 768px) { 
    .main-content { margin-left: 0; padding: 16px; } 
    .form-grid { grid-template-columns: 1fr; } 
    .form-group.full-width { grid-column: 1; } 
    .card-body { padding: 20px; } 
    .page-header h1 { font-size: 22px; }
}
</style>

<?php include '../includes/footer.php'; ?>