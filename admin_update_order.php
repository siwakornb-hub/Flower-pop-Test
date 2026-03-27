<?php
session_start();

// ✅ เชื่อมต่อฐานข้อมูลแบบ PDO
$host = "localhost";
$dbname = "flowerpo_db";
$username = "flowerpo_db";
$password = "Tang@118";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}

// ✅ ดึงรายการคำสั่งซื้อพร้อมสินค้า
function getOrderItemsByOrderId($orderId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT oi.*, p.product_name, p.image_path
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getOrdersWithItems() {
    global $pdo;
    $stmt = $pdo->query("
          SELECT 
              o.*, c.first_name, c.last_name, c.address, c.city, c.state, c.postal_code,
              oi.order_item_id, oi.product_id, oi.quantity, (oi.quantity * oi.price) AS total_price,
              p.product_name, p.image_path
          FROM orders o
          JOIN customers c ON o.customer_id = c.customer_id
          LEFT JOIN order_items oi ON o.order_id = oi.order_id
          LEFT JOIN products p ON oi.product_id = p.product_id
          ORDER BY o.created_at DESC
    ");

    $orders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $id = $row['order_id'];
        if (!isset($orders[$id])) {
            $orders[$id] = [
                'order_id' => $id,
                'order_code' => $row['order_code'],
                'created_at' => $row['created_at'],
                'status' => $row['status'],
                'courier' => $row['courier'],
                'tracking_number' => $row['tracking_number'],
                'customer_name' => $row['first_name'] . ' ' . $row['last_name'],
                'customer_address' => $row['address'],
                'customer_city' => $row['city'],
                'customer_state' => $row['state'],
                'customer_postal_code' => $row['postal_code'],
                'items' => []
            ];
        }

        if (!empty($row['product_id'])) {
            $orders[$id]['items'][] = [
                'product_id' => $row['product_id'],
                'quantity' => $row['quantity'],
                'price' => $row['price'],
                'total_price' => $row['total_price'],
                'product_name' => $row['product_name'],
                'image_path' => $row['image_path']
            ];
        }
    }

    return $orders;
}

// ✅ จัดการ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

    if (isset($_POST['ship_order'])) {
        $orderItems = getOrderItemsByOrderId($orderId);
        foreach ($orderItems as $item) {
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE product_id = ?");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->prepare("UPDATE orders SET status = 'processing' WHERE order_id = ?")->execute([$orderId]);

        $_SESSION['message'] = '📦 ส่งสินค้าและตัดสต็อกเรียบร้อยแล้ว';
        header("Location: admin_update_order.php");
        exit();
    }

    if (isset($_POST['update_status'])) {
        $status = $_POST['status'] ?? '';
        $courier = $_POST['courier'] ?? '';
        $tracking_number = $_POST['tracking_number'] ?? '';

        $pdo->prepare("UPDATE orders SET status = ?, courier = ?, tracking_number = ? WHERE order_id = ?")
            ->execute([$status, $courier, $tracking_number, $orderId]);

        $_SESSION['message'] = '✅ อัปเดตคำสั่งซื้อเรียบร้อยแล้ว';
        header("Location: admin_update_order.php");
        exit();
    }
}

$orders = getOrdersWithItems();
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
  
  <style>
.read-indicator {
    font-size: 1.2rem;
    vertical-align: middle;
}
</style>

</head>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

    <div class="container-fluid my-3" style="padding-left: 120px;padding-right: 120px;">
        <a href="system-list.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
        </div>

    <?php if (isset($_SESSION['message'])): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: '<?php echo $_SESSION["message"]; ?>',
            confirmButtonColor: '#3085d6'
        });
    </script>
    <?php unset($_SESSION['message']); ?>
<?php endif; ?>

<div class="container mt-4 text-left">
    <h3 class="mb-4">📋 รายการคำสั่งซื้อ</h3>

<!-- ปุ่มรีเซ็ต -->
<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-warning rounded-pill shadow-sm" onclick="resetPage()">
        <i class="bi bi-arrow-repeat"></i> 🔄 รับคำสั่งซื้อใหม่
    </button>
</div>

<!-- ปรับแต่งเพิ่มเติมด้วย CSS -->
<style>
    .btn-warning {
        background-color: #f39c12;
        border-color: #f39c12;
        color: #fff;
    }

    .btn-warning:hover {
        background-color: #e67e22;
        border-color: #e67e22;
        color: #fff;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .btn-warning:focus {
        box-shadow: 0 0 0 0.2rem rgba(243, 156, 18, 0.5);
    }

    .btn-lg {
        padding: 10px 20px;
        font-size: 1.2rem;
    }
</style>
    
    <div class="accordion" id="ordersAccordion">
    <?php if (!empty($orders)): ?>
        <?php foreach ($orders as $index => $order): ?>
            <div class="accordion-item mb-3">
            <h2 class="accordion-header d-flex justify-content-between align-items-center" id="heading<?php echo $index; ?>">
                <!-- สถานะการอ่าน -->
                <span class="read-indicator unread" id="indicator1" data-index="1">🔔</span>
                <button class="accordion-button collapsed flex-grow-1 text-start" type="button"
                    data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>"
                    aria-expanded="false" aria-controls="collapse<?php echo $index; ?>">
                    📦 รหัสคำสั่งซื้อ: <strong class="ms-2"><?php echo $order['order_code']; ?></strong> — <?php echo $order['customer_name']; ?>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary ms-2 toggle-btn" data-target="#collapse<?php echo $index; ?>">
                    กด 
                </button>
                <p> <hr> </p>
            </h2>
                <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#ordersAccordion">
                    <div class="accordion-body">
                        <form method="POST">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <p><strong>ชื่อลูกค้า:</strong> <?php echo $order['customer_name']; ?></p>
                                    <p><strong>ที่อยู่:</strong> <?php echo $order['customer_address']; ?></p>
                                    <p><strong>เมือง:</strong> <?php echo $order['customer_city']; ?></p>
                                    <p><strong>รัฐ:</strong> <?php echo $order['customer_state']; ?></p>
                                    <p><strong>รหัสไปรษณีย์:</strong> <?php echo $order['customer_postal_code']; ?></p>
                                    <p><strong>วันที่สั่ง:</strong> <?php echo date("d/m/Y", strtotime($order['created_at'])); ?></p>

                                    <div class="mt-3">
                                        <strong>รายการสินค้า:</strong>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <div class="d-flex align-items-center border rounded p-2 mb-2 bg-light">
                                                <img src="<?php echo $item['image_path']; ?>" alt="Product" style="width: 50px; height: 50px; object-fit: cover;" class="me-3">
                                                <div class="flex-grow-1">
                                                    <div><strong><?php echo $item['product_name']; ?></strong></div>
                                                    <div>จำนวน: <?php echo $item['quantity']; ?> | ราคา: <?php echo number_format($item['total_price'], 2); ?> บาท</div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <p class="mt-3"><strong>สถานะ:</strong>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="pending" <?php if ($order['status'] == 'pending') echo 'selected'; ?>>💳 กำลังตรวจสอบ</option>
                                            <option value="paid" <?php if ($order['status'] == 'paid') echo 'selected'; ?>>⏳ รอดำเนินการ</option>
                                            <option value="processing" <?php if ($order['status'] == 'processing') echo 'selected'; ?>>🚚 กำลังจัดส่ง</option>
                                            <option value="shipped" <?php if ($order['status'] == 'shipped') echo 'selected'; ?>>✅ จัดส่งสำเร็จ</option>
                                        </select>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>บริษัทขนส่ง:</strong>
                                        <select name="courier" class="form-select form-select-sm">
                                            <option value="">-- เลือก --</option>
                                            <option value="Kerry Express" <?php if ($order['courier'] == 'Kerry Express') echo 'selected'; ?>>Kerry Express</option>
                                            <option value="J&T Express" <?php if ($order['courier'] == 'J&T Express') echo 'selected'; ?>>J&T Express</option>
                                            <option value="ไปรษณีย์ไทย" <?php if ($order['courier'] == 'ไปรษณีย์ไทย') echo 'selected'; ?>>ไปรษณีย์ไทย</option>
                                            <option value="Flash Express" <?php if ($order['courier'] == 'Flash Express') echo 'selected'; ?>>Flash Express</option>
                                        </select>
                                    </p>

                                    <?php
                                        $courierFile = strtolower(str_replace([' ', '&'], '', $order['courier']));
                                        $iconPath = "images/couriers/{$courierFile}.png";
                                        if (!empty($order['courier']) && file_exists($iconPath)):
                                    ?>
                                        <p><strong>ขนส่ง:</strong></p>
                                        <img src="<?php echo $iconPath; ?>" alt="<?php echo $order['courier']; ?>" style="height: 30px;" class="mb-2">
                                    <?php endif; ?>  

                                    <p><strong>รหัสติดตาม:</strong>
                                        <input type="text" name="tracking_number" class="form-control form-control-sm" placeholder="รหัสติดตาม" value="<?php echo htmlspecialchars($order['tracking_number']); ?>">
                                    </p>
                                </div>
                            </div>

                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">

                            <div class="d-flex justify-content-end">
                                <?php if ($order['status'] === 'paid'): ?>
                                    <button type="submit" name="ship_order" class="btn btn-primary btn-sm me-2">
                                        <i class="bi bi-truck"></i> ส่งสินค้า
                                    </button>
                                <?php endif; ?>
                                <button type="submit" name="update_status" class="btn btn-success btn-sm">
                                    <i class="bi bi-save"></i> บันทึก
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <hr>
        <?php endforeach; ?>

    <?php else: ?>
        <div class="alert alert-warning text-center">ไม่พบคำสั่งซื้อ</div>
    <?php endif; ?>
    </div>

</div>

<!-- Bootstrap JS & Toast -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.addEventListener('DOMContentLoaded', () => {
        <?php if (isset($_SESSION['message'])): ?>
            const toastEl = document.getElementById('toastSuccess');
            const toast = new bootstrap.Toast(toastEl);
            toast.show();
        <?php endif; unset($_SESSION['message']); ?>
    });
</script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <footer class="footer text-center">
    <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    function viewDetails(orderId) {
      fetch('get_order_details.php?order_id=' + orderId)
        .then(response => response.json())
        .then(data => {
          Swal.fire({
            title: 'รายละเอียดคำสั่งซื้อ #' + data.order_code,
            html: `
              <strong>ข้อมูลลูกค้า:</strong><br>
              ชื่อลูกค้า: ${data.customer_name}<br>
              ที่อยู่: ${data.customer_address}<br><br>

              <strong>ข้อมูลคำสั่งซื้อ:</strong><br>
              วันที่สั่งซื้อ: ${data.order_date}<br>
              สถานะ: ${data.status == 'pending' ? '⏳ รอดำเนินการ' : 
                         data.status == 'paid' ? '💳 ชำระเงินแล้ว' :
                         data.status == 'processing' ? '🔨 กำลังดำเนินการ' : 
                         '🚚 จัดส่งแล้ว'}<br><br>

              <strong>รายการสินค้า:</strong><br>
              ${data.products.map(product => `<p>• ${product.product_name} (จำนวน: ${product.quantity})</p>`).join('')}
            `,
            icon: 'info',
            confirmButtonText: 'ปิด'
          });
        });
    }
  </script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ACCORDION_KEY = 'openAccordions';

        // อ่านสถานะเปิดจาก localStorage
        const openItems = JSON.parse(localStorage.getItem(ACCORDION_KEY)) || [];

        // เปิดเฉพาะอันที่เคยเปิดไว้
        openItems.forEach(id => {
            const el = document.getElementById(id);
            if (el) new bootstrap.Collapse(el, { toggle: true });
        });

        // ตรวจจับการเปิด/ปิดแต่ละลิ้นชัก
        const items = document.querySelectorAll('.accordion-collapse');
        items.forEach(item => {
            item.addEventListener('show.bs.collapse', function () {
                const updated = new Set(JSON.parse(localStorage.getItem(ACCORDION_KEY)) || []);
                updated.add(this.id);
                localStorage.setItem(ACCORDION_KEY, JSON.stringify([...updated]));
            });

            item.addEventListener('hide.bs.collapse', function () {
                const updated = new Set(JSON.parse(localStorage.getItem(ACCORDION_KEY)) || []);
                updated.delete(this.id);
                localStorage.setItem(ACCORDION_KEY, JSON.stringify([...updated]));
            });
        });
    });
</script>

<style>
.read-indicator {
    font-size: 1.2rem;
    transition: color 0.3s ease;
}

.unread {
    color: red;
}

.read {
    color: green;
}

.processing {
    color: yellow;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ACCORDION_KEY = 'openAccordions';
    let openItems = [];

    // โหลดรายการ Accordion ที่เปิดไว้จาก localStorage
    try {
        openItems = JSON.parse(localStorage.getItem(ACCORDION_KEY)) || [];
    } catch (e) {
        console.warn('Cannot access localStorage:', e);
        openItems = [];
    }

    // เปิดรายการที่เคยเปิดไว้
    openItems.forEach(id => {
        const el = document.getElementById(id);
        if (el) new bootstrap.Collapse(el, { toggle: true });
    });

    // เปิด/ปิด accordion ด้วยปุ่ม toggle-btn
    document.querySelectorAll('.toggle-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target').replace('#', '');
            const targetEl = document.getElementById(targetId);
            const collapse = bootstrap.Collapse.getInstance(targetEl) || new bootstrap.Collapse(targetEl, { toggle: false });

            if (targetEl.classList.contains('show')) {
                collapse.hide();
            } else {
                collapse.show();
            }
        });
    });

    // เก็บสถานะ accordion ที่เปิด/ปิด ลง localStorage
    document.querySelectorAll('.accordion-collapse').forEach(collapseEl => {
        collapseEl.addEventListener('shown.bs.collapse', function () {
            let id = this.id;
            if (!openItems.includes(id)) {
                openItems.push(id);
                localStorage.setItem(ACCORDION_KEY, JSON.stringify(openItems));
            }
        });

        collapseEl.addEventListener('hidden.bs.collapse', function () {
            let id = this.id;
            openItems = openItems.filter(openId => openId !== id);
            localStorage.setItem(ACCORDION_KEY, JSON.stringify(openItems));
        });
    });

    // จัดการสถานะ "อ่านแล้ว"
    document.querySelectorAll('.read-indicator').forEach(function(indicator) {
        indicator.addEventListener('click', function () {
            const index = this.dataset.index;
            markAsRead(index);
        });
    });
});

// เปลี่ยนสถานะเป็นอ่านแล้ว
function markAsRead(orderIndex) {
    const indicator = document.getElementById('indicator' + orderIndex);
    if (indicator) {
        indicator.classList.remove('unread');
        indicator.textContent = '✔️';
    }
}
</script>

<script>
// ฟังก์ชันรีเซ็ต (refresh หน้า)
function resetPage() {
    location.reload();
}
</script>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>