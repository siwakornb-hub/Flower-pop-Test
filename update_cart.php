<?php
session_start();

// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";
$conn = new mysqli($host, $username, $password, $database);

include 'functions.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart_id = $_POST['cart_id'];
    $quantity = $_POST['quantity'];

    // Update the cart item quantity
    $sql = "UPDATE cart SET quantity = ? WHERE cart_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $quantity, $cart_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "อัพเดทจำนวนสินค้าเรียบร้อยแล้ว!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "เกิดข้อผิดพลาดในการอัพเดทจำนวนสินค้า!";
        $_SESSION['message_type'] = "error";
    }
}

// Redirect กลับไปที่ cart.php
header("Location: cart.php");
exit();
?>
