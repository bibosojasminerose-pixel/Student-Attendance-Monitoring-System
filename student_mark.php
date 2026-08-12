<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('Asia/Manila');

/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "error" => "Your session has expired. Please login again."
    ]);
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require_once __DIR__ . "/db.php";


if (isset($conn) && $conn instanceof mysqli) {

    $db = $conn;

} elseif (isset($mysqli) && $mysqli instanceof mysqli) {

    $db = $mysqli;

} else {

    echo json_encode([
        "success" => false,
        "error" => "Database connection was not found."
    ]);

    exit();
}


$db->set_charset("utf8mb4");


/* =========================================================
   GET SCANNED VALUE
========================================================= */

$identifier = $_POST['student_qr'] ?? '';

$identifier = trim($identifier);


if ($identifier === '') {

    echo json_encode([
        "success" => false,
        "error" => "No Student ID or Student Scan value was received."
    ]);

    exit();
}


/* =========================================================
   FIND STUDENT
=========================================================

   Your actual scan column is:

       student_scan

   We check:

       id
       student_id
       student_scan

========================================================= */

$sql = "
    SELECT
        id,
        student_id,
        student_scan,
        first_name,
        middle_name,
        last_name
    FROM students
    WHERE
        CAST(id AS CHAR) = ?
        OR student_id = ?
        OR student_scan = ?
    LIMIT 1
";


$stmt = $db->prepare($sql);


if (!$stmt) {

    echo json_encode([
        "success" => false,
        "error" => "Database query error: " . $db->error
    ]);

    exit();
}


$stmt->bind_param(
    "sss",
    $identifier,
    $identifier,
    $identifier
);


if (!$stmt->execute()) {

    echo json_encode([
        "success" => false,
        "error" => "Unable to search student: " . $stmt->error
    ]);

    $stmt->close();

    exit();
}


$result = $stmt->get_result();


if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "error" => "Student not found. Scan value: " . $identifier
    ]);

    $stmt->close();

    exit();
}


$student = $result->fetch_assoc();

$stmt->close();


/* =========================================================
   STUDENT NAME
========================================================= */

$studentName = trim(
    ($student['first_name'] ?? '') . ' ' .
    ($student['middle_name'] ?? '') . ' ' .
    ($student['last_name'] ?? '')
);


if ($studentName === '') {

    $studentName =
        $student['student_id']
        ?? $student['id']
        ?? 'Student';
}


/* =========================================================
   DATABASE STUDENT ID
========================================================= */

$studentDatabaseId = (int)$student['id'];

$today = date("Y-m-d");

$recordedAt = date("Y-m-d H:i:s");


/* =========================================================
   CHECK TODAY'S ATTENDANCE
========================================================= */

$checkSql = "
    SELECT id
    FROM attendance
    WHERE student_id = ?
      AND attendance_date = ?
    LIMIT 1
";


$checkStmt = $db->prepare($checkSql);


if (!$checkStmt) {

    echo json_encode([
        "success" => false,
        "error" =>
            "Attendance table query error: " .
            $db->error
    ]);

    exit();
}


$checkStmt->bind_param(
    "is",
    $studentDatabaseId,
    $today
);


if (!$checkStmt->execute()) {

    echo json_encode([
        "success" => false,
        "error" =>
            "Unable to check today's attendance."
    ]);

    $checkStmt->close();

    exit();
}


$checkResult = $checkStmt->get_result();


if ($checkResult->num_rows > 0) {

    echo json_encode([
        "success" => false,
        "error" =>
            $studentName .
            " has already recorded attendance today."
    ]);

    $checkStmt->close();

    exit();
}


$checkStmt->close();


/* =========================================================
   RECORD ATTENDANCE
========================================================= */

$insertSql = "
    INSERT INTO attendance
    (
        student_id,
        attendance_date,
        recorded_at
    )
    VALUES
    (
        ?,
        ?,
        ?
    )
";


$insertStmt = $db->prepare($insertSql);


if (!$insertStmt) {

    echo json_encode([
        "success" => false,
        "error" =>
            "Unable to prepare attendance record: " .
            $db->error
    ]);

    exit();
}


$insertStmt->bind_param(
    "iss",
    $studentDatabaseId,
    $today,
    $recordedAt
);


if (!$insertStmt->execute()) {

    echo json_encode([
        "success" => false,
        "error" =>
            "Attendance could not be recorded: " .
            $insertStmt->error
    ]);

    $insertStmt->close();

    exit();
}


$insertStmt->close();


/* =========================================================
   SUCCESS RESPONSE
========================================================= */

echo json_encode([
    "success" => true,

    "student_name" =>
        $studentName,

    "student_id" =>
        $student['student_id'] ?? $student['id'],

    "student_scan" =>
        $student['student_scan'],

    "recorded_at" =>
        date(
            "h:i A",
            strtotime($recordedAt)
        ),

    "message" =>
        "Attendance recorded successfully."
]);

exit();

?>