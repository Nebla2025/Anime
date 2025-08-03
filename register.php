<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");

include 'db.php';

$data = json_decode(file_get_contents("php://input"));

$name = $conn->real_escape_string($data->name);
$email = $conn->real_escape_string($data->email);
$password = $conn->real_escape_string($data->password);

// تحقق هل المستخدم موجود مسبقًا
$checkQuery = "SELECT * FROM users WHERE email = '$email'";
$result = $conn->query($checkQuery);

if ($result->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "User already exists"]);
} else {
    // ✅ طريقة 1: بالتسلسل من er1.jpg إلى erN.jpg
    // احسب عدد المستخدمين الحاليين
    $countQuery = "SELECT COUNT(*) AS total FROM users";
    $countResult = $conn->query($countQuery);
    $row = $countResult->fetch_assoc();
    $userCount = $row['total'] + 1;

    // عدد الصور المتاحة (غيّر هذا الرقم حسب عدد الصور الفعلية)
    $totalImages = 4;
    $imageIndex = $userCount % $totalImages;
    if ($imageIndex == 0) $imageIndex = $totalImages;

    $image = "image/er$imageIndex.jpg";

    // ✅ تضمين الصورة في الاستعلام
    $insertQuery = "INSERT INTO users (name, email, password, image) VALUES ('$name', '$email', '$password', '$image')";
    
    if ($conn->query($insertQuery)) {
        echo json_encode(["success" => true, "message" => "User registered successfully", "image" => $image]);
    } else {
        echo json_encode(["success" => false, "message" => "Registration failed"]);
    }
}

$conn->close();
?>
