<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";             // ชื่อโฮสต์ของฐานข้อมูล (โดยปกติใช้ 'localhost' ในเซิร์ฟเวอร์ท้องถิ่น)
$username = "flowerpo_db";       // ชื่อผู้ใช้ฐานข้อมูล
$password = "Tang@118";          // รหัสผ่านฐานข้อมูล
$database = "flowerpo_db";       // ชื่อฐานข้อมูลที่ต้องการเชื่อมต่อ

// สร้างการเชื่อมต่อ
$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// ดึงข้อมูลสินค้าจากฐานข้อมูล
$sql = "SELECT stock_id, stock_name, status FROM stocks";
$result = $conn->query($sql);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_order'])) {
    $customer_id = $_GET['customer_id'];
    $stock_id = $_POST['stock_id'];
    $quantity = $_POST['quantity'];

    // บันทึกการสั่งซื้อสินค้าลงฐานข้อมูล
    $sql_order = "INSERT INTO customer_orders_out (customer_id, stock_id, quantity)
                  VALUES ('$customer_id', '$stock_id', '$quantity')";

    if ($conn->query($sql_order) === TRUE) {
        echo "Order placed successfully!";
    } else {
        echo "Error: " . $sql_order . "<br>" . $conn->error;
    }
}
?>