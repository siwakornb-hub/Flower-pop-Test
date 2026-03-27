<?php
session_start();

// ตรวจสอบการเข้าสู่ระบบ
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

// ถ้ายังไม่ได้เข้าสู่ระบบ ให้เปลี่ยนเส้นทางไปยังหน้า login
if (!$logged_in) {
    header("Location: login.php"); // เปลี่ยนเส้นทางไปยังหน้า login
    exit(); // หยุดการทำงานที่เหลือหลังจากเปลี่ยนเส้นทาง
}

session_start();
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// รหัสผ่านที่ต้องการแฮช
$new_password = 'Admin01';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// ชื่อผู้ใช้ที่ต้องการอัพเดตรหัสผ่าน
$username = 'admin';

// คำสั่ง SQL เพื่ออัพเดตฐานข้อมูล
$sql = "UPDATE Users SET password = ? WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $hashed_password, $username);
$stmt->execute();

// ตรวจสอบผลลัพธ์
if ($stmt->affected_rows > 0) {
    echo "รหัสผ่านได้รับการอัพเดตเรียบร้อยแล้ว";
} else {
    echo "ไม่พบผู้ใช้หรือไม่สามารถอัพเดตได้";
}

$stmt->close();
$conn->close();
?>