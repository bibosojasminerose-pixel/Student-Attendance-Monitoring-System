
<?php
session_start();

session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Logging Out | H.A.M.S.</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #1f2937;
        }

        /* =====================================================
           LOGOUT PAGE
        ===================================================== */

        .logout-page {
            width: 100%;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
        }

        /* =====================================================
           CARD
        ===================================================== */

        .logout-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 18px;
            padding: 42px 35px;
            text-align: center;
            box-shadow: 0 12px 35px rgba(31, 41, 55, 0.10);
            animation: fadeIn 0.6s ease;
        }

        /* =====================================================
           LOGO
        ===================================================== */

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .logo-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;

            /* PURPLE */
            background: #7c3aed;

            color: #ffffff;
            font-size: 24px;
            font-weight: 700;

            box-shadow: 0 6px 15px rgba(124, 58, 237, 0.20);
        }

        .logo-text {
            text-align: left;
        }

        .logo-text strong {
            display: block;
            font-size: 18px;
            color: #111827;
            letter-spacing: 0.5px;
        }

        .logo-text span {
            display: block;
            margin-top: 2px;
            font-size: 11px;
            color: #6b7280;
            letter-spacing: 1.5px;
            font-weight: 600;
        }

        /* =====================================================
           LOGOUT ICON
        ===================================================== */

        .logout-icon {
            width: 78px;
            height: 78px;
            margin: 0 auto 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;

            /* LIGHT PURPLE */
            background: #f5f3ff;

            /* PURPLE */
            color: #8b5cf6;

            font-size: 34px;

            /* LIGHT PURPLE BORDER */
            border: 5px solid #ede9fe;

            animation: pulse 1.6s infinite;
        }

        /* =====================================================
           TEXT
        ===================================================== */

        h1 {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 10px;
        }

        .message {
            font-size: 15px;
            line-height: 1.6;
            color: #6b7280;
            margin-bottom: 25px;
        }

        /* =====================================================
           COUNTDOWN
        ===================================================== */

        .countdown-wrapper {
            margin-bottom: 25px;
        }

        #countdown {
            width: 70px;
            height: 70px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;

            /* LIGHT PURPLE */
            background: #f5f3ff;

            /* PURPLE */
            border: 4px solid #8b5cf6;

            /* DARK PURPLE */
            color: #6d28d9;

            font-size: 26px;
            font-weight: 700;

            animation: countdownPulse 1s infinite;
        }

        .redirect-text {
            margin-top: 10px;
            color: #9ca3af;
            font-size: 13px;
        }

        /* =====================================================
           PROGRESS BAR
        ===================================================== */

        .progress {
            width: 100%;
            height: 6px;
            background: #e5e7eb;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 25px;
        }

        .progress-bar {
            width: 100%;
            height: 100%;

            /* PURPLE */
            background: #8b5cf6;

            border-radius: 20px;
            animation: progress 5s linear forwards;
        }

        /* =====================================================
           BUTTON
        ===================================================== */

        .home-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-width: 170px;
            padding: 12px 22px;
            border-radius: 10px;

            /* PURPLE */
            background: #7c3aed;

            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;

            box-shadow:
                0 5px 12px rgba(124, 58, 237, 0.18);
        }

        .home-btn:hover {

            /* DARK PURPLE */
            background: #6d28d9;

            transform: translateY(-3px);

            box-shadow:
                0 9px 20px rgba(124, 58, 237, 0.25);
        }

        .home-btn:active {
            transform: translateY(-1px);
        }

        /* =====================================================
           FOOTER
        ===================================================== */

        .footer {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
            font-size: 12px;
            color: #9ca3af;
        }

        /* =====================================================
           ANIMATIONS
        ===================================================== */

        @keyframes fadeIn {

            from {
                opacity: 0;
                transform: translateY(25px) scale(0.96);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }

        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.08);
            }

        }

        @keyframes countdownPulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.08);
            }

        }

        @keyframes progress {

            from {
                width: 100%;
            }

            to {
                width: 0%;
            }

        }

        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 480px) {

            .logout-page {
                padding: 18px;
            }

            .logout-card {
                padding: 35px 24px;
                border-radius: 16px;
            }

            h1 {
                font-size: 25px;
            }

            .message {
                font-size: 14px;
            }

            .logo-icon {
                width: 48px;
                height: 48px;
            }

        }

    </style>

</head>

<body>

<div class="logout-page">

    <div class="logout-card">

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

        <!-- LOGOUT ICON -->

        <div class="logout-icon">
            ✓
        </div>

        <!-- MESSAGE -->

        <h1>
            Logging Out
        </h1>

        <p class="message">

            Your session has been securely ended.
            You will be redirected to the home page shortly.

        </p>

        <!-- COUNTDOWN -->

        <div class="countdown-wrapper">

            <div id="countdown">
                5
            </div>

            <div class="redirect-text">
                Redirecting to home...
            </div>

        </div>

        <!-- PROGRESS -->

        <div class="progress">

            <div class="progress-bar"></div>

        </div>

        <!-- HOME BUTTON -->

        <a href="index.php"
           class="home-btn">

            ← Return to Home

        </a>

        <!-- FOOTER -->

        <div class="footer">

            © 2026 H.A.M.S. — BSIT 3A Hamilton

        </div>

    </div>

</div>

<script>

    let seconds = 5;

    const countdown =
        document.getElementById("countdown");

    const timer = setInterval(function () {

        seconds--;

        countdown.textContent = seconds;

        if (seconds <= 0) {

            clearInterval(timer);

            window.location.href = "index.php";

        }

    }, 1000);

</script>

</body>

</html>
