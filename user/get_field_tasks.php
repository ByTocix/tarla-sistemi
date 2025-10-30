<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if ($_SESSION['role_id'] != 3) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

if (isset($_GET['field_id'])) {
    $field_id = intval($_GET['field_id']);
    $user_id = $_SESSION['user_id'];
    
    // Sadece kullanıcının erişebileceği parsellerin görevlerini getir
    $stmt = $pdo->prepare("SELECT t.*, ot.name as operation_name 
                          FROM tasks t 
                          JOIN operation_types ot ON t.operation_type_id = ot.id 
                          JOIN fields f ON t.field_id = f.id 
                          JOIN farms fa ON f.farm_id = fa.id 
                          JOIN users u ON fa.owner_id = u.created_by 
                          WHERE t.field_id = ? AND u.id = ?
                          ORDER BY t.created_at DESC");
    $stmt->execute([$field_id, $user_id]);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($tasks);
}
?>