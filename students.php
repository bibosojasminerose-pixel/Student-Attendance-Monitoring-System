<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";
include_once __DIR__ . "/config.php";

$username = $_SESSION["username"] ?? "User";
$role     = $_SESSION["role"] ?? "";

/* =====================================================
   STUDENT ACCESS
===================================================== */

if (strtolower(trim($role)) === "student") {
    header("Location: dashboard.php");
    exit();
}

/* =====================================================
   UPLOAD DIRECTORY
===================================================== */

if (!defined("UPLOADS_DIR")) {
    define("UPLOADS_DIR", __DIR__ . "/uploads");
}

if (!is_dir(UPLOADS_DIR)) {
    @mkdir(UPLOADS_DIR, 0755, true);
}

/* =====================================================
   MESSAGES
===================================================== */

$message = "";
$warning = "";
$error   = "";

$lastStudentQrCode = "";
$lastStudentEmail  = "";

/* =====================================================
   CREATE REQUIRED COLUMNS IF MISSING
===================================================== */

$columns = [
    "qr_code"  => "ALTER TABLE students ADD COLUMN qr_code VARCHAR(255) UNIQUE",
    "email"    => "ALTER TABLE students ADD COLUMN email VARCHAR(255)",
    "photo"    => "ALTER TABLE students ADD COLUMN photo VARCHAR(255)",
    "rfid_uid" => "ALTER TABLE students ADD COLUMN rfid_uid VARCHAR(100) NULL UNIQUE"
];

foreach ($columns as $column => $sql) {

    $check = $conn->query(
        "SHOW COLUMNS FROM students LIKE '" .
        $conn->real_escape_string($column) .
        "'"
    );

    if ($check && $check->num_rows === 0) {
        @$conn->query($sql);
    }
}

/* =====================================================
   ADD STUDENT
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_student"])) {

    $student_id = trim($_POST["student_id"] ?? "");
    $full_name  = trim($_POST["full_name"] ?? "");
    $section    = trim($_POST["section"] ?? "");
    $email      = trim($_POST["email"] ?? "");
    $rfid_uid   = trim($_POST["rfid_uid"] ?? "");

    $rfid_uid = preg_replace('/\s+/', '', $rfid_uid);
    $rfid_uid = strtoupper($rfid_uid);

    /* VALIDATION */

    if ($student_id === "" || $full_name === "" || $email === "") {

        $error = "Student ID, Full Name, and Email are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (
        $rfid_uid !== "" &&
        (
            !preg_match('/^[A-Z0-9]+$/', $rfid_uid) ||
            strlen($rfid_uid) > 100
        )
    ) {

        $error = "Invalid RFID UID.";
    }

    /* DUPLICATE RFID */

    if ($error === "" && $rfid_uid !== "") {

        $stmt = $conn->prepare(
            "SELECT id FROM students
             WHERE rfid_uid = ?
             LIMIT 1"
        );

        if ($stmt) {

            $stmt->bind_param("s", $rfid_uid);
            $stmt->execute();

            $resultRFID = $stmt->get_result();

            if ($resultRFID && $resultRFID->num_rows > 0) {
                $error = "RFID card is already registered to another student.";
            }

            $stmt->close();
        }
    }

    /* DUPLICATE STUDENT ID */

    if ($error === "") {

        $stmt = $conn->prepare(
            "SELECT id FROM students
             WHERE student_id = ?
             LIMIT 1"
        );

        if ($stmt) {

            $stmt->bind_param("s", $student_id);
            $stmt->execute();

            $resultID = $stmt->get_result();

            if ($resultID && $resultID->num_rows > 0) {
                $error = "Student ID already exists.";
            }

            $stmt->close();
        }
    }

    /* PROCESS */

    if ($error === "") {

        $qr_code = $student_id;
        $photo_filename = "";

        /* CAMERA PHOTO */

        if (!empty($_POST["photo_data"])) {

            $data = $_POST["photo_data"];

            if (
                preg_match(
                    '/^data:image\/(png|jpeg|jpg);base64,/i',
                    $data,
                    $matches
                )
            ) {

                $ext = strtolower($matches[1]);

                if ($ext === "jpeg") {
                    $ext = "jpg";
                }

                $b64 = preg_replace(
                    '#^data:image/[^;]+;base64,#i',
                    "",
                    $data
                );

                $bin = base64_decode($b64, true);

                if ($bin !== false) {

                    $safeStudentId = preg_replace(
                        '/[^A-Za-z0-9_-]/',
                        '_',
                        $student_id
                    );

                    $photo_filename =
                        $safeStudentId . "_" . time() . "." . $ext;

                    $dest =
                        UPLOADS_DIR . "/" . $photo_filename;

                    if (@file_put_contents($dest, $bin) === false) {

                        $warning =
                            "Failed to save captured photo.";

                        $photo_filename = "";
                    }
                }
            }
        }

        /* UPLOAD PHOTO */

        elseif (
            isset($_FILES["photo"]) &&
            !empty($_FILES["photo"]["name"])
        ) {

            $tmp = $_FILES["photo"]["tmp_name"];

            $orig = basename(
                $_FILES["photo"]["name"]
            );

            $ext = strtolower(
                pathinfo(
                    $orig,
                    PATHINFO_EXTENSION
                )
            );

            $allowed = [
                "jpg",
                "jpeg",
                "png"
            ];

            if (!in_array($ext, $allowed, true)) {

                $warning =
                    "Only JPG, JPEG, and PNG photos are allowed.";

            } elseif (
                !isset($_FILES["photo"]["error"]) ||
                $_FILES["photo"]["error"] !== UPLOAD_ERR_OK
            ) {

                $warning =
                    "Photo upload failed.";

            } else {

                $safeStudentId = preg_replace(
                    '/[^A-Za-z0-9_-]/',
                    '_',
                    $student_id
                );

                $photo_filename =
                    $safeStudentId . "_" . time() . "." . $ext;

                $dest =
                    UPLOADS_DIR . "/" . $photo_filename;

                if (!move_uploaded_file($tmp, $dest)) {

                    $warning =
                        "Photo upload failed.";

                    $photo_filename = "";
                }
            }
        }

        /* INSERT */

        if ($error === "") {

            $stmt = $conn->prepare(
                "INSERT INTO students
                (
                    student_id,
                    full_name,
                    section,
                    qr_code,
                    email,
                    photo,
                    rfid_uid
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {

                $error =
                    "Database prepare failed: " .
                    $conn->error;

            } else {

                $stmt->bind_param(
                    "sssssss",
                    $student_id,
                    $full_name,
                    $section,
                    $qr_code,
                    $email,
                    $photo_filename,
                    $rfid_uid
                );

                if ($stmt->execute()) {

                    $lastStudentQrCode = $qr_code;
                    $lastStudentEmail  = $email;

                    $message =
                        "Student added successfully.";

                } else {

                    if ($stmt->errno == 1062) {

                        $error =
                            "Student ID, QR code, or RFID UID already exists.";

                    } else {

                        $error =
                            "Student could not be added: " .
                            $stmt->error;
                    }

                    if (
                        $photo_filename !== "" &&
                        file_exists(
                            UPLOADS_DIR . "/" . $photo_filename
                        )
                    ) {

                        @unlink(
                            UPLOADS_DIR . "/" . $photo_filename
                        );
                    }
                }

                $stmt->close();
            }
        }
    }
}

/* =====================================================
   DELETE STUDENT
===================================================== */

if (isset($_GET["delete"])) {

    $id = intval($_GET["delete"]);

    $photoName = "";

    $photoStmt = $conn->prepare(
        "SELECT photo
         FROM students
         WHERE id = ?
         LIMIT 1"
    );

    if ($photoStmt) {

        $photoStmt->bind_param("i", $id);
        $photoStmt->execute();

        $photoResult = $photoStmt->get_result();

        if ($photoResult) {

            $photoRow = $photoResult->fetch_assoc();

            $photoName =
                $photoRow["photo"] ?? "";
        }

        $photoStmt->close();
    }

    $stmt = $conn->prepare(
        "DELETE FROM students
         WHERE id = ?"
    );

    if ($stmt === false) {

        $error =
            "Database delete failed: " .
            $conn->error;

    } else {

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {

            if ($photoName !== "") {

                $photoPath =
                    UPLOADS_DIR . "/" . basename($photoName);

                if (file_exists($photoPath)) {
                    @unlink($photoPath);
                }
            }

            header("Location: students.php");
            exit();

        } else {

            $error =
                "Student could not be deleted.";
        }

        $stmt->close();
    }
}

/* =====================================================
   GET STUDENTS
===================================================== */

$result = $conn->query(
    "SELECT *
     FROM students
     ORDER BY full_name ASC"
);

$totalStudents = 0;

if ($result) {
    $totalStudents = $result->num_rows;
}

/* =====================================================
   QR URL
===================================================== */

function qrUrl($value, $size = 200)
{
    return "https://api.qrserver.com/v1/create-qr-code/?size=" .
        intval($size) .
        "x" .
        intval($size) .
        "&data=" .
        urlencode($value);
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
    Student Management | BSIT 3A Hamilton
</title>

<style>

/* =====================================================
   RESET
===================================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


/* =====================================================
   BODY
===================================================== */

body {
    font-family:
        Arial,
        Helvetica,
        sans-serif;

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


/* =====================================================
   PAGE
===================================================== */

.student-page {
    width: 94%;
    max-width: 1450px;
    min-height: 90vh;

    margin: 5vh auto;

    display: flex;

    overflow: hidden;

    border-radius: 30px;

    background: #ffffff;

    box-shadow:
        0 25px 60px
        rgba(54, 25, 80, 0.25);
}


/* =====================================================
   SIDEBAR - SAME AS SETTINGS
===================================================== */

.sidebar {
    width: 245px;
    min-height: 90vh;

    padding: 30px 20px;

    display: flex;
    flex-direction: column;

    color: white;

    background:
        linear-gradient(
            180deg,
            #241034,
            #35144f,
            #1f0c2d
        );
}


/* =====================================================
   LOGO
===================================================== */

.logo {
    display: flex;
    align-items: center;

    gap: 12px;

    margin-bottom: 45px;
}

.logo-icon {
    width: 45px;
    height: 45px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 14px;

    color: white;

    background:
        linear-gradient(
            135deg,
            #c84cff,
            #7724d2
        );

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


/* =====================================================
   MENU
===================================================== */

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

    transition: 0.2s;
}

.sidebar nav a span {
    width: 22px;

    text-align: center;
}

.sidebar nav a:hover {
    color: white;

    background:
        rgba(160, 64, 220, 0.3);
}

.sidebar nav a.active {
    color: white;

    background:
        linear-gradient(
            90deg,
            #913de0,
            #7130b4
        );

    box-shadow:
        0 8px 20px
        rgba(126, 45, 183, 0.25);
}


/* =====================================================
   SYSTEM STATUS
===================================================== */

.sidebar-bottom {
    margin-top: auto;
}

.mini-card {
    display: flex;

    align-items: center;

    gap: 10px;

    padding: 13px;

    border-radius: 15px;

    background:
        rgba(255,255,255,0.07);
}

.mini-icon {
    width: 38px;
    height: 38px;

    display: flex;

    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    border-radius: 50%;

    color: white;

    background:
        linear-gradient(
            135deg,
            #a548e8,
            #6128a8
        );

    font-size: 14px;

    font-weight: bold;
}

.mini-card strong {
    display: block;

    font-size: 11px;
}

.mini-card small {
    display: block;

    margin-top: 3px;

    color: #a99bad;

    font-size: 9px;
}


/* =====================================================
   MAIN
===================================================== */

.main {
    flex: 1;

    padding: 32px 38px;

    overflow-x: hidden;

    background: #fbfaff;
}


/* =====================================================
   TOPBAR
===================================================== */

.topbar {
    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 30px;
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
}

.profile-avatar {
    width: 40px;
    height: 40px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 50%;

    color: white;

    background:
        linear-gradient(
            135deg,
            #a548e8,
            #6128a8
        );

    font-size: 14px;

    font-weight: bold;
}


/* =====================================================
   PAGE BANNER
===================================================== */

.page-banner {
    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 22px;

    padding: 24px;

    border-radius: 20px;

    color: white;

    background:
        linear-gradient(
            135deg,
            #8c38d1,
            #6128a8
        );

    box-shadow:
        0 12px 30px
        rgba(100,40,150,0.18);
}

.page-banner span {
    font-size: 9px;

    letter-spacing: 2px;

    opacity: .8;
}

.page-banner h2 {
    margin: 7px 0;

    font-size: 24px;
}

.page-banner p {
    font-size: 11px;

    opacity: .8;
}


/* =====================================================
   ALERT
===================================================== */

.alert {
    padding: 13px 16px;

    margin-bottom: 18px;

    border-radius: 13px;

    font-size: 11px;

    font-weight: 500;
}

.success {
    color: #27794d;

    background: #e2f6ea;

    border: 1px solid #c5ead4;
}

.warning {
    color: #8a6410;

    background: #fff5d7;

    border: 1px solid #f0dda0;
}

.error {
    color: #b43851;

    background: #fde7eb;

    border: 1px solid #f4cbd4;
}


/* =====================================================
   CONTENT GRID
===================================================== */

.content-grid {
    display: grid;

    grid-template-columns:
        340px
        1fr;

    gap: 20px;
}


/* =====================================================
   CARD
===================================================== */

.card {
    padding: 23px;

    border:
        1px solid #eee8f3;

    border-radius: 20px;

    background: white;

    box-shadow:
        0 5px 20px
        rgba(50,20,70,0.03);
}

.card h3 {
    margin-bottom: 7px;

    color: #35273d;

    font-size: 17px;
}

.card-description {
    margin-bottom: 20px;

    color: #9a919f;

    font-size: 10px;

    line-height: 1.5;
}


/* =====================================================
   FORM
===================================================== */

.form-group {
    margin-bottom: 14px;
}

.form-group label {
    display: block;

    margin-bottom: 6px;

    color: #55485b;

    font-size: 10px;

    font-weight: bold;
}

.form-group input {
    width: 100%;

    padding: 11px 12px;

    border:
        1px solid #eee8f3;

    border-radius: 11px;

    outline: none;

    color: #493651;

    background: #faf8fc;

    font-size: 11px;

    transition: .2s;
}

.form-group input:focus {
    border-color: #b66de0;

    background: white;

    box-shadow:
        0 0 0 3px
        rgba(139,56,210,0.10);
}


/* =====================================================
   BUTTON
===================================================== */

.btn {
    width: 100%;

    padding: 12px 17px;

    border: none;

    border-radius: 11px;

    color: white;

    background:
        linear-gradient(
            90deg,
            #8c38d1,
            #a64ce2
        );

    font-size: 10px;

    font-weight: bold;

    cursor: pointer;

    transition: .2s;
}

.btn:hover {
    transform: translateY(-2px);

    box-shadow:
        0 9px 20px
        rgba(126,45,183,0.25);
}


/* =====================================================
   TABLE
===================================================== */

.table-card {
    overflow: hidden;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;

    border-collapse: collapse;
}

thead {
    background: #faf7fc;
}

th {
    padding: 13px 10px;

    color: #8e7d97;

    font-size: 9px;

    text-align: left;

    letter-spacing: .5px;
}

td {
    padding: 13px 10px;

    border-top:
        1px solid #f0ebf3;

    color: #55485b;

    font-size: 10px;
}

.student-photo {
    width: 38px;
    height: 38px;

    object-fit: cover;

    border-radius: 50%;

    border:
        2px solid #eee2f6;
}

.no-photo {
    width: 38px;
    height: 38px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 50%;

    color: white;

    background:
        linear-gradient(
            135deg,
            #a548e8,
            #6128a8
        );

    font-size: 12px;

    font-weight: bold;
}

.qr {
    width: 55px;
    height: 55px;
}

.badge {
    display: inline-block;

    padding: 5px 8px;

    border-radius: 8px;

    color: #7830b5;

    background: #f0ddfa;

    font-size: 8px;
}

.delete-btn {
    display: inline-block;

    padding: 7px 10px;

    border-radius: 8px;

    color: #b43851;

    background: #fde7eb;

    text-decoration: none;

    font-size: 9px;

    font-weight: bold;
}

.delete-btn:hover {
    background: #f8d4dc;
}


/* =====================================================
   CAMERA
===================================================== */

.camera-box {
    margin-bottom: 14px;

    padding: 12px;

    border-radius: 13px;

    background: #faf8fc;

    border:
        1px solid #eee8f3;
}

.camera-box video {
    width: 100%;

    display: block;

    border-radius: 10px;

    background: #241034;
}

.camera-buttons {
    display: flex;

    gap: 8px;

    margin-top: 8px;
}

.camera-buttons button {
    flex: 1;

    padding: 8px;

    border: none;

    border-radius: 8px;

    color: white;

    background: #7830b5;

    cursor: pointer;

    font-size: 9px;
}


/* =====================================================
   FOOTER
===================================================== */

footer {
    display: flex;

    justify-content: space-between;

    margin-top: 25px;

    padding-top: 18px;

    border-top:
        1px solid #eee8f2;

    color: #9b929f;

    font-size: 9px;
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1050px) {

    .content-grid {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 850px) {

    .student-page {
        width: 96%;
    }

    .sidebar {
        width: 210px;
    }

    .main {
        padding: 28px;
    }

}

@media (max-width: 700px) {

    body {
        background: #f5eef9;
    }

    .student-page {
        width: 100%;

        min-height: 100vh;

        margin: 0;

        border-radius: 0;
    }

    .sidebar {
        width: 70px;

        min-height: 100vh;

        padding: 25px 10px;
    }

    .logo {
        justify-content: center;
    }

    .logo-text,
    .menu-title,
    .sidebar nav a:not(.active),
    .mini-card > div:last-child {
        display: none;
    }

    .sidebar nav a {
        justify-content: center;
    }

    .mini-card {
        padding: 8px;

        justify-content: center;
    }

    .main {
        padding: 22px 15px;
    }

    .topbar h1 {
        font-size: 19px;
    }

    .page-banner h2 {
        font-size: 19px;
    }

    footer {
        flex-direction: column;

        gap: 8px;
    }
}

@media (max-width: 480px) {

    .sidebar {
        width: 58px;

        padding-left: 7px;

        padding-right: 7px;
    }

    .logo-icon {
        width: 40px;
        height: 40px;

        font-size: 18px;
    }

    .main {
        padding: 18px 12px;
    }

}

</style>

</head>

<body>

<div class="student-page">


<!-- =====================================================
     SIDEBAR
     SAME AS SETTINGS
===================================================== -->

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


    <nav>

        <a href="dashboard.php">
            <span>⌂</span>
            Dashboard
        </a>

        <a href="students.php" class="active">
            <span>♟</span>
            Students
        </a>

        <a href="attendance.php">
            <span>▣</span>
            Attendance
        </a>

        <a href="reports.php">
            <span>▤</span>
            Reports
        </a>

        <a href="schedule.php">
            <span>◷</span>
            Schedule
        </a>

        <a href="settings.php">
            <span>⚙</span>
            Settings
        </a>

    </nav>


    <!-- SYSTEM STATUS -->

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


<!-- TOP BAR -->

<header class="topbar">

    <div>

        <p class="small-title">
            STUDENT ATTENDANCE SYSTEM
        </p>

        <h1>
            Student Management
        </h1>

    </div>


    <div class="profile-avatar">

        <?php

        echo htmlspecialchars(
            strtoupper(
                substr(
                    $username,
                    0,
                    1
                )
            )
        );

        ?>

    </div>

</header>


<!-- PAGE BANNER -->

<section class="page-banner">

    <div>

        <span>
            BSIT 3A HAMILTON
        </span>

        <h2>
            Manage Students
        </h2>

        <p>
            Add, view, and manage student information
            and attendance QR codes.
        </p>

    </div>

</section>


<!-- ALERTS -->

<?php if ($message !== ""): ?>

<div class="alert success">
    ✓
    <?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>


<?php if ($warning !== ""): ?>

<div class="alert warning">
    ⚠
    <?= htmlspecialchars($warning) ?>
</div>

<?php endif; ?>


<?php if ($error !== ""): ?>

<div class="alert error">
    ⚠
    <?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>


<!-- CONTENT -->

<div class="content-grid">


<!-- =====================================================
     ADD STUDENT
===================================================== -->

<section class="card">

    <h3>
        Add Student
    </h3>

    <p class="card-description">
        Register a new student and create an
        attendance QR code.
    </p>


    <form
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="add_student"
            value="1"
        >


        <div class="form-group">

            <label>
                Student ID
            </label>

            <input
                type="text"
                name="student_id"
                placeholder="Enter student ID"
                required
            >

        </div>


        <div class="form-group">

            <label>
                Full Name
            </label>

            <input
                type="text"
                name="full_name"
                placeholder="Enter full name"
                required
            >

        </div>


        <div class="form-group">

            <label>
                Section
            </label>

            <input
                type="text"
                name="section"
                value="BSIT 3A HAMILTON"
                placeholder="Section"
            >

        </div>


        <div class="form-group">

            <label>
                Email Address
            </label>

            <input
                type="email"
                name="email"
                placeholder="student@email.com"
                required
            >

        </div>


        <div class="form-group">

            <label>
                RFID UID
            </label>

            <input
                type="text"
                name="rfid_uid"
                placeholder="Optional RFID UID"
            >

        </div>


        <div class="form-group">

            <label>
                Student Photo
            </label>

            <input
                type="file"
                name="photo"
                accept="image/png,image/jpeg"
            >

        </div>


        <div class="camera-box">

            <video
                id="camera"
                autoplay
                playsinline
            ></video>

            <canvas
                id="canvas"
                style="display:none;"
            ></canvas>

            <input
                type="hidden"
                name="photo_data"
                id="photo_data"
            >

            <div class="camera-buttons">

                <button
                    type="button"
                    onclick="startCamera()"
                >
                    Start Camera
                </button>

                <button
                    type="button"
                    onclick="capturePhoto()"
                >
                    Capture
                </button>

            </div>

        </div>


        <button
            type="submit"
            class="btn"
        >
            + Add Student
        </button>

    </form>

</section>


<!-- =====================================================
     STUDENT TABLE
===================================================== -->

<section class="card table-card">

    <h3>
        Student List
    </h3>

    <p class="card-description">
        Total registered students:
        <strong>
            <?= $totalStudents ?>
        </strong>
    </p>


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>
                        PHOTO
                    </th>

                    <th>
                        STUDENT ID
                    </th>

                    <th>
                        NAME
                    </th>

                    <th>
                        SECTION
                    </th>

                    <th>
                        EMAIL
                    </th>

                    <th>
                        RFID
                    </th>

                    <th>
                        QR
                    </th>

                    <th>
                        ACTION
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($student = $result->fetch_assoc()): ?>

                <tr>

                    <!-- PHOTO -->

                    <td>

                        <?php if (!empty($student["photo"])): ?>

                            <img
                                class="student-photo"
                                src="uploads/<?= htmlspecialchars(
                                    basename($student["photo"])
                                ) ?>"
                                alt="Student"
                            >

                        <?php else: ?>

                            <div class="no-photo">
                                <?= htmlspecialchars(
                                    strtoupper(
                                        substr(
                                            $student["full_name"],
                                            0,
                                            1
                                        )
                                    )
                                ) ?>
                            </div>

                        <?php endif; ?>

                    </td>


                    <!-- ID -->

                    <td>

                        <strong>
                            <?= htmlspecialchars(
                                $student["student_id"]
                            ) ?>
                        </strong>

                    </td>


                    <!-- NAME -->

                    <td>
                        <?= htmlspecialchars(
                            $student["full_name"]
                        ) ?>
                    </td>


                    <!-- SECTION -->

                    <td>

                        <span class="badge">
                            <?= htmlspecialchars(
                                $student["section"]
                            ) ?>
                        </span>

                    </td>


                    <!-- EMAIL -->

                    <td>
                        <?= htmlspecialchars(
                            $student["email"]
                        ) ?>
                    </td>


                    <!-- RFID -->

                    <td>
                        <?= !empty($student["rfid_uid"])
                            ? htmlspecialchars($student["rfid_uid"])
                            : "—"
                        ?>
                    </td>


                    <!-- QR -->

                    <td>

                        <?php

                        $studentQR =
                            $student["qr_code"]
                            ?? $student["student_id"];

                        ?>

                        <img
                            class="qr"
                            src="<?= htmlspecialchars(
                                qrUrl($studentQR, 120)
                            ) ?>"
                            alt="QR Code"
                        >

                    </td>


                    <!-- DELETE -->

                    <td>

                        <a
                            href="students.php?delete=<?= intval(
                                $student["id"]
                            ) ?>"
                            class="delete-btn"
                            onclick="return confirm(
                                'Are you sure you want to delete this student?'
                            );"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="8"
                        style="
                            text-align:center;
                            padding:35px;
                            color:#9a919f;
                        "
                    >
                        No students registered yet.
                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


</div>


<!-- FOOTER -->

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


<script>

/* =====================================================
   CAMERA
===================================================== */

let cameraStream = null;

async function startCamera() {

    const video =
        document.getElementById("camera");

    try {

        cameraStream =
            await navigator.mediaDevices.getUserMedia({
                video: true,
                audio: false
            });

        video.srcObject =
            cameraStream;

    } catch (error) {

        alert(
            "Unable to access camera. Please allow camera permission."
        );
    }
}


/* =====================================================
   CAPTURE PHOTO
===================================================== */

function capturePhoto() {

    const video =
        document.getElementById("camera");

    const canvas =
        document.getElementById("canvas");

    const photoData =
        document.getElementById("photo_data");

    if (
        !video.videoWidth ||
        !video.videoHeight
    ) {

        alert(
            "Please start the camera first."
        );

        return;
    }

    canvas.width =
        video.videoWidth;

    canvas.height =
        video.videoHeight;

    const context =
        canvas.getContext("2d");

    context.drawImage(
        video,
        0,
        0,
        canvas.width,
        canvas.height
    );

    photoData.value =
        canvas.toDataURL(
            "image/jpeg",
            0.85
        );

    alert(
        "Photo captured successfully."
    );
}


/* =====================================================
   STOP CAMERA WHEN LEAVING
===================================================== */

window.addEventListener(
    "beforeunload",
    function () {

        if (cameraStream) {

            cameraStream
                .getTracks()
                .forEach(
                    track => track.stop()
                );
        }

    }
);

</script>

</body>

</html>