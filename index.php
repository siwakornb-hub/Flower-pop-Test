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
      <meta name="description" content="ป๊อป ฟรอริส ร้านดอกไม้กองบิน56">
      <meta name="keywords" content="ร้านดอกไม้, ดอกไม้, กองบิน56, ป๊อป ฟรอริส">

      <title>ป๊อป ฟรอริส ร้านดอกไม้กองบิน56</title>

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
document.addEventListener('DOMContentLoaded', function () {
    handleOutOfStock();        // จัดการสถานะสินค้าหมด
    setupAddToCartButtons();   // ตั้งค่า Event Listener สำหรับปุ่ม "เพิ่มใส่ตะกร้า"
    checkLoginStatus();        // ตรวจสอบสถานะการเข้าสู่ระบบ
}); 

function handleOutOfStock() {
    const outOfStockItems = document.querySelectorAll('.product-item.out-of-stock');

    outOfStockItems.forEach(item => {
        const soldOutMessage = item.querySelector('.sold-out-message');
        if (soldOutMessage) {
            soldOutMessage.style.opacity = '1';
        }

        const addToCartBtn = item.querySelector('.add-to-cart-btn');
        if (addToCartBtn) {
            addToCartBtn.disabled = true;
            addToCartBtn.textContent = "สินค้าหมด";
        }
    });
}

function setupAddToCartButtons() {
    const products = document.querySelectorAll('.product-item');

    products.forEach(product => {
        let addToCartBtn = product.querySelector('.add-to-cart-btn');

        if (!addToCartBtn) {
            addToCartBtn = document.createElement('button');
            addToCartBtn.classList.add('btn', 'btn-success', 'add-to-cart-btn');
            addToCartBtn.textContent = 'เพิ่มใส่ตะกร้า';
            product.querySelector('.add-to-cart-container').appendChild(addToCartBtn);
        }

        const soldOutMessage = product.querySelector('.sold-out-message');
        if (!soldOutMessage) {
            addToCartBtn.disabled = false;
            addToCartBtn.textContent = 'เพิ่มใส่ตะกร้า';
            addToCartBtn.style.display = "inline-block";
        } else {
            addToCartBtn.style.display = "none";  
        }

        addToCartBtn.addEventListener('click', function () {
            addToCart(product.getAttribute('data-product-id'), product);
        });
    });
}

function addToCart(productId, product) {
    const isLoggedIn = <?php echo isset($_SESSION['customer_id']) ? 'true' : 'false'; ?>;

    if (!isLoggedIn) {
        showLoginNotification();
        return;
    }

    Swal.fire({
        title: "กำลังเพิ่มสินค้า...",
        text: "กรุณารอสักครู่",
        icon: "info",
        allowOutsideClick: false,
        showConfirmButton: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    const scrollPosition = window.scrollY;

    fetch(`add_to_cart.php?add_to_cart=true&product_id=${productId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: "เพิ่มสินค้าสำเร็จ!",
                text: "สินค้าได้ถูกเพิ่มลงตะกร้า",
                icon: "success",
                timer: 2000,
                showConfirmButton: false
            });

            setTimeout(() => {
                location.reload();
                window.scrollTo(0, scrollPosition);
            }, 2000);
        } else {
            Swal.fire({
                title: "เกิดข้อผิดพลาด!",
                text: "ไม่สามารถเพิ่มสินค้าได้",
                icon: "error",
                timer: 3000,
                showConfirmButton: false
            });
        }
    })
    .catch(error => {
        console.error("Error:", error);
        Swal.fire({
            title: "เกิดข้อผิดพลาด!",
            text: "ไม่สามารถเพิ่มสินค้าได้",
            icon: "error",
            timer: 5000,
            showConfirmButton: false
        });
    });
}


  function showLoginNotification() {
    Swal.fire({
        title: "กรุณาเข้าสู่ระบบ",
        text: "เข้าสู่ระบบเพื่อเพิ่มสินค้าลงตะกร้า",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "เข้าสู่ระบบ",
        cancelButtonText: "ปิด",
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'customer.php'; // ไปหน้าล็อกอิน
        }
    });
}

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

      <!-- ส่วน Carousel -->
      <div class="container mt-5">
      <div id="imageCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="3500">
        <div class="carousel-inner">
          <div class="carousel-item active text-center">
            <img src="Image file/PHOTO1/Image 1.png" class="d-block mx-auto sizeimg" alt="Image 1">
          </div>
          <div class="carousel-item text-center">
            <img src="Image file/PHOTO1/Image 2.png" class="d-block mx-auto sizeimg" alt="Image 2">
          </div>
          <div class="carousel-item text-center">
            <img src="Image file/PHOTO1/Image 3.png" class="d-block mx-auto sizeimg" alt="Image 3">
          </div>
        </div>
      </div>
    </div>


      <!-- ส่วน Main Content -->
      <main class="container my-4">
        <div class="row">
          <div class="col-md-8">
            <p style="font-family: 'Mitr', serif; margin-left: 0.5rem; margin-bottom: 0px; color: #000000;" class="sizetext-d">เกี่ยวกับร้าน</p>
            <p style="font-family: 'Mitr', serif; margin-left: 0.5rem; margin-bottom: 0px; font-weight: 250;" class="sizetext-c">
            เลขที่ 107 ต.ควนลัง อ.หาดใหญ่ จ.สงขลา 90110</p>
          </div>
        </div>
      </main>
      
      <main>
      <div class="container mt-5">
      <p style="font-family: 'Mitr', serif; margin-left: 0.5rem; margin-bottom: 0px; color: #000000;" class="sizetext-d text-center">สินค้าเเนะนำ</p>
        <hr>
      <div class="row" style="background-color: #FFFACD;">
      <?php
// ดึงข้อมูลสินค้าจากฐานข้อมูล พร้อมคำนวณราคารวม จำกัดแค่ 4 รายการ โดยการสุ่ม
$sql = "SELECT product_orders_id, product_name, price, quantity, image_path, description, note, (price * quantity) AS total FROM products ORDER BY RAND() LIMIT 4";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    // Loop through the products
    while ($row = $result->fetch_assoc()) {
        // Check if the product is out of stock
        $soldOut = $row["quantity"] == 0 ? 'out-of-stock' : ''; // Add class if sold out
        
        // Handle note outside HTML and echo it separately
        $noteText = isset($row["note"]) ? htmlspecialchars($row["note"]) : '';
        
        // Display product items
        echo '
        <div class="col-md-4 col-sm-6 col-12 mb-2 product-item ' . $soldOut . '" data-product-id="' . htmlspecialchars($row["product_orders_id"]) . '">
            <div class="card h-100">
                <div class="image-container">
                    <img src="' . htmlspecialchars($row["image_path"]) . '" class="card-img-top" alt="รูปภาพสินค้า">
                    ' . ($row["quantity"] == 0 ? '<div class="sold-out-message">สินค้าหมด</div>' : '') . '
                    <div class="add-to-cart-container">';
                    
                    // Only show Add to Cart button if in stock
                    if ($row["quantity"] > 0) {
                        echo '<button class="btn btn-success add-to-cart-btn" data-product-id="' . htmlspecialchars($row['product_orders_id']) . '">เพิ่มใส่ตะกร้า</button>';
                    }
                    
                    echo '</div>
                </div>
                <div class="card-body text-center">
                    <div style="font-size: 24px;" class="card-title">
                        ' . htmlspecialchars($row["product_name"]) . '
                        <br>';

                    // Check if $noteText is empty and display a blank line if true
                    if (!empty($noteText)) {
                        echo '<span style="color: red; animation: blink 1s infinite; font-size: 18px;">' . $noteText . '</span>';
                    } else {
                        echo '<span style="color: black; animation: blink 1s infinite; font-size: 18px;">ไม่มีโปรโมชั่น</span>'; //<img src="Image file/loading.png" style="width: 20px; height: 20px;" class="loading-icon" alt="กำลังโหลด">
                    }

                    echo '</div>
                    <p class="card-text">' . (isset($row["description"]) ? nl2br($row["description"]) : 'ไม่มีรายละเอียด') . '</p>
                    <p class="card-text"><a>ราคา : </a>' . number_format($row["price"], 2) . ' ฿</p>
                    <p class="card-text"><a>จำนวน : </a>' . (isset($row["quantity"]) ? $row["quantity"] : '0') . ' ชิ้น</p>
                    <input type="hidden" value="' . (isset($row["product_orders_id"]) ? $row["product_orders_id"] : '') . '" class="product-id">
                </div>
            </div>
        </div>';

    }
} else {
    echo "<p>ไม่พบสินค้า</p>";
}
?>

      </div>
  </div>
    </main>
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
