<?php
session_start();

// การเชื่อมต่อฐานข้อมูลด้วย PDO
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("ไม่สามารถเชื่อมต่อฐานข้อมูล (PDO) ได้: " . $e->getMessage());
}

// ฟังก์ชันดึงข้อมูลลูกค้าพร้อมคำสั่งซื้อ กรองตามวันที่ถ้ามี
function get_customer_summary($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT COUNT(DISTINCT c.customer_id) AS total_customers,
                     SUM(o.total_amount) AS total_sales
              FROM customers c
              LEFT JOIN orders o ON c.customer_id = o.customer_id";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }
    
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงข้อมูลคำสั่งซื้อ กรองตามวันที่
function get_order_summary($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT COUNT(o.order_id) AS total_orders,
                     SUM(o.total_amount) AS total_order_value
              FROM orders o";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงสินค้าขายดี
function get_best_selling_products($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT p.product_name, SUM(oi.quantity) AS total_sold
              FROM order_items oi
              JOIN products p ON oi.product_id = p.product_id
              JOIN orders o ON oi.order_id = o.order_id";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $query .= " GROUP BY p.product_id
                ORDER BY total_sold DESC
                LIMIT 5"; // แสดงสินค้าขายดี 5 อันดับแรก

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงข้อมูลลูกค้าพร้อมคำสั่งซื้อ
function get_all_customers_orders($pdo, $start_date = null, $end_date = null) {
    $query = "SELECT c.customer_id, c.first_name, c.last_name, o.order_id, o.order_code, o.created_at, o.status, o.total_amount
              FROM customers c
              LEFT JOIN orders o ON c.customer_id = o.customer_id";
    
    if ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date";
    }

    $query .= " ORDER BY c.first_name, c.last_name";

    $stmt = $pdo->prepare($query);
    
    if ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ฟังก์ชันดึงรายการคำสั่งซื้อพร้อมสินค้า
function getOrdersWithItems($pdo) {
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

// ดึงข้อมูลลูกค้าด้วย PDO
function get_customers($pdo) {
    $query = "SELECT first_name, last_name FROM customers";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ดึงข้อมูลลูกค้าจากฐานข้อมูล
$customers = get_customers($pdo);

// รับค่าจาก URL สำหรับกรองวันที่
$start_date = $_GET['start_date'] ?? date('Y-m-d'); // วันที่เริ่มต้นเป็นวันที่ปัจจุบัน
$end_date   = $_GET['end_date'] ?? date('Y-m-d'); // วันที่สิ้นสุดเป็นวันที่ปัจจุบัน

// ดึงข้อมูลทั้งหมดที่เกี่ยวข้อง
$customer_summary = get_customer_summary($pdo, $start_date, $end_date);
$order_summary = get_order_summary($pdo, $start_date, $end_date);
$product_sales = get_best_selling_products($pdo, $start_date, $end_date);
$customers_orders = get_all_customers_orders($pdo, $start_date, $end_date);
$orders = getOrdersWithItems($pdo);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POP FLOWER - บันทึกสินค้า</title>

  <!-- Import Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Import Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Import SweetAlert2 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.5/dist/sweetalert2.min.css">

  <!-- Import styles.css -->
  <link href="css/styles.css" rel="stylesheet">

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>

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

<div class="container mt-5">
        <a href="system-list.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
        <div class="search-container d-flex flex-column align-items-center justify-content-center mb-3">
        <h2 class="text-center mb-4">📊 สรุปรายการขาย</h2>
        </div>

    <!-- แสดง SweetAlert หากมีข้อความใน SESSION -->
    <?php if (isset($_SESSION['message'])): ?>
        <script>
            Swal.fire({
                title: 'สำเร็จ!',
                text: '<?php echo $_SESSION['message']; ?>',
                icon: 'success',
                confirmButtonText: 'ตกลง'
            });
        </script>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <!-- กล่องที่ 1: ฟอร์มกรองข้อมูลตามช่วงเวลา -->
    <div class="card mb-4">
        <div class="card-body">
            <h5><i class="fas fa-filter"></i> กรองข้อมูลตามช่วงเวลา</h5>
        <form method="GET" action="">
            <div class="row">
                <div class="col-md-6">
                    <label for="start_date">วันที่เริ่มต้น</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="end_date">วันที่สิ้นสุด</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">🔍 กรองข้อมูล</button>
        </form>

            <?php if ($start_date && $end_date): ?>
                <div class="mt-4 alert alert-info">
                    <p><strong>📆 คำสั่งซื้อระหว่าง:</strong> <?php echo $start_date; ?> ถึง <?php echo $end_date; ?></p>
                    <p><strong>จำนวนคำสั่งซื้อ:</strong> <?php echo $order_summary['total_orders']; ?> รายการ</p>
                    <p><strong>ยอดรวม:</strong> <?php echo number_format($order_summary['total_order_value'], 2); ?> บาท</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- กล่องที่ 2: สรุปยอดลูกค้า คำสั่งซื้อ สินค้าขายดี -->
    <div class="row mb-4">
        <!-- ลูกค้า -->
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-body">
                    <h4 class="card-title"><i class="fas fa-users"></i> ลูกค้า</h4>
                    <p>👤 จำนวนลูกค้า: <strong><?php echo $customer_summary['total_customers']; ?></strong></p>
                    <p>💰 ยอดขายรวม: <strong><?php echo number_format($customer_summary['total_sales'], 2); ?> บาท</strong></p>
                </div>
            </div>
        </div>

        <!-- คำสั่งซื้อ -->
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-body">
                    <h4 class="card-title"><i class="fas fa-box"></i> คำสั่งซื้อ</h4>
                    <p>📦 จำนวนคำสั่งซื้อ: <strong><?php echo $order_summary['total_orders']; ?></strong></p>
                    <p>💳 ยอดรวมคำสั่งซื้อ: <strong><?php echo number_format($order_summary['total_order_value'], 2); ?> บาท</strong></p>
                </div>
            </div>
        </div>

        <!-- สินค้าที่ขายได้ -->
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-body">
                    <h4 class="card-title"><i class="fas fa-star"></i> สินค้าที่ขายได้</h4>
                    <table class="table table-sm table-bordered mt-3">
                        <thead class="table-light">
                            <tr>
                                <th>สินค้า</th>
                                <th>จำนวนที่ขายได้</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($product_sales as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><?php echo $product['total_sold']; ?> ชิ้น</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<!-- กล่องที่ 3: รายการคำสั่งซื้อของลูกค้า -->
<h4 class="mt-5">🧾 รายการคำสั่งซื้อของลูกค้า</h4>
<div class="list-group">
    <?php foreach ($customers_orders as $customer): ?>
        <?php
            $status = strtolower(trim($customer['status']));
            switch ($status) {
                case 'pending':
                    $statusClass = 'bg-warning';
                    $statusText = '💳 กำลังตรวจสอบการชำระเงิน';
                    break;
                case 'paid':
                    $statusClass = 'bg-primary';
                    $statusText = '⏳ รอดำเนินการจัดส่ง';
                    break;
                case 'processing':
                    $statusClass = 'bg-info';
                    $statusText = '🚚 กำลังจัดส่ง';
                    break;
                case 'shipped':
                    $statusClass = 'bg-success';
                    $statusText = '✅ จัดส่งสำเร็จ';
                    break;
                default:
                    $statusClass = 'bg-secondary';
                    $statusText = '🔄 ไม่ระบุสถานะ';
                    break;
            }
            $orderId = $customer['order_id'];
            $orderItems = isset($orders[$orderId]['items']) ? $orders[$orderId]['items'] : [];
        ?>
        <div class="list-group-item">
            <h5><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h5>
            <p>
                <strong>คำสั่งซื้อ:</strong> <?php echo $customer['order_code']; ?> |
                <strong>สถานะ:</strong> <span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span> |
                <strong>ยอดรวม:</strong> <?php echo number_format($customer['total_amount'], 2); ?> บาท
            </p>
            <p><strong>📅 วันที่สั่งซื้อ:</strong> <?php echo date("d/m/Y", strtotime($customer['created_at'])); ?></p>
            <div class="mt-3">
                <strong>📦 รายการสินค้า:</strong>
                <?php if (!empty($orderItems)): ?>
                    <?php foreach ($orderItems as $item): ?>
                        <div class="d-flex align-items-center border rounded p-2 mb-2" style="background-color: #f9f9f9;">
                            <img src="<?php echo $item['image_path']; ?>" alt="Product" style="width: 50px; height: 50px; object-fit: cover;" class="me-3">
                            <div class="flex-grow-1">
                                <div><strong><?php echo $item['product_name']; ?></strong></div>
                                <div>จำนวน: <?php echo $item['quantity']; ?> | ราคา: <?php echo number_format($item['total_price'], 2); ?> บาท</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <form method="get" action="export_orders_pdf.php" target="_blank" class="mb-3">
                        <input type="hidden" name="order_id" value="<?php echo $orderId; ?>"> <!-- ส่ง order_id -->
                        <!-- หรือถ้าต้องการส่งช่วงวันที่ -->
                        <input type="hidden" name="start_date" value="<?php echo $start_date; ?>">
                        <input type="hidden" name="end_date" value="<?php echo $end_date; ?>">
                        <button type="submit" class="btn btn-danger">📄 ส่งออกเป็น PDF</button>
                    </form>                                                                       
                <?php else: ?>
                    <p class="text-muted">ไม่มีรายการสินค้า</p>
                <?php endif; ?>
            </div>
            <hr>
        </div>
    <?php endforeach; ?>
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
