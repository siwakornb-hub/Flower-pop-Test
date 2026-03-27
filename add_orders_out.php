<?php
session_start();

// ตรวจสอบการเข้าสู่ระบบ
$logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

// ถ้ายังไม่ได้เข้าสู่ระบบ ให้เปลี่ยนเส้นทางไปยังหน้า login
if (!$logged_in) {
    header("Location: dashboard.php");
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

// Handle form submission for customer details
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $location = $_POST['location'];

    // Insert customer data into database
    $sql = "INSERT INTO customers (name, phone, location) VALUES ('$name', '$phone', '$location')";

    if ($conn->query($sql) === TRUE) {
        // Get the ID of the newly inserted customer
        $customer_id = $conn->insert_id;

        // Store the customer ID in session and redirect to stock registration page
        $_SESSION['customer_id'] = $customer_id;
        header("Location: stock-registration.php"); // Redirect to stock registration
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POP FLOWER - รายการสต็อกสินค้า</title>
  
  
  <!-- Import Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Import Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;700&family=Mitr:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Import Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Import styles.css -->
    <link href="css/styles.css" rel="stylesheet">

    </head>

    <style>

    .login-container {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        width: 800px;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    label {
        font-size: 14px;
        color: #333;
    }

    input {
        padding: 10px;
        font-size: 16px;
        border: 1px solid #ccc;
        border-radius: 4px;
        width: 100%;
        margin-top: 5px;
    }

    input:focus {
        border-color: #007bff;
        outline: none;
    }

    button {
        padding: 10px;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 16px;
    }

    button:hover {
        background-color: #0056b3;
    }

    /* Centering the container */
.containers {
    display: flex;
    justify-content: center; /* Centers horizontally */
    align-items: center; /* Centers vertically */
}

/* Additional form styling (optional) */
.login-container {
    padding: 20px;
    border: 1px solid #ccc;
    background-color: #f9f9f9;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

/* Using grid to arrange form elements in 2 rows and 2 columns */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr; /* 2 equal columns */
    gap: 10px; /* Adds space between columns */
    margin-bottom: 10px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

/* Ensures that each input field takes up the full width of the column */
input {
    width: 100%;
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

label {
    margin-bottom: 5px;
}
</style>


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
      <a href="dashboard.php" class="btn btn-primary btn-sm" style="font-family: 'Mitr', serif; font-size: 20px; margin-bottom: 0px; padding:8px;">ย้อนกลับ</a>
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin-bottom: 20px">
          <p style="font-family: 'Mitr', serif; font-size: 2rem; margin: 0; color: #000000;">ระบบแอดมิน (Admin system)</p>
          <p style="font-family: 'Mitr', serif; font-size: 1.5rem; margin: 0; font-weight: 300;">บันทึกข้อมูลลูกค้า</p>
        </div>

        <?php
// Check if Form 1 is submitted
if (isset($_POST['submit_customer'])) {
    // Process Form 1 data here
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $event_location = $_POST['event_location'];

    // Here, you would usually save the customer data into a database
    // For this example, we assume the data is processed and we move on to display Form 2
    echo "<p>Form 1 submitted successfully. Now you can select products and place your order.</p>";

    // Fetch product options for Form 2 (assuming database connection and query)
    // Assuming you have a database connection already established
    $result = $mysqli->query("SELECT stock_id, stock_name, status FROM products");
}
?>

<div class="containers justify-content-center">
    <form method="POST" action="customers_out.php" class="login-container">
        <div class="form-row">
            <div class="form-group">
                <label for="first_name" style="font-size: 20px;">ชื่อ :</label>
                <input type="text" name="first_name" required>
            </div>
            <div class="form-group">
                <label for="last_name" style="font-size: 20px;">สกุล :</label>
                <input type="text" name="last_name" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone" style="font-size: 20px;">เบอร์โทร :</label>
                <input type="text" name="phone" required>
            </div>
            <div class="form-group">
                <label for="event_location" style="font-size: 20px;">สถานที่จัดงาน :</label>
                <input type="text" name="event_location" required>
            </div>
        </div>

        <button type="submit" name="submit_customer">ถัดไป</button>
    </form>
</div>

<?php
// Check if Form 1 was submitted before displaying Form 2
if (isset($_POST['submit_customer'])) {
?>

<!-- Form 2 -->
<form method="POST" action="customer_orders_out.php">
    <label for="stock_id">Select Product:</label>
    <select name="stock_id" required>
        <?php
        // Output product options from the database
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<option value='" . $row["stock_id"] . "'>" . $row["stock_name"] . " (" . $row["status"] . ")</option>";
            }
        }
        ?>
    </select><br>

    <label for="quantity">Quantity:</label>
    <input type="number" name="quantity" required><br>

    <button type="submit" name="submit_order">Submit Order</button>
</form>

<?php
}
?>
        </div>
      <!-- Footer -->
      <footer class="bg-dark text-white text-center py-3">
        <p>&copy; 2025 POP FLOWER. All rights reserved.</p>
      </footer>


  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
