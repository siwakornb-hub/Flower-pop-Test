<?php
session_start();

// Check if the user is logged in
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

if (!$logged_in) {
    header("Location: login.php");
    exit();
}

$host = "localhost";
$username = "flowerpo_db";
$password = "Tang@118";
$database = "flowerpo_db";

// Create a connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $product_orders_id = isset($_POST['product_orders_id']) ? (int) $_POST['product_orders_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    // Validate inputs
    if ($product_orders_id <= 0 || $quantity <= 0 || !in_array($action, ['add', 'remove'])) {
        $_SESSION['alert_message'] = 'Invalid input data!';
        header("Location: product_record.php");
        exit();
    }

    // Handle the update logic
    if ($action == 'add') {
        $sql = "UPDATE product_record SET quantity = quantity + ? WHERE product_orders_id = ?";
    } elseif ($action == 'remove') {
        $sql = "UPDATE product_record SET quantity = quantity - ? WHERE product_orders_id = ?";
    }

    // Prepare and execute the statement
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $quantity, $product_orders_id);
        if ($stmt->execute()) {
            $_SESSION['alert_message'] = 'Quantity updated successfully!';
        } else {
            $_SESSION['alert_message'] = 'Failed to update quantity!';
        }
        $stmt->close();
    } else {
        $_SESSION['alert_message'] = 'Error in SQL query!';
    }

    // Redirect back to the product list page
    header("Location: product_record.php");
    exit();
}

// Close the connection
$conn->close();
?>
