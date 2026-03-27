<?php
// Database connection
$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if data is received from AJAX
if (isset($_POST['product_stock_id'], $_POST['quantity'], $_POST['action'])) {
    $productOrdersId = $_POST['product_stock_id'];
    $quantity = $_POST['quantity'];
    $action = $_POST['action'];

    // Ensure the product_orders_id is valid
    if (!empty($productOrdersId) && is_string($productOrdersId)) {
        // Determine the action (add or remove)
        if ($action === 'add') {
            $sql = "UPDATE stock SET quantity = quantity + ? WHERE product_stock_id = ?";
        } elseif ($action === 'remove') {
            $sql = "UPDATE stock SET quantity = quantity - ? WHERE product_stock_id = ?";
        } else {
            echo "Invalid action!";
            exit;
        }

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $quantity, $productOrdersId); // Binding string for product_stock_id

        // Execute the query and check if rows were affected
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo "ข้อมูลอัปเดตสำเร็จ!";
            header('Location: stock_list.php');
            exit();
        } else {
            echo "ไม่พบรายการที่ต้องการอัปเดต หรือเกิดข้อผิดพลาดในการอัปเดตข้อมูล!";
        }

        $stmt->close();
    } else {
        echo "product_stock_id ไม่ถูกต้อง!";
    }
}

$conn->close();
?>