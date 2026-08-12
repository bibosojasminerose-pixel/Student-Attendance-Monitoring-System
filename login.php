<?php

session_start();

include "db.php";

$error = "";
$password = "";
$role = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = trim($_POST["password"] ?? "");
    $role = strtolower(trim($_POST["role"] ?? ""));

    if ($password !== "" && $role !== "") {

        $fallbackPasswords = [
            "student"    => "student123",
            "instructor" => "instructor123",
            "dean"       => "dean123"
        ];

        if (
            isset($fallbackPasswords[$role]) &&
            $password === $fallbackPasswords[$role]
        ) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = 0;
            $_SESSION["username"] = ucfirst($role);
            $_SESSION["role"] = $role;

            header("Location: dashboard.php");
            exit();
        }
    }

    $error = "Role or password is incorrect.";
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
        Login | Student Attendance Monitoring System
    </title>

    <link
        rel="stylesheet"
        href="login.css"
    >

    <style>

        /* =====================================================
           PURPLE THEME
        ===================================================== */

        :root {
            --purple-dark: #321344;
            --purple: #7724d2;
            --purple-light: #c84cff;
            --purple-soft: #faf7fd;
            --text-dark: #382542;
            --text-muted: #958c9e;
        }

        /* =====================================================
           REMOVE OLD ATTENDANCE PREVIEW
        ===================================================== */

        .attendance-preview {
            display: none !important;
        }

        /* =====================================================
           LEFT SIDE
        ===================================================== */

        .login-left {
            background:
                linear-gradient(
                    135deg,
                    #321344,
                    #4a1b68,
                    #30113f
                ) !important;
        }

        .system-logo .logo-icon {
            background:
                linear-gradient(
                    135deg,
                    #c84cff,
                    #7724d2
                ) !important;

            box-shadow:
                0 8px 20px
                rgba(200, 76, 255, .25);
        }

        .badge {
            background: rgba(200, 76, 255, .12) !important;
            border: 1px solid rgba(200, 76, 255, .25) !important;
            color: #dca8ff !important;
        }

        /* =====================================================
           LOGIN BUTTON
        ===================================================== */

        .login-button {
            background:
                linear-gradient(
                    135deg,
                    #c84cff,
                    #7724d2
                ) !important;

            box-shadow:
                0 8px 20px
                rgba(119, 36, 210, .25);
        }

        .login-button:hover {
            background:
                linear-gradient(
                    135deg,
                    #d56cff,
                    #8b38d2
                ) !important;

            transform: translateY(-2px);
            box-shadow:
                0 12px 25px
                rgba(119, 36, 210, .35);
        }

        /* =====================================================
           LOGIN ICON
        ===================================================== */

        .login-icon {
            background: #faf7fd !important;
            color: #7724d2 !important;
            border-color: #eee6f5 !important;
        }

        /* =====================================================
           ROLE ICONS
        ===================================================== */

        .role-icon {
            background: #faf7fd !important;
            color: #7724d2 !important;
        }

        .role-item:hover {
            background: #faf7fd !important;
        }

        /* =====================================================
           INPUTS
        ===================================================== */

        select:focus,
        input:focus {
            border-color: #9d43d9 !important;
            box-shadow:
                0 0 0 3px
                rgba(157, 67, 217, .10) !important;
            outline: none;
        }

        /* =====================================================
           ERROR
        ===================================================== */

        .error {
            border: 1px solid #f3c5d0 !important;
            background: #fff1f4 !important;
            color: #a12846 !important;
        }

    </style>

</head>


<body>


<div class="login-page">


    <!-- =====================================================
         LEFT SIDE
    ====================================================== -->

    <div class="login-left">

        <div class="left-content">


            <!-- LOGO -->

            <div class="system-logo">

                <div class="logo-icon">
                    ✓
                </div>

                <div>

                    <strong>
                        BSIT 3A
                    </strong>

                    <span>
                        HAMILTON
                    </span>

                </div>

            </div>


            <!-- MAIN TEXT -->

            <div class="welcome-text">

                <span class="badge">
                    BSIT 3A HAMILTON
                </span>


                <h1>

                    Student Attendance

                    <br>

                    <strong>
                        Monitoring System
                    </strong>

                </h1>


                <p>

                    Access the Student Attendance
                    Monitoring System to record,
                    monitor, and manage attendance.

                </p>

            </div>


        </div>

    </div>


    <!-- =====================================================
         RIGHT SIDE - LOGIN
    ====================================================== -->

    <div class="login-right">


        <!-- BACK HOME -->

        <a
            href="index.php"
            class="back-home"
        >
            ← Back to Home
        </a>


        <!-- LOGIN CARD -->

        <div class="login-card">


            <!-- LOGIN ICON -->

            <div class="login-icon">
                🔐
            </div>


            <h2>
                Welcome Back
            </h2>


            <p class="login-subtitle">
                Login to your attendance account
            </p>


            <!-- ERROR -->

            <?php if ($error !== ""): ?>

                <div class="error">

                    <?php
                    echo htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </div>

            <?php endif; ?>


            <!-- LOGIN FORM -->

            <form method="POST">


                <!-- ROLE -->

                <div class="form-group">

                    <label for="role">
                        Select Role
                    </label>


                    <select
                        name="role"
                        id="role"
                        required
                    >

                        <option
                            value=""
                            disabled
                            <?php
                            echo $role === ""
                                ? "selected"
                                : "";
                            ?>
                        >
                            Choose your role
                        </option>


                        <option
                            value="student"
                            <?php
                            echo $role === "student"
                                ? "selected"
                                : "";
                            ?>
                        >
                            Student
                        </option>


                        <option
                            value="instructor"
                            <?php
                            echo $role === "instructor"
                                ? "selected"
                                : "";
                            ?>
                        >
                            Instructor
                        </option>


                        <option
                            value="dean"
                            <?php
                            echo $role === "dean"
                                ? "selected"
                                : "";
                            ?>
                        >
                            Dean
                        </option>

                    </select>

                </div>


                <!-- PASSWORD -->

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>


                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                </div>


                <p class="password-note">

                    Enter the password for your
                    selected role.

                </p>


                <!-- LOGIN BUTTON -->

                <button
                    type="submit"
                    class="login-button"
                >

                    LOGIN

                    <span>
                        →
                    </span>

                </button>


            </form>


            <!-- ROLE INFORMATION -->

            <div class="role-info">


                <div class="role-title">
                    System Users
                </div>


                <div class="roles">


                    <!-- STUDENT -->

                    <div class="role-item">

                        <div class="role-icon">
                            👨‍🎓
                        </div>

                        <div>

                            <strong>
                                Student
                            </strong>

                            <small>
                                View attendance
                            </small>

                        </div>

                    </div>


                    <!-- INSTRUCTOR -->

                    <div class="role-item">

                        <div class="role-icon">
                            👨‍🏫
                        </div>

                        <div>

                            <strong>
                                Instructor
                            </strong>

                            <small>
                                Manage attendance
                            </small>

                        </div>

                    </div>


                    <!-- DEAN -->

                    <div class="role-item">

                        <div class="role-icon">
                            👔
                        </div>

                        <div>

                            <strong>
                                Dean
                            </strong>

                            <small>
                                Monitor reports
                            </small>

                        </div>

                    </div>


                </div>

            </div>


        </div>


        <!-- FOOTER -->

        <footer>

            © 2026 BSIT 3A Hamilton

            <br>

            Jasmine Biboso &amp; Myranie Apura

        </footer>


    </div>


</div>


</body>

</html>