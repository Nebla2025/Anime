<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "anime";

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// استلام معرف المستخدم الحالي
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';

if (empty($user_id)) {
    echo json_encode(array("message" => "User ID is required"));
    exit;
}

// جلب بيانات الأصدقاء
$sql = "SELECT id, name, image, friend, conditions FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $friend_ids = !empty($user['friend']) ? explode(',', $user['friend']) : array();
    $friend_ids = array_map('trim', $friend_ids);
    
    if (!empty($friend_ids)) {
        // جلب بيانات كل الأصدقاء
        $placeholders = implode(',', array_fill(0, count($friend_ids), '?'));
        $sql = "SELECT id, name, image, conditions FROM users WHERE id IN ($placeholders)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($friend_ids)), ...$friend_ids);
        $stmt->execute();
        $friends_result = $stmt->get_result();
        
        $friends = array();
        while($row = $friends_result->fetch_assoc()) {
            $friends[] = $row;
        }
        
        echo json_encode($friends);
    } else {
        echo json_encode(array("message" => "No friends found"));
    }
} else {
    echo json_encode(array("message" => "User not found"));
}

$conn->close();
?>