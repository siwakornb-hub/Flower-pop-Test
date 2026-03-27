<?php
session_start();
require 'db_connect.php'; // ไฟล์เชื่อมต่อฐานข้อมูล

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $address = $_POST['address'] ?? '';
    $city = $_POST['city'] ?? '';
    $state = $_POST['state'] ?? '';
    $postal_code = $_POST['postal_code'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $total_amount = $_POST['total_amount'] ?? 0;

    if (empty($customer_id) || empty($phone_number) || empty($address) || empty($city) || empty($state) || empty($postal_code) || empty($payment_method)) {
        echo '<div class="alert alert-danger text-center">กรุณากรอกข้อมูลให้ครบทุกช่อง</div>';
        exit;
    }

    // ตรวจสอบวิธีการชำระเงิน
    if (!in_array($payment_method, ['bank_account', 'promptpay'])) {
        echo '<div class="alert alert-danger text-center">วิธีการชำระเงินไม่ถูกต้อง</div>';
        exit;
    }

     // ดึงข้อมูลลูกค้า
     $customer_sql = "SELECT first_name, last_name, email FROM customers WHERE customer_id = ?";
     $customer_stmt = $conn->prepare($customer_sql);
     $customer_stmt->bind_param("i", $customer_id);
     $customer_stmt->execute();
     $customer_result = $customer_stmt->get_result();
     $customer = $customer_result->fetch_assoc();
     $customer_stmt->close();
 
     if (!$customer) {
         echo '<div class="alert alert-danger text-center">ไม่พบข้อมูลลูกค้า</div>';
         exit;
     } 

    // บันทึกคำสั่งซื้อในฐานข้อมูล
    $stmt = $conn->prepare("INSERT INTO orders (customer_id, phone_number, address, city, state, postal_code, payment_method, total_amount, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issssssd", $customer_id, $phone_number, $address, $city, $state, $postal_code, $payment_method, $total_amount);

    if ($stmt->execute()) {
        $order_id = $stmt->insert_id;
        echo '<div class="alert alert-success text-center">คำสั่งซื้อของคุณถูกบันทึกเรียบร้อย! หมายเลขคำสั่งซื้อ: ' . $order_id . '</div>';
        echo '<div class="alert alert-info text-center mt-4">
                <h4><strong>ยอดรวม:</strong> ' . number_format($total_amount, 2) . ' บาท</h4>
              </div>';

        // แสดงข้อมูลลูกค้า
        echo '<div class="card p-4 mt-4 shadow-sm">
                <h4 class="text-center">ข้อมูลการจัดส่ง</h4>
                <p><strong>ชื่อ:</strong> ' . htmlspecialchars($_POST['customer_name']) . '</p>
                <p><strong>Email:</strong> ' . htmlspecialchars($_POST['customer_email']) . '</p>
                <p><strong>ที่อยู่:</strong> ' . htmlspecialchars($address) . ', ' . htmlspecialchars($city) . ', ' . htmlspecialchars($state) . ' ' . htmlspecialchars($postal_code) . '</p>
              </div>';
        
        // ตรวจสอบการชำระเงินถ้าเป็นการโอนเงิน
        if ($payment_method === 'bank_account' || $payment_method === 'promptpay') {
            echo '<div class="alert alert-info text-center">กรุณาโอนเงินและแจ้งหลักฐานการชำระเงิน</div>';
        }
    } else {
        echo '<div class="alert alert-danger text-center">เกิดข้อผิดพลาดในการบันทึกคำสั่งซื้อ</div>';
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo '<div class="alert alert-warning text-center">ไม่พบข้อมูลการชำระเงิน</div>';
}
