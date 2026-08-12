<?php

require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| ENSURE ATTENDANCE DATABASE SCHEMA
|--------------------------------------------------------------------------
*/

if (!function_exists('hams_ensure_attendance_schema')) {

    function hams_ensure_attendance_schema(mysqli $conn): void
    {
        // Add RFID column to students table
        $result = $conn->query(
            "SHOW COLUMNS FROM students LIKE 'rfid_uid'"
        );

        if ($result && $result->num_rows === 0) {
            $conn->query(
                "ALTER TABLE students
                 ADD COLUMN rfid_uid VARCHAR(100) NULL UNIQUE"
            );
        }

        // Add attendance_time
        $result = $conn->query(
            "SHOW COLUMNS FROM attendance LIKE 'attendance_time'"
        );

        if ($result && $result->num_rows === 0) {
            $conn->query(
                "ALTER TABLE attendance
                 ADD COLUMN attendance_time TIME NULL"
            );
        }

        // Add method
        $result = $conn->query(
            "SHOW COLUMNS FROM attendance LIKE 'method'"
        );

        if ($result && $result->num_rows === 0) {
            $conn->query(
                "ALTER TABLE attendance
                 ADD COLUMN method VARCHAR(20) NOT NULL DEFAULT 'QR'"
            );
        }

        // Add attendance_datetime
        $result = $conn->query(
            "SHOW COLUMNS FROM attendance LIKE 'attendance_datetime'"
        );

        if ($result && $result->num_rows === 0) {
            $conn->query(
                "ALTER TABLE attendance
                 ADD COLUMN attendance_datetime DATETIME NULL"
            );
        }
    }
}


/*
|--------------------------------------------------------------------------
| FIND STUDENT BY RFID
|--------------------------------------------------------------------------
*/

if (!function_exists('hams_find_student_by_rfid')) {

    function hams_find_student_by_rfid(
        mysqli $conn,
        string $rfidUid
    ): ?array {

        // Remove spaces, tabs and new lines
        $rfidUid = trim($rfidUid);
        $rfidUid = preg_replace('/\s+/', '', $rfidUid);

        // Make RFID uppercase
        $rfidUid = strtoupper($rfidUid);

        if ($rfidUid === '') {
            return null;
        }

        $stmt = $conn->prepare(
            "SELECT
                id,
                student_id,
                full_name,
                email,
                rfid_uid,
                section,
                photo,
                qr_code
             FROM students
             WHERE rfid_uid = ?
             LIMIT 1"
        );

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param(
            's',
            $rfidUid
        );

        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();

        $student = $result
            ? $result->fetch_assoc()
            : null;

        $stmt->close();

        if (!$student) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | STUDENT PHOTO URL
        |--------------------------------------------------------------------------
        */

        $student['photo_url'] = '';

        if (!empty($student['photo'])) {

            $photoFile = basename($student['photo']);

            $photoPath = __DIR__ . '/uploads/' . $photoFile;

            if (is_file($photoPath)) {

                $student['photo_url'] =
                    'uploads/' . rawurlencode($photoFile);
            }
        }

        return $student;
    }
}


/*
|--------------------------------------------------------------------------
| RECORD ATTENDANCE
|--------------------------------------------------------------------------
*/

if (!function_exists('hams_record_attendance')) {

    function hams_record_attendance(
        mysqli $conn,
        int $studentId,
        string $method = 'QR',
        string $status = 'Present'
    ): array {

        $method = strtoupper(trim($method));

        $status = ucfirst(
            strtolower(trim($status))
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDATE METHOD
        |--------------------------------------------------------------------------
        */

        if (!in_array(
            $method,
            ['RFID', 'QR'],
            true
        )) {

            $method = 'QR';
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDATE STATUS
        |--------------------------------------------------------------------------
        */

        if (!in_array(
            $status,
            ['Present', 'Absent', 'Late'],
            true
        )) {

            $status = 'Present';
        }

        /*
        |--------------------------------------------------------------------------
        | PHILIPPINE TIME
        |--------------------------------------------------------------------------
        */

        date_default_timezone_set(
            'Asia/Manila'
        );

        $today = date('Y-m-d');

        $currentTime = date('H:i:s');

        $attendanceDateTime =
            date('Y-m-d H:i:s');


        /*
        |--------------------------------------------------------------------------
        | CHECK ATTENDANCE TIME COLUMN
        |--------------------------------------------------------------------------
        */

        $columnCheck = $conn->query(
            "SHOW COLUMNS
             FROM attendance
             LIKE 'attendance_time'"
        );

        $hasAttendanceTime =
            $columnCheck &&
            $columnCheck->num_rows > 0;


        /*
        |--------------------------------------------------------------------------
        | CHECK DUPLICATE
        |--------------------------------------------------------------------------
        */

        $dupeStmt = $conn->prepare(
            "SELECT
                id,
                attendance_time,
                attendance_datetime,
                status,
                method
             FROM attendance
             WHERE student_id = ?
             AND attendance_date = ?
             ORDER BY id DESC
             LIMIT 1"
        );

        if (!$dupeStmt) {

            return [
                'success' => false,
                'duplicate' => false,
                'message' =>
                    'Unable to check attendance history.'
            ];
        }

        $dupeStmt->bind_param(
            'is',
            $studentId,
            $today
        );

        if (!$dupeStmt->execute()) {

            $dupeStmt->close();

            return [
                'success' => false,
                'duplicate' => false,
                'message' =>
                    'Unable to check attendance history.'
            ];
        }

        $result =
            $dupeStmt->get_result();

        $existing =
            $result
            ? $result->fetch_assoc()
            : null;

        $dupeStmt->close();


        /*
        |--------------------------------------------------------------------------
        | DUPLICATE ATTENDANCE
        |--------------------------------------------------------------------------
        */

        if ($existing) {

            $priorTime =
                $existing['attendance_time']
                ?? null;

            if (
                empty($priorTime) &&
                !empty(
                    $existing['attendance_datetime']
                )
            ) {

                $timestamp = strtotime(
                    $existing['attendance_datetime']
                );

                if ($timestamp !== false) {

                    $priorTime =
                        date(
                            'h:i:s A',
                            $timestamp
                        );
                }
            }

            return [

                'success' => false,

                'duplicate' => true,

                'message' =>
                    'Attendance already recorded today.',

                'recorded_time' =>
                    $priorTime,

                'status' =>
                    $existing['status']
                    ?? 'Present',

                'method' =>
                    $existing['method']
                    ?? $method
            ];
        }


        /*
        |--------------------------------------------------------------------------
        | INSERT ATTENDANCE
        |--------------------------------------------------------------------------
        */

        if ($hasAttendanceTime) {

            $insert = $conn->prepare(
                "INSERT INTO attendance
                (
                    student_id,
                    attendance_date,
                    attendance_time,
                    attendance_datetime,
                    status,
                    method,
                    created_at
                )
                VALUES
                (?, ?, ?, ?, ?, ?, NOW())"
            );

            if (!$insert) {

                return [
                    'success' => false,
                    'duplicate' => false,
                    'message' =>
                        'Unable to prepare attendance record.'
                ];
            }

            $insert->bind_param(
                'isssss',
                $studentId,
                $today,
                $currentTime,
                $attendanceDateTime,
                $status,
                $method
            );

        } else {

            $insert = $conn->prepare(
                "INSERT INTO attendance
                (
                    student_id,
                    attendance_date,
                    attendance_datetime,
                    status,
                    method,
                    created_at
                )
                VALUES
                (?, ?, ?, ?, ?, NOW())"
            );

            if (!$insert) {

                return [
                    'success' => false,
                    'duplicate' => false,
                    'message' =>
                        'Unable to prepare attendance record.'
                ];
            }

            $insert->bind_param(
                'issss',
                $studentId,
                $today,
                $attendanceDateTime,
                $status,
                $method
            );
        }


        /*
        |--------------------------------------------------------------------------
        | EXECUTE
        |--------------------------------------------------------------------------
        */

        if (!$insert->execute()) {

            $error =
                $insert->error;

            $insert->close();

            // MySQL duplicate key
            if (
                stripos(
                    $error,
                    'Duplicate'
                ) !== false
            ) {

                return [
                    'success' => false,
                    'duplicate' => true,
                    'message' =>
                        'Attendance already recorded today.',
                    'recorded_time' =>
                        date('h:i:s A'),
                    'status' =>
                        $status,
                    'method' =>
                        $method
                ];
            }

            error_log(
                'Attendance insert error: ' .
                $error
            );

            return [
                'success' => false,
                'duplicate' => false,
                'message' =>
                    'Unable to record attendance.'
            ];
        }

        $insert->close();


        /*
        |--------------------------------------------------------------------------
        | SUCCESS
        |--------------------------------------------------------------------------
        */

        return [

            'success' => true,

            'duplicate' => false,

            'message' =>
                'Attendance recorded successfully.',

            'recorded_time' =>
                date('h:i:s A'),

            'recorded_at' =>
                $attendanceDateTime,

            'status' =>
                $status,

            'method' =>
                $method
        ];
    }
}