<?php
// การเชื่อมต่อฐานข้อมูล
$host = "localhost";             // ชื่อโฮสต์ของฐานข้อมูล (โดยปกติใช้ 'localhost' ในเซิร์ฟเวอร์ท้องถิ่น)
$username = "flowerpo_db";       // ชื่อผู้ใช้ฐานข้อมูล
$password = "Tang@118";          // รหัสผ่านฐานข้อมูล
$database = "flowerpo_db";       // ชื่อฐานข้อมูลที่ต้องการเชื่อมต่อ

// สร้างการเชื่อมต่อ
$conn = new mysqli($host, $username, $password, $database);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_customer'])) {
    // รับข้อมูลจากฟอร์มลูกค้า
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $event_location = $_POST['event_location'];

    // บันทึกข้อมูลลูกค้าลงฐานข้อมูล
    $sql = "INSERT INTO customers_out (first_name, last_name, phone, event_location) 
            VALUES ('$first_name', '$last_name', '$phone', '$event_location')";
    
    if ($conn->query($sql) === TRUE) {
        echo "New customer created successfully";
        $customer_id = $conn->insert_id;
        header("Location: select_stock.php?customer_id=" . $customer_id);
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}
?>
