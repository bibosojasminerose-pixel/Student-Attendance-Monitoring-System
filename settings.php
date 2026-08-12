```php
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include "db.php";

$username = $_SESSION["username"] ?? "User";
$userRole = $_SESSION["role"] ?? "Instructor";

$message = "";
$error = "";

/*
=========================================================
HANDLE SETTINGS
=========================================================
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    /*
    =====================================================
    UPDATE USERNAME
    =====================================================
    */

    if ($action === "update_username") {

        $newUsername = trim($_POST["username"] ?? "");

        if ($newUsername === "") {

            $error = "Username cannot be empty.";

        } else {

            $userId = $_SESSION["user_id"];

            $stmt = $conn->prepare(
                "UPDATE users SET username = ? WHERE id = ?"
            );

            if ($stmt) {

                $stmt->bind_param(
                    "si",
                    $newUsername,
                    $userId
                );

                if ($stmt->execute()) {

                    $_SESSION["username"] = $newUsername;
                    $username = $newUsername;

                    $message = "Username updated successfully.";

                } else {

                    $error = "Unable to update username.";

                }

                $stmt->close();

            } else {

                $error = "Database error.";

            }
        }
    }


    /*
    =====================================================
    CHANGE PASSWORD
    =====================================================
    */

    if ($action === "change_password") {

        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($newPassword === "") {

            $error = "New password cannot be empty.";

        } elseif ($newPassword !== $confirmPassword) {

            $error = "New passwords do not match.";

        } elseif (strlen($newPassword) < 6) {

            $error = "Password must contain at least 6 characters.";

        } else {

            $userId = $_SESSION["user_id"];

            /*
            Check current password
            Supports password_hash() and old MD5 passwords
            */

            $stmt = $conn->prepare(
                "SELECT password FROM users WHERE id = ? LIMIT 1"
            );

            if ($stmt) {

                $stmt->bind_param(
                    "i",
                    $userId
                );

                $stmt->execute();

                $result = $stmt->get_result();

                $user = $result->fetch_assoc();

                $stmt->close();

                if (!$user) {

                    $error = "User account not found.";

                } else {

                    $storedPassword = $user["password"] ?? "";

                    $validPassword = false;

                    /*
                    Check password_hash()
                    */

                    if (
                        !empty($storedPassword) &&
                        password_verify(
                            $currentPassword,
                            $storedPassword
                        )
                    ) {

                        $validPassword = true;

                    }

                    /*
                    Check old MD5 password
                    */

                    if (
                        !$validPassword &&
                        md5($currentPassword) === $storedPassword
                    ) {

                        $validPassword = true;

                    }

                    if (!$validPassword) {

                        $error = "Current password is incorrect.";

                    } else {

                        /*
                        Store new password securely
                        */

                        $hashedPassword = password_hash(
                            $newPassword,
                            PASSWORD_DEFAULT
                        );

                        $update = $conn->prepare(
                            "UPDATE users SET password = ? WHERE id = ?"
                        );

                        if ($update) {

                            $update->bind_param(
                                "si",
                                $hashedPassword,
                                $userId
                            );

                            if ($update->execute()) {

                                $message =
                                    "Password changed successfully.";

                            } else {

                                $error =
                                    "Unable to change password.";

                            }

                            $update->close();

                        } else {

                            $error = "Database error.";

                        }
                    }
                }

            } else {

                $error = "Database error.";

            }
        }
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
        Settings | H.A.M.S. | BSIT 3A Hamilton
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
           MAIN PAGE
        ===================================================== */

        .page {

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
           SIDEBAR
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
           SIDEBAR BOTTOM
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
           TOP BAR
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

        .topbar h1 span {

            color: #8b38d2;

            font-weight: 700;
        }

        .top-actions {

            display: flex;

            align-items: center;

            gap: 15px;
        }

        .notification {

            width: 40px;

            height: 40px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 50%;

            background: white;

            box-shadow:
                0 5px 20px
                rgba(50,20,70,0.08);

            font-size: 17px;
        }

        .profile {

            display: flex;

            align-items: center;

            gap: 10px;
        }

        .profile-icon {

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

        .profile strong {

            display: block;

            color: #493651;

            font-size: 11px;
        }

        .profile small {

            display: block;

            margin-top: 3px;

            color: #9b919f;

            font-size: 9px;
        }


        /* =====================================================
           HEADING
        ===================================================== */

        .heading {

            margin-bottom: 20px;
        }

        .heading h2 {

            margin-bottom: 8px;

            color: #35273d;

            font-size: 24px;
        }

        .heading h2 span {

            color: #8b38d2;
        }

        .heading p {

            color: #9a919f;

            font-size: 11px;
        }


        /* =====================================================
           ALERT
        ===================================================== */

        .alert {

            display: flex;

            align-items: center;

            gap: 8px;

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

        .error {

            color: #b43851;

            background: #fde7eb;

            border: 1px solid #f4cbd4;
        }


        /* =====================================================
           SETTINGS GRID
        ===================================================== */

        .settings-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 18px;
        }


        /* =====================================================
           SETTINGS CARD
        ===================================================== */

        .settings-card {

            padding: 23px;

            border:
                1px solid #eee8f3;

            border-radius: 20px;

            background: white;

            box-shadow:
                0 5px 20px
                rgba(50,20,70,0.03);

            transition: 0.2s;
        }

        .settings-card:hover {

            box-shadow:
                0 10px 30px
                rgba(80,30,110,0.07);
        }

        .settings-card.full {

            grid-column: 1 / -1;
        }


        /* =====================================================
           CARD ICON
        ===================================================== */

        .card-icon {

            width: 45px;

            height: 45px;

            display: flex;

            align-items: center;

            justify-content: center;

            margin-bottom: 15px;

            border-radius: 13px;

            color: #7830b5;

            background: #f0ddfa;

            font-size: 19px;
        }


        /* =====================================================
           CARD TEXT
        ===================================================== */

        .settings-card h3 {

            margin-bottom: 7px;

            color: #35273d;

            font-size: 17px;
        }

        .settings-card > p {

            margin-bottom: 20px;

            color: #9a919f;

            font-size: 10px;

            line-height: 1.5;
        }


        /* =====================================================
           FORM
        ===================================================== */

        .form-group {

            margin-bottom: 16px;
        }

        .form-group label {

            display: block;

            margin-bottom: 7px;

            color: #55485b;

            font-size: 10px;

            font-weight: bold;
        }

        .form-group input {

            width: 100%;

            padding: 12px 13px;

            border:
                1px solid #eee8f3;

            border-radius: 11px;

            outline: none;

            color: #493651;

            background: #faf8fc;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            font-size: 11px;

            transition: 0.2s;
        }

        .form-group input::placeholder {

            color: #aaa0af;
        }

        .form-group input:focus {

            border-color: #b66de0;

            background: white;

            box-shadow:
                0 0 0 3px
                rgba(139,56,210,0.10);
        }

        .form-group input[readonly] {

            color: #8e8295;

            background: #f5f1f8;

            cursor: not-allowed;
        }


        /* =====================================================
           BUTTON
        ===================================================== */

        .btn {

            padding: 11px 17px;

            border: none;

            border-radius: 11px;

            color: white;

            background:
                linear-gradient(
                    90deg,
                    #8c38d1,
                    #a64ce2
                );

            font-size: 9px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.2s;

            box-shadow:
                0 6px 15px
                rgba(126,45,183,0.15);
        }

        .btn:hover {

            transform: translateY(-2px);

            background:
                linear-gradient(
                    90deg,
                    #7b2dbd,
                    #913bd0
                );

            box-shadow:
                0 9px 20px
                rgba(126,45,183,0.25);
        }

        .btn:active {

            transform: translateY(0);
        }


        /* =====================================================
           SYSTEM INFORMATION
        ===================================================== */

        .info-list {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 12px;
        }

        .info-item {

            padding: 15px;

            border-radius: 13px;

            background: #faf8fc;

            border:
                1px solid #eee8f3;

            transition: 0.2s;
        }

        .info-item:hover {

            transform: translateY(-2px);

            border-color: #dfc5ed;

            background: #f8f2fc;
        }

        .info-item span {

            display: block;

            margin-bottom: 6px;

            color: #9b919f;

            font-size: 8px;

            letter-spacing: 1px;

            text-transform: uppercase;
        }

        .info-item strong {

            color: #493651;

            font-size: 10px;

            line-height: 1.4;
        }

        .info-item:last-child strong {

            color: #2b8b5a;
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
           TABLET
        ===================================================== */

        @media (max-width: 1050px) {

            .settings-grid {

                grid-template-columns: 1fr;
            }

            .settings-card.full {

                grid-column: auto;
            }

            .info-list {

                grid-template-columns:
                    repeat(2, 1fr);
            }
        }


        /* =====================================================
           SMALL TABLET
        ===================================================== */

        @media (max-width: 850px) {

            .page {

                width: 96%;
            }

            .sidebar {

                width: 210px;
            }

            .main {

                padding: 28px;
            }
        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 700px) {

            body {

                background: #f5eef9;
            }

            .page {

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
            .sidebar nav a:not(.active) {

                display: none;
            }

            .sidebar nav a {

                justify-content: center;
            }

            .mini-card {

                padding: 8px;

                justify-content: center;
            }

            .mini-card > div:last-child {

                display: none;
            }

            .main {

                padding: 22px 15px;
            }

            .topbar {

                align-items: flex-start;
            }

            .topbar h1 {

                font-size: 19px;
            }

            .notification {

                display: none;
            }

            .profile strong,
            .profile small {

                display: none;
            }

            .heading h2 {

                font-size: 21px;
            }

            .settings-grid {

                grid-template-columns: 1fr;
            }

            .settings-card.full {

                grid-column: auto;
            }

            .info-list {

                grid-template-columns: 1fr;
            }

            .settings-card {

                padding: 20px;
            }

            footer {

                flex-direction: column;

                gap: 8px;
            }
        }


        /* =====================================================
           EXTRA SMALL MOBILE
        ===================================================== */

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

            .settings-card {

                padding: 18px;
            }

            .topbar {

                margin-bottom: 22px;
            }
        }

    </style>

</head>


<body>

<div class="page">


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


    <!-- =================================================
         MAIN
    ================================================== -->

    <main class="main">


        <!-- =================================================
             TOP BAR
        ================================================== -->

        <div class="topbar">

            <div>

                <div class="small-title">
                    BSIT 3A HAMILTON
                </div>

                <h1>
                    System <span>Settings</span>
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
                            echo htmlspecialchars(
                                $username
                            );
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

        <div class="heading">

            <div class="small-title">
                SYSTEM MANAGEMENT
            </div>

            <h2>
                Account <span>Settings</span>
            </h2>

            <p>
                Manage your account and view BSIT 3A Hamilton
                system information.
            </p>

        </div>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <?php if ($message !== ""): ?>

            <div class="alert success">

                <span>✓</span>

                <span>
                    <?php
                    echo htmlspecialchars($message);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if ($error !== ""): ?>

            <div class="alert error">

                <span>⚠</span>

                <span>
                    <?php
                    echo htmlspecialchars($error);
                    ?>
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SETTINGS GRID
        ================================================== -->

        <div class="settings-grid">


            <!-- =================================================
                 ACCOUNT INFORMATION
            ================================================== -->

            <section class="settings-card">

                <div class="card-icon">
                    👤
                </div>

                <h3>
                    Account Information
                </h3>

                <p>
                    Update the username associated with your account.
                </p>


                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="update_username"
                    >


                    <div class="form-group">

                        <label>
                            Username
                        </label>

                        <input
                            type="text"
                            name="username"
                            value="<?php
                                echo htmlspecialchars($username);
                            ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Role
                        </label>

                        <input
                            type="text"
                            value="<?php
                                echo htmlspecialchars(
                                    ucfirst($userRole)
                                );
                            ?>"
                            readonly
                        >

                    </div>


                    <button
                        type="submit"
                        class="btn"
                    >
                        Save Username
                    </button>

                </form>

            </section>


            <!-- =================================================
                 CHANGE PASSWORD
            ================================================== -->

            <section class="settings-card">

                <div class="card-icon">
                    🔒
                </div>

                <h3>
                    Change Password
                </h3>

                <p>
                    Keep your account secure by changing your password.
                </p>


                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="change_password"
                    >


                    <div class="form-group">

                        <label>
                            Current Password
                        </label>

                        <input
                            type="password"
                            name="current_password"
                            placeholder="Enter current password"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            New Password
                        </label>

                        <input
                            type="password"
                            name="new_password"
                            placeholder="Minimum 6 characters"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Confirm New Password
                        </label>

                        <input
                            type="password"
                            name="confirm_password"
                            placeholder="Repeat new password"
                            required
                        >

                    </div>


                    <button
                        type="submit"
                        class="btn"
                    >
                        Change Password
                    </button>

                </form>

            </section>


            <!-- =================================================
                 SYSTEM INFORMATION
            ================================================== -->

            <section class="settings-card full">

                <div class="card-icon">
                    ℹ
                </div>

                <h3>
                    System Information
                </h3>

                <p>
                    Information about the attendance monitoring system.
                </p>


                <div class="info-list">


                    <div class="info-item">

                        <span>
                            System
                        </span>

                        <strong>
                            Student Attendance Monitoring System
                        </strong>

                    </div>


                    <div class="info-item">

                        <span>
                            Section
                        </span>

                        <strong>
                            BSIT 3A Hamilton
                        </strong>

                    </div>


                    <div class="info-item">

                        <span>
                            Academic Year
                        </span>

                        <strong>
                            2026
                        </strong>

                    </div>


                    <div class="info-item">

                        <span>
                            Current User
                        </span>

                        <strong>
                            <?php
                            echo htmlspecialchars($username);
                            ?>
                        </strong>

                    </div>


                    <div class="info-item">

                        <span>
                            User Role
                        </span>

                        <strong>
                            <?php
                            echo htmlspecialchars(
                                ucfirst($userRole)
                            );
                            ?>
                        </strong>

                    </div>


                    <div class="info-item">

                        <span>
                            System Status
                        </span>

                        <strong>
                            ● Active
                        </strong>

                    </div>


                </div>

            </section>


        </div>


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
```
