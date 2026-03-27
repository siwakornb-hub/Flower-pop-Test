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

<script>
    // เมื่อเริ่มโหลดหน้า
    document.addEventListener("DOMContentLoaded", function() {
        // เพิ่มเหตุการณ์คลิกสำหรับปุ่มลบทุกปุ่ม
        document.querySelectorAll(".deleteButton").forEach(button => {
            button.addEventListener("click", function(e) {
                e.preventDefault(); // ป้องกันการส่งฟอร์มโดยตรง

                const cartId = this.getAttribute("data-cart-id"); // ดึง cart_id จากปุ่ม
                const deleteForm = document.getElementById("deleteForm-" + cartId); // เลือกฟอร์มตาม cart_id

                // แสดง SweetAlert2 สำหรับการยืนยัน
                Swal.fire({
                    title: 'คุณแน่ใจใช่ไหม?',
                    text: "การลบสินค้าจะไม่สามารถย้อนกลับได้!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'ลบ',
                    cancelButtonText: 'ยกเลิก'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // ถ้ายืนยันการลบ ให้ส่งฟอร์ม
                        deleteForm.submit(); // ส่งฟอร์ม
                    } else {
                        console.log('ยกเลิกการลบ');
                    }
                });
            });
        });
    });
</script>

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
$customer_sql = "SELECT first_name, last_name, email, phone_number, address, city, state, postal_code FROM customers WHERE customer_id = ?";
$customer_stmt = $conn->prepare($customer_sql);
$customer_stmt->bind_param("i", $customer_id);
$customer_stmt->execute();
$customer_result = $customer_stmt->get_result();
$customer = $customer_result->fetch_assoc();

// ตรวจสอบว่า $customer มีข้อมูลหรือไม่
if ($customer) {
    // ตั้งค่าข้อมูลการจัดส่งจากฐานข้อมูล
    $phone_number = $customer['phone_number'];
    $address = $customer['address'];
    $city = $customer['city'];
    $state = $customer['state'];
    $postal_code = $customer['postal_code'];

    $shipping_info = [
        'phone_number' => $phone_number,
        'address' => $address,
        'city' => $city,
        'state' => $state,
        'postal_code' => $postal_code
    ];
} else {
    // กรณีไม่พบข้อมูลลูกค้า
    $shipping_info = [
        'phone_number' => '',
        'address' => '',
        'city' => '',
        'state' => '',
        'postal_code' => ''
    ];
}


if ($result->num_rows > 0) {
    $total_amount = 0;
    echo '<div class="container mt-5">
            <h2 class="text-center mb-4">ตะกร้าสินค้าของคุณ</h2>';
    echo '<div class="row">';

    while ($row = $result->fetch_assoc()) {
        $total_amount += $row['total'];

        // Handle note outside HTML and echo it separately
        $noteText = isset($row["note"]) ? htmlspecialchars($row["note"]) : '';

        echo '<div class="col-md-4 mb-4">
        <div class="card">
            <img src="' . htmlspecialchars($row['image_path']) . '" alt="Product Image" class="card-img-top" style="height: 200px; object-fit: cover;">
            <div class="card-body text-center">
                <div style="font-size: 24px;" class="card-title">
                    ' . (isset($row["product_name"]) ? htmlspecialchars($row["product_name"]) : '') . '
                    <br>';

                    // Check if $noteText is empty and display a blank line if true
                    if (!empty($noteText)) {
                      echo '<span style="color: red; animation: blink 1s infinite; font-size: 18px;">' . $noteText . '</span>';
                  } else {
                      echo '<span style="color: black; animation: blink 1s infinite; font-size: 18px;">ไม่มีโปรโมชั่น</span>'; //<img src="Image file/loading.png" style="width: 20px; height: 20px;" class="loading-icon" alt="กำลังโหลด">
                  }

                  echo '      </div>
                  <p class="card-text" style="font-size: 18px;">ราคา: ' . number_format($row['price'], 2) . '฿</p>
  
                  <form method="POST" action="update_cart.php" id="cart-form-' . $row['cart_id'] . '">
                      <div class="input-group mb-3 justify-content-center">
                          <button class="btn btn-outline-secondary" style="font-size: 12px;" type="button" onclick="decrementQuantity(' . $row['cart_id'] . ')"><i class="fas fa-minus"></i> </button>
                          <input type="number" id="quantity-' . $row['cart_id'] . '" name="quantity" value="' . $row['quantity'] . '"class="form-control text-center" style="max-width: 100px;">
                          <button class="btn btn-outline-secondary" style="font-size: 12px;" type="button" onclick="incrementQuantity(' . $row['cart_id'] . ')"><i class="fas fa-plus"></i></button>
                      </div>
                      <input type="hidden" name="cart_id" value="' . $row['cart_id'] . '">
                  </form>
  
                  <p class="card-text" style="font-size: 15px;">จำนวน : ' . number_format($row['quantity']) . ' ชิ้น</p>
                  <p class="card-text" style="font-size: 15px;">รวม: ' . number_format($row['total'], 2) . '฿</p>
  
                  <!-- ฟอร์มและปุ่มลบ -->
                  <form method="POST" action="remove_item.php" id="deleteForm-' . $row['cart_id'] . '">
                      <input type="hidden" name="cart_id" value="' . $row['cart_id'] . '">
                      <button type="button" class="btn btn-danger btn-sm deleteButton" data-cart-id="' . $row['cart_id'] . '">
                          <i class="fas fa-trash-alt"></i> ลบ
                      </button>
                  </form>
              </div>
          </div>
        </div>';
      }

      echo '</div>';  // จบ row
      echo '<div class="alert alert-info text-center mt-4">
              <h4><strong>ยอดรวม:</strong> ' . number_format($total_amount, 2) . ' บาท</h4>
            </div>';

            echo '
            <script>
                function fillCurrentAddress() {
                    const data = ' . json_encode($shipping_info) . ';
                    document.querySelector("[name=\'phone_number\']").value = data.phone_number || "";
                    document.querySelector("[name=\'address\']").value = data.address || "";
                    document.querySelector("[name=\'city\']").value = data.city || "";
                    document.querySelector("[name=\'state\']").value = data.state || "";
                    document.querySelector("[name=\'postal_code\']").value = data.postal_code || "";
                }
        
                function clearForm() {
                    document.querySelector("[name=\'phone_number\']").value = "";
                    document.querySelector("[name=\'address\']").value = "";
                    document.querySelector("[name=\'city\']").value = "";
                    document.querySelector("[name=\'state\']").value = "";
                    document.querySelector("[name=\'postal_code\']").value = "";
                }
            </script>
        
            <div class="container mt-5">
                <!-- การ์ดข้อมูลการจัดส่ง -->
                <div class="card p-4 mt-4 shadow-sm">
                    <h4 class="text-center">ข้อมูลการจัดส่ง</h4>
                    <p><i class="bi bi-person-circle me-2"></i><strong>ชื่อ:</strong> ' . htmlspecialchars($customer['first_name']) . ' ' . htmlspecialchars($customer['last_name']) . '</p>
                    <p><i class="bi bi-telephone-fill me-2"></i><strong>หมายเลขโทรศัพท์:</strong> ' . htmlspecialchars($shipping_info['phone_number'] ?? '-') . '</p>
                    <p><i class="bi bi-envelope-fill me-2"></i><strong>Email:</strong> ' . htmlspecialchars($customer['email']) . '</p>
        
                    <!-- ปุ่มควบคุม -->
                    <div class="mb-3 text-center">
                        <button type="button" class="btn btn-outline-primary me-2" onclick="fillCurrentAddress()">
                            <i class="bi bi-house-door-fill"></i> ที่อยู่ปัจจุบัน
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="clearForm()">
                            <i class="bi bi-plus-circle"></i> เพิ่มที่อยู่ใหม่
                        </button>
                    </div>
        
                    <form method="POST" action="review_order.php">
                        <input type="hidden" name="customer_id" value="' . $customer_id . '">
                        <input type="hidden" name="phone_number" value="' . htmlspecialchars($shipping_info['phone_number'] ?? '') . '">
        
                        <div class="mb-3">
                            <label class="form-label">ที่อยู่:</label>
                            <input type="text" name="address" class="form-control" required>
                        </div>
        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">เมือง:</label>
                                <input type="text" name="city" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">รัฐ/จังหวัด:</label>
                                <input type="text" name="state" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">รหัสไปรษณีย์:</label>
                                <input type="text" name="postal_code" class="form-control" required>
                            </div>
                        </div>
        
                        <button type="submit" class="btn btn-primary w-100">
                            ตรวจสอบคำสั่งซื้อ
                        </button>
                    </form>
                </div>
            </div>';
        

            } else {
                echo '<div class="container mt-5">
                        <div class="alert alert-warning text-center">ตะกร้าของคุณว่างเปล่า</div>
                    </div>';
            }
            ?>
            
            <!-- Modal สำหรับรายละเอียดการชำระเงิน -->
            <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="paymentModalLabel">รายละเอียดการชำระเงิน</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="paymentDetails">
                            <!-- รายละเอียดการชำระเงินจะแสดงที่นี่ -->
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            function decrementQuantity(cartId) {
                var quantityInput = document.getElementById('quantity-' + cartId);
                var currentQuantity = parseInt(quantityInput.value);

                if (currentQuantity > 1) { // ป้องกันไม่ให้จำนวนลดลงต่ำกว่า 1
                    quantityInput.value = currentQuantity - 1;
                    updateCart(cartId, quantityInput.value);
                }
            }

            function incrementQuantity(cartId) {
                var quantityInput = document.getElementById('quantity-' + cartId);
                var currentQuantity = parseInt(quantityInput.value);

                quantityInput.value = currentQuantity + 1;
                updateCart(cartId, quantityInput.value);
            }

            function updateCart(cartId, newQuantity) {
                var form = document.getElementById('cart-form-' + cartId);
                var quantityInput = form.querySelector('input[name="quantity"]');
                quantityInput.value = newQuantity; // อัปเดตค่า quantity ใน form

                form.submit(); // ส่งฟอร์มเพื่ออัปเดตข้อมูลในเซิร์ฟเวอร์
            }
            </script>

            <!-- Import Bootstrap JavaScript -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
            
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

            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

            <!-- QR Code Library -->
            <script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script>
            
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
