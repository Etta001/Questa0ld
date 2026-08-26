<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Analytics';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Total papers
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM question_papers WHERE uploaded_by = ?");
$totalStmt->execute([$userId]);
$totalPapers = $totalStmt->fetchColumn();

// Total downloads
$downloadStmt = $pdo->prepare("SELECT COALESCE(SUM(downloads), 0) FROM question_papers WHERE uploaded_by = ?");
$downloadStmt->execute([$userId]);
$totalDownloads = $downloadStmt->fetchColumn();

// Most popular paper
$popularStmt = $pdo->prepare("
    SELECT title, downloads
    FROM question_papers
    WHERE uploaded_by = ?
    ORDER BY downloads DESC LIMIT 1
");
$popularStmt->execute([$userId]);
$popularPaper = $popularStmt->fetch();

// Downloads by month (last 6 months)
$monthlyStmt = $pdo->prepare("
    SELECT DATE_FORMAT(upload_date, '%Y-%m') AS month, SUM(downloads) AS downloads
    FROM question_papers
    WHERE uploaded_by = ? AND upload_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month DESC
");
$monthlyStmt->execute([$userId]);
$monthlyData = $monthlyStmt->fetchAll();

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <h1><i class="fas fa-chart-bar"></i> Analytics</h1>
        <p>Track how your question papers are performing.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-file-pdf"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($totalPapers); ?></h3>
                <p>Total Papers</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-download"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($totalDownloads); ?></h3>
                <p>Total Downloads</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-trophy"></i></div>
            <div class="stat-info">
                <h3><?php echo $popularPaper ? htmlspecialchars($popularPaper['title']) : 'N/A'; ?></h3>
                <p>Most Popular</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-download"></i></div>
            <div class="stat-info">
                <h3><?php echo $popularPaper ? number_format($popularPaper['downloads']) . ' ⬇' : '0'; ?></h3>
                <p>Top Paper Downloads</p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Monthly Downloads</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($monthlyData)): ?>
                        <?php foreach ($monthlyData as $data): ?>
                            <div class="chart-bar-wrapper">
                                <span class="chart-label"><?php echo $data['month']; ?></span>
                                <div class="chart-bar-bg">
                                    <?php
                                    $maxDownloads = max(array_column($monthlyData, 'downloads'));
                                    $width = $maxDownloads > 0 ? ($data['downloads'] / $maxDownloads) * 100 : 0;
                                    ?>
                                    <div class="chart-bar" style="width: <?php echo $width; ?>%;">
                                        <span class="chart-value"><?php echo number_format($data['downloads']); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-small"><i class="fas fa-chart-line"></i><p>No data available.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-file-alt"></i> Top Papers</h3>
                </div>
                <div class="card-body">
                    <?php
                    $topStmt = $pdo->prepare("
                        SELECT title, downloads
                        FROM question_papers
                        WHERE uploaded_by = ?
                        ORDER BY downloads DESC LIMIT 5
                    ");
                    $topStmt->execute([$userId]);
                    $topPapers = $topStmt->fetchAll();
                    ?>
                    <?php if (!empty($topPapers)): ?>
                        <?php foreach ($topPapers as $paper): ?>
                            <div class="top-paper">
                                <span class="top-title"><?php echo htmlspecialchars($paper['title']); ?></span>
                                <span class="top-downloads"><i class="fas fa-download"></i> <?php echo number_format($paper['downloads']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-small"><i class="fas fa-inbox"></i><p>No papers uploaded yet.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }
.page-header { margin-bottom: 24px; }
.page-header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
.page-header h1 i { color: #2563eb; margin-right: 10px; }
.page-header p { color: #64748b; font-size: 15px; margin: 0; }

.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-card { background: #ffffff; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; border: 1px solid #e9edf4; }
.stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.stat-icon.blue { background: #eff6ff; color: #2563eb; }
.stat-icon.green { background: #ecfdf5; color: #059669; }
.stat-icon.yellow { background: #fffbeb; color: #d97706; }
.stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
.stat-info h3 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0; }
.stat-info p { font-size: 13px; color: #64748b; margin: 2px 0 0 0; }

.row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: hidden; }
.card-header { padding: 16px 22px; border-bottom: 1px solid #e9edf4; }
.card-header h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0; }
.card-header h3 i { margin-right: 8px; color: #64748b; }
.card-body { padding: 16px 22px 22px 22px; }

.chart-bar-wrapper { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
.chart-label { font-size: 12px; font-weight: 600; color: #475569; min-width: 50px; }
.chart-bar-bg { flex: 1; height: 24px; background: #f1f5f9; border-radius: 6px; overflow: hidden; }
.chart-bar { height: 100%; background: linear-gradient(90deg, #2563eb, #3b82f6); border-radius: 6px; display: flex; align-items: center; justify-content: flex-end; padding-right: 8px; transition: width 0.5s ease; }
.chart-value { font-size: 11px; font-weight: 600; color: #fff; }

.top-paper { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
.top-paper:last-child { border-bottom: none; }
.top-title { font-size: 13px; font-weight: 500; color: #0f172a; max-width: 70%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.top-downloads { font-size: 12px; font-weight: 600; color: #64748b; }

.empty-state-small { text-align: center; padding: 30px 20px; color: #94a3b8; }
.empty-state-small i { font-size: 28px; margin-bottom: 8px; opacity: 0.4; }
.empty-state-small p { margin: 0; font-size: 13px; }

@media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .row { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .page-header h1 { font-size: 22px; } }
@media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
</style>

<?php include '../includes/footer.php'; ?>