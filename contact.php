<?php
session_start();
include 'functions.php'; // ฟังก์ชันที่เกี่ยวข้อง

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

if (!isset($_SESSION['customer_id'])) {
    echo 'กรุณาล็อกอินก่อน  ';
}

$customer_id = $_SESSION['customer_id'];
$product_id = $_GET['product_id'] ?? null;

?>

<?php
// Display notification message if any
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    
    // Add the 'notification' class, and conditionally append success/error class
    $notification_class = 'notification';
    if ($message_type === 'success') {
        $notification_class .= ' success';  // Success notification styles
    } elseif ($message_type === 'error') {
        $notification_class .= ' error';   // Error notification styles
    }
    
    echo '<div class="' . $notification_class . '" id="showLoginNotification">';
    echo '<div class="notification-text">' . $message . '</div>';
    echo '</div>';

    // Clear the message after displaying
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}
?>
<?php
// Initialize total_amount and total_quantity
$total_amount = 0;
$total_quantity = 0;

$customer_id = $_SESSION['customer_id'];

// Step 1: Query to get cart items and calculate total amount
$sql = "SELECT 
            p.product_orders_id, 
            p.product_name, 
            p.price, 
            c.quantity, 
            p.image_path, 
            p.description,
            p.note, 
            (p.price * c.quantity) AS total, 
            c.cart_id, 
            c.customer_id, 
            c.created_at, 
            c.updated_at
        FROM cart c
        JOIN products p ON c.product_orders_id = p.product_orders_id
        WHERE c.customer_id = ?";

$stmt = $conn->prepare($sql);

// Error handling for prepare()
if (!$stmt) {
    die("SQL Prepare Error: " . $conn->error);
}

// Bind parameters and execute the first query
$stmt->bind_param("i", $customer_id);
$stmt->execute();

// Fetch the results
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $total_amount += $row['total'];
    $total_quantity += $row['quantity']; // Increment total quantity
}

$customerId = $_SESSION['customer_id']; // รับค่า customer_id จาก session

// Query ดึงข้อมูลคำสั่งซื้อ
$sql = "
    SELECT 
        o.order_id,
        o.order_code,
        o.created_at,
        o.status,
        oi.order_item_id,
        oi.product_id,
        oi.quantity AS item_quantity,
        oi.price AS item_price,
        c.cart_id,
        c.product_orders_id,
        c.quantity AS cart_quantity,
        p.product_name  -- เพิ่มคอลัมน์ชื่อสินค้าจากตาราง products
    FROM 
        orders o
    LEFT JOIN 
        order_items oi ON o.order_id = oi.order_id
    LEFT JOIN 
        cart c ON oi.product_id = c.product_orders_id
    LEFT JOIN
        products p ON oi.product_id = p.product_id  -- เชื่อมต่อกับตาราง products
    WHERE 
        o.customer_id = ?
";

// เตรียม statement
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

// ผูกพารามิเตอร์กับ statement
$stmt->bind_param("i", $customerId); // "i" สำหรับ integer

// เรียกใช้คำสั่ง
$stmt->execute();

// เก็บผลลัพธ์
$result = $stmt->get_result(); // ใช้ get_result เพื่อดึงข้อมูลผลลัพธ์

$orders = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $orders[$row['order_id']]['order_code'] = $row['order_code'];
        $orders[$row['order_id']]['created_at'] = $row['created_at'];
        $orders[$row['order_id']]['status'] = $row['status'];
        if (!isset($orders[$row['order_id']]['items'])) {
            $orders[$row['order_id']]['items'] = [];  // ตรวจสอบให้แน่ใจว่า array 'items' ถูกสร้างก่อน
        }
        $orders[$row['order_id']]['items'][] = [
            'order_item_id' => $row['order_item_id'],
            'product_id' => $row['product_id'],
            'quantity' => $row['item_quantity'],
            'price' => $row['item_price'],
            'cart_quantity' => $row['cart_quantity'],
            'product_name' => $row['product_name']  // เพิ่มชื่อสินค้า
        ];
    }
} else {

}

$order_count = count($orders);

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

    </head>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
<style>

html, body {
    height: 100%;
    margin: 0;
    display: flex;
    flex-direction: column;
}

footer {
    margin-top: auto;
    width: 100%;
}

.contact-card {
            transition: transform 0.3s;
        }

        .contact-card:hover {
            transform: scale(1.03);
        }

        .contact-icon {
            font-size: 2rem;
            color: #fff;
        }

        .contact-box {
            border-radius: 15px;
            padding: 20px;
            color: white;
            min-height: 150px;
        }

        .facebook { background-color: #3b5998; }
        .line     { background-color: #00c300; }
        .phone    { background-color: #1e90ff; }
        .email    { background-color: #ff6b6b; }

        a.contact-link {
            color: white;
            text-decoration: none;
        }

        a.contact-link:hover {
            text-decoration: underline;
        }

</style>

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
            <?php echo $order_count > 0 ? $order_count : '0'; ?>
        </span>
    </a>
</div>
</div>
</div>
</header>

<!-- ส่วน Navbar -->
<nav class="navbar navbar-expand-lg" style="background-color: #FFFACD;">
  <div class="container-fluid">
    <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item">
          <a class="nav-link" href="index.php"><i class="bi bi-house-door"></i> หน้าเเรก</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="productsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-shop"></i> เลือกซื้อสินค้า
          </a>
          <ul class="dropdown-menu" aria-labelledby="productsDropdown">
            <li><a class="dropdown-item" href="index_a.php">ช่อดอกไม้</a></li>
            <li><a class="dropdown-item" href="index_b.php">ดอกไม้สด</a></li>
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

<div class="container my-5">
    <h2 class="text-center mb-4">ติดต่อสอบถาม</h2>
    <div class="row g-4">

        <div class="col-md-6 col-lg-3">
            <a href="https://www.facebook.com/misspop28" target="_blank" class="contact-link">
                <div class="contact-box facebook text-center contact-card shadow">
                    <div class="mb-3">
                        <i class="fab fa-facebook-f contact-icon"></i>
                    </div>
                    <h5>Facebook</h5>
                    <p>misspop28</p>
                </div>
            </a>
        </div>

        <div class="col-md-6 col-lg-3">
            <a href="https://line.me/R/ti/p/@yourlineid" target="_blank" class="contact-link">
                <div class="contact-box line text-center contact-card shadow">
                    <div class="mb-3">
                        <i class="fab fa-line contact-icon"></i>
                    </div>
                    <h5>LINE</h5>
                    <p>@yourlineid</p>
                </div>
            </a>
        </div>

        <div class="col-md-6 col-lg-3">
            <a href="tel:0988735837" class="contact-link">
                <div class="contact-box phone text-center contact-card shadow">
                    <div class="mb-3">
                        <i class="fas fa-phone contact-icon"></i>
                    </div>
                    <h5>เบอร์โทร</h5>
                    <p>098-873-5837</p>
                </div>
            </a>
        </div>

        <div class="col-md-6 col-lg-3">
            <a href="mailto:siwakorn.b@rmutsvmail.com" class="contact-link">
                <div class="contact-box email text-center contact-card shadow">
                    <div class="mb-3">
                        <i class="fas fa-envelope contact-icon"></i>
                    </div>
                    <h5>อีเมล</h5>
                    <p>siwakorn.b@rmutsvmail.com</p>
                </div>
            </a>
        </div>

    </div>
</div>

      <!-- Import Bootstrap JavaScript -->
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

      <style>
  @keyframes blink {
      0% { opacity: 1; }
      50% { opacity: 0; }
      100% { opacity: 1; }
  }

  .blink {
      animation: blink 1s infinite; /* ลดเวลาแอนิเมชัน */
  }
</style>

</div>
</div>
    </div>

  <div>
      <p style="font-family: 'Mitr', serif; margin-left: 0.5rem; margin-bottom: 5px; color:rgb(255, 255, 255);" class="sizetext-d">ช่องเว้นว่าง</p>
  </div>
      <!-- ส่วน Footer -->
      <footer class="bg-dark text-white text-center py-3">
        <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
      </footer>
    </body>

    </html>
