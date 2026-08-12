<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/db.php';

date_default_timezone_set('Asia/Manila');

$userRole = $_SESSION['role'] ?? 'Instructor';
$username = $_SESSION['username'] ?? 'User';

if (!in_array(strtolower($userRole), ['instructor', 'dean'], true)) {
    header('Location: dashboard.php');
    exit();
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

    <title>Record Attendance | BSIT 3A HAMILTON</title>

    <!-- SEPARATE CSS -->
    <link
        rel="stylesheet"
        href="attendance.css"
    >

    <!-- QR SCANNER -->
    <script
        src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"
    ></script>

</head>

<body>

<div class="page">

    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <aside class="sidebar">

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


        <div class="menu-title">
            MAIN MENU
        </div>


        <!-- =================================================
             SIDEBAR NAVIGATION
             REPORTS AND RFID SCANNER REMOVED
        ================================================== -->

        <nav>

            <a href="dashboard.php">
                <span>⌂</span>
                <label>Dashboard</label>
            </a>

            <a href="students.php">
                <span>♟</span>
                <label>Students</label>
            </a>

            <a href="attendance.php" class="active">
                <span>▣</span>
                <label>Attendance</label>
            </a>

            <a href="schedule.php">
                <span>◷</span>
                <label>Schedule</label>
            </a>

            <a href="settings.php">
                <span>⚙</span>
                <label>Settings</label>
            </a>

        </nav>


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
         MAIN CONTENT
    ====================================================== -->

    <main class="main">


        <!-- TOP BAR -->

        <div class="topbar">

            <div>

                <div class="small-title">
                    BSIT 3A HAMILTON
                </div>

                <h1>
                    Attendance
                    <span>
                        Monitoring
                    </span>
                </h1>

            </div>


            <div class="top-actions">

                <div class="notification">
                    🔔
                </div>


                <div class="profile">

                    <div class="profile-icon">

                        <?= htmlspecialchars(
                            strtoupper(
                                substr(
                                    $username,
                                    0,
                                    1
                                )
                            )
                        ) ?>

                    </div>


                    <div>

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

            </div>

        </div>


        <!-- =====================================================
             PAGE TITLE
        ====================================================== -->

        <div class="attendance-heading">

            <div class="small-title">
                ATTENDANCE MANAGEMENT
            </div>

            <h2>
                Record
                <span>
                    Attendance
                </span>
            </h2>

            <p>
                Scan a QR code, tap an RFID card,
                or enter the Student ID manually.
            </p>

        </div>


        <!-- =====================================================
             RFID CARD
        ====================================================== -->

        <section class="rfid-scanner-card">

            <div class="card-header">

                <div>

                    <h2>
                        📡 RFID Attendance
                    </h2>

                    <p>
                        Tap the student's RFID card
                        on the USB RFID reader.
                    </p>

                </div>


                <span
                    class="status-badge active"
                    id="rfidStatus"
                >
                    RFID Ready
                </span>

            </div>


            <div class="rfid-status">

                <div class="rfid-status-dot"></div>

                <div>

                    <strong>
                        Waiting for RFID Card
                    </strong>

                    <small>
                        Tap an RFID card on the reader.
                    </small>

                </div>

            </div>


            <input
                type="text"
                id="rfidInput"
                class="rfid-input"
                placeholder="RFID reader input..."
                autocomplete="off"
                autofocus
            >

        </section>


        <!-- =====================================================
             QR + MANUAL AREA
        ====================================================== -->

        <div class="attendance-layout">


            <!-- =================================================
                 QR SCANNER
            ================================================== -->

            <section class="scanner-card">

                <div class="card-header">

                    <div>

                        <h2>
                            QR Attendance Scanner
                        </h2>

                        <p>
                            Position the student's QR code
                            inside the scanner.
                        </p>

                    </div>


                    <span
                        class="status-badge"
                        id="scannerStatus"
                    >
                        Scanner Ready
                    </span>

                </div>


                <div class="scanner-wrapper">

                    <div id="reader"></div>

                    <div
                        id="scannerMessage"
                        class="scanner-message"
                    >
                        Click
                        <strong>
                            Start Scanner
                        </strong>
                        to activate the camera.
                    </div>

                </div>


                <div class="scanner-buttons">

                    <button
                        type="button"
                        id="startScanner"
                        class="btn btn-primary"
                    >
                        📷 Start Scanner
                    </button>


                    <button
                        type="button"
                        id="stopScanner"
                        class="btn btn-danger"
                        disabled
                    >
                        ⏹ Stop Scanner
                    </button>

                </div>


                <!-- =================================================
                     MANUAL ID
                ================================================== -->

                <div class="manual-section">

                    <div class="divider">
                        <span>
                            OR
                        </span>
                    </div>


                    <h3>
                        Manual Student ID
                    </h3>

                    <p>
                        Use this if RFID or QR scanning
                        is unavailable.
                    </p>


                    <div class="manual-form">

                        <input
                            type="text"
                            id="manualStudentId"
                            placeholder="Enter Student ID"
                            autocomplete="off"
                        >


                        <button
                            type="button"
                            id="manualSubmit"
                            class="btn btn-secondary"
                        >
                            Record Attendance
                        </button>

                    </div>

                </div>

            </section>


            <!-- =================================================
                 INFORMATION
            ================================================== -->

            <aside class="scanner-info">

                <div class="info-icon">
                    📡
                </div>


                <h3>
                    How to Record
                </h3>


                <p>
                    Record attendance using RFID,
                    QR code, or Student ID.
                </p>


                <ul>

                    <li>
                        Tap the student's
                        <strong>
                            RFID card
                        </strong>.
                    </li>

                    <li>
                        Scan the student's
                        <strong>
                            QR code
                        </strong>.
                    </li>

                    <li>
                        Enter the
                        <strong>
                            Student ID
                        </strong>.
                    </li>

                    <li>
                        The system finds the student.
                    </li>

                    <li>
                        Student information appears
                        automatically.
                    </li>

                    <li>
                        Attendance is recorded only
                        once per day.
                    </li>

                </ul>


                <div class="info-divider"></div>


                <div class="today-info">

                    <span>
                        TODAY
                    </span>

                    <strong>
                        <?= date("F d, Y") ?>
                    </strong>

                </div>

            </aside>

        </div>


        <!-- =====================================================
             RESULT PREVIEW
        ====================================================== -->

        <section
            id="resultCard"
            class="result-card hidden"
        >

            <div
                id="resultIcon"
                class="result-icon"
            >
                ✓
            </div>


            <div class="result-content">

                <h2 id="resultTitle">
                    Attendance Recorded
                </h2>


                <p id="resultMessage"></p>


                <div class="student-info">

                    <div class="student-photo-wrapper">

                        <img
                            id="studentPhoto"
                            src=""
                            alt="Student Photo"
                            class="student-photo"
                        >

                    </div>


                    <div class="student-details">

                        <div class="detail-row">

                            <span class="label">
                                Student ID
                            </span>

                            <span
                                id="studentId"
                                class="value"
                            >
                                -
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="label">
                                Full Name
                            </span>

                            <span
                                id="studentName"
                                class="value"
                            >
                                -
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="label">
                                Section
                            </span>

                            <span
                                id="studentSection"
                                class="value"
                            >
                                -
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="label">
                                Status
                            </span>

                            <span
                                id="attendanceStatus"
                                class="present"
                            >
                                Present
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="label">
                                Recorded At
                            </span>

                            <span
                                id="recordedAt"
                                class="value"
                            >
                                -
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- =====================================================
             RFID POPUP
        ====================================================== -->

        <div
            id="rfidPopup"
            class="rfid-popup hidden"
        >

            <div class="rfid-popup-card">

                <div class="rfid-popup-icon">
                    📡
                </div>


                <h2 id="rfidPopupTitle">
                    Attendance Recorded
                </h2>


                <p id="rfidPopupMessage">
                    Student attendance has been recorded.
                </p>


                <div class="rfid-profile">

                    <img
                        id="rfidPhoto"
                        class="rfid-profile-photo"
                        src=""
                        alt="Student Photo"
                    >


                    <h3 id="rfidName">
                        Student Name
                    </h3>


                    <div class="rfid-detail">

                        <span>
                            Student ID
                        </span>

                        <strong id="rfidStudentId">
                            -
                        </strong>

                    </div>


                    <div class="rfid-detail">

                        <span>
                            Section
                        </span>

                        <strong id="rfidSection">
                            -
                        </strong>

                    </div>


                    <div
                        id="rfidAttendanceStatus"
                        class="rfid-present"
                    >
                        ✓ PRESENT
                    </div>

                </div>

            </div>

        </div>


        <!-- =====================================================
             FOOTER
        ====================================================== -->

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


<!-- =========================================================
     JAVASCRIPT
========================================================== -->

<script>

"use strict";


/*
|--------------------------------------------------------------------------
| GLOBAL VARIABLES
|--------------------------------------------------------------------------
*/

let qrScanner = null;

let scannerRunning = false;

let processing = false;


/*
|--------------------------------------------------------------------------
| ELEMENTS
|--------------------------------------------------------------------------
*/

const startButton =
    document.getElementById(
        "startScanner"
    );


const stopButton =
    document.getElementById(
        "stopScanner"
    );


const scannerStatus =
    document.getElementById(
        "scannerStatus"
    );


const scannerMessage =
    document.getElementById(
        "scannerMessage"
    );


const manualStudentId =
    document.getElementById(
        "manualStudentId"
    );


const manualSubmit =
    document.getElementById(
        "manualSubmit"
    );


const rfidInput =
    document.getElementById(
        "rfidInput"
    );


const rfidStatus =
    document.getElementById(
        "rfidStatus"
    );


/*
|--------------------------------------------------------------------------
| RFID READER
|--------------------------------------------------------------------------
|
| USB RFID readers normally behave like a keyboard.
|
| Card tap
| ↓
| Reader types UID
| ↓
| Reader sends ENTER
|
|--------------------------------------------------------------------------
*/

rfidInput.addEventListener(
    "keydown",
    function(event) {

        if (event.key !== "Enter") {
            return;
        }

        event.preventDefault();

        const rfid =
            rfidInput.value.trim();

        if (!rfid) {
            return;
        }

        if (processing) {
            return;
        }

        processing = true;

        rfidInput.value = "";

        rfidStatus.textContent =
            "RFID Processing...";

        rfidStatus.classList.remove(
            "active",
            "error"
        );

        submitAttendance({
            rfid_uid: rfid,
            method: "RFID"
        });

    }
);


/*
|--------------------------------------------------------------------------
| KEEP RFID INPUT ACTIVE
|--------------------------------------------------------------------------
*/

document.addEventListener(
    "click",
    function(event) {

        const target =
            event.target;

        if (
            target.tagName === "INPUT" ||
            target.tagName === "BUTTON"
        ) {
            return;
        }

        if (
            !scannerRunning &&
            !document
                .getElementById(
                    "rfidPopup"
                )
                .classList
                .contains("hidden")
        ) {
            return;
        }

        if (!processing) {
            rfidInput.focus();
        }

    }
);


/*
|--------------------------------------------------------------------------
| QR LIBRARY CHECK
|--------------------------------------------------------------------------
*/

function qrLibraryAvailable() {

    if (
        typeof Html5Qrcode ===
        "undefined"
    ) {

        scannerStatus.textContent =
            "Library Error";

        scannerStatus.classList.add(
            "error"
        );

        scannerMessage.innerHTML =
            "<strong>" +
            "QR scanner library could not be loaded." +
            "</strong><br>" +
            "Check your internet connection " +
            "and reload the page.";

        startButton.disabled =
            true;

        return false;
    }

    return true;
}


/*
|--------------------------------------------------------------------------
| START QR SCANNER
|--------------------------------------------------------------------------
*/

async function startScanner() {

    if (
        !qrLibraryAvailable() ||
        scannerRunning ||
        processing
    ) {
        return;
    }

    try {

        scannerMessage.textContent =
            "Requesting camera permission...";

        scannerStatus.textContent =
            "Starting...";

        scannerStatus.classList.remove(
            "error"
        );

        qrScanner =
            new Html5Qrcode(
                "reader"
            );

        const config = {

            fps: 10,

            qrbox: function(
                width,
                height
            ) {

                const size =
                    Math.floor(
                        Math.min(
                            width,
                            height
                        ) * 0.70
                    );

                return {
                    width: size,
                    height: size
                };

            },

            aspectRatio: 1

        };


        await qrScanner.start(

            {
                facingMode:
                    "environment"
            },

            config,

            handleQRSuccess,

            handleQRFailure

        );


        scannerRunning =
            true;

        startButton.disabled =
            true;

        stopButton.disabled =
            false;

        scannerStatus.textContent =
            "Scanner Active";

        scannerStatus.classList.add(
            "active"
        );

        scannerMessage.innerHTML =
            "Point the camera at the student's " +
            "<strong>QR code</strong>.";


    } catch(error) {

        console.error(error);

        scannerRunning =
            false;

        startButton.disabled =
            false;

        stopButton.disabled =
            true;

        scannerStatus.textContent =
            "Camera Error";

        scannerStatus.classList.add(
            "error"
        );

        scannerMessage.innerHTML =
            "<strong>" +
            "Unable to start camera." +
            "</strong><br>" +
            "Allow camera access and try again.";

    }

}


/*
|--------------------------------------------------------------------------
| QR SUCCESS
|--------------------------------------------------------------------------
*/

function handleQRSuccess(
    decodedText
) {

    if (processing) {
        return;
    }

    const value =
        decodedText.trim();

    if (!value) {
        return;
    }

    processing = true;

    scannerStatus.textContent =
        "Processing...";

    scannerMessage.textContent =
        "QR code detected. Recording attendance...";

    stopScanner();

    submitAttendance({

        student_id: value,

        method: "QR"

    });

}


/*
|--------------------------------------------------------------------------
| QR FAILURE
|--------------------------------------------------------------------------
*/

function handleQRFailure() {

    /*
    | Normal QR scanning failures are ignored.
    */

}


/*
|--------------------------------------------------------------------------
| STOP QR SCANNER
|--------------------------------------------------------------------------
*/

async function stopScanner() {

    if (
        qrScanner &&
        scannerRunning
    ) {

        try {

            await qrScanner.stop();

            await qrScanner.clear();

        } catch(error) {

            console.log(error);

        }

    }

    scannerRunning =
        false;

    startButton.disabled =
        false;

    stopButton.disabled =
        true;

    scannerStatus.textContent =
        "Scanner Ready";

    scannerStatus.classList.remove(
        "active"
    );

}


/*
|--------------------------------------------------------------------------
| SCANNER BUTTONS
|--------------------------------------------------------------------------
*/

startButton.addEventListener(
    "click",
    startScanner
);

stopButton.addEventListener(
    "click",
    stopScanner
);


/*
|--------------------------------------------------------------------------
| MANUAL STUDENT ID
|--------------------------------------------------------------------------
*/

manualSubmit.addEventListener(
    "click",
    submitManual
);


manualStudentId.addEventListener(
    "keydown",
    function(event) {

        if (
            event.key ===
            "Enter"
        ) {

            event.preventDefault();

            submitManual();

        }

    }
);


function submitManual() {

    const studentId =
        manualStudentId.value.trim();

    if (!studentId) {

        showResult(

            false,

            "Student ID Required",

            "Please enter a Student ID."

        );

        manualStudentId.focus();

        return;

    }

    if (processing) {
        return;
    }

    processing = true;

    manualStudentId.value =
        "";

    submitAttendance({

        student_id:
            studentId,

        method:
            "MANUAL"

    });

}


/*
|--------------------------------------------------------------------------
| SEND ATTENDANCE
|--------------------------------------------------------------------------
*/

async function submitAttendance(
    fields
) {

    try {

        const formData =
            new FormData();


        Object.entries(fields)
            .forEach(
                function([
                    key,
                    value
                ]) {

                    formData.append(
                        key,
                        value
                    );

                }
            );


        const response =
            await fetch(
                "js/record_attendance_ajax.php",
                {
                    method:
                        "POST",

                    body:
                        formData
                }
            );


        const text =
            await response.text();


        console.log(
            "Attendance server:",
            text
        );


        if (!response.ok) {

            throw new Error(
                "HTTP " +
                response.status
            );

        }


        let data;


        try {

            data =
                JSON.parse(text);

        } catch(error) {

            console.error(text);

            throw new Error(
                "The server returned invalid JSON."
            );

        }


        /*
        |--------------------------------------------------------------------------
        | ERROR
        |--------------------------------------------------------------------------
        */

        if (!data.success) {

            showResult(

                false,

                "Attendance Failed",

                data.message ||
                data.error ||
                "Unable to record attendance."

            );

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | DUPLICATE
        |--------------------------------------------------------------------------
        */

        if (
            data.duplicate === true
        ) {

            showResult(
                true,
                "Duplicate Attendance",
                "This student's attendance has already been recorded today."
            );

            openRfidPopup(
                data,
                true
            );

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | NEW ATTENDANCE
        |--------------------------------------------------------------------------
        */

        openAttendanceResult(
            data,
            false
        );


    } catch(error) {

        console.error(error);


        showResult(

            false,

            "Connection Error",

            error.message ||
            "Could not connect to the attendance server."

        );

    } finally {

        processing =
            false;


        rfidStatus.textContent =
            "RFID Ready";


        rfidStatus.classList.remove(
            "error"
        );


        rfidStatus.classList.add(
            "active"
        );


        setTimeout(
            function() {

                if (
                    !scannerRunning
                ) {

                    rfidInput.focus();

                }

            },
            300
        );

    }

}


/*
|--------------------------------------------------------------------------
| OPEN ATTENDANCE RESULT
|--------------------------------------------------------------------------
*/

function openAttendanceResult(
    data,
    duplicate
) {

    if (duplicate) {

        showResult(
            true,
            "Already Recorded",
            "This student's attendance has already been recorded today."
        );

        openRfidPopup(
            data,
            true
        );

        return;

    }


    showStudentResult(
        data,
        false
    );


    openRfidPopup(
        data,
        false
    );

}


/*
|--------------------------------------------------------------------------
| RFID POPUP
|--------------------------------------------------------------------------
*/

function openRfidPopup(
    data,
    duplicate
) {

    const student =
        data.student || {};


    document.getElementById(
        'rfidPopupTitle'
    ).textContent =
        duplicate
            ? 'Duplicate Attendance'
            : 'Attendance Recorded';


    document.getElementById(
        'rfidPopupMessage'
    ).textContent =
        duplicate
            ? 'This student has already been recorded today.'
            : 'Attendance has been successfully recorded.';


    document.getElementById(
        'rfidName'
    ).textContent =
        student.full_name || '-';


    document.getElementById(
        'rfidStudentId'
    ).textContent =
        student.student_id || '-';


    document.getElementById(
        'rfidSection'
    ).textContent =
        student.section || '-';


    const rfidPhoto =
        document.getElementById(
            'rfidPhoto'
        );


    if (student.photo_url) {

        rfidPhoto.src =
            student.photo_url;

        rfidPhoto.style.display =
            'block';

    } else {

        rfidPhoto.removeAttribute(
            'src'
        );

        rfidPhoto.style.display =
            'none';

    }


    const statusEl =
        document.getElementById(
            'rfidAttendanceStatus'
        );


    statusEl.className =
        duplicate
            ? 'rfid-duplicate'
            : 'rfid-present';


    statusEl.textContent =
        duplicate
            ? '⚠ DUPLICATE'
            : '✓ PRESENT';


    const popup =
        document.getElementById(
            'rfidPopup'
        );


    popup.classList.remove(
        'hidden'
    );


    setTimeout(
        () => {

            popup.classList.add(
                'hidden'
            );

        },
        7000
    );

}


/*
|--------------------------------------------------------------------------
| SHOW STUDENT RESULT
|--------------------------------------------------------------------------
*/

function showStudentResult(
    data,
    duplicate
) {

    const student =
        data.student || {};


    const resultCard =
        document.getElementById(
            "resultCard"
        );


    resultCard.className =
        "result-card";


    resultCard.classList.add(
        duplicate
            ? "warning"
            : "success"
    );


    document.getElementById(
        "resultIcon"
    ).textContent =
        duplicate
            ? "!"
            : "✓";


    document.getElementById(
        "resultTitle"
    ).textContent =
        duplicate
            ? "Already Recorded"
            : "Attendance Recorded";


    document.getElementById(
        "resultMessage"
    ).textContent =
        duplicate
            ? "This student's attendance has already been recorded today."
            : "Attendance has been successfully recorded.";


    document.getElementById(
        "studentId"
    ).textContent =
        student.student_id || "-";


    document.getElementById(
        "studentName"
    ).textContent =
        student.full_name || "-";


    document.getElementById(
        "studentSection"
    ).textContent =
        student.section || "-";


    document.getElementById(
        "attendanceStatus"
    ).textContent =
        data.status ||
        "Present";


    document.getElementById(
        "recordedAt"
    ).textContent =
        data.recorded_time ||
        data.recorded_at ||
        "-";


    const photo =
        document.getElementById(
            "studentPhoto"
        );


    if (
        student.photo_url
    ) {

        photo.src =
            student.photo_url;

        photo.style.display =
            "block";

    } else {

        photo.removeAttribute(
            "src"
        );

        photo.style.display =
            "none";

    }


    resultCard.classList.remove(
        "hidden"
    );


    setTimeout(
        function() {

            resultCard.classList.add(
                "hidden"
            );

        },
        7000
    );

}


/*
|--------------------------------------------------------------------------
| GENERAL RESULT
|--------------------------------------------------------------------------
*/

function showResult(
    success,
    title,
    message
) {

    const resultCard =
        document.getElementById(
            "resultCard"
        );


    resultCard.className =
        "result-card";


    resultCard.classList.add(
        success
            ? "success"
            : "error"
    );


    document.getElementById(
        "resultIcon"
    ).textContent =
        success
            ? "✓"
            : "!";


    document.getElementById(
        "resultTitle"
    ).textContent =
        title;


    document.getElementById(
        "resultMessage"
    ).textContent =
        message;


    resultCard.classList.remove(
        "hidden"
    );


    setTimeout(
        function() {

            resultCard.classList.add(
                "hidden"
            );

        },
        5000
    );

}


/*
|--------------------------------------------------------------------------
| PAGE LOAD
|--------------------------------------------------------------------------
*/

window.addEventListener(
    "load",
    function() {

        qrLibraryAvailable();


        setTimeout(
            function() {

                rfidInput.focus();

            },
            300
        );

    }
);


/*
|--------------------------------------------------------------------------
| PAGE CLEANUP
|--------------------------------------------------------------------------
*/

window.addEventListener(
    "beforeunload",
    function() {

        if (
            qrScanner &&
            scannerRunning
        ) {

            qrScanner
                .stop()
                .catch(
                    function() {}
                );

        }

    }
);

</script>


</body>

</html>