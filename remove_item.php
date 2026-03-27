<?php
// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

$conn = new mysqli($host, $username, $password, $database);

include 'functions.php';
// Database connection
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart_id = $_POST['cart_id'];

    // Delete the item from the cart
    $sql = "DELETE FROM cart WHERE cart_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $cart_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "สินค้าถูกลบออกจากตะกร้าแล้ว!";
        $_SESSION['message_type'] = "success";  // Success message
    } else {
        $_SESSION['message'] = "เกิดข้อผิดพลาดในการลบสินค้า!";
        $_SESSION['message_type'] = "danger";  // Error message
    }

    header("Location: cart.php"); // Redirect back to the cart page
    exit();
}
?>
