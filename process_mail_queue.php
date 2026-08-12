<?php

// =====================================================
// H.A.M.S.
// BSIT 3A Hamilton Attendance System
// process_mail_queue.php
// =====================================================

require_once __DIR__ . '/config.php';


// =====================================================
// LOAD PHPMailer
// =====================================================

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


// =====================================================
// MAIL QUEUE DIRECTORY
// =====================================================

$dir = __DIR__ . '/mail_queue';


// =====================================================
// CREATE DIRECTORY IF NEEDED
// =====================================================

if (!is_dir($dir)) {

    if (!mkdir($dir, 0755, true)) {

        echo "Unable to create mail queue directory.\n";
        exit;
    }

    echo "Mail queue directory created.\n";
    exit;
}


// =====================================================
// GET QUEUED EMAILS
// =====================================================

$files = glob($dir . '/mail_*.json');

if (!$files) {

    echo "Mail queue empty.\n";
    exit;
}


// =====================================================
// PROCESS EACH EMAIL
// =====================================================

foreach ($files as $file) {

    // -------------------------------------------------
    // READ FILE
    // -------------------------------------------------

    $content = @file_get_contents($file);

    if ($content === false) {

        echo "Unable to read: " .
             basename($file) .
             "\n";

        continue;
    }


    // -------------------------------------------------
    // DECODE JSON
    // -------------------------------------------------

    $payload = json_decode(
        $content,
        true
    );


    if (
        !is_array($payload) ||
        empty($payload['to'])
    ) {

        echo "Invalid queue file: " .
             basename($file) .
             "\n";

        @unlink($file);

        continue;
    }


    // -------------------------------------------------
    // EMAIL INFORMATION
    // -------------------------------------------------

    $recipient =
        trim($payload['to']);

    $subject =
        $payload['subject']
        ?? 'BSIT 3A Hamilton Attendance System';

    $body =
        $payload['body']
        ?? '';


    // -------------------------------------------------
    // ATTACHMENTS
    // -------------------------------------------------

    $attachments =
        $payload['attachments']
        ?? [];


    // -------------------------------------------------
    // CREATE PHPMailer
    // -------------------------------------------------

    $mail = new PHPMailer(true);


    try {

        // =================================================
        // SMTP
        // =================================================

        $mail->isSMTP();

        $mail->Host =
            $smtpConfig['host'];

        $mail->SMTPAuth = true;

        $mail->Username =
            $smtpConfig['username'];

        $mail->Password =
            $smtpConfig['password'];

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_SMTPS;

        $mail->Port =
            $smtpConfig['port'];

        $mail->SMTPDebug = 0;

        $mail->CharSet = 'UTF-8';


        // =================================================
        // SENDER
        // =================================================

        $mail->setFrom(
            $smtpConfig['from_email'],
            $smtpConfig['from_name']
        );


        // =================================================
        // RECIPIENT
        // =================================================

        if (
            !filter_var(
                $recipient,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            throw new Exception(
                'Invalid recipient email: ' .
                $recipient
            );
        }

        $mail->addAddress($recipient);


        // =================================================
        // SUBJECT
        // =================================================

        $mail->Subject = $subject;


        // =================================================
        // BODY
        // =================================================

        $mail->isHTML(true);

        $mail->Body = $body;

        $mail->AltBody =
            strip_tags($body);


        // =================================================
        // ATTACHMENTS
        // =================================================

        if (is_array($attachments)) {

            foreach ($attachments as $attachment) {

                /*
                 * Supported formats:
                 *
                 * "path/to/file.png"
                 *
                 * OR
                 *
                 * [
                 *     "path" => "path/to/file.png",
                 *     "name" => "qr.png"
                 * ]
                 */

                if (is_string($attachment)) {

                    $attachmentPath =
                        $attachment;

                    $attachmentName =
                        basename($attachment);

                } elseif (is_array($attachment)) {

                    $attachmentPath =
                        $attachment['path']
                        ?? '';

                    $attachmentName =
                        $attachment['name']
                        ?? basename(
                            $attachmentPath
                        );

                } else {

                    continue;
                }


                // -------------------------------------------------
                // Convert relative path to absolute path
                // -------------------------------------------------

                if (
                    $attachmentPath !== '' &&
                    !preg_match(
                        '/^(\/|[A-Za-z]:[\\\\\/])/',
                        $attachmentPath
                    )
                ) {

                    $attachmentPath =
                        __DIR__ .
                        '/' .
                        ltrim(
                            $attachmentPath,
                            '/\\'
                        );
                }


                // -------------------------------------------------
                // Check attachment
                // -------------------------------------------------

                if (
                    $attachmentPath !== '' &&
                    is_file($attachmentPath)
                ) {

                    $mail->addAttachment(
                        $attachmentPath,
                        $attachmentName
                    );

                } else {

                    error_log(
                        'Mail queue attachment not found: ' .
                        $attachmentPath
                    );
                }
            }
        }


        // =================================================
        // SEND
        // =================================================

        $mail->send();


        // =================================================
        // SUCCESS
        // =================================================

        echo "Sent: " .
             $recipient .
             "\n";


        // Remove queue file

        @unlink($file);


    } catch (Exception $e) {

        // =================================================
        // FAILURE
        // =================================================

        $errorMessage =
            $mail->ErrorInfo !== ''
            ? $mail->ErrorInfo
            : $e->getMessage();


        echo "Failed to send to " .
             $recipient .
             ": " .
             $errorMessage .
             "\n";


        error_log(
            'MAIL QUEUE ERROR: ' .
            $recipient .
            ' - ' .
            $errorMessage
        );


        // =================================================
        // ATTEMPT COUNTER
        // =================================================

        $meta =
            $payload['_meta']
            ?? [
                'attempts' => 0
            ];

        $meta['attempts'] =
            ($meta['attempts'] ?? 0) + 1;

        $meta['last_error'] =
            $errorMessage;

        $meta['last_attempt'] =
            date('Y-m-d H:i:s');

        $payload['_meta'] =
            $meta;


        // =================================================
        // MAXIMUM ATTEMPTS
        // =================================================

        if ($meta['attempts'] >= 5) {

            $failedDir =
                $dir . '/failed';

            if (!is_dir($failedDir)) {

                @mkdir(
                    $failedDir,
                    0755,
                    true
                );
            }


            $failedFile =
                $failedDir .
                '/' .
                basename($file);


            @file_put_contents(
                $failedFile,
                json_encode(
                    $payload,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES
                )
            );


            @unlink($file);


            echo "Moved to failed queue: " .
                 basename($file) .
                 "\n";

        } else {

            // -------------------------------------------------
            // Save for retry
            // -------------------------------------------------

            @file_put_contents(
                $file,
                json_encode(
                    $payload,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES
                )
            );
        }
    }
}


echo "Mail queue processing completed.\n";

?>