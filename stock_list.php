<?php
session_start();

// ตรวจสอบการเข้าสู่ระบบ
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

// ถ้ายังไม่ได้เข้าสู่ระบบ ให้เปลี่ยนเส้นทางไปยังหน้า login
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

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// ตรวจสอบการค้นหา
$search = isset($_GET['search']) ? $_GET['search'] : ''; // รับค่าค้นหาจากฟอร์ม

// ดึงข้อมูลจากตาราง stock พร้อมการค้นหา
if ($search != '') {
    $sql = "SELECT * FROM stock WHERE product_stock_id LIKE '%$search%'";
} else {
    $sql = "SELECT * FROM stock";
}

$result = $conn->query($sql);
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
</head>

<script>
    function calculateTotal(productStockId) {
        var quantity = document.getElementById('quantity_' + productStockId).value;
        var pricePerItem = <?php echo json_encode($row['price']); ?>; // Assuming price is a constant or part of the product's data

        var totalPrice = pricePerItem * quantity;
        document.getElementById('price_' + productStockId).value = totalPrice.toFixed(2);

        updateStatus(productStockId, quantity); // เรียกฟังก์ชัน updateStatus เมื่อมีการคำนวณราคา
    }

    function updateStatus(productStockId, quantity) {
        var statusField = document.getElementById('status_' + productStockId);
        if (quantity == 0) {
            statusField.value = "สินค้าหมด";
            statusField.style.color = 'red';
        } else {
            statusField.value = "มีสินค้า";
            statusField.style.color = 'green';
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
            <a href="system-list-stock.php" class="btn btn-primary btn-sm"
                style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
            <div
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin-bottom: 20px">
                <p style="font-family: 'Mitr', serif; font-size: 2rem; margin: 0; color: #000000;">ระบบแอดมิน (Admin
                    system)</p>
                <p style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">รายการสต็อกสินค้า
                </p>
            </div>

            <!-- ฟอร์มค้นหา -->
            <div class="d-flex justify-content-between mb-3"
                style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">
                <a href="add_stock.php" class="btn btn-success">เพิ่มสินค้า</a>
                <form method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control me-2" placeholder="รหัสสต็อก"
                        value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered text-center" style="table-layout: auto;">
                    <thead class="table-light">
                        <tr>
                            <th width="150px">รหัสสต็อก</th>
                            <th width="200px">ชื่อ</th>
                            <th width="100px">จำนวนสินค้า</th>
                            <th width="100px">ราคา (บาท)</th>
                            <th width="100px">สถานะ</th>
                            <th width="150px">เพิ่ม / ลด จำนวนสต็อก</th>
                            <th width="100px">ลบสต็อก</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
// Assuming you already have a database connection established
$sql = "SELECT * FROM stock ORDER BY product_stock_id ASC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $productStockId = $row['product_stock_id'];
        $status = $row['status'];

        // Set the initial status based on database
        $statusText = ($status === 'in_stock') ? 'มีสินค้า' : 'สินค้าหมด';
        $statusColor = ($status === 'in_stock') ? 'green' : 'red';

        echo "<tr>";
        echo "<td class='mt-1' style='padding-top: 15px;'>" . htmlspecialchars($row['product_stock_id']) . "</td>";
        echo "<td class='mt-1' style='padding-top: 15px;'>" . htmlspecialchars($row['stock_name']) . "</td>";
        echo "<td class='mt-1' style='padding-top: 15px;' id='quantity_cell_$productStockId'>" . htmlspecialchars($row['quantity']) . "</td>";
        echo "<td class='mt-1'><input type='text' id='price_$productStockId' value='" . number_format($row['price'], 2) . "' readonly class='form-control' /></td>";

        // Show the current stock status in the table
        echo "<td>
                <input type='text' id='status_$productStockId' class='form-control' value='" . ($row['quantity'] == 0 ? 'สินค้าหมด' : 'มีสินค้า') . "' readonly style='color: " . ($row['quantity'] == 0 ? '#e51c23' : '#42bd41') . "; background-color: transparent; border: none;'>
            </td>";

            echo "<td>
            <form method='POST' action='update_stock.php' class='d-flex' onsubmit='return confirmUpdate()'>
                <input type='hidden' name='product_stock_id' value='" . $row['product_stock_id'] . "'>
                <input type='number' name='quantity' min='1' class='form-control' placeholder='จำนวน' required>
                <select name='action' class='form-select' required style='width: 150px;'>
                    <option value='add'>เพิ่ม</option>
                    <option value='remove'>ลด</option>
                </select>
                <button type='submit' class='btn btn-primary btn-sm'>
                    <i class='fas fa-sync-alt'></i> อัปเดต
                </button>
            </form>
        </td>";
    
    echo "<td>
            <form method='POST' action='delete_stock.php' class='d-flex' onsubmit='return confirmDelete()'>
                <input type='hidden' name='product_stock_id' value='" . $row['product_stock_id'] . "'>
                <button type='submit' name='action' value='delete' class='btn btn-danger btn-sm'>
                    <i class='fas fa-trash-alt'></i> ลบสินค้า
                </button>
            </form>
        </td>";
    
    echo "<script>
        function confirmUpdate() {
            return confirm('คุณแน่ใจว่าต้องการอัปเดตสินค้า ?');
        }
        function confirmDelete() {
            return confirm('คุณแน่ใจว่าต้องการลบสินค้านี้ ?');
        }
    </script>";

        echo "</tr>";
    }
} else {
    // Display message if no records are found
    echo "<tr><td colspan='8' class='text-center table-bordered'>ไม่มีข้อมูลสต็อก</td></tr>";
}

?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-dark text-white text-center py-3">
            <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
        </footer>
    </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // AJAX function to toggle product status
        $(document).on('click', '.btn-toggle-status', function () {
            var productId = $(this).data('id');
            var currentStatus = $(this).data('status');
            var newStatus = currentStatus === 'in_stock' ? 'out_of_stock' : 'in_stock';

            // Update the status in the database (AJAX)
            $.ajax({
                url: 'update_status_stock.php', // PHP script to update status
                method: 'POST',
                data: {
                    product_stock_id: productId,
                    new_status: newStatus
                },
                success: function (response) {
                    // Toggle the button class and text based on new status
                    var newStatusText = newStatus === 'in_stock' ? 'มีสินค้า' : 'สินค้าหมด';
                    var newStatusClass = newStatus === 'in_stock' ? 'btn-success' : 'btn-danger';

                    $('#row_' + productId + ' .btn-toggle-status')
                        .removeClass('btn-success btn-danger')
                        .addClass(newStatusClass)
                        .text(newStatusText)
                        .data('status', newStatus);
                }
            });
        });
    </script>

</body>

</html>