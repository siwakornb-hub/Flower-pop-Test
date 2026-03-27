<?php
// ✅ เชื่อมต่อฐานข้อมูลแบบ PDO
$host = "localhost";
$dbname = "flowerpo_db";
$username = "flowerpo_db";
$password = "Tang@118";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];

    $stmt = $pdo->prepare("UPDATE orders SET is_read = 1 WHERE order_id = ?");
    $stmt->execute([$order_id]);

    echo "อัปเดตแล้ว";
}
