<?php
session_start();

$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบก่อนเพิ่มสินค้าลงตะกร้า']);
    exit();
}

$customerId = $_SESSION['customer_id'];


if (isset($_GET['add_to_cart']) && isset($_GET['product_id'])) {
    $productId = $_GET['product_id'];

    // ตรวจสอบว่าสินค้าอยู่ในตะกร้าหรือไม่
    $sql = "SELECT quantity FROM cart WHERE customer_id = ? AND product_orders_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        echo json_encode(['success' => false, 'message' => 'SQL query preparation failed']);
        exit();
    }
    $stmt->bind_param("is", $customerId, $productId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // ถ้ามีสินค้าแล้ว ให้เพิ่มจำนวนสินค้า
        $quantity = $row['quantity'] + 1;
        $update_sql = "UPDATE cart SET quantity = ?, updated_at = NOW() WHERE customer_id = ? AND product_orders_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        if ($update_stmt === false) {
            echo json_encode(['success' => false, 'message' => 'SQL query preparation failed']);
            exit();
        }
        $update_stmt->bind_param("iis", $quantity, $customerId, $productId);
        if (!$update_stmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Failed to update cart quantity']);
            exit();
        }
    } else {
        // ถ้าไม่มี ให้เพิ่มใหม่
        $insert_sql = "INSERT INTO cart (customer_id, product_orders_id, quantity) VALUES (?, ?, 1)";
        $insert_stmt = $conn->prepare($insert_sql);
        if ($insert_stmt === false) {
            echo json_encode(['success' => false, 'message' => 'SQL query preparation failed']);
            exit();
        }
        $insert_stmt->bind_param("is", $customerId, $productId);
        if (!$insert_stmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Failed to insert product into cart']);
            exit();
        }
    }

    // Return success message
    echo json_encode(['success' => true, 'message' => 'สินค้าถูกเพิ่มลงในตะกร้าเรียบร้อยแล้ว']);
    exit();
}
?>
