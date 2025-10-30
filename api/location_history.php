<?php
// api/location_history.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth($pdo);

if ($_SESSION['role_id'] != 3) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim']);
    exit;
}

$user_id = $_SESSION['user_id'];
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$log_type = $_GET['log_type'] ?? 'all';

try {
    // Konum geçmişini getir
    $sql = "
        SELECT id, latitude, longitude, log_type, created_at, speed
        FROM user_location_logs 
        WHERE user_id = ? 
        AND DATE(created_at) BETWEEN ? AND ?
    ";
    
    $params = [$user_id, $start_date, $end_date];
    
    if ($log_type !== 'all') {
        $sql .= " AND log_type = ?";
        $params[] = $log_type;
    }
    
    $sql .= " ORDER BY created_at ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $locations = $stmt->fetchAll();
    
    // İstatistikleri hesapla
    $stats = calculateLocationStats($locations);
    
    echo json_encode([
        'success' => true,
        'locations' => $locations,
        'stats' => $stats,
        'count' => count($locations)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Konum geçmişi yüklenirken hata: ' . $e->getMessage()
    ]);
}

function calculateLocationStats($locations) {
    if (empty($locations)) {
        return [
            'total_locations' => 0,
            'total_distance' => 0,
            'avg_speed' => 0,
            'max_speed' => 0,
            'total_duration' => 0,
            'active_days' => 0,
            'type_distribution' => [],
            'first_location' => null,
            'last_location' => null
        ];
    }
    
    $stats = [
        'total_locations' => count($locations),
        'total_distance' => 0,
        'avg_speed' => 0,
        'max_speed' => 0,
        'total_duration' => 0,
        'active_days' => 0,
        'type_distribution' => [],
        'first_location' => $locations[0]['created_at'],
        'last_location' => $locations[count($locations) - 1]['created_at']
    ];
    
    // Mesafe hesapla
    for ($i = 1; $i < count($locations); $i++) {
        $prev = $locations[$i - 1];
        $curr = $locations[$i];
        
        $distance = calculateDistance(
            $prev['latitude'], $prev['longitude'],
            $curr['latitude'], $curr['longitude']
        );
        $stats['total_distance'] += $distance;
    }
    
    // Hız istatistikleri
    $speeds = array_filter(array_column($locations, 'speed'));
    if (!empty($speeds)) {
        $stats['avg_speed'] = array_sum($speeds) / count($speeds);
        $stats['max_speed'] = max($speeds);
    }
    
    // Süre hesapla (saat cinsinden)
    $firstTime = strtotime($locations[0]['created_at']);
    $lastTime = strtotime($locations[count($locations) - 1]['created_at']);
    $stats['total_duration'] = ($lastTime - $firstTime) / 3600;
    
    // Aktif günler
    $uniqueDays = array_unique(array_map(function($loc) {
        return date('Y-m-d', strtotime($loc['created_at']));
    }, $locations));
    $stats['active_days'] = count($uniqueDays);
    
    // Log tipi dağılımı
    $typeCounts = array_count_values(array_column($locations, 'log_type'));
    $stats['type_distribution'] = $typeCounts;
    
    return $stats;
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + 
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earthRadius * $c;
    
    return $distance;
}
?>