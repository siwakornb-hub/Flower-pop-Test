<?php
session_start();
include 'functions.php';
$conn = new mysqli("localhost", "flowerpo_db", "Tang@118", "flowerpo_db");

$order_id = $_GET['order_id'] ?? 0;
$customer_id = $_SESSION['customer_id'] ?? 0;

// ดึงข้อมูลคำสั่งซื้อ
$order_sql = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();

if (!$order) {
    echo "ไม่พบข้อมูลคำสั่งซื้อ";
    exit;
}

echo "<h1>สรุปคำสั่งซื้อ</h1>";
echo "<p>รหัสคำสั่งซื้อ: {$order['order_id']}</p>";
echo "<p>ยอดรวม: " . number_format($order['total_amount'], 2) . " บาท</p>";
echo "<p>วิธีชำระเงิน: " . htmlspecialchars($order['payment_method']) . "</p>";
echo "<p>สถานะ: " . htmlspecialchars($order['order_status']) . "</p>";
?>
