<?php
session_start();

// ตรวจสอบว่าตะกร้าสินค้าถูกเติมหรือไม่
if (!isset($_SESSION['cart']) || count($_SESSION['cart']) == 0) {
    echo "ตะกร้าของคุณว่างเปล่า";
    exit();
}

// ตรวจสอบว่ามีการส่งข้อมูลจากฟอร์มหรือไม่
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับข้อมูลจากฟอร์ม
    $name = $_POST['name'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];

    // การเชื่อมต่อฐานข้อมูล
    $host = "localhost";
    $username = "flowerpo_db";
    $password = "Tang@118";
    $database = "flowerpo_db";
    $conn = new mysqli($host, $username, $password, $database);

    // ตรวจสอบการเชื่อมต่อ
    if ($conn->connect_error) {
        die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
    }

    // 1. สร้างคำสั่ง SQL สำหรับการบันทึกข้อมูลการสั่งซื้อ
    $sql = "INSERT INTO orders (customer_name, customer_address, customer_phone, order_date) 
            VALUES (?, ?, ?, NOW())";
    
    // เตรียมคำสั่ง SQL
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $name, $address, $phone);
    $stmt->execute();

    // ดึงค่า order_id ของการสั่งซื้อใหม่
    $orderId = $stmt->insert_id;

    // 2. บันทึกข้อมูลสินค้าที่สั่งซื้อในตาราง order_items
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        // ดึงข้อมูลสินค้าจากฐานข้อมูล
        $sql = "SELECT product_name, price FROM product_record WHERE product_orders_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        if ($product) {
            $productName = $product['product_name'];
            $productPrice = $product['price'];

            // บันทึกข้อมูลลงในตาราง order_items
            $sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisii", $orderId, $productId, $productName, $quantity, $productPrice);
            $stmt->execute();

            // 3. อัปเดตจำนวนสินค้าในฐานข้อมูล
            $sql = "UPDATE product_record SET quantity = quantity - ? WHERE product_orders_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $quantity, $productId);
            $stmt->execute();
        }
    }

    // 4. ล้างตะกร้าสินค้าหลังจากการสั่งซื้อ
    unset($_SESSION['cart']);

    // 5. แสดงข้อความขอบคุณและการสั่งซื้อเสร็จสมบูรณ์
    echo "<h2>ขอบคุณสำหรับการสั่งซื้อของคุณ!</h2>";
    echo "<p>การสั่งซื้อของคุณเสร็จสมบูรณ์ และจะได้รับการจัดส่งไปยังที่อยู่ที่คุณกรอกไว้.</p>";
    echo "<p>หมายเลขการสั่งซื้อของคุณคือ: #{$orderId}</p>";

    // ปิดการเชื่อมต่อฐานข้อมูล
    $conn->close();
}
?>
