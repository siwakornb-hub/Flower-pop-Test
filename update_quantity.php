<?php
// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// รับค่าที่ส่งมาจาก AJAX
$product_orders_id = isset($_POST['product_orders_id']) ? $_POST['product_orders_id'] : '';
$quantity = isset($_POST['quantity']) ? $_POST['quantity'] : '';

echo "Received ID: " . $product_orders_id . " with Quantity: " . $quantity; // Debugging line to check input

// ตรวจสอบว่ามีข้อมูลหรือไม่
if ($product_orders_id && is_numeric($quantity)) {
    // อัพเดทจำนวนสินค้าในฐานข้อมูล
    $sql = "UPDATE product_record SET quantity = ? WHERE product_orders_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $quantity, $product_orders_id); // "ii" คือ integer, integer
    $stmt->execute();

    // ตรวจสอบการอัพเดท
    if ($stmt->affected_rows > 0) {
        echo "จำนวนสินค้าถูกอัพเดทแล้ว";
    } else {
        echo "ไม่สามารถอัพเดทจำนวนสินค้าได้";
    }

    $stmt->close();
}

$conn->close();
?>
