<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// รับข้อมูลรหัสสินค้า
if (isset($_POST['product_orders_id'])) {
    $product_orders_id = $_POST['product_orders_id'];

    // คิวรีข้อมูลราคา
    $sql = "SELECT price FROM stock WHERE product_stock_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $product_orders_id);
    $stmt->execute();
    $stmt->bind_result($price);
    $stmt->fetch();
    
    // ส่งกลับราคาในรูปแบบ JSON
    if ($price) {
        echo json_encode(['price' => $price]);
    } else {
        echo json_encode(['error' => 'ไม่พบข้อมูล']);
    }

    $stmt->close();
}
$conn->close();
?>
