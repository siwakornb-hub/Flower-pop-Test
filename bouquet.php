<?php
session_start(); // เริ่มต้น session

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

// ดึงข้อมูลสินค้าจากฐานข้อมูล
$sql = "SELECT product_name, quantity, price, product_orders_id, description, category, image_path FROM products";
$result = $conn->query($sql);

// ฟังก์ชั่นเพิ่มสินค้าเข้าตะกร้า
if (isset($_GET['add_to_cart']) && isset($_GET['product_id'])) {
    $productId = intval($_GET['product_id']); // ป้องกัน SQL Injection

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }

    $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
    header('Location: cart.php');
    exit();
}

// ฟังก์ชั่นคำนวณจำนวนสินค้าทั้งหมดในตะกร้า
function get_cart_count() {
    return isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POP FLOWER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-light">
        <div class="container">
            <a class="navbar-brand" href="#">POP FLOWER</a>
            <div class="ms-auto">
                <a href="cart.php" class="btn btn-outline-dark">
                    <i class="fas fa-shopping-cart"></i> ตะกร้า <span id="cart-count"><?php echo get_cart_count(); ?></span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="text-center">สินค้าแนะนำ</h2>
        <div class="row">
            <?php while ($row = $result->fetch_assoc()) { ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <img src="<?= $row['image_path'] ?>" class="card-img-top" alt="สินค้า">
                        <div class="card-body">
                            <h5 class="card-title"><?= $row['product_name'] ?></h5>
                            <p class="card-text"><?= $row['description'] ?></p>
                            <p class="card-text">ราคา: ฿<?= number_format($row['price'], 2) ?></p>
                            <p class="card-text">คงเหลือ: <?= $row['quantity'] ?> ชิ้น</p>
                            <?php if ($row['quantity'] > 0) { ?>
                                <button class="btn btn-success add-to-cart" data-id="<?= $row['product_orders_id'] ?>">เพิ่มใส่ตะกร้า</button>
                            <?php } else { ?>
                                <button class="btn btn-danger" disabled>สินค้าหมด</button>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <script>
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function() {
                let productId = this.dataset.id;
                fetch(`add_to_cart.php?add_to_cart=1&product_id=${productId}`)
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById('cart-count').textContent = data;
                        alert("เพิ่มสินค้าเข้าตะกร้าสำเร็จ!");
                    });
            });
        });
    </script>
</body>
</html>
