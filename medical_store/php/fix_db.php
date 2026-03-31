<?php
require_once 'db.php';

echo "Checking database schema...\n";

// 1. Check if 'items' table has 'critical_level'
$res = $conn->query("SHOW COLUMNS FROM items LIKE 'critical_level'");
if ($res->num_rows == 0) {
    echo "Adding 'critical_level' to 'items' table...\n";
    $conn->query("ALTER TABLE items ADD COLUMN critical_level INT DEFAULT 10");
} else {
    echo "'critical_level' exists.\n";
}

// 2. Check if 'items' table has 'serial_number'
$res = $conn->query("SHOW COLUMNS FROM items LIKE 'serial_number'");
if ($res->num_rows == 0) {
    echo "Adding 'serial_number' to 'items' table...\n";
    $conn->query("ALTER TABLE items ADD COLUMN serial_number VARCHAR(50) UNIQUE AFTER id");
}

// 3. Check if 'items' table has 'category_name' and 'supplier_name'
$res = $conn->query("SHOW COLUMNS FROM items LIKE 'category_name'");
if ($res->num_rows == 0) {
    echo "Adding 'category_name' to 'items' table...\n";
    $conn->query("ALTER TABLE items ADD COLUMN category_name VARCHAR(100) AFTER category_id");
}

$res = $conn->query("SHOW COLUMNS FROM items LIKE 'supplier_name'");
if ($res->num_rows == 0) {
    echo "Adding 'supplier_name' to 'items' table...\n";
    $conn->query("ALTER TABLE items ADD COLUMN supplier_name VARCHAR(200) AFTER supplier_id");
}

// 4. Check 'categories' and 'suppliers' tables
$conn->query("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
)");

$conn->query("CREATE TABLE IF NOT EXISTS suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    serial_number VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    email VARCHAR(200),
    phone VARCHAR(20)
)");

echo "Database check complete.\n";
?>
