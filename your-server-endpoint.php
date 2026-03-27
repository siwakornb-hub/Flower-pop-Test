<?php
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

// ตรวจสอบว่า request method เป็น POST และฟอร์มมีการส่งข้อมูลมาหรือไม่
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับค่าจากฟอร์ม
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone_number = $_POST['phone_number'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $postal_code = $_POST['postal_code'];
    $password = $_POST['password'];
    $role_id = $_POST['role_id']; // อาจจะตั้งค่าเป็น 2 (user) ในกรณีสมัครสมาชิก

    // แฮชรหัสผ่าน
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // เพิ่มข้อมูลลงในฐานข้อมูล
    $stmt = $conn->prepare("INSERT INTO customers (first_name, last_name, email, phone_number, address, city, state, postal_code, password, role_id) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssi", $first_name, $last_name, $email, $phone_number, $address, $city, $state, $postal_code, $hashed_password, $role_id);
    
    if ($stmt->execute()) {
        // ส่งการตอบกลับเมื่อสมัครสมาชิกสำเร็จ
        echo json_encode(['status' => 'success', 'message' => 'สมัครสมาชิกสำเร็จ!']);
    } else {
        // ส่งการตอบกลับหากเกิดข้อผิดพลาด
        echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการสมัครสมาชิก']);
    }

    // ปิดการเชื่อมต่อฐานข้อมูล
    $stmt->close();
    $conn->close();
} else {
    // ส่งข้อความหากไม่ใช่ POST request
    echo json_encode(['status' => 'error', 'message' => 'ผิดพลาดในการส่งข้อมูล']);
}
?>
