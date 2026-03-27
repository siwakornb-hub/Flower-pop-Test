<?php
session_start();

// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// รับคำค้นหาจาก AJAX
$search = isset($_GET['search']) ? $_GET['search'] : '';

// คำสั่ง SQL เพื่อค้นหาตามคำค้นหาหรือดึงข้อมูลทั้งหมด
if ($search != '') {
    $sql = "SELECT * FROM products WHERE product_id LIKE ? OR product_name LIKE ?";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
} else {
    $sql = "SELECT * FROM products";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();

// ตรวจสอบผลลัพธ์
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['product_orders_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
        echo "<td>" . nl2br(htmlspecialchars($row['description'])) . "</td>";
        echo "<td>" . number_format($row['price'], 2) . "</td>";
        echo "<td><span style='color: " . ($row['quantity'] == 0 ? 'red' : 'green') . ";'>" . ($row['quantity'] == 0 ? 'สินค้าหมด' : 'มีสินค้า') . "</span></td>";
        echo "<td>แก้ไข</td>";
        echo "<td>ลบ</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='8' class='text-center'>ไม่พบข้อมูลสินค้า</td></tr>";
}

// ปิดการเชื่อมต่อฐานข้อมูล
$stmt->close();
$conn->close();
?>
