<?php
require_once 'includes/config.php';
requireLogin();

$pageTitle = 'My Exam Results';
$showSidebar = true;

$currentUser = getCurrentUser($pdo);
$studentId = $currentUser['id'];
$studentName = $currentUser['name'];
$studentMatricule = $currentUser['matricule'] ?? 'Not assigned';
$studentDept = '';

if ($currentUser['department_id']) {
    $deptStmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
    $deptStmt->execute([$currentUser['department_id']]);
    $dept = $deptStmt->fetch();
    $studentDept = $dept ? $dept['name'] : 'Not assigned';
}

$selectedSemester = isset($_GET['semester']) ? intval($_GET['semester']) : 1;
$selectedYear = isset($_GET['year']) ? $_GET['year'] : '2025/2026';

$stmt = $pdo->prepare("
    SELECT * FROM exam_results
    WHERE student_id = ? AND semester = ? AND academic_year = ?
    ORDER BY course_code
");
$stmt->execute([$studentId, $selectedSemester, $selectedYear]);
$results = $stmt->fetchAll();

$totalCredits = 0;
$totalPoints = 0;
$totalCA = 0;
$totalExam = 0;
$totalScore = 0;

$gradePoints = [
    'A+' => 4.0, 'A' => 4.0, 'A-' => 3.7,
    'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7,
    'C+' => 2.3, 'C' => 2.0, 'C-' => 1.7,
    'D' => 1.0, 'F' => 0.0
];

foreach ($results as $result) {
    $point = isset($gradePoints[$result['grade']]) ? $gradePoints[$result['grade']] : 0;
    $totalPoints += $point * $result['credit'];
    $totalCredits += $result['credit'];
    $totalCA += $result['ca_score'];
    $totalExam += $result['exam_score'];
    $totalScore += $result['total_score'];
}

$gpa = $totalCredits > 0 ? number_format($totalPoints / $totalCredits, 2) : '0.00';
$averageScore = count($results) > 0 ? floor($totalScore / count($results)) : 0;
$datePrinted = date('F j, Y g:i A');

$semesterStmt = $pdo->prepare("
    SELECT DISTINCT semester, academic_year FROM exam_results
    WHERE student_id = ? ORDER BY academic_year DESC, semester DESC
");
$semesterStmt->execute([$studentId]);
$availableSemesters = $semesterStmt->fetchAll();

function getOverallGrade($gpa) {
    $gpa = (float) $gpa;
    if ($gpa >= 3.8) return 'A+';
    if ($gpa >= 3.5) return 'A';
    if ($gpa >= 3.2) return 'B+';
    if ($gpa >= 2.8) return 'B';
    if ($gpa >= 2.5) return 'C+';
    if ($gpa >= 2.0) return 'C';
    if ($gpa >= 1.5) return 'D';
    return 'F';
}

function getOverallRemark($gpa) {
    $gpa = (float) $gpa;
    if ($gpa >= 3.5) return 'First Class Honours';
    if ($gpa >= 3.0) return 'Second Class Honours (Upper)';
    if ($gpa >= 2.5) return 'Second Class Honours (Lower)';
    if ($gpa >= 2.0) return 'Third Class Honours';
    if ($gpa >= 1.0) return 'Pass';
    return 'Fail';
}

function getGradeClass($grade) {
    $grade = strtoupper(trim((string) $grade));
    if (strpos($grade, 'A') === 0) return 'grade-a';
    if (strpos($grade, 'B') === 0) return 'grade-b';
    if (strpos($grade, 'C') === 0) return 'grade-c';
    if (strpos($grade, 'D') === 0) return 'grade-d';
    return 'grade-f';
}

function getOverallGradeClass($grade) {
    $grade = strtoupper(trim((string) $grade));
    if ($grade === 'A+') return 'overall-aplus';
    if ($grade === 'A') return 'overall-a';
    if ($grade === 'B+') return 'overall-bplus';
    if ($grade === 'B') return 'overall-b';
    if ($grade === 'C+') return 'overall-cplus';
    if ($grade === 'C') return 'overall-c';
    if ($grade === 'D') return 'overall-d';
    return 'overall-f';
}

function getCAScoreClass($score) {
    $score = (float) $score;
    if ($score < 15) return 'score-low';
    if ($score <= 24) return 'score-medium';
    return 'score-high';
}

function getExamScoreClass($score) {
    $score = (float) $score;
    if ($score < 35) return 'score-low';
    if ($score <= 55) return 'score-medium';
    return 'score-high';
}

$overallGrade = getOverallGrade($gpa);
$overallGradeClass = getOverallGradeClass($overallGrade);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-chart-line" style="color: #f59e0b;"></i> My Exam Results</h1>
            <p>View your semester results, GPA, and download your result slip</p>
        </div>

        <?php if (count($results) > 0): ?>
            <button type="button" class="print-result-btn" onclick="window.print()">
                <i class="fas fa-print"></i>
                Print Result Slip
            </button>
        <?php endif; ?>
    </div>

    <div class="semester-selector">
        <span class="selector-label"><i class="fas fa-calendar-alt"></i> Select Semester:</span>
        <div class="semester-buttons">
            <?php if (count($availableSemesters) > 0): ?>
                <?php foreach ($availableSemesters as $sem): ?>
                    <?php if ($sem['semester'] == $selectedSemester && $sem['academic_year'] == $selectedYear): ?>
                        <span class="semester-active">Semester <?php echo $sem['semester']; ?> (<?php echo htmlspecialchars($sem['academic_year']); ?>)</span>
                    <?php else: ?>
                        <a href="?semester=<?php echo $sem['semester']; ?>&year=<?php echo urlencode($sem['academic_year']); ?>" class="semester-link">
                            Semester <?php echo $sem['semester']; ?> (<?php echo htmlspecialchars($sem['academic_year']); ?>)
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <span class="semester-active">No results available yet</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (count($results) > 0): ?>
        <div class="result-slip" id="resultSlip">
            <div class="watermark">
                <img src="assets/images/watermark.jpg" alt="Watermark">
            </div>

            <div class="result-header">
                <div class="logo-row">
                    <div class="logo-left">
                        <img src="assets/images/school-logo.jpg" alt="School Logo" class="circular-logo">
                    </div>

                    <div class="logo-center">
                        <h2></h2>
                        <p>Auth No: </p>
                        <p class="motto">"Lighting the Path to Professionalism"</p>
                    </div>

                    <div class="logo-right">
                        <img src="assets/images/affiliate-logo.jpg" alt="Affiliate Logo" class="circular-logo">
                    </div>
                </div>

                <div class="title-section">
                    <h3>STATEMENT OF RESULT</h3>
                    <p><?php echo $selectedSemester == 1 ? 'FIRST SEMESTER' : 'SECOND SEMESTER'; ?> <?php echo htmlspecialchars($selectedYear); ?> ACADEMIC SESSION</p>
                </div>

                <div class="print-date">
                    Date Printed: <?php echo htmlspecialchars($datePrinted); ?>
                </div>
            </div>

            <table class="student-info-table">
                <tr>
                    <th>NAME</th>
                    <td><?php echo strtoupper(htmlspecialchars($studentName)); ?></td>
                    <th>MATRICULE</th>
                    <td><?php echo htmlspecialchars($studentMatricule); ?></td>
                </tr>
                <tr>
                    <th>DEPARTMENT</th>
                    <td><?php echo strtoupper(htmlspecialchars($studentDept)); ?></td>
                    <th>LEVEL</th>
                    <td>HND 2</td>
                </tr>
                <tr>
                    <th>SEMESTER</th>
                    <td><?php echo $selectedSemester == 1 ? 'FIRST SEMESTER' : 'SECOND SEMESTER'; ?></td>
                    <th>ACADEMIC YEAR</th>
                    <td><?php echo htmlspecialchars($selectedYear); ?></td>
                </tr>
            </table>

            <table class="results-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>CODE</th>
                        <th>COURSE TITLE</th>
                        <th>CR</th>
                        <th>CA</th>
                        <th>EXAM</th>
                        <th>TOTAL</th>
                        <th>GRADE</th>
                        <th>GP</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $count = 1; foreach ($results as $result): ?>
                        <?php
                            $gradePoint = isset($gradePoints[$result['grade']]) ? $gradePoints[$result['grade']] : 0;
                            $caColor = getCAScoreClass($result['ca_score']);
                            $examColor = getExamScoreClass($result['exam_score']);
                            $gradeClass = getGradeClass($result['grade']);
                        ?>

                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($result['course_code']); ?></td>
                            <td class="course-title"><?php echo htmlspecialchars($result['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($result['credit']); ?></td>
                            <td class="<?php echo $caColor; ?>"><strong><?php echo htmlspecialchars($result['ca_score']); ?></strong></td>
                            <td class="<?php echo $examColor; ?>"><strong><?php echo htmlspecialchars($result['exam_score']); ?></strong></td>
                            <td><strong><?php echo htmlspecialchars($result['total_score']); ?></strong></td>
                            <td class="<?php echo $gradeClass; ?>"><strong><?php echo htmlspecialchars($result['grade']); ?></strong></td>
                            <td><?php echo number_format($gradePoint, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <td colspan="3"><strong>TOTAL</strong></td>
                        <td><strong><?php echo $totalCredits; ?></strong></td>
                        <td><strong><?php echo $totalCA; ?></strong></td>
                        <td><strong><?php echo $totalExam; ?></strong></td>
                        <td><strong><?php echo $totalScore; ?></strong></td>
                        <td></td>
                        <td><strong><?php echo number_format($totalPoints, 2); ?></strong></td>
                    </tr>

                    <tr class="overall-grade-table-row">
                        <td colspan="7"></td>
                        <td>
                            <span class="overall-grade-label">OVERALL GRADE</span>
                            <strong class="overall-grade <?php echo $overallGradeClass; ?>"><?php echo $overallGrade; ?></strong>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <div class="gpa-section">
                <div class="gpa-box">
                    <span class="gpa-label">GPA</span>
                    <span class="gpa-value"><?php echo $gpa; ?></span>
                </div>

                <div class="gpa-box">
                    <span class="gpa-label">REMARK</span>
                    <span class="gpa-remark"><?php echo getOverallRemark($gpa); ?></span>
                </div>

                <div class="gpa-box">
                    <span class="gpa-label">AVERAGE</span>
                    <span class="gpa-value"><?php echo $averageScore; ?>%</span>
                </div>
            </div>

            <div class="result-footer">
                <p>NB: This result slip is not valid for official purposes without the signature of the Dean and stamp of the institution.</p>

                <div class="signatures">
                    <div class="signature-line">
                        <span>_________________________</span>
                        <span>Dean of Academic Affairs</span>
                    </div>

                    <div class="signature-line">
                        <span>_________________________</span>
                        <span>Date</span>
                    </div>

                    <div class="signature-line">
                        <span>_________________________</span>
                        <span>Registrar</span>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-chart-line"></i>
            <h3>No Results Available</h3>
            <p>Your results are not yet published.</p>
        </div>
    <?php endif; ?>
</div>

<style>
* {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.page-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 16px !important;
}

.print-result-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    background: #f59e0b !important;
    color: #111827 !important;
    border: none !important;
    border-radius: 10px !important;
    padding: 12px 18px !important;
    font-weight: 800 !important;
    cursor: pointer !important;
    box-shadow: 0 8px 20px rgba(245, 158, 11, 0.25) !important;
}

.print-result-btn i {
    color: #111827 !important;
}

.print-result-btn:hover {
    background: #d97706 !important;
}

.semester-selector {
    display: flex !important;
    align-items: center !important;
    flex-wrap: wrap !important;
    gap: 10px !important;
    margin: 8px 0 16px !important;
    padding: 12px 14px !important;
    background: rgba(15, 23, 42, 0.72) !important;
    border: 1px solid rgba(245, 158, 11, 0.28) !important;
    border-radius: 10px !important;
}

.selector-label {
    color: #f8fafc !important;
    font-weight: 800 !important;
}

.selector-label i {
    color: #f59e0b !important;
}

.semester-buttons {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
}

.semester-active,
.semester-link {
    display: inline-flex !important;
    align-items: center !important;
    min-height: 34px !important;
    padding: 6px 12px !important;
    border-radius: 8px !important;
    font-weight: 800 !important;
    text-decoration: none !important;
}

.semester-active {
    background: #f59e0b !important;
    color: #111827 !important;
}

.semester-link {
    background: #ffffff !important;
    color: #1a1a2e !important;
    border: 1px solid #cbd5e1 !important;
}

.result-slip,
.result-slip * {
    color: #1a1a2e !important;
}

.result-slip {
    background: #ffffff !important;
    border-radius: 16px !important;
    padding: 32px !important;
    margin-bottom: 24px !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05) !important;
    position: relative !important;
    overflow: hidden !important;
}

.result-slip > *:not(.watermark) {
    position: relative !important;
    z-index: 2 !important;
}

.watermark {
    position: absolute !important;
    top: 50% !important;
    left: 50% !important;
    transform: translate(-50%, -50%) !important;
    opacity: 0.055 !important;
    pointer-events: none !important;
    z-index: 1 !important;
}

.watermark img {
    width: 350px !important;
    height: 350px !important;
    border-radius: 50% !important;
    object-fit: contain !important;
}

.logo-row {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    margin-bottom: 16px !important;
    gap: 16px !important;
}

.logo-left,
.logo-right {
    flex: 0 0 80px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}

.logo-center {
    text-align: center !important;
    flex: 1 !important;
    padding: 0 10px !important;
}

.circular-logo {
    width: 70px !important;
    height: 70px !important;
    border-radius: 50% !important;
    object-fit: cover !important;
    border: 2px solid #f59e0b !important;
    background: #ffffff !important;
    padding: 4px !important;
}

.logo-center h2 {
    font-size: 14px !important;
    font-weight: 800 !important;
    color: #1a1a2e !important;
    margin: 0 !important;
    line-height: 1.3 !important;
}

.logo-center p {
    font-size: 11px !important;
    color: #64748b !important;
    margin: 2px 0 !important;
}

.motto {
    font-style: italic !important;
}

.title-section {
    text-align: center !important;
    margin-bottom: 8px !important;
    padding-bottom: 10px !important;
    border-bottom: 2px solid #1a1a2e !important;
}

.title-section h3 {
    font-size: 17px !important;
    font-weight: 800 !important;
    color: #1a1a2e !important;
    margin: 0 !important;
}

.title-section p {
    font-size: 12px !important;
    color: #64748b !important;
    margin-top: 4px !important;
}

.print-date {
    color: #1a1a2e !important;
    font-size: 11px !important;
    font-weight: 800 !important;
    text-align: right !important;
    margin: 0 0 12px !important;
}

.student-info-table {
    width: 100% !important;
    border-collapse: collapse !important;
    margin-bottom: 20px !important;
    background: #f8fafc !important;
    border: 1px solid #dbe4ee !important;
    border-radius: 10px !important;
    overflow: hidden !important;
}

.student-info-table th,
.student-info-table td {
    border: 1px solid #dbe4ee !important;
    padding: 10px 12px !important;
    text-align: left !important;
    vertical-align: middle !important;
}

.student-info-table th {
    width: 16% !important;
    background: #eef2f7 !important;
    color: #64748b !important;
    font-size: 12px !important;
    font-weight: 900 !important;
}

.student-info-table td {
    width: 34% !important;
    background: #ffffff !important;
    color: #1a1a2e !important;
    font-size: 13px !important;
    font-weight: 900 !important;
}

.results-table {
    width: 100% !important;
    border-collapse: collapse !important;
    margin-bottom: 14px !important;
    font-size: 12px !important;
}

.results-table th {
    background: #1a1a2e !important;
    padding: 8px 6px !important;
    text-align: center !important;
    font-weight: 800 !important;
    color: #ffffff !important;
    border: 1px solid #334155 !important;
}

.results-table td {
    padding: 8px 6px !important;
    text-align: center !important;
    border: 1px solid #e2e8f0 !important;
    color: #1a1a2e !important;
    background: rgba(255, 255, 255, 0.9) !important;
}

.results-table td:nth-child(3) {
    text-align: left !important;
}

.course-title {
    color: #1a1a2e !important;
    font-weight: 800 !important;
}

.results-table tfoot td {
    background: #f1f5f9 !important;
    font-weight: 800 !important;
    border-top: 2px solid #1a1a2e !important;
}

.score-low,
.score-low strong {
    color: #ef4444 !important;
    font-weight: 900 !important;
}

.score-medium,
.score-medium strong {
    color: #f59e0b !important;
    font-weight: 900 !important;
}

.score-high,
.score-high strong {
    color: #10b981 !important;
    font-weight: 900 !important;
}

.grade-a,
.grade-a strong {
    color: #10b981 !important;
    font-weight: 900 !important;
}

.grade-b,
.grade-b strong {
    color: #3b82f6 !important;
    font-weight: 900 !important;
}

.grade-c,
.grade-c strong {
    color: #f59e0b !important;
    font-weight: 900 !important;
}

.grade-d,
.grade-d strong {
    color: #f97316 !important;
    font-weight: 900 !important;
}

.grade-f,
.grade-f strong {
    color: #ef4444 !important;
    font-weight: 900 !important;
}

.overall-grade-table-row td {
    background: #ffffff !important;
    border-top: 0 !important;
    padding-top: 10px !important;
    padding-bottom: 8px !important;
}

.overall-grade-label {
    display: block !important;
    color: #1a1a2e !important;
    font-size: 9px !important;
    font-weight: 900 !important;
    line-height: 1.1 !important;
    text-align: center !important;
}

.overall-grade {
    display: block !important;
    font-size: 34px !important;
    font-weight: 900 !important;
    line-height: 1 !important;
    text-align: center !important;
}

.overall-aplus { color: #059669 !important; }
.overall-a { color: #10b981 !important; }
.overall-bplus,
.overall-b { color: #3b82f6 !important; }
.overall-cplus,
.overall-c { color: #f59e0b !important; }
.overall-d { color: #f97316 !important; }
.overall-f { color: #ef4444 !important; }

.gpa-section {
    display: flex !important;
    justify-content: flex-end !important;
    gap: 16px !important;
    margin-bottom: 20px !important;
    padding-top: 14px !important;
    border-top: 1px solid #e2e8f0 !important;
    flex-wrap: wrap !important;
}

.gpa-box {
    text-align: center !important;
    min-width: 100px !important;
    padding: 10px !important;
    background: #f8fafc !important;
    border-radius: 10px !important;
}

.gpa-label {
    display: block !important;
    font-size: 10px !important;
    color: #64748b !important;
}

.gpa-value {
    display: block !important;
    font-size: 24px !important;
    font-weight: 900 !important;
    color: #f59e0b !important;
}

.gpa-remark {
    display: block !important;
    font-size: 12px !important;
    font-weight: 800 !important;
    color: #10b981 !important;
}

.result-footer {
    text-align: center !important;
    font-size: 10px !important;
    color: #64748b !important;
    border-top: 1px solid #e2e8f0 !important;
    padding-top: 14px !important;
}

.result-footer p {
    color: #1a1a2e !important;
    font-weight: 700 !important;
}

.signatures {
    display: flex !important;
    justify-content: space-around !important;
    margin-top: 20px !important;
}

.signature-line {
    display: flex !important;
    flex-direction: column !important;
    gap: 6px !important;
    text-align: center !important;
}

.signature-line span:first-child {
    font-family: monospace !important;
    letter-spacing: 1px !important;
    color: #1a1a2e !important;
}

.signature-line span:last-child {
    color: #64748b !important;
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column !important;
        align-items: stretch !important;
    }

    .print-result-btn {
        width: 100% !important;
        min-height: 46px !important;
    }

    .semester-selector {
        align-items: stretch !important;
        flex-direction: column !important;
    }

    .semester-buttons,
    .semester-active,
    .semester-link {
        width: 100% !important;
    }

    .result-slip {
        padding: 16px !important;
        border-radius: 12px !important;
    }

    .logo-row {
        gap: 8px !important;
    }

    .logo-left,
    .logo-right {
        flex: 0 0 55px !important;
    }

    .circular-logo {
        width: 50px !important;
        height: 50px !important;
    }

    .logo-center h2 {
        font-size: 11px !important;
    }

    .logo-center p,
    .title-section p {
        font-size: 9px !important;
    }

    .student-info-table,
    .student-info-table tbody,
    .student-info-table tr,
    .student-info-table th,
    .student-info-table td {
        display: block !important;
        width: 100% !important;
    }

    .student-info-table th {
        border-bottom: 0 !important;
        padding-bottom: 4px !important;
    }

    .student-info-table td {
        padding-top: 4px !important;
    }

    .results-table {
        display: block !important;
        overflow-x: auto !important;
        white-space: nowrap !important;
        font-size: 11px !important;
    }

    .gpa-section {
        justify-content: stretch !important;
    }

    .gpa-box {
        flex: 1 1 100% !important;
    }

    .signatures {
        flex-direction: column !important;
        gap: 12px !important;
    }
}

@media print {
    @page {
        size: A4 landscape;
        margin: 0.6cm;
    }

    html,
    body {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    body * {
        visibility: hidden !important;
    }

    .result-slip,
    .result-slip * {
        visibility: visible !important;
        color: #1a1a2e !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .result-slip {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 12px 14px !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: #ffffff !important;
        overflow: hidden !important;
    }

    .sidebar,
    .top-header,
    .menu-toggle,
    .semester-selector,
    .page-header,
    .print-result-btn,
    header,
    nav,
    aside,
    footer:not(.result-footer) {
        display: none !important;
        visibility: hidden !important;
    }

    .main-content {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        width: 100% !important;
    }

    .student-info-table th,
    .student-info-table td,
    .results-table th,
    .results-table td {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .student-info-table th {
        background: #eef2f7 !important;
        color: #64748b !important;
    }

    .student-info-table td {
        background: #ffffff !important;
        color: #1a1a2e !important;
    }

    .results-table th {
        background: #1a1a2e !important;
        color: #ffffff !important;
    }

    .results-table td {
        color: #1a1a2e !important;
        background: rgba(255, 255, 255, 0.92) !important;
    }

    .gpa-box,
    .results-table tfoot td {
        background: #f8fafc !important;
    }

    .overall-grade-table-row td {
        background: #ffffff !important;
        border-top: 0 !important;
    }

    .watermark {
        opacity: 0.045 !important;
    }

    .watermark img {
        width: 330px !important;
        height: 330px !important;
        border-radius: 50% !important;
    }

    .circular-logo {
        width: 54px !important;
        height: 54px !important;
        border-radius: 50% !important;
    }

    .logo-center h2 {
        font-size: 13px !important;
    }

    .print-date {
        color: #1a1a2e !important;
        font-size: 10px !important;
        font-weight: 800 !important;
    }

    .results-table {
        font-size: 10.5px !important;
        margin-bottom: 10px !important;
    }

    .results-table th,
    .results-table td {
        padding: 6px 5px !important;
    }

    .overall-grade {
        font-size: 30px !important;
    }
}

/* FINAL COLOR OVERRIDE - keep this at the very bottom */
.results-table td.score-low,
.results-table td.score-low strong,
.results-table .score-low,
.results-table .score-low * {
    color: #ef4444 !important;
    font-weight: 900 !important;
}

.results-table td.score-medium,
.results-table td.score-medium strong,
.results-table .score-medium,
.results-table .score-medium * {
    color: #f59e0b !important;
    font-weight: 900 !important;
}

.results-table td.score-high,
.results-table td.score-high strong,
.results-table .score-high,
.results-table .score-high * {
    color: #10b981 !important;
    font-weight: 900 !important;
}

.results-table td.grade-a,
.results-table td.grade-a strong,
.results-table .grade-a,
.results-table .grade-a * {
    color: #10b981 !important;
    font-weight: 900 !important;
}

.results-table td.grade-b,
.results-table td.grade-b strong,
.results-table .grade-b,
.results-table .grade-b * {
    color: #3b82f6 !important;
    font-weight: 900 !important;
}

.results-table td.grade-c,
.results-table td.grade-c strong,
.results-table .grade-c,
.results-table .grade-c * {
    color: #f59e0b !important;
    font-weight: 900 !important;
}

.results-table td.grade-d,
.results-table td.grade-d strong,
.results-table .grade-d,
.results-table .grade-d * {
    color: #f97316 !important;
    font-weight: 900 !important;
}

.results-table td.grade-f,
.results-table td.grade-f strong,
.results-table .grade-f,
.results-table .grade-f * {
    color: #ef4444 !important;
    font-weight: 900 !important;
}

.overall-grade.overall-aplus {
    color: #059669 !important;
    font-weight: 900 !important;
}

.overall-grade.overall-a {
    color: #10b981 !important;
    font-weight: 900 !important;
}

.overall-grade.overall-bplus,
.overall-grade.overall-b {
    color: #3b82f6 !important;
    font-weight: 900 !important;
}

.overall-grade.overall-cplus,
.overall-grade.overall-c {
    color: #f59e0b !important;
    font-weight: 900 !important;
}

.overall-grade.overall-d {
    color: #f97316 !important;
    font-weight: 900 !important;
}

.overall-grade.overall-f {
    color: #ef4444 !important;
    font-weight: 900 !important;
}

.gpa-value,
.gpa-box .gpa-value {
    color: #f59e0b !important;
    font-weight: 900 !important;
}

@media print {
    .results-table td.score-low,
    .results-table td.score-low strong,
    .results-table .score-low,
    .results-table .score-low * {
        color: #ef4444 !important;
        font-weight: 900 !important;
    }

    .results-table td.score-medium,
    .results-table td.score-medium strong,
    .results-table .score-medium,
    .results-table .score-medium * {
        color: #f59e0b !important;
        font-weight: 900 !important;
    }

    .results-table td.score-high,
    .results-table td.score-high strong,
    .results-table .score-high,
    .results-table .score-high * {
        color: #10b981 !important;
        font-weight: 900 !important;
    }

    .results-table td.grade-a,
    .results-table td.grade-a strong,
    .results-table .grade-a,
    .results-table .grade-a * {
        color: #10b981 !important;
        font-weight: 900 !important;
    }

    .results-table td.grade-b,
    .results-table td.grade-b strong,
    .results-table .grade-b,
    .results-table .grade-b * {
        color: #3b82f6 !important;
        font-weight: 900 !important;
    }

    .results-table td.grade-c,
    .results-table td.grade-c strong,
    .results-table .grade-c,
    .results-table .grade-c * {
        color: #f59e0b !important;
        font-weight: 900 !important;
    }

    .results-table td.grade-d,
    .results-table td.grade-d strong,
    .results-table .grade-d,
    .results-table .grade-d * {
        color: #f97316 !important;
        font-weight: 900 !important;
    }

    .results-table td.grade-f,
    .results-table td.grade-f strong,
    .results-table .grade-f,
    .results-table .grade-f * {
        color: #ef4444 !important;
        font-weight: 900 !important;
    }

    .overall-grade.overall-aplus { color: #059669 !important; }
    .overall-grade.overall-a { color: #10b981 !important; }
    .overall-grade.overall-bplus,
    .overall-grade.overall-b { color: #3b82f6 !important; }
    .overall-grade.overall-cplus,
    .overall-grade.overall-c { color: #f59e0b !important; }
    .overall-grade.overall-d { color: #f97316 !important; }
    .overall-grade.overall-f { color: #ef4444 !important; }

    .gpa-value,
    .gpa-box .gpa-value {
        color: #f59e0b !important;
        font-weight: 900 !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
