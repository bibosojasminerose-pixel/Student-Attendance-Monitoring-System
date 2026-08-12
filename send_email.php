<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

function sendQRCodeEmail(
    $recipientEmail,
    $studentName,
    $studentId,
    $qrFile
) {

    $mail = new PHPMailer(true);

    try {

        // =================================================
        // SMTP
        // =================================================

        $mail->isSMTP();

        $mail->Host = $smtpConfig['host'];

        $mail->SMTPAuth = true;

        $mail->Username = $smtpConfig['username'];

        $mail->Password = $smtpConfig['password'];

        // Gmail port 465 = SSL
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;

        $mail->Port = 465;


        // =================================================
        // SENDER
        // =================================================

        $mail->setFrom(
            $smtpConfig['bibosojasminerose@gmail.com'],
            $smtpConfig['bsit3a hamilton attendance system']
        );


        // =================================================
        // RECIPIENT
        // =================================================

        $mail->addAddress(
            $recipientEmail,
            $studentName
        );


        // =================================================
        // QR CODE ATTACHMENT
        // =================================================

        if (!empty($qrFile) && file_exists($qrFile)) {

            $mail->addAttachment(
                $qrFile,
                'Student_QR_' . $studentId . '.png'
            );

        }


        // =================================================
        // EMAIL CONTENT
        // =================================================

        $mail->isHTML(true);

        $mail->Subject =
            'BSIT 3A Attendance System - Student QR Code';


        $mail->Body = '

        <div style="
            font-family: Arial, sans-serif;
            padding: 20px;
        ">

            <h2>
                H.A.M.S. Student Attendance System
            </h2>

            <p>
                Hello <strong>' .
                htmlspecialchars($studentName) .
                '</strong>,
            </p>

            <p>
                Your student attendance QR code
                has been generated.
            </p>

            <p>
                <strong>Student ID:</strong> ' .
                htmlspecialchars($studentId) .
            '</p>

            <p>
                Please see the attached QR code.
            </p>

            <p>
                Thank you.
            </p>

        </div>

        ';


        $mail->AltBody =
            "Student Attendance QR Code\n\n" .
            "Student: " . $studentName . "\n" .
            "Student ID: " . $studentId;


        // =================================================
        // SEND
        // =================================================

        $mail->send();

        return true;

    } catch (Exception $e) {

        return $mail->ErrorInfo;

    }
}