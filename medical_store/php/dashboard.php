<?php
// ============================================================
// FILE: php/dashboard.php
// PURPOSE: Consolidated stats for the main dashboard
// ============================================================

require_once 'db.php';
header('Content-Type: application/json');

// 1. Top Cards Stats
$total_items    = $conn->query("SELECT COUNT(*) as cnt FROM items")->fetch_assoc()['cnt'];
$low_stock      = $conn->query("SELECT COUNT(*) as cnt FROM items WHERE quantity <= critical_level")->fetch_assoc()['cnt'];

$best_supplier_res = $conn->query("SELECT supplier_name, COUNT(*) as cnt FROM items GROUP BY supplier_name ORDER BY cnt DESC LIMIT 1")->fetch_assoc();
$best_supplier = $best_supplier_res['supplier_name'] ?? 'N/A';

$total_sales_res = $conn->query("SELECT SUM(total_amount) as val FROM sales")->fetch_assoc();
$total_sales = $total_sales_res['val'] ?? 0;

$highest_sale_res = $conn->query("SELECT MAX(total_amount) as val, MAX(sale_date) as dte FROM sales")->fetch_assoc();
$highest_sale = $highest_sale_res['val'] ?? 0;
$highest_sale_date = $highest_sale_res['dte'] ?? 'N/A';

// 2. Daily Sales Chart (Last 7 days)
$sales_res = $conn->query("
    SELECT sale_date, SUM(total_amount) as total 
    FROM sales 
    WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY sale_date 
    ORDER BY sale_date ASC
");
$daily_sales_chart = [];
while ($row = $sales_res->fetch_assoc()) {
    $daily_sales_chart[] = $row;
}

// 3. Category Distribution Chart
$cat_res = $conn->query("
    SELECT category_name as name, COUNT(*) as count 
    FROM items 
    GROUP BY category_name
");
$category_chart = [];
while ($row = $cat_res->fetch_assoc()) {
    $category_chart[] = $row;
}

// 4. Supplier Distribution Chart
$sup_res = $conn->query("
    SELECT supplier_name as name, COUNT(*) as count 
    FROM items 
    GROUP BY supplier_name
");
$supplier_chart = [];
while ($row = $sup_res->fetch_assoc()) {
    $supplier_chart[] = $row;
}

echo json_encode([
    'status' => 'success',
    'cards' => [
        'total_items' => intval($total_items),
        'low_stock' => intval($low_stock),
        'best_supplier' => $best_supplier,
        'total_sales' => round(floatval($total_sales), 2),
        'highest_sale' => round(floatval($highest_sale), 2),
        'highest_sale_date' => $highest_sale_date
    ],
    'charts' => [
        'daily_sales' => $daily_sales_chart,
        'categories' => $category_chart,
        'suppliers' => $supplier_chart
    ]
]);
?>
