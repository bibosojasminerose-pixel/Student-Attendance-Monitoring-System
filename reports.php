<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";

date_default_timezone_set("Asia/Manila");

/* =========================================================
   HELPERS
========================================================= */

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function getInitials($name)
{
    $name = trim($name);

    if ($name === '') {
        return 'U';
    }

    $parts = preg_split('/\s+/', $name);

    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 1));
    }

    return strtoupper(
        substr($parts[0], 0, 1) .
        substr($parts[count($parts) - 1], 0, 1)
    );
}

/* =========================================================
   CHECK STUDENT PROFILE COLUMN
   Prevents errors if profile_picture does not exist.
========================================================= */

$profileColumn = null;

$possibleProfileColumns = [
    'profile_picture',
    'profile_image',
    'photo',
    'image',
    'student_photo',
    'picture'
];

foreach ($possibleProfileColumns as $column) {

    $safeColumn = $conn->real_escape_string($column);

    $checkColumn = $conn->query("
        SHOW COLUMNS FROM students LIKE '{$safeColumn}'
    ");

    if ($checkColumn && $checkColumn->num_rows > 0) {
        $profileColumn = $column;
        break;
    }
}

/* =========================================================
   PROFILE SQL
========================================================= */

if ($profileColumn !== null) {
    $profileSQL = "s.`" . $profileColumn . "` AS profile_image";
} else {
    $profileSQL = "NULL AS profile_image";
}

/* =========================================================
   ATTENDANCE RECORDS
========================================================= */

$today = date('Y-m-d');

$sql = "
    SELECT
        s.id AS student_db_id,
        s.student_id,
        s.full_name,
        s.section,
        {$profileSQL},
        COALESCE(a.status, 'Absent') AS status,
        a.created_at

    FROM students s

    LEFT JOIN (

        SELECT
            t.student_id,
            t.status,
            t.created_at

        FROM attendance t

        INNER JOIN (

            SELECT
                student_id,
                MAX(id) AS max_id

            FROM attendance

            WHERE attendance_date = ?

            GROUP BY student_id

        ) latest

        ON latest.student_id = t.student_id
        AND latest.max_id = t.id

    ) a

    ON a.student_id = s.id

    ORDER BY s.full_name ASC
";

$stmt = $conn->prepare($sql);

$result = null;

if ($stmt) {

    $stmt->bind_param('s', $today);

    if ($stmt->execute()) {
        $result = $stmt->get_result();
    }

    $stmt->close();
}

/* =========================================================
   DISPLAYED RECORD COUNT
========================================================= */

$displayedRecords = $result ? $result->num_rows : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attendance Reports</title>

    <link rel="stylesheet" href="reports.css">

</head>

<body>

<div class="dashboard-page">

    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <aside class="sidebar">

        <div class="logo">

            <div class="logo-icon">
                ✓
            </div>

            <div class="logo-text">

                <strong>BSIT 3A</strong>

                <span>HAMILTON</span>

            </div>

        </div>


        <div class="menu-title">
            MAIN MENU
        </div>

        <?php include 'sidebar_nav.php'; ?>


        <!-- USER -->

        <div class="sidebar-user">

            <div class="user-avatar">

                <?php

                echo h(
                    strtoupper(
                        substr(
                            $_SESSION["username"] ?? "U",
                            0,
                            1
                        )
                    )
                );

                ?>

            </div>

            <div class="user-details">

                <strong>

                    <?php

                    echo h(
                        $_SESSION["username"] ?? "User"
                    );

                    ?>

                </strong>

                <small>

                    <?php

                    echo h(
                        $_SESSION["role"] ?? "User"
                    );

                    ?>

                </small>

            </div>

        </div>


        <!-- LOGOUT -->

        <a href="logout.php" class="logout">

            <span>↪</span>

            Logout

        </a>

    </aside>


    <!-- =====================================================
         MAIN
    ====================================================== -->

    <main class="main">


        <!-- TOPBAR -->

        <div class="topbar">

            <div>

                <div class="small-title">
                    BSIT 3A HAMILTON
                </div>

                <h1>
                    Attendance <span>Reports</span>
                </h1>

            </div>


            <div class="top-profile">

                <div class="notification">
                    🔔
                </div>

                <div class="profile-avatar">

                    <?php

                    echo h(
                        strtoupper(
                            substr(
                                $_SESSION["username"] ?? "U",
                                0,
                                1
                            )
                        )
                    );

                    ?>

                </div>

            </div>

        </div>


        <!-- =================================================
             BANNER
        ================================================== -->

        <div class="welcome-banner">

            <div>

                <span class="banner-badge">
                    ATTENDANCE MONITORING SYSTEM
                </span>

                <h2>
                    Attendance Reports
                </h2>

                <p>
                    View and monitor attendance records
                    of BSIT 3A Hamilton students.
                </p>

            </div>

            <div class="banner-icon">
                📊
            </div>

        </div>


        <!-- =================================================
             RECORDS
        ================================================== -->

        <div class="content-card attendance-records">


            <div class="card-heading">

                <div>

                    <h2>
                        Attendance Records
                    </h2>

                    <p>
                        Student attendance monitoring records
                    </p>

                </div>

                <div class="header-icon">
                    📊
                </div>

            </div>


            <!-- TABLE -->

            <div class="table-container">

                <table>

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Student</th>

                            <th>Student ID</th>

                            <th>Section</th>

                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if ($result && $result->num_rows > 0): ?>


                        <?php $number = 1; ?>


                        <?php while ($row = $result->fetch_assoc()): ?>


                            <?php

                            /* =================================================
                               STUDENT INFORMATION
                            ================================================= */

                            $studentName =
                                trim(
                                    $row['full_name'] ?? ''
                                );

                            if ($studentName === '') {
                                $studentName = 'Unknown Student';
                            }

                            $initials =
                                getInitials($studentName);


                            /* =================================================
                               ATTENDANCE STATUS
                            ================================================= */

                            $status =
                                strtolower(
                                    trim(
                                        $row['status'] ?? 'absent'
                                    )
                                );

                            /*
                             * FIX:
                             * Define $isPresent before using it.
                             */

                            $isPresent = ($status === 'present');


                            $isLate = ($status === 'late');

                            $isAbsent = (
                                $status === 'absent' ||
                                $status === ''
                            );


                            /* =================================================
                               PROFILE IMAGE
                            ================================================= */

                            $profileImage =
                                trim(
                                    $row['profile_image'] ?? ''
                                );

                            ?>


                            <tr>


                                <!-- NUMBER -->

                                <td>

                                    <span class="row-number">

                                        <?php

                                        echo $number++;

                                        ?>

                                    </span>

                                </td>


                                <!-- STUDENT PROFILE -->

                                <td>

                                    <div
                                        class="student-profile"
                                        style="
                                            display:flex;
                                            align-items:center;
                                            gap:12px;
                                        "
                                    >


                                        <?php if ($profileImage !== ''): ?>


                                            <?php

                                            /*
                                             * If database stores only filename,
                                             * assume uploads folder.
                                             */

                                            if (
                                                !preg_match(
                                                    '#^(https?:)?//#i',
                                                    $profileImage
                                                ) &&
                                                strpos(
                                                    $profileImage,
                                                    '/'
                                                ) === false
                                            ) {

                                                $profileImage =
                                                    'uploads/students/' .
                                                    $profileImage;
                                            }

                                            ?>


                                            <img
                                                src="<?php echo h($profileImage); ?>"
                                                alt="Student Profile"
                                                class="student-photo"
                                                style="
                                                    width:46px;
                                                    height:46px;
                                                    border-radius:50%;
                                                    object-fit:cover;
                                                    border:2px solid #eee;
                                                "
                                                onerror="
                                                    this.style.display='none';
                                                    this.nextElementSibling.style.display='flex';
                                                "
                                            >


                                            <div
                                                class="student-avatar"
                                                style="
                                                    display:none;
                                                    width:46px;
                                                    height:46px;
                                                    border-radius:50%;
                                                    align-items:center;
                                                    justify-content:center;
                                                    background:#6c4ab6;
                                                    color:#fff;
                                                    font-weight:700;
                                                "
                                            >

                                                <?php echo h($initials); ?>

                                            </div>


                                        <?php else: ?>


                                            <div
                                                class="student-avatar"
                                                style="
                                                    width:46px;
                                                    height:46px;
                                                    border-radius:50%;
                                                    display:flex;
                                                    align-items:center;
                                                    justify-content:center;
                                                    background:#6c4ab6;
                                                    color:#fff;
                                                    font-weight:700;
                                                "
                                            >

                                                <?php echo h($initials); ?>

                                            </div>


                                        <?php endif; ?>


                                        <div>

                                            <strong
                                                style="
                                                    display:block;
                                                "
                                            >

                                                <?php

                                                echo h($studentName);

                                                ?>

                                            </strong>


                                            <small
                                                style="
                                                    color:#777;
                                                "
                                            >

                                                Student

                                            </small>

                                        </div>

                                    </div>

                                </td>


                                <!-- STUDENT ID -->

                                <td>

                                    <strong class="student-id">

                                        <?php

                                        echo h(
                                            $row['student_id'] ?? 'N/A'
                                        );

                                        ?>

                                    </strong>

                                </td>


                                <!-- SECTION -->

                                <td>

                                    <?php

                                    echo h(
                                        $row['section'] ?? 'N/A'
                                    );

                                    ?>

                                </td>


                                <!-- STATUS -->

                                <td>


                                    <?php if ($isPresent): ?>


                                        <span class="status present">
                                            Present
                                        </span>


                                    <?php elseif ($isLate): ?>


                                        <span class="status late">
                                            Late
                                        </span>


                                    <?php else: ?>


                                        <span class="status absent">
                                            Absent
                                        </span>


                                    <?php endif; ?>


                                </td>


                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td colspan="5">

                                <div class="empty-icon">
                                    📋
                                </div>

                                <strong>
                                    No attendance records
                                </strong>

                                <p>
                                    Attendance records will appear here.
                                </p>

                            </td>

                        </tr>


                    <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </div>


        <!-- =================================================
             FOOTER
        ================================================== -->

        <footer>

            <span>
                © 2026 BSIT 3A Hamilton
            </span>

            <span>
                Student Attendance Monitoring System
            </span>

        </footer>


    </main>

</div>


</body>

</html>