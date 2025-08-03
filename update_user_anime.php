<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // تحقق من وجود البيانات وتحويلها للنوع الصحيح
    $anime_id = isset($data['anime_id']) ? (int)$data['anime_id'] : 0;
    $user_id = isset($data['user_id']) ? $data['user_id'] : '';
    
    if ($anime_id <= 0 || empty($user_id)) {
        echo json_encode(array("status" => "error", "message" => "Anime ID and User ID are required"));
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

    // استخدام اسم الجدول الصحيح animes
    $sql = "SELECT users FROM animes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $anime_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $current_users = $row['users'] ?? '';
        $users_array = !empty($current_users) ? explode(',', $current_users) : array();
        $users_array = array_map('trim', $users_array);
        
        if (in_array($user_id, $users_array)) {
            echo json_encode(array("status" => "error", "message" => "User already added to this anime"));
        } else {
            $new_users = !empty($current_users) ? $current_users . ',' . $user_id : $user_id;
            
            $update_sql = "UPDATE animes SET users = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $new_users, $anime_id);
            
            if ($update_stmt->execute()) {
                echo json_encode(array("status" => "success", "message" => "Anime added to user successfully"));
            } else {
                echo json_encode(array("status" => "error", "message" => "Failed to update anime"));
            }
        }
    } else {
        echo json_encode(array("status" => "error", "message" => "Anime not found"));
    }
    
    $conn->close();
} else {
    echo json_encode(array("status" => "error", "message" => "Invalid request method"));
}
?>