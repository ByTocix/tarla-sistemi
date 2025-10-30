<?php
// api/fields.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth($pdo);

if ($_SESSION['role_id'] != 3) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim']);
    exit;
}

$moderator_id = $_GET['moderator_id'] ?? null;

if (!$moderator_id) {
    echo json_encode(['success' => false, 'message' => 'Moderator ID gerekli']);
    exit;
}

try {
    $sql = "
        SELECT 
            f.id, f.name, f.ada, f.parsel, f.area, f.coordinates,
            fg.id as group_id, fg.name as group_name, fg.color as group_color
        FROM fields f
        LEFT JOIN field_groups fg ON f.field_group_id = fg.id
        WHERE f.moderator_id = ? AND f.is_active = 1
        ORDER BY fg.name, f.name
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$moderator_id]);
    $fields = $stmt->fetchAll();
    
    foreach ($fields as &$field) {
        if ($field['coordinates']) {
            $field['coordinates'] = json_decode($field['coordinates'], true);
        }
        // Grup bilgisi yoksa "Grupsuz" olarak işaretle
        if (!$field['group_id']) {
            $field['group_id'] = 'nogroup';
            $field['group_name'] = 'Grupsuz';
            $field['group_color'] = '666666';
        }
    }
    
    echo json_encode([
        'success' => true,
        'fields' => $fields,
        'count' => count($fields)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Tarlalar yüklenirken hata: ' . $e->getMessage()
    ]);
}