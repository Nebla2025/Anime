<?php
$servername = "localhost";
$dbname = "anime";
$username = "root";
$password = "root"; // أو "" إذا لم تكن هناك كلمة مرور

try {
    $conn = new PDO("mysql:host=$servername", $username, $password);
    echo "اتصال ناجح مع السيرفر!<br>";
    
    $conn->exec("USE $dbname");
    echo "تم اختيار قاعدة البيانات بنجاح!";
} catch(PDOException $e) {
    echo "خطأ في الاتصال: " . $e->getMessage();
}
?>