<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$target_dir = "Anime/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$filename = time() . '_' . basename($_FILES["image"]["name"]);
$target_file = $target_dir . $filename;

if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
    echo json_encode(["filename" => $filename]);
} else {
    echo json_encode(["error" => "File upload failed"]);
}
?>