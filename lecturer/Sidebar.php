<?php
// sidebar.php - Lecturer Sidebar
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Mobile Toggle Button -->
<button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <a href="dashboard.php">
            <i class="fas fa-graduation-cap"></i>
            <span>Questa</span>
        </a>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="dashboard.php" class="<?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
                    <i class="fas fa-th-large"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="upload-papers.php" class="<?php echo ($currentPage == 'upload-papers.php') ? 'active' : ''; ?>">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>Upload Paper</span>
                </a>
            </li>
            <li>
                <a href="my-papers.php" class="<?php echo ($currentPage == 'my-papers.php') ? 'active' : ''; ?>">
                    <i class="fas fa-file-pdf"></i>
                    <span>My Papers</span>
                </a>
            </li>
            <li>
                <a href="analytics.php" class="<?php echo ($currentPage == 'analytics.php') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Analytics</span>
                </a>
            </li>
            <li>
                <a href="calendar.php" class="<?php echo ($currentPage == 'calendar.php') ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Calendar</span>
                </a>
            </li>
            
        </ul>

        <div class="sidebar-divider"></div>

        <!-- QUIZ SECTION -->
        <ul>
            <li>
                <a href="create-quiz.php" class="<?php echo ($currentPage == 'create-quiz.php') ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i>
                    <span>Create Quiz</span>
                </a>
            </li>
            <li>
                <a href="manage-quizzes.php" class="<?php echo ($currentPage == 'manage-quizzes.php') ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i>
                    <span>Manage Quizzes</span>
                </a>
            </li>
            <li>
                <a href="quiz-progress.php" class="<?php echo ($currentPage == 'quiz-progress.php') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Quiz Progress</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-divider"></div>

        <ul>
            <li>
                <a href="profile.php" class="<?php echo ($currentPage == 'profile.php') ? 'active' : ''; ?>">
                    <i class="fas fa-user-cog"></i>
                    <span>Profile</span>
                </a>
            </li>
            <li>
                <a href="change-password.php" class="<?php echo ($currentPage == 'change-password.php') ? 'active' : ''; ?>">
                    <i class="fas fa-key"></i>
                    <span>Change Password</span>
                </a>
            </li>
            <li>
                <a href="../logout.php" onclick="return confirm('Are you sure you want to logout?');">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <small>&copy; <?php echo date('Y'); ?> Questa</small>
    </div>
</div>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<style>
/* ==========================================================
   SIDEBAR STYLES
   ========================================================== */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 260px;
    height: 100vh;
    background: #0f172a;
    color: #94a3b8;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    transition: transform 0.3s ease;
    overflow-y: auto;
}

/* Brand */
.sidebar-brand {
    padding: 24px 20px 20px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}

.sidebar-brand a {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: #ffffff;
    font-size: 20px;
    font-weight: 700;
}

.sidebar-brand i {
    color: #f59e0b;
    font-size: 24px;
}

/* Navigation */
.sidebar-nav {
    flex: 1;
    padding: 16px 12px 12px 12px;
}

.sidebar-nav ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-nav ul li {
    margin-bottom: 2px;
}

.sidebar-nav ul li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    color: #94a3b8;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.sidebar-nav ul li a i {
    width: 20px;
    font-size: 16px;
    text-align: center;
    flex-shrink: 0;
}

.sidebar-nav ul li a:hover {
    background: rgba(255,255,255,0.06);
    color: #ffffff;
}

.sidebar-nav ul li a.active {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}

.sidebar-nav ul li a.active i {
    color: #ffffff;
}

/* Divider */
.sidebar-divider {
    height: 1px;
    margin: 12px 14px;
    background: rgba(255,255,255,0.06);
}

/* Footer */
.sidebar-footer {
    padding: 16px 20px 20px 20px;
    border-top: 1px solid rgba(255,255,255,0.06);
    text-align: center;
}

.sidebar-footer small {
    font-size: 11px;
    color: #475569;
}

/* Scrollbar */
.sidebar::-webkit-scrollbar {
    width: 4px;
}
.sidebar::-webkit-scrollbar-thumb {
    background: #334155;
    border-radius: 10px;
}
.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

/* ==========================================================
   MOBILE TOGGLE BUTTON
   ========================================================== */
.sidebar-toggle {
    display: none;
    position: fixed;
    top: 16px;
    left: 16px;
    z-index: 1100;
    background: #0f172a;
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 18px;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    transition: all 0.2s ease;
}

.sidebar-toggle:hover {
    background: #1e293b;
    transform: scale(1.05);
}

/* ==========================================================
   OVERLAY
   ========================================================== */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.sidebar-overlay.active {
    display: block;
    opacity: 1;
}

/* ==========================================================
   RESPONSIVE
   ========================================================== */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        width: 280px;
    }
    
    .sidebar.open {
        transform: translateX(0);
    }
    
    .sidebar-toggle {
        display: block !important;
    }
    
    .sidebar-overlay.active {
        display: block;
    }
    
    /* Fix: Main content on mobile */
    .main-content {
        margin-left: 0 !important;
        padding-top: 70px !important;
        width: 100% !important;
    }
}

@media (max-width: 480px) {
    .sidebar-toggle {
        top: 12px;
        left: 12px;
        padding: 10px 14px;
        font-size: 16px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarToggle');

    // Open sidebar
    function openSidebar() {
        sidebar.classList.add('open');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    // Close sidebar
    function closeSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Toggle button click
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar.classList.contains('open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    // Overlay click
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSidebar();
        }
    });

    // Close on window resize (if going from mobile to desktop)
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            closeSidebar();
        }
    });
});
</script>