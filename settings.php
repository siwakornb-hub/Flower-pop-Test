<?php
// การเชื่อมต่อฐานข้อมูลด้วย mysqli
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

// เชื่อมต่อฐานข้อมูล
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// ตรวจสอบว่ามีผู้ใช้งานชื่อ 'admin' อยู่หรือไม่
$sql_check = "SELECT COUNT(*) as count FROM Users WHERE username = 'Adminfpop'";
$result = $conn->query($sql_check);
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    echo "ไม่พบผู้ใช้งานชื่อ 'admin' ในระบบ";
    exit;
}

// ตรวจสอบการส่งค่าจากฟอร์ม (ตั้งชื่อผู้ใช้และรหัสผ่าน)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // ตรวจสอบค่าชื่อผู้ใช้
    if (!isset($_POST['username']) || empty($_POST['username'])) {
        echo "กรุณากรอกชื่อผู้ใช้";
        exit;
    }
    $newUsername = $_POST['username']; // รับชื่อผู้ใช้ใหม่

    // ตรวจสอบค่ารหัสผ่าน
    if (!isset($_POST['password']) || empty($_POST['password'])) {
        echo "กรุณากรอกรหัสผ่าน";
        exit;
    }
    $plainPassword = $_POST['password']; // รับรหัสผ่านใหม่
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    // ตรวจสอบว่าชื่อผู้ใช้ใหม่ซ้ำกับในระบบหรือไม่
    $sql_check_username = "SELECT COUNT(*) as count FROM Users WHERE username = ?";
    $stmt_check = $conn->prepare($sql_check_username);
    $stmt_check->bind_param("s", $newUsername);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();

    if ($row_check['count'] > 0) {
        echo "ชื่อผู้ใช้ '$newUsername' มีอยู่แล้วในระบบ กรุณากรอกชื่อใหม่";
        exit;
    }

    // เตรียมคำสั่ง SQL เพื่ออัปเดตชื่อผู้ใช้และรหัสผ่าน
    $stmt = $conn->prepare("UPDATE Users SET username = ?, password = ? WHERE username = 'Adminfpop'");
    if ($stmt === false) {
        die("การเตรียมคำสั่ง SQL ล้มเหลว: " . $conn->error);
    }

    // ผูกค่าให้กับคำสั่ง SQL
    $stmt->bind_param("ss", $newUsername, $hashedPassword);

    // ตรวจสอบการ execute
    if ($stmt->execute()) {
        echo "อัปเดตชื่อผู้ใช้และรหัสผ่านสำเร็จแล้ว!";
    } else {
        echo "เกิดข้อผิดพลาด: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าชื่อผู้ใช้และรหัสผ่านผู้ดูแลระบบ</title>
    <!-- ลิงก์ไปยัง Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2 class="text-center mb-4">ตั้งค่ารหัสผ่านใหม่สำหรับผู้ดูแลระบบ</h2>

        <div class="card">
            <div class="card-body">
                <form action="settings.php" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">ชื่อผู้ใช้</label>
                        <input type="text" class="form-control" id="username" name="username" value="Adminfpop">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">รหัสผ่านใหม่</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">ตั้งค่า</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ลิงก์ไปยัง Bootstrap 5 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
