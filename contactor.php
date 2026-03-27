<?php
session_start();

// การเชื่อมต่อฐานข้อมูลด้วย PDO
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("ไม่สามารถเชื่อมต่อฐานข้อมูล (PDO) ได้: " . $e->getMessage());
}

// ฟังก์ชันดึงข้อมูลลูกค้าพร้อมคำสั่งซื้อ กรองตามวันที่ถ้ามี
function get_customer_summary($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT COUNT(DISTINCT c.customer_id) AS total_customers,
                     SUM(o.total_amount) AS total_sales
              FROM customers c
              LEFT JOIN orders o ON c.customer_id = o.customer_id";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }
    
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงข้อมูลคำสั่งซื้อ กรองตามวันที่
function get_order_summary($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT COUNT(o.order_id) AS total_orders,
                     SUM(o.total_amount) AS total_order_value
              FROM orders o";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงสินค้าขายดี
function get_best_selling_products($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT p.product_name, SUM(oi.quantity) AS total_sold
              FROM order_items oi
              JOIN products p ON oi.product_id = p.product_id
              JOIN orders o ON oi.order_id = o.order_id";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $query .= " GROUP BY p.product_id
                ORDER BY total_sold DESC
                LIMIT 5"; // แสดงสินค้าขายดี 5 อันดับแรก

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงข้อมูลลูกค้าพร้อมคำสั่งซื้อ
function get_all_customers_orders($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT c.customer_id, c.first_name, c.last_name, o.order_id, o.order_code, o.created_at, o.status, o.total_amount
              FROM customers c
              LEFT JOIN orders o ON c.customer_id = o.customer_id";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $query .= " ORDER BY c.first_name, c.last_name";

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงรายการคำสั่งซื้อพร้อมสินค้า
function getOrdersWithItems($pdo) {
    $stmt = $pdo->query("
        SELECT 
            o.*, c.first_name, c.last_name, c.address, c.city, c.state, c.postal_code,
            oi.order_item_id, oi.product_id, oi.quantity, (oi.quantity * oi.price) AS total_price,
            p.product_name, p.image_path
        FROM orders o
        JOIN customers c ON o.customer_id = c.customer_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.product_id
        ORDER BY o.created_at DESC
    ");

    $orders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $id = $row['order_id'];
        if (!isset($orders[$id])) {
            $orders[$id] = [
                'order_id' => $id,
                'order_code' => $row['order_code'],
                'created_at' => $row['created_at'],
                'status' => $row['status'],
                'courier' => $row['courier'],
                'tracking_number' => $row['tracking_number'],
                'customer_name' => $row['first_name'] . ' ' . $row['last_name'],
                'customer_address' => $row['address'],
                'customer_city' => $row['city'],
                'customer_state' => $row['state'],
                'customer_postal_code' => $row['postal_code'],
                'items' => []
            ];
        }

        if (!empty($row['product_id'])) {
            $orders[$id]['items'][] = [
                'product_id' => $row['product_id'],
                'quantity' => $row['quantity'],
                'price' => $row['price'],
                'total_price' => $row['total_price'],
                'product_name' => $row['product_name'],
                'image_path' => $row['image_path']
            ];
        }
    }

    return $orders;
}

// ดึงข้อมูลลูกค้าด้วย PDO
function get_customers($pdo) {
    $query = "SELECT first_name, last_name FROM customers";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ดึงข้อมูลลูกค้าจากฐานข้อมูล
$customers = get_customers($pdo);

// รับค่าจาก URL สำหรับกรองวันที่
$start_date = $_GET['start_date'] ?? date('Y-m-d'); // วันที่เริ่มต้นเป็นวันที่ปัจจุบัน
$end_date   = $_GET['end_date'] ?? date('Y-m-d'); // วันที่สิ้นสุดเป็นวันที่ปัจจุบัน

// ดึงข้อมูลทั้งหมดที่เกี่ยวข้อง
$customer_summary = get_customer_summary($pdo, $start_date, $end_date);
$order_summary = get_order_summary($pdo, $start_date, $end_date);
$product_sales = get_best_selling_products($pdo, $start_date, $end_date);
$customers_orders = get_all_customers_orders($pdo, $start_date, $end_date);
$orders = getOrdersWithItems($pdo);

?>