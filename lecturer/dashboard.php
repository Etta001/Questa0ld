<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Dashboard';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Total papers uploaded
$uploadStmt = $pdo->prepare("SELECT COUNT(*) FROM question_papers WHERE uploaded_by = ?");
$uploadStmt->execute([$userId]);
$totalUploads = (int) $uploadStmt->fetchColumn();

// Total downloads
$downloadStmt = $pdo->prepare("SELECT COALESCE(SUM(downloads), 0) FROM question_papers WHERE uploaded_by = ?");
$downloadStmt->execute([$userId]);
$totalDownloads = (int) $downloadStmt->fetchColumn();

// Get department name
$deptStmt = $pdo->prepare("
    SELECT d.name FROM departments d
    INNER JOIN users u ON u.department_id = d.id
    WHERE u.id = ?
");
$deptStmt->execute([$userId]);
$deptName = $deptStmt->fetchColumn() ?: 'Not Assigned';

// Recent uploads
$recentStmt = $pdo->prepare("
    SELECT qp.*, c.name AS course_name, c.code AS course_code
    FROM question_papers qp
    INNER JOIN courses c ON qp.course_id = c.id
    WHERE qp.uploaded_by = ?
    ORDER BY qp.upload_date DESC LIMIT 5
");
$recentStmt->execute([$userId]);
$recentPapers = $recentStmt->fetchAll();

// Most popular paper
$popularStmt = $pdo->prepare("
    SELECT qp.*, c.name AS course_name
    FROM question_papers qp
    INNER JOIN courses c ON qp.course_id = c.id
    WHERE qp.uploaded_by = ?
    ORDER BY qp.downloads DESC LIMIT 1
");
$popularStmt->execute([$userId]);
$popularPaper = $popularStmt->fetch();

include 'includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="welcome-banner">
        <div class="welcome-text">
            <h1>Welcome back, <?php echo htmlspecialchars($currentUser['name']); ?> 👋</h1>
            <p>Manage your question papers and track student engagement.</p>
        </div>
        <div class="welcome-stats">
            <div class="mini-stat">
                <span class="mini-number"><?php echo $totalUploads; ?></span>
                <span class="mini-label">Papers</span>
            </div>
            <div class="mini-stat">
                <span class="mini-number"><?php echo number_format($totalDownloads); ?></span>
                <span class="mini-label">Downloads</span>
            </div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-file-pdf"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalUploads; ?></h3>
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
            <div class="stat-icon purple"><i class="fas fa-building"></i></div>
            <div class="stat-info">
                <h3><?php echo htmlspecialchars($deptName); ?></h3>
                <p>Department</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <h3><?php echo count($recentPapers); ?></h3>
                <p>Recent Uploads</p>
            </div>
        </div>
    </div>

    <div class="quick-actions">
        <a href="upload-papers.php" class="action-btn primary"><i class="fas fa-upload"></i> Upload Paper</a>
        <a href="my-papers.php" class="action-btn warning"><i class="fas fa-folder-open"></i> My Papers</a>
        <a href="analytics.php" class="action-btn info"><i class="fas fa-chart-bar"></i> Analytics</a>
        <a href="profile.php" class="action-btn secondary"><i class="fas fa-user-cog"></i> Profile</a>
    </div>

    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Uploads</h3>
                    <a href="my-papers.php" class="view-all">View All →</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentPapers)): ?>
                        <?php foreach ($recentPapers as $paper): ?>
                            <div class="list-item">
                                <div class="list-icon"><i class="fas fa-file-pdf"></i></div>
                                <div class="list-info">
                                    <span class="list-title"><?php echo htmlspecialchars($paper['title']); ?></span>
                                    <span class="list-sub"><?php echo htmlspecialchars($paper['course_code']); ?> • <?php echo $paper['year']; ?></span>
                                </div>
                                <span class="list-badge"><?php echo $paper['downloads']; ?> ⬇</span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No papers uploaded yet</p>
                            <a href="upload-papers.php" class="empty-link">Upload your first paper</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col">
            <?php if ($popularPaper && $popularPaper['downloads'] > 0): ?>
            <div class="card popular-card">
                <div class="popular-header">
                    <span class="popular-badge"><i class="fas fa-star"></i> Most Popular</span>
                </div>
                <div class="popular-body">
                    <h4><?php echo htmlspecialchars($popularPaper['title']); ?></h4>
                    <p><?php echo htmlspecialchars($popularPaper['course_name']); ?></p>
                    <div class="popular-meta">
                        <span><i class="fas fa-download"></i> <?php echo $popularPaper['downloads']; ?> downloads</span>
                        <span><i class="fas fa-calendar-alt"></i> <?php echo $popularPaper['year']; ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="card tips-card">
                <div class="card-header">
                    <h3><i class="fas fa-lightbulb"></i> Quick Tips</h3>
                </div>
                <div class="card-body">
                    <div class="tip-item">
                        <div class="tip-icon blue"><i class="fas fa-upload"></i></div>
                        <div class="tip-content">
                            <h4>Upload Papers</h4>
                            <p>Share past question papers in PDF format for students.</p>
                        </div>
                    </div>
                    <div class="tip-item">
                        <div class="tip-icon green"><i class="fas fa-tag"></i></div>
                        <div class="tip-content">
                            <h4>Add Tags</h4>
                            <p>Use tags to help students find papers by topic.</p>
                        </div>
                    </div>
                    <div class="tip-item">
                        <div class="tip-icon yellow"><i class="fas fa-chart-line"></i></div>
                        <div class="tip-content">
                            <h4>Track Popularity</h4>
                            <p>See which papers are most downloaded by students.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
.main-content { margin-left: 260px; padding: 24px 32px 40px 32px; min-height: 100vh; background: #f8fafc; }

.welcome-banner {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border-radius: 20px;
    padding: 30px 34px;
    margin-bottom: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    border: 1px solid #334155;
    position: relative;
    overflow: hidden;
}

.welcome-banner::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 350px;
    height: 350px;
    background: radial-gradient(circle, rgba(245, 158, 11, 0.06) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.welcome-text h1 {
    font-size: 26px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 6px 0;
}

.welcome-text p {
    color: #94a3b8;
    font-size: 15px;
    margin: 0;
}

.welcome-stats {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    position: relative;
    z-index: 1;
}

.mini-stat {
    text-align: center;
    background: rgba(255, 255, 255, 0.04);
    padding: 6px 18px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.mini-number {
    display: block;
    font-size: 22px;
    font-weight: 800;
    color: #f59e0b;
}

.mini-label {
    font-size: 10px;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

.stat-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    border: 1px solid #e9edf4;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.07); }

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.stat-icon.blue { background: #eff6ff; color: #2563eb; }
.stat-icon.green { background: #ecfdf5; color: #059669; }
.stat-icon.yellow { background: #fffbeb; color: #d97706; }
.stat-icon.purple { background: #f5f3ff; color: #7c3aed; }

.stat-info h3 {
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    line-height: 1.2;
}

.stat-info p {
    font-size: 13px;
    color: #64748b;
    margin: 2px 0 0 0;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 28px;
}

.action-btn {
    padding: 13px 18px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.2s ease;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.12);
}

.action-btn.primary { background: #2563eb; color: #fff; }
.action-btn.warning { background: #d97706; color: #fff; }
.action-btn.info { background: #0891b2; color: #fff; }
.action-btn.secondary { background: #64748b; color: #fff; }

.row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}

.card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e9edf4;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    overflow: hidden;
}

.card-header {
    padding: 16px 22px;
    border-bottom: 1px solid #e9edf4;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #0f172a;
    margin: 0;
}

.card-header h3 i {
    margin-right: 8px;
    color: #64748b;
}

.card-body {
    padding: 16px 22px 22px 22px;
}

.view-all {
    color: #2563eb;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
}

.view-all:hover { text-decoration: underline; }

.list-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #f8fafc;
    margin-bottom: 8px;
}

.list-item:last-child { margin-bottom: 0; }
.list-item:hover { background: #f1f5f9; }

.list-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #fee2e2;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.list-icon i { color: #dc2626; font-size: 16px; }

.list-info { flex: 1; min-width: 0; }
.list-title {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.list-sub {
    display: block;
    font-size: 12px;
    color: #94a3b8;
}

.list-badge {
    padding: 2px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background: #e9edf4;
    color: #475569;
    white-space: nowrap;
}

.empty-state {
    text-align: center;
    padding: 36px 20px;
    color: #94a3b8;
}

.empty-state i {
    font-size: 36px;
    margin-bottom: 12px;
    opacity: 0.4;
}

.empty-state p { margin: 0 0 8px 0; font-size: 14px; }

.empty-link {
    color: #2563eb;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
}

.empty-link:hover { text-decoration: underline; }

.popular-card { border-left: 4px solid #f59e0b; margin-bottom: 16px; }
.popular-header { padding: 12px 22px 0 22px; }
.popular-badge {
    display: inline-block;
    background: #fffbeb;
    color: #d97706;
    font-size: 12px;
    font-weight: 600;
    padding: 3px 12px;
    border-radius: 20px;
}

.popular-body { padding: 6px 22px 18px 22px; }
.popular-body h4 {
    font-size: 16px;
    font-weight: 600;
    color: #0f172a;
    margin: 0 0 2px 0;
}

.popular-body p { font-size: 14px; color: #64748b; margin: 0 0 8px 0; }
.popular-meta { display: flex; gap: 18px; }
.popular-meta span { font-size: 13px; color: #94a3b8; }
.popular-meta span i { margin-right: 4px; }

.tips-card { border-left: 4px solid #2563eb; }
.tip-item {
    display: flex;
    gap: 14px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
}

.tip-item:last-child { border-bottom: none; padding-bottom: 0; }
.tip-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 14px;
    color: #fff;
}

.tip-icon.blue { background: #2563eb; }
.tip-icon.green { background: #059669; }
.tip-icon.yellow { background: #d97706; }

.tip-content h4 {
    font-size: 14px;
    font-weight: 600;
    color: #0f172a;
    margin: 0 0 2px 0;
}

.tip-content p { font-size: 13px; color: #64748b; margin: 0; }

@media (max-width: 1024px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .quick-actions { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .main-content { margin-left: 0; padding: 16px; }
    .welcome-banner {
        flex-direction: column;
        text-align: center;
        padding: 24px 20px;
    }
    .welcome-text h1 { font-size: 22px; }
    .welcome-stats { justify-content: center; width: 100%; }
    .row { grid-template-columns: 1fr; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .quick-actions { grid-template-columns: 1fr 1fr; }
}

@media (max-width: 480px) {
    .stats-grid { grid-template-columns: 1fr; }
    .quick-actions { grid-template-columns: 1fr; }
    .stat-card { padding: 14px 16px; }
    .stat-info h3 { font-size: 18px; }
}
</style>

<?php include '../includes/footer.php'; ?>