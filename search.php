<?php
// เชื่อมต่อกับฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// รับค่าคำค้นหาจาก URL
$search = isset($_GET['search']) ? $_GET['search'] : '';

// คำสั่ง SQL เพื่อค้นหาสินค้า
if ($search != '') {
    $sql = "SELECT * FROM products WHERE product_orders_id LIKE ? OR product_name LIKE ?"; // ค้นหาจาก product_orders_id หรือ product_name
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm); // ป้อนคำค้นหาสำหรับ product_orders_id และ product_name
} else {
    $sql = "SELECT * FROM products"; // ดึงข้อมูลทั้งหมดหากไม่มีการค้นหา
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();

// แสดงผลลัพธ์การค้นหาหรือทั้งหมด
if ($result->num_rows > 0) {
    echo '<table class="table table-bordered text-center">';
    echo '<thead><tr>';
    echo '<th>รหัสสินค้า Online</th>';
    echo '<th>ชื่อสินค้า Online</th>';
    echo '<th>จำนวนสินค้า</th>';
    echo '<th>รายละเอียด</th>';
    echo '<th>ราคา (บาท)</th>';
    echo '<th>สถานะ</th>';
    echo '</tr></thead><tbody>';
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['product_orders_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
        echo "<td>" . nl2br(htmlspecialchars($row['description'])) . "</td>";
        echo "<td>" . number_format($row['price'], 2) . "</td>";
        echo "<td>" . ($row['quantity'] == 0 ? 'สินค้าหมด' : 'มีสินค้า') . "</td>";
        echo "</tr>";
    }
    
    echo '</tbody></table>';
} else {
    echo "ไม่พบสินค้าที่ค้นหา";
}

$stmt->close();
$conn->close();
?>
