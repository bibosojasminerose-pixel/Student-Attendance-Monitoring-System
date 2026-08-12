```php
<?php

// =====================================================
// H.A.M.S.
// BSIT 3A Hamilton Attendance System
// config.php
// =====================================================


// =====================================================
// DATABASE CONFIGURATION
// =====================================================

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'bsit3a_attendance';


// =====================================================
// DATABASE CONNECTION
// =====================================================

$conn = new mysqli(
    $db_host,
    $db_user,
    $db_pass,
    $db_name
);

if ($conn->connect_error) {

    die(
        'Database connection failed: ' .
        $conn->connect_error
    );

}

$conn->set_charset('utf8mb4');


// =====================================================
// GMAIL SMTP CONFIGURATION
// =====================================================
//
// Gmail SMTP settings:
//
// Host       : smtp.gmail.com
// Port       : 465
// Encryption : SSL / SMTPS
//
// IMPORTANT:
// Use a Google App Password.
// Do NOT use your normal Gmail password.
//
// Generate a NEW App Password because the previous
// password was exposed.
// =====================================================

$smtpConfig = [

    'host' => 'smtp.gmail.com',

    'port' => 465,

    'username' => 'bibosojasminerose@gmail.com',

    'password' => 'atukuzrgsabqtqij',

    'from_email' => 'bibosojasminerose@gmail.com',

    'from_name' => 'BSIT 3A Hamilton Attendance System'

];


// =====================================================
// UPLOAD DIRECTORY
// =====================================================

if (!defined('UPLOADS_DIR')) {

    define(
        'UPLOADS_DIR',
        __DIR__ . '/uploads'
    );

}


// =====================================================
// CREATE UPLOAD DIRECTORY
// =====================================================

if (!is_dir(UPLOADS_DIR)) {

    if (!mkdir(UPLOADS_DIR, 0755, true)) {

        die(
            'Error: Unable to create uploads directory.'
        );

    }

}


// =====================================================
// CHECK UPLOAD DIRECTORY
// =====================================================

if (!is_writable(UPLOADS_DIR)) {

    @chmod(
        UPLOADS_DIR,
        0755
    );

}


// =====================================================
// VERIFY SMTP CONFIGURATION
// =====================================================

if (
    empty($smtpConfig['host']) ||
    empty($smtpConfig['username']) ||
    empty($smtpConfig['password'])
) {

    die(
        'SMTP configuration is incomplete. ' .
        'Please check config.php.'
    );

}


// =====================================================
// END CONFIGURATION
// =====================================================

?>
```
