<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data['initialid'];
$anime_id = $data['anime_id'];

// جلب قائمة المستخدمين الحالية
$sql = "SELECT users FROM animes WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $anime_id);
$stmt->execute();
$result = $stmt->get_result();
$anime = $result->fetch_assoc();

if ($anime) {
    $users = explode(',', $anime['users']);
    $users = array_map('trim', $users);
    
    // إزالة ID المستخدم من المصفوفة
    $users = array_diff($users, [$user_id]);
    
    // تحديث قائمة المستخدمين
    $updated_users = implode(',', $users);
    $sql = "UPDATE animes SET users = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $updated_users, $anime_id);
    
    if ($stmt->execute()) {
        echo json_encode(["message" => "User removed successfully"]);
    } else {
        echo json_encode(["error" => "Failed to update anime"]);
    }
} else {
    echo json_encode(["error" => "Anime not found"]);
}

$conn->close();
?>