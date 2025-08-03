<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$servername = "localhost";
$username = "root"; // استبدل باسم المستخدم الخاص بك
$password = ""; // استبدل بكلمة المرور الخاصة بك
$dbname = "anime"; // استبدل باسم قاعدة البيانات الخاصة بك

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// استعلام SQL لاسترجاع جميع الأنميات
$sql = "SELECT id, initialid, title, image, seasons, episodes, rating, status, watch_status, download_status, watch_hours, start_date, users FROM animes";
$result = $conn->query($sql);

$animeList = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $animeList[] = $row;
    }
    echo json_encode($animeList);
} else {
    echo json_encode(array("message" => "No animes found"));
}

$conn->close();
?>