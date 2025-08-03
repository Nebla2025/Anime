<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$friend_id = isset($_GET['friend_id']) ? $_GET['friend_id'] : '';
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';

if (empty($friend_id)) {
    echo json_encode(array("status" => "error", "message" => "Friend ID is required"));
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "anime";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM animes WHERE users LIKE ? OR users LIKE ? OR users LIKE ?";
$stmt = $conn->prepare($sql);
$search_term1 = "%$friend_id%";
$search_term2 = "$friend_id,%";
$search_term3 = "%,$friend_id%";
$stmt->bind_param("sss", $search_term1, $search_term2, $search_term3);
$stmt->execute();
$result = $stmt->get_result();

$animes = array();
while ($row = $result->fetch_assoc()) {
    $animes[] = $row;
}

echo json_encode($animes);

$conn->close();
?>