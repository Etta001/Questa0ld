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

$pageTitle = 'Add Questions';
$currentUser = getCurrentUser($pdo);

// Get quiz details
$quizStmt = $pdo->prepare("SELECT * FROM quizzes WHERE quiz_id = ? AND lecturer_id = ?");
$quizStmt->execute([$quiz_id, $currentUser['id']]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    header('Location: manage-quizzes.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_text = $_POST['question_text'] ?? '';
    $question_type = $_POST['question_type'] ?? 'multiple_choice';
    $options = $_POST['options'] ?? '';
    $correct_answer = $_POST['correct_answer'] ?? '';
    $points = $_POST['points'] ?? 1;
    $order_number = $_POST['order_number'] ?? 0;

    if (empty($question_text) || empty($correct_answer)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO quiz_questions 
            (quiz_id, question_text, question_type, options, correct_answer, points, order_number)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $quiz_id,
            $question_text,
            $question_type,
            $options,
            $correct_answer,
            $points,
            $order_number
        ]);
        $message = 'Question added successfully!';
        $messageType = 'success';
    }
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-question-circle"></i> Add Questions</h1>
            <p>Adding questions for: <strong><?php echo htmlspecialchars($quiz['title']); ?></strong></p>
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
            <form method="POST" id="questionForm">
                <div class="form-grid">

                    <div class="form-group full-width">
                        <label>Question Text <span class="required">*</span></label>
                        <textarea name="question_text" class="form-control" rows="3" placeholder="Enter the question..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Question Type</label>
                        <select name="question_type" id="question_type" class="form-control" onchange="updateOptions()">
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="true_false">True / False</option>
                            <option value="fill_blank">Fill in the Blank</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Points</label>
                        <input type="number" name="points" class="form-control" value="1" min="1">
                    </div>

                    <div class="form-group full-width" id="optionsContainer">
                        <label>Options <span class="required">*</span></label>
                        <div class="options-grid">
                            <div class="option-row">
                                <span class="option-label">A</span>
                                <input type="text" name="option_a" id="option_a" class="form-control option-input" placeholder="Option A" value="Option A">
                            </div>
                            <div class="option-row">
                                <span class="option-label">B</span>
                                <input type="text" name="option_b" id="option_b" class="form-control option-input" placeholder="Option B" value="Option B">
                            </div>
                            <div class="option-row">
                                <span class="option-label">C</span>
                                <input type="text" name="option_c" id="option_c" class="form-control option-input" placeholder="Option C" value="Option C">
                            </div>
                            <div class="option-row">
                                <span class="option-label">D</span>
                                <input type="text" name="option_d" id="option_d" class="form-control option-input" placeholder="Option D" value="Option D">
                            </div>
                        </div>
                        <small class="form-hint">Enter options for multiple choice questions.</small>
                        <input type="hidden" name="options" id="options_json">
                    </div>

                    <div class="form-group">
                        <label>Correct Answer <span class="required">*</span></label>
                        <select name="correct_answer" id="correct_answer" class="form-control" required>
                            <option value="">Select Correct Answer</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="true">True</option>
                            <option value="false">False</option>
                        </select>
                        <small class="form-hint" id="answerHint">For multiple choice: A, B, C, or D. For true/false: true or false.</small>
                    </div>

                    <div class="form-group">
                        <label>Order Number</label>
                        <input type="number" name="order_number" class="form-control" value="0" min="0">
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Question</button>
                        <a href="manage-quizzes.php" class="btn btn-secondary">Done - Go to Quizzes</a>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <?php
    // Get existing questions
    $qStmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
    $qStmt->execute([$quiz_id]);
    $questions = $qStmt->fetchAll();
    ?>

    <?php if (!empty($questions)): ?>
    <div class="card" style="margin-top: 20px;">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Questions Added (<?php echo count($questions); ?>)</h3>
        </div>
        <div class="card-body">
            <?php $count = 1; ?>
            <?php foreach ($questions as $q): ?>
                <div class="question-item">
                    <span class="q-number"><?php echo $count++; ?>.</span>
                    <span class="q-text"><?php echo htmlspecialchars($q['question_text']); ?></span>
                    <span class="q-type"><?php echo str_replace('_', ' ', $q['question_type']); ?></span>
                    <span class="q-answer">Answer: <?php echo htmlspecialchars($q['correct_answer']); ?></span>
                    <span class="q-points"><?php echo $q['points']; ?> pts</span>
                    <div class="q-actions">
                        <a href="edit-question.php?id=<?php echo $q['id']; ?>&quiz_id=<?php echo $quiz_id; ?>" class="q-edit" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="delete-question.php?id=<?php echo $q['id']; ?>&quiz_id=<?php echo $quiz_id; ?>" class="q-delete" onclick="return confirm('Delete this question?')" title="Delete">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
function updateOptions() {
    const type = document.getElementById('question_type').value;
    const optionsContainer = document.getElementById('optionsContainer');
    const correctAnswer = document.getElementById('correct_answer');
    const answerHint = document.getElementById('answerHint');

    if (type === 'true_false') {
        // Hide options, show True/False
        optionsContainer.style.display = 'none';
        correctAnswer.innerHTML = `
            <option value="">Select Correct Answer</option>
            <option value="true">True</option>
            <option value="false">False</option>
        `;
        answerHint.textContent = 'For true/false: select "True" or "False".';
    } else if (type === 'fill_blank') {
        // Hide options, show text input for answer
        optionsContainer.style.display = 'none';
        correctAnswer.innerHTML = `
            <option value="">Enter the correct answer</option>
            <option value="true">True</option>
            <option value="false">False</option>
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
        `;
        answerHint.textContent = 'For fill in the blank: enter the exact answer.';
    } else {
        // Multiple Choice - show options
        optionsContainer.style.display = 'block';
        correctAnswer.innerHTML = `
            <option value="">Select Correct Answer</option>
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
            <option value="true">True</option>
            <option value="false">False</option>
        `;
        answerHint.textContent = 'For multiple choice: select A, B, C, or D.';
    }
}

// Form submit handler to build JSON options
document.getElementById('questionForm').addEventListener('submit', function(e) {
    const type = document.getElementById('question_type').value;

    if (type === 'multiple_choice') {
        const options = {
            A: document.getElementById('option_a').value || 'Option A',
            B: document.getElementById('option_b').value || 'Option B',
            C: document.getElementById('option_c').value || 'Option C',
            D: document.getElementById('option_d').value || 'Option D'
        };
        document.getElementById('options_json').value = JSON.stringify(options);
    } else {
        // For true/false and fill_blank, store empty object
        document.getElementById('options_json').value = '{}';
    }
});

// Run on page load
document.addEventListener('DOMContentLoaded', function() {
    updateOptions();
});
</script>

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
.card-body { padding: 24px 28px 28px 28px; }
.card-header { padding: 14px 22px; border-bottom: 1px solid #e9edf4; }
.card-header h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0; }
.card-header h3 i { margin-right: 8px; color: #64748b; }

.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 5px; }
.form-group .required { color: #dc2626; }
.form-control { width: 100%; padding: 9px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; font-family: inherit; color: #0f172a; background: #ffffff; }
.form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
textarea.form-control { resize: vertical; }
.form-hint { display: block; font-size: 12px; color: #94a3b8; margin-top: 4px; }

.options-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.option-row {
    display: flex;
    align-items: center;
    gap: 10px;
}
.option-label {
    font-weight: 700;
    color: #2563eb;
    min-width: 20px;
    font-size: 14px;
}
.option-input {
    flex: 1;
}

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

.question-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; background: #f8fafc; border-radius: 10px; margin-bottom: 8px; flex-wrap: wrap; }
.question-item:last-child { margin-bottom: 0; }
.q-number { font-weight: 700; color: #2563eb; min-width: 30px; }
.q-text { flex: 1; font-size: 13px; color: #0f172a; min-width: 150px; }
.q-type { font-size: 11px; color: #64748b; background: #f1f5f9; padding: 2px 10px; border-radius: 20px; }
.q-answer { font-size: 12px; font-weight: 600; color: #059669; background: #ecfdf5; padding: 2px 12px; border-radius: 20px; }
.q-points { font-size: 11px; color: #64748b; background: #f1f5f9; padding: 2px 10px; border-radius: 20px; }
.q-actions { display: flex; gap: 6px; }
.q-edit { color: #d97706; text-decoration: none; padding: 4px 8px; border-radius: 6px; transition: all 0.2s ease; }
.q-edit:hover { background: #fffbeb; }
.q-delete { color: #dc2626; text-decoration: none; padding: 4px 8px; border-radius: 6px; transition: all 0.2s ease; }
.q-delete:hover { background: #fef2f2; }

@media (max-width: 768px) { 
    .main-content { margin-left: 0; padding: 16px; } 
    .form-grid { grid-template-columns: 1fr; } 
    .form-group.full-width { grid-column: 1; } 
    .card-body { padding: 18px; } 
    .page-header h1 { font-size: 22px; } 
    .options-grid { grid-template-columns: 1fr; }
    .question-item { flex-direction: column; align-items: flex-start; }
}
</style>

<?php include '../includes/footer.php'; ?>