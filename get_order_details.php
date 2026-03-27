<?php 
session_start();
include 'functions.php'; // ฟังก์ชันที่เกี่ยวข้อง

// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// รับค่า order_id จาก query string และตรวจสอบความถูกต้อง
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid order_id']);
    exit;
}

// ดึงข้อมูลสินค้าในคำสั่งซื้อ
$sql_order_items = "
    SELECT 
        oi.order_item_id,
        p.product_orders_id, -- รหัสสินค้าแบบ F001
        oi.quantity,
        oi.price,
        p.product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
";

$stmt_order_items = $conn->prepare($sql_order_items);
if (!$stmt_order_items) {
    http_response_code(500);
    echo json_encode(['error' => 'SQL preparation error: ' . $conn->error]);
    exit;
}

$stmt_order_items->bind_param("i", $order_id);
$stmt_order_items->execute();
$result_order_items = $stmt_order_items->get_result();

$order_items = [];
while ($order_item = $result_order_items->fetch_assoc()) {
    $order_items[] = $order_item;
}

if (empty($order_items)) {
    http_response_code(404);
    echo json_encode(['error' => 'No items found for this order']);
    exit;
}

// ส่งข้อมูลออกเป็น JSON
echo json_encode([
    'order_id' => $order_id,
    'order_items' => $order_items
]);

$conn->close();
?>
