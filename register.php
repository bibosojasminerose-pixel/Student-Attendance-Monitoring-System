```php
<?php
/**
 * ============================================================
 * H.A.M.S.
 * BSIT 3A Hamilton Attendance System
 *
 * register.php
 *
 * Purpose:
 * - Register a BSIT 3A Hamilton student
 * - Generate a unique QR code
 * - Save student information in the database
 * - Send the QR code to the student's email
 * - Display the generated QR code
 * ============================================================
 */

session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/* ============================================================
   LOAD CONFIGURATION
   ============================================================ */

require_once __DIR__ . '/config.php';


/* ============================================================
   LOAD PHPMailer
   ============================================================ */

$phpmailerFiles = [
    __DIR__ . '/PHPMailer/src/Exception.php',
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/PHPMailer/src/SMTP.php'
];

foreach ($phpmailerFiles as $file) {
    if (!file_exists($file)) {
        die(
            'PHPMailer file not found: ' .
            htmlspecialchars($file, ENT_QUOTES, 'UTF-8')
        );
    }

    require_once $file;
}


/* ============================================================
   LOAD PHP QR CODE
   ============================================================ */

$qrLibrary = __DIR__ . '/phpqrcode/qrlib.php';

if (!file_exists($qrLibrary)) {
    die(
        'PHP QR Code library not found. ' .
        'Make sure the phpqrcode folder exists.'
    );
}

require_once $qrLibrary;


/* ============================================================
   ONLY ACCEPT POST REQUEST
   ============================================================ */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}


/* ============================================================
   GET FORM DATA
   ============================================================ */

$studentId = trim($_POST['student_id'] ?? '');
$fullName  = trim($_POST['full_name'] ?? '');
$email     = trim($_POST['email'] ?? '');


/* ============================================================
   VALIDATION
   ============================================================ */

if ($studentId === '') {
    die('Please enter the student ID.');
}

if ($fullName === '') {
    die('Please enter the student full name.');
}

if ($email === '') {
    die('Please enter the student email address.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('Please enter a valid email address.');
}


/* ============================================================
   NORMALIZE DATA
   ============================================================ */

$studentId = preg_replace('/\s+/', ' ', $studentId);
$fullName  = preg_replace('/\s+/', ' ', $fullName);
$email     = strtolower($email);


/* ============================================================
   CHECK DATABASE CONNECTION
   ============================================================ */

if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Database connection is not available.');
}

if ($conn->connect_errno) {
    die(
        'Database connection failed: ' .
        htmlspecialchars(
            $conn->connect_error,
            ENT_QUOTES,
            'UTF-8'
        )
    );
}


/* ============================================================
   CHECK IF STUDENT ALREADY EXISTS
   ============================================================

   This assumes your students table contains:

   id
   student_id
   full_name
   email
   qr_code
   created_at

   If your table does not contain qr_code, remove that column
   from the INSERT section below.
   ============================================================ */

$check = $conn->prepare(
    "SELECT id, student_id, full_name, email, qr_code
     FROM students
     WHERE student_id = ?
     LIMIT 1"
);

if (!$check) {
    die(
        'Database error: ' .
        htmlspecialchars(
            $conn->error,
            ENT_QUOTES,
            'UTF-8'
        )
    );
}

$check->bind_param('s', $studentId);
$check->execute();

$result = $check->get_result();

if ($result && $result->num_rows > 0) {

    $existingStudent = $result->fetch_assoc();

    $check->close();

    die(
        'This student ID is already registered: ' .
        htmlspecialchars(
            $existingStudent['student_id'],
            ENT_QUOTES,
            'UTF-8'
        )
    );
}

$check->close();


/* ============================================================
   GENERATE UNIQUE QR TOKEN
   ============================================================ */

try {

    $qrToken =
        'HAMS-BSIT3A-' .
        strtoupper(
            bin2hex(
                random_bytes(16)
            )
        );

} catch (Throwable $e) {

    die('Unable to generate a secure QR code.');
}


/* ============================================================
   QR CODE DIRECTORY
   ============================================================ */

$qrDirectory = __DIR__ . '/qrcodes';

if (!is_dir($qrDirectory)) {

    if (!mkdir($qrDirectory, 0755, true)) {

        die(
            'Unable to create the qrcodes directory.'
        );
    }
}


/* ============================================================
   QR CODE FILE
   ============================================================ */

$qrFileName =
    $qrToken . '.png';

$qrFilePath =
    $qrDirectory . DIRECTORY_SEPARATOR . $qrFileName;

$qrWebPath =
    'qrcodes/' . rawurlencode($qrFileName);


/* ============================================================
   GENERATE QR CODE
   ============================================================ */

try {

    QRcode::png(
        $qrToken,
        $qrFilePath,
        QR_ECLEVEL_M,
        8,
        3
    );

} catch (Throwable $e) {

    die(
        'QR code generation failed: ' .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        )
    );
}


/* ============================================================
   VERIFY QR CODE
   ============================================================ */

if (!file_exists($qrFilePath)) {
    die('QR code image was not created.');
}


/* ============================================================
   SAVE STUDENT TO DATABASE
   ============================================================

   IMPORTANT:
   This uses the common structure:

   students
   - id
   - student_id
   - full_name
   - email
   - qr_code

   If your current students table has different column names,
   adjust this INSERT query.
   ============================================================ */

$stmt = $conn->prepare(
    "INSERT INTO students
    (
        student_id,
        full_name,
        email,
        qr_code
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?
    )"
);

if (!$stmt) {

    @unlink($qrFilePath);

    die(
        'Unable to prepare student registration: ' .
        htmlspecialchars(
            $conn->error,
            ENT_QUOTES,
            'UTF-8'
        )
    );
}

$stmt->bind_param(
    'ssss',
    $studentId,
    $fullName,
    $email,
    $qrToken
);


if (!$stmt->execute()) {

    @unlink($qrFilePath);

    $error = $stmt->error;

    $stmt->close();

    die(
        'Student registration failed: ' .
        htmlspecialchars(
            $error,
            ENT_QUOTES,
            'UTF-8'
        )
    );
}


$studentDatabaseId = $stmt->insert_id;

$stmt->close();


/* ============================================================
   SEND QR CODE EMAIL
   ============================================================ */

$emailSent = false;
$emailError = '';

$mail = new PHPMailer(true);

try {

    /* --------------------------------------------------------
       SMTP
       -------------------------------------------------------- */

    $mail->isSMTP();

    $mail->Host =
        $smtpConfig['host'];

    $mail->SMTPAuth =
        true;

    $mail->Username =
        $smtpConfig['username'];

    $mail->Password =
        $smtpConfig['password'];


    /* --------------------------------------------------------
       SMTP ENCRYPTION
       --------------------------------------------------------

       Port 465 = SMTPS
       Port 587 = STARTTLS
       -------------------------------------------------------- */

    if ((int)$smtpConfig['port'] === 465) {

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_SMTPS;

    } else {

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_STARTTLS;
    }


    $mail->Port =
        (int)$smtpConfig['port'];


    /* --------------------------------------------------------
       CHARACTER SET
       -------------------------------------------------------- */

    $mail->CharSet = 'UTF-8';


    /* --------------------------------------------------------
       TIMEOUT
       -------------------------------------------------------- */

    $mail->Timeout = 30;


    /* --------------------------------------------------------
       SENDER
       -------------------------------------------------------- */

    $mail->setFrom(
        $smtpConfig['from_email'],
        $smtpConfig['from_name']
    );


    /* --------------------------------------------------------
       RECIPIENT
       -------------------------------------------------------- */

    $mail->addAddress(
        $email,
        $fullName
    );


    /* --------------------------------------------------------
       ATTACH QR CODE
       -------------------------------------------------------- */

    $mail->addAttachment(
        $qrFilePath,
        'HAMS-BSIT3A-Attendance-QR.png'
    );


    /* --------------------------------------------------------
       EMBED QR CODE
       -------------------------------------------------------- */

    $mail->addEmbeddedImage(
        $qrFilePath,
        'hams_qrcode'
    );


    /* --------------------------------------------------------
       EMAIL FORMAT
       -------------------------------------------------------- */

    $mail->isHTML(true);


    $mail->Subject =
        'H.A.M.S. BSIT 3A Hamilton - Your Attendance QR Code';


    /* --------------------------------------------------------
       SAFE DISPLAY VALUES
       -------------------------------------------------------- */

    $safeStudentId =
        htmlspecialchars(
            $studentId,
            ENT_QUOTES,
            'UTF-8'
        );

    $safeName =
        htmlspecialchars(
            $fullName,
            ENT_QUOTES,
            'UTF-8'
        );

    $safeEmail =
        htmlspecialchars(
            $email,
            ENT_QUOTES,
            'UTF-8'
        );

    $safeQrToken =
        htmlspecialchars(
            $qrToken,
            ENT_QUOTES,
            'UTF-8'
        );


    /* --------------------------------------------------------
       EMAIL BODY
       -------------------------------------------------------- */

    $mail->Body = <<<HTML

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<title>H.A.M.S. Attendance QR Code</title>
</head>

<body style="
    margin:0;
    padding:0;
    background:#f4f1ee;
    font-family:Arial,Helvetica,sans-serif;
">

<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center" style="padding:30px 15px;">

<table
    width="620"
    cellpadding="0"
    cellspacing="0"
    border="0"
    style="
        max-width:620px;
        width:100%;
        background:#ffffff;
        border-radius:16px;
        overflow:hidden;
        border:1px solid #e5ddd7;
    "
>

<tr>
<td style="
    background:#5a2430;
    padding:28px;
    text-align:center;
    color:#ffffff;
">

    <div style="
        font-size:26px;
        font-weight:bold;
        margin-bottom:8px;
    ">
        H.A.M.S.
    </div>

    <div style="
        font-size:14px;
        color:#f4e7e1;
    ">
        BSIT 3A Hamilton Attendance System
    </div>

</td>
</tr>


<tr>
<td style="padding:35px 30px;">

    <h2 style="
        margin:0 0 15px;
        color:#2f1b20;
        font-size:23px;
    ">
        Registration Successful
    </h2>

    <p style="
        color:#555555;
        font-size:15px;
        line-height:1.7;
    ">
        Hello
        <strong>{$safeName}</strong>,
    </p>

    <p style="
        color:#555555;
        font-size:15px;
        line-height:1.7;
    ">
        Your student registration for the
        <strong>BSIT 3A Hamilton Attendance System</strong>
        has been successfully completed.
    </p>


    <table
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        style="
            background:#faf7f5;
            border:1px solid #e8dcd6;
            border-radius:10px;
            margin:25px 0;
        "
    >

    <tr>
    <td style="padding:18px;">

        <div style="
            color:#8a6a70;
            font-size:11px;
            font-weight:bold;
            text-transform:uppercase;
            margin-bottom:7px;
        ">
            Student ID
        </div>

        <div style="
            color:#2f1b20;
            font-size:16px;
            font-weight:bold;
        ">
            {$safeStudentId}
        </div>

    </td>
    </tr>

    <tr>
    <td style="
        padding:0 18px 18px;
    ">

        <div style="
            color:#8a6a70;
            font-size:11px;
            font-weight:bold;
            text-transform:uppercase;
            margin-bottom:7px;
        ">
            QR Code ID
        </div>

        <div style="
            color:#7b2638;
            font-size:15px;
            font-weight:bold;
            word-break:break-all;
        ">
            {$safeQrToken}
        </div>

    </td>
    </tr>

    </table>


    <div style="
        text-align:center;
        margin:30px 0;
    ">

        <div style="
            color:#555555;
            font-size:14px;
            margin-bottom:15px;
            font-weight:bold;
        ">
            YOUR ATTENDANCE QR CODE
        </div>

        <img
            src="cid:hams_qrcode"
            width="280"
            alt="H.A.M.S. Attendance QR Code"
            style="
                display:block;
                margin:auto;
                width:280px;
                max-width:100%;
                height:auto;
                border:8px solid #ffffff;
            "
        >

    </div>


    <div style="
        background:#fff8e8;
        border:1px solid #f1d99b;
        border-radius:10px;
        padding:15px;
        color:#73551a;
        font-size:13px;
        line-height:1.6;
        margin-bottom:25px;
    ">

        <strong>Important:</strong><br>

        Keep this QR code private.
        Present it when your instructor records
        your attendance.

    </div>


    <p style="
        color:#555555;
        font-size:14px;
        line-height:1.6;
    ">

        You can also download the QR code from
        the registration page.

    </p>


    <p style="
        color:#555555;
        font-size:14px;
        line-height:1.6;
    ">

        Thank you,<br>

        <strong>
            Attendance Team
        </strong>

    </p>

</td>
</tr>


<tr>
<td style="
    background:#f8f5f3;
    padding:20px;
    text-align:center;
    color:#8a7b7f;
    font-size:12px;
">

    BSIT 3A Hamilton<br>
    Student Attendance Monitoring System

</td>
</tr>

</table>

</td>
</tr>
</table>

</body>
</html>

HTML;


    /* --------------------------------------------------------
       PLAIN TEXT ALTERNATIVE
       -------------------------------------------------------- */

    $mail->AltBody =
        "BSIT 3A Hamilton Attendance System\n\n" .
        "Registration Successful\n\n" .
        "Student Name: " . $fullName . "\n" .
        "Student ID: " . $studentId . "\n" .
        "QR Code ID: " . $qrToken . "\n\n" .
        "Please keep your attendance QR code private.\n" .
        "The QR code is also attached to this email.";


    /* --------------------------------------------------------
       SEND
       -------------------------------------------------------- */

    $mail->send();

    $emailSent = true;

} catch (Exception $e) {

    $emailSent = false;

    $emailError =
        $mail->ErrorInfo;

}


/* ============================================================
   SAFE VALUES FOR HTML PAGE
   ============================================================ */

$safeStudentId =
    htmlspecialchars(
        $studentId,
        ENT_QUOTES,
        'UTF-8'
    );

$safeName =
    htmlspecialchars(
        $fullName,
        ENT_QUOTES,
        'UTF-8'
    );

$safeEmail =
    htmlspecialchars(
        $email,
        ENT_QUOTES,
        'UTF-8'
    );

$safeQrToken =
    htmlspecialchars(
        $qrToken,
        ENT_QUOTES,
        'UTF-8'
    );

$safeQR =
    htmlspecialchars(
        $qrWebPath,
        ENT_QUOTES,
        'UTF-8'
    );

$safeQRFile =
    htmlspecialchars(
        $qrFileName,
        ENT_QUOTES,
        'UTF-8'
    );


/* ============================================================
   DISPLAY PAGE
   ============================================================ */

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<meta
    name="theme-color"
    content="#5a2430"
>

<title>
    Registration Complete | H.A.M.S.
</title>


<style>

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    min-height:100vh;
    font-family:
        Inter,
        "Segoe UI",
        Arial,
        sans-serif;

    background:#f4f1ee;
    color:#2f1b20;
}

.header {
    min-height:74px;
    background:#5a2430;

    display:flex;
    align-items:center;
    justify-content:space-between;

    padding:0 7%;

    color:#ffffff;
}

.brand {
    display:flex;
    align-items:center;
    gap:12px;
}

.brand-icon {
    width:42px;
    height:42px;

    border-radius:10px;

    background:#7b3445;

    display:flex;
    align-items:center;
    justify-content:center;

    font-size:20px;
    font-weight:bold;
}

.brand-text {
    font-size:15px;
    font-weight:800;
    letter-spacing:.5px;
}

.header-status {
    color:#ead9dd;
    font-size:13px;
}

.main {
    max-width:1050px;
    margin:45px auto;
    padding:0 20px;
}

.success-banner {
    background:
        linear-gradient(
            135deg,
            #7b3445,
            #5a2430
        );

    color:#ffffff;

    border-radius:18px;

    padding:28px 32px;

    display:flex;
    align-items:center;

    gap:20px;

    margin-bottom:22px;

    box-shadow:
        0 15px 35px
        rgba(90,36,48,.18);
}

.success-check {
    width:60px;
    height:60px;

    flex-shrink:0;

    border-radius:50%;

    background:
        rgba(255,255,255,.15);

    border:
        2px solid
        rgba(255,255,255,.45);

    display:flex;
    align-items:center;
    justify-content:center;

    font-size:30px;
    font-weight:bold;
}

.success-banner h1 {
    font-size:25px;
    margin-bottom:5px;
}

.success-banner p {
    color:#f3e5e8;
    font-size:14px;
}

.content-grid {
    display:grid;

    grid-template-columns:
        1fr 1.15fr;

    gap:22px;
}

.card {
    background:#ffffff;

    border:
        1px solid
        #e6ddd8;

    border-radius:18px;

    box-shadow:
        0 10px 30px
        rgba(47,27,32,.06);
}

.details-card {
    padding:30px;
}

.card-title {
    font-size:18px;
    font-weight:800;
    margin-bottom:5px;
}

.card-description {
    color:#806f74;
    font-size:13px;
    margin-bottom:25px;
}

.info-row {
    padding:15px 0;

    border-bottom:
        1px solid
        #eee5e1;
}

.info-row:last-child {
    border-bottom:none;
}

.info-label {
    display:block;

    color:#8a777c;

    font-size:11px;
    font-weight:800;

    text-transform:uppercase;
    letter-spacing:.7px;

    margin-bottom:6px;
}

.info-value {
    color:#2f1b20;

    font-size:15px;
    font-weight:600;

    word-break:break-word;
}

.status-badge {
    display:inline-flex;

    align-items:center;
    gap:6px;

    background:#ecfdf3;
    color:#166534;

    border:
        1px solid
        #bbf7d0;

    padding:6px 11px;

    border-radius:20px;

    font-size:12px;
    font-weight:700;
}

.status-dot {
    width:7px;
    height:7px;

    background:#22c55e;

    border-radius:50%;
}

.qr-card {
    padding:30px;
    text-align:center;
}

.qr-heading {
    font-size:18px;
    font-weight:800;
}

.qr-description {
    color:#806f74;

    font-size:13px;

    margin:
        5px 0 20px;
}

.qr-box {
    width:300px;
    max-width:100%;

    margin:auto;

    padding:15px;

    background:#ffffff;

    border:
        1px solid
        #e6ddd8;

    border-radius:16px;
}

.qr-box img {
    display:block;
    width:100%;
    height:auto;
}

.code-label {
    margin-top:22px;

    color:#8a777c;

    font-size:11px;
    font-weight:800;

    text-transform:uppercase;
    letter-spacing:.8px;
}

.event-code {
    margin:
        8px auto 12px;

    padding:
        13px 15px;

    background:#faf7f5;

    border:
        1px solid
        #dbcac4;

    border-radius:10px;

    color:#7b2638;

    font-size:16px;
    font-weight:800;

    letter-spacing:.5px;

    word-break:break-all;
}

.actions {
    display:grid;

    grid-template-columns:
        repeat(2,1fr);

    gap:10px;

    margin-top:20px;
}

.btn {
    min-height:46px;

    border-radius:9px;

    border:none;

    padding:
        11px 16px;

    display:flex;

    align-items:center;
    justify-content:center;

    gap:7px;

    text-decoration:none;

    font-size:13px;
    font-weight:700;

    cursor:pointer;

    transition:.2s ease;
}

.btn:hover {
    transform:translateY(-2px);
}

.btn-primary {
    background:#7b3445;
    color:#ffffff;
}

.btn-primary:hover {
    background:#5a2430;
}

.btn-dark {
    background:#2f1b20;
    color:#ffffff;
}

.btn-light {
    background:#f6f1ef;
    color:#4a363b;

    border:
        1px solid
        #e3d8d4;
}

.btn-green {
    background:#15803d;
    color:#ffffff;
}

.btn-full {
    grid-column:1 / -1;
}

.copy-button {
    border:
        1px solid
        #d7b9c1;

    background:#fbf1f4;

    color:#7b2638;

    width:100%;
}

.copy-button.copied {
    background:#dcfce7;

    border-color:#bbf7d0;

    color:#166534;
}

.email-status {
    margin-top:22px;

    padding:15px;

    border-radius:10px;

    font-size:13px;

    line-height:1.5;
}

.email-success {
    background:#ecfdf5;

    color:#047857;

    border:
        1px solid
        #a7f3d0;
}

.email-error {
    background:#fef2f2;

    color:#b91c1c;

    border:
        1px solid
        #fecaca;
}

.notice {
    margin-top:22px;

    background:#fffbeb;

    border:
        1px solid
        #fde68a;

    color:#92400e;

    border-radius:10px;

    padding:14px;

    font-size:12px;

    line-height:1.5;
}

.footer {
    text-align:center;

    margin-top:30px;

    padding-bottom:30px;

    color:#9b898e;

    font-size:12px;
}

@media print {

    .header,
    .actions,
    .email-status,
    .notice,
    .footer {
        display:none !important;
    }

    body {
        background:#ffffff;
    }

    .main {
        margin:0;
        max-width:100%;
    }

    .card {
        box-shadow:none;
        border:1px solid #dddddd;
    }
}

@media (max-width:800px) {

    .header {
        padding:0 20px;
    }

    .header-status {
        display:none;
    }

    .main {
        margin:25px auto;
    }

    .content-grid {
        grid-template-columns:1fr;
    }

    .success-banner {
        padding:22px;
    }
}

@media (max-width:500px) {

    .brand-text {
        font-size:13px;
    }

    .success-banner {
        align-items:flex-start;
    }

    .success-check {
        width:48px;
        height:48px;

        font-size:24px;
    }

    .success-banner h1 {
        font-size:20px;
    }

    .details-card,
    .qr-card {
        padding:22px;
    }

    .event-code {
        font-size:14px;
    }

    .actions {
        grid-template-columns:1fr;
    }

    .btn-full {
        grid-column:auto;
    }
}

</style>

</head>


<body>


<header class="header">

    <div class="brand">

        <div class="brand-icon">
            ✓
        </div>

        <div class="brand-text">
            H.A.M.S. — BSIT 3A HAMILTON
        </div>

    </div>

    <div class="header-status">
        Registration Portal
    </div>

</header>


<main class="main">


<section class="success-banner">

    <div class="success-check">
        ✓
    </div>

    <div>

        <h1>
            Registration Successful
        </h1>

        <p>
            The student has been successfully registered.
            The attendance QR code has been generated.
        </p>

    </div>

</section>


<div class="content-grid">


<section class="card details-card">

    <div class="card-title">
        Student Registration
    </div>

    <div class="card-description">
        BSIT 3A Hamilton student information
    </div>


    <div class="info-row">

        <span class="info-label">
            Student ID
        </span>

        <span class="info-value">
            <?php echo $safeStudentId; ?>
        </span>

    </div>


    <div class="info-row">

        <span class="info-label">
            Full Name
        </span>

        <span class="info-value">
            <?php echo $safeName; ?>
        </span>

    </div>


    <div class="info-row">

        <span class="info-label">
            Email Address
        </span>

        <span class="info-value">
            <?php echo $safeEmail; ?>
        </span>

    </div>


    <div class="info-row">

        <span class="info-label">
            Registration ID
        </span>

        <span class="info-value">
            #<?php echo (int)$studentDatabaseId; ?>
        </span>

    </div>


    <div class="info-row">

        <span class="info-label">
            Registration Status
        </span>

        <span class="status-badge">

            <span class="status-dot"></span>

            Registered

        </span>

    </div>


    <div class="info-row">

        <span class="info-label">
            Attendance Status
        </span>

        <span class="info-value">
            Not Checked In
        </span>

    </div>


    <?php if ($emailSent): ?>

        <div class="email-status email-success">

            <strong>
                ✓ QR Code Email Sent
            </strong>

            <br>

            The attendance QR code was successfully
            sent to:

            <?php echo $safeEmail; ?>

        </div>

    <?php else: ?>

        <div class="email-status email-error">

            <strong>
                ⚠ QR Code Email Not Sent
            </strong>

            <br>

            The student was registered successfully,
            but the email could not be sent.

            <?php if ($emailError !== ''): ?>

                <br><br>

                <small>
                    <?php
                    echo htmlspecialchars(
                        $emailError,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </small>

            <?php endif; ?>

        </div>

    <?php endif; ?>


    <div class="notice">

        <strong>
            Important:
        </strong>

        Keep this QR code private.
        It is connected to this student's
        BSIT 3A Hamilton attendance record.

    </div>


</section>


<section class="card qr-card">

    <div class="qr-heading">
        Attendance QR Code
    </div>

    <div class="qr-description">

        Present this QR code when your instructor
        records your attendance.

    </div>


    <div class="qr-box">

        <img
            src="<?php echo $safeQR; ?>"
            alt="H.A.M.S. Attendance QR Code"
        >

    </div>


    <div class="code-label">
        QR Code ID
    </div>


    <div
        class="event-code"
        id="eventCode"
    >
        <?php echo $safeQrToken; ?>
    </div>


    <button
        type="button"
        class="btn copy-button"
        id="copyButton"
        onclick="copyCode()"
    >
        Copy QR Code ID
    </button>


    <div class="actions">


        <a
            href="<?php echo $safeQR; ?>"
            download="<?php echo $safeQRFile; ?>"
            class="btn btn-primary"
        >
            ↓ Download QR
        </a>


        <button
            type="button"
            onclick="window.print()"
            class="btn btn-dark"
        >
            Print
        </button>


        <a
            href="index.php"
            class="btn btn-light"
        >
            + Register Another
        </a>


        <a
            href="admin.php"
            class="btn btn-green"
        >
            Dashboard
        </a>

    </div>


</section>


</div>


<footer class="footer">

    <p>
        H.A.M.S. — BSIT 3A Hamilton Attendance System
    </p>

    <p>
        Student Attendance Monitoring System
    </p>

</footer>


</main>


<script>

function copyCode() {

    const codeElement =
        document.getElementById("eventCode");

    const button =
        document.getElementById("copyButton");

    const code =
        codeElement.innerText.trim();


    if (
        navigator.clipboard &&
        window.isSecureContext
    ) {

        navigator.clipboard
            .writeText(code)
            .then(function () {

                copiedSuccessfully();

            })
            .catch(function () {

                fallbackCopy(code);

            });

    } else {

        fallbackCopy(code);

    }

}


function fallbackCopy(text) {

    const textarea =
        document.createElement("textarea");

    textarea.value = text;

    textarea.style.position = "fixed";
    textarea.style.left = "-9999px";

    document.body.appendChild(textarea);

    textarea.focus();
    textarea.select();

    try {

        document.execCommand("copy");

        copiedSuccessfully();

    } catch (error) {

        alert(
            "Unable to copy the QR code ID. " +
            "Please copy it manually."
        );

    }

    document.body.removeChild(textarea);

}


function copiedSuccessfully() {

    const button =
        document.getElementById("copyButton");

    const original =
        button.innerHTML;

    button.innerHTML =
        "✓ QR Code ID Copied";

    button.classList.add("copied");


    setTimeout(function () {

        button.innerHTML =
            original;

        button.classList.remove("copied");

    }, 2000);

}

</script>


</body>
</html>
```
