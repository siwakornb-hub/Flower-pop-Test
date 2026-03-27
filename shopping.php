<?php
session_start();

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

// Function to calculate total cost
function calculateTotal() {
    global $conn;
    $total = 0;
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $query = "SELECT price FROM products WHERE id = $productId";
        $result = $conn->query($query);
        if ($result && $product = $result->fetch_assoc()) {
            $total += $product['price'] * $quantity;
        }
    }
    return number_format($total, 2);
}

// Remove item from cart
if (isset($_POST['remove_from_cart']) && isset($_POST['product_id'])) {
    $productId = $_POST['product_id'];
    unset($_SESSION['cart'][$productId]);
    header('Location: ' . $_SERVER['PHP_SELF']); // Refresh the page
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POP FLOWER</title>

    <!-- Import Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Import Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Import Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Import styles.css -->
    <link href="css/styles.css" rel="stylesheet">
    <link href="css/mediaqueries.css" rel="stylesheet">
    <link href="css/product_box.css" rel="stylesheet">
</head>

<body>
<div class="content-wrapper">
    <header class="text-center text-white sizehea">
        <div class="d-flex align-items-center justify-content-center">
            <img src="Image file/PHOTO1/logo.jpg" alt="Logo" style="width: 80px; margin-right: 15px;">
            <div class="text-start">
                <p style="margin-bottom: 0;" class="sizetext-a">ป๊อป ฟรอริส</p>
                <p style="margin-bottom: 0;" class="sizetext-b">ร้านดอกไม้กองบิน56</p>
            </div>
        </div>
    </header>

    <!-- ส่วน Navbar -->
    <nav class="navbar navbar-expand-lg" style="background-color: #FFFACD;">
        <div class="container-fluid">
            <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="productsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-shop"></i> เลือกซื้อสินค้า
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="productsDropdown">
                            <li><a class="dropdown-item" href="#">(ยังใช้งานไม่ได้)</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="bi bi-tag"></i> โปรโมชั่น</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="bi bi-phone"></i> ติดต่อสอบถาม</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
    <h1 class="text-center">ตะกร้าสินค้าของคุณ</h1>

    <?php if (count($_SESSION['cart']) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>สินค้า</th>
                    <th>ราคา</th>
                    <th>จำนวน</th>
                    <th>รวม</th>
                    <th>ลบ</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Loop through each product in the cart
                foreach ($_SESSION['cart'] as $productId => $quantity):
                    $query = "SELECT * FROM products WHERE id = $productId";
                    $result = $conn->query($query);
                    $product = $result->fetch_assoc();
                ?>
                    <tr>
                        <td><?php echo $product['product_name']; ?></td>
                        <td>฿<?php echo $product['price']; ?></td>
                        <td><?php echo $quantity; ?></td>
                        <td>฿<?php echo $product['price'] * $quantity; ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                                <button type="submit" name="remove_from_cart" class="btn btn-danger">ลบ</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-total text-end">
            <h3>ยอดรวม: ฿<?php echo calculateTotal(); ?></h3>
            <form action="checkout.php" method="get">
                <button type="submit" class="btn btn-success mt-3">ชำระเงิน</button>
            </form>
        </div>

    <?php else: ?>
        <p class="text-center">ตะกร้าของคุณยังไม่มีสินค้า</p>
    <?php endif; ?>
</div>

<!-- Import Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>