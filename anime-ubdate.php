<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

// تفعيل عرض الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);

$action = $_GET['action'] ?? 'get_animes'; // قيمة افتراضية

try {
    $pdo = new PDO('mysql:host=localhost;dbname=anime', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // جلب كل الأنميات إذا لم يتم تحديد action
    if (empty($action) || $action == 'get_animes') {
        $stmt = $pdo->query("SELECT * FROM animes");
        $animes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($animes)) {
            echo json_encode(['success' => true, 'animes' => []]);
            exit;
        }
        
        foreach ($animes as &$anime) {
            // جلب المواسم
            $stmt = $pdo->prepare("SELECT * FROM seasons WHERE anime_id = ?");
            $stmt->execute([$anime['id']]);
            $seasons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($seasons as &$season) {
                $stmt = $pdo->prepare("SELECT * FROM episodes WHERE season_id = ?");
                $stmt->execute([$season['id']]);
                $season['episodes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            // جلب الأفلام
            $stmt = $pdo->prepare("SELECT * FROM movies WHERE anime_id = ?");
            $stmt->execute([$anime['id']]);
            $movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $anime['seasons_list'] = $seasons ?: [];
            $anime['movies'] = $movies ?: [];
        }
        
        echo json_encode([
            'success' => true,
            'animes' => $animes
        ]);
    }  elseif ($action == 'add_user_to_anime') {
    $animeId = $_POST['anime_id'] ?? '';
    $userId = $_POST['user_id'] ?? '';

    if (empty($animeId) || empty($userId)) {
        echo json_encode(['success' => false, 'error' => 'anime_id أو user_id مفقود']);
        exit;
    }

    // جلب users الحاليين
    $stmt = $pdo->prepare("SELECT users FROM animes WHERE id = ?");
    $stmt->execute([$animeId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['success' => false, 'error' => 'الأنمي غير موجود']);
        exit;
    }

    $currentUsers = $row['users'] ?? '';
    $userArray = array_filter(explode(',', $currentUsers));

    if (!in_array($userId, $userArray)) {
        $userArray[] = $userId;
    }

    $updatedUsers = implode(',', $userArray);

    // تحديث العمود
    $stmt = $pdo->prepare("UPDATE animes SET users = ? WHERE id = ?");
    $stmt->execute([$updatedUsers, $animeId]);

    echo json_encode(['success' => true]);
    exit;
}
  elseif ($action == 'check_user') {
    $animeId = $_POST['anime_id'] ?? '';
    $userId = $_POST['user_id'] ?? '';

    if (empty($animeId) || empty($userId)) {
        echo json_encode(['exists' => false, 'error' => 'anime_id أو user_id مفقود']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT users FROM animes WHERE id = ?");
    $stmt->execute([$animeId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['exists' => false, 'error' => 'الأنمي غير موجود']);
        exit;
    }

    $currentUsers = $row['users'] ?? '';
    $userArray = array_filter(explode(',', $currentUsers));

    if (in_array($userId, $userArray)) {
        echo json_encode(['exists' => true]);
    } else {
        echo json_encode(['exists' => false]);
    }
    exit;
}  elseif ($action == 'get_animes_by_user') {
    $userId = $_GET['user_id'] ?? '';
    if (empty($userId)) {
        echo json_encode(['success' => false, 'error' => 'user_id مفقود', 'animes' => []]);
        exit;
    }

    $stmt = $pdo->query("SELECT * FROM animes");
    $animesRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $animes = [];

    foreach ($animesRaw as $anime) {
        $users = array_filter(explode(',', $anime['users'] ?? ''));
        if (in_array($userId, $users)) {
            // جلب المواسم والحلقات
            $stmt = $pdo->prepare("SELECT * FROM seasons WHERE anime_id = ?");
            $stmt->execute([$anime['id']]);
            $seasons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($seasons as &$season) {
                $stmt = $pdo->prepare("SELECT * FROM episodes WHERE season_id = ?");
                $stmt->execute([$season['id']]);
                $season['episodes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            // جلب الأفلام
            $stmt = $pdo->prepare("SELECT * FROM movies WHERE anime_id = ?");
            $stmt->execute([$anime['id']]);
            $movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $anime['seasons_list'] = $seasons ?: [];
            $anime['movies'] = $movies ?: [];

            $animes[] = $anime;
        }
    }

    echo json_encode(['success' => true, 'animes' => $animes]);
    exit;
}

 else {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid action specified',
            'animes' => []
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'animes' => []
    ]);
}
?>