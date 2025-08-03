<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "anime"; // ✅ عدلها

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$animeId = $_GET['animeId'];
$initialid = $_GET['initialid'];

$sql = "SELECT users FROM animes WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $animeId);
$stmt->execute();
$stmt->bind_result($users);

if ($stmt->fetch()) {
    $userArray = explode(",", $users);
    if (in_array($initialid, $userArray)) {
        echo json_encode(["exists" => true]);
    } else {
        echo json_encode(["exists" => false]);
    }
} else {
    echo json_encode(["exists" => false]);
}

$stmt->close();
$conn->close();
?>
