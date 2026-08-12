<?php
$role = $_SESSION['role'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF']);
$attendancePages = ['attendance.php', 'record_attendance.php', 'student_scan.php'];
$isAttendancePage = in_array($currentPage, $attendancePages, true);
$attendanceHref = $role === 'student' ? 'student_scan.php' : 'record_attendance.php';
?>

<nav>
    <a href="dashboard.php"<?php echo $currentPage === 'dashboard.php' ? ' class="active"' : ''; ?> >
        <span>⌂</span>
        <label>Dashboard</label>
    </a>

    <?php if ($role !== 'student'): ?>
    <a href="students.php"<?php echo $currentPage === 'students.php' ? ' class="active"' : ''; ?> >
        <span>👥</span>
        <label>Students</label>
    </a>
    <?php endif; ?>

    <a href="<?php echo $attendanceHref; ?>"<?php echo $isAttendancePage ? ' class="active"' : ''; ?> >
        <span>▣</span>
        <label>Attendance</label>
    </a>

    <a href="reports.php"<?php echo $currentPage === 'reports.php' ? ' class="active"' : ''; ?> >
        <span>▤</span>
        <label>Reports</label>
    </a>

    <a href="schedule.php"<?php echo $currentPage === 'schedule.php' ? ' class="active"' : ''; ?> >
        <span>◷</span>
        <label>Schedule</label>
    </a>

    <?php if ($role !== 'student'): ?>
    <a href="settings.php"<?php echo $currentPage === 'settings.php' ? ' class="active"' : ''; ?> >
        <span>⚙</span>
        <label>Settings</label>
    </a>
    <?php endif; ?>

    <?php if ($role === 'dean'): ?>
    <a href="users.php"<?php echo $currentPage === 'users.php' ? ' class="active"' : ''; ?> >
        <span>👤</span>
        <label>Users</label>
    </a>
    <?php endif; ?>
</nav>
