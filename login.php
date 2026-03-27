<?php
session_start(); // เริ่ม Session
// รายการ IP ที่อนุญาต
$allowed_ips = ['192.168.194.229', '192.168.194.213'];  

// IP ที่ต้องการตรวจสอบ
$ip_to_check_1 = '192.168.194.229';  // IP แรก
$ip_to_check_2 = '192.168.194.213';  // IP ที่สอง

// ตรวจสอบการเข้าถึง IP ทั้งสอง
if (in_array($ip_to_check_1, $allowed_ips) && in_array($ip_to_check_2, $allowed_ips)) {
    // Continue if IP matches
} else {
    header('Location: index.php');
    exit();
}


// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

// สร้างการเชื่อมต่อ
$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input_username = $_POST['username'];
    $input_password = $_POST['password'];

    // คำสั่ง SQL สำหรับค้นหาผู้ใช้ในฐานข้อมูล
    $sql = "SELECT * FROM Users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $input_username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // ตรวจสอบรหัสผ่าน
        if (password_verify($input_password, $user['password'])) {
            // เก็บข้อมูล session เมื่อผู้ใช้ล็อกอินสำเร็จ
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['user_role_id'] = $user['role_id'];  // เก็บ role_id ของผู้ใช้
            $_SESSION['username'] = $user['username'];  // เก็บชื่อผู้ใช้

            // ตรวจสอบว่า role_id คือ 1 (แอดมิน) หรือไม่
            if ($_SESSION['user_role_id'] == 1) {  // หาก role_id เป็น 1 แสดงว่าเป็น Admin
                header('Location: dashboard.php');
                exit();
            } else {
                header('Location: dashboard.php');
                exit();
            }
        } else {
            echo "<p class='error-message'>รหัสผ่านไม่ถูกต้อง</p>";
        }
    } else {
        echo "<p class='error-message'>ไม่พบผู้ใช้ในระบบ</p>";
    }
}
