```php
<?php
session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentRole = strtolower($_SESSION['role'] ?? '');
if (!in_array($currentRole, ['instructor', 'dean'], true)) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$error = '';
$studentId = trim((string)($_GET['student_id'] ?? ''));

$rfidColumnCheck = $conn->query("SHOW COLUMNS FROM students LIKE 'rfid_uid'");
if ($rfidColumnCheck && $rfidColumnCheck->num_rows === 0) {
    $conn->query("ALTER TABLE students ADD COLUMN rfid_uid VARCHAR(100) NULL UNIQUE");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = trim((string)($_POST['student_id'] ?? ''));
    $rfidUid = trim((string)($_POST['rfid_uid'] ?? ''));
    $remove = isset($_POST['remove_rfid']) && $_POST['remove_rfid'] === '1';

    if ($studentId === '') {
        $error = 'Please select a student.';
    } else {
        $studentStmt = $conn->prepare('SELECT id, student_id, full_name FROM students WHERE id = ? LIMIT 1');
        if (!$studentStmt) {
            $error = 'Unable to load student record.';
        } else {
            $studentStmt->bind_param('i', $studentId);
            $studentStmt->execute();
            $studentResult = $studentStmt->get_result();
            $studentRow = $studentResult ? $studentResult->fetch_assoc() : null;
            $studentStmt->close();

            if (!$studentRow) {
                $error = 'Student not found.';
            } elseif ($remove) {
                $update = $conn->prepare('UPDATE students SET rfid_uid = NULL WHERE id = ?');
                $update->bind_param('i', $studentRow['id']);
                if ($update->execute()) {
                    $message = 'RFID card removed successfully.';
                } else {
                    $error = 'Unable to remove RFID card.';
                }
                $update->close();
            } else {
                $rfidUid = preg_replace('/\s+/', '', $rfidUid);
                $rfidUid = strtoupper($rfidUid);

                if ($rfidUid === '' || strlen($rfidUid) > 100 || !preg_match('/^[A-Z0-9]+$/', $rfidUid)) {
                    $error = 'Invalid RFID card.';
                } else {
                    $dupe = $conn->prepare('SELECT id FROM students WHERE rfid_uid = ? AND id != ? LIMIT 1');
                    if (!$dupe) {
                        $error = 'Database check failed.';
                    } else {
                        $dupe->bind_param('si', $rfidUid, $studentRow['id']);
                        $dupe->execute();
                        $dupeResult = $dupe->get_result();
                        if ($dupeResult && $dupeResult->num_rows > 0) {
                            $error = 'RFID card is already registered to another student.';
                        } else {
                            $update = $conn->prepare('UPDATE students SET rfid_uid = ? WHERE id = ?');
                            $update->bind_param('si', $rfidUid, $studentRow['id']);
                            if ($update->execute()) {
                                $message = 'RFID card registered successfully.';
                            } else {
                                $error = 'Unable to save RFID card.';
                            }
                            $update->close();
                        }
                        $dupe->close();
                    }
                }
            }
        }
    }
}

$studentsResult = $conn->query('SELECT id, student_id, full_name, rfid_uid FROM students ORDER BY full_name ASC');
$students = $studentsResult ? $studentsResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFID Registration | H.A.M.S.</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f5f1ed; color: #321f1a; }
        .header { background: #5a2d22; color: #fff; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 20px; font-weight: 800; }
        .subtitle { font-size: 13px; color: #ead8d0; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .card { background: #fff; border-radius: 20px; padding: 28px; box-shadow: 0 15px 40px rgba(50,31,26,.10); border: 1px solid #eaded8; }
        .title { text-align: center; font-size: 26px; font-weight: 800; }
        .subtitle-text { text-align: center; color: #806d65; margin-top: 8px; }
        .alert { margin: 20px 0; padding: 14px 16px; border-radius: 12px; font-weight: 600; }
        .alert.success { background: #e9f8ef; border: 1px solid #bde5cb; color: #176b3a; }
        .alert.error { background: #fff0f0; border: 1px solid #efc2c2; color: #a32222; }
        .student-form { display: grid; gap: 18px; margin-top: 24px; }
        .form-group { display: grid; gap: 8px; }
        label { font-weight: 700; }
        select, input { width: 100%; padding: 14px 15px; border-radius: 10px; border: 1px solid #d8c7c0; font-size: 16px; }
        input:focus, select:focus { outline: none; border-color: #8b4a3a; box-shadow: 0 0 0 4px rgba(139,74,58,.10); }
        .rfid-wrap { margin-top: 6px; }
        #rfidInput { font-size: 24px; letter-spacing: 3px; text-align: center; }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 18px; }
        .btn { border: none; border-radius: 10px; padding: 12px 18px; font-weight: 700; cursor: pointer; }
        .btn-primary { background: #5a2d22; color: #fff; }
        .btn-secondary { background: #f4ecea; color: #5a2d22; }
        .btn-danger { background: #c74c4c; color: #fff; }
        .status { text-align: center; color: #806d65; margin-top: 14px; font-size: 14px; }
        @media (max-width: 600px) { .card { padding: 20px 15px; } .title { font-size: 22px; } }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">H.A.M.S.</div>
        <div class="subtitle">BSIT 3A Hamilton Attendance System</div>
    </header>

    <main class="container">
        <section class="card">
            <div class="title">Student RFID Registration</div>
            <div class="subtitle-text">Select a student and tap the RFID card to register it.</div>

            <?php if ($message !== ''): ?>
                <div class="alert success"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php elseif ($error !== ''): ?>
                <div class="alert error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" id="rfidForm" class="student-form">
                <div class="form-group">
                    <label for="studentSelect">Student</label>
                    <select id="studentSelect" name="student_id" required>
                        <option value="">Select a student</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo (int)$student['id']; ?>" <?php echo (string)$student['id'] === (string)$studentId ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group rfid-wrap">
                    <label for="rfidInput">RFID UID</label>
                    <input type="text" id="rfidInput" name="rfid_uid" autocomplete="off" placeholder="TAP RFID CARD" autofocus>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Register RFID</button>
                    <button type="button" class="btn btn-secondary" onclick="clearInput()">Clear</button>
                    <button type="submit" name="remove_rfid" value="1" class="btn btn-danger">Remove RFID</button>
                </div>
            </form>

            <div class="status">RFID registration is secure and unique per student.</div>
        </section>
    </main>

    <script>
        const rfidInput = document.getElementById('rfidInput');
        const form = document.getElementById('rfidForm');
        let scanTimer = null;

        function cleanRfid(value) {
            return String(value || '').replace(/\s+/g, '').toUpperCase();
        }

        function clearInput() {
            rfidInput.value = '';
            rfidInput.focus();
            if (scanTimer) clearTimeout(scanTimer);
        }

        rfidInput.addEventListener('input', function () {
            const value = cleanRfid(this.value);
            this.value = value;
            clearTimeout(scanTimer);
            if (value.length > 0) {
                scanTimer = setTimeout(function () {
                    form.requestSubmit();
                }, 260);
            }
        });

        rfidInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                form.requestSubmit();
            }
        });

        window.addEventListener('load', function () {
            rfidInput.focus();
        });
    </script>
</body>
</html>

.rfid-area {

    margin-top:
        25px;

}

.rfid-label {

    display:
        block;

    text-align:
        center;

    font-size:
        13px;

    font-weight:
        700;

    margin-bottom:
        10px;

}

#rfidInput {

    width:
        100%;

    height:
        65px;

    border:
        2px solid #cdbab1;

    border-radius:
        14px;

    text-align:
        center;

    font-family:
        monospace;

    font-size:
        24px;

    letter-spacing:
        3px;

    outline:
        none;

    color:
        #5a2d22;

    background:
        #fffaf7;

}

#rfidInput:focus {

    border-color:
        #8b4a3a;

    box-shadow:
        0 0 0 4px
        rgba(139,74,58,.10);

}


/* =====================================================
   TAP MESSAGE
===================================================== */

.tap-message {

    text-align:
        center;

    margin:
        18px 0;

    font-size:
        14px;

    color:
        #806d65;

}


/* =====================================================
   RESULT
===================================================== */

.result {

    display:
        none;

    margin-top:
        25px;

    padding:
        25px;

    border-radius:
        15px;

    text-align:
        center;

}

.result.success {

    background:
        #e9f8ef;

    border:
        1px solid #bde5cb;

    color:
        #176b3a;

}

.result.error {

    background:
        #fff0f0;

    border:
        1px solid #efc2c2;

    color:
        #a32222;

}

.result.duplicate {

    background:
        #fff8e5;

    border:
        1px solid #f1d48a;

    color:
        #805b00;

}

.result-icon {

    font-size:
        42px;

    margin-bottom:
        10px;

}

.result-name {

    font-size:
        23px;

    font-weight:
        800;

    margin:
        8px 0;

}

.result-id {

    font-size:
        14px;

}

.result-time {

    margin-top:
        10px;

    font-size:
        13px;

}


/* =====================================================
   BUTTON
===================================================== */

.clear-button {

    display:
        block;

    margin:
        20px auto 0;

    padding:
        11px 25px;

    border:
        none;

    border-radius:
        9px;

    background:
        #5a2d22;

    color:
        white;

    font-weight:
        700;

    cursor:
        pointer;

}

.clear-button:hover {

    background:
        #432119;

}


/* =====================================================
   FOOTER
===================================================== */

.footer {

    text-align:
        center;

    margin-top:
        25px;

    color:
        #9b8880;

    font-size:
        12px;

}


/* =====================================================
   MOBILE
===================================================== */

@media(max-width:600px) {

    .header {

        padding:
            16px 20px;

    }

    .header span {

        display:
            none;

    }

    .card {

        padding:
            25px 18px;

    }

    .title {

        font-size:
            22px;

    }

    #rfidInput {

        font-size:
            19px;

    }

}

</style>

</head>


<body>


<header class="header">

    <div class="brand">

        H.A.M.S.

    </div>

    <span>

        BSIT 3A Hamilton Attendance System

    </span>

</header>


<main class="container">


<section class="card">


    <div class="title">

        RFID Attendance Scanner

    </div>


    <div class="subtitle">

        Tap your registered RFID card to record attendance.

    </div>


    <div class="reader-status">

        ● RFID Reader Ready

    </div>


    <div class="rfid-area">


        <label
            class="rfid-label"
            for="rfidInput"
        >

            RFID CARD

        </label>


        <input
            type="text"
            id="rfidInput"
            autocomplete="off"
            placeholder="TAP RFID CARD"
            autofocus
        >


        <div class="tap-message">

            Please tap your RFID card on the USB reader.

        </div>


    </div>


    <div
        id="result"
        class="result"
    >

        <div
            id="resultIcon"
            class="result-icon"
        ></div>


        <div
            id="resultMessage"
        ></div>


        <div
            id="studentName"
            class="result-name"
        ></div>


        <div
            id="studentId"
            class="result-id"
        ></div>


        <div
            id="studentTime"
            class="result-time"
        ></div>


    </div>


    <button
        type="button"
        class="clear-button"
        onclick="resetScanner()"
    >

        Clear Scanner

    </button>


</section>


<div class="footer">

    H.A.M.S. — BSIT 3A Hamilton

</div>


</main>


<script>

/* =====================================================
   ELEMENTS
===================================================== */

const rfidInput =
    document.getElementById('rfidInput');

const result =
    document.getElementById('result');

const resultIcon =
    document.getElementById('resultIcon');

const resultMessage =
    document.getElementById('resultMessage');

const studentName =
    document.getElementById('studentName');

const studentId =
    document.getElementById('studentId');

const studentTime =
    document.getElementById('studentTime');


/* =====================================================
   RFID SCANNER
===================================================== */

let scanTimer = null;


/*
 * Most USB RFID readers act like keyboards.
 *
 * When a card is tapped, the reader types
 * the RFID UID into the input field.
 *
 * This timer waits briefly until the UID
 * has finished typing.
 */

rfidInput.addEventListener(
    'input',
    function () {

        this.value =
            this.value
                .replace(/\s+/g, '')
                .toUpperCase();


        clearTimeout(scanTimer);


        if (this.value.length > 0) {

            scanTimer =
                setTimeout(
                    function () {

                        processRFID(
                            rfidInput.value
                        );

                    },
                    250
                );

        }

    }
);


/* =====================================================
   PROCESS RFID
===================================================== */

function processRFID(uid) {

    uid =
        uid
            .trim()
            .replace(/\s+/g, '')
            .toUpperCase();


    if (!uid) {

        return;

    }


    // Prevent multiple submissions
    rfidInput.disabled = true;


    const formData =
        new FormData();

    formData.append(
        'rfid_uid',
        uid
    );


    fetch(
        'rfid_attendance.php',
        {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        }
    )

    .then(function(response) {

        return response.json();

    })

    .then(function(data) {

        if (data.success) {

            showSuccess(data);

            playSuccessSound();

        }

        else if (data.duplicate) {

            showDuplicate(data);

            playDuplicateSound();

        }

        else {

            showError(data);

            playErrorSound();

        }

    })

    .catch(function(error) {

        console.error(error);

        showError({

            message:
                'Unable to connect to H.A.M.S. server.'

        });

        playErrorSound();

    })

    .finally(function() {

        setTimeout(
            function() {

                rfidInput.value = '';

                rfidInput.disabled = false;

                rfidInput.focus();

            },
            2500
        );

    });

}


/* =====================================================
   SUCCESS
===================================================== */

function showSuccess(data) {

    result.className =
        'result success';

    result.style.display =
        'block';


    resultIcon.innerHTML =
        '✓';


    resultMessage.innerHTML =
        escapeHtml(data.message);


    studentName.innerHTML =
        escapeHtml(data.student_name);


    studentId.innerHTML =
        'Student ID: ' +
        escapeHtml(data.student_id);


    studentTime.innerHTML =
        escapeHtml(data.date) +
        ' • ' +
        escapeHtml(data.time) +
        ' • PRESENT';

}


/* =====================================================
   DUPLICATE
===================================================== */

function showDuplicate(data) {

    result.className =
        'result duplicate';

    result.style.display =
        'block';


    resultIcon.innerHTML =
        '⚠';


    resultMessage.innerHTML =
        escapeHtml(data.message);


    studentName.innerHTML =
        escapeHtml(data.student_name);


    studentId.innerHTML =
        'Student ID: ' +
        escapeHtml(data.student_id);


    studentTime.innerHTML =
        'Already recorded at ' +
        escapeHtml(data.time);

}


/* =====================================================
   ERROR
===================================================== */

function showError(data) {

    result.className =
        'result error';

    result.style.display =
        'block';


    resultIcon.innerHTML =
        '✕';


    resultMessage.innerHTML =
        escapeHtml(
            data.message ||
            'Unknown error.'
        );


    studentName.innerHTML =
        '';


    studentId.innerHTML =
        data.rfid_uid
            ? 'RFID: ' +
              escapeHtml(data.rfid_uid)
            : '';


    studentTime.innerHTML =
        '';

}


/* =====================================================
   RESET
===================================================== */

function resetScanner() {

    result.style.display =
        'none';

    result.className =
        'result';

    rfidInput.value =
        '';

    rfidInput.disabled =
        false;

    rfidInput.focus();

}


/* =====================================================
   ESCAPE HTML
===================================================== */

function escapeHtml(value) {

    const div =
        document.createElement('div');

    div.textContent =
        value ?? '';

    return div.innerHTML;

}


/* =====================================================
   SUCCESS SOUND
===================================================== */

function playSuccessSound() {

    try {

        const audioContext =
            new (
                window.AudioContext ||
                window.webkitAudioContext
            )();


        const oscillator =
            audioContext.createOscillator();

        const gain =
            audioContext.createGain();


        oscillator.frequency.value =
            900;

        oscillator.type =
            'sine';


        gain.gain.value =
            0.08;


        oscillator.connect(
            gain
        );

        gain.connect(
            audioContext.destination
        );


        oscillator.start();


        setTimeout(
            function() {

                oscillator.frequency.value =
                    1200;

            },
            100
        );


        setTimeout(
            function() {

                oscillator.stop();

            },
            220
        );

    }

    catch (e) {

        console.log(
            'Sound unavailable.'
        );

    }

}


/* =====================================================
   DUPLICATE SOUND
===================================================== */

function playDuplicateSound() {

    try {

        const audioContext =
            new (
                window.AudioContext ||
                window.webkitAudioContext
            )();


        const oscillator =
            audioContext.createOscillator();

        const gain =
            audioContext.createGain();


        oscillator.frequency.value =
            500;

        gain.gain.value =
            0.07;


        oscillator.connect(
            gain
        );

        gain.connect(
            audioContext.destination
        );


        oscillator.start();


        setTimeout(
            function() {

                oscillator.stop();

            },
            250
        );

    }

    catch (e) {}

}


/* =====================================================
   ERROR SOUND
===================================================== */

function playErrorSound() {

    try {

        const audioContext =
            new (
                window.AudioContext ||
                window.webkitAudioContext
            )();


        const oscillator =
            audioContext.createOscillator();

        const gain =
            audioContext.createGain();


        oscillator.frequency.value =
            300;

        gain.gain.value =
            0.08;


        oscillator.connect(
            gain
        );

        gain.connect(
            audioContext.destination
        );


        oscillator.start();


        setTimeout(
            function() {

                oscillator.frequency.value =
                    200;

            },
            120
        );


        setTimeout(
            function() {

                oscillator.stop();

            },
            300
        );

    }

    catch (e) {}

}


/* =====================================================
   KEEP FOCUS
===================================================== */

document.addEventListener(
    'click',
    function(event) {

        if (
            event.target.tagName !== 'BUTTON' &&
            !rfidInput.disabled
        ) {

            rfidInput.focus();

        }

    }
);


/* =====================================================
   INITIAL FOCUS
===================================================== */

window.addEventListener(
    'load',
    function() {

        rfidInput.focus();

    }
);

</script>


</body>

</html>
```
