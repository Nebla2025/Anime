<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data['user_id'];

// البحث عن الأنميات التي تحتوي على ID المستخدم في عمود users
$sql = "SELECT * FROM animes WHERE FIND_IN_SET(?, users)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$animes = [];
while ($row = $result->fetch_assoc()) {
    $animes[] = $row;
}

echo json_encode($animes);
$conn->close();
?>