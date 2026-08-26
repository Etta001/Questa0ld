<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_role'])) {
    header('Location: login.php');
    exit();
}

$paper_id = $_GET['id'] ?? 0;

if (!$paper_id) {
    header('Location: question-bank.php');
    exit();
}

$pageTitle = 'View Paper';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get paper details - ONLY what exists in your tables
$paperStmt = $pdo->prepare("
    SELECT qp.*, 
           c.name AS course_name, 
           c.code AS course_code,
           u.name AS lecturer_name
    FROM question_papers qp
    INNER JOIN courses c ON qp.course_id = c.id
    INNER JOIN users u ON qp.uploaded_by = u.id
    WHERE qp.id = ?
");
$paperStmt->execute([$paper_id]);
$paper = $paperStmt->fetch();

if (!$paper) {
    header('Location: question-bank.php');
    exit();
}

$viewsColumnStmt = $pdo->prepare("SHOW COLUMNS FROM question_papers LIKE 'views'");
$viewsColumnStmt->execute();
$hasViewsColumn = $viewsColumnStmt->fetch() !== false;

if ($hasViewsColumn) {
    $updateStmt = $pdo->prepare("UPDATE question_papers SET views = views + 1 WHERE id = ?");
    $updateStmt->execute([$paper_id]);
}

include 'includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-file-pdf"></i> <?php echo htmlspecialchars($paper['title']); ?></h1>
            <p>
                <?php echo htmlspecialchars($paper['course_code']); ?> - <?php echo htmlspecialchars($paper['course_name']); ?>
                &bull; <?php echo $paper['year']; ?> &bull; <?php echo $paper['semester']; ?>
            </p>
        </div>
        <div class="header-actions">
            <a href="download-paper.php?id=<?php echo $paper_id; ?>" class="btn btn-primary">
                <i class="fas fa-download"></i> Download PDF
            </a>
            <a href="question-bank.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="paper-info">
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Uploaded By</span>
                <span class="info-value"><?php echo htmlspecialchars($paper['lecturer_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Upload Date</span>
                <span class="info-value"><?php echo date('d M Y', strtotime($paper['upload_date'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Downloads</span>
                <span class="info-value"><?php echo number_format($paper['downloads']); ?></span>
            </div>
            <?php if ($hasViewsColumn): ?>
                <div class="info-item">
                    <span class="info-label">Views</span>
                    <span class="info-value"><?php echo number_format($paper['views'] ?? 0); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($paper['tags'])): ?>
                <div class="info-item full-width">
                    <span class="info-label">Tags</span>
                    <span class="info-value"><?php echo htmlspecialchars($paper['tags']); ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- PDF Viewer -->
    <div class="pdf-viewer">
        <div class="pdf-viewer-header">
            <span><i class="fas fa-file-pdf"></i> <?php echo basename($paper['file_path']); ?></span>
            <a href="download-paper.php?id=<?php echo $paper_id; ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-download"></i> Download
            </a>
        </div>
        <div class="pdf-viewer-body">
            <?php
            $filePath = $paper['file_path'];
            // Remove ../ from path if exists
            $filePath = str_replace('../', '', $filePath);
            ?>
            <embed src="<?php echo $filePath; ?>" type="application/pdf" width="100%" height="600px">
        </div>
    </div>

    <?php if (!empty($paper['solution_file_path'])): ?>
        <div class="solution-section">
            <h3><i class="fas fa-lightbulb"></i> Solution / Answer Key</h3>
            <p>Download the solution file for this paper.</p>
            <a href="download-solution.php?id=<?php echo $paper_id; ?>" class="btn btn-success">
                <i class="fas fa-download"></i> Download Solution
            </a>
        </div>
    <?php endif; ?>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }

.page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
.page-header h1 i { color: #dc2626; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 4px 0 0 0; }

.header-actions { display: flex; gap: 10px; flex-wrap: wrap; }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }
.btn-success { background: #059669; color: #fff; }
.btn-success:hover { background: #047857; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25); }
.btn-sm { padding: 6px 14px; font-size: 12px; }

.paper-info { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; padding: 20px 24px; margin-bottom: 24px; }
.info-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
.info-item.full-width { grid-column: 1 / -1; }
.info-label { display: block; font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
.info-value { display: block; font-size: 14px; font-weight: 600; color: #0f172a; margin-top: 2px; }

.pdf-viewer { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: hidden; margin-bottom: 24px; }
.pdf-viewer-header { padding: 12px 20px; background: #f8fafc; border-bottom: 1px solid #e9edf4; display: flex; justify-content: space-between; align-items: center; }
.pdf-viewer-header span { font-size: 13px; color: #0f172a; }
.pdf-viewer-header span i { color: #dc2626; margin-right: 8px; }
.pdf-viewer-body { padding: 0; }
.pdf-viewer-body embed { display: block; }

.solution-section { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; padding: 20px 24px; }
.solution-section h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0 0 4px 0; }
.solution-section h3 i { color: #f59e0b; margin-right: 8px; }
.solution-section p { font-size: 13px; color: #64748b; margin: 0 0 12px 0; }

@media (max-width: 1024px) { .info-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .page-header { flex-direction: column; align-items: flex-start; } .page-header h1 { font-size: 22px; } .header-actions { width: 100%; } .header-actions .btn { flex: 1; justify-content: center; } .info-grid { grid-template-columns: 1fr; } .pdf-viewer-body embed { height: 300px; } }
</style>

<?php include 'includes/footer.php'; ?>