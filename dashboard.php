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

// ฟังก์ชันการเข้าสู่ระบบ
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
            $error = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "ไม่พบผู้ใช้ในระบบ";
    }
}

// ปิดการเชื่อมต่อ
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POP FLOWER</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Import styles.css -->
    <link href="css/styles.css" rel="stylesheet">

  <style>
    body, html { height: 100%; margin: 0; font-family: 'Mitr', serif; }
    .content-wrapper { min-height: 100%; display: flex; flex-direction: column; }
    .content { flex-grow: 1; }
    header { background-color: #FFC0CB; padding: 2rem 0; }
    h1 { font-size: 2.5rem; font-weight: 700; color: #333; }
    .login-container { max-width: 450px; margin: 30px auto; padding: 3rem 2rem; border-radius: 10px; box-shadow: 0 0 15px rgba(0, 0, 0, 0.1); background-color: #f8f9fa; }
    .form-label { font-weight: 600; color: #555; }
    .form-control { font-size: 1.1rem; border-radius: 5px; padding: 0.8rem 1rem; }
    .btn-custom { font-size: 1.1rem; border-radius: 50px; padding: 0.5rem 1.5rem; width: 100%; }
    .footer { background-color: #343a40; color: white; padding: 1rem 0; font-size: 0.9rem; }
    .error-message { color: red; font-size: 1.1rem; margin-bottom: 20px; }
    .text-muted { font-size: 1.2rem; color: #777; }
    
    .btn-custom {
  font-size: 1.25rem;  /* ปรับขนาดฟอนต์ */
  border-radius: 50px;
  padding: 0.75rem 2rem;  /* ปรับขนาด padding */
  text-transform: uppercase;
  font-weight: 400;
  transition: all 0.3s ease;
  width: auto;
  min-width: 250px;  /* เพิ่มความกว้างขั้นต่ำให้ปุ่ม */
  display: inline-flex;
  justify-content: center;
  align-items: center;
} 

.btn-custom:active {
  transform: translateY(2px);  /* เมื่อคลิกจะยุบลง */
}


/* ปรับการจัดวางของ body */
body, html {
  height: 100%;
  margin: 0;
  display: flex;
  flex-direction: column;
}

/* คอนเทนต์หลัก */
.content-wrapper {
  flex-grow: 1;  /* ทำให้เนื้อหาหลักยืดออกไปเต็มพื้นที่ */
}

/* ฟุตเตอร์ */
.footer {
  background-color: #343a40;  /* สีฟุตเตอร์ */
  color: white;
  padding: 1rem 0;
  font-size: 1rem;
  text-align: center;
  position: relative;
  bottom: 0;
  width: 100%;
  margin-top: auto;  /* เพิ่ม margin-top ให้ฟุตเตอร์ติดด้านล่าง */
}

/* ปรับให้ฟุตเตอร์ดูดีขึ้น */
.footer p {
  margin: 0;
  font-size: 0.9rem;
}

/* ปรับตกแต่งปุ่ม */
.btn-custom {
  font-family: 'Mitr', serif;
  font-size: 1.1rem;
  border-radius: 50px;
  padding: 0.5rem 1.5rem;
  transition: all 0.3s ease-in-out;
}

/* ปุ่มออกจากระบบ */
.btn-danger {
  background-color: #dc3545;
  border: 1px solid #dc3545;
}

.btn-danger:hover {
  background-color: #c82333;
  border: 1px solid #c82333;
}

/* ปุ่มเข้าสู่ระบบ */
.btn-primary {
  background-color: #007bff;
  border: 1px solid #007bff;
}

.btn-primary:hover {
  background-color: #0056b3;
  border: 1px solid #0056b3;
}

/* ปรับช่องว่างและขนาด */
.btn-custom {
  font-size: 1.1rem;
  padding: 0.5rem 1.5rem;
  width: auto;
  margin: 0.5rem;
}

/* การแสดงข้อความ error */
.error-message {
  color: red;
  font-size: 1rem;
  margin-top: 10px;
}

/* การจัดเรียงปุ่มออกจากระบบ */
.text-center {
  text-align: center;
}


  </style>
</head>

<body>
  <div class="content-wrapper">
    <header class="text-center text-white">
      <div class="d-flex align-items-center justify-content-center">
        <img src="Image file/PHOTO1/logo.jpg" alt="Logo" style="width: 80px; margin-right: 15px;">
        <div class="text-start">
          <p style="font-size: 2rem; margin-bottom: 0;">ป๊อป ฟรอริส</p>
          <p style="font-size: 1.5rem; margin-bottom: 0;">ร้านดอกไม้กองบิน56</p>
        </div>
      </div>
    </header>
    <div class="container text-center" style="margin-top: 3rem;">
  <h1>ยินดีต้อนรับสู่ระบบจัดการร้าน</h1>
  <p class="text-muted" style="font-size: 1.5rem;">
    <?php echo isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] ? "คุณเข้าสู่ระบบแล้ว" : "คุณยังไม่ได้เข้าสู่ระบบ"; ?>
  </p>
</div>

<?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in']) : ?>
  <div class="text-center mt-4">
    <a href="system-list.php" class="btn btn-success btn-lg btn-custom shadow-lg mt-3">
      <i class="bi bi-gear-fill me-2"></i> ไปยังระบบจัดการสินค้า
    </a>
    <!-- <a href="system-list-stock.php" class="btn btn-success btn-lg btn-custom shadow-lg mt-3">
      <i class="bi bi-gear-fill me-2"></i> ไปยังระบบเพิ่มเติม (ยังไม่สมบูรณ์)
    </a> -->
    <a href="settings.php" class="btn btn-warning btn-lg btn-custom shadow-lg mt-3">
      <i class="bi bi-tools me-2"></i> ตั้งค่า (แอดมิน)
    </a>
    <a href="logout.php" class="btn btn-danger btn-lg btn-custom shadow-lg mt-3">
      <i class="bi bi-box-arrow-right me-2"></i> ออกจากระบบ
    </a>
  </div>
<?php else : ?>
  <div class="login-container">
    <h2 class="text-center">เข้าสู่ระบบ</h2>
    <?php if (isset($error)) : ?>
      <p class="error-message text-center"><?php echo $error; ?></p>
    <?php endif; ?>
    <form action="login.php" method="POST">
      <div class="mb-3">
        <label for="username" class="form-label">ชื่อผู้ใช้</label>
        <input type="text" id="username" name="username" class="form-control" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">รหัสผ่าน</label>
        <input type="password" id="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-custom w-100">เข้าสู่ระบบ</button>
    </form>
  </div>
<?php endif; ?>

    <footer class="footer text-center">
  <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
</footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
