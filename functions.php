<?php
session_start();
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

/**
 * ตรวจสอบว่าผู้ใช้เข้าสู่ระบบหรือไม่
 * @return bool คืนค่า true ถ้าล็อกอินแล้ว, false ถ้ายังไม่ได้ล็อกอิน
 */
function is_logged_in() {
    return isset($_SESSION['customer_id ']);
}

/**
 * ตรวจสอบว่าผู้ใช้มีบทบาทเป็นลูกค้าหรือไม่
 * @return bool คืนค่า true ถ้าผู้ใช้เป็นลูกค้า, false ถ้าผู้ใช้ไม่มีสิทธิ์
 */
function is_customer() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

/**
 * ตรวจสอบสิทธิ์ลูกค้า ถ้าไม่ได้ล็อกอินหรือไม่ใช่ลูกค้าให้ redirect
 */
function require_customer() {
    if (!is_logged_in()) {
        header("Location: login.php"); // เปลี่ยนเส้นทางไปหน้าเข้าสู่ระบบ
        exit();
    }

    if (!is_customer()) {
        echo "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
        exit();
    }
}
?>
