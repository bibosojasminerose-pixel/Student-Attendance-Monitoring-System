<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "db.php";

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Record Attendance | BSIT 3A HAMILTON</title>

    <!-- SEPARATE ATTENDANCE CSS -->
    <link rel="stylesheet" href="attendance.css">

    <!-- QR SCANNER -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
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
                <strong>BSIT 3A</strong>
                <span>HAMILTON</span>
            </div>

        </div>


        <div class="menu-title">
            MAIN MENU
        </div>

        <?php include 'sidebar_nav.php'; ?>


        <div class="sidebar-bottom">

            <div class="mini-card">

                <div class="mini-icon">
                    ✓
                </div>

                <div>
                    <strong>System Active</strong>
                    <small>Attendance monitoring</small>
                </div>

            </div>

        </div>

    </aside>


    <!-- =====================================================
         MAIN
    ====================================================== -->

    <main class="main">

        <!-- TOP BAR -->

        <div class="topbar">

            <div>

                <div class="small-title">
                    BSIT 3A HAMILTON
                </div>

                <h1>
                    Attendance <span>Monitoring</span>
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
                                substr($username, 0, 1)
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


        <!-- =================================================
             PAGE HEADING
        ================================================== -->

        <div class="attendance-heading">

            <div class="small-title">
                ATTENDANCE MANAGEMENT
            </div>

            <h2>
                Record <span>Attendance</span>
            </h2>

            <p>
                Scan a QR code, tap an RFID card,
                or enter the Student ID manually.
            </p>

        </div>


        <!-- =================================================
             RFID CARD
        ================================================== -->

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


        <!-- =================================================
             QR + INFORMATION
        ================================================== -->

        <div class="attendance-layout">


            <!-- QR SCANNER -->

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
                        Click <strong>Start Scanner</strong>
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
                     MANUAL ATTENDANCE
                ================================================== -->

                <div class="manual-section">

                    <div class="divider">
                        <span>OR</span>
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
                        <strong>RFID card</strong>.
                    </li>

                    <li>
                        Scan the student's
                        <strong>QR code</strong>.
                    </li>

                    <li>
                        Enter the
                        <strong>Student ID</strong>.
                    </li>

                    <li>
                        The system finds the student.
                    </li>

                    <li>
                        Student information appears
                        automatically.
                    </li>

                    <li>
                        Attendance is recorded
                        only once per day.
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

<div id="attendanceModal" class="attendance-modal hidden">
    <div class="attendance-modal-overlay"></div>
    <div class="attendance-modal-box">
        <button type="button" id="closeAttendanceModal" class="modal-close">×</button>
        <div id="modalIcon" class="modal-icon">✓</div>
        <div id="modalTitle" class="modal-title">Attendance Recorded</div>
        <div id="modalMessage" class="modal-message">Attendance successfully recorded.</div>
        <div class="student-result-card">
            <div class="student-avatar" id="modalAvatar">S</div>
            <div class="student-result-info">
                <strong id="modalStudentName">Student Name</strong>
                <span id="modalStudentId">Student ID</span>
                <span id="modalTime">Recorded time</span>
            </div>
        </div>
        <div id="modalStatus" class="modal-status success">PRESENT</div>
        <button type="button" id="modalDone" class="modal-done-btn">✓ Done</button>
    </div>
</div>

<script>
"use strict";

let qrScanner = null;
let scannerRunning = false;
let processing = false;
let rfidScanTimer = null;
const rfidScanDebounceMs = 250;

const startButton =
    document.getElementById("startScanner");

const stopButton =
    document.getElementById("stopScanner");

const scannerStatus =
    document.getElementById("scannerStatus");

const scannerMessage =
    document.getElementById("scannerMessage");

const manualStudentId =
    document.getElementById("manualStudentId");

const manualSubmit =
    document.getElementById("manualSubmit");

const rfidInput =
    document.getElementById("rfidInput");

const rfidStatus =
    document.getElementById("rfidStatus");


/* =====================================================
   RFID
===================================================== */

rfidInput.addEventListener(
    "input",
    function() {
        if (processing) {
            return;
        }

        clearTimeout(rfidScanTimer);

        rfidScanTimer = setTimeout(
            function() {
                const rfid = rfidInput.value.trim();

                if (!rfid) {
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
                    rfid_uid: rfid
                });
            },
            rfidScanDebounceMs
        );
    }
);

rfidInput.addEventListener(
    "keydown",
    function(event) {
        if (event.key !== "Enter") {
            return;
        }

        event.preventDefault();

        const rfid =
            rfidInput.value.trim();

        if (!rfid || processing) {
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
            rfid_uid: rfid
        });
    }
);


/* =====================================================
   CHECK QR LIBRARY
===================================================== */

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
            "<strong>QR scanner library could not be loaded.</strong><br>" +
            "Check your internet connection and reload the page.";

        startButton.disabled = true;

        return false;
    }

    return true;
}


/* =====================================================
   START SCANNER
===================================================== */

async function startScanner() {

    if (
        !qrLibraryAvailable() ||
        scannerRunning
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
            new Html5Qrcode("reader");


        const config = {

            fps: 10,

            qrbox: function(width, height) {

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
                facingMode: "environment"
            },

            config,

            handleQRSuccess,

            handleQRFailure
        );


        scannerRunning = true;

        startButton.disabled = true;

        stopButton.disabled = false;

        scannerStatus.textContent =
            "Scanner Active";

        scannerStatus.classList.add(
            "active"
        );

        scannerMessage.innerHTML =
            "Point the camera at the student's " +
            "<strong>QR code</strong>.";

    }

    catch(error) {

        console.error(error);

        scannerRunning = false;

        startButton.disabled = false;

        stopButton.disabled = true;

        scannerStatus.textContent =
            "Camera Error";

        scannerStatus.classList.add(
            "error"
        );

        scannerMessage.innerHTML =
            "<strong>Unable to start camera.</strong><br>" +
            "Allow camera access and try again.";
    }
}


/* =====================================================
   QR SUCCESS
===================================================== */

function handleQRSuccess(decodedText) {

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
        student_id: value
    });
}


function handleQRFailure() {
    // Normal scanning failures are ignored.
}


/* =====================================================
   STOP SCANNER
===================================================== */

async function stopScanner() {

    if (
        qrScanner &&
        scannerRunning
    ) {

        try {

            await qrScanner.stop();

            await qrScanner.clear();

        }
        catch(error) {

            console.log(error);
        }
    }

    scannerRunning = false;

    startButton.disabled = false;

    stopButton.disabled = true;

    scannerStatus.textContent =
        "Scanner Ready";

    scannerStatus.classList.remove(
        "active"
    );
}


/* =====================================================
   MANUAL STUDENT ID
===================================================== */

manualSubmit.addEventListener(
    "click",
    submitManual
);


manualStudentId.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Enter") {

            event.preventDefault();

            submitManual();
        }
    }
);


function submitManual() {

    const studentId =
        manualStudentId.value.trim();

    if (!studentId) {

        showAttendanceError(
            "Please enter a Student ID."
        );

        manualStudentId.focus();

        return;
    }

    if (processing) {
        return;
    }

    processing = true;

    manualStudentId.value = "";

    submitAttendance({
        student_id: studentId
    });
}


/* =====================================================
   SEND ATTENDANCE
===================================================== */

async function submitAttendance(fields) {

    try {

        const formData =
            new FormData();


        Object.entries(fields).forEach(
            function([key, value]) {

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
                    method: "POST",
                    body: formData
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
                "HTTP " + response.status
            );
        }


        let data;


        try {

            data =
                JSON.parse(text);

        }
        catch(error) {

            console.error(text);

            throw new Error(
                "The server returned an invalid JSON response."
            );
        }


        const isRfidScan = fields.rfid_uid !== undefined && fields.rfid_uid !== null;

    if (!data.success) {

            if (
                data.duplicate === true &&
                data.student
            ) {

                handleAttendanceResult(
                    data,
                    true,
                    isRfidScan
                );

                return;
            }


            showAttendanceError(
                data.message ||
                data.error ||
                "Unable to record attendance."
            );

            return;
        }


        handleAttendanceResult(
            data,
            data.duplicate === true,
            isRfidScan
        );

    }

    catch(error) {

        console.error(error);

        showAttendanceError(
            error.message ||
            "Could not connect to the attendance server."
        );

    }

    finally {

        processing = false;

        clearTimeout(rfidScanTimer);

        rfidStatus.textContent =
            "RFID Ready";

        rfidStatus.classList.add(
            "active"
        );


        setTimeout(
            function() {

                rfidInput.focus();

            },
            300
        );
    }
}


/* =====================================================
   RESULT PAGE
===================================================== */

const attendanceModal =
    document.getElementById("attendanceModal");

const modalIcon =
    document.getElementById("modalIcon");

const modalTitle =
    document.getElementById("modalTitle");

const modalMessage =
    document.getElementById("modalMessage");

const modalStudentName =
    document.getElementById("modalStudentName");

const modalStudentId =
    document.getElementById("modalStudentId");

const modalTime =
    document.getElementById("modalTime");

const modalAvatar =
    document.getElementById("modalAvatar");

const modalStatus =
    document.getElementById("modalStatus");

const closeAttendanceModal =
    document.getElementById("closeAttendanceModal");

const modalDone =
    document.getElementById("modalDone");

function openResultPage(
    data,
    duplicate
) {

    const student =
        data.student || {};

    const studentId =
        student.student_id ||
        student.id ||
        "";

    const studentName =
        student.name ||
        student.full_name ||
        student.student_name ||
        "Student";

    if (!studentId) {

        showAttendanceError(
            data.message ||
            "Student information was not returned."
        );

        return;
    }

    if (data.redirectToResult === true) {
        redirectToAttendanceResult(
            data.attendance_id || data.id || 0
        );
        return;
    }

    modalStudentName.textContent =
        studentName;

    modalStudentId.textContent =
        "Student ID: " + studentId;

    const now =
        new Date();

    modalTime.textContent =
        "Recorded: " +
        now.toLocaleTimeString(
            "en-PH",
            {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit"
            }
        );

    modalAvatar.textContent =
        studentName
            .charAt(0)
            .toUpperCase();

    if (duplicate === true) {

        modalIcon.textContent =
            "!";

        modalIcon.className =
            "modal-icon warning";

        modalTitle.textContent =
            "Already Recorded";

        modalMessage.textContent =
            "This student's attendance has already been recorded.";

        modalStatus.textContent =
            "ALREADY PRESENT";

        modalStatus.className =
            "modal-status duplicate";

    } else {

        modalIcon.textContent =
            "✓";

        modalIcon.className =
            "modal-icon";

        modalTitle.textContent =
            "Attendance Recorded";

        modalMessage.textContent =
            "The student's attendance has been successfully recorded.";

        modalStatus.textContent =
            "PRESENT";

        modalStatus.className =
            "modal-status success";
    }

    attendanceModal.classList.add(
        "show"
    );

    document.body.style.overflow =
        "hidden";
}


function closeAttendanceResult() {

    attendanceModal.classList.remove(
        "show"
    );

    document.body.style.overflow =
        "";

    processing = false;

    rfidInput.value = "";

    manualStudentId.value = "";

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
            rfidInput.focus();
        },
        200
    );
}


closeAttendanceModal.addEventListener(
    "click",
    closeAttendanceResult
);

modalDone.addEventListener(
    "click",
    closeAttendanceResult
);


document
    .querySelector(
        ".attendance-modal-overlay"
    )
    .addEventListener(
        "click",
        closeAttendanceResult
    );


document.addEventListener(
    "keydown",
    function(event) {
        if (
            event.key === "Escape" &&
            attendanceModal.classList.contains("show")
        ) {
            closeAttendanceResult();
        }
    }
);


function showAttendanceError(message) {

    modalIcon.textContent =
        "!";

    modalIcon.className =
        "modal-icon error";

    modalTitle.textContent =
        "Attendance Failed";

    modalMessage.textContent =
        message;

    modalStudentName.textContent =
        "Please try again";

    modalStudentId.textContent =
        "";

    modalTime.textContent =
        "";

    modalAvatar.textContent =
        "!";

    modalStatus.textContent =
        "ERROR";

    modalStatus.className =
        "modal-status error";

    attendanceModal.classList.add(
        "show"
    );

    document.body.style.overflow =
        "hidden";
}


function redirectToAttendanceResult(attendanceId) {

    if (!attendanceId || typeof attendanceId !== 'number') {
        showAttendanceError(
            'Unable to open attendance details.'
        );
        return;
    }

    window.location.href =
        'attendance_result.php?id=' +
        encodeURIComponent(attendanceId);
}


function handleAttendanceResult(
    data,
    duplicate,
    redirectToResult
) {

    if (redirectToResult) {
        data.redirectToResult = true;
        openResultPage(data, duplicate);
        return;
    }

    openResultPage(data, duplicate);
}


/* =====================================================
   BUTTONS
===================================================== */

startButton.addEventListener(
    "click",
    startScanner
);


stopButton.addEventListener(
    "click",
    stopScanner
);


/* =====================================================
   INITIALIZATION
===================================================== */

window.addEventListener(
    "load",
    function() {

        qrLibraryAvailable();

        rfidInput.focus();
    }
);


/* =====================================================
   CLEANUP
===================================================== */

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