<?php
session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/attendance_helper.php';

if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Session expired. Please log in again.'
        ]);
        exit;
    }

    header('Location: login.php');
    exit;
}

$allowedRoles = ['instructor', 'dean'];
$currentRole = strtolower($_SESSION['role'] ?? '');
if (!in_array($currentRole, $allowedRoles, true)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized access.'
        ]);
        exit;
    }

    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rfid_uid'])) {
    header('Content-Type: application/json; charset=utf-8');

    $rfidUid = trim((string)($_POST['rfid_uid'] ?? ''));
    $rfidUid = preg_replace('/\s+/', '', $rfidUid);
    $rfidUid = strtoupper($rfidUid);

    if ($rfidUid === '' || strlen($rfidUid) > 100 || !preg_match('/^[A-Z0-9]+$/', $rfidUid)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid RFID card.',
            'rfid_uid' => $rfidUid
        ]);
        exit;
    }

    $student = hams_find_student_by_rfid($conn, $rfidUid);

    if (!$student) {
        echo json_encode([
            'success' => false,
            'message' => 'RFID card is not registered.',
            'rfid_uid' => $rfidUid
        ]);
        exit;
    }

    $result = hams_record_attendance($conn, (int)$student['id'], 'RFID', 'Present');

    if (!$result['success']) {
        echo json_encode([
            'success' => false,
            'duplicate' => (bool)($result['duplicate'] ?? false),
            'message' => $result['message'] ?? 'Unable to record attendance.',
            'student_name' => $student['full_name'] ?? '',
            'student_id' => $student['student_id'] ?? '',
            'rfid_uid' => $rfidUid,
            'time' => $result['recorded_time'] ?? '',
            'status' => $result['status'] ?? 'Present'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Attendance recorded successfully.',
        'student_name' => $student['full_name'] ?? '',
        'student_id' => $student['student_id'] ?? '',
        'date' => date('F d, Y'),
        'time' => date('h:i:s A'),
        'status' => 'PRESENT',
        'method' => 'RFID',
        'rfid_uid' => $rfidUid
    ]);
    exit;
}

$todayLabel = date('F d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFID Attendance Scanner | H.A.M.S.</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f1ed;
            color: #321f1a;
        }
        .header {
            background: #5a2d22;
            color: #fff;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .brand { font-size: 20px; font-weight: 800; }
        .subtitle { font-size: 13px; color: #ead8d0; }
        .container { max-width: 820px; margin: 40px auto; padding: 0 20px; }
        .card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(50, 31, 26, 0.10);
            border: 1px solid #eaded8;
            padding: 28px;
        }
        .title { text-align: center; font-size: 26px; font-weight: 800; }
        .subtitle-text { text-align: center; color: #806d65; margin-top: 8px; }
        .reader-status {
            text-align: center; margin: 22px auto; padding: 14px; border-radius: 12px;
            background: #e9f8ef; border: 1px solid #bde5cb; color: #176b3a; font-weight: 700;
        }
        .rfid-area { margin-top: 10px; }
        .rfid-label {
            display: block; text-align: center; font-size: 13px; font-weight: 700; margin-bottom: 10px;
        }
        #rfidInput {
            width: 100%; height: 68px; border: 2px solid #cdbab1; border-radius: 14px; text-align: center;
            font-family: monospace; font-size: 26px; letter-spacing: 3px; outline: none; color: #5a2d22; background: #fffaf7;
        }
        #rfidInput:focus { border-color: #8b4a3a; box-shadow: 0 0 0 4px rgba(139,74,58,0.10); }
        .tap-message { text-align: center; margin: 18px 0; color: #806d65; font-size: 14px; }
        .result {
            display: none; margin-top: 24px; padding: 24px; border-radius: 15px; text-align: center;
        }
        .result.success { background: #e9f8ef; border: 1px solid #bde5cb; color: #176b3a; }
        .result.error { background: #fff0f0; border: 1px solid #efc2c2; color: #a32222; }
        .result.duplicate { background: #fff8e5; border: 1px solid #f1d48a; color: #805b00; }
        .result-icon { font-size: 42px; margin-bottom: 8px; }
        .result-name { font-size: 23px; font-weight: 800; margin: 8px 0; }
        .result-id { font-size: 14px; }
        .result-time { margin-top: 10px; font-size: 13px; }
        .clear-button {
            display: block; margin: 22px auto 0; padding: 12px 24px; border: none; border-radius: 9px;
            background: #5a2d22; color: #fff; font-weight: 700; cursor: pointer;
        }
        .clear-button:hover { background: #432119; }
        .footer { text-align: center; margin-top: 26px; color: #9b8880; font-size: 12px; }
        @media (max-width: 600px) { .card { padding: 20px 16px; } .title { font-size: 22px; } #rfidInput { font-size: 20px; } }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">H.A.M.S.</div>
        <div class="subtitle">BSIT 3A Hamilton Attendance System</div>
    </header>

    <main class="container">
        <section class="card">
            <div class="title">RFID Attendance Scanner</div>
            <div class="subtitle-text">Tap RFID card to record attendance.</div>
            <div class="reader-status">● RFID Reader Ready</div>

            <div class="rfid-area">
                <label class="rfid-label" for="rfidInput">RFID CARD</label>
                <input type="text" id="rfidInput" autocomplete="off" placeholder="TAP RFID CARD" autofocus>
                <div class="tap-message">Please tap your RFID card on the USB reader.</div>
            </div>

            <div id="result" class="result">
                <div id="resultIcon" class="result-icon"></div>
                <div id="resultMessage"></div>
                <div id="studentName" class="result-name"></div>
                <div id="studentId" class="result-id"></div>
                <div id="studentTime" class="result-time"></div>
            </div>

            <button type="button" class="clear-button" onclick="resetScanner()">Clear Scanner</button>
        </section>
        <div class="footer">H.A.M.S. — BSIT 3A Hamilton</div>
    </main>

    <script>
        const rfidInput = document.getElementById('rfidInput');
        const result = document.getElementById('result');
        const resultIcon = document.getElementById('resultIcon');
        const resultMessage = document.getElementById('resultMessage');
        const studentName = document.getElementById('studentName');
        const studentId = document.getElementById('studentId');
        const studentTime = document.getElementById('studentTime');
        let scanTimer = null;

        function toUpperClean(value) {
            return String(value || '').replace(/\s+/g, '').toUpperCase();
        }

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function resetScanner() {
            result.style.display = 'none';
            result.className = 'result';
            rfidInput.value = '';
            rfidInput.disabled = false;
            rfidInput.focus();
        }

        function showSuccess(data) {
            result.className = 'result success';
            result.style.display = 'block';
            resultIcon.textContent = '✓';
            resultMessage.innerHTML = escapeHtml(data.message || 'Attendance recorded successfully.');
            studentName.innerHTML = escapeHtml(data.student_name || '');
            studentId.innerHTML = 'Student ID: ' + escapeHtml(data.student_id || '');
            studentTime.innerHTML = escapeHtml(data.date || '') + ' • ' + escapeHtml(data.time || '') + ' • PRESENT';
        }

        function showDuplicate(data) {
            result.className = 'result duplicate';
            result.style.display = 'block';
            resultIcon.textContent = '⚠';
            resultMessage.innerHTML = escapeHtml(data.message || 'Attendance already recorded today.');
            studentName.innerHTML = escapeHtml(data.student_name || '');
            studentId.innerHTML = 'Student ID: ' + escapeHtml(data.student_id || '');
            studentTime.innerHTML = 'Already recorded at ' + escapeHtml(data.time || '');
        }

        function showError(data) {
            result.className = 'result error';
            result.style.display = 'block';
            resultIcon.textContent = '✕';
            resultMessage.innerHTML = escapeHtml(data.message || 'Unknown error.');
            studentName.innerHTML = '';
            studentId.innerHTML = data.rfid_uid ? 'RFID: ' + escapeHtml(data.rfid_uid) : '';
            studentTime.innerHTML = '';
        }

        rfidInput.addEventListener('input', function () {
            const cleaned = toUpperClean(this.value);
            this.value = cleaned;
            clearTimeout(scanTimer);

            if (cleaned.length > 0) {
                scanTimer = setTimeout(function () {
                    processRFID(cleaned);
                }, 250);
            }
        });

        function processRFID(uid) {
            const RFID = uid.trim().replace(/\s+/g, '').toUpperCase();
            if (!RFID) return;

            rfidInput.disabled = true;
            const formData = new FormData();
            formData.append('rfid_uid', RFID);

            fetch('rfid_attendance.php', {
                method: 'POST',
                body: formData
            })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.success) {
                    showSuccess(data);
                } else if (data.duplicate) {
                    showDuplicate(data);
                } else {
                    showError(data);
                }
            })
            .catch(function () {
                showError({ message: 'Unable to connect to H.A.M.S. server.' });
            })
            .finally(function () {
                setTimeout(function () {
                    rfidInput.value = '';
                    rfidInput.disabled = false;
                    rfidInput.focus();
                }, 1800);
            });
        }

        window.addEventListener('load', function () {
            rfidInput.focus();
        });
    </script>
</body>
</html>
