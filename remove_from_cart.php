<?php
session_start();

// ตรวจสอบการส่งค่า product_id
if (isset($_GET['product_id'])) {
    $productId = $_GET['product_id'];

    // ตรวจสอบว่า productId อยู่ในตะกร้าหรือไม่
    if (isset($_SESSION['cart'][$productId])) {
        // ลบสินค้าออกจากตะกร้า
        unset($_SESSION['cart'][$productId]);

        // คืนค่าผลลัพธ์เป็น JSON
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่พบสินค้าที่จะลบ']);
    }
}
?>
