<?php
// إعدادات الاتصال بقاعدة البيانات

$host = "localhost";
$username = "root";      // يجب استخدام نفس الاسم في ملفك الرئيسي
$password = "";
$dbname = "anime";



// اسم الجدول المراد حذفه
$tableName = "animes";

try {
    // الاتصال بقاعدة البيانات
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // تنفيذ أمر الحذف
    $sql = "DROP TABLE IF EXISTS `$tableName`";
    $pdo->exec($sql);

    echo "تم حذف الجدول '$tableName' بنجاح.";
} catch (PDOException $e) {
    echo "خطأ في الحذف: " . $e->getMessage();
}
?>
