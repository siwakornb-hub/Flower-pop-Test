<?php
session_start();

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header("Location: login.php");
    exit();
}

// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ตรวจสอบว่ามีการส่งรหัสสินค้ามาหรือไม่
if (isset($_POST['product_stock_id'])) {
    $product_stock_id = $_POST['product_stock_id'];  // กำหนดค่าจาก $_POST ไปที่ตัวแปร $product_stock_id

    // เตรียมคำสั่ง SQL เพื่อลบข้อมูล
    $sql = "DELETE FROM stock WHERE product_stock_id = ?";
    $stmt = $conn->prepare($sql);  // เตรียมคำสั่ง SQL ก่อน

    if ($stmt) {
        // ผูกพารามิเตอร์และทำการลบ
        $stmt->bind_param("s", $product_stock_id);  // ผูกพารามิเตอร์ใหม่
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // ลบสำเร็จ
            header("Location: stock_list.php?status=success"); // เปลี่ยนเป็นหน้าแสดงรายการสินค้า
            exit();
        } else {
            // ไม่มีการลบหรือไม่มีข้อมูล
            echo "ไม่พบข้อมูลที่ต้องการลบ";
        }

        $stmt->close();
    } else {
        echo "เกิดข้อผิดพลาดในการลบข้อมูล";
    }
} else {
    echo "ไม่พบรหัสสินค้าที่จะลบ";
}

$conn->close();
?>
