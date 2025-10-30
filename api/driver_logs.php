<?php
// api/driver_logs.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/classes/DriverLogger.php';

header('Content-Type: application/json');

$auth = new Auth($pdo);

// Sadece giriş yapmış şoförler (role_id = 3) erişebilir
if (!$auth->isLoggedIn() || $_SESSION['role_id'] != 3) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim!']);
    exit;
}

$user_id = $_SESSION['user_id'];
$driverLogger = new DriverLogger($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['create_log'] ?? false) {
        $log_type = $_POST['log_type'] ?? '';
        $description = $_POST['description'] ?? '';
        $task_id = $_POST['task_id'] ?? null;
        $field_id = $_POST['field_id'] ?? null;
        $latitude = $_POST['latitude'] ?? null;
        $longitude = $_POST['longitude'] ?? null;
        
        // Log tipi kontrolü
        $valid_log_types = ['login', 'logout', 'task_start', 'task_complete', 'break_start', 'break_end'];
        if (!in_array($log_type, $valid_log_types)) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz log tipi!']);
            exit;
        }
        
        try {
            $log_id = false;
            
            switch ($log_type) {
                case 'login':
                    $log_id = $driverLogger->logLogin($user_id, $latitude, $longitude, $description);
                    break;
                case 'logout':
                    $log_id = $driverLogger->logLogout($user_id, $latitude, $longitude, $description);
                    break;
                case 'task_start':
                    $log_id = $driverLogger->logTaskStart($user_id, $task_id, $field_id, $latitude, $longitude, $description);
                    break;
                case 'task_complete':
                    $log_id = $driverLogger->logTaskComplete($user_id, $task_id, $field_id, $latitude, $longitude, $description);
                    break;
                case 'break_start':
                    $log_id = $driverLogger->logBreakStart($user_id, $latitude, $longitude, $description);
                    break;
                case 'break_end':
                    $log_id = $driverLogger->logBreakEnd($user_id, $latitude, $longitude, $description);
                    break;
            }
            
            if ($log_id) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Log başarıyla kaydedildi!',
                    'log_id' => $log_id
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Log kaydı oluşturulamadı!']);
            }
            
        } catch (Exception $e) {
            error_log("API Log Error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Sistem hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

// GET isteği için log listesi
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    
    $filters = [];
    if (!empty($_GET['log_type'])) $filters['log_type'] = $_GET['log_type'];
    if (!empty($_GET['start_date'])) $filters['start_date'] = $_GET['start_date'];
    if (!empty($_GET['end_date'])) $filters['end_date'] = $_GET['end_date'];
    
    try {
        $logs = $driverLogger->getDriverLogs($user_id, $limit, $offset, $filters);
        $stats = $driverLogger->getDriverStats($user_id, 'week');
        
        echo json_encode([
            'success' => true,
            'data' => [
                'logs' => $logs,
                'stats' => $stats,
                'total' => count($logs)
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("API Get Logs Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Loglar getirilemedi!']);
    }
    exit;
}

// Geçersiz istek
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Geçersiz istek!']);
?>
