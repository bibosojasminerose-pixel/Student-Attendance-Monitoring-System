<?php
// =====================================================
// H.A.M.S.
// BSIT 3A ATTENDANCE SYSTEM
// STUDENT QR CODE
// File: send_qr.php
// =====================================================

session_start();

// =====================================================
// LOAD CONFIG
// =====================================================

require_once __DIR__ . '/config.php';

// =====================================================
// CHECK DATABASE CONNECTION
// =====================================================

// Support common connection variable names
if (isset($conn) && $conn instanceof mysqli) {

    $db = $conn;

} elseif (isset($mysqli) && $mysqli instanceof mysqli) {

    $db = $mysqli;

} else {

    die("
        <h2>Database Connection Error</h2>
        <p>
            Your config.php does not provide a MySQLi connection
            using <b>\$conn</b> or <b>\$mysqli</b>.
        </p>
    ");
}

// =====================================================
// QR API
// =====================================================

define(
    'QR_API_URL',
    'https://api.qrserver.com/v1/create-qr-code/'
);

// =====================================================
// GET STUDENT ID
// =====================================================

$student_id = $_GET['id'] ?? '';

$student_id = trim($student_id);

if ($student_id === '') {

    die("
        <h2>Student ID Missing</h2>
        <p>No student ID was provided.</p>
    ");
}

// =====================================================
// GET STUDENT
// =====================================================

$stmt = $db->prepare("
    SELECT *
    FROM students
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {

    die(
        "Database query error: " .
        htmlspecialchars($db->error)
    );
}

$stmt->bind_param(
    "i",
    $student_id
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    die("
        <h2>Student Not Found</h2>
        <p>
            No student was found with ID:
            <strong>" .
            htmlspecialchars($student_id) .
            "</strong>
        </p>
    ");
}

$student = $result->fetch_assoc();

$stmt->close();

// =====================================================
// STUDENT INFORMATION
// =====================================================

$database_id = $student['id'] ?? '';

$student_number =
    $student['student_id']
    ?? $student['student_number']
    ?? $database_id;

$first_name =
    $student['first_name']
    ?? '';

$middle_name =
    $student['middle_name']
    ?? '';

$last_name =
    $student['last_name']
    ?? '';

$full_name = trim(
    $first_name . ' ' .
    $middle_name . ' ' .
    $last_name
);

// =====================================================
// QR CODE
// =====================================================

$qr_data = $student_number;

$qr_url =
    QR_API_URL .
    '?size=300x300' .
    '&margin=10' .
    '&data=' .
    urlencode($qr_data);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Student QR Code</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 20px;

    background:
        linear-gradient(
            135deg,
            #eef2ff,
            #f8fafc
        );
}

.container {

    width: 100%;

    max-width: 500px;

    background: #ffffff;

    border-radius: 20px;

    padding: 30px;

    text-align: center;

    box-shadow:
        0 15px 40px
        rgba(0, 0, 0, 0.10);
}

.header h1 {

    font-size: 26px;

    color: #1e293b;

    margin-bottom: 8px;
}

.header p {

    color: #64748b;

    font-size: 14px;

    margin-bottom: 25px;
}

.student-info {

    background: #f8fafc;

    border-radius: 12px;

    padding: 18px;

    margin-bottom: 25px;
}

.student-info h2 {

    font-size: 20px;

    color: #0f172a;

    margin-bottom: 8px;
}

.student-info p {

    color: #64748b;

    font-size: 14px;
}

.qr-box {

    display: inline-block;

    padding: 20px;

    background: #ffffff;

    border: 2px solid #e2e8f0;

    border-radius: 16px;

    margin-bottom: 15px;
}

.qr-box img {

    display: block;

    width: 300px;

    max-width: 100%;

    height: auto;
}

.student-id {

    font-size: 16px;

    font-weight: bold;

    color: #334155;

    margin-bottom: 20px;
}

.buttons {

    display: flex;

    justify-content: center;

    gap: 10px;

    flex-wrap: wrap;
}

.btn {

    border: none;

    padding: 12px 20px;

    border-radius: 10px;

    font-size: 14px;

    font-weight: bold;

    text-decoration: none;

    cursor: pointer;
}

.btn-print {

    background: #2563eb;

    color: white;
}

.btn-print:hover {

    background: #1d4ed8;
}

.btn-back {

    background: #e2e8f0;

    color: #334155;
}

.btn-back:hover {

    background: #cbd5e1;
}

@media print {

    body {

        background: white;
    }

    .container {

        box-shadow: none;
    }

    .buttons {

        display: none;
    }

    .qr-box {

        border: none;
    }

}

</style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>
            Student Attendance QR
        </h1>

        <p>
            BSIT 3A Attendance System
        </p>

    </div>


    <div class="student-info">

        <h2>
            <?= htmlspecialchars($full_name) ?>
        </h2>

        <p>

            Student ID:

            <strong>
                <?= htmlspecialchars($student_number) ?>
            </strong>

        </p>

    </div>


    <div class="qr-box">

        <img
            src="<?= htmlspecialchars($qr_url) ?>"
            alt="Student QR Code"
        >

    </div>


    <div class="student-id">

        <?= htmlspecialchars($student_number) ?>

    </div>


    <div class="buttons">

        <button
            type="button"
            class="btn btn-print"
            onclick="window.print()"
        >
            🖨 Print QR Code
        </button>


        <a
            href="students.php"
            class="btn btn-back"
        >
            ← Back to Students
        </a>

    </div>

</div>

</body>

</html>