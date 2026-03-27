<?php
session_start();

// ตรวจสอบว่าผู้ใช้ล็อกอินแล้วหรือยัง
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

// หากยังไม่ได้ล็อกอิน ให้เปลี่ยนเส้นทางไปยังหน้าเข้าสู่ระบบ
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

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ฟังก์ชั่นการค้นหา
$search = isset($_GET['search']) ? $_GET['search'] : ''; // รับคำค้นหาจากฟอร์ม

// คำสั่ง SQL เพื่อค้นหาตามคำค้นหาหรือดึงข้อมูลทั้งหมด
if ($search != '') {
    $sql = "SELECT * FROM products WHERE product_id LIKE ?";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("s", $searchTerm);
} else {
    $sql = "SELECT * FROM products";    
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POP FLOWER - รายการบันทึกสินค้า</title>

    <!-- เพิ่ม Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- ฟอนต์ -->
    <link
        href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- สไตล์ที่กำหนดเอง -->
    <link href="css/styles.css" rel="stylesheet">
    <link href="css/mediaqueries.css" rel="stylesheet">
    <link href="css/product_box.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <!-- โหลด SweetAlert2 และ jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function confirmDelete(event, form) {
    event.preventDefault();
    Swal.fire({
        title: "คุณแน่ใจหรือไม่?",
        text: "การลบสินค้าไม่สามารถย้อนกลับได้!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#3085d6",
        confirmButtonText: "ใช่, ลบเลย!",
        cancelButtonText: "ยกเลิก"
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: "ลบสำเร็จ!",
                text: "สินค้าถูกลบเรียบร้อยแล้ว",
                icon: "success",
                showConfirmButton: false,
                timer: 2000
            });
            setTimeout(() => {
                form.submit();
            }, 2000); // หน่วง 2 วินาทีก่อนรีเฟรช
        }
    });
}

function confirmUpdate(event, form) {
    event.preventDefault();
    Swal.fire({
        title: "ยืนยันการอัปเดต?",
        text: "คุณต้องการอัปเดตข้อมูลสินค้านี้ใช่หรือไม่?",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#28a745",
        cancelButtonColor: "#d33",
        confirmButtonText: "อัปเดต",
        cancelButtonText: "ยกเลิก"
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: "อัปเดตสำเร็จ!",
                text: "ข้อมูลสินค้าถูกอัปเดตเรียบร้อยแล้ว",
                icon: "success",
                showConfirmButton: false,
                timer: 2000
            });
            setTimeout(() => {
                form.submit();
            }, 2000); // หน่วง 2 วินาทีก่อนรีเฟรช
        }
    });
}


function confirmStockUpdate(event, form) {
    event.preventDefault(); // ป้องกันการรีโหลดหน้าเว็บโดยไม่ตั้งใจ

    let formData = new FormData(form);
    let productOrdersId = formData.get("product_orders_id"); // ดึงค่า product_orders_id
    let quantity = parseInt(formData.get("quantity")); // ดึงค่าจำนวนที่เพิ่ม/ลด
    let action = formData.get("action"); // ดึงค่าการกระทำ (เพิ่ม/ลด)

    console.log("🔍 Data Sent:", Object.fromEntries(formData)); // ตรวจสอบค่าที่ส่งไปยังเซิร์ฟเวอร์

    Swal.fire({
        title: "ยืนยันอัปเดตจำนวนสต็อก?",
        text: "คุณแน่ใจหรือไม่ว่าต้องการอัปเดตจำนวนสต็อก?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "ใช่, อัปเดตเลย!",
        cancelButtonText: "ยกเลิก"
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_orders.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json()) // แปลง response เป็น JSON
            .then(data => {
                console.log("🔍 Server Response:", data); // ตรวจสอบข้อมูลที่เซิร์ฟเวอร์ส่งกลับมา

                if (data.status === "success") {
                    // อัปเดตค่าจำนวนแบบเรียลไทม์
                    let quantityElement = document.querySelector(`#stock-${productOrdersId}`);
                    if (quantityElement) {
                        let currentQuantity = parseInt(quantityElement.innerText);
                        let newQuantity = action === "add" ? currentQuantity + quantity : currentQuantity - quantity;
                        quantityElement.innerText = newQuantity; // อัปเดตค่าในตาราง
                    }

                    // แสดง SweetAlert และหน่วงเวลา 2 วินาที ก่อนรีโหลดหน้าเว็บ
                    Swal.fire({
                        title: "สำเร็จ!",
                        text: data.message,
                        icon: "success",
                        timer: 2000,
                        showConfirmButton: false
                    });

                    setTimeout(() => {
                        location.reload(); // รีโหลดหน้าเว็บหลังจาก 2 วินาที
                    }, 2500);

                } else {
                    Swal.fire({
                        title: "เกิดข้อผิดพลาด!",
                        text: data.message || "ไม่สามารถอัปเดตสต็อกได้",
                        icon: "error"
                    });
                }
            })
            .catch(error => {
                console.error("❌ Error:", error);
                Swal.fire({
                    title: "ข้อผิดพลาด!",
                    text: "เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์",
                    icon: "error"
                });
            });
        }
    });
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

        <div class="container-fluid my-3" style="padding-left: 120px;padding-right: 120px;">
            <a href="system-list.php" class="btn btn-primary btn-sm"
                style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
            <div class="search-container d-flex flex-column align-items-center justify-content-center mb-3">
                <p class="text-center" style="font-size: 2rem; margin-bottom: -10px;">ระบบแอดมิน (Admin system)</p>
                <p class="text-center" style="font-size: 1.5rem; margin-bottom: 20px;">รายการบันทึกสินค้า</p>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3" style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">
                <a href="add_orders.php" class="btn btn-success">เพิ่มสินค้า</a>

                <!-- Search bar with icon -->
                <div class="d-flex align-items-center w-50">
                    <input type="text" id="searchInput" class="form-control me-2" placeholder="ค้นหาข้อมูลสินค้า ( รหัสสินค้า ID , ชื่อสินค้า )">
                        <i class="fas fa-search" style="padding-right: 26px;"></i>
                </div>
            </div>

                <div class="table-responsive">
                <table class="table table-bordered text-center" style="table-layout: auto;">
                    <thead class="table-light">
                        <tr>
                            <th width="100px">รหัสสินค้า (ID) Online</th>
                            <th width="150px">ชื่อสินค้า Online</th>
                            <th width="40px">จำนวนสินค้า</th>
                            <th width="170px">รายละเอียด</th>
                            <th width="90px">ราคา (บาท)</th>
                            <th width="100px">สถานะ</th>
                            <th width="50px">หมายเหตุ</th>
                            <th width="180px">เเก้ไขจำนวนสินค้า</th>
                            <th width="80px">ลบสินค้า</th>
                            <th width="80px">แก้ไขข้อมูล</th> 
                        </tr>
                    </thead>
                    <tbody id="productTableBody">
                    <?php
                // ดึงข้อมูลสินค้า
                $sql = "SELECT * FROM products ORDER BY product_orders_id ASC";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $productStockId = $row['product_orders_id'];

                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['product_orders_id']) . "(" . htmlspecialchars($row['product_id']) . ")</td>";
                        echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
                        echo "<td id='quantity_cell_$productStockId'>" . htmlspecialchars($row['quantity']) . "</td>";
                        echo "<td>" . nl2br(htmlspecialchars($row['description'])) . "</td>";
                        echo "<td><input type='text' id='price_$productStockId' value='" . number_format($row['price'], 2) . "' readonly class='form-control' /></td>";
                        echo "<td>" . nl2br(htmlspecialchars($row['note'])) . "</td>";

                        echo "<td>
                                <input type='text' id='status_$productStockId' class='form-control' value='" . ($row['quantity'] == 0 ? 'สินค้าหมด' : 'มีสินค้า') . "' readonly style='color: " . ($row['quantity'] == 0 ? '#e51c23' : '#42bd41') . "; background-color: transparent; border: none;' />
                            </td>";

                        echo "<td>
                                <form class='updateStockForm d-flex' onsubmit='return false;'>
                                    <input type='hidden' name='product_orders_id' value='" . $row['product_orders_id'] . "'>
                                    <input type='number' name='quantity' min='1' class='form-control' placeholder='จำนวน' required>
                                    <select name='action' class='form-select' required>
                                        <option value='add'>เพิ่ม</option>
                                        <option value='remove'>ลด</option>
                                    </select>
                                    <button type='button' onclick='confirmStockUpdate(event, this.form)' class='btn btn-primary btn-sm'>
                                        <i class='fas fa-sync-alt'></i> อัปเดต
                                    </button>
                                </form>
                            </td>";

                        echo "<td>
                                <form method='POST' action='delete_orders.php' class='d-flex' onsubmit='return false;'>
                                    <input type='hidden' name='product_orders_id' value='" . $row['product_orders_id'] . "'>
                                    <button type='button' onclick='confirmDelete(event, this.form)' class='btn btn-danger btn-sm'>
                                        <i class='fas fa-trash-alt'></i> ลบสินค้า
                                    </button>
                                </form>
                            </td>";

                        echo "<td>
                                <button type='button' class='btn btn-warning btn-sm' data-bs-toggle='modal' data-bs-target='#editModal$productStockId'>
                                    <i class='fas fa-edit'></i> แก้ไข
                                </button>
                            </td>";

                        // Modal สำหรับแก้ไขสินค้า   
                        echo "<div class='modal fade' id='editModal$productStockId' tabindex='-1'>
                                <div class='modal-dialog'>
                                    <div class='modal-content'>
                                        <div class='modal-header'>
                                            <h5 class='modal-title'>แก้ไขข้อมูลสินค้า</h5>
                                            <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                                        </div>
                                        <div class='modal-body'>
                                            <form action='update_product.php' method='POST' enctype='multipart/form-data' onsubmit='return false;'>
                                                <input type='hidden' name='product_orders_id' value='" . htmlspecialchars($row['product_orders_id']) . "'>
                                                <div class='mb-3'>
                                                    <label class='form-label'>ชื่อสินค้า</label>
                                                    <input type='text' class='form-control' name='product_name' value='" . htmlspecialchars($row['product_name']) . "' required>
                                                </div>
                                                <div class='mb-3'>
                                                    <label class='form-label'>คำอธิบายสินค้า</label>
                                                    <textarea class='form-control' name='description' rows='3' required>" . htmlspecialchars($row['description']) . "</textarea>
                                                </div>
                                                <div class='mb-3'>
                                                    <label class='form-label'>ราคา</label>
                                                    <input type='number' class='form-control' name='price' value='" . number_format($row['price'], 2) . "' required>
                                                </div>
                                                <div class='mb-3'>
                                                    <label class='form-label'>หมายเหตุ</label>
                                                    <textarea class='form-control' name='note' rows='3'>" . htmlspecialchars($row['note']) . "</textarea>
                                                </div>
                                                <div class='mb-3'>
                                                    <button type='button' onclick='confirmUpdate(event, this.form)' class='btn btn-primary'>อัปเดตข้อมูล</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>";

                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='9' class='text-center'>ไม่มีข้อมูลสินค้า</td></tr>";
                }
                ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3">
        <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php
$stmt->close();
$conn->close();
?>
