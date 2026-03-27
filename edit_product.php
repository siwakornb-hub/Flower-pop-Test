<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if ($conn->connect_error) {
    die("การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// ตรวจสอบว่ามีการส่งฟอร์มมาหรือไม่
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับข้อมูลจากฟอร์ม
    $productOrdersId = $_POST['product_orders_id'];  // รหัสสินค้าที่ต้องการอัปเดต
    $productName = $_POST['product_name'];            // ชื่อสินค้าที่อัปเดต
    $description = $_POST['description'];             // คำอธิบายสินค้าที่อัปเดต
    $price = $_POST['price'];                         // ราคาสินค้าที่อัปเดต

    // ตรวจสอบข้อมูลเบื้องต้น (ตรวจสอบว่าไม่ว่าง)
    if (empty($productOrdersId) || empty($productName) || empty($description) || empty($price)) {
        echo "กรุณากรอกข้อมูลให้ครบทุกช่อง!";
    } else {
        // เตรียมคำสั่ง SQL เพื่ออัปเดตข้อมูลสินค้า
        $sql = "UPDATE products SET product_name = ?, description = ?, price = ? WHERE product_orders_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('ssdi', $productName, $description, $price, $productOrdersId);

            // เรียกใช้งานคำสั่ง SQL
            if ($stmt->execute()) {
                echo "อัปเดตสินค้าสำเร็จ!";
                header("Location: product_record.php");  // รีไดเรกไปยังหน้าแสดงสินค้า
                exit(); // หยุดการทำงานหลังจากรีไดเรก
            } else {
                echo "เกิดข้อผิดพลาดในการอัปเดตข้อมูล: " . $stmt->error;
            }

            // ปิดการใช้งานคำสั่งเตรียม
            $stmt->close();
        } else {
            echo "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL: " . $conn->error;
        }
    }
}

// ปิดการเชื่อมต่อฐานข้อมูล
$conn->close();
?>
