<?php
session_start();

// =====================================================
// CHECK LOGIN
// =====================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";

// =====================================================
// SESSION INFORMATION
// =====================================================

$username = $_SESSION["username"] ?? "User";
$role = strtolower(trim($_SESSION["role"] ?? ""));

// =====================================================
// TODAY'S ATTENDANCE SUMMARY
// =====================================================

$presentToday = 0;
$absentToday  = 0;
$lateToday    = 0;

$today = date("Y-m-d");

$stmt = $conn->prepare(
    "SELECT status, COUNT(*) AS total
     FROM attendance
     WHERE attendance_date = ?
     GROUP BY status"
);

if ($stmt) {

    $stmt->bind_param("s", $today);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $status = strtolower(trim($row["status"] ?? ""));

        if ($status === "present") {
            $presentToday = (int)$row["total"];
        } elseif ($status === "absent") {
            $absentToday = (int)$row["total"];
        } elseif ($status === "late") {
            $lateToday = (int)$row["total"];
        }
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Dashboard | H.A.M.S. | BSIT 3A Hamilton
    </title>

    <link rel="stylesheet"
          href="dashboard.css">

</head>

<body>

<div class="dashboard-page">

    <!-- =================================================
         SIDEBAR
    ================================================== -->

    <aside class="sidebar">

        <!-- LOGO -->

        <div class="logo">

            <div class="logo-icon">
                H
            </div>

            <div class="logo-text">

                <strong>
                    BSIT 3A
                </strong>

                <span>
                    HAMILTON
                </span>

            </div>

        </div>

        <!-- MENU -->

        <div class="menu-title">
            MAIN MENU
        </div>

        <?php include 'sidebar_nav.php'; ?>

        <!-- =================================================
             SIDEBAR USER
        ================================================== -->

        <div class="sidebar-user">

            <div class="user-avatar">

                <?php
                echo strtoupper(
                    substr($username, 0, 1)
                );
                ?>

            </div>

            <div class="user-details">

                <strong>

                    <?php
                    echo htmlspecialchars($username);
                    ?>

                </strong>

                <small>

                    <?php
                    echo ucfirst(
                        htmlspecialchars($role)
                    );
                    ?>

                </small>

            </div>

        </div>

        <!-- LOGOUT -->

        <a href="logout.php"
           class="logout">

            <span>
                ↪
            </span>

            Logout

        </a>

    </aside>

    <!-- =================================================
         MAIN
    ================================================== -->

    <main class="main">

        <!-- =================================================
             TOP BAR
        ================================================== -->

        <header class="topbar">

            <div>

                <p class="small-title">
                    BSIT 3A HAMILTON
                </p>

                <h1>

                    Good day,

                    <span>

                        <?php
                        echo htmlspecialchars($username);
                        ?>

                    </span>

                </h1>

            </div>

            <div class="top-profile">

                <div class="notification">
                    🔔
                </div>

                <div class="profile-avatar">

                    <?php
                    echo strtoupper(
                        substr($username, 0, 1)
                    );
                    ?>

                </div>

            </div>

        </header>

        <!-- =================================================
             WELCOME BANNER
        ================================================== -->

        <section class="welcome-banner">

            <div>

                <span class="banner-badge">

                    <?php
                    echo strtoupper(
                        htmlspecialchars($role)
                    );
                    ?>

                </span>

                <h2>
                    Attendance Dashboard
                </h2>

                <p>

                    Monitor and manage
                    BSIT 3A Hamilton
                    attendance records.

                </p>

            </div>

            <div class="banner-icon">
                ✓
            </div>

        </section>

        <!-- =================================================
             QUICK ACTIONS
        ================================================== -->

        <section class="content-grid">

            <!-- LEFT CARD -->

            <div class="content-card">

                <div class="card-heading">

                    <div>

                        <h2>
                            Quick Actions
                        </h2>

                        <p>
                            Frequently used system features
                        </p>

                    </div>

                </div>

                <div class="quick-actions">

                    <!-- MANAGE STUDENTS -->

                    <?php if ($role !== "student"): ?>

                        <a href="students.php"
                           class="quick-card">

                            <div class="quick-icon">
                                👨‍🎓
                            </div>

                            <strong>
                                Manage Students
                            </strong>

                            <small>
                                Add and manage students
                            </small>

                        </a>

                    <?php endif; ?>

                    <!-- ATTENDANCE -->

                    <?php if ($role === "student"): ?>

                        <a href="student_scan.php"
                           class="quick-card">

                            <div class="quick-icon">
                                ✓
                            </div>

                            <strong>
                                Mark Attendance
                            </strong>

                            <small>
                                Scan your student QR
                            </small>

                        </a>

                    <?php else: ?>

                        <a href="record_attendance.php"
                           class="quick-card">

                            <div class="quick-icon">
                                ✓
                            </div>

                            <strong>
                                Record Attendance
                            </strong>

                            <small>
                                Scan student QR code
                            </small>

                        </a>

                    <?php endif; ?>

                    <!-- REPORTS -->

                    <a href="reports.php"
                       class="quick-card">

                        <div class="quick-icon">
                            📊
                        </div>

                        <strong>
                            Reports
                        </strong>

                        <small>
                            View attendance reports
                        </small>

                    </a>

                    <!-- SCHEDULE -->

                    <a href="schedule.php"
                       class="quick-card">

                        <div class="quick-icon">
                            📅
                        </div>

                        <strong>
                            Schedule
                        </strong>

                        <small>
                            View class schedule
                        </small>

                    </a>

                </div>

            </div>

            <!-- =================================================
                 TODAY'S SUMMARY
            ================================================== -->

            <div class="content-card summary-card">

                <h2>
                    Today's Summary
                </h2>

                <p>
                    Attendance status
                </p>

                <div class="summary">

                    <!-- PRESENT -->

                    <div class="summary-row">

                        <span>

                            <i class="dot green-dot"></i>

                            Present

                        </span>

                        <strong>

                            <?php
                            echo $presentToday;
                            ?>

                        </strong>

                    </div>

                    <!-- LATE -->

                    <div class="summary-row">

                        <span>

                            <i class="dot orange-dot"></i>

                            Late

                        </span>

                        <strong>

                            <?php
                            echo $lateToday;
                            ?>

                        </strong>

                    </div>

                    <!-- ABSENT -->

                    <div class="summary-row">

                        <span>

                            <i class="dot red-dot"></i>

                            Absent

                        </span>

                        <strong>

                            <?php
                            echo $absentToday;
                            ?>

                        </strong>

                    </div>

                </div>

                <a href="reports.php"
                   class="view-report">

                    View Full Reports →

                </a>

            </div>

        </section>

        <!-- =================================================
             FOOTER
        ================================================== -->

        <footer>

            <span>
                © 2026 H.A.M.S. — BSIT 3A Hamilton
            </span>

            <span>
                Student Attendance Monitoring System
            </span>

        </footer>

    </main>

</div>

</body>

</html>