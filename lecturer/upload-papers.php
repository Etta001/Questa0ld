<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Upload Paper';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

$message = '';
$messageType = '';

// Get departments for dropdown
$deptStmt = $pdo->query("SELECT * FROM departments ORDER BY name");
$departments = $deptStmt->fetchAll();

// Get courses for dropdown
$courseStmt = $pdo->query("SELECT * FROM courses ORDER BY name");
$courses = $courseStmt->fetchAll();

// Get programs for dropdown
$programStmt = $pdo->query("SELECT * FROM programs ORDER BY name");
$programs = $programStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'] ?? '';
    $year = $_POST['year'] ?? '';
    $semester = $_POST['semester'] ?? '';
    $title = $_POST['title'] ?? '';
    $tags = $_POST['tags'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $has_answer = isset($_POST['has_answer']) ? 1 : 0;

    if (empty($course_id) || empty($year) || empty($semester) || empty($title)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } elseif (!isset($_FILES['paper_file']) || $_FILES['paper_file']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Please select a valid PDF file to upload.';
        $messageType = 'error';
    } else {
        $file = $_FILES['paper_file'];
        $fileType = mime_content_type($file['tmp_name']);

        if ($fileType !== 'application/pdf') {
            $message = 'Only PDF files are allowed.';
            $messageType = 'error';
        } elseif ($file['size'] > 10485760) {
            $message = 'File size exceeds 10MB limit.';
            $messageType = 'error';
        } else {
            $uploadDir = '../uploads/papers/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
            $filePath = $uploadDir . $filename;

            // Handle solution file if uploaded
            $solutionPath = null;
            if (isset($_FILES['solution_file']) && $_FILES['solution_file']['error'] === UPLOAD_ERR_OK) {
                $solFile = $_FILES['solution_file'];
                $solType = mime_content_type($solFile['tmp_name']);
                if ($solType === 'application/pdf') {
                    $solFilename = time() . '_sol_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $solFile['name']);
                    $solutionPath = $uploadDir . $solFilename;
                    move_uploaded_file($solFile['tmp_name'], $solutionPath);
                }
            }

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                $stmt = $pdo->prepare("
                    INSERT INTO question_papers
                    (title, course_id, year, semester, file_path, solution_file_path, has_answer, tags, notes, uploaded_by, upload_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");

                $stmt->execute([
                    $title,
                    $course_id,
                    $year,
                    $semester,
                    $filePath,
                    $solutionPath,
                    $has_answer,
                    $tags,
                    $notes,
                    $userId
                ]);

                $message = 'Paper uploaded successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to upload file. Please try again.';
                $messageType = 'error';
            }
        }
    }
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1><i class="fas fa-cloud-upload-alt"></i> Upload Paper</h1>
        <p>Share past question papers with your students.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <div class="form-grid">

                    <div class="form-group">
                        <label for="program_id">Program <span class="required">*</span></label>
                        <select name="program_id" id="program_id" class="form-control" required>
                            <option value="">Select Program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['id']; ?>">
                                    <?php echo htmlspecialchars($program['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="course_id">Course <span class="required">*</span></label>
                        <select name="course_id" id="course_id" class="form-control" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['code'] . ' - ' . $course['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="year">Year <span class="required">*</span></label>
                        <select name="year" id="year" class="form-control" required>
                            <option value="">Select Year</option>
                            <?php
                            $currentYear = date('Y');
                            for ($i = $currentYear; $i >= $currentYear - 5; $i--) {
                                $year = $i . '/' . ($i + 1);
                                echo '<option value="' . $year . '">' . $year . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="semester">Semester <span class="required">*</span></label>
                        <select name="semester" id="semester" class="form-control" required>
                            <option value="">Select Semester</option>
                            <option value="Semester 1">Semester 1</option>
                            <option value="Semester 2">Semester 2</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="title">Paper Title <span class="required">*</span></label>
                        <input type="text" name="title" id="title" class="form-control" placeholder="e.g., Computer Science HND1 Exam 2024" required>
                    </div>

                    <div class="form-group">
                        <label for="tags">Tags</label>
                        <input type="text" name="tags" id="tags" class="form-control" placeholder="e.g., programming, databases">
                    </div>

                    <div class="form-group">
                        <label for="has_answer">Has Answer Key?</label>
                        <select name="has_answer" id="has_answer" class="form-control">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="paper_file">PDF File <span class="required">*</span></label>
                        <input type="file" name="paper_file" id="paper_file" class="form-control-file" accept=".pdf" required>
                        <small class="file-hint">Maximum file size: 10MB. Only PDF files are allowed.</small>
                    </div>

                    <div class="form-group full-width">
                        <label for="solution_file">Solution File (Optional)</label>
                        <input type="file" name="solution_file" id="solution_file" class="form-control-file" accept=".pdf">
                        <small class="file-hint">Upload answer/solution PDF if available.</small>
                    </div>

                    <div class="form-group full-width">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Additional notes about this paper..."></textarea>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload Paper
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 0; }

.alert { padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 500; }
.alert-success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5; }

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
.card-body { padding: 28px 32px 32px 32px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 6px; }
.form-group .required { color: #dc2626; }
.form-control { width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; font-family: inherit; color: #0f172a; background: #ffffff; transition: border-color 0.2s ease; }
.form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
.form-control-file { width: 100%; padding: 12px; border: 2px dashed #d1d5db; border-radius: 10px; font-size: 14px; cursor: pointer; }
.form-control-file:hover { border-color: #2563eb; }
.file-hint { display: block; font-size: 12px; color: #94a3b8; margin-top: 6px; }
textarea.form-control { resize: vertical; min-height: 80px; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: 1; } .card-body { padding: 20px; } .page-header h1 { font-size: 22px; } }
</style>

<?php include '../includes/footer.php'; ?>