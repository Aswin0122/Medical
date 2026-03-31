<?php
// ============================================================
// FILE: php/suppliers.php
// PURPOSE: CRUD operations for suppliers
// ============================================================

require_once 'db.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

if ($action === 'get_all') {
    $result = $conn->query("SELECT * FROM suppliers ORDER BY id DESC");
    $suppliers = [];
    while ($row = $result->fetch_assoc()) {
        $suppliers[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $suppliers]);
}

elseif ($action === 'add') {
    $serial = $_POST['serial_number'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    $stmt = $conn->prepare("INSERT INTO suppliers (serial_number, name, email, phone) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $serial, $name, $email, $phone);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Supplier added successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to add supplier: ' . $conn->error]);
    }
}

elseif ($action === 'update') {
    $id = $_POST['id'];
    $serial = $_POST['serial_number'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    $stmt = $conn->prepare("UPDATE suppliers SET serial_number = ?, name = ?, email = ?, phone = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $serial, $name, $email, $phone, $id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Supplier updated successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update supplier: ' . $conn->error]);
    }
}

elseif ($action === 'delete') {
    $id = $_POST['id'];
    $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Supplier deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete supplier']);
    }
}
?>
