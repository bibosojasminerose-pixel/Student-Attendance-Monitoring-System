<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";

$username = $_SESSION["username"] ?? "User";
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["student", "instructor", "dean"], true)) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set("Asia/Manila");

/* =====================================================
   FILTERS
===================================================== */

$search = trim($_GET["search"] ?? "");
$date   = trim($_GET["date"] ?? "");
$status = trim($_GET["status"] ?? "");


/* =====================================================
   CHECK OPTIONAL COLUMNS
===================================================== */

$hasCreatedAt = false;
$hasMethod    = false;

$check = $conn->query(
    "SHOW COLUMNS FROM attendance LIKE 'created_at'"
);

if ($check && $check->num_rows > 0) {
    $hasCreatedAt = true;
}

$check = $conn->query(
    "SHOW COLUMNS FROM attendance LIKE 'method'"
);

if ($check && $check->num_rows > 0) {
    $hasMethod = true;
}


/* =====================================================
   BUILD WHERE
===================================================== */

$where = [];

$params = [];
$types  = "";


/* BSIT 3A HAMILTON ONLY */

$where[] = "
    LOWER(TRIM(s.section)) IN (
        'bsit 3a',
        'bsit 3a hamilton',
        'hamilton',
        'bsit3a',
        'bsit3a hamilton'
    )
";


/* SEARCH */

if ($search !== "") {

    $where[] = "
        (
            s.student_id LIKE ?
            OR s.full_name LIKE ?
            OR s.section LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "sss";
}


/* DATE */

if ($date !== "") {

    $where[] = "a.attendance_date = ?";

    $params[] = $date;

    $types .= "s";
}


/* STATUS */

if ($status !== "") {

    $where[] = "LOWER(TRIM(a.status)) = LOWER(TRIM(?))";

    $params[] = $status;

    $types .= "s";
}


/* =====================================================
   SELECT
===================================================== */

$sql = "
    SELECT
        a.id,
        s.student_id,
        s.full_name,
        s.section,
        a.attendance_date,
        a.status
";


if ($hasCreatedAt) {

    $sql .= ",
        a.created_at
    ";

} else {

    $sql .= ",
        NULL AS created_at
    ";
}


if ($hasMethod) {

    $sql .= ",
        a.method
    ";

} else {

    $sql .= ",
        NULL AS method
    ";
}


$sql .= "
    FROM attendance a

    INNER JOIN students s
        ON a.student_id = s.id

    WHERE " . implode(" AND ", $where) . "

    ORDER BY
        a.attendance_date DESC,
        a.id DESC
";


/* =====================================================
   EXECUTE
===================================================== */

$records = [];

$stmt = $conn->prepare($sql);

if ($stmt) {

    if (!empty($params)) {

        $bind = [];

        $bind[] = $types;

        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }

        call_user_func_array(
            [$stmt, "bind_param"],
            $bind
        );
    }


    if ($stmt->execute()) {

        $result = $stmt->get_result();

        if ($result) {

            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }

        }
    }


    $stmt->close();
}


$totalRecords = count($records);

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
        Attendance List | H.A.M.S. | BSIT 3A Hamilton
    </title>


    <!-- SAME DASHBOARD CSS -->

    <link
        rel="stylesheet"
        href="dashboard.css"
    >


    <style>

        /* =================================================
           ATTENDANCE FILTER
        ================================================== */

        .attendance-filter-card {

            background: #ffffff;

            border-radius: 18px;

            padding: 24px;

            margin-bottom: 24px;

            box-shadow:
                0 8px 25px
                rgba(15, 23, 42, 0.06);

        }


        .attendance-filter-card h2 {

            margin: 0 0 6px 0;

        }


        .attendance-filter-card p {

            margin: 0 0 20px 0;

            color: #64748b;

        }


        .attendance-filter-form {

            display: grid;

            grid-template-columns:
                2fr
                1fr
                1fr
                auto
                auto;

            gap: 12px;

        }


        .attendance-filter-form input,
        .attendance-filter-form select {

            width: 100%;

            padding: 12px 14px;

            border:
                1px solid
                #dbe2ea;

            border-radius: 10px;

            background: #f8fafc;

            font-family: inherit;

            outline: none;

            box-sizing: border-box;

        }


        .attendance-filter-form input:focus,
        .attendance-filter-form select:focus {

            border-color: #6366f1;

            background: #ffffff;

        }


        .filter-button {

            border: none;

            border-radius: 10px;

            padding: 12px 20px;

            cursor: pointer;

            font-weight: 600;

            text-decoration: none;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            transition: 0.2s ease;

        }


        .filter-search {

            background: #4f46e5;

            color: #ffffff;

        }


        .filter-search:hover {

            background: #4338ca;

            transform: translateY(-1px);

        }


        .filter-clear {

            background: #eef2f7;

            color: #475569;

        }


        .filter-clear:hover {

            background: #e2e8f0;

        }


        /* =================================================
           ATTENDANCE TABLE CARD
        ================================================== */

        .attendance-table-card {

            background: #ffffff;

            border-radius: 18px;

            padding: 24px;

            box-shadow:
                0 8px 25px
                rgba(15, 23, 42, 0.06);

        }


        .attendance-table-header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            margin-bottom: 20px;

        }


        .attendance-table-header h2 {

            margin: 0;

        }


        .attendance-table-header p {

            margin: 5px 0 0;

            color: #64748b;

        }


        .record-count {

            background: #eef2ff;

            color: #4338ca;

            padding: 8px 14px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: 600;

            white-space: nowrap;

        }


        /* =================================================
           TABLE
        ================================================== */

        .attendance-table-wrapper {

            width: 100%;

            overflow-x: auto;

        }


        .attendance-table {

            width: 100%;

            border-collapse: collapse;

            min-width: 900px;

        }


        .attendance-table th {

            text-align: left;

            padding: 14px 16px;

            background: #f8fafc;

            color: #475569;

            font-size: 12px;

            text-transform: uppercase;

            letter-spacing: 0.04em;

            border-bottom:
                1px solid
                #e2e8f0;

        }


        .attendance-table td {

            padding: 16px;

            border-bottom:
                1px solid
                #eef2f7;

            color: #334155;

            font-size: 14px;

        }


        .attendance-table tbody tr {

            transition: 0.2s ease;

        }


        .attendance-table tbody tr:hover {

            background: #f8fafc;

        }


        .student-id {

            font-weight: 700;

            color: #4f46e5;

        }


        .student-name {

            font-weight: 600;

            color: #1e293b;

        }


        /* =================================================
           STATUS
        ================================================== */

        .attendance-status {

            display: inline-flex;

            align-items: center;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 700;

        }


        .attendance-status.present {

            background: #dcfce7;

            color: #15803d;

        }


        .attendance-status.absent {

            background: #fee2e2;

            color: #b91c1c;

        }


        .attendance-status.late {

            background: #ffedd5;

            color: #c2410c;

        }


        .attendance-status.other {

            background: #e0e7ff;

            color: #3730a3;

        }


        /* =================================================
           METHOD
        ================================================== */

        .attendance-method {

            display: inline-flex;

            padding: 5px 10px;

            border-radius: 8px;

            background: #f1f5f9;

            color: #475569;

            font-size: 12px;

            font-weight: 700;

        }


        .method-rfid {

            background: #ede9fe;

            color: #6d28d9;

        }


        .method-qr {

            background: #dbeafe;

            color: #1d4ed8;

        }


        .method-manual {

            background: #fef3c7;

            color: #92400e;

        }


        /* =================================================
           EMPTY
        ================================================== */

        .attendance-empty {

            text-align: center;

            padding: 60px 20px;

            color: #64748b;

        }


        .attendance-empty-icon {

            font-size: 42px;

            margin-bottom: 12px;

        }


        .attendance-empty h3 {

            color: #334155;

            margin: 0 0 6px;

        }


        .attendance-empty p {

            margin: 0;

        }


        /* =================================================
           MOBILE
        ================================================== */

        @media (max-width: 1000px) {

            .attendance-filter-form {

                grid-template-columns:
                    1fr
                    1fr;

            }

        }


        @media (max-width: 650px) {

            .attendance-filter-form {

                grid-template-columns: 1fr;

            }


            .attendance-table-card,
            .attendance-filter-card {

                padding: 18px;

            }


            .attendance-table-header {

                align-items: flex-start;

                flex-direction: column;

            }

        }

    </style>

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


        <?php include "sidebar_nav.php"; ?>


        <!-- USER -->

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
                    echo htmlspecialchars(
                        $username
                    );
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

        <a
            href="logout.php"
            class="logout"
        >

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

                    Attendance

                    <span>
                        Records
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
                    ATTENDANCE
                </span>


                <h2>
                    Attendance List
                </h2>


                <p>
                    View and monitor attendance records
                    of BSIT 3A Hamilton students.
                </p>

            </div>


            <div class="banner-icon">
                ✓
            </div>


        </section>


        <!-- =================================================
             FILTER
        ================================================== -->

        <section class="attendance-filter-card">


            <h2>
                Search Attendance
            </h2>


            <p>
                Search and filter BSIT 3A Hamilton attendance records.
            </p>


            <form
                method="GET"
                class="attendance-filter-form"
            >


                <!-- SEARCH -->

                <input
                    type="text"
                    name="search"
                    placeholder="Search Student ID or Name..."
                    value="<?= htmlspecialchars($search) ?>"
                >


                <!-- DATE -->

                <input
                    type="date"
                    name="date"
                    value="<?= htmlspecialchars($date) ?>"
                >


                <!-- STATUS -->

                <select name="status">

                    <option value="">
                        All Status
                    </option>


                    <option
                        value="Present"
                        <?= $status === "Present" ? "selected" : "" ?>
                    >
                        Present
                    </option>


                    <option
                        value="Absent"
                        <?= $status === "Absent" ? "selected" : "" ?>
                    >
                        Absent
                    </option>


                    <option
                        value="Late"
                        <?= $status === "Late" ? "selected" : "" ?>
                    >
                        Late
                    </option>

                </select>


                <!-- SEARCH BUTTON -->

                <button
                    type="submit"
                    class="filter-button filter-search"
                >
                    Search
                </button>


                <!-- CLEAR -->

                <a
                    href="attendance_list.php"
                    class="filter-button filter-clear"
                >
                    Clear
                </a>


            </form>


        </section>


        <!-- =================================================
             ATTENDANCE TABLE
        ================================================== -->

        <section class="attendance-table-card">


            <div class="attendance-table-header">


                <div>

                    <h2>
                        Attendance List
                    </h2>


                    <p>
                        BSIT 3A Hamilton attendance history
                    </p>

                </div>


                <div class="record-count">

                    <?= $totalRecords ?>

                    <?= $totalRecords == 1 ? "Record" : "Records" ?>

                </div>


            </div>


            <div class="attendance-table-wrapper">


                <?php if (empty($records)): ?>


                    <!-- NO RECORDS -->

                    <div class="attendance-empty">


                        <div class="attendance-empty-icon">
                            📋
                        </div>


                        <h3>
                            No Attendance Records
                        </h3>


                        <p>
                            No attendance records match your current filters.
                        </p>


                    </div>


                <?php else: ?>


                    <!-- TABLE -->

                    <table class="attendance-table">


                        <thead>

                            <tr>

                                <th>
                                    #
                                </th>

                                <th>
                                    Student ID
                                </th>

                                <th>
                                    Full Name
                                </th>

                                <th>
                                    Section
                                </th>

                                <th>
                                    Date
                                </th>

                                <th>
                                    Time
                                </th>

                                <th>
                                    Method
                                </th>

                                <th>
                                    Status
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach (
                            $records
                            as $index => $record
                        ): ?>


                            <?php

                            $recordStatus =
                                strtolower(
                                    trim(
                                        $record["status"] ?? ""
                                    )
                                );


                            $statusClass =
                                in_array(
                                    $recordStatus,
                                    [
                                        "present",
                                        "absent",
                                        "late"
                                    ],
                                    true
                                )
                                ? $recordStatus
                                : "other";


                            $method =
                                strtoupper(
                                    trim(
                                        $record["method"] ?? ""
                                    )
                                );


                            $methodClass = "";


                            if ($method === "RFID") {

                                $methodClass =
                                    "method-rfid";

                            } elseif ($method === "QR") {

                                $methodClass =
                                    "method-qr";

                            } elseif ($method === "MANUAL") {

                                $methodClass =
                                    "method-manual";

                            }


                            $time = "—";


                            if (
                                !empty(
                                    $record["created_at"]
                                )
                            ) {

                                $timestamp =
                                    strtotime(
                                        $record["created_at"]
                                    );


                                if ($timestamp) {

                                    $time =
                                        date(
                                            "h:i A",
                                            $timestamp
                                        );

                                }

                            }

                            ?>


                            <tr>


                                <!-- NUMBER -->

                                <td>

                                    <?= $index + 1 ?>

                                </td>


                                <!-- STUDENT ID -->

                                <td>

                                    <span class="student-id">

                                        <?= htmlspecialchars(
                                            $record["student_id"] ?? ""
                                        ) ?>

                                    </span>

                                </td>


                                <!-- NAME -->

                                <td>

                                    <span class="student-name">

                                        <?= htmlspecialchars(
                                            $record["full_name"] ?? ""
                                        ) ?>

                                    </span>

                                </td>


                                <!-- SECTION -->

                                <td>

                                    <?= htmlspecialchars(
                                        $record["section"] ?? ""
                                    ) ?>

                                </td>


                                <!-- DATE -->

                                <td>

                                    <?= htmlspecialchars(
                                        $record["attendance_date"] ?? ""
                                    ) ?>

                                </td>


                                <!-- TIME -->

                                <td>

                                    <?= htmlspecialchars($time) ?>

                                </td>


                                <!-- METHOD -->

                                <td>


                                    <?php if ($method !== ""): ?>


                                        <span
                                            class="attendance-method <?= $methodClass ?>"
                                        >

                                            <?= htmlspecialchars(
                                                $method
                                            ) ?>

                                        </span>


                                    <?php else: ?>


                                        <span
                                            class="attendance-method"
                                        >

                                            —

                                        </span>


                                    <?php endif; ?>


                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span
                                        class="attendance-status <?= $statusClass ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $record["status"] ?? ""
                                        ) ?>

                                    </span>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                        </tbody>


                    </table>


                <?php endif; ?>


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