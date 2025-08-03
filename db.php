<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "anime";

// إنشاء الاتصال
$conn = new mysqli($host, $user, $pass, $db);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// يمكنك الآن استخدام المتغير $conn في باقي الملفات
?>
