<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";

date_default_timezone_set("Asia/Manila");

$username = $_SESSION["username"] ?? "User";
$role = strtolower(trim($_SESSION["role"] ?? ""));

$canManage = in_array($role, ["dean", "instructor"], true);

$message = "";
$error = "";

/* =========================================================
   CREATE SCHEDULE TABLE
========================================================= */

$createTable = "
CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject VARCHAR(150) NOT NULL,
    instructor VARCHAR(150) NOT NULL,
    section VARCHAR(100) NOT NULL,
    day VARCHAR(30) NOT NULL,
    class_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    room VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
";

if (!$conn->query($createTable)) {
    $error = "Database error: " . $conn->error;
}

/* =========================================================
   ADD SCHEDULE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_schedule"])) {

    if (!$canManage) {

        $error = "Unauthorized. Only Dean and Instructor users can add schedules.";

    } else {

        $subject = trim($_POST["subject"] ?? "");
        $instructor = trim($_POST["instructor"] ?? "");
        $section = trim($_POST["section"] ?? "");
        $class_date = trim($_POST["class_date"] ?? "");
        $start_time = trim($_POST["start_time"] ?? "");
        $end_time = trim($_POST["end_time"] ?? "");
        $room = trim($_POST["room"] ?? "");

        $day = "";

        if ($class_date !== "") {
            $timestamp = strtotime($class_date);

            if ($timestamp !== false) {
                $day = date("l", $timestamp);
            }
        }

        if (
            $subject === "" ||
            $instructor === "" ||
            $section === "" ||
            $class_date === "" ||
            $start_time === "" ||
            $end_time === "" ||
            $room === ""
        ) {

            $error = "Please complete all schedule fields.";

        } elseif ($day === "") {

            $error = "Invalid schedule date.";

        } elseif ($start_time >= $end_time) {

            $error = "End time must be later than start time.";

        } else {

            $check = $conn->prepare("
                SELECT id
                FROM schedules
                WHERE class_date = ?
                AND start_time = ?
                AND end_time = ?
                AND section = ?
                LIMIT 1
            ");

            if ($check) {

                $check->bind_param(
                    "ssss",
                    $class_date,
                    $start_time,
                    $end_time,
                    $section
                );

                $check->execute();
                $duplicate = $check->get_result();

                if ($duplicate && $duplicate->num_rows > 0) {

                    $error = "A schedule with the same date, time, and section already exists.";

                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO schedules
                        (
                            subject,
                            instructor,
                            section,
                            day,
                            class_date,
                            start_time,
                            end_time,
                            room
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    if ($stmt) {

                        $stmt->bind_param(
                            "ssssssss",
                            $subject,
                            $instructor,
                            $section,
                            $day,
                            $class_date,
                            $start_time,
                            $end_time,
                            $room
                        );

                        if ($stmt->execute()) {
                            $message = "Schedule added successfully.";
                        } else {
                            $error = "Failed to add schedule: " . $stmt->error;
                        }

                        $stmt->close();

                    } else {

                        $error = "Database error: " . $conn->error;
                    }
                }

                $check->close();

            } else {

                $error = "Database error: " . $conn->error;
            }
        }
    }
}

/* =========================================================
   DELETE SCHEDULE
========================================================= */

if (isset($_GET["delete"])) {

    if (!$canManage) {

        $error = "Unauthorized. Only Dean and Instructor users can delete schedules.";

    } else {

        $id = intval($_GET["delete"]);

        if ($id > 0) {

            $stmt = $conn->prepare("
                DELETE FROM schedules
                WHERE id = ?
            ");

            if ($stmt) {

                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {

                    header("Location: schedule.php?deleted=1");
                    exit();

                } else {

                    $error = "Unable to delete schedule.";
                }

                $stmt->close();

            } else {

                $error = "Database error: " . $conn->error;
            }
        }
    }
}

/* =========================================================
   DELETE SUCCESS MESSAGE
========================================================= */

if (isset($_GET["deleted"]) && $_GET["deleted"] === "1") {
    $message = "Schedule deleted successfully.";
}

/* =========================================================
   GET SCHEDULES
========================================================= */

$result = $conn->query("
    SELECT *
    FROM schedules
    ORDER BY
        class_date ASC,
        start_time ASC
");

$totalSchedules = 0;

if ($result) {
    $totalSchedules = $result->num_rows;
}

/* =========================================================
   INITIAL
========================================================= */

$initial = strtoupper(substr($username, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Schedule | BSIT 3A Hamilton</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    min-height: 100vh;
    background:
        linear-gradient(
            135deg,
            #d8c2f4,
            #f1e8fa,
            #c9aceb
        );
    color: #2b2035;
}

.mobile-menu-button {
    display: none;
    position: fixed;
    top: 18px;
    left: 18px;
    z-index: 9999;
    width: 45px;
    height: 45px;
    border: none;
    border-radius: 13px;
    background: linear-gradient(135deg, #913de0, #7130b4);
    color: white;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(70, 25, 100, .25);
}

.student-page {
    display: flex;
    min-height: 90vh;
    width: 94%;
    max-width: 1450px;
    margin: 5vh auto;
    overflow: hidden;
    background: white;
    border-radius: 30px;
    box-shadow: 0 25px 60px rgba(54, 25, 80, .25);
}

.sidebar {
    width: 245px;
    flex-shrink: 0;
    min-height: 100%;
    padding: 30px 20px 18px;
    display: flex;
    flex-direction: column;
    background:
        linear-gradient(
            180deg,
            #241034,
            #35144f,
            #1f0c2d
        );
    color: white;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 35px;
}

.logo-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: linear-gradient(135deg, #c84cff, #7724d2);
    color: white;
    font-size: 22px;
    font-weight: bold;
}

.logo-text strong {
    display: block;
    font-size: 15px;
}

.logo-text span {
    display: block;
    margin-top: 3px;
    color: #c8b8d5;
    font-size: 10px;
    letter-spacing: 1px;
}

.menu-title {
    margin-bottom: 15px;
    color: #9d8daa;
    font-size: 10px;
    letter-spacing: 2px;
}

.sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.sidebar nav a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 15px;
    border-radius: 13px;
    color: #bdb1c8;
    text-decoration: none;
    font-size: 13px;
    transition: .2s ease;
}

.sidebar nav a span {
    width: 22px;
    text-align: center;
    font-size: 16px;
}

.sidebar nav a:hover,
.sidebar nav a.active {
    color: white;
    background: linear-gradient(90deg, #913de0, #7130b4);
    box-shadow: 0 8px 20px rgba(126, 45, 183, .25);
}

.sidebar-user {
    margin-top: auto;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px;
    border-radius: 15px;
    background: rgba(255,255,255,.07);
}

.user-avatar,
.profile-avatar {
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 50%;
    background: linear-gradient(135deg, #a548e8, #6128a8);
    color: white;
    font-size: 14px;
    font-weight: bold;
}

.user-details {
    min-width: 0;
}

.user-details strong {
    display: block;
    max-width: 130px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 11px;
}

.user-details small {
    display: block;
    margin-top: 3px;
    color: #a99bad;
    font-size: 9px;
}

.logout {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
    padding: 11px 13px;
    border-radius: 11px;
    color: #c6b8cc;
    text-decoration: none;
    font-size: 11px;
    transition: .2s;
}

.logout:hover {
    color: white;
    background: rgba(255,255,255,.08);
}

.main {
    flex: 1;
    min-width: 0;
    padding: 32px 38px;
    background: #fbfaff;
    overflow-x: hidden;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
}

.small-title {
    margin-bottom: 7px;
    color: #9a72b8;
    font-size: 9px;
    letter-spacing: 2px;
}

.topbar h1 {
    font-size: 25px;
    font-weight: 500;
    color: #2b2035;
}

.page-banner {
    position: relative;
    min-height: 170px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
    padding: 30px 35px;
    overflow: hidden;
    border-radius: 23px;
    color: white;
    background:
        linear-gradient(
            120deg,
            #8d34da,
            #b452e5,
            #d08aed
        );
    box-shadow: 0 15px 35px rgba(119,43,170,.18);
}

.page-banner::before {
    content: "";
    position: absolute;
    width: 250px;
    height: 250px;
    right: 5%;
    top: -140px;
    border-radius: 50%;
    background: rgba(255,255,255,.09);
}

.page-banner-content {
    position: relative;
    z-index: 2;
}

.page-banner span {
    display: inline-block;
    margin-bottom: 10px;
    padding: 6px 12px;
    border-radius: 20px;
    background: rgba(255,255,255,.17);
    font-size: 8px;
    letter-spacing: 1px;
}

.page-banner h2 {
    margin-bottom: 8px;
    font-size: 27px;
}

.page-banner p {
    color: #f2e6f8;
    font-size: 12px;
}

.banner-icon {
    position: relative;
    z-index: 2;
    width: 85px;
    height: 85px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 25px;
    background: rgba(255,255,255,.15);
    font-size: 42px;
}

.alert {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px 18px;
    margin-bottom: 20px;
    border-radius: 12px;
}

.alert > span {
    font-weight: bold;
    font-size: 18px;
}

.alert strong {
    font-size: 14px;
}

.alert p {
    margin-top: 3px;
    font-size: 13px;
}

.alert.success {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}

.alert.error {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px;
    border: 1px solid #eee8f3;
    border-radius: 18px;
    background: white;
    box-shadow: 0 5px 20px rgba(50,20,70,.04);
}

.stat-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    font-size: 18px;
}

.stat-icon.purple {
    color: #7830b5;
    background: #f0ddfa;
}

.stat-icon.green {
    color: #2b8b5a;
    background: #e3f7ec;
}

.stat-card span {
    display: block;
    color: #9b929f;
    font-size: 8px;
    letter-spacing: .5px;
}

.stat-card h2 {
    margin-top: 5px;
    color: #392c42;
    font-size: 24px;
}

.content-card {
    margin-bottom: 22px;
    overflow: hidden;
    border: 1px solid #eee8f3;
    border-radius: 20px;
    background: white;
    box-shadow: 0 5px 20px rgba(50,20,70,.03);
}

.card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 21px 23px;
    border-bottom: 1px solid #eeeeef;
}

.card-header h2 {
    color: #35273d;
    font-size: 18px;
}

.card-header p {
    margin-top: 5px;
    color: #9a919f;
    font-size: 10px;
}

.header-icon {
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: #f0ddfa;
    color: #7830b5;
    font-size: 22px;
}

.schedule-form {
    padding: 24px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 7px;
    color: #50515a;
    font-size: 12px;
    font-weight: 600;
}

.form-group input {
    height: 44px;
    padding: 0 13px;
    outline: none;
    border: 1px solid #e3dcf3;
    border-radius: 10px;
    background: white;
    font-size: 13px;
    transition: .2s;
}

.form-group input:focus {
    border-color: #8a42dc;
    box-shadow: 0 0 0 3px rgba(138,66,220,.09);
}

.day-display {
    height: 44px;
    display: flex;
    align-items: center;
    padding: 0 13px;
    border: 1px solid #e3dcf3;
    border-radius: 10px;
    background: #faf8ff;
    color: #7130b4;
    font-size: 13px;
    font-weight: 600;
}

.form-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eeeeef;
}

.form-footer p {
    color: #92949d;
    font-size: 12px;
}

.primary-button {
    border: none;
    border-radius: 9px;
    padding: 12px 20px;
    background: linear-gradient(90deg, #913de0, #7130b4);
    color: white;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 5px 14px rgba(126,45,183,.2);
    transition: .2s;
}

.primary-button:hover {
    transform: translateY(-1px);
    background: linear-gradient(90deg, #8130d4, #63269c);
}

.schedule-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    padding: 24px;
}

.schedule-card {
    padding: 22px;
    border: 1px solid #f0e6fb;
    border-radius: 18px;
    background: white;
    box-shadow: 0 8px 25px rgba(107,62,145,.08);
    transition: .2s ease;
}

.schedule-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(107,62,145,.14);
}

.schedule-day {
    display: inline-block;
    margin-bottom: 14px;
    padding: 7px 13px;
    border-radius: 20px;
    background: #f0ebff;
    color: #6c4ce8;
    font-size: 11px;
    font-weight: 700;
}

.schedule-card h3 {
    margin-bottom: 8px;
    color: #2b2035;
    font-size: 20px;
}

.schedule-time {
    margin-bottom: 15px;
    color: #5c4d69;
    font-size: 15px;
    font-weight: 600;
}

.schedule-info {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 14px;
    border-top: 1px solid #f3ebfb;
}

.schedule-info div {
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.schedule-info span {
    color: #8a7d97;
    font-size: 13px;
}

.schedule-info strong {
    color: #382f44;
    font-size: 13px;
    text-align: right;
}

.schedule-actions {
    margin-top: 18px;
}

.schedule-delete {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 9px;
    background: #fff0f0;
    color: #d33;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: .2s;
}

.schedule-delete:hover {
    background: #ffe0e0;
    transform: translateY(-1px);
}

.student-count {
    color: #7830b5;
    font-size: 12px;
    font-weight: 600;
}

.empty-schedule {
    padding: 55px 20px;
    text-align: center;
    color: #777;
}

.empty-schedule .icon {
    margin-bottom: 12px;
    font-size: 50px;
}

.empty-schedule strong {
    display: block;
    color: #4a3b54;
    font-size: 16px;
}

.empty-schedule p {
    margin-top: 6px;
    font-size: 12px;
}

footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 3px 0;
    color: #8d7d9d;
    font-size: 11px;
}

@media (max-width: 1100px) {

    .main {
        padding: 25px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 850px) {

    .student-page {
        width: 96%;
    }

    .sidebar {
        width: 220px;
    }

    .main {
        padding: 22px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {

    body {
        background: #fbfaff;
    }

    .mobile-menu-button {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .student-page {
        position: relative;
        display: block;
        width: 100%;
        min-height: 100vh;
        margin: 0;
        border-radius: 0;
        box-shadow: none;
    }

    .sidebar {
        position: fixed;
        left: -260px;
        top: 0;
        bottom: 0;
        z-index: 9998;
        width: 245px;
        transition: .3s ease;
        box-shadow: 10px 0 30px rgba(0,0,0,.15);
    }

    .student-page.sidebar-open .sidebar {
        left: 0;
    }

    .main {
        width: 100%;
        padding: 80px 18px 25px;
    }

    .topbar {
        margin-bottom: 20px;
    }

    .topbar h1 {
        font-size: 22px;
    }

    .page-banner {
        min-height: 150px;
        padding: 22px;
    }

    .page-banner h2 {
        font-size: 22px;
    }

    .banner-icon {
        width: 65px;
        height: 65px;
        font-size: 30px;
    }

    .schedule-grid {
        grid-template-columns: 1fr;
        padding: 18px;
    }

    .form-footer {
        flex-direction: column;
        align-items: stretch;
    }

    .primary-button {
        width: 100%;
    }

    footer {
        flex-direction: column;
        gap: 5px;
        text-align: center;
    }
}

@media (max-width: 500px) {

    .page-banner {
        align-items: flex-start;
    }

    .banner-icon {
        display: none;
    }

    .card-header {
        gap: 10px;
    }

    .schedule-info div {
        flex-direction: column;
        gap: 2px;
    }

    .schedule-info strong {
        text-align: left;
    }
}

</style>

</head>

<body>

<!-- MOBILE MENU -->

<button
    class="mobile-menu-button"
    id="mobileMenuButton"
    type="button"
    aria-label="Toggle menu"
>
    ☰
</button>

<div class="student-page" id="studentPage">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo">

            <div class="logo-icon">
                ✓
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

        <!-- =================================================
             NAVIGATION
             USERS MENU REMOVED
        ================================================== -->

        <nav>

            <a href="dashboard.php">
                <span>⌂</span>
                Dashboard
            </a>

            <a href="students.php">
                <span>👥</span>
                Students
            </a>

            <a href="attendance.php">
                <span>✓</span>
                Attendance
            </a>

            <a href="reports.php">
                <span>▤</span>
                Reports
            </a>

            <a href="schedule.php" class="active">
                <span>◷</span>
                Schedule
            </a>

        </nav>

        <!-- USER -->

        <div class="sidebar-user">

            <div class="user-avatar">
                <?php echo htmlspecialchars($initial); ?>
            </div>

            <div class="user-details">

                <strong>
                    <?php echo htmlspecialchars($username); ?>
                </strong>

                <small>
                    <?php echo htmlspecialchars(ucfirst($role)); ?>
                </small>

            </div>

        </div>

        <!-- LOGOUT -->

        <a href="logout.php" class="logout">
            ↪ Logout
        </a>

    </aside>

    <!-- MAIN -->

    <main class="main">

        <!-- TOPBAR -->

        <header class="topbar">

            <div>

                <p class="small-title">
                    STUDENT ATTENDANCE SYSTEM
                </p>

                <h1>
                    Class Schedule
                </h1>

            </div>

            <div class="profile-avatar">
                <?php echo htmlspecialchars($initial); ?>
            </div>

        </header>

        <!-- BANNER -->

        <section class="page-banner">

            <div class="page-banner-content">

                <span>
                    BSIT 3A HAMILTON
                </span>

                <h2>
                    Class Schedule
                </h2>

                <p>
                    Manage and view the class schedule
                    for BSIT 3A Hamilton.
                </p>

            </div>

            <div class="banner-icon">
                📅
            </div>

        </section>

        <!-- SUCCESS -->

        <?php if ($message !== ""): ?>

            <div class="alert success">

                <span>✓</span>

                <div>

                    <strong>
                        Success
                    </strong>

                    <p>
                        <?php echo htmlspecialchars($message); ?>
                    </p>

                </div>

            </div>

        <?php endif; ?>

        <!-- ERROR -->

        <?php if ($error !== ""): ?>

            <div class="alert error">

                <span>!</span>

                <div>

                    <strong>
                        Error
                    </strong>

                    <p>
                        <?php echo htmlspecialchars($error); ?>
                    </p>

                </div>

            </div>

        <?php endif; ?>

        <!-- STATISTICS -->

        <section class="stats">

            <div class="stat-card">

                <div class="stat-icon purple">
                    📅
                </div>

                <div>

                    <span>
                        TOTAL CLASSES
                    </span>

                    <h2>
                        <?php echo $totalSchedules; ?>
                    </h2>

                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon green">
                    🎓
                </div>

                <div>

                    <span>
                        SECTION
                    </span>

                    <h2>
                        3A
                    </h2>

                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon purple">
                    🕐
                </div>

                <div>

                    <span>
                        STATUS
                    </span>

                    <h2>
                        Active
                    </h2>

                </div>

            </div>

        </section>

        <!-- ADD SCHEDULE -->

        <?php if ($canManage): ?>

            <section class="content-card">

                <div class="card-header">

                    <div>

                        <h2>
                            Add Class Schedule
                        </h2>

                        <p>
                            Enter the class schedule information below.
                        </p>

                    </div>

                    <div class="header-icon">
                        +
                    </div>

                </div>

                <form
                    method="POST"
                    class="schedule-form"
                    id="scheduleForm"
                >

                    <div class="form-grid">

                        <div class="form-group">

                            <label>
                                Subject
                            </label>

                            <input
                                type="text"
                                name="subject"
                                placeholder="e.g. System Integration"
                                required
                                maxlength="150"
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                Instructor
                            </label>

                            <input
                                type="text"
                                name="instructor"
                                placeholder="Instructor name"
                                required
                                maxlength="150"
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                Section
                            </label>

                            <input
                                type="text"
                                name="section"
                                value="BSIT 3A Hamilton"
                                required
                                maxlength="100"
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                Schedule Date
                            </label>

                            <input
                                type="date"
                                name="class_date"
                                id="classDate"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                Day
                            </label>

                            <div
                                class="day-display"
                                id="dayDisplay"
                            >
                                Select a date
                            </div>

                        </div>

                        <div class="form-group">

                            <label>
                                Start Time
                            </label>

                            <input
                                type="time"
                                name="start_time"
                                id="startTime"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                End Time
                            </label>

                            <input
                                type="time"
                                name="end_time"
                                id="endTime"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                Room
                            </label>

                            <input
                                type="text"
                                name="room"
                                placeholder="e.g. Room 301"
                                required
                                maxlength="100"
                            >

                        </div>

                    </div>

                    <div class="form-footer">

                        <p>
                            The day will automatically be based on the selected date.
                        </p>

                        <button
                            type="submit"
                            name="add_schedule"
                            class="primary-button"
                        >
                            Add Schedule →
                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <!-- SCHEDULE LIST -->

        <section class="content-card">

            <div class="card-header">

                <div>

                    <h2>
                        Class Schedule
                    </h2>

                    <p>
                        Registered BSIT 3A Hamilton classes.
                    </p>

                </div>

                <div class="student-count">

                    <?php echo $totalSchedules; ?>

                    Classes

                </div>

            </div>

            <?php if ($result && $result->num_rows > 0): ?>

                <div class="schedule-grid">

                    <?php while ($schedule = $result->fetch_assoc()): ?>

                        <div class="schedule-card">

                            <div class="schedule-day">

                                📅

                                <?php
                                echo htmlspecialchars(
                                    $schedule["day"]
                                );
                                ?>

                                •

                                <?php
                                echo htmlspecialchars(
                                    date(
                                        "M d, Y",
                                        strtotime($schedule["class_date"])
                                    )
                                );
                                ?>

                            </div>

                            <h3>

                                <?php
                                echo htmlspecialchars(
                                    $schedule["subject"]
                                );
                                ?>

                            </h3>

                            <div class="schedule-time">

                                🕐

                                <?php
                                echo htmlspecialchars(
                                    date(
                                        "h:i A",
                                        strtotime($schedule["start_time"])
                                    )
                                );
                                ?>

                                -

                                <?php
                                echo htmlspecialchars(
                                    date(
                                        "h:i A",
                                        strtotime($schedule["end_time"])
                                    )
                                );
                                ?>

                            </div>

                            <div class="schedule-info">

                                <div>

                                    <span>
                                        Instructor
                                    </span>

                                    <strong>
                                        <?php
                                        echo htmlspecialchars(
                                            $schedule["instructor"]
                                        );
                                        ?>
                                    </strong>

                                </div>

                                <div>

                                    <span>
                                        Section
                                    </span>

                                    <strong>
                                        <?php
                                        echo htmlspecialchars(
                                            $schedule["section"]
                                        );
                                        ?>
                                    </strong>

                                </div>

                                <div>

                                    <span>
                                        Room
                                    </span>

                                    <strong>
                                        <?php
                                        echo htmlspecialchars(
                                            $schedule["room"]
                                        );
                                        ?>
                                    </strong>

                                </div>

                            </div>

                            <?php if ($canManage): ?>

                                <div class="schedule-actions">

                                    <a
                                        href="schedule.php?delete=<?php echo intval($schedule["id"]); ?>"
                                        class="schedule-delete"
                                        onclick="return confirm('Are you sure you want to delete this schedule?');"
                                    >
                                        Delete
                                    </a>

                                </div>

                            <?php endif; ?>

                        </div>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="empty-schedule">

                    <div class="icon">
                        📅
                    </div>

                    <strong>
                        No schedules registered yet
                    </strong>

                    <p>
                        Add your first class schedule using the form above.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <!-- FOOTER -->

        <footer>

            <span>
                © 2026 BSIT 3A Hamilton
            </span>

            <span>
                Jasmine Biboso & Myranie Apura
            </span>

        </footer>

    </main>

</div>

<script>

/* =========================================================
   MOBILE SIDEBAR
========================================================= */

const studentPage = document.getElementById("studentPage");
const mobileButton = document.getElementById("mobileMenuButton");

if (studentPage && mobileButton) {

    mobileButton.addEventListener("click", function () {

        studentPage.classList.toggle("sidebar-open");

        this.textContent =
            studentPage.classList.contains("sidebar-open")
                ? "✕"
                : "☰";

    });

}

/* =========================================================
   AUTO DAY FROM DATE
========================================================= */

const classDate = document.getElementById("classDate");
const dayDisplay = document.getElementById("dayDisplay");

if (classDate && dayDisplay) {

    classDate.addEventListener("change", function () {

        if (!this.value) {

            dayDisplay.textContent = "Select a date";
            return;

        }

        const selectedDate = new Date(
            this.value + "T00:00:00"
        );

        const days = [
            "Sunday",
            "Monday",
            "Tuesday",
            "Wednesday",
            "Thursday",
            "Friday",
            "Saturday"
        ];

        dayDisplay.textContent =
            days[selectedDate.getDay()];

    });

}

/* =========================================================
   CLOSE MOBILE MENU
========================================================= */

document.querySelectorAll(".sidebar nav a").forEach(function(link) {

    link.addEventListener("click", function() {

        studentPage.classList.remove("sidebar-open");

        if (mobileButton) {
            mobileButton.textContent = "☰";
        }

    });

});

/* =========================================================
   END TIME VALIDATION
========================================================= */

const startTime = document.getElementById("startTime");
const endTime = document.getElementById("endTime");

if (startTime && endTime) {

    startTime.addEventListener("change", function() {

        endTime.min = this.value;

    });

}

</script>

</body>
</html>