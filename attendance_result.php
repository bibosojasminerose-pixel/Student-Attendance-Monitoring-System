<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/db.php";

$userRole = $_SESSION['role'] ?? 'Instructor';
$username = $_SESSION['username'] ?? 'User';

$attendance_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($attendance_id <= 0) {
    header("Location: record_attendance.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| GET ATTENDANCE RECORD
|--------------------------------------------------------------------------
| This query uses LEFT JOIN so the page will still work even if some
| student information is missing.
*/

$sql = "
    SELECT
        a.id,
        a.student_id AS attendance_student_id,
        a.attendance_date,
        a.status,
        a.created_at,

        s.id AS student_db_id,
        s.student_id,
        s.full_name,
        s.section,
        s.email,
        s.photo,
        s.rfid_uid

    FROM attendance a

    LEFT JOIN students s
        ON a.student_id = s.id

    WHERE a.id = ?

    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die(
        "Database query error: " .
        htmlspecialchars($conn->error)
    );
}

$stmt->bind_param("i", $attendance_id);
$stmt->execute();

$result = $stmt->get_result();
$attendance = $result->fetch_assoc();

$stmt->close();

if (!$attendance) {
    header("Location: record_attendance.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| STUDENT INFORMATION
|--------------------------------------------------------------------------
*/

$studentId = $attendance['student_id'] ?? '-';
$fullName = $attendance['full_name'] ?? 'Unknown Student';
$section = $attendance['section'] ?? 'BSIT 3A HAMILTON';
$email = $attendance['email'] ?? '-';
$status = $attendance['status'] ?? 'Present';
$rfid = $attendance['rfid_uid'] ?? '-';

$recordedAt = $attendance['created_at'] ?? '';

if (!empty($recordedAt)) {
    $recordedAtDisplay = date(
        "F d, Y • h:i A",
        strtotime($recordedAt)
    );
} else {
    $recordedAtDisplay = date("F d, Y • h:i A");
}


/*
|--------------------------------------------------------------------------
| STUDENT PHOTO
|--------------------------------------------------------------------------
*/

$photoUrl = "";

if (!empty($attendance['photo'])) {

    $photo = trim($attendance['photo']);

    if (
        str_starts_with($photo, "http://") ||
        str_starts_with($photo, "https://") ||
        str_starts_with($photo, "/")
    ) {
        $photoUrl = $photo;
    } else {
        $photoUrl = $photo;
    }
}


/*
|--------------------------------------------------------------------------
| STATUS
|--------------------------------------------------------------------------
*/

$statusLower = strtolower(trim($status));

$isPresent = in_array(
    $statusLower,
    ['present', 'late', 'on time'],
    true
);

$statusClass = $isPresent ? 'present' : 'absent';

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Attendance Result | BSIT 3A HAMILTON</title>

    <link
        rel="stylesheet"
        href="attendance_result.css"
    >

</head>

<body>

<div class="result-page">

    <!-- TOP HEADER -->
    <header class="result-header">

        <div class="brand">

            <div class="brand-icon">
                H
            </div>

            <div class="brand-text">

                <strong>
                    BSIT 3A
                </strong>

                <span>
                    HAMILTON
                </span>

            </div>

        </div>

        <div class="header-user">

            <div class="user-avatar">
                <?= htmlspecialchars(
                    strtoupper(
                        substr($username, 0, 1)
                    )
                ) ?>
            </div>

            <div class="user-info">

                <strong>
                    <?= htmlspecialchars($username) ?>
                </strong>

                <small>
                    <?= htmlspecialchars(
                        ucfirst($userRole)
                    ) ?>
                </small>

            </div>

        </div>

    </header>


    <!-- MAIN -->
    <main class="result-container">

        <div class="result-label">
            ATTENDANCE RECORD
        </div>

        <h1>
            Attendance <span>Result</span>
        </h1>

        <p class="subtitle">
            Student attendance information has been recorded successfully.
        </p>


        <!-- RESULT CARD -->
        <section class="attendance-result-card">

            <div class="success-header">

                <div class="success-icon">
                    ✓
                </div>

                <div>

                    <h2>
                        Already Recorded
                    </h2>

                    <p>
                        This student's attendance has already been recorded today.
                    </p>

                </div>

            </div>


            <!-- STUDENT PROFILE -->
            <div class="student-profile">

                <div class="photo-area">

                    <?php if (!empty($photoUrl)): ?>

                        <img
                            src="<?= htmlspecialchars($photoUrl) ?>"
                            alt="Student Photo"
                            class="student-photo"
                            onerror="this.style.display='none'; document.getElementById('photoFallback').style.display='flex';"
                        >

                        <div
                            id="photoFallback"
                            class="photo-fallback"
                            style="display:none;"
                        >
                            <?= htmlspecialchars(
                                strtoupper(
                                    substr($fullName, 0, 1)
                                )
                            ) ?>
                        </div>

                    <?php else: ?>

                        <div class="photo-fallback">
                            <?= htmlspecialchars(
                                strtoupper(
                                    substr($fullName, 0, 1)
                                )
                            ) ?>
                        </div>

                    <?php endif; ?>

                </div>


                <div class="student-main-info">

                    <h3>
                        <?= htmlspecialchars($fullName) ?>
                    </h3>

                    <span class="student-id">
                        <?= htmlspecialchars($studentId) ?>
                    </span>

                    <span class="section-badge">
                        <?= htmlspecialchars($section) ?>
                    </span>

                </div>

            </div>


            <!-- DETAILS -->
            <div class="details-grid">

                <div class="detail-item">

                    <span>
                        Student ID
                    </span>

                    <strong>
                        <?= htmlspecialchars($studentId) ?>
                    </strong>

                </div>


                <div class="detail-item">

                    <span>
                        Full Name
                    </span>

                    <strong>
                        <?= htmlspecialchars($fullName) ?>
                    </strong>

                </div>


                <div class="detail-item">

                    <span>
                        Section
                    </span>

                    <strong>
                        <?= htmlspecialchars($section) ?>
                    </strong>

                </div>


                <div class="detail-item">

                    <span>
                        Email
                    </span>

                    <strong>
                        <?= htmlspecialchars($email) ?>
                    </strong>

                </div>


                <div class="detail-item">

                    <span>
                        Attendance Status
                    </span>

                    <strong class="<?= $statusClass ?>">
                        <?= htmlspecialchars(
                            strtoupper($status)
                        ) ?>
                    </strong>

                </div>


                <div class="detail-item">

                    <span>
                        Recorded At
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $recordedAtDisplay
                        ) ?>
                    </strong>

                </div>


                <?php if ($rfid !== '-'): ?>

                <div class="detail-item">

                    <span>
                        RFID UID
                    </span>

                    <strong>
                        <?= htmlspecialchars($rfid) ?>
                    </strong>

                </div>

                <?php endif; ?>

            </div>


            <!-- ACTIONS -->
            <div class="result-actions">

                <a
                    href="record_attendance.php"
                    class="btn btn-primary"
                >
                    ← Back to Attendance
                </a>

                <a
                    href="reports.php"
                    class="btn btn-secondary"
                >
                    View Reports
                </a>

            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer>

        <span>
            © 2026 BSIT 3A Hamilton
        </span>

        <span>
            Student Attendance Monitoring System
        </span>

    </footer>

</div>

</body>
</html>