<?php
require_once 'db.php';

function check_col($conn, $table, $col) {
    $res = $conn->query("SHOW COLUMNS FROM $table LIKE '$col'");
    return $res->num_rows > 0;
}

echo "Migrating Medical Store Database...\n";

// 1. Create missing tables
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

// 2. Fix 'items' table columns
if (check_col($conn, 'items', 'category') && !check_col($conn, 'items', 'category_name')) {
    echo "Renaming 'category' to 'category_name'...\n";
    $conn->query("ALTER TABLE items CHANGE category category_name VARCHAR(100)");
}

if (check_col($conn, 'items', 'supplier') && !check_col($conn, 'items', 'supplier_name')) {
    echo "Renaming 'supplier' to 'supplier_name'...\n";
    $conn->query("ALTER TABLE items CHANGE supplier supplier_name VARCHAR(200)");
}

if (!check_col($conn, 'items', 'category_id')) {
    echo "Adding 'category_id'...\n";
    $conn->query("ALTER TABLE items ADD COLUMN category_id INT AFTER name");
}

if (!check_col($conn, 'items', 'supplier_id')) {
    echo "Adding 'supplier_id'...\n";
    $conn->query("ALTER TABLE items ADD COLUMN supplier_id INT AFTER price");
}

if (!check_col($conn, 'items', 'initial_quantity')) {
    echo "Adding 'initial_quantity'...\n";
    $conn->query("ALTER TABLE items ADD COLUMN initial_quantity INT AFTER quantity");
    $conn->query("UPDATE items SET initial_quantity = quantity");
}

// 3. Migrate data to relational tables
echo "Populating categories...\n";
$res = $conn->query("SELECT DISTINCT category_name FROM items WHERE category_name IS NOT NULL");
while ($row = $res->fetch_assoc()) {
    $name = $conn->real_escape_string($row['category_name']);
    $conn->query("INSERT IGNORE INTO categories (name) VALUES ('$name')");
}

echo "Populating suppliers...\n";
$res = $conn->query("SELECT DISTINCT supplier_name FROM items WHERE supplier_name IS NOT NULL");
while ($row = $res->fetch_assoc()) {
    $name = $conn->real_escape_string($row['supplier_name']);
    $sn = "SUP-" . substr(md5($name), 0, 5);
    $conn->query("INSERT IGNORE INTO suppliers (serial_number, name) VALUES ('$sn', '$name')");
}

// 4. Link items to categories and suppliers
echo "Linking items...\n";
$conn->query("UPDATE items i JOIN categories c ON i.category_name = c.name SET i.category_id = c.id");
$conn->query("UPDATE items i JOIN suppliers s ON i.supplier_name = s.name SET i.supplier_id = s.id");

echo "Migration Complete.\n";
?>
