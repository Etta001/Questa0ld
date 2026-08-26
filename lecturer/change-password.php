<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Change Password';
$currentUser = getCurrentUser($pdo);
$userId = $currentUser['id'];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = 'New passwords do not match.';
        $messageType = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters.';
        $messageType = 'error';
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user && password_verify($current_password, $user['password_hash'])) {
            $newHash = password_hash($new_password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $updateStmt->execute([$newHash, $userId]);
            $message = 'Password changed successfully!';
            $messageType = 'success';
        } else {
            $message = 'Current password is incorrect.';
            $messageType = 'error';
        }
    }
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <h1><i class="fas fa-key"></i> Change Password</h1>
        <p>Update your account password.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Current Password <span class="required">*</span></label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter your current password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password <span class="required">*</span></label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                    </div>
                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Change Password</button>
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

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; }
.card-body { padding: 28px 32px 32px 32px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 6px; }
.form-group .required { color: #dc2626; }
.form-control { width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; font-family: inherit; color: #0f172a; background: #ffffff; }
.form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }

.btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: 1; } .card-body { padding: 20px; } }
</style>

<?php include '../includes/footer.php'; ?>