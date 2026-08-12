<?php
$conn = new mysqli("localhost", "root", "", "bsit3a_attendance");
if ($conn->connect_error) {
    die("DB_ERROR: " . $conn->connect_error);
}
$result = $conn->query("SHOW TABLES LIKE 'attendance'");
echo "attendance_table=" . ($result->num_rows > 0 ? "yes" : "no") . PHP_EOL;
if ($result->num_rows > 0) {
    $cols = $conn->query("DESCRIBE attendance");
    while ($col = $cols->fetch_assoc()) {
        echo json_encode($col) . PHP_EOL;
    }
} else {
    echo $conn->error . PHP_EOL;
}
?>
