<?php

// =====================================================
// H.A.M.S.
// BSIT 3A Hamilton Attendance System
// host_qr.php
// Instructor generates attendance QR
// =====================================================

session_start();


// =====================================================
// CHECK LOGIN
// =====================================================

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}


// =====================================================
// DATABASE
// =====================================================

require_once __DIR__ . '/db.php';


// =====================================================
// TIMEZONE
// =====================================================

date_default_timezone_set('Asia/Manila');


// =====================================================
// GENERATE SESSION TOKEN
// =====================================================

$token = bin2hex(random_bytes(16));


// =====================================================
// GET CURRENT DIRECTORY
// =====================================================

$scriptDirectory =
    rtrim(
        dirname($_SERVER['SCRIPT_NAME']),
        '/'
    );


// =====================================================
// BUILD STUDENT SCAN URL
// =====================================================

$protocol =
    (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    )
    ? 'https'
    : 'http';

$host =
    $_SERVER['HTTP_HOST'] ?? 'localhost';

$scanUrl =
    $protocol .
    '://' .
    $host .
    $scriptDirectory .
    '/student_scan.php?session=' .
    urlencode($token);


// =====================================================
// SAVE ATTENDANCE SESSION
// =====================================================

/*
 * This assumes an attendance_sessions table exists.
 *
 * If your database does not have it yet, use the SQL
 * provided below this file.
 */

$instructorId =
    isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : 0;

$expiresAt =
    date(
        'Y-m-d H:i:s',
        strtotime('+30 minutes')
    );


// =====================================================
// INSERT SESSION
// =====================================================

$stmt = $conn->prepare("
    INSERT INTO attendance_sessions
    (
        session_token,
        instructor_id,
        section,
        created_at,
        expires_at,
        status
    )
    VALUES
    (?, ?, ?, NOW(), ?, 'active')
");

if ($stmt) {

    $section =
        'BSIT 3A Hamilton';

    $stmt->bind_param(
        'siss',
        $token,
        $instructorId,
        $section,
        $expiresAt
    );

    $stmt->execute();

    $stmt->close();
}


// =====================================================
// QR SERVER URL
// =====================================================

$qrImageUrl =
    'https://api.qrserver.com/v1/create-qr-code/?' .
    'size=400x400&data=' .
    rawurlencode($scanUrl);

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
    BSIT 3A Hamilton - Attendance QR
</title>


<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;

    min-height: 100vh;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background:
        linear-gradient(
            135deg,
            #f7f1e8,
            #ead8c0
        );

    display: flex;
    justify-content: center;
    align-items: center;
}


.container {
    width: 100%;
    max-width: 550px;

    background: #ffffff;

    border-radius: 24px;

    padding: 30px;

    text-align: center;

    box-shadow:
        0 15px 45px
        rgba(0, 0, 0, 0.12);
}


.logo {
    width: 70px;
    height: 70px;

    margin: 0 auto 15px;

    border-radius: 50%;

    background: #6f1d1b;

    color: #ffffff;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 22px;

    font-weight: bold;
}


h1 {
    margin: 0;

    color: #6f1d1b;

    font-size: 26px;
}


.subtitle {
    margin-top: 8px;

    color: #777;

    font-size: 15px;
}


.qr-box {
    margin: 25px auto;

    padding: 20px;

    width: fit-content;

    background: #ffffff;

    border-radius: 18px;

    box-shadow:
        0 5px 20px
        rgba(0, 0, 0, 0.10);
}


.qr-box img {
    display: block;

    width: 400px;

    max-width: 75vw;

    height: auto;
}


.session {
    margin: 20px 0;

    padding: 15px;

    background: #f7f1e8;

    border-radius: 12px;

    word-break: break-all;
}


.session strong {
    color: #6f1d1b;
}


.instructions {
    color: #555;

    line-height: 1.6;
}


.status {
    display: inline-block;

    padding: 8px 16px;

    border-radius: 50px;

    background: #e8f5e9;

    color: #2e7d32;

    font-weight: bold;

    margin-bottom: 15px;
}


.buttons {
    display: flex;

    gap: 10px;

    justify-content: center;

    flex-wrap: wrap;

    margin-top: 25px;
}


button,
.back-btn {
    border: none;

    padding: 12px 20px;

    border-radius: 10px;

    cursor: pointer;

    font-size: 14px;

    text-decoration: none;
}


.print-btn {
    background: #6f1d1b;

    color: white;
}


.back-btn {
    background: #eee;

    color: #333;
}


.print-btn:hover {
    opacity: 0.9;
}


.back-btn:hover {
    background: #ddd;
}


@media print {

    body {
        background: white;
    }

    .container {
        box-shadow: none;
    }

    .buttons,
    .session,
    .instructions {
        display: none;
    }

}

</style>

</head>


<body>


<div class="container">


    <div class="logo">
        QR
    </div>


    <h1>
        BSIT 3A HAMILTON
    </h1>


    <p class="subtitle">
        Student Attendance Monitoring System
    </p>


    <div class="status">
        ● Attendance Session Active
    </div>


    <h3>
        Students Scan This QR Code
    </h3>


    <div class="qr-box">

        <img
            src="<?php
                echo htmlspecialchars(
                    $qrImageUrl,
                    ENT_QUOTES,
                    'UTF-8'
                );
            ?>"
            alt="Attendance QR Code"
        >

    </div>


    <p class="instructions">

        Students should scan this QR code
        using their phone to mark attendance.

    </p>


    <div class="session">

        <strong>
            Session Token
        </strong>

        <br><br>

        <?php
        echo htmlspecialchars(
            $token,
            ENT_QUOTES,
            'UTF-8'
        );
        ?>

    </div>


    <div class="buttons">

        <button
            class="print-btn"
            onclick="window.print()"
        >
            🖨 Print QR
        </button>


        <a
            href="attendance.php"
            class="back-btn"
        >
            ← Back
        </a>

    </div>


</div>


</body>

</html>