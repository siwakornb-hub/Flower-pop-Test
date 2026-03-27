<?php
session_start();
require 'config.php';

$register_success = false;
$register_error = '';

if (isset($_POST['register'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone_raw = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_id = 2;

    // Normalize เบอร์โทรให้เป็นรูปแบบ 0xxxxxxxxx
    $phone = preg_replace('/[^0-9]/', '', $phone_raw);
    if (strpos($phone, '66') === 0) {
        $phone = '0' . substr($phone, 2);
    }

    // ตรวจสอบว่าซ้ำหรือไม่
    $check = $conn->prepare("SELECT customer_id FROM customers WHERE email = ? OR phone_number = ?");
    $check->bind_param("ss", $email, $phone);
    $check->execute();
    $check_result = $check->get_result();

    if ($check_result->num_rows > 0) {
        $register_error = "อีเมลหรือเบอร์โทรนี้ถูกใช้ไปแล้ว";
    } else {
        // เพิ่มข้อมูล
        $stmt = $conn->prepare("INSERT INTO customers (first_name, last_name, email, phone_number, password, role_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $first_name, $last_name, $email, $phone, $password, $role_id);

        if ($stmt->execute()) {
            $_SESSION['customer_id'] = $stmt->insert_id;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['role_id'] = $role_id;
            $register_success = true;

            header("Location: dashboard.php");
            exit();
        } else {
            $register_error = "เกิดข้อผิดพลาดในการสมัครสมาชิก";
        }
    }
}
?>

<!DOCTYPE html>
    <html lang="en">

    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <meta name="description" content="ป็อป ฟรอริส ร้านดอกไม้กองบิน56">
      <meta name="keywords" content="ร้านดอกไม้, ดอกไม้, กองบิน56, ป็อป ฟรอริส">

      <title>ป็อป ฟรอริส ร้านดอกไม้กองบิน56</title>

      <!-- Favicon -->
      <link rel="icon" type="image/png" href="Image file/flower-icon.png"> 
      <!-- หรือใช้ไฟล์ .ico -->
      <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
           
      <!-- Import Bootstrap CSS -->
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Import Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- เพิ่ม Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">


    <!-- Import Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">

      <!-- Import styles.css -->
      <link href="css/styles.css" rel="stylesheet">
      <link href="css/mediaqueries.css" rel="stylesheet">
      <link href="css/product_box.css" rel="stylesheet">
      <link href="css/product_box.css" rel="stylesheet">

      <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>  <!-- สำหรับ jQuery -->

    </head>

    <body>
    <header class="header text-center text-white sizehea">
  <div class="container d-flex align-items-center justify-content-between">
    <!-- Logo Section -->
    <div class="logo d-flex align-items-center">
      <img src="Image file/PHOTO1/logo.jpg" alt="Logo" class="logo-img">
      <div class="text-start ms-3">
        <p class="sizetext-a mb-0">ป๊อป ฟรอริส</p>
        <p class="sizetext-b mb-0">ร้านดอกไม้กองบิน56</p>
      </div>
    </div>

<!-- User and Cart Section -->
<div class="message-box d-flex align-items-center" style="padding: 0px 20px; background-color: #FFC0CB; border-radius: 8px; box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);">
  <!-- User Info Section -->
  <div class="user-info d-flex align-items-center me-5">
    <span class="user-name" style="font-size: 18px; padding: auto; display: flex; align-items: center; color:rgb(255, 255, 255);">
      <?php 
        // Check if user is logged in
        $firstName = $_SESSION['first_name'] ?? 'เข้าสู่ระบบ';
        $lastName = $_SESSION['last_name'] ?? '';  // Make sure $lastName is also assigned

        // Display user icon and name
        echo "<i class='fas fa-user input-icon' style='font-size: 28px; padding-right: 10px; color:rgb(255, 255, 255);'></i>" . htmlspecialchars($firstName);
      ?>
    </span>
    
    <!-- Login/Logout Button Section -->
    <div class="auth-buttons d-flex align-items-center" style="font-size: 16px; padding: 8px 0px; border-radius: 5px; text-decoration: none; transition: background-color 0.3s ease;">
      <?php if (isset($_SESSION['customer_id'])): ?>
        <!-- If the user is logged in, show Logout button with an icon -->
        <a href="logoutcustomer.php" class="btn btn-danger mx-1">
          <i class="fas fa-sign-out-alt"></i> <!-- Logout icon -->
        </a>
      <?php else: ?>
        <!-- If the user is not logged in, show Login button with an icon -->
        <a href="customer.php" class="btn btn-primary mx-1">
          <i class="fas fa-sign-in-alt"></i> <!-- Login icon -->
        </a>
      <?php endif; ?>
    </div>
  </div>

 <!-- ส่วน User and Cart Section -->
 <div class="cart-info d-flex align-items-center me-4">
    <!-- Cart Icon Section -->
    <a href="cart.php" class="cart-icon">
        <i class="fas fa-shopping-cart" style="font-size: 24px;"></i>
        <span id="cart-count" class="cart-count-number">
          <?php echo isset($total_quantity) ? $total_quantity : 0; ?>
        </span>
    </a>

    <!-- Order Tracking Icon Section -->
    <a href="ordertracking.php" class="cart-icon1">
    <i class="fas fa-truck" style="font-size: 24px; transform: rotateY(180deg);"></i>
    <!-- Order Tracking icon -->
        <span id="cart-count" class="cart-count-number">
            <?php echo $order_count > 0 ? $order_count : 0  ; ?>
        </span>
    </a>
</div>
</div>
</div>
</header>

<!-- ข้อความเลื่อน -->
<div class="text-dark py-2 position-relative" style="height: 40px;">
  <div id="marqueeText" class="marquee-text">
    🌸 ยินดีต้อนรับสู่ร้านดอกไม้ป๊อป ฟรอริส พร้อมดีลพิเศษตลอดเทศกาล 🌼 เลือกซื้อสินค้าที่คุณต้องการได้เลย!
  </div>
</div>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg" style="background-color: #FFFACD;">
  <div class="container-fluid">
    <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item">
          <a class="nav-link" href="index.php"><i class="bi bi-house-door"></i> หน้าเเรก</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="productsDropdown" role="button" data-bs-toggle="dropdown"
            aria-expanded="false">
            <i class="bi bi-shop"></i> เลือกซื้อสินค้า
          </a>
          <ul class="dropdown-menu" aria-labelledby="productsDropdown">
            <li><a class="dropdown-item" href="index_a.php">ช่อดอกไม้</a></li>
            <li><a class="dropdown-item" href="index_b.php">พวงหรีด</a></li>
            <li><a class="dropdown-item" href="index_c.php">พวงมาลัย</a></li>
          </ul>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index_pro.php"><i class="bi bi-tag"></i> โปรโมชั่น</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="contact.php"><i class="bi bi-phone"></i> ติดต่อสอบถาม</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- CSS -->
<style>
.marquee-text {
  display: inline-block;
  white-space: nowrap;
  animation: scroll-left 25s linear infinite;
  font-size: 1rem;
  padding-left: 100%;
}

@keyframes scroll-left {
  0% {
    transform: translateX(0%);
  }

  100% {
    transform: translateX(-100%);
  }
}
</style>

<!-- JavaScript -->
<script>
const messages = [
  "🌸 ยินดีต้อนรับสู่ร้านดอกไม้ป๊อป ฟรอริส พร้อมดีลพิเศษตลอดเทศกาล 🌼 เลือกซื้อสินค้าที่คุณต้องการได้เลย!",
  "🚚 จัดส่งฟรีทุกออเดอร์ ไม่มีขั้นต่ำ ทั่วประเทศ💐 เลือกซื้อสินค้าที่คุณถูกใจได้เลยค่ะ!"
];

let index = 0;
const marquee = document.getElementById("marqueeText");

setInterval(() => {
  // เปลี่ยนข้อความ
  index = (index + 1) % messages.length;
  marquee.innerHTML = messages[index];

  // รีเซ็ต animation เพื่อให้เริ่มเลื่อนใหม่
  marquee.classList.remove("marquee-text");
  void marquee.offsetWidth; // trigger reflow
  marquee.classList.add("marquee-text");
}, 25000); // ทุก 25 วินาที
</script>

<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="form-box p-4 border rounded shadow-sm">
        <h2 class="text-center mb-4">สมัครสมาชิก</h2>

        <!-- Display Registration Error -->
        <?php if (isset($register_error)) echo "<p class='error text-danger'>$register_error</p>"; ?>

        <form id="registerForm" method="POST">
          <div class="row">
            <!-- First Name -->
            <div class="col-md-6 mb-3">
              <div class="input-container position-relative">
                <input type="text" name="first_name" class="form-control" placeholder="ชื่อจริง" required>
                <i class="fas fa-user input-icon position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px;"></i>
              </div>
            </div>

            <!-- Last Name -->
            <div class="col-md-6 mb-3">
              <div class="input-container position-relative">
                <input type="text" name="last_name" class="form-control" placeholder="นามสกุล" required>
                <i class="fas fa-user input-icon position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px;"></i>
              </div>
            </div>
          </div>

          <!-- Email -->
          <div class="mb-3 position-relative">
            <input type="email" name="email" class="form-control" placeholder="อีเมล (ที่ใช้งานได้)" required>
            <i class="fas fa-envelope input-icon position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px;"></i>
          </div>

          <!-- Phone Number -->
          <div class="mb-3 position-relative">
            <input type="tel" name="phone_number" class="form-control" placeholder="เบอร์โทรศัพท์ (10 หลัก)" pattern="[0-9]{10}" required>
            <i class="fas fa-phone input-icon position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px;"></i>
          </div>

          <!-- Password & Confirm Password -->
          <div class="row">
            <!-- Password -->
            <div class="col-md-5 mb-3">
              <div class="input-container position-relative">
                <input type="password" id="password" name="password" class="form-control" placeholder="รหัสผ่าน" required>
                <i class="fas fa-key input-icon position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px;"></i>
              </div>
            </div>

            <!-- Confirm Password -->
            <div class="col-md-5 mb-3">
              <div class="input-container position-relative">
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="ยืนยันรหัสผ่าน" required>
                <i class="fas fa-key input-icon position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px;"></i>
              </div>
            </div>

            <!-- Toggle Password Button -->
            <div class="col-md-2 mb-3 d-flex align-items-center">
              <button type="button" id="toggleButton" class="btn btn-light w-100"
                onmousedown="togglePasswords()" onmouseup="togglePasswords()"
                ontouchstart="togglePasswords()" ontouchend="togglePasswords()">
                <i class="fas fa-eye" id="toggleIcon"></i>
              </button>
            </div>
          </div>

          <!-- Terms -->
          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
            <label class="form-check-label" for="terms">
              ฉันได้อ่านและยอมรับ 
              <a href="javascript:void(0);" onclick="showTerms()">ข้อตกลงการใช้งานข้อมูล</a> ของร้านป๊อป ฟรอริส
            </label>
          </div>

          <hr>

          <button type="submit" name="register" class="btn btn-success btn-block mt-3">
            <i class="fas fa-user-plus"></i> สมัครสมาชิก
          </button>
        </form>

        <p class="mt-3 text-center">หากลูกค้ามีบัญชี? <a href="customer.php">เข้าสู่ระบบที่นี่</a></p>
      </div>
    </div>
  </div>
</div>


<script>
  function togglePasswords() {
    var passwordField = document.getElementById("password");
    var confirmPasswordField = document.getElementById("confirm_password");
    var toggleIcon = document.getElementById("toggleIcon");

    // When the mouse button is pressed down (or touch starts)
    document.getElementById("toggleButton").onmousedown = function() {
      passwordField.type = "text";
      confirmPasswordField.type = "text";
      toggleIcon.classList.remove("fa-eye");  // Switch to eye-slash icon
      toggleIcon.classList.add("fa-eye-slash");
    };

    // When the mouse button is released (or touch ends)
    document.getElementById("toggleButton").onmouseup = function() {
      passwordField.type = "password";  // Switch back to password type
      confirmPasswordField.type = "password";
      toggleIcon.classList.remove("fa-eye-slash");  // Switch to eye icon
      toggleIcon.classList.add("fa-eye");
    };

    // For mobile support (touch devices)
    document.getElementById("toggleButton").ontouchstart = function() {
      passwordField.type = "text";
      confirmPasswordField.type = "text";
      toggleIcon.classList.remove("fa-eye");  // Switch to eye-slash icon
      toggleIcon.classList.add("fa-eye-slash");
    };

    document.getElementById("toggleButton").ontouchend = function() {
      passwordField.type = "password";  // Switch back to password type
      confirmPasswordField.type = "password";
      toggleIcon.classList.remove("fa-eye-slash");  // Switch to eye icon
      toggleIcon.classList.add("fa-eye");
    };
  }
</script>

<script>
function showTerms() {
  Swal.fire({
    title: 'ข้อตกลงการใช้งานข้อมูล',
    html: `
      <p>เว็บไซต์ร้านขายดอกไม้ออนไลน์ <strong>ป๊อป ฟรอริส</strong> ขอแจ้งให้ท่านทราบว่า:</p>
      <ul style="text-align: left;">
        <li>ข้อมูลส่วนตัวของท่าน เช่น ชื่อ อีเมล และที่อยู่ จะถูกเก็บไว้เพื่อวัตถุประสงค์ในการสั่งซื้อและจัดส่งสินค้าเท่านั้น</li>
        <li>ทางร้านจะไม่เปิดเผยข้อมูลของลูกค้าแก่บุคคลที่สามโดยไม่ได้รับอนุญาต</li>
        <li>การยืนยันการสมัครสมาชิก ถือเป็นการยอมรับในนโยบายความเป็นส่วนตัวและเงื่อนไขการให้บริการของทางร้าน</li>
        <li>ลูกค้าสามารถติดต่อทีมงานเพื่อแก้ไข หรือลบข้อมูลของตนเองได้ตลอดเวลา</li>
      </ul>
      <p>ขอขอบคุณที่ไว้วางใจ <strong>Pop Florist</strong> เป็นส่วนหนึ่งในทุกช่วงเวลาพิเศษของคุณ 💐</p>
    `,
    icon: 'info',
    confirmButtonText: 'ปิด',
    width: '50%',
    padding: '1em',
  }).then(() => {
    // เมื่อกดปิด ให้รีเฟรชหน้า
    window.location.reload();
  });
}
</script>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
  e.preventDefault(); // ป้องกันการส่งฟอร์มแบบปกติ

  // ตรวจสอบว่าได้ติ๊ก checkbox แล้วหรือยัง
  if (!document.getElementById('terms').checked) {
    Swal.fire({
      icon: 'warning',
      title: 'กรุณายอมรับข้อตกลง',
      text: 'คุณต้องยอมรับข้อตกลงการใช้งานข้อมูลก่อนสมัครสมาชิก',
    });
    return;
  }

  // ตรวจสอบรหัสผ่าน
  const password = document.getElementById('password').value;
  const confirmPassword = document.getElementById('confirm_password').value;

  if (password !== confirmPassword) {
    Swal.fire({
      icon: 'error',
      title: 'รหัสผ่านไม่ตรงกัน',
      text: 'กรุณายืนยันรหัสผ่านให้ถูกต้อง',
    });
    return;
  }

  // ดึงข้อมูลจากฟอร์ม
  const formData = new FormData(document.getElementById('registerForm'));

  // ส่งข้อมูลไปยังเซิร์ฟเวอร์
  $.ajax({
    url: 'your-server-endpoint.php',  // ปรับ URL ตามที่เซิร์ฟเวอร์ของคุณกำหนด
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
      // แสดงข้อความเมื่อการสมัครสมาชิกสำเร็จ
      Swal.fire({
        icon: 'success',
        title: 'ยินดีต้อนรับสู่ร้านป๊อป ฟลอริส 💐',
        text: 'กรุณาเข้าสู่ระบบ อีกครั้ง!',
      }).then(() => {
        // เปลี่ยนเส้นทางไปยังหน้าล็อกอิน
        window.location.href = 'customer.php'; // แก้ไขเป็น URL ของหน้าล็อกอินของคุณ
      });
    },
    error: function() {
      // แสดงข้อความหากเกิดข้อผิดพลาดในการส่งข้อมูล
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาด',
        text: 'กรุณาลองใหม่อีกครั้ง',
      });
    }
  });
});
</script>


    <!-- Import Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  </div>

  <!-- ส่วน Footer -->
  <footer class="bg-dark text-white text-center py-3">
    <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
  </footer>

  <style>
/* Add top and bottom margin for the form box */
.form-box {
  background-color: #fff;
  box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.1);
  margin-top: 28px;  /* Adjust the top margin */
  margin-bottom: 28px; /* Adjust the bottom margin */
}

/* Icon inside input */
.input-container {
  position: relative;
}

.input-icon {
  color: #999;
}

input.form-control {
  padding-left: 40px;  /* Space for icon */
}

/* Button style */
.btn-success {
  width: 100%;
  padding: 12px;
}

/* Error message style */
.error {
  color: red;
  font-size: 14px;
}

</style>

</body>
