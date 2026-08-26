<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'My Papers';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

// Get all papers uploaded by this lecturer
$stmt = $pdo->prepare("
    SELECT qp.*, c.name AS course_name, c.code AS course_code
    FROM question_papers qp
    INNER JOIN courses c ON qp.course_id = c.id
    WHERE qp.uploaded_by = ?
    ORDER BY qp.upload_date DESC
");
$stmt->execute([$userId]);
$papers = $stmt->fetchAll();

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1><i class="fas fa-file-pdf"></i> My Papers</h1>
            <p>Manage all your uploaded question papers.</p>
        </div>
        <a href="upload-papers.php" class="btn btn-primary"><i class="fas fa-upload"></i> Upload New</a>
    </div>

    <?php if (empty($papers)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>No papers uploaded yet</h3>
            <p>Upload your first question paper to make it available to students.</p>
            <a href="upload-papers.php" class="btn btn-primary">Upload First Paper</a>
        </div>
    <?php else: ?>

    <div class="table-wrapper">
        <table class="paper-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Year</th>
                    <th>Semester</th>
                    <th>Downloads</th>
                    <th>Has Answer</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $count = 1; ?>
                <?php foreach ($papers as $paper): ?>
                    <tr>
                        <td><?php echo $count++; ?></td>
                        <td class="paper-title"><?php echo htmlspecialchars($paper['title']); ?></td>
                        <td><?php echo htmlspecialchars($paper['course_code']); ?></td>
                        <td><?php echo htmlspecialchars($paper['year']); ?></td>
                        <td><?php echo htmlspecialchars($paper['semester']); ?></td>
                        <td><?php echo number_format($paper['downloads']); ?></td>
                        <td>
                            <?php if ($paper['has_answer']): ?>
                                <span class="badge success">Yes</span>
                            <?php else: ?>
                                <span class="badge muted">No</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d M Y', strtotime($paper['upload_date'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="view-paper.php?id=<?php echo $paper['id']; ?>" class="action-btn view" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit-paper.php?id=<?php echo $paper['id']; ?>" class="action-btn edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="delete-paper.php?id=<?php echo $paper['id']; ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this paper?')" title="Delete">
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

.table-wrapper { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: auto; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
.paper-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 800px; }
.paper-table thead { background: #f8fafc; border-bottom: 1px solid #e9edf4; }
.paper-table th { text-align: left; padding: 14px 16px; font-weight: 600; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
.paper-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; color: #0f172a; }
.paper-table tbody tr:hover { background: #f8fafc; }
.paper-table tbody tr:last-child td { border-bottom: none; }
.paper-title { font-weight: 600; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.badge { display: inline-block; padding: 2px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.badge.success { background: #ecfdf5; color: #059669; }
.badge.muted { background: #f1f5f9; color: #94a3b8; }

.action-buttons { display: flex; gap: 6px; }
.action-btn { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; text-decoration: none; transition: all 0.2s ease; font-size: 13px; }
.action-btn.view { background: #eff6ff; color: #2563eb; }
.action-btn.view:hover { background: #2563eb; color: #fff; }
.action-btn.edit { background: #fffbeb; color: #d97706; }
.action-btn.edit:hover { background: #d97706; color: #fff; }
.action-btn.delete { background: #fef2f2; color: #dc2626; }
.action-btn.delete:hover { background: #dc2626; color: #fff; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .page-header { flex-direction: column; align-items: flex-start; } .page-header .btn { width: 100%; justify-content: center; } .page-header h1 { font-size: 22px; } .paper-table { font-size: 12px; min-width: 700px; } .paper-table th, .paper-table td { padding: 10px 12px; } }
</style>

<?php include '../includes/footer.php'; ?>