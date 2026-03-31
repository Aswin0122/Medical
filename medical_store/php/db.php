<?php
// ============================================================
// FILE: php/db.php
// PURPOSE: Database connection using MySQLi
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change if your MySQL username is different
define('DB_PASS', '');           // Change if your MySQL password is set
define('DB_NAME', 'medical_store');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

// Set charset
$conn->set_charset("utf8");
?>
