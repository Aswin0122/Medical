<?php
require_once 'db.php';
$res = $conn->query("DESCRIBE items");
$cols = [];
while($row = $res->fetch_assoc()) $cols[] = $row['Field'];
echo "Columns in 'items': " . implode(", ", $cols) . "\n";

$res = $conn->query("SHOW TABLES");
$tables = [];
while($row = $res->fetch_row()) $tables[] = $row[0];
echo "Tables in database: " . implode(", ", $tables) . "\n";
?>
