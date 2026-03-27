<?php
session_start();
require 'config.php';

$login_success = false;
$login_error = '';

if (isset($_POST['login'])) {
    $login_input = $_POST['identifier'];
    $password = $_POST['password'];
    $login_type = $_POST['login_type'];

    // Normalize phone number ถ้าล็อกอินด้วยเบอร์
    if ($login_type === 'phone') {
        $login_input = preg_replace('/[^0-9]/', '', $login_input);
        if (strpos($login_input, '66') === 0) {
            $login_input = '0' . substr($login_input, 2);
        }
    }

    if ($login_type === 'email') {
        $stmt = $conn->prepare("SELECT customer_id, first_name, password, role_id FROM customers WHERE email = ?");
    } else {
        $stmt = $conn->prepare("SELECT customer_id, first_name, password, role_id FROM customers WHERE phone_number = ?");
    }

    $stmt->bind_param("s", $login_input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['customer_id'] = $row['customer_id'];
            $_SESSION['first_name'] = $row['first_name'];
            $_SESSION['role_id'] = $row['role_id'];
            $login_success = true;
            header("Location: index.php"); // เปลี่ยนปลายทางตามต้องการ
            exit();
        } else {
            $login_error = "รหัสผ่านไม่ถูกต้อง!";
        }
    } else {
        $login_error = "ไม่พบบัญชีผู้ใช้นี้!";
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
        <h2 class="text-center mb-4">เข้าสู่ระบบ</h2>

        <?php if (!empty($login_error)) echo "<p class='text-danger'>$login_error</p>"; ?>

        <form method="POST">
          <!-- Login Type Selection -->
          <div class="form-group mb-3">
            <label class="mb-2">เข้าสู่ระบบด้วย:</label><br>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="login_type" id="login_email" value="email" checked>
              <label class="form-check-label" for="login_email">อีเมล</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="login_type" id="login_phone" value="phone">
              <label class="form-check-label" for="login_phone">เบอร์โทร</label>
            </div>
          </div>

          <!-- Email or Phone Input -->
          <div class="form-group mb-3 position-relative">
            <input type="text" id="identifier" name="identifier" class="form-control" placeholder="กรอกอีเมล" required>
            <i class="fas fa-user position-absolute" style="top: 50%; transform: translateY(-50%); left: 15px; font-size: 16px;"></i>
          </div>

          <div class="row">
            <!-- Password Input -->
            <div class="col-md-10 mb-3 position-relative">
              <input type="password" id="password" name="password" class="form-control" placeholder="รหัสผ่าน" required>
              <i class="fas fa-key position-absolute" style="top: 50%; transform: translateY(-50%); left: 25px; font-size: 16px;"></i>
            </div>

            <!-- Toggle Password Visibility -->
            <div class="col-md-2 mb-3">
              <button type="button" id="toggleButton" class="btn btn-light w-100">
                <i class="fas fa-eye" id="toggleIcon"></i>
              </button>
            </div>
          </div>

          <!-- Terms Checkbox -->
          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
            <label class="form-check-label" for="terms">
              ฉันได้อ่านและยอมรับ 
              <a href="javascript:void(0);" onclick="showTerms()">ข้อตกลงการใช้งานข้อมูล</a> ของร้านป๊อป ฟรอริส
            </label>
          </div>

          <hr>

          <button type="submit" name="login" class="btn btn-success btn-block">
            <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
          </button>
        </form>

        <p class="mt-3 text-center">ยังไม่มีบัญชี? <a href="register_customer.php">สมัครสมาชิกที่นี่</a></p>
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script>
  // Password toggle
  const passwordField = document.getElementById("password");
  const toggleIcon = document.getElementById("toggleIcon");
  const toggleButton = document.getElementById("toggleButton");

  function showPassword() {
    passwordField.type = "text";
    toggleIcon.classList.remove("fa-eye");
    toggleIcon.classList.add("fa-eye-slash");
  }

  function hidePassword() {
    passwordField.type = "password";
    toggleIcon.classList.remove("fa-eye-slash");
    toggleIcon.classList.add("fa-eye");
  }

  toggleButton.addEventListener("mousedown", showPassword);
  toggleButton.addEventListener("mouseup", hidePassword);
  toggleButton.addEventListener("mouseleave", hidePassword);
  toggleButton.addEventListener("touchstart", showPassword);
  toggleButton.addEventListener("touchend", hidePassword);

  // Change placeholder when login type changes
  const identifierField = document.getElementById("identifier");
  const emailRadio = document.getElementById("login_email");
  const phoneRadio = document.getElementById("login_phone");

  function updatePlaceholder() {
    if (emailRadio.checked) {
      identifierField.placeholder = "กรอกอีเมล";
    } else {
      identifierField.placeholder = "กรอกเบอร์โทร";
    }
  }

  emailRadio.addEventListener("change", updatePlaceholder);
  phoneRadio.addEventListener("change", updatePlaceholder);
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

<?php if ($login_success): ?>
<script>
Swal.fire({
  icon: 'success',
  title: 'เข้าสู่ระบบสำเร็จ!',
  text: 'ยินดีต้อนรับสู่ร้านป๊อป ฟลอริส 💐',
  confirmButtonText: 'ไปหน้าหลัก'
}).then(() => {
  window.location.href = "index.php";
});
</script>
<?php endif; ?>

    <!-- Import Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

  </div>

  <!-- ส่วน Footer -->
  <footer class="bg-dark text-white text-center py-3">
    <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
  </footer>

<style>
 /* Style for the form box */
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
