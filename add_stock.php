<?php
session_start();

// ตรวจสอบการเข้าสู่ระบบ
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

// ถ้ายังไม่ได้เข้าสู่ระบบ ให้เปลี่ยนเส้นทางไปยังหน้า login
if (!$logged_in) {
    header("Location: login.php"); // เปลี่ยนเส้นทางไปยังหน้า login
    exit(); // หยุดการทำงานที่เหลือหลังจากเปลี่ยนเส้นทาง
}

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
  $sql = "SELECT MAX(SUBSTRING(product_stock_id, 2, 3)) AS last_id FROM stock";
  $result = $conn->query($sql);
  $last_id = 0;

  // หากผลลัพธ์ไม่ว่างเปล่า หรือมีข้อมูลรหัสสินค้าล่าสุด
  if ($result && $row = $result->fetch_assoc()) {
      $last_id = (int) $row['last_id'];
  }

  // เพิ่มตัวเลขรหัสสินค้า
  $last_id++; // เพิ่มตัวเลขขึ้น 1 เพื่อสร้างรหัสใหม่
  return 'A' . str_pad($last_id, 3, '0', STR_PAD_LEFT); // สร้างรหัสสินค้าในรูปแบบ F001, F002, ...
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
    } else {
        echo "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POP FLOWER - สต็อกสินค้า</title>

  <!-- Import Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Import Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Import Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Import styles.css -->
    <link href="css/styles.css" rel="stylesheet">

  <script>

  // ฟังก์ชันในการคำนวณราคารวม
  function calculateTotal() {
    var quantity = document.getElementById('quantity').value;  // จำนวนสินค้า
    var price = document.getElementById('price').value;  // ราคาต่อหน่วย
    
    // คำนวณราคารวม
    var total = quantity * price;
    document.getElementById('total').value = total.toFixed(2);  // แสดงราคารวมในฟอร์ม

    // การตรวจสอบสถานะสินค้า
    var statusField = document.getElementById('status');
    if (quantity == 0) {
      statusField.innerText = "สินค้าหมด";
      statusField.style.color = 'red';
    } else {
      statusField.innerText = "มีสินค้า";
      statusField.style.color = 'green';
    }
  }
// ฟังก์ชันสำหรับการป้อนข้อมูลรหัสสินค้าและแสดงค่า product_id และส่งค่าไปยัง product_stock_id
function findProductRecord() {
    var productId = document.getElementById('product_id').value; // อ่านรหัสสินค้า
    var recordIdInput = document.getElementById('product_id_input'); // ช่อง input ของ product_id

    // ตรวจสอบว่ารหัสสินค้าตรงกับข้อมูลในฐานข้อมูลหรือไม่
    if (productDatabase[productId] !== undefined) {
        // หากพบข้อมูลที่ตรงกันให้แสดง record_id ในช่อง input
        recordIdInput.value = productDatabase[productId];
        document.getElementById('product_id').innerText = "รหัสสินค้า " + productId + " ตรงกับ product_id: " + productDatabase[productId];
        document.getElementById('product_id').style.color = "blue"; // แสดงข้อความเป็นสีฟ้า

        // ส่งค่าไปยัง product_stock_id (เก็บค่าลงในตัวแปร product_orders_id)
        var product_orders_id = productDatabase[productId]; // กำหนดค่าตัวแปร product_orders_id
        console.log("product_stock_id: " + product_orders_id); // ตัวอย่างการใช้ค่าที่ได้

        // ส่งข้อมูลไปยังฐานข้อมูล
        saveProductOrder(product_orders_id);
    } else {
        // หากไม่พบข้อมูลให้แสดงข้อความว่ารหัสสินค้าไม่ถูกต้อง
        recordIdInput.value = ""; // ล้างช่อง input ของ product_id
        document.getElementById('product_id').innerText = "ไม่พบรหัสสินค้านี้";
        document.getElementById('product_id').style.color = "red"; // แสดงข้อความเป็นสีแดง

        // สร้างรหัสใหม่ก่อนส่งไปบันทึก
        var product_orders_id = generateProductId(); // สร้างรหัสสินค้าใหม่
        console.log("Generated product_stock_id: " + product_stock_id);

        // ส่งข้อมูลไปยังฐานข้อมูล
        saveProductOrder(product_orders_id); // ส่ง product_orders_id ที่ถูกต้องไป
    }
}

// ฟังก์ชันสำหรับบันทึกหรือส่งข้อมูล product_stock_id
function saveProductOrder(product_orders_id) {
    // ส่งข้อมูลไปยัง API หรือเก็บข้อมูลลงฐานข้อมูล
    if (product_orders_id !== null) {
        // ตัวอย่างการส่งข้อมูลไปยัง API โดยใช้ fetch
        fetch('https://your-api-endpoint.com/saveProductOrder', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_stock_id: product_orders_id, // ใช้ product_orders_id ที่ถูกต้อง
                timestamp: new Date().toISOString() // สามารถเพิ่มข้อมูลอื่น ๆ ที่ต้องการเก็บ
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('Data saved successfully:', data);
        })
        .catch(error => {
            console.error('Error saving data:', error);
        });
    } else {
        console.log("ไม่สามารถบันทึกรหัสสินค้าได้ เพราะรหัสสินค้าไม่ถูกต้อง");
    }
}

</script>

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

      <div class="container my-3">
        <a href="system-list-stock.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin-bottom: 20px">
          <p style="font-family: 'Mitr', serif; font-size: 2rem; margin: 0; color: #000000;">ระบบแอดมิน (Admin system)</p>
          <p style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">ระบบสต็อกสินค้า</p>
        </div>

        <div class="d-flex justify-content-end mb-3" style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">
  <a href="stock_list.php" class="btn btn-success">ดูรายการสต็อก</a>
</div>


<form method="POST" action="save_stock.php" style="font-family: 'Mitr', serif; font-size: 15px; margin-bottom: 0px;" class="row g-3">
  <div class="row g-3">
  <div class="col-md-6">
  <label for="product_stock_id" class="form-label">รหัสสต็อก</label>  
  <input type="text" name="product_stock_id" class="form-control" id="product_stock_id" required readonly placeholder="รหัสสต็อกเพิ่ม ( อัตโนมัติ )">
</div>
    
    <div class="col-md-6">
      <label for="stock_name" class="form-label">ชื่อดอกไม้/อะไหล่</label>
      <input type="text" name="stock_name" class="form-control" id="stock_name" required>
    </div>
    
    <div class="col-md-6">
      <label for="record_date" class="form-label">วันที่บันทึก</label>
      <input type="date" name="record_date" class="form-control" id="record_date" value="<?php echo date('Y-m-d'); ?>" readonly>
    </div>

    <div class="col-md-6">
      <label for="quantity" class="form-label">จำนวนสินค้า</label>
      <input type="number" name="quantity" class="form-control" id="quantity" required oninput="calculateTotal()">
    </div>
    
    <div class="col-12 col-md-6">
      <label for="price" class="form-label">ราคา (บาท)</label>
      <input type="number" step="0.01" name="price" class="form-control" id="price" required oninput="calculateTotal()">
    </div>

    <div class="col-12 col-md-4">
      <label for="total" class="form-label">ราคารวม (บาท)</label>
      <input type="text" id="total" class="form-control" readonly>
    </div>

    <div class="col-md-2">
      <label class="form-label">สถานะสินค้า</label>
      <div id="status" class="form-control-plaintext">สถานะที่แสดง</div> <!-- ใช้ div แทน input -->
    </div>
  
    <div class="col-12 d-flex justify-content-center">
      <button type="submit" class="btn btn-primary" style="width: 200px; font-size: 16px;">บันทึก</button>
    </div>
  </div>
</form>

</div>
    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3">
      <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
    </footer>

  
   <!-- Import Bootstrap JS -->
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
