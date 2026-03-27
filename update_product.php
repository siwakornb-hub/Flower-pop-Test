<?php
// เชื่อมต่อฐานข้อมูล
include('config.php');

// ตรวจสอบว่ามีการส่งข้อมูลผ่าน POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับค่าจากฟอร์ม
    $product_orders_id = $_POST['product_orders_id']; // รหัสสินค้า
    $product_name = $_POST['product_name']; // ชื่อสินค้า
    $description = $_POST['description']; // คำอธิบายสินค้า
    $price = $_POST['price']; // ราคา
    $note = $_POST['note']; // หมายเหตุ

    // ตรวจสอบว่ามีข้อมูลครบหรือไม่
    if (empty($product_orders_id) || empty($product_name) || empty($description) || empty($price)) {
        echo "กรุณากรอกข้อมูลให้ครบถ้วน";
    } else {
        // การอัปเดตข้อมูลสินค้า
        $sql = "UPDATE products SET product_name = ?, description = ?, price = ?, note = ? WHERE product_orders_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            // ผูกค่าพารามิเตอร์
            $stmt->bind_param("sssss", $product_name, $description, $price, $note, $product_orders_id);

            // Execute query
            if ($stmt->execute()) {
                // ตรวจสอบการอัปโหลดรูปภาพ
                if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
                    // ตรวจสอบชนิดไฟล์
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                    if (in_array($_FILES['product_image']['type'], $allowedTypes)) {
                        // การอัปโหลดไฟล์
                        $uploadDir = 'uploads/products/';
                        $imageName = $_FILES['product_image']['name'];
                        $imageTmp = $_FILES['product_image']['tmp_name'];
                        $imageExtension = pathinfo($imageName, PATHINFO_EXTENSION);
                        $newImageName = uniqid() . '.' . $imageExtension;
                        $uploadPath = $uploadDir . $newImageName;

                        // ย้ายไฟล์ไปยังโฟลเดอร์ที่ต้องการ
                        if (move_uploaded_file($imageTmp, $uploadPath)) {
                            // อัปเดตฐานข้อมูลเกี่ยวกับรูปภาพ
                            $updateImageSql = "UPDATE products SET product_image = ? WHERE product_orders_id = ?";
                            if ($imageStmt = $conn->prepare($updateImageSql)) {
                                $imageStmt->bind_param('si', $uploadPath, $product_orders_id);
                                $imageStmt->execute();
                                $imageStmt->close();
                            }
                        } else {
                            echo "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ";
                        }
                    } else {
                        echo "โปรดอัปโหลดไฟล์ภาพที่มีประเภท jpeg, png, หรือ gif เท่านั้น";
                    }
                }

                // แจ้งว่าข้อมูลได้รับการอัปเดตเรียบร้อยแล้ว
                echo "ข้อมูลสินค้าได้รับการอัปเดตเรียบร้อยแล้ว";
                header('Location: product_record.php');
                exit();
            } else {
                echo "เกิดข้อผิดพลาดในการอัปเดตข้อมูล";
            }

            // ปิดการเตรียมคำสั่ง
            $stmt->close();
        } else {
            echo "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL";
        }
    }
}

// ปิดการเชื่อมต่อกับฐานข้อมูล
$conn->close();
?>
