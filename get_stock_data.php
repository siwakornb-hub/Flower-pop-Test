<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// ตรวจสอบว่ามีการส่งค่า stock_id มาหรือไม่
if (isset($_GET['stock_id'])) {
    $stock_id = $conn->real_escape_string($_GET['stock_id']);

    // ดึงข้อมูลจากฐานข้อมูล
    $sql = "SELECT product_name, price, 
            CASE WHEN quantity > 0 THEN 'มีสินค้า' ELSE 'สินค้าหมด' END AS status 
            FROM stock WHERE product_stock_id = '$stock_id'";

    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        echo json_encode($result->fetch_assoc());
    } else {
        echo json_encode(["product_name" => "", "price" => "", "status" => ""]);
    }
}

// ปิดการเชื่อมต่อ
$conn->close();
?>
