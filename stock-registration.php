<?php
session_start();

// ตรวจสอบการเข้าสู่ระบบ
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

// ถ้ายังไม่ได้เข้าสู่ระบบ ให้เปลี่ยนเส้นทางไปยังหน้า login
if (!$logged_in) {
    header("Location: login.php");
    exit();
}

// ตรวจสอบการมีข้อมูลลูกค้าใน session
if (!isset($_SESSION['customer_id'])) {
    header("Location: index.php"); // Redirect to customer form if no customer data is found
    exit();
}

// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// ดึงข้อมูลลูกค้า
$customer_id = $_SESSION['customer_id'];
$sql = "SELECT * FROM customers WHERE id = $customer_id";
$result = $conn->query($sql);
$customer = $result->fetch_assoc();

if (!$customer) {
    die("ข้อมูลลูกค้าไม่พบ");
}

// ตรวจสอบการส่งข้อมูลจากฟอร์ม
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับข้อมูลจากฟอร์ม
    $product_id = $_POST['product_id'];
    $price = $_POST['price'];
    $status = $_POST['status'];
    $customer_id = $_SESSION['customer_id']; // ดึงข้อมูล customer_id จาก session

    // บันทึกข้อมูลสต็อกสินค้า
    $sql = "INSERT INTO stock (product_id, price, status, customer_id) 
            VALUES ('$product_id', '$price', '$status', '$customer_id')";

    if ($conn->query($sql) === TRUE) {
        echo "บันทึกข้อมูลสำเร็จ";
        // สามารถเพิ่มการ redirect ไปยังหน้าที่ต้องการหลังจากบันทึกข้อมูล
        header("Location: stock-list.php"); // ตัวอย่างการ redirect ไปหน้ารายการสต็อกสินค้า
        exit();
    } else {
        echo "เกิดข้อผิดพลาด: " . $conn->error;
    }
}
?>

<?php

$sql_products = "SELECT p.id, p.product_name 
FROM products p 
JOIN stock s ON p.id = s.product_id";
$result_products = $conn->query($sql_products);

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POP FLOWER - รายการสต็อกสินค้า</title>
  
  <!-- Import Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Import Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Import Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body>

<div class="content-wrapper">
  <div class="content">
    <header class="text-white py-3 d-flex align-items-center justify-content-between" style="background-color: #FFC0CB; padding: 0 1rem;">
      <div class="d-flex align-items-center" style="margin-left: 2.5rem;">
        <img src="Image file/PHOTO1/logo.jpg" alt="Logo" class="me-1" style="width: 80px;">
        <div class="text-start">
          <p style="font-family: 'Mitr', serif; font-size: 2rem; margin-left: 0.5rem; margin-bottom: 0px;">ป๊อป ฟรอริส</p>
          <p style="font-family: 'Mitr', serif; font-size: 1.5rem; margin-left: 0.5rem; margin-bottom: 0px;">ร้านดอกไม้กองบิน56</p>
        </div>
      </div>
      <div class="d-flex" style="font-family: 'Mitr', serif; font-size: 2rem; margin-bottom: 0px;">
        <i class="bi" style="font-size: 2rem; color: white;"></i>
        <a href="logout.php" class="btn btn-danger btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px;">ออกจากระบบ</a>
      </div>
    </header>
  </div>

  <div class="container my-3">
    <a href="system-list.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 15px;">ย้อนกลับ</a>
    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin-bottom: 20px">
      <p style="font-family: 'Mitr', serif; font-size: 2rem; margin: 0; color: #000000;">ระบบแอดมิน (Admin system)</p>
      <p style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">บันทึกสต็อกสินค้า</p>
    </div>

    <!-- Stock Registration Form -->
    <div class="card p-4">
      <h2 class="text-center mb-4">บันทึกข้อมูลสต็อกสินค้า</h2>
      <form method="POST" action="save_stock.php">
        <div class="row">
          <!-- Display customer info as text (3 columns layout) -->
          <div class="col-md-4 mb-3">
            <label for="customer_name" class="form-label">ชื่อลูกค้า:</label>
            <p class="form-control-plaintext"><?php echo $customer['name']; ?></p>
          </div>
          <div class="col-md-4 mb-3">
            <label for="customer_phone" class="form-label">เบอร์โทร:</label>
            <p class="form-control-plaintext"><?php echo $customer['phone']; ?></p>
          </div>
          <div class="col-md-4 mb-3">
            <label for="customer_location" class="form-label">สถานที่:</label>
            <p class="form-control-plaintext"><?php echo $customer['location']; ?></p>
          </div>
        </div>


        <div class="row">
  <div class="col-md-4 mb-3">
    <label for="product_name" class="form-label">ชื่อสินค้า:</label>
    <select class="form-control" id="product_stock_id" name="product_id" required>
      <option value="">เลือกสินค้า</option>
      <?php
      // ตรวจสอบว่ามีข้อมูลสินค้าจริง ๆ
      if ($result_products->num_rows > 0) {
        while ($product = $result_products->fetch_assoc()) {
            echo "<option value='" . $product['id'] . "'>" . $product['product_stock_id'] . "</option>";
        }
      } else {
        echo "<option value=''>ไม่มีสินค้า</option>";
      }
      ?>
    </select>
  </div>

  <div class="col-md-4 mb-3">
    <label for="price" class="form-label">ราคา:</label>
    <input type="number" class="form-control" id="price" name="price" required>
  </div>

  <div class="col-md-4 mb-3">
    <label for="status" class="form-label">สถานะ:</label>
    <select class="form-control" id="status" name="status">
      <option value="available">พร้อมขาย</option>
      <option value="sold">ขายแล้ว</option>
    </select>
  </div>
</div>

<button type="submit" class="btn btn-success mt-3">บันทึกข้อมูล</button>
      </form>
    </div>
  </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3">
  <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
