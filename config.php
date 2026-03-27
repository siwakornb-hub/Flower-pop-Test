<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";             // ชื่อโฮสต์ของฐานข้อมูล (โดยปกติใช้ 'localhost' ในเซิร์ฟเวอร์ท้องถิ่น)
$username = "flowerpo_db";       // ชื่อผู้ใช้ฐานข้อมูล
$password = "Tang@118";          // รหัสผ่านฐานข้อมูล
$database = "flowerpo_db";       // ชื่อฐานข้อมูลที่ต้องการเชื่อมต่อ

// สร้างการเชื่อมต่อ
$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}
?>
