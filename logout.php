<?php
session_start();
session_destroy(); // ล้าง session
header("Location: dashboard.php"); // กลับไปยังหน้าล็อกอิน
exit();
?>
