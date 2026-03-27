<?php
session_start();

// ตรวจสอบการเข้าสู่ระบบ
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];
if (!$logged_in) {
    header("Location: login.php");
    exit();
}

// การเชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

function generateProductId($conn) {
    // หาค่ารหัสสินค้าใหม่ โดยใช้การค้นหาค่ารหัสสินค้าล่าสุดในฐานข้อมูล
    $sql = "SELECT MAX(SUBSTRING(product_orders_id, 2, 3)) AS last_id FROM products";
    $result = $conn->query($sql);
    $last_id = 0;

    // หากผลลัพธ์ไม่ว่างเปล่า หรือมีข้อมูลรหัสสินค้าล่าสุด
    if ($result && $row = $result->fetch_assoc()) {
        $last_id = (int) $row['last_id'];
    }

    // เพิ่มตัวเลขรหัสสินค้า
    $last_id++; // เพิ่มตัวเลขขึ้น 1 เพื่อสร้างรหัสใหม่
    return 'F' . str_pad($last_id, 3, '0', STR_PAD_LEFT); // สร้างรหัสสินค้าในรูปแบบ F001, F002, ...
}

// ตรวจสอบว่ามีการส่งฟอร์มหรือไม่
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_orders_id = generateProductId($conn); // สร้างรหัสสินค้าใหม่
    $product_name = $_POST['product_name'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $note = $_POST['note']; 
    $category = $_POST['category'];
    $status = ($quantity > 0) ? "in_stock" : "out_of_stock";

    // อัปโหลดไฟล์รูปภาพ
    $image_path = NULL;
    if (!empty($_FILES['product_image']['name'])) {
        $target_dir = "uploads/";
        $image_file = basename($_FILES["product_image"]["name"]);
        $target_file = $target_dir . time() . "_" . $image_file;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // ตรวจสอบประเภทไฟล์
        $allowed_types = ["jpg", "jpeg", "png", "gif"];
        if (in_array($imageFileType, $allowed_types)) {
            if ($_FILES["product_image"]["size"] <= 10 * 1024 * 1024) {
                if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
                    $image_path = $target_file;
                } else {
                    echo "เกิดข้อผิดพลาดในการอัปโหลดไฟล์";
                    exit();
                }
            } else {
                echo "ไฟล์มีขนาดใหญ่เกิน 10MB";
                exit();
            }
        } else {
            echo "อัปโหลดได้เฉพาะไฟล์ JPG, JPEG, PNG, และ GIF เท่านั้น";
            exit();
        }
    }

    // บันทึกข้อมูลลงฐานข้อมูล
    $sql = "INSERT INTO products (product_orders_id, product_name, quantity, price, record_date, description, note, category, image_path)
            VALUES ('$product_orders_id', '$product_name', '$quantity', '$price',  NOW(), '$description', '$note' ,'$category', '$image_path')";

    if ($conn->query($sql) === TRUE) {
        echo "<script type='text/javascript'>
                Swal.fire({
                    icon: 'success',
                    title: 'บันทึกข้อมูลสำเร็จ',
                    text: 'รหัสสินค้า: " . $product_orders_id . "'
                });
            </script>";
    } else {
        echo "<script type='text/javascript'>
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'รายละเอียดข้อผิดพลาด: " . $conn->error . "'
                });
            </script>";
    }
}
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

  <script>
function calculateTotal() {
    let price = parseFloat(document.getElementById("price").value) || 0;
    let quantity = parseInt(document.getElementById("quantity").value) || 0;
    let total = price * quantity;
    document.getElementById("total").innerText = total.toFixed(2);
}

function saveProduct(event) {
    event.preventDefault(); // ป้องกันการ submit form ปกติ

    Swal.fire({
        title: 'บันทึกสำเร็จ!',
        text: 'สินค้าได้เพิ่มไปยังสต็อกเเล้ว!',
        icon: 'success',
        confirmButtonText: 'ตกลง'
    }).then(() => {
        document.querySelector("form").submit(); // ส่งฟอร์มหลังจากกดตกลง
    });
}
</script>


<script>
    // ฟังก์ชันคำนวณราคารวม
    function calculateTotal() {
        var quantity = parseFloat(document.getElementById('quantity').value) || 0; // อ่านค่าจำนวนสินค้า
        var price = parseFloat(document.getElementById('price').value) || 0; // อ่านค่าราคา
        var total = (quantity * price); // คำนวณราคารวม
        document.getElementById('total').innerText = total.toFixed(2); // แสดงราคารวมใน div "total"
        updateStatus(quantity); // อัปเดตสถานะสินค้า
    }

    // ฟังก์ชันอัปเดตสถานะสินค้า
    function updateStatus(quantity) {
        var status = document.getElementById('status');
        if (quantity > 0) {
            status.innerText = "มีสินค้า"; // หากจำนวนสิน้ามากกว่า 0, แสดงสถานะ "มีสินค้า"
            status.style.color = "green"; // แสดงสถานะด้วยสีเขียว
        } else {
            status.innerText = "สินค้าหมด"; // หากจำนวนสินค้าน้อยกว่าหรือเท่ากับ 0, แสดงสถานะ "สินค้าหมด"
            status.style.color = "red"; // แสดงสถานะด้วยสีแดง
        }
    }

    // ฟังก์ชันสำหรับการป้อนข้อมูลรหัสสินค้าและแสดงค่า record_id และส่งค่าไปยัง product_orders_id
    function findProductRecord() {
        var productId = document.getElementById('record_id').value; // อ่านรหัสสินค้า
        var recordIdInput = document.getElementById('record_id_input'); // ช่อง input ของ record_id

        // ตรวจสอบว่ารหัสสินค้าตรงกับข้อมูลในฐานข้อมูลหรือไม่
        if (productDatabase[productId] !== undefined) {
            // หากพบข้อมูลที่ตรงกันให้แสดง record_id ในช่อง input
            recordIdInput.value = productDatabase[productId];
            document.getElementById('record_id').innerText = "รหัสสินค้า " + productId + " ตรงกับ record_id: " + productDatabase[productId];
            document.getElementById('record_id').style.color = "blue"; // แสดงข้อความเป็นสีฟ้า

            // ส่งค่าไปยัง product_orders_id (เก็บค่าลงในตัวแปร product_orders_id)
            var product_orders_id = productDatabase[productId]; // กำหนดค่าตัวแปร product_orders_id
            console.log("product_orders_id: " + product_orders_id); // ตัวอย่างการใช้ค่าที่ได้

            // ส่งข้อมูลไปยังฐานข้อมูล
            saveProductOrder(product_orders_id);
        } else {
            // หากไม่พบข้อมูลให้แสดงข้อความว่ารหัสสินค้าไม่ถูกต้อง
            recordIdInput.value = ""; // ล้างช่อง input ของ record_id
            document.getElementById('record_id').innerText = "ไม่พบรหัสสินค้านี้";
            document.getElementById('record_id').style.color = "red"; // แสดงข้อความเป็นสีแดง

            // สร้างรหัสใหม่ก่อนส่งไปบันทึก
            var product_orders_id = generateProductId(); // สร้างรหัสสินค้าใหม่
            console.log("Generated product_orders_id: " + product_orders_id);

            // ส่งข้อมูลไปยังฐานข้อมูล
            saveProductOrder(product_orders_id);
        }
    }

    // ฟังก์ชันสำหรับบันทึกหรือส่งข้อมูล product_orders_id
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
                    product_orders_id: product_orders_id,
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

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.querySelector("form");
    const submitButton = document.querySelector("button[type='button']");

    function checkForm() {
        let isValid = true;
        form.querySelectorAll("input[required], textarea[required], select[required]").forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
            }
        });

        if (isValid) {
            submitButton.disabled = false;
            submitButton.style.opacity = "1";
        } else {
            submitButton.disabled = true;
            submitButton.style.opacity = "0.5";
        }
    }

    form.addEventListener("input", checkForm);
    checkForm(); // เช็คเมื่อโหลดหน้าเว็บครั้งแรก
});
</script>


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

      <div class="container-fluid my-3" style="padding-left: 120px;padding-right: 120px;">
        <a href="system-list.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
        <div class="search-container d-flex flex-column align-items-center justify-content-center mb-3">
          <p class="text-center" style="font-size: 2rem; margin-bottom: -10px;">ระบบแอดมิน (Admin system)</p>
          <p class="text-center" style="font-size: 1.5rem; margin-bottom: 20px;">บันทึกสินค้า</p> <!-- Added margin-bottom for spacing -->
        </div>

        <div class="d-flex justify-content-end mb-3" style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">
  <a href="product_record.php" class="btn btn-success">ดูรายการสินค้า Online</a>
</div>

        <div class="container my-3" style="font-family: 'Mitr', serif; font-size: 15px; margin-bottom: 0px;">
        <form method="POST" action="" enctype="multipart/form-data">
    <div class="row g-3">
        <!-- แถวที่ 1 -->
        <div class="row"> 
        <div class="col-md-6">
    <label class="form-label">รหัสสินค้า <a style="color:rgb(255, 255, 255); font-size: 20px;">*</a></label>
    <input type="text" name="product_orders_id" class="form-control" id="product_orders_id" readonly placeholder="รหัสสินค้าเพิ่ม ( อัตโนมัติ )">
</div>
        <div class="col-md-6">
            <label class="form-label">ชื่อสินค้า Online <a style="color:rgb(255, 0, 0); font-size: 20px;">*</a></label>
            <input type="text" name="product_name" class="form-control" required>
        </div>
        </div>

    <div class="row g-3 mt-3">
        <!-- แถวที่ 2 -->
        <div class="col-md-4">
            <label class="form-label">ราคา (บาท) <a style="color:rgb(255, 0, 0); font-size: 20px;">*</a></label>
            <input type="number" step="0.01" name="price" id="price" class="form-control" required oninput="calculateTotal()">
        </div>
        <div class="col-md-4">
            <label class="form-label">จำนวนสินค้า <a style="color:rgb(255, 0, 0); font-size: 20px;">*</a></label>
            <input type="number" name="quantity" id="quantity" class="form-control" required oninput="calculateTotal()">
        </div>
        <div class="col-md-4">
        <label class="form-label">อัปโหลดรูปสินค้า <a style="color:rgb(255, 0, 0); font-size: 20px;">*</a></label>
        <input type="file" name="product_image" class="form-control" accept="image/*">
    </div>
    </div>

    <div class="row g-3 mt-3">
    <!-- แถวที่ 3 -->
    <div class="col-md-4">
        <label class="form-label">รายละเอียดสินค้า <a style="color:rgb(255, 0, 0); font-size: 20px;">*</a></label>
        <textarea name="description" class="form-control" rows="3" required></textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label">หมายเหตุ<a style="color:rgb(255, 255, 255); font-size: 20px;">*</a></label>
        <textarea name="note" class="form-control" rows="3" ></textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label">หมวดหมู่สินค้า <a style="color:rgb(255, 0, 0); font-size: 20px;">*</a></label>
        <select name="category" class="form-control" required>
            <option value="">-- เลือกหมวดหมู่ --</option>
            <option value="โปรโมชั่น">โปรโมชั่น</option>
            <option value="ช่อดอกไม้">ช่อดอกไม้</option>
            <option value="ดอกไม้สด">ดอกไม้สด</option>
            <option value="พวงมาลัย">พวงมาลัย</option>
        </select>
    </div>
</div>

    <div class="row g-3 mt-3 ">
    <!-- แถวที่ 4 -->
    <div class="col-md-4">
        <label class="form-label">สถานะสินค้า</label>
        <div id="status" class="form-control-plaintext">สถานะที่แสดง</div> <!-- ใช้ div แทน input -->
    </div>
    <div class="col-md-4">
        <label class="form-label">ราคารวม</label>
        <div id="total" class="form-control-plaintext">0.00</div> <!-- ใช้ div แทน input -->
    </div>
    <div class="col-md-4 justify-content-center">
        <button type="button" class="btn btn-primary" style="width: 200px; font-size: 16px;" onclick="saveProduct(event)">บันทึก</button>
    </div>

</div>
</form>
</div>

</div>
      </div>
    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3">
      <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
    </footer>

   <!-- Import Bootstrap JS -->
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
   
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.5/dist/sweetalert2.all.min.js"></script>.
   
</body>
</html> 
