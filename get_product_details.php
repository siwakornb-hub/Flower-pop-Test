<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล
$conn = new mysqli("localhost", "root", "asdf4321", "Flower_db");

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if ($conn->connect_error) {
    die(json_encode(['error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้: ' . $conn->connect_error]));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // ตรวจสอบว่ามีการส่ง product_stock_id มาหรือไม่
    if (isset($_POST['product_stock_id'])) {
        $product_stock_id = $_POST['product_stock_id'];

        // ดึงข้อมูลสินค้าจากฐานข้อมูล
        $sql = "SELECT product_name, price, status FROM stock WHERE product_stock_id = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $product_stock_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();

                // ส่งข้อมูลสินค้าในรูปแบบ JSON
                echo json_encode([
                    'product_name' => $row['product_name'],
                    'price' => $row['price'],
                    'status' => $row['status']
                ]);
            } else {
                // กรณีไม่พบข้อมูลสินค้า
                echo json_encode(['error' => 'ไม่พบสินค้าตามรหัสที่เลือก']);
            }

            $stmt->close();
        } else {
            // กรณีมีข้อผิดพลาดในการเตรียม statement
            echo json_encode(['error' => 'ข้อผิดพลาดในการประมวลผลคำขอ']);
        }
    } else {
        // กรณีไม่มี product_stock_id ถูกส่งมา
        echo json_encode(['error' => 'กรุณาเลือกสินค้าก่อน']);
    }
}
?>
