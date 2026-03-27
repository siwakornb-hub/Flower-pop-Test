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
      <title>POP FLOWER</title>
      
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

      <!-- เพิ่ม SweetAlert2 และ QRCode.js -->
      <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

      <!-- QR Code Library -->
      <script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script>


      <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>                                               

      <script>
document.addEventListener("DOMContentLoaded", function () {
    var messageElement = document.getElementById('showLoginNotification');
    
    if (messageElement) {
        // ดึงข้อความแจ้งเตือนจาก element
        var messageText = messageElement.innerText || messageElement.textContent;

        // ใช้ SweetAlert2 แสดงผล
        Swal.fire({
            title: 'แจ้งเตือน',
            text: messageText,
            icon: 'success',
            timer: 3000,  // ปิดอัตโนมัติใน 3 วินาที
            showConfirmButton: false
        });

        // ลบ element เดิมออกจากหน้าเว็บ
        messageElement.remove();
    }
});



</script>
<!-- Add QRCode library -->
<script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script>  

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> <!-- Include SweetAlert2 -->
<script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script> <!-- Include QRCode.js -->

<!-- Hidden input field for total amount -->
<?php
    $totalAmount = isset($_SESSION['total_amount']) ? $_SESSION['total_amount'] : 0;
?>
<input type="hidden" id="total_amount" value="<?= htmlspecialchars($totalAmount) ?>"> 

            <style>
              @keyframes blink {
                  0% { opacity: 1; }
                  50% { opacity: 0; }
                  100% { opacity: 1; }
              }
            
              .blink {
                  animation: blink 1s infinite;
              }
            </style>

    </head>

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

<?php
session_start();

// ตรวจสอบว่าผู้ใช้ล็อกอินหรือไม่
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

// ดึงข้อมูลลูกค้าและเก็บลงใน SESSION
$customer_sql = "SELECT first_name, last_name, email FROM customers WHERE customer_id = ?";
$customer_stmt = $conn->prepare($customer_sql);
$customer_stmt->bind_param("i", $customer_id);
$customer_stmt->execute();
$customer_result = $customer_stmt->get_result();
$customer = $customer_result->fetch_assoc();

// บันทึกข้อมูลลูกค้าใน SESSION
if ($customer) {
    $_SESSION['customer'] = $customer;
}

// รับข้อมูลจากฟอร์มและเก็บลง SESSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $_SESSION['order'] = $_POST;
}

// ดึงข้อมูลจาก SESSION
$order = $_SESSION['order'] ?? null;
$customer = $_SESSION['customer'] ?? null;

// ถ้าไม่มีข้อมูลที่อยู่ ให้กลับไปหน้าชำระเงิน
if (!$order) {
    header("Location: checkout.php");
    exit();
}
?>

<?php
session_start();
require 'config.php'; // เชื่อมต่อฐานข้อมูล

// รับค่าจากฟอร์มก่อนหน้า
$customer_id = $_POST['customer_id'] ?? $_SESSION['customer_id'];
$phone_number = $_POST['phone_number'] ?? '';
$address = $_POST['address'] ?? '';
$city = $_POST['city'] ?? '';
$state = $_POST['state'] ?? '';
$postal_code = $_POST['postal_code'] ?? '';

// อัปเดตข้อมูลที่อยู่ของลูกค้า
$update_sql = "UPDATE customers 
               SET phone_number = ?, address = ?, city = ?, state = ?, postal_code = ?
               WHERE customer_id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("sssssi", $phone_number, $address, $city, $state, $postal_code, $customer_id);

if (!$update_stmt->execute()) {
    echo "<script>alert('เกิดข้อผิดพลาดในการอัปเดตข้อมูลที่อยู่'); history.back();</script>";
    exit;
}

// ดึงรายการสินค้าในตะกร้า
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
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

// ดึงข้อมูลลูกค้า
$customer_sql = "SELECT first_name, last_name, email, phone_number, address, city, state, postal_code 
                 FROM customers WHERE customer_id = ?";
$customer_stmt = $conn->prepare($customer_sql);
$customer_stmt->bind_param("i", $customer_id);
$customer_stmt->execute();
$customer_result = $customer_stmt->get_result();
$customer = $customer_result->fetch_assoc();

// แสดงผล
if ($result->num_rows > 0 && $customer) {
    $total_amount = 0;
    echo '
    <div class="container d-flex justify-content-center mt-5">
        <div class="card w-100" style="max-width: 1000px; padding: 20px;">
            <h2 class="text-center mb-4">ตะกร้าสินค้าของคุณ</h2>

            <!-- ข้อมูลลูกค้า -->
            <div class="card p-4 shadow-sm mb-4">
                <h4 class="text-center">ตรวจสอบคำสั่งซื้อ</h4>
                <p><strong>ชื่อ:</strong> ' . htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) . '</p>
                <p><strong>Email:</strong> ' . htmlspecialchars($customer['email']) . '</p>
                <p><strong>หมายเลขโทรศัพท์:</strong> ' . htmlspecialchars($customer['phone_number']) . '</p>
                <p><strong>ที่อยู่:</strong> ' . htmlspecialchars($customer['address']) . '</p>
                <p><strong>เมือง:</strong> ' . htmlspecialchars($customer['city']) . '</p>
                <p><strong>รัฐ/จังหวัด:</strong> ' . htmlspecialchars($customer['state']) . '</p>
                <p><strong>รหัสไปรษณีย์:</strong> ' . htmlspecialchars($customer['postal_code']) . '</p>
            </div>

            <!-- รายการสินค้า -->
            <div class="row">';

    while ($row = $result->fetch_assoc()) {
        $total_amount += $row['total'];
        $noteText = isset($row["note"]) ? htmlspecialchars($row["note"]) : '';
        $productName = isset($row["product_name"]) ? htmlspecialchars($row["product_name"]) : 'ไม่ทราบชื่อสินค้า';
        $imagePath = htmlspecialchars($row['image_path']);

        echo '
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <img src="' . $imagePath . '" alt="Product Image" class="card-img-top" style="height: 200px; object-fit: cover;">
                <div class="card-body text-center">
                    <h5 class="card-title" style="font-size: 20px;">' . $productName . '</h5>';
        echo !empty($noteText)
            ? '<p style="color: red; animation: blink 1s infinite; font-size: 16px;">' . $noteText . '</p>'
            : '<p style="color: black; font-size: 16px;">ไม่มีโปรโมชั่น</p>';

        echo '
                    <p class="card-text" style="font-size: 15px;">จำนวน : ' . number_format($row['quantity']) . ' ชิ้น</p>
                    <p class="card-text" style="font-size: 18px;">ราคาสุทธิ: ' . number_format($row['total'], 2) . ' ฿</p>
                </div>
            </div>
        </div>';
    }

    echo '
            </div> <!-- ปิด row -->

            <!-- ยอดรวม -->
            <div class="alert alert-info text-center mt-4">
                <h4><strong>ยอดรวม:</strong> ' . number_format($total_amount, 2) . ' บาท</h4>
            </div>

            <!-- การชำระเงิน -->
            <div class="container mt-5">
                <div class="card p-4 mt-4 shadow-sm">
                    <h4 class="text-center">การชำระเงิน</h4>
                    <form id="paymentForm">
                        <input type="hidden" name="customer_id" value="' . htmlspecialchars($customer_id) . '">
                        <div class="mb-3">
                            <label class="form-label">เลือกวิธีการชำระเงิน:</label>
                            <select name="payment_method" id="payment_method" class="form-select" required>
                                <option value="">-- เลือกวิธีการชำระเงิน --</option>
                                <option value="bank_account">โอนเงินผ่านบัญชีธนาคาร</option>
                                <option value="promptpay">พร้อมเพย์</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-success w-100" onclick="confirmAndCheckPayment()">ยืนยันและชำระเงิน</button>
                    </form>
                </div>
            </div>
        </div>
    </div>';
} else {
    echo '<div class="container mt-5"><div class="alert alert-warning text-center">ไม่พบรายการสินค้า หรือข้อมูลลูกค้า</div></div>';
}
?>


<!-- Modal แสดงรายละเอียดการชำระเงิน -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="paymentModalLabel">รายละเอียดการชำระเงิน</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="paymentDetails">
        <!-- จะแสดงสถานะที่นี่ -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
      </div>
    </div>
  </div>
</div>

<script>
function confirmAndCheckPayment() {
    let paymentMethod = document.getElementById("payment_method").value;
    let amount = parseFloat(<?php echo isset($total_amount) ? $total_amount : '0'; ?>);

    if (!paymentMethod) {
        Swal.fire("กรุณาเลือกวิธีการชำระเงิน");
        return;
    }

    let details = "";
    let countdownText = `<p><strong>กรุณาชำระเงินภายใน <span id="countdown">60</span> วินาที</strong></p>`;

    if (paymentMethod === "bank_account") {
        details = `
            <img src="Image file/pngegg.png" alt="ธนาคารกรุงไทย" style="width: 100px;" />
            <p><strong>ชื่อธนาคาร:</strong> ธนาคารกสิกรไทย</p>
            <p><strong>เลขบัญชี:</strong> 938-0-57447-9</p>
            <p><strong>ชื่อบัญชี:</strong> นายศิวกร บุญมาก</p>
            <p><strong>ยอดที่ต้องชำระ:</strong> ฿${amount.toFixed(2)}</p>
            ${countdownText}
            <div class="mt-3 text-center text-warning">⚠️ โปรดยืนยันหลังจากชำระเงินเรียบร้อย</div>
        `;
    } else if (paymentMethod === "promptpay") {
        let promptpayNumber = "0988735837";
        let qrUrl = `https://promptpay.io/${promptpayNumber}/${amount}`;
        details = `
            <p><strong>พร้อมเพย์:</strong> ${promptpayNumber}</p>
            <p><strong>ชื่อ:</strong> ศิวกร บุญมาก</p>
            <p><strong>ยอดที่ต้องชำระ:</strong> ฿${amount.toFixed(2)}</p>
            <img src="${qrUrl}" alt="PromptPay QR" style="width: 200px;" />
            ${countdownText}
            <div class="mt-3 text-center text-warning">⚠️ โปรดยืนยันหลังจากชำระเงินเรียบร้อย</div>
        `;
    }

    Swal.fire({
        title: "รายละเอียดการชำระเงิน",
        html: details,
        showCancelButton: true,
        confirmButtonText: "ฉันได้ชำระเงินแล้ว",
        cancelButtonText: "ยกเลิก",
        allowOutsideClick: false,
        didOpen: () => {
            let countdown = 60;
            const countdownSpan = document.getElementById("countdown");
            const timer = setInterval(() => {
                countdown--;
                if (countdownSpan) countdownSpan.textContent = countdown;
                if (countdown <= 0) {
                    clearInterval(timer);
                    Swal.fire({
                        title: "หมดเวลา",
                        text: "หมดเวลาการยืนยันการชำระเงิน กรุณาทำรายการใหม่",
                        icon: "error"
                    }).then(() => {
                        window.location.href = "cart.php";
                    });
                }
            }, 1000);
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new URLSearchParams();
            formData.append("total_amount", <?php echo json_encode($total_amount); ?>);
            formData.append("payment_method", paymentMethod);

            fetch('order_process.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData.toString()
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire("สำเร็จ", "ระบบได้บันทึกคำสั่งซื้อของคุณเรียบร้อยแล้ว", "success")
                        .then(() => {
                            window.location.href = "ordertracking.php";
                        });
                } else {
                    Swal.fire("เกิดข้อผิดพลาด", data.error || "ไม่สามารถบันทึกคำสั่งซื้อได้", "error");
                }
            })
            .catch(error => {
                console.error("Error:", error);
                Swal.fire("เกิดข้อผิดพลาด", "เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์", "error");
            });
        } else {
            Swal.fire("ยกเลิก", "คุณได้ยกเลิกการชำระเงิน", "info");
        }
    });
}
</script>

            <!-- Import Bootstrap JavaScript -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
     
  </div>
  </div>
  <!-- ส่วน Footer -->
  <footer class="bg-dark text-white text-center py-3">
    <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
  </footer>
  
</body>
