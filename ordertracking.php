<?php
// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ตรวจสอบ session และ login
session_start();
if (!isset($_SESSION['customer_id'])) {
    echo "<p class='text-danger text-center'>กรุณาเข้าสู่ระบบก่อน</p>";
    exit();
}

$customerId = $_SESSION['customer_id'];

// ✅ ดึงข้อมูลคำสั่งซื้อ + รายการสินค้า + ขนส่ง รวมใน query เดียว
$sql = "
    SELECT 
        o.order_id,
        o.order_code,
        o.created_at,
        o.status,
        o.courier,
        o.tracking_number,
        oi.order_item_id,
        oi.product_id,
        oi.quantity AS item_quantity,
        oi.total_price AS item_price,
        p.product_name,
        p.image_path
    FROM 
        orders o
    LEFT JOIN 
        order_items oi ON o.order_id = oi.order_id
    LEFT JOIN 
        products p ON oi.product_id = p.product_id
    WHERE 
        o.customer_id = ?
    ORDER BY o.created_at DESC
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

// ✅ รวมข้อมูลทั้งหมดใน array เดียว
$orders = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['order_id'];
    if (!isset($orders[$order_id])) {
        $orders[$order_id] = [
            'order_code' => $row['order_code'],
            'created_at' => $row['created_at'],
            'status' => $row['status'],
            'courier' => $row['courier'],
            'tracking_number' => $row['tracking_number'],
            'items' => []
        ];
    }

    if (!empty($row['product_id'])) {
        $orders[$order_id]['items'][] = [
            'order_item_id' => $row['order_item_id'],
            'product_id' => $row['product_id'],
            'quantity' => $row['item_quantity'],
            'total_price' => $row['item_price'],
            'product_name' => $row['product_name'],
            'image_path' => $row['image_path']
        ];
    }
}

// นับเฉพาะ order ที่สถานะยังไม่เป็น 'shipped'
$order_count = count(array_filter($orders, function($order) {
  return $order['status'] !== 'shipped';
}));

$stmt->close();
$conn->close();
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


<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- ✅ หัวข้อหลัก -->
            <h2 class="mb-4 text-center fw-bold text-dark">🛒 รายการคำสั่งซื้อของคุณ</h2>

            <?php if (!empty($orders)): ?>
    <?php foreach ($orders as $orderId => $order): ?>
        <div class="order-box mb-4 p-4 rounded shadow-sm" 
             style="background-color: #fdfdfd; border-left: 5px solid #ffb6c1;">
            <p class="mb-2 text-dark fs-5">🧾 <strong>รหัสคำสั่งซื้อ: #<?php echo $order['order_code']; ?></strong></p>
            <p class="mb-2 text-muted">📅 วันที่สั่งซื้อ: <?php echo date("d/m/Y", strtotime($order['created_at'])); ?></p>

            <!-- สถานะ -->
            <label class="form-label fw-bold">🔖 สถานะคำสั่งซื้อ:</label>
            <span class="badge 
            <?php 
              $statusClass = '';
              $statusText = '';

              switch ($order['status']) {
                  case 'pending':
                      $statusClass = 'bg-warning';
                      $statusText = '💳 กำลังตรวจสอบการชำระเงิน';
                      break;
                  case 'paid':
                      $statusClass = 'bg-primary';
                      $statusText = '⏳ ชำระเงินเสำเร็จ รอดำเนินการจัดส่ง';
                      break;
                  case 'processing':
                      $statusClass = 'bg-info';
                      $statusText = '🚚 กำลังจัดส่ง';
                      break;
                  case 'shipped':
                      $statusClass = 'bg-success';
                      $statusText = '✅ จัดส่งสำเร็จ';
                      break;
              }
          ?>

<div class="card shadow-sm">
    <div class="card-body text-white <?= $statusClass ?> rounded">
        <p class="mb-0 fs-6 fw-semibold text-center"><?= $statusText ?></p>
    </div>

            </span>

    <!-- ขนส่ง -->
    <?php if (!empty($order['courier']) || !empty($order['tracking_number'])): ?>
        <hr>
        <div class="mb-2">
            <?php if (!empty($order['courier'])): ?>
                <div>🚛 บริษัทขนส่ง: <strong><?php echo htmlspecialchars($order['courier']); ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($order['tracking_number'])): ?>
                <div>
                    🔎 หมายเลขติดตามพัสดุ: 
                    <span id="tracking-number" class="text-primary"><?php echo htmlspecialchars($order['tracking_number']); ?></span>
                    <button class="btn btn-sm btn-outline-secondary ms-2" onclick="copyTrackingNumber()">คัดลอก</button>
                </div>
            <?php endif; ?>
        </div>
        <hr>
    <?php endif; ?>

    <!-- JavaScript -->
    <script>
    function copyTrackingNumber() {
        const trackingText = document.getElementById("tracking-number").innerText;
        navigator.clipboard.writeText(trackingText).then(function() {
            // หากใช้ SweetAlert2
            Swal.fire({
                icon: 'success',
                title: 'คัดลอกเรียบร้อย',
                text: 'หมายเลขติดตามถูกคัดลอกแล้ว!',
                timer: 1500,
                showConfirmButton: false
            });
        }).catch(function(err) {
            alert("ไม่สามารถคัดลอกได้: " + err);
        });
    }
    </script>

            <!-- รายการสินค้า -->
            <div class="mt-3">
                <strong>📦 รายการสินค้า:</strong>
                <?php foreach ($order['items'] as $item): ?>
                    <div class="d-flex align-items-center border rounded p-2 mb-2" style="background-color: #f9f9f9;">
                        <img src="<?php echo $item['image_path']; ?>" alt="Product" style="width: 60px; height: 60px; object-fit: cover;" class="me-3 rounded">
                        <div class="flex-grow-1">
                            <div><strong><?php echo $item['product_name']; ?></strong></div>
                            <div>จำนวน: <?php echo $item['quantity']; ?> | 
                                ราคา: <?php echo number_format($item['total_price'], 2); ?> บาท
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="alert alert-warning text-center">ไม่พบคำสั่งซื้อ</div>
<?php endif; ?>

        </div>
    </div>
</div>
</div>


<script>
    function showOrderDetails(orderId) {
        fetch("get_order_details.php?order_id=" + orderId)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    console.error(data.error);
                    return;
                }

                const container = document.getElementById("order-details-" + orderId);
                container.innerHTML = ""; // เคลียร์ก่อน

                data.order_items.forEach(item => {
                    const div = document.createElement("div");
                    div.textContent = `รหัสสินค้า: ${item.product_orders_id} | ชื่อสินค้า: ${item.product_name} | จำนวน: ${item.quantity} | ราคา: ${item.price}`;
                    container.appendChild(div);
                });
            })
            .catch(err => console.error("Fetch error:", err));
    }

    // ✅ เรียกดูคำสั่งซื้อทั้งหมดทันทีเมื่อโหลดหน้า
    document.addEventListener("DOMContentLoaded", function () {
        <?php foreach ($orders as $orderId => $order): ?>
            showOrderDetails(<?php echo $orderId; ?>);
        <?php endforeach; ?>
    });
</script>


    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3">
        <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
    </footer>

</body>
</html>