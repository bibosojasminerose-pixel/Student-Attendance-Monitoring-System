<?php

include_once __DIR__ . '/config.php';
include_once __DIR__ . '/mail_helper.php';

$to = $_GET['to'] ?? $smtpConfig['username'];

$subject = 'BSIT Attendance System - Test Email';

$body = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Email</title>
</head>
<body>
    <h2>BSIT Attendance System</h2>
    <p>
        This is a test email sent from the attendance system
        to verify SMTP settings.
    </p>
</body>
</html>
';

$cfg = $smtpConfig;
$cfg['attachments'] = [];

$res = smtp_send_mail(
    $to,
    $subject,
    $body,
    $smtpConfig['from_name'],
    $smtpConfig['from_email'],
    $cfg
);

header('Content-Type: application/json');

echo json_encode(
    $res,
    JSON_PRETTY_PRINT
);

?>