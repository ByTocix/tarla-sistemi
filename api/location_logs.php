<?php
// api/location_logs.php
require_once '../includes/config.php';

// Basit session kontrolü
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != 3) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim']);
    exit;
}

header('Content-Type: application/json');

if ($_POST['log_location'] ?? false) {
    $user_id = $_SESSION['user_id'];
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    $log_type = $_POST['log_type'] ?? 'manual_refresh';
    $speed = $_POST['speed'] ?? null;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_location_logs 
            (user_id, latitude, longitude, log_type, speed, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $success = $stmt->execute([$user_id, $latitude, $longitude, $log_type, $speed]);
        
        if ($success) {
            echo json_encode([
                'success' => true,
                'message' => 'Konum log kaydedildi',
                'log_id' => $pdo->lastInsertId()
            ]);
        } else {
            throw new Exception('Execute failed');
        }
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Konum log kaydedilemedi: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz istek'
    ]);
}
?>