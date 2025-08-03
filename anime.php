<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include 'db.php';

// إنشاء الجداول إذا لم تكن موجودة
function createTables($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS animes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    initialid VARCHAR(255) NOT NULL,
    title VARCHAR(255) NOT NULL,
    image LONGTEXT,
    avatar LONGTEXT,
    status ENUM('Complete', 'Inchoate') NOT NULL,
    watch_status VARCHAR(255),
    download_status VARCHAR(255),
    seasons INT,
    episodes INT,
    rating FLOAT,
    start_date DATE,
    watch_hours TIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    users VARCHAR(255) NOT NULL
)";
    
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS seasons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        anime_id INT NOT NULL,
        season_name VARCHAR(255) NOT NULL,
        image LONGTEXT,
        FOREIGN KEY (anime_id) REFERENCES animes(id) ON DELETE CASCADE
    )";
    
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS episodes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        season_id INT NOT NULL,
        episode_url TEXT NOT NULL,
        FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE
    )";
    
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS movies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        anime_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        movie_url TEXT NOT NULL,
        image LONGTEXT,
        FOREIGN KEY (anime_id) REFERENCES animes(id) ON DELETE CASCADE
    )";
    
    $conn->query($sql);
}

createTables($conn);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $sql = "SELECT * FROM animes WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $anime = $result->fetch_assoc();
            
            if ($anime) {
                // جلب المواسم
                $sql = "SELECT * FROM seasons WHERE anime_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $seasons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                // جلب الحلقات لكل موسم
                foreach ($seasons as &$season) {
                    $sql = "SELECT * FROM episodes WHERE season_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $season['id']);
                    $stmt->execute();
                    $season['episodes'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                }
                
                // جلب الأفلام
                $sql = "SELECT * FROM movies WHERE anime_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $movies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                $anime['seasons'] = $seasons;
                $anime['movies'] = $movies;
                
                echo json_encode($anime);
            } else {
                echo json_encode(["message" => "Anime not found"]);
            }
        } else {
            echo json_encode(["message" => "ID parameter is required"]);
        }
        break;
        
    // في قسم POST
case 'POST':
    $data = json_decode(file_get_contents("php://input"), true);
    
    // إضافة أنمي جديد (بدون حالة المشاهدة والتحميل)
$sql = "INSERT INTO animes (
    initialid, title, image, avatar, status, users, 
    seasons, episodes, rating, start_date, watch_hours
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "ssssssiidss", // تم تصحيح عدد الأحرف هنا (11 حرفًا)
    $data['initialid'],
    $data['title'],
    $data['image'],
    $data['avatar'],
    $data['status'],
    $data['users'],
    $data['seasons'],
    $data['episodes'],
    $data['rating'],
    $data['start_date'],
    $data['watch_hours']
);
    
    // ... باقي الكود كما هو
        
        if ($stmt->execute()) {
            $anime_id = $conn->insert_id;
            
            // إضافة المواسم
            if (!empty($data['seasons_list'])) {
                foreach ($data['seasons_list'] as $season) {
                    $sql = "INSERT INTO seasons (anime_id, season_name, image) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $seasonImage = isset($season['image']) ? $season['image'] : null;
                    $stmt->bind_param("iss", $anime_id, $season['name'], $seasonImage);
                    $stmt->execute();
                    $season_id = $conn->insert_id;
                    
                    // إضافة الحلقات
                    if (!empty($season['episodes'])) {
                        foreach ($season['episodes'] as $episode) {
                            $sql = "INSERT INTO episodes (season_id, episode_url) VALUES (?, ?)";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("is", $season_id, $episode);
                            $stmt->execute();
                        }
                    }
                }
            }
            
            // إضافة الأفلام
            if (!empty($data['movies'])) {
                foreach ($data['movies'] as $movie) {
                    $sql = "INSERT INTO movies (anime_id, title, movie_url, image) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("isss", $anime_id, $movie['title'], $movie['url'], $movie['image']);
                    $stmt->execute();
                }
            }
            
            echo json_encode(["message" => "Anime added successfully", "id" => $anime_id]);
        } else {
            echo json_encode(["message" => "Error adding anime"]);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);
        $id = $data['id'];
        
        // تحديث بيانات الأنمي
        $sql = "UPDATE animes SET 
            title = ?, image = ?, avatar = ?, status = ?, watch_status = ?, 
            download_status = ?, seasons = ?, episodes = ?, rating = ?, 
            start_date = ?, watch_hours = ? 
            WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssssiidssi",
            $data['title'],
            $data['image'],
            $data['avatar'],
            $data['status'],
            $data['watch_status'],
            $data['download_status'],
            $data['seasons'],
            $data['episodes'],
            $data['rating'],
            $data['start_date'],
            $data['watch_hours'],
            $id
        );
        
        if ($stmt->execute()) {
            // حذف المواسم القديمة وإضافة الجديدة
            $sql = "DELETE FROM seasons WHERE anime_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            if (!empty($data['seasons_list'])) {
                foreach ($data['seasons_list'] as $season) {
                    $sql = "INSERT INTO seasons (anime_id, season_name, image) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $seasonImage = isset($season['image']) ? $season['image'] : null;
                    $stmt->bind_param("iss", $id, $season['name'], $seasonImage);
                    $stmt->execute();
                    $season_id = $conn->insert_id;
                    
                    // إضافة الحلقات
                    if (!empty($season['episodes'])) {
                        foreach ($season['episodes'] as $episode) {
                            $sql = "INSERT INTO episodes (season_id, episode_url) VALUES (?, ?)";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("is", $season_id, $episode);
                            $stmt->execute();
                        }
                    }
                }
            }
            
            // حذف الأفلام القديمة وإضافة الجديدة
            $sql = "DELETE FROM movies WHERE anime_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            if (!empty($data['movies'])) {
                foreach ($data['movies'] as $movie) {
                    $sql = "INSERT INTO movies (anime_id, title, movie_url, image) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("isss", $id, $movie['title'], $movie['url'], $movie['image']);
                    $stmt->execute();
                }
            }
            
            echo json_encode(["message" => "Anime updated successfully"]);
        } else {
            echo json_encode(["message" => "Error updating anime"]);
        }
        break;
        
    case 'DELETE':
        $id = $_GET['id'];
        $sql = "DELETE FROM animes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(["message" => "Anime deleted successfully"]);
        } else {
            echo json_encode(["message" => "Error deleting anime"]);
        }
        break;
        
    default:
        echo json_encode(["message" => "Method not supported"]);
}

$conn->close();
?>