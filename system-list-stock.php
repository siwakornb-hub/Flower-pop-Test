<?php
session_start();

// Check if the user is logged in and has admin privileges
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';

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
  width: 20%;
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

    /* Ensure the footer stays at the bottom */
    body, html {
      height: 100%;
      margin: 0;
    }

    .content-wrapper {
      min-height: 100%;
      display: flex;
      flex-direction: column;
    }

    .content {
      flex-grow: 1;
    }

    .btn-group-vertical {
      margin-top: 20px;
    }
    
    .btn {
      font-size: 1.5rem;
      padding: 15px 30px;
    }

    .header-title {
      font-family: 'Mitr', serif;
      font-size: 2rem;
      margin-bottom: 20px;
    }

    .btn-group-vertical .w-100{
        margin-bottom: 10px;
    }

    .custom-button {
    background-color: #FFFACD; /* พื้นหลังเริ่มต้น */
    color: rgb(65, 65, 65); /* สีข้อความเริ่มต้น */
    transition: all 0.3s ease; /* ทำให้การเปลี่ยนสีลื่นไหล */
  }

  .custom-button:hover {
    background-color:#ffed85; /* พื้นหลังเข้มขึ้นเมื่อชี้เมาส์ */
    color:rgb(65, 65, 65); /* สีข้อความเปลี่ยนเป็นสีขาว */
  }

  
  </style>
</head>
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

    <div class="container my-3">
    <a href="dashboard.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
      <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin-bottom: 20px">
      <p style="font-family: 'Mitr', serif; font-size: 2rem; margin: 0; color: #000000;">ระบบแอดมิน (Admin system)</p>
      <p style="font-family: 'Mitr', serif; font-size: 1.6rem; margin: 0; font-weight: 300;">ระบบจัดการสต็อก/งานนอกสถานที่/ลูกค้า</p>
    </div>
    <div class="d-flex justify-content-between w-60" style="font-family: 'Mitr', serif; font-size: 0.5rem; margin-left: 0.5rem; margin-bottom: 40px;">
  <a href="add_stock.php" class="btn w-50 me-2 custom-button">สต็อกสินค้า</a>
  <a href="stock_list.php" class="btn w-50 me-2 custom-button">รายการสต็อกสินค้า</a>
    </div>
    <div class="d-flex justify-content-between w-60" style="font-family: 'Mitr', serif; font-size: 0.5rem; margin-left: 0.5rem; margin-bottom: 40px;">
  <a href="add_orders_out.php" class="btn w-50 me-2 custom-button">บันทึกงานนอกสถานที่</a>
  <a href="#" class="btn w-50 me-2 custom-button">รายการงานนอกสถานที่</a>
    </div>
    <div class="d-flex justify-content-between w-60" style="font-family: 'Mitr', serif; font-size: 0.5rem; margin-left: 0.5rem; margin-bottom: 40px;">
  <a href="#" class="btn w-50 me-2 custom-button">ข้อมูลลูกค้า</a>
  <a href="#" class="btn w-50 me-2 custom-button">ข้อมูลการขาย</a>
    </div>
    <div class="text-center mt-4">
      <!-- ปุ่มออกจากระบบ -->
      <a href="logout.php" class="btn btn-danger btn-lg btn-custom shadow-lg mt-3">
      <i class="bi bi-box-arrow-right me-2"></i> ออกจากระบบ
    </a>
  </div>
  </div>
    <footer class="footer text-center">
  <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
</footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>