<?php

// =====================================================
// H.A.M.S.
// BSIT 3A Hamilton Attendance System
// mail_helper.php
// =====================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


// =====================================================
// LOAD PHPMailer
// =====================================================

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';


// =====================================================
// LOAD CONFIG
// =====================================================

require_once __DIR__ . '/config.php';


// =====================================================
// SEND QR EMAIL
// =====================================================

function send_qr_email(
    $recipientEmail,
    $studentName,
    $studentId,
    $section,
    $qrCode
) {

    global $smtpConfig;

    $mail = new PHPMailer(true);

    try {

        // =================================================
        // VALIDATE EMAIL
        // =================================================

        $recipientEmail = trim($recipientEmail);

        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {

            throw new Exception(
                'Invalid student email address: ' .
                $recipientEmail
            );
        }


        // =================================================
        // VALIDATE QR
        // =================================================

        $qrCode = trim($qrCode);

        if ($qrCode === '') {

            throw new Exception(
                'QR code value is empty.'
            );
        }


        // =================================================
        // SMTP SETTINGS
        // =================================================

        $mail->isSMTP();

        $mail->Host = $smtpConfig['host'];

        $mail->SMTPAuth = true;

        /*
         * IMPORTANT:
         * These are the correct array keys.
         */

        $mail->Username = $smtpConfig['username'];

        $mail->Password = $smtpConfig['password'];

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_SMTPS;

        $mail->Port =
            $smtpConfig['port'];


        // =================================================
        // SMTP DEBUG
        // =================================================

        /*
         * Keep this 0 normally.
         *
         * Change to 2 temporarily if you need
         * to troubleshoot Gmail authentication.
         */

        $mail->SMTPDebug = 0;


        // =================================================
        // CHARACTER SET
        // =================================================

        $mail->CharSet = 'UTF-8';


        // =================================================
        // SENDER
        // =================================================

        $mail->setFrom(
            $smtpConfig['from_email'],
            $smtpConfig['from_name']
        );


        // =================================================
        // RECEIVER
        // =================================================

        $mail->addAddress(
            $recipientEmail,
            $studentName
        );


        // =================================================
        // REPLY TO
        // =================================================

        $mail->addReplyTo(
            $smtpConfig['from_email'],
            $smtpConfig['from_name']
        );


        // =================================================
        // QR CODE API
        // =================================================

        /*
         * IMPORTANT:
         * This must be a normal URL.
         * Do NOT put Markdown [ ] around it.
         */

        $qrUrl =
            'https://api.qrserver.com/v1/create-qr-code/?' .
            'size=500x500&data=' .
            rawurlencode($qrCode);


        // =================================================
        // DOWNLOAD QR IMAGE
        // =================================================

        $qrImage = false;


        // =================================================
        // TRY CURL
        // =================================================

        if (function_exists('curl_init')) {

            $ch = curl_init();

            curl_setopt_array($ch, [
                CURLOPT_URL => $qrUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT =>
                    'BSIT 3A Hamilton Attendance System'
            ]);

            $qrImage = curl_exec($ch);

            $httpCode =
                curl_getinfo(
                    $ch,
                    CURLINFO_HTTP_CODE
                );

            $curlError =
                curl_error($ch);

            curl_close($ch);

            if (
                $qrImage === false ||
                $httpCode !== 200
            ) {

                $qrImage = false;

                if ($curlError !== '') {
                    error_log(
                        'QR CURL Error: ' .
                        $curlError
                    );
                }
            }
        }


        // =================================================
        // FALLBACK file_get_contents
        // =================================================

        if ($qrImage === false) {

            $context = stream_context_create([

                'http' => [

                    'method' => 'GET',

                    'timeout' => 30,

                    'header' =>
                        "User-Agent: BSIT 3A Hamilton Attendance System\r\n"
                ],

                'ssl' => [

                    'verify_peer' => true,

                    'verify_peer_name' => true
                ]
            ]);

            $qrImage = @file_get_contents(
                $qrUrl,
                false,
                $context
            );
        }


        // =================================================
        // CHECK QR IMAGE
        // =================================================

        if (
            $qrImage === false ||
            strlen($qrImage) < 100
        ) {

            throw new Exception(
                'Unable to download the QR code image.'
            );
        }


        // =================================================
        // ATTACH QR CODE
        // =================================================

        $safeStudentId =
            preg_replace(
                '/[^a-zA-Z0-9_-]/',
                '_',
                $studentId
            );

        $mail->addStringAttachment(

            $qrImage,

            'attendance_qr_' .
            $safeStudentId .
            '.png',

            PHPMailer::ENCODING_BASE64,

            'image/png'
        );


        // =================================================
        // EMAIL FORMAT
        // =================================================

        $mail->isHTML(true);


        // =================================================
        // SUBJECT
        // =================================================

        $mail->Subject =
            'Your Attendance QR Code - BSIT 3A Hamilton';


        // =================================================
        // SAFE HTML VALUES
        // =================================================

        $safeName =
            htmlspecialchars(
                $studentName,
                ENT_QUOTES,
                'UTF-8'
            );

        $safeId =
            htmlspecialchars(
                $studentId,
                ENT_QUOTES,
                'UTF-8'
            );

        $safeSection =
            htmlspecialchars(
                $section,
                ENT_QUOTES,
                'UTF-8'
            );

        $safeEmail =
            htmlspecialchars(
                $recipientEmail,
                ENT_QUOTES,
                'UTF-8'
            );

        $safeQr =
            htmlspecialchars(
                $qrCode,
                ENT_QUOTES,
                'UTF-8'
            );


        // =================================================
        // EMAIL BODY
        // =================================================

        $mail->Body = '

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>Attendance QR Code</title>

</head>

<body style="
    margin:0;
    padding:0;
    background:#f4f1ff;
    font-family:Arial,Helvetica,sans-serif;
">

<div style="
    max-width:600px;
    margin:30px auto;
    background:#ffffff;
    border-radius:15px;
    overflow:hidden;
    box-shadow:0 4px 20px rgba(0,0,0,0.08);
">

    <div style="
        background:#7c5cff;
        padding:25px;
        text-align:center;
        color:#ffffff;
    ">

        <h1 style="
            margin:0;
            font-size:24px;
        ">
            BSIT 3A HAMILTON
        </h1>

        <p>
            Student Attendance Monitoring System
        </p>

    </div>


    <div style="
        padding:30px;
    ">

        <h2 style="
            color:#4b3f72;
        ">
            Hello ' . $safeName . ',
        </h2>


        <p style="
            color:#444444;
            line-height:1.6;
        ">
            Your attendance QR code has been
            successfully generated.
        </p>


        <p style="
            color:#444444;
            line-height:1.6;
        ">
            Please save the attached QR code
            and present it when recording
            your attendance.
        </p>


        <div style="
            background:#f4f1ff;
            padding:20px;
            border-radius:10px;
            margin:20px 0;
        ">

            <p>
                <strong>Student ID:</strong><br>
                ' . $safeId . '
            </p>

            <p>
                <strong>Full Name:</strong><br>
                ' . $safeName . '
            </p>

            <p>
                <strong>Section:</strong><br>
                ' . $safeSection . '
            </p>

            <p>
                <strong>Email:</strong><br>
                ' . $safeEmail . '
            </p>

        </div>


        <div style="
            text-align:center;
            margin:30px 0;
        ">

            <h3>
                Your Attendance QR Code
            </h3>

            <p>
                The QR code is attached to this email
                as a PNG image.
            </p>

        </div>


        <div style="
            background:#f4f1ff;
            padding:15px;
            border-radius:8px;
            text-align:center;
            word-break:break-all;
        ">

            <strong>QR Value</strong>

            <br><br>

            ' . $safeQr . '

        </div>


        <p style="
            margin-top:30px;
            color:#666666;
        ">

            Thank you.

        </p>

    </div>


    <div style="
        background:#faf9ff;
        padding:20px;
        text-align:center;
        color:#777777;
        font-size:12px;
    ">

        © 2026 BSIT 3A Hamilton<br>

        Student Attendance Monitoring System

    </div>

</div>

</body>

</html>
';


        // =================================================
        // PLAIN TEXT
        // =================================================

        $mail->AltBody =
            "BSIT 3A HAMILTON\n\n" .

            "Hello " .
            $studentName .
            ",\n\n" .

            "Your attendance QR code has been generated.\n\n" .

            "Student ID: " .
            $studentId .
            "\n" .

            "Full Name: " .
            $studentName .
            "\n" .

            "Section: " .
            $section .
            "\n" .

            "Email: " .
            $recipientEmail .
            "\n\n" .

            "QR Code Value: " .
            $qrCode .
            "\n\n" .

            "The QR code is attached to this email.";


        // =================================================
        // SEND EMAIL
        // =================================================

        $mail->send();


        // =================================================
        // SUCCESS
        // =================================================

        return [
            'success' => true,
            'message' =>
                'QR code email sent successfully.',
            'email' =>
                $recipientEmail
        ];

    } catch (Exception $e) {

        error_log(
            'QR EMAIL ERROR: ' .
            $mail->ErrorInfo
        );

        return [
            'success' => false,
            'message' =>
                $mail->ErrorInfo !== ''
                ? $mail->ErrorInfo
                : $e->getMessage()
        ];
    }
}

?>