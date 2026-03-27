<?php
session_start();

// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    // ตั้งค่ารหัสภาษาภาษาไทย (UTF-8)
    $conn->set_charset("utf8mb4");
}

// ตรวจสอบการส่งฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับข้อมูลจากฟอร์ม
    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $email = $_POST['email'];
    $phoneNumber = $_POST['phone_number'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $postalCode = $_POST['postal_code'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    // ตรวจสอบความถูกต้องของข้อมูล
    if ($password !== $confirmPassword) {
        echo "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน!";
        exit();
    }

    // เข้ารหัสรหัสผ่าน
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // ตรวจสอบว่าอีเมลนี้ถูกใช้หรือยัง
    $checkEmailQuery = "SELECT * FROM customers WHERE email = ?";
    $stmt = $conn->prepare($checkEmailQuery);
    if ($stmt === false) {
        die('Error preparing the statement for checking email: ' . $conn->error);
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "อีเมลนี้ถูกใช้ไปแล้ว!";
        exit();
    }

    // บันทึกข้อมูลผู้ใช้ใหม่
    $insertQuery = "INSERT INTO customers (first_name, last_name, email, phone_number, address, city, state, postal_code, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    // เตรียมคำสั่ง SQL
    $stmt = $conn->prepare($insertQuery);
    if ($stmt === false) {
        die('Error preparing the insert statement: ' . $conn->error);
    }

    // ผูกค่ากับคำสั่ง SQL
    $stmt->bind_param("sssssssss", $firstName, $lastName, $email, $phoneNumber, $address, $city, $state, $postalCode, $hashedPassword);

    // ตรวจสอบว่า bind_param ผูกค่าถูกต้องหรือไม่
    if ($stmt === false) {
        die('Error binding parameters: ' . $conn->error);
    }

    // ตรวจสอบการ execute
    if ($stmt->execute()) {
        echo "สมัครสมาชิกสำเร็จ!";
        // ทำการล็อกอินให้ผู้ใช้โดยอัตโนมัติ (ตัวเลือก)
        $_SESSION['customer_id'] = $conn->insert_id;
        header("Location: index.php");
        exit();
    } else {
        echo "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $stmt->error;
    }
}

$conn->close();
?>
