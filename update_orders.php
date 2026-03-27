<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error]));
}

// กำหนดให้ response เป็น JSON
header("Content-Type: application/json");

// ตรวจสอบว่ามีข้อมูลที่ส่งมาหรือไม่
if (isset($_POST['product_orders_id'], $_POST['quantity'], $_POST['action'])) {
    $productOrdersId = trim($_POST['product_orders_id']);
    $quantity = intval($_POST['quantity']);
    $action = $_POST['action'];

    // ตรวจสอบค่าที่รับเข้ามา
    if (empty($productOrdersId) || $quantity <= 0 || !in_array($action, ['add', 'remove'])) {
        echo json_encode(["status" => "error", "message" => "ข้อมูลไม่ถูกต้อง!"]);
        exit;
    }

    // ดึงข้อมูลสินค้าเพื่อตรวจสอบจำนวนสต็อกก่อนอัปเดต
    $checkStockSql = "SELECT quantity FROM products WHERE product_orders_id = ?";
    $stmt = $conn->prepare($checkStockSql);
    $stmt->bind_param("s", $productOrdersId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "ไม่พบสินค้าหรือคำสั่งซื้อ!"]);
        exit;
    }

    $row = $result->fetch_assoc();
    $currentStock = intval($row['quantity']);

    // ป้องกันจำนวนสินค้า < 0
    if ($action === "remove" && $currentStock < $quantity) {
        echo json_encode(["status" => "error", "message" => "สต็อกสินค้าไม่เพียงพอ!"]);
        exit;
    }

    // ดำเนินการอัปเดตสต็อก
    if ($action === "add") {
        $updateSql = "UPDATE products SET quantity = quantity + ? WHERE product_orders_id = ?";
    } else {
        $updateSql = "UPDATE products SET quantity = quantity - ? WHERE product_orders_id = ?";
    }

    $stmt = $conn->prepare($updateSql);
    $stmt->bind_param("is", $quantity, $productOrdersId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(["status" => "success", "message" => "อัปเดตสินค้าสำเร็จ!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "ไม่สามารถอัปเดตสินค้าได้!"]);
    }

    $stmt->close();
} else {
    echo json_encode(["status" => "error", "message" => "ไม่มีข้อมูลที่ส่งมา!"]);
}

$conn->close();
?>
