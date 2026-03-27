<?php
session_start();
include 'functions.php';
header('Content-Type: application/json');

// ข้อมูลเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

try {
    // เชื่อมต่อฐานข้อมูลแบบ PDO
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!isset($_SESSION['customer_id'])) {
        throw new Exception("ไม่พบข้อมูลลูกค้าใน session");
    }

    $customer_id = $_SESSION['customer_id'];
    $data = $_POST;

    $total_amount = isset($data['total_amount']) ? floatval($data['total_amount']) : 0;
    $payment_method = isset($data['payment_method']) ? $data['payment_method'] : '';

    if (!$payment_method || $total_amount <= 0) {
        throw new Exception("ข้อมูลไม่ครบถ้วน");
    }

    // เริ่ม Transaction
    $pdo->beginTransaction();

    // สร้าง order_code ให้มีความยาว 12 ตัว
    $order_code = 'POP' . substr(date("YmdHis"), 2, 6) . rand(10, 99);

    // 1. บันทึกคำสั่งซื้อ
    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, total_amount, payment_method, status, created_at, order_code)
                           VALUES (:customer_id, :total_amount, :payment_method, 'pending', NOW(), :order_code)");
    $stmt->execute([
        ':customer_id' => $customer_id,
        ':total_amount' => $total_amount,
        ':payment_method' => $payment_method,
        ':order_code' => $order_code
    ]);

    $order_id = $pdo->lastInsertId();

    // 2. ดึงรายการในตะกร้า
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE customer_id = :customer_id");
    $stmt->execute([':customer_id' => $customer_id]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$cartItems) {
        throw new Exception("ไม่มีสินค้าในตะกร้า");
    }

    // ดึงข้อมูลสินค้าและราคา
    $stmtProduct = $pdo->prepare("SELECT product_id, price FROM products WHERE product_orders_id = :product_orders_id LIMIT 1");

    // 3. บันทึกสินค้าลงใน order_items
    foreach ($cartItems as $item) {
        // ดึง product_id และ price จาก products
        $stmtProduct->execute([':product_orders_id' => $item['product_orders_id']]);
        $product = $stmtProduct->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("ไม่พบสินค้า: {$item['product_orders_id']}");
        }

        $product_id = $product['product_id'];  // Use the correct column name here
        $price = $product['price'];

        // บันทึกสินค้าไปยัง order_items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_orders_id, quantity, price)
                               VALUES (:order_id, :product_id, :product_orders_id, :quantity, :price)");
        $stmt->execute([
            ':order_id' => $order_id,
            ':product_id' => $product_id,
            ':product_orders_id' => $item['product_orders_id'],
            ':quantity' => $item['quantity'],
            ':price' => $price
        ]);
    }

    // 4. ล้างตะกร้า
    $stmt = $pdo->prepare("DELETE FROM cart WHERE customer_id = :customer_id");
    $stmt->execute([':customer_id' => $customer_id]);

    // Commit
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'order_code' => $order_code
    ]);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
