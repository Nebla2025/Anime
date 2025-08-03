<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$servername = "localhost";
$dbname = "anime";
$username = "root";
$password = "";

// إعداد مجلد لحفظ الصور
$uploadDirectory = "Anime/"; // تأكد من أن هذا المسار صحيح بالنسبة لموقعك
if (!file_exists($uploadDirectory)) {
    mkdir($uploadDirectory, 0777, true);
}

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // استقبال البيانات كـ multipart/form-data بدلاً من json
    $data = $_POST;
    $files = $_FILES;

    if (!isset($data['id'])) {
        echo json_encode(['error' => 'Anime ID is required']);
        exit;
    }

    // 1. تحديث جدول الأنمي
    $stmt = $conn->prepare("UPDATE animes SET 
        title = :title,
        status = :status,
        watch_status = :watch_status,
        download_status = :download_status,
        seasons = :seasons,
        episodes = :episodes,
        rating = :rating,
        start_date = :start_date,
        watch_hours = :watch_hours
        WHERE id = :id");

    $stmt->execute([
        ':title' => $data['title'],
        ':status' => $data['status'],
        ':watch_status' => $data['watch_status'] ?? '',
        ':download_status' => $data['download_status'] ?? '',
        ':seasons' => $data['seasons'],
        ':episodes' => $data['episodes'],
        ':rating' => $data['rating'],
        ':start_date' => $data['start_date'],
        ':watch_hours' => $data['watch_hours'],
        ':id' => $data['id']
    ]);

    // 2. حذف المواسم القديمة
    $stmt = $conn->prepare("DELETE FROM seasons WHERE anime_id = :id");
    $stmt->execute([':id' => $data['id']]);

    // 3. معالجة المواسم والحلقات
   // 3. معالجة المواسم والحلقات
if (isset($data['seasons_list'])) {
    $seasons = json_decode($data['seasons_list'], true);
    
    foreach ($seasons as $season) {
        $seasonImagePath = $season['image'] ?? null;
        
        // إذا كانت الصورة جديدة (تم رفعها)
        if (isset($files['season_image_'.$season['index']])) {
            $imageFile = $files['season_image_'.$season['index']];
            $fileName = uniqid().'_'.basename($imageFile['name']);
            $targetPath = $uploadDirectory.$fileName;
            
            if (move_uploaded_file($imageFile['tmp_name'], $targetPath)) {
                $seasonImagePath = 'http://192.168.1.6/Anime/Anime/'.$fileName;
            }
        }
        // إذا كانت الصورة موجودة مسبقاً (رابط إنترنت) نتركها كما هي

        $stmt = $conn->prepare("INSERT INTO seasons (anime_id, season_name, image) VALUES (:anime_id, :season_name, :image)");
        $stmt->execute([
            ':anime_id' => $data['id'],
            ':season_name' => $season['season_name'],
            ':image' => $seasonImagePath,
        ]);

            $season_id = $conn->lastInsertId();

            if (!empty($season['episodes'])) {
                foreach ($season['episodes'] as $episodeUrl) {
                    $stmt = $conn->prepare("INSERT INTO episodes (season_id, episode_url) VALUES (:season_id, :episode_url)");
                    $stmt->execute([
                        ':season_id' => $season_id,
                        ':episode_url' => $episodeUrl,
                    ]);
                }
            }
        }
    }

    // 4. حذف الأفلام القديمة
    $stmt = $conn->prepare("DELETE FROM movies WHERE anime_id = :id");
    $stmt->execute([':id' => $data['id']]);

    // 5. معالجة الأفلام الجديدة
    // 5. معالجة الأفلام الجديدة
if (isset($data['movies'])) {
    $movies = json_decode($data['movies'], true);
    
    foreach ($movies as $index => $movie) {
        $movieImagePath = $movie['image'] ?? null;
        
        // إذا كانت الصورة جديدة (تم رفعها)
        if (isset($files['movie_image_'.$index])) {
            $imageFile = $files['movie_image_'.$index];
            $fileName = uniqid().'_'.basename($imageFile['name']);
            $targetPath = $uploadDirectory.$fileName;
            
            if (move_uploaded_file($imageFile['tmp_name'], $targetPath)) {
                $movieImagePath = 'http://192.168.1.6/Anime/Anime/'.$fileName;
            }
        }
        // إذا كانت الصورة موجودة مسبقاً (رابط إنترنت) نتركها كما هي

        $stmt = $conn->prepare("INSERT INTO movies (anime_id, title, movie_url, image) VALUES (:anime_id, :title, :movie_url, :image)");
        $stmt->execute([
            ':anime_id' => $data['id'],
            ':title' => $movie['title'] ?? '',
            ':movie_url' => $movie['movie_url'],
            ':image' => $movieImagePath,
        ]);
    }
}

    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>