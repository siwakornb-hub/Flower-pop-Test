<?php
// ฟังก์ชันเพื่อดึงข้อมูลสินค้าโดยใช้ product_id
function get_product_by_id($productId, $conn) {
    // ตรวจสอบว่า productId เป็นตัวเลข
    if (!is_numeric($productId)) {
        return null;  // หากไม่ใช่ตัวเลข ให้คืนค่า null
    }

    // เตรียมคำสั่ง SQL เพื่อดึงข้อมูลสินค้า
    $query = "SELECT * FROM products WHERE product_orders_id = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error); // ตรวจสอบความผิดพลาดในการเตรียมคำสั่ง
    }

    $stmt->bind_param("i", $productId); // ใช้ "i" สำหรับตัวแปรที่เป็นจำนวนเต็ม
    $stmt->execute();
    $result = $stmt->get_result();
    
    // หากพบสินค้าให้คืนค่าข้อมูลสินค้า
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();  // คืนค่าข้อมูลสินค้า
    }
    return null;  // หากไม่พบสินค้า
}

// ฟังก์ชันคำนวณราคารวมของสินค้าในตะกร้า
function calculate_total_price($cart, $conn) {
    $totalPrice = 0;

    // วนลูปเพื่อคำนวณราคาของสินค้าในตะกร้า
    foreach ($cart as $productId => $quantity) {
        // ดึงข้อมูลสินค้าจากฐานข้อมูล
        $product = get_product_by_id($productId, $conn);
        
        // หากพบสินค้าในฐานข้อมูล
        if ($product) {
            // คำนวณราคาโดยใช้ราคา * จำนวน
            $totalPrice += $product['price'] * $quantity;
        }
    }

    return $totalPrice;  // คืนราคารวม
}
?>
