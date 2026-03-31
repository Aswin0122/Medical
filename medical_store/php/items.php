<?php
// ============================================================
// FILE: php/items.php
// PURPOSE: Full CRUD operations for inventory items
// ============================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$action = $_REQUEST['action'] ?? '';

switch ($action) {

    // --------------------------------------------------------
    // GET ALL ITEMS (with optional search)
    // --------------------------------------------------------
    case 'get_all':
        $search   = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
        $category = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';

        $sql = "SELECT i.*, c.name as category_name, s.name as supplier_name 
                FROM items i
                LEFT JOIN categories c ON i.category_id = c.id
                LEFT JOIN suppliers s ON i.supplier_id = s.id
                WHERE 1=1";

        if (!empty($search)) {
            $sql .= " AND (i.name LIKE '%$search%' OR i.serial_number LIKE '%$search%' OR s.name LIKE '%$search%' OR c.name LIKE '%$search%')";
        }
        if (!empty($category)) {
            $sql .= " AND i.category_name = '$category'";
        }

        $sql .= " ORDER BY i.updated_at DESC";
        $result = $conn->query($sql);

        if (!$result) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
            break;
        }

        $items = [];
        while ($row = $result->fetch_assoc()) {
            // Add status flags
            $critical = intval($row['critical_level'] ?? 10);
            $row['is_low_stock'] = ($row['quantity'] <= $critical) ? true : false;
            $row['is_expired'] = (!empty($row['expiry_date']) && strtotime($row['expiry_date']) < time()) ? true : false;
            $row['is_expiring_soon'] = (!empty($row['expiry_date']) && strtotime($row['expiry_date']) < strtotime('+30 days') && !$row['is_expired']) ? true : false;
            
            // Handle potentially NULL names from JOIN
            $row['category_name'] = $row['category_name'] ?? 'Uncategorized';
            $row['supplier_name'] = $row['supplier_name'] ?? 'No Supplier';
            
            $items[] = $row;
        }

        echo json_encode(['status' => 'success', 'data' => $items, 'count' => count($items)]);
        break;

    // --------------------------------------------------------
    // GET SINGLE ITEM BY ID
    // --------------------------------------------------------
    case 'get_one':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
            break;
        }

        $sql = "SELECT i.*, c.name as category_name, s.name as supplier_name 
                FROM items i
                LEFT JOIN categories c ON i.category_id = c.id
                LEFT JOIN suppliers s ON i.supplier_id = s.id
                WHERE i.id = $id";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $row['category_name'] = $row['category_name'] ?? 'Uncategorized';
            $row['supplier_name'] = $row['supplier_name'] ?? 'No Supplier';
            echo json_encode(['status' => 'success', 'data' => $row]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Item not found']);
        }
        break;

    // --------------------------------------------------------
    // ADD NEW ITEM
    // --------------------------------------------------------
    case 'add':
        $serial   = $conn->real_escape_string($_POST['serial_number'] ?? '');
        $name     = $conn->real_escape_string($_POST['name'] ?? '');
        $cat_id   = intval($_POST['category_id'] ?? 0);
        $cat_name = $conn->real_escape_string($_POST['category_name'] ?? 'General');
        $quantity = intval($_POST['quantity'] ?? 0);
        $initial  = intval($_POST['initial_quantity'] ?? $quantity);
        $unit     = $conn->real_escape_string($_POST['unit'] ?? 'pcs');
        $expiry   = $conn->real_escape_string($_POST['expiry_date'] ?? '');
        $price    = floatval($_POST['price'] ?? 0);
        $sup_id   = intval($_POST['supplier_id'] ?? 0);
        $sup_name = $conn->real_escape_string($_POST['supplier_name'] ?? '');
        $critical = intval($_POST['critical_level'] ?? 10);

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Item name is required']);
            break;
        }

        $expiry_val = !empty($expiry) ? "'$expiry'" : "NULL";
        $cat_id_val = ($cat_id > 0) ? $cat_id : "NULL";
        $sup_id_val = ($sup_id > 0) ? $sup_id : "NULL";

        $sql = "INSERT INTO items (serial_number, name, category_id, category_name, quantity, initial_quantity, unit, expiry_date, price, supplier_id, supplier_name, critical_level)
                VALUES ('$serial', '$name', $cat_id_val, '$cat_name', $quantity, $initial, '$unit', $expiry_val, $price, $sup_id_val, '$sup_name', $critical)";

        if ($conn->query($sql)) {
            $new_id = $conn->insert_id;
            echo json_encode(['status' => 'success', 'message' => 'Item added successfully!', 'id' => $new_id]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add item: ' . $conn->error]);
        }
        break;

    // --------------------------------------------------------
    // UPDATE ITEM
    // --------------------------------------------------------
    case 'update':
        $id       = intval($_POST['id'] ?? 0);
        $serial   = $conn->real_escape_string($_POST['serial_number'] ?? '');
        $name     = $conn->real_escape_string($_POST['name'] ?? '');
        $cat_id   = intval($_POST['category_id'] ?? 0);
        $cat_name = $conn->real_escape_string($_POST['category_name'] ?? 'General');
        $quantity = intval($_POST['quantity'] ?? 0);
        $initial  = intval($_POST['initial_quantity'] ?? $quantity);
        $unit     = $conn->real_escape_string($_POST['unit'] ?? 'pcs');
        $expiry   = $conn->real_escape_string($_POST['expiry_date'] ?? '');
        $price    = floatval($_POST['price'] ?? 0);
        $sup_id   = intval($_POST['supplier_id'] ?? 0);
        $sup_name = $conn->real_escape_string($_POST['supplier_name'] ?? '');
        $critical = intval($_POST['critical_level'] ?? 10);

        if ($id <= 0 || empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data provided']);
            break;
        }

        $expiry_val = !empty($expiry) ? "'$expiry'" : "NULL";
        $cat_id_val = ($cat_id > 0) ? $cat_id : "NULL";
        $sup_id_val = ($sup_id > 0) ? $sup_id : "NULL";

        $sql = "UPDATE items SET
                    serial_number = '$serial',
                    name = '$name',
                    category_id = $cat_id_val,
                    category_name = '$cat_name',
                    quantity = $quantity,
                    initial_quantity = $initial,
                    unit = '$unit',
                    expiry_date = $expiry_val,
                    price = $price,
                    supplier_id = $sup_id_val,
                    supplier_name = '$sup_name',
                    critical_level = $critical
                WHERE id = $id";

        if ($conn->query($sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Item updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update: ' . $conn->error]);
        }
        break;

    // --------------------------------------------------------
    // DELETE ITEM
    // --------------------------------------------------------
    case 'delete':
        $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
            break;
        }

        if ($conn->query("DELETE FROM items WHERE id = $id")) {
            echo json_encode(['status' => 'success', 'message' => 'Item deleted successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete: ' . $conn->error]);
        }
        break;

    // --------------------------------------------------------
    // GET DASHBOARD STATS (Consolidated)
    // --------------------------------------------------------
    case 'stats':
        $total    = $conn->query("SELECT COUNT(*) as cnt FROM items")->fetch_assoc()['cnt'];
        $low      = $conn->query("SELECT COUNT(*) as cnt FROM items WHERE quantity <= critical_level")->fetch_assoc()['cnt'];
        $expired  = $conn->query("SELECT COUNT(*) as cnt FROM items WHERE expiry_date < CURDATE()")->fetch_assoc()['cnt'];
        $expiring = $conn->query("SELECT COUNT(*) as cnt FROM items WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc()['cnt'];
        $total_val_res = $conn->query("SELECT SUM(quantity * price) as val FROM items")->fetch_assoc();
        $total_val = $total_val_res['val'] ?? 0;
        
        // New stats for Vishnu's Pharmacy dashboard
        $best_supplier_res = $conn->query("SELECT supplier_name, COUNT(*) as cnt FROM items GROUP BY supplier_name ORDER BY cnt DESC LIMIT 1")->fetch_assoc();
        $best_supplier = $best_supplier_res['supplier_name'] ?? 'N/A';
        
        $total_sales_res = $conn->query("SELECT SUM(total_amount) as val FROM sales")->fetch_assoc();
        $total_sales = $total_sales_res['val'] ?? 0;
        
        $highest_sale_res = $conn->query("SELECT MAX(total_amount) as val, MAX(sale_date) as dte FROM sales")->fetch_assoc();
        $highest_sale = $highest_sale_res['val'] ?? 0;
        $highest_sale_date = $highest_sale_res['dte'] ?? '';

        echo json_encode([
            'status'        => 'success',
            'total_items'   => intval($total),
            'low_stock'     => intval($low),
            'expired'       => intval($expired),
            'expiring_soon' => intval($expiring),
            'total_value'   => round(floatval($total_val), 2),
            'best_supplier' => $best_supplier,
            'total_sales'   => round(floatval($total_sales), 2),
            'highest_sale'  => round(floatval($highest_sale), 2),
            'highest_sale_date' => $highest_sale_date
        ]);
        break;

    // --------------------------------------------------------
    // GET ALL CATEGORIES
    // --------------------------------------------------------
    case 'categories':
        $result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
        $cats = [];
        while ($row = $result->fetch_assoc()) {
            $cats[] = $row;
        }
        echo json_encode(['status' => 'success', 'data' => $cats]);
        break;

    // --------------------------------------------------------
    // GET ALL SUPPLIERS
    // --------------------------------------------------------
    case 'suppliers':
        $result = $conn->query("SELECT * FROM suppliers ORDER BY name ASC");
        $suppliers = [];
        while ($row = $result->fetch_assoc()) {
            $suppliers[] = $row;
        }
        echo json_encode(['status' => 'success', 'data' => $suppliers]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>
