<?php
// moderator/get_field_coordinates.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

if (!$auth->isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim!']);
    exit;
}

$field_id = intval($_GET['field_id'] ?? 0);
$user_id = $_SESSION['user_id'];

header('Content-Type: application/json');

if ($field_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz tarla ID!']);
    exit;
}

try {
    // Yetki kontrolü - bu tarla kullanıcıya ait mi?
    $check_stmt = $pdo->prepare("
        SELECT f.id, f.name, f.area_hectare, f.il, f.ilce, f.mahalle 
        FROM fields f 
        WHERE f.id = ? AND f.created_by = ?
    ");
    $check_stmt->execute([$field_id, $user_id]);
    $field = $check_stmt->fetch();
    
    if (!$field) {
        echo json_encode(['success' => false, 'message' => 'Tarla bulunamadı veya yetkiniz yok!']);
        exit;
    }
    
    // Koordinatları getir
    $coords_stmt = $pdo->prepare("
        SELECT latitude, longitude 
        FROM field_coordinates 
        WHERE field_id = ? 
        ORDER BY point_order
    ");
    $coords_stmt->execute([$field_id]);
    $coordinates = $coords_stmt->fetchAll();
    
    if (empty($coordinates)) {
        echo json_encode(['success' => false, 'message' => 'Tarla koordinatları bulunamadı!']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'coordinates' => $coordinates,
        'field_info' => [
            'name' => $field['name'],
            'area_hectare' => $field['area_hectare'],
            'location' => trim($field['il'] . ' ' . $field['ilce'] . ' ' . $field['mahalle'])
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("get_field_coordinates.php Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>