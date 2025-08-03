<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// تعطيل عرض الأخطاء في الإنتاج
error_reporting(0);
ini_set('display_errors', 0);

// تأكد من وجود ملف الاتصال بقاعدة البيانات
if (!file_exists('db.php')) {
    echo json_encode(["error" => "Database configuration file missing"]);
    exit;
}

include 'db.php';

// التحقق من وجود معرّف الأنمي
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid anime ID"]);
    exit;
}

$animeId = intval($_GET['id']);

try {
    // استعلام أساسي لجلب بيانات الأنمي
    $query = "SELECT id, initialid, title, status, seasons, episodes, rating, 
                     watch_hours, start_date, image, avatar 
              FROM animes WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $animeId);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Anime not found"]);
        exit;
    }

    $anime = $result->fetch_assoc();
    
    // تنظيف البيانات وتعيين قيم افتراضية
    $anime = array_map(function($value) {
        return $value ?? null;
    }, $anime);

    // جلب المواسم والحلقات
    $seasons = [];
    $seasonQuery = "SELECT id, season_name, image FROM seasons WHERE anime_id = ?";
    $seasonStmt = $conn->prepare($seasonQuery);
    
    if ($seasonStmt && $seasonStmt->bind_param("i", $animeId) && $seasonStmt->execute()) {
        $seasonResult = $seasonStmt->get_result();
        
        while ($season = $seasonResult->fetch_assoc()) {
            $episodes = [];
            $epQuery = "SELECT episode_url FROM episodes WHERE season_id = ?";
            $epStmt = $conn->prepare($epQuery);
            
            if ($epStmt && $epStmt->bind_param("i", $season['id']) && $epStmt->execute()) {
                $epResult = $epStmt->get_result();
                
                while ($ep = $epResult->fetch_assoc()) {
                    $episodes[] = ["episode_url" => $ep['episode_url'] ?? ''];
                }
            }
            
            $seasons[] = [
                "season_name" => $season['season_name'] ?? 'الموسم '. (count($seasons) + 1),
                "image" => $season['image'] ?? '',
                "episodes" => $episodes
            ];
        }
    }
    
    $anime['seasons_list'] = $seasons;

    // جلب الأفلام
    $movies = [];
    $movieQuery = "SELECT movie_url, title, image FROM movies WHERE anime_id = ?";
    $movieStmt = $conn->prepare($movieQuery);
    
    if ($movieStmt && $movieStmt->bind_param("i", $animeId) && $movieStmt->execute()) {
        $movieResult = $movieStmt->get_result();
        
        while ($movie = $movieResult->fetch_assoc()) {
            $movies[] = [
                "movie_url" => $movie['movie_url'] ?? '',
                "title" => $movie['title'] ?? 'فيلم '. (count($movies) + 1),
                "image" => $movie['image'] ?? ''
            ];
        }
    }
    
    $anime['movies'] = $movies;

    // معالجة عناوين URL للصور
    function cleanImageUrl($url) {
        if ($url === null) return null;
        
        // استبدال الشرطة المائلة العكسية بشرطة مائلة أمامية
        $url = str_replace('\\', '/', $url);
        
        // تشفير الأحرف الخاصة في العنوان
        $parts = parse_url($url);
        if ($parts === false) return $url;
        
        $scheme = isset($parts['scheme']) ? $parts['scheme'] . '://' : '';
        $host = isset($parts['host']) ? $parts['host'] : '';
        $path = isset($parts['path']) ? implode('/', array_map('rawurlencode', explode('/', $parts['path']))) : '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        
        return $scheme . $host . $path . $query;
    }

    // تنظيف عناوين الصور
    $anime['image'] = cleanImageUrl($anime['image']);
    $anime['avatar'] = cleanImageUrl($anime['avatar']);
    
    foreach ($anime['seasons_list'] as &$season) {
        $season['image'] = cleanImageUrl($season['image']);
    }
    
    foreach ($anime['movies'] as &$movie) {
        $movie['image'] = cleanImageUrl($movie['image']);
    }

    // إغلاق الاتصال
    $stmt->close();
    if (isset($seasonStmt)) $seasonStmt->close();
    if (isset($epStmt)) $epStmt->close();
    if (isset($movieStmt)) $movieStmt->close();
    $conn->close();

    // إرجاع البيانات كـ JSON
    echo json_encode($anime, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Server error: " . $e->getMessage()]);
}
?>