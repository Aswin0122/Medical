<?php
// ============================================================
// FILE: php/sales.php
// PURPOSE: Handle sales / item usage (auto-reduces stock)
// ============================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'db.php';

$action = $_REQUEST['action'] ?? '';

switch ($action) {

    // --------------------------------------------------------
    // RECORD A NEW SALE / ISSUE
    // --------------------------------------------------------
    case 'add':
        $item_id   = intval($_POST['item_id'] ?? 0);
        $qty_sold  = intval($_POST['quantity_sold'] ?? 0);
        $issued_to = $conn->real_escape_string($_POST['issued_to'] ?? '');
        $sale_date = $conn->real_escape_string($_POST['sale_date'] ?? date('Y-m-d'));
        $notes     = $conn->real_escape_string($_POST['notes'] ?? '');

        if ($item_id <= 0 || $qty_sold <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid item or quantity']);
            break;
        }

        // Check if item exists and has enough stock
        $item_result = $conn->query("SELECT id, name, quantity, price FROM items WHERE id = $item_id");
        if ($item_result->num_rows === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Item not found']);
            break;
        }

        $item = $item_result->fetch_assoc();

        if ($item['quantity'] < $qty_sold) {
            echo json_encode([
                'status'    => 'error',
                'message'   => "Not enough stock! Available: {$item['quantity']}, Requested: $qty_sold"
            ]);
            break;
        }

        $total_amount = $qty_sold * $item['price'];

        // Start transaction
        $conn->begin_transaction();

        try {
            // Insert sale record
            $sql_sale = "INSERT INTO sales (item_id, quantity_sold, total_amount, issued_to, sale_date, notes)
                         VALUES ($item_id, $qty_sold, $total_amount, '$issued_to', '$sale_date', '$notes')";
            $conn->query($sql_sale);

            // Reduce stock in items table
            $new_qty = $item['quantity'] - $qty_sold;
            $conn->query("UPDATE items SET quantity = $new_qty WHERE id = $item_id");

            $conn->commit();

            echo json_encode([
                'status'       => 'success',
                'message'      => "Sale recorded! Stock updated to $new_qty units.",
                'new_quantity' => $new_qty,
                'total_amount' => $total_amount
            ]);

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['status' => 'error', 'message' => 'Transaction failed: ' . $e->getMessage()]);
        }
        break;

    // --------------------------------------------------------
    // GET ALL SALES (with item name)
    // --------------------------------------------------------
    case 'get_all':
        $limit = intval($_GET['limit'] ?? 50);
        $sql = "SELECT s.*, i.name as item_name, i.unit
                FROM sales s
                JOIN items i ON s.item_id = i.id
                ORDER BY s.created_at DESC
                LIMIT $limit";

        $result = $conn->query($sql);
        $sales = [];
        while ($row = $result->fetch_assoc()) {
            $sales[] = $row;
        }

        echo json_encode(['status' => 'success', 'data' => $sales, 'count' => count($sales)]);
        break;

    // --------------------------------------------------------
    // GET SALES SUMMARY (for reports)
    // --------------------------------------------------------
    case 'summary':
        $total_sales   = $conn->query("SELECT COUNT(*) as cnt FROM sales")->fetch_assoc()['cnt'];
        $total_revenue = $conn->query("SELECT SUM(total_amount) as val FROM sales")->fetch_assoc()['val'];
        $today_sales   = $conn->query("SELECT COUNT(*) as cnt FROM sales WHERE sale_date = CURDATE()")->fetch_assoc()['cnt'];
        $month_sales   = $conn->query("SELECT COUNT(*) as cnt FROM sales WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())")->fetch_assoc()['cnt'];

        // Top 5 most issued items
        $top_result = $conn->query("
            SELECT i.name, SUM(s.quantity_sold) as total_issued
            FROM sales s JOIN items i ON s.item_id = i.id
            GROUP BY s.item_id
            ORDER BY total_issued DESC
            LIMIT 5
        ");
        $top_items = [];
        while ($row = $top_result->fetch_assoc()) {
            $top_items[] = $row;
        }

        echo json_encode([
            'status'        => 'success',
            'total_sales'   => intval($total_sales),
            'total_revenue' => round(floatval($total_revenue), 2),
            'today_sales'   => intval($today_sales),
            'month_sales'   => intval($month_sales),
            'top_items'     => $top_items
        ]);
        break;

    // --------------------------------------------------------
    // GET DASHBOARD CHART DATA
    // --------------------------------------------------------
    case 'chart_data':
        // Last 7 days sales
        $sales_res = $conn->query("
            SELECT sale_date, SUM(total_amount) as total 
            FROM sales 
            WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY sale_date 
            ORDER BY sale_date ASC
        ");
        $daily_sales = [];
        while ($row = $sales_res->fetch_assoc()) {
            $daily_sales[] = $row;
        }

        // Categories distribution
        $cat_res = $conn->query("
            SELECT category_name as name, COUNT(*) as count 
            FROM items 
            GROUP BY category_name
        ");
        $categories = [];
        while ($row = $cat_res->fetch_assoc()) {
            $categories[] = $row;
        }

        // Suppliers distribution
        $sup_res = $conn->query("
            SELECT supplier_name as name, COUNT(*) as count 
            FROM items 
            GROUP BY supplier_name
        ");
        $suppliers = [];
        while ($row = $sup_res->fetch_assoc()) {
            $suppliers[] = $row;
        }

        echo json_encode([
            'status'      => 'success',
            'daily_sales' => $daily_sales,
            'categories'  => $categories,
            'suppliers'   => $suppliers
        ]);
        break;

    // --------------------------------------------------------
    // DELETE A SALE RECORD
    // --------------------------------------------------------
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
            break;
        }
        if ($conn->query("DELETE FROM sales WHERE id = $id")) {
            echo json_encode(['status' => 'success', 'message' => 'Sale record deleted']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Delete failed']);
        }
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>
