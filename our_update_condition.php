<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "anime");
if ($conn->connect_error) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$id = $_POST['id'] ?? null;
$condition = $_POST['condition'] ?? null;

if ($id === null || $condition === null) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

// تأكد من تأمين الاستعلام (هنا مثال بسيط)
$stmt = $conn->prepare("UPDATE users SET conditions = ? WHERE id = ?");
$stmt->bind_param("si", $condition, $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Update failed']);
}
$stmt->close();
$conn->close();
?>
