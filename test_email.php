<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);

try {

    // SMTP SETTINGS
    $mail->isSMTP();

    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;

    // YOUR GMAIL ACCOUNT
    $mail->Username = 'bibosojasminerose@gmail.com';

    // YOUR 16-CHARACTER GOOGLE APP PASSWORD
    $mail->Password = 'sqhu qseu lqzd ztrl';

    // SSL
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;

    // DEBUG
    $mail->SMTPDebug = 2;

    // SENDER
    $mail->setFrom(
        'bibosojasminerose@gmail.com',
        'BSIT 3A Hamilton Attendance System'
    );

    // TEST RECIPIENT
    $mail->addAddress(
        'bibosojasminerose@gmail.com'
    );

    // EMAIL
    $mail->isHTML(true);

    $mail->Subject =
        'TEST - BSIT 3A Hamilton Attendance System';

    $mail->Body = '
        <h2>Test Email</h2>

        <p>
            This is a test email from the
            BSIT 3A Hamilton Attendance System.
        </p>

        <p>
            If you received this message,
            Gmail SMTP is working correctly.
        </p>
    ';

    $mail->AltBody =
        'This is a test email from the BSIT 3A Hamilton Attendance System.';

    $mail->send();

    echo '<h2 style="color:green;">EMAIL SENT SUCCESSFULLY</h2>';

} catch (Exception $e) {

    echo '<h2 style="color:red;">EMAIL FAILED</h2>';

    echo '<pre>';
    echo htmlspecialchars($mail->ErrorInfo);
    echo '</pre>';
}
?>