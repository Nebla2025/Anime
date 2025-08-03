<?php
include 'db.php';

$email = $_POST['email'];
$password = $_POST['password'];

if (empty($email) || empty($password)) {
  echo json_encode(["status" => "empty"]);
  exit();
}

$sql = "SELECT * FROM users WHERE email='$email' AND password='$password'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
  $user = $result->fetch_assoc();
  echo json_encode([
    "status" => "success",
    "id" => $user['id'],
    "name" => $user['name'],
    "email" => $user['email'],
    "password" => $user['password'],
    "image" => $user['image'] // ✅ تم إضافة الصورة هنا
  ]);
} else {
  echo json_encode(["status" => "fail"]);
}
?>
