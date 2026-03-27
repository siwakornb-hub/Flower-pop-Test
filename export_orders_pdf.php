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

// ฟังก์ชันดึงข้อมูลคำสั่งซื้อพร้อมสินค้า
function getOrdersWithItems($pdo, $order_id = null, $start_date = null, $end_date = null) {
    $query = "SELECT 
                o.order_id, o.order_code, o.created_at, o.status, o.total_amount,
                c.first_name, c.last_name, c.address, c.city, c.state, c.postal_code,
                oi.order_item_id, oi.product_id, oi.quantity, (oi.quantity * oi.price) AS total_price,
                p.product_name, p.image_path
              FROM orders o
              JOIN customers c ON o.customer_id = c.customer_id
              LEFT JOIN order_items oi ON o.order_id = oi.order_id
              LEFT JOIN products p ON oi.product_id = p.product_id";
    
    if ($order_id) {
        $query .= " WHERE o.order_id = :order_id"; // กรองตาม order_id
    } elseif ($start_date && $end_date) {
        $query .= " WHERE o.created_at BETWEEN :start_date AND :end_date"; // กรองตามวันที่
    }

    $query .= " ORDER BY o.created_at DESC"; // ปรับการจัดเรียงคำสั่งซื้อ

    $stmt = $pdo->prepare($query);

    if ($order_id) {
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
    } elseif ($start_date && $end_date) {
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
    }

    $stmt->execute();

    // จัดกลุ่มข้อมูลคำสั่งซื้อพร้อมรายการสินค้าของแต่ละคำสั่งซื้อ
    $orders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $order_id = $row['order_id'];
        if (!isset($orders[$order_id])) {
            $orders[$order_id] = [
                'order_id' => $order_id,
                'order_code' => $row['order_code'],
                'created_at' => $row['created_at'],
                'status' => $row['status'],
                'total_amount' => $row['total_amount'],
                'customer_name' => $row['first_name'] . ' ' . $row['last_name'],
                'customer_address' => $row['address'],
                'customer_city' => $row['city'],
                'customer_state' => $row['state'],
                'customer_postal_code' => $row['postal_code'],
                'items' => [] // เริ่มต้นรายการสินค้าเป็น array ว่าง
            ];
        }

        // เก็บข้อมูลสินค้าแต่ละรายการในคำสั่งซื้อ
        if (!empty($row['product_id'])) {
            $orders[$order_id]['items'][] = [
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

// รับค่าจาก URL สำหรับกรอง
$order_id = $_GET['order_id'] ?? null; // ตรวจสอบ order_id
$start_date = $_GET['start_date'] ?? null; // วันที่เริ่มต้น
$end_date = $_GET['end_date'] ?? null; // วันที่สิ้นสุด

// ดึงข้อมูลคำสั่งซื้อพร้อมสินค้า
$orders = getOrdersWithItems($pdo, $order_id, $start_date, $end_date);
require_once('tcpdf/tcpdf.php');

// ตั้งค่าเอกสาร PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetMargins(15, 15, 15);
$pdf->SetFont('thsarabunnew', '', 16);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

foreach ($orders as $order) {
    $pdf->AddPage();

    // โลโก้ร้าน
    $logoPath = 'Image file/PHOTO1/logo.jpg';
    if (file_exists($logoPath)) {
        $pdf->Image($logoPath, 90, 10, 30);
    }

    // ชื่อร้าน
    $pdf->Ln(25);
    $pdf->SetFont('thsarabunnew', 'B', 26);
    $pdf->Cell(0, 10, 'ป๊อป ฟรอริส', 0, 1, 'C');
    $pdf->SetFont('thsarabunnew', '', 20);
    $pdf->Cell(0, 8, 'ร้านดอกไม้กองบิน 56', 0, 1, 'C');

    $pdf->SetFont('thsarabunnew', '', 18);
    $pdf->Cell(0, 8, 'ใบเสร็จคำสั่งซื้อ', 0, 1, 'C');


    // เส้นคั่น
    $pdf->Ln(5);
    $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
    $pdf->Ln(5);

    // สถานะคำสั่งซื้อ
    $status = strtolower(trim($order['status']));
    $statusText = match ($status) {
        'pending' => 'กำลังตรวจสอบการชำระเงิน',
        'paid' => 'รอดำเนินการจัดส่ง',
        'processing' => 'กำลังจัดส่ง',
        'shipped' => 'จัดส่งสำเร็จ',
        default => 'ไม่ระบุสถานะ',
    };

    // รายละเอียดคำสั่งซื้อ
    $pdf->SetFont('thsarabunnew', '', 18);
    $pdf->Cell(45, 8, 'ชื่อลูกค้า:', 0, 0);
    $pdf->Cell(0, 8, $order['customer_name'], 0, 1);
    $pdf->Cell(45, 8, 'หมายเลขคำสั่งซื้อ:', 0, 0);
    $pdf->Cell(0, 8, $order['order_code'], 0, 1);
    $pdf->Cell(45, 8, 'วันที่สั่งซื้อ:', 0, 0);
    $pdf->Cell(0, 8, date("d/m/Y", strtotime($order['created_at'])), 0, 1);
    $pdf->Cell(45, 8, 'สถานะคำสั่งซื้อ:', 0, 0);
    $pdf->Cell(0, 8, $statusText, 0, 1);

    $pdf->Ln(8);
    $pdf->SetFont('thsarabunnew', 'B', 18);
    $pdf->Cell(0, 10, 'รายการสินค้า', 0, 1);
    $pdf->SetFont('thsarabunnew', '', 17);

    // หัวตารางสินค้า
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(30, 10, 'รูป', 1, 0, 'C', true);
    $pdf->Cell(80, 10, 'สินค้า', 1, 0, 'L', true);
    $pdf->Cell(30, 10, 'จำนวน', 1, 0, 'C', true);
    $pdf->Cell(35, 10, 'ราคารวม (บาท)', 1, 1, 'R', true);

    $totalProductAmount = 0;

    if (!empty($order['items'])) {
        foreach ($order['items'] as $item) {
            $startY = $pdf->GetY();

            // คอลัมน์รูป
            if (!empty($item['image_path']) && file_exists($item['image_path'])) {
                $pdf->Cell(30, 30, '', 1, 0);
                $pdf->Image($item['image_path'], $pdf->GetX() - 30 + 2, $startY + 2, 26, 26);
            } else {
                $pdf->Cell(30, 30, '-', 1, 0, 'C');
            }

            // รายละเอียด
            $pdf->MultiCell(80, 30, $item['product_name'], 1, 'L', false, 0);
            $pdf->Cell(30, 30, $item['quantity'], 1, 0, 'C');
            $pdf->Cell(35, 30, number_format($item['total_price'], 2), 1, 1, 'R');

            $totalProductAmount += $item['total_price'];
        }
    } else {
        $pdf->Cell(175, 10, 'ไม่มีรายการสินค้า', 1, 1, 'C');
    }

    // เส้นคั่นก่อนยอดรวม
    $pdf->Ln(4);
    $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
    $pdf->Ln(4);

    // รวมราคาสินค้า
    $pdf->SetFont('thsarabunnew', 'B', 18);
    $pdf->Cell(140, 10, 'รวมราคาสินค้า:', 0, 0, 'R');
    $pdf->SetFont('thsarabunnew', '', 18);
    $pdf->Cell(35, 10, number_format($totalProductAmount, 2) . ' บาท', 0, 1, 'R');

    // ยอดรวมสุทธิ
    if ($totalProductAmount != $order['total_amount']) {
        $pdf->SetFont('thsarabunnew', 'B', 18);
        $pdf->Cell(140, 10, 'ยอดรวมสุทธิ:', 0, 0, 'R');
        $pdf->SetFont('thsarabunnew', '', 18);
        $pdf->Cell(35, 10, number_format($order['total_amount'], 2) . ' บาท', 0, 1, 'R');
    }

    // ปิดท้าย
    $pdf->Ln(10);
    $pdf->SetFont('thsarabunnew', 'I', 16);
    $pdf->Cell(0, 10, 'ขอบคุณที่ใช้บริการ', 0, 1, 'C');
}

// แสดง PDF
$pdf->Output('customer_orders_A4.pdf', 'I');

?>
