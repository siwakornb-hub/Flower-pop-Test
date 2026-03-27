<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

function generateProductId($conn) {
  // หาค่ารหัสสินค้าใหม่ โดยใช้การค้นหาค่ารหัสสินค้าล่าสุดในฐานข้อมูล
  $sql = "SELECT MAX(CAST(SUBSTRING(product_stock_id, 2) AS UNSIGNED)) AS last_id FROM stock";
  $result = $conn->query($sql);
  $last_id = 0;

  // หากผลลัพธ์ไม่ว่างเปล่า หรือมีข้อมูลรหัสสินค้าล่าสุด
  if ($result && $row = $result->fetch_assoc()) {
      $last_id = (int) $row['last_id'];
  }

  // เพิ่มตัวเลขรหัสสินค้า
  $last_id++; // เพิ่มตัวเลขขึ้น 1 เพื่อสร้างรหัสใหม่
  return 'A' . str_pad($last_id, 3, '0', STR_PAD_LEFT); // สร้างรหัสสินค้าในรูปแบบ A001, A002, ...
}

// ตรวจสอบว่ามีการส่งฟอร์มหรือไม่
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_stock_id = generateProductId($conn); // สร้างรหัสสินค้าใหม่
    $stock_name = $_POST['stock_name'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];

    // คำนวณราคาทั้งหมด
    $total = $quantity * $price;

    $status = $_POST['status'];
    $record_date = date("Y-m-d H:i:s"); // ใช้เวลาปัจจุบัน

    // สั่งบันทึกข้อมูลลงฐานข้อมูล
    $sql = "INSERT INTO stock (product_stock_id, stock_name, quantity, price, record_date)
            VALUES ('$product_stock_id', '$stock_name', '$quantity', '$price', '$record_date')";

    if ($conn->query($sql) === TRUE) {
        echo "บันทึกข้อมูลสำเร็จ รหัสสต็อก: " . $product_stock_id;
        header("Location: add_stock.php");
        exit();
    } else {
        echo "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
    }
}

?>
