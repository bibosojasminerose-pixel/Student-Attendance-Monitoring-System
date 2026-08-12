<?php

// =====================================================
// H.A.M.S.
// BSIT 3A Hamilton Attendance System
// enqueue_email.php
// =====================================================


// =====================================================
// CREATE MAIL QUEUE DIRECTORY
// =====================================================

function ensure_mail_queue_dir()
{
    $dir = __DIR__ . '/mail_queue';

    if (!is_dir($dir)) {

        if (!mkdir($dir, 0755, true)) {

            return false;
        }
    }

    return $dir;
}


// =====================================================
// QUEUE EMAIL
// =====================================================

function enqueue_email(
    $to,
    $subject,
    $body,
    $attachments = []
) {

    // -------------------------------------------------
    // Validate email
    // -------------------------------------------------

    $to = trim($to);

    if (
        !filter_var(
            $to,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        return [
            'success' => false,
            'message' => 'Invalid email address.'
        ];
    }


    // -------------------------------------------------
    // Queue directory
    // -------------------------------------------------

    $dir = ensure_mail_queue_dir();

    if ($dir === false) {

        return [
            'success' => false,
            'message' =>
                'Unable to create mail_queue directory.'
        ];
    }


    // -------------------------------------------------
    // Validate attachments
    // -------------------------------------------------

    $validAttachments = [];

    if (is_array($attachments)) {

        foreach ($attachments as $attachment) {

            /*
             * Supported:
             *
             * "uploads/qr.png"
             *
             * OR
             *
             * [
             *     'path' => 'uploads/qr.png',
             *     'name' => 'attendance_qr.png'
             * ]
             */

            if (is_string($attachment)) {

                $path = $attachment;

                $name = basename($attachment);

            } elseif (is_array($attachment)) {

                $path =
                    $attachment['path']
                    ?? '';

                $name =
                    $attachment['name']
                    ?? basename($path);

            } else {

                continue;
            }


            if ($path === '') {
                continue;
            }


            // -------------------------------------------------
            // Convert relative path to absolute path
            // -------------------------------------------------

            if (
                !preg_match(
                    '/^(\/|[A-Za-z]:[\\\\\/])/',
                    $path
                )
            ) {

                $path =
                    __DIR__ .
                    '/' .
                    ltrim(
                        $path,
                        '/\\'
                    );
            }


            // -------------------------------------------------
            // Check attachment exists
            // -------------------------------------------------

            if (!is_file($path)) {

                return [
                    'success' => false,
                    'message' =>
                        'Attachment not found: ' .
                        $path
                ];
            }


            $validAttachments[] = [

                'path' => $path,

                'name' => $name
            ];
        }
    }


    // -------------------------------------------------
    // Create payload
    // -------------------------------------------------

    $payload = [

        'to' =>
            $to,

        'subject' =>
            (string) $subject,

        'body' =>
            (string) $body,

        'attachments' =>
            $validAttachments,

        'created_at' =>
            date('c'),

        '_meta' => [

            'attempts' => 0,

            'last_error' => null,

            'last_attempt' => null

        ]
    ];


    // -------------------------------------------------
    // Create unique filename
    // -------------------------------------------------

    try {

        $random =
            bin2hex(
                random_bytes(8)
            );

    } catch (Exception $e) {

        $random =
            uniqid();
    }


    $filename =
        $dir .
        '/mail_' .
        date('Ymd_His') .
        '_' .
        $random .
        '.json';


    // -------------------------------------------------
    // Write queue file
    // -------------------------------------------------

    $json =
        json_encode(
            $payload,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );


    if ($json === false) {

        return [
            'success' => false,
            'message' =>
                'Unable to encode email queue data.'
        ];
    }


    $written =
        @file_put_contents(
            $filename,
            $json,
            LOCK_EX
        );


    if ($written === false) {

        return [
            'success' => false,
            'message' =>
                'Unable to write email queue file.'
        ];
    }


    // -------------------------------------------------
    // Success
    // -------------------------------------------------

    return [

        'success' => true,

        'message' =>
            'Email added to mail queue.',

        'file' =>
            $filename

    ];
}

?>