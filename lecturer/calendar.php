<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'lecturer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Calendar';
$currentUser = getCurrentUser($pdo);

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">

    <div class="page-header">
        <h1><i class="fas fa-calendar-alt"></i> Academic Calendar</h1>
        <p>View important academic dates and events.</p>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="calendar-nav">
                <button class="btn btn-secondary"><i class="fas fa-chevron-left"></i></button>
                <h2><?php echo date('F Y'); ?></h2>
                <button class="btn btn-secondary"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="calendar-grid">
                <div class="calendar-header">
                    <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                </div>
                <div class="calendar-body">
                    <?php
                    $firstDay = date('w', strtotime('first day of this month'));
                    $daysInMonth = date('t');
                    for ($i = 0; $i < $firstDay; $i++) {
                        echo '<div class="calendar-day empty"></div>';
                    }
                    for ($day = 1; $day <= $daysInMonth; $day++) {
                        $isToday = ($day == date('j')) ? 'today' : '';
                        echo '<div class="calendar-day ' . $isToday . '">' . $day . '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-list"></i> Upcoming Events</h3></div>
                <div class="card-body">
                    <div class="event-item"><span class="event-date">15 Dec</span><span class="event-title">End of Semester Examinations</span><span class="event-badge exam">Exam</span></div>
                    <div class="event-item"><span class="event-date">20 Dec</span><span class="event-title">Submission of Results</span><span class="event-badge deadline">Deadline</span></div>
                    <div class="event-item"><span class="event-date">5 Jan</span><span class="event-title">New Semester Begins</span><span class="event-badge academic">Academic</span></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-plus-circle"></i> Add Event</h3></div>
                <div class="card-body">
                    <form>
                        <div class="form-group"><label>Event Title</label><input type="text" class="form-control" placeholder="Enter event title"></div>
                        <div class="form-group"><label>Date</label><input type="date" class="form-control"></div>
                        <div class="form-group"><label>Type</label>
                            <select class="form-control"><option>Exam</option><option>Deadline</option><option>Academic</option><option>Other</option></select>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Event</button>
                    </form>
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

.card { background: #ffffff; border-radius: 16px; border: 1px solid #e9edf4; overflow: hidden; margin-bottom: 24px; }
.card-header { padding: 16px 22px; border-bottom: 1px solid #e9edf4; }
.card-header h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0; }
.card-header h3 i { margin-right: 8px; color: #64748b; }
.card-body { padding: 22px; }

.calendar-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.calendar-nav h2 { font-size: 18px; font-weight: 600; color: #0f172a; margin: 0; }
.btn { display: inline-flex; align-items: center; justify-content: center; padding: 8px 16px; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
.btn-secondary { background: #e9edf4; color: #475569; }
.btn-secondary:hover { background: #d1d5db; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; }

.calendar-header { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-weight: 600; font-size: 12px; color: #94a3b8; text-transform: uppercase; padding-bottom: 8px; border-bottom: 1px solid #e9edf4; }
.calendar-body { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; padding-top: 8px; }
.calendar-day { aspect-ratio: 1; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-size: 14px; font-weight: 500; color: #0f172a; transition: all 0.2s ease; }
.calendar-day:hover { background: #f1f5f9; cursor: pointer; }
.calendar-day.empty { visibility: hidden; }
.calendar-day.today { background: #2563eb; color: #fff; font-weight: 700; }

.row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.event-item { display: flex; align-items: center; gap: 14px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
.event-item:last-child { border-bottom: none; }
.event-date { font-size: 13px; font-weight: 600; color: #0f172a; min-width: 60px; }
.event-title { flex: 1; font-size: 13px; color: #0f172a; }
.event-badge { font-size: 10px; font-weight: 600; padding: 2px 12px; border-radius: 20px; text-transform: uppercase; }
.event-badge.exam { background: #fee2e2; color: #dc2626; }
.event-badge.deadline { background: #fffbeb; color: #d97706; }
.event-badge.academic { background: #dbeafe; color: #2563eb; }

.form-group { margin-bottom: 14px; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: #0f172a; margin-bottom: 4px; }
.form-control { width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; font-family: inherit; }
.form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }

@media (max-width: 768px) { .main-content { margin-left: 0; padding: 16px; } .row { grid-template-columns: 1fr; } .page-header h1 { font-size: 22px; } }
</style>

<?php include '../includes/footer.php'; ?>