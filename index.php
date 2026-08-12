<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";

$username = $_SESSION["username"] ?? "User";
$userRole = $_SESSION["role"] ?? "Instructor";

date_default_timezone_set("Asia/Manila");

/*
=========================================================
GET STUDENT COUNT
=========================================================
*/

$totalStudents = 0;

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM students"
);

if ($result) {
    $row = $result->fetch_assoc();
    $totalStudents = (int)($row["total"] ?? 0);
}

/*
=========================================================
GET TODAY'S ATTENDANCE
=========================================================
*/

$todayPresent = 0;
$todayAbsent  = 0;
$todayLate    = 0;

$today = date("Y-m-d");

/*
=========================================================
PRESENT
=========================================================
*/

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM attendance
     WHERE attendance_date = ?
     AND LOWER(TRIM(status)) = 'present'"
);

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $todayPresent = (int)($row["total"] ?? 0);
    }

    $stmt->close();
}

/*
=========================================================
ABSENT
=========================================================
*/

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM attendance
     WHERE attendance_date = ?
     AND LOWER(TRIM(status)) = 'absent'"
);

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $todayAbsent = (int)($row["total"] ?? 0);
    }

    $stmt->close();
}

/*
=========================================================
LATE
=========================================================
*/

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM attendance
     WHERE attendance_date = ?
     AND LOWER(TRIM(status)) = 'late'"
);

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $todayLate = (int)($row["total"] ?? 0);
    }

    $stmt->close();
}

/*
=========================================================
ATTENDANCE RATE
=========================================================
*/

$todayMarked =
    $todayPresent +
    $todayAbsent +
    $todayLate;

$attendancePercentage = 0;

if ($todayMarked > 0) {
    $attendancePercentage = round(
        ($todayPresent / $todayMarked) * 100
    );
}

/*
=========================================================
RECENT ATTENDANCE
=========================================================
*/

$recentAttendance = [];

$query = "
    SELECT
        a.id,
        s.student_id,
        s.full_name,
        a.attendance_date,
        a.status,
        a.created_at
    FROM attendance a
    LEFT JOIN students s
        ON a.student_id = s.id
    ORDER BY a.id DESC
    LIMIT 5
";

$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentAttendance[] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Dashboard | BSIT 3A Hamilton
    </title>

    <link
        rel="stylesheet"
        href="attendance.css"
    >

    <style>

        /* =====================================================
           PURPLE DASHBOARD
        ===================================================== */

        .dashboard-heading {
            margin-bottom: 22px;
        }

        .dashboard-heading h2 {
            font-size: 27px;
            font-weight: 500;
            color: #382542;
        }

        .dashboard-heading h2 span {
            color: #8b38d2;
            font-weight: 700;
        }

        .dashboard-heading p {
            margin-top: 7px;
            color: #958c9e;
            font-size: 12px;
        }

        /* =====================================================
           STATISTICS
        ===================================================== */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .stat-card {
            padding: 22px;
            border: 1px solid #eee6f5;
            border-radius: 20px;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(70,30,90,.07);
            transition: .25s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(70,30,90,.12);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            color: white;
            background: linear-gradient(
                135deg,
                #c84cff,
                #7724d2
            );
            font-size: 18px;
        }

        .stat-label {
            color: #958c9e;
            font-size: 10px;
            letter-spacing: .5px;
        }

        .stat-value {
            color: #382542;
            font-size: 30px;
            font-weight: bold;
        }

        .stat-description {
            margin-top: 5px;
            color: #a397aa;
            font-size: 9px;
        }

        /* =====================================================
           MAIN GRID
        ===================================================== */

        .dashboard-layout {
            display: grid;
            grid-template-columns:
                minmax(0, 1.4fr)
                minmax(280px, .8fr);
            gap: 20px;
            align-items: start;
        }

        .dashboard-card {
            padding: 23px;
            border: 1px solid #eee6f5;
            border-radius: 22px;
            background: white;
            box-shadow: 0 10px 30px rgba(70,30,90,.07);
        }

        .dashboard-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .dashboard-card-header h3 {
            font-size: 17px;
            color: #382542;
        }

        .dashboard-card-header p {
            margin-top: 5px;
            color: #958c9e;
            font-size: 10px;
        }

        /* =====================================================
           ATTENDANCE TABLE
        ===================================================== */

        .attendance-table {
            width: 100%;
            border-collapse: collapse;
        }

        .attendance-table th {
            padding: 10px;
            color: #9a72b8;
            background: #faf7fd;
            font-size: 9px;
            text-align: left;
        }

        .attendance-table td {
            padding: 11px 10px;
            border-bottom: 1px solid #f1ebf4;
            color: #382542;
            font-size: 10px;
        }

        .attendance-table tr:last-child td {
            border-bottom: none;
        }

        /* =====================================================
           STATUS
        ===================================================== */

        .status-present,
        .status-absent,
        .status-late {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: bold;
        }

        .status-present {
            color: #32804c;
            background: #e3f4e9;
        }

        .status-absent {
            color: #a12846;
            background: #fde4ea;
        }

        .status-late {
            color: #9a6810;
            background: #fff1c9;
        }

        .empty-table {
            padding: 30px;
            color: #958c9e;
            text-align: center;
            font-size: 11px;
        }

        /* =====================================================
           QUICK ACTIONS
        ===================================================== */

        .quick-actions {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .quick-action {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px;
            border-radius: 13px;
            color: #4c3560;
            background: #faf7fd;
            text-decoration: none;
            transition: .2s;
        }

        .quick-action:hover {
            transform: translateY(-2px);
            background: #f2e7fa;
        }

        .quick-action-icon {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            color: white;
            background: linear-gradient(
                135deg,
                #913de0,
                #7130b4
            );
        }

        .quick-action strong {
            display: block;
            font-size: 11px;
        }

        .quick-action small {
            display: block;
            margin-top: 3px;
            color: #958c9e;
            font-size: 9px;
        }

        /* =====================================================
           SUMMARY
        ===================================================== */

        .summary-card {
            margin-top: 20px;
            padding: 30px;
            border-radius: 28px;
            color: white;
            background: linear-gradient(
                135deg,
                #321344,
                #4a1b68,
                #30113f
            );
            box-shadow: 0 15px 35px rgba(50,20,70,.18);
        }

        .summary-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
        }

        .summary-small-title {
            color: #cdb9d8;
            font-size: 10px;
            letter-spacing: 1.5px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .summary-header h3 {
            margin: 0;
            color: #ffffff;
            font-size: 21px;
            font-weight: 700;
        }

        .summary-icon {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #9d43d9;
            color: white;
            font-size: 22px;
            font-weight: 700;
        }

        .summary-rate {
            display: flex;
            align-items: baseline;
            gap: 10px;
        }

        .summary-rate-value {
            color: #ffffff;
            font-size: 52px;
            line-height: 1;
            font-weight: 700;
        }

        .summary-rate-label {
            color: #d5c5df;
            font-size: 12px;
        }

        .progress-container {
            margin-top: 25px;
        }

        .progress-bar-summary {
            width: 100%;
            height: 8px;
            overflow: hidden;
            border-radius: 20px;
            background: rgba(255,255,255,.12);
        }

        .progress-fill {
            height: 100%;
            border-radius: 20px;
            background: linear-gradient(
                90deg,
                #d06cff,
                #a73fe1
            );
            transition: width .4s ease;
        }

        .summary-stats {
            margin-top: 27px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            text-align: left;
        }

        .summary-stat-value {
            display: block;
            color: #ffffff;
            font-size: 21px;
            font-weight: 700;
        }

        .summary-stat-label {
            display: block;
            margin-top: 6px;
            color: #cbb7d6;
            font-size: 10px;
        }

        /* =====================================================
           FOOTER
        ===================================================== */

        .dashboard-footer {
            margin-top: 30px;
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #eee6f5;
            color: #958c9e;
            font-size: 9px;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1050px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .dashboard-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-card {
                padding: 18px;
            }

            .attendance-table {
                min-width: 600px;
            }

            .dashboard-card {
                overflow-x: auto;
            }

            .summary-card {
                padding: 24px;
            }

            .summary-rate-value {
                font-size: 43px;
            }

            .summary-header {
                margin-bottom: 28px;
            }

            .dashboard-footer {
                flex-direction: column;
                gap: 8px;
            }
        }

    </style>

</head>

<body>

<div class="page">

    <!-- =====================================================
         SIDEBAR
    ===================================================== -->

    <aside class="sidebar">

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

        <div class="menu-title">
            MAIN MENU
        </div>

        <?php include "sidebar_nav.php"; ?>

        <div class="sidebar-bottom">

            <div class="mini-card">

                <div class="mini-icon">
                    ✓
                </div>

                <div>

                    <strong>
                        System Active
                    </strong>

                    <small>
                        Attendance monitoring
                    </small>

                </div>

            </div>

        </div>

    </aside>

    <!-- =====================================================
         MAIN
    ===================================================== -->

    <main class="main">

        <!-- TOPBAR -->

        <div class="topbar">

            <div>

                <div class="small-title">
                    BSIT 3A HAMILTON
                </div>

                <h1>
                    Attendance
                    <span>
                        Dashboard
                    </span>
                </h1>

            </div>

            <div class="top-actions">

                <div class="notification">
                    🔔
                </div>

                <div class="profile">

                    <div class="profile-icon">

                        <?php
                        echo strtoupper(
                            substr($username, 0, 1)
                        );
                        ?>

                    </div>

                    <div>

                        <strong>
                            <?php
                            echo htmlspecialchars($username);
                            ?>
                        </strong>

                        <small>
                            <?php
                            echo htmlspecialchars(
                                ucfirst($userRole)
                            );
                            ?>
                        </small>

                    </div>

                </div>

            </div>

        </div>

        <!-- =================================================
             HEADING
        ================================================== -->

        <div class="dashboard-heading">

            <div class="small-title">
                OVERVIEW
            </div>

            <h2>
                Welcome,
                <span>
                    <?php
                    echo htmlspecialchars($username);
                    ?>
                </span>
            </h2>

            <p>
                Monitor attendance and manage BSIT 3A Hamilton students.
            </p>

        </div>

        <!-- =================================================
             STATISTICS
        ================================================== -->

        <div class="stats-grid">

            <!-- TOTAL STUDENTS -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-label">
                        TOTAL STUDENTS
                    </div>

                    <div class="stat-icon">
                        👥
                    </div>

                </div>

                <div class="stat-value">
                    <?php echo $totalStudents; ?>
                </div>

                <div class="stat-description">
                    Registered BSIT 3A Hamilton students
                </div>

            </div>

            <!-- ATTENDANCE RATE -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-label">
                        ATTENDANCE RATE
                    </div>

                    <div class="stat-icon">
                        %
                    </div>

                </div>

                <div class="stat-value">
                    <?php echo $attendancePercentage; ?>%
                </div>

                <div class="stat-description">
                    Today's attendance rate
                </div>

            </div>

        </div>

        <!-- =================================================
             DASHBOARD CONTENT
        ================================================== -->

        <div class="dashboard-layout">

            <!-- RECENT ATTENDANCE -->

            <section class="dashboard-card">

                <div class="dashboard-card-header">

                    <div>

                        <h3>
                            Recent Attendance
                        </h3>

                        <p>
                            Latest attendance records
                        </p>

                    </div>

                    <a
                        href="reports.php"
                        class="btn btn-secondary"
                    >
                        View Reports
                    </a>

                </div>

                <?php if (count($recentAttendance) > 0): ?>

                    <table class="attendance-table">

                        <thead>

                            <tr>

                                <th>
                                    STUDENT ID
                                </th>

                                <th>
                                    NAME
                                </th>

                                <th>
                                    DATE
                                </th>

                                <th>
                                    STATUS
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach (
                            $recentAttendance
                            as $attendance
                        ): ?>

                            <tr>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $attendance["student_id"] ?? "-"
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $attendance["full_name"] ?? "-"
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $attendance["attendance_date"] ?? "-"
                                    );
                                    ?>
                                </td>

                                <td>

                                    <?php

                                    $status =
                                        $attendance["status"] ?? "";

                                    $statusLower =
                                        strtolower(trim($status));

                                    if ($statusLower === "present"):

                                    ?>

                                        <span class="status-present">
                                            Present
                                        </span>

                                    <?php elseif (
                                        $statusLower === "late"
                                    ): ?>

                                        <span class="status-late">
                                            Late
                                        </span>

                                    <?php else: ?>

                                        <span class="status-absent">
                                            <?php
                                            echo htmlspecialchars($status);
                                            ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <div class="empty-table">
                        No attendance records found.
                    </div>

                <?php endif; ?>

            </section>

            <!-- RIGHT SIDE -->

            <aside>

                <!-- QUICK ACTIONS -->

                <section class="dashboard-card">

                    <div class="dashboard-card-header">

                        <div>

                            <h3>
                                Quick Actions
                            </h3>

                            <p>
                                Common system functions
                            </p>

                        </div>

                    </div>

                    <div class="quick-actions">

                        <a
                            href="record_attendance.php"
                            class="quick-action"
                        >

                            <div class="quick-action-icon">
                                📷
                            </div>

                            <div>

                                <strong>
                                    Record Attendance
                                </strong>

                                <small>
                                    Scan student QR code
                                </small>

                            </div>

                        </a>

                        <a
                            href="students.php"
                            class="quick-action"
                        >

                            <div class="quick-action-icon">
                                👥
                            </div>

                            <div>

                                <strong>
                                    Manage Students
                                </strong>

                                <small>
                                    View student records
                                </small>

                            </div>

                        </a>

                        <a
                            href="reports.php"
                            class="quick-action"
                        >

                            <div class="quick-action-icon">
                                ▤
                            </div>

                            <div>

                                <strong>
                                    Attendance Reports
                                </strong>

                                <small>
                                    View attendance history
                                </small>

                            </div>

                        </a>

                        <a
                            href="settings.php"
                            class="quick-action"
                        >

                            <div class="quick-action-icon">
                                ⚙
                            </div>

                            <div>

                                <strong>
                                    Settings
                                </strong>

                                <small>
                                    Manage account settings
                                </small>

                            </div>

                        </a>

                    </div>

                </section>

                <!-- ATTENDANCE SUMMARY -->

                <section class="summary-card">

                    <div class="summary-header">

                        <div>

                            <div class="summary-small-title">
                                ATTENDANCE MONITORING
                            </div>

                            <h3>
                                BSIT 3A
                            </h3>

                        </div>

                        <div class="summary-icon">
                            ✓
                        </div>

                    </div>

                    <div class="summary-rate">

                        <span class="summary-rate-value">
                            <?php echo $attendancePercentage; ?>%
                        </span>

                        <span class="summary-rate-label">
                            Attendance Rate
                        </span>

                    </div>

                    <div class="progress-container">

                        <div class="progress-bar-summary">

                            <div
                                class="progress-fill"
                                style="width: <?php echo $attendancePercentage; ?>%;"
                            ></div>

                        </div>

                    </div>

                    <div class="summary-stats">

                        <div>

                            <span class="summary-stat-value">
                                <?php echo $todayPresent; ?>
                            </span>

                            <span class="summary-stat-label">
                                Present
                            </span>

                        </div>

                        <div>

                            <span class="summary-stat-value">
                                <?php echo $todayAbsent; ?>
                            </span>

                            <span class="summary-stat-label">
                                Absent
                            </span>

                        </div>

                        <div>

                            <span class="summary-stat-value">
                                <?php echo $todayLate; ?>
                            </span>

                            <span class="summary-stat-label">
                                Late
                            </span>

                        </div>

                    </div>

                </section>

            </aside>

        </div>

        <!-- FOOTER -->

        <footer class="dashboard-footer">

            <span>
                © 2026 — BSIT 3A Hamilton
            </span>

            <span>
                Student Attendance Monitoring System
            </span>

        </footer>

    </main>

</div>

</body>

</html>