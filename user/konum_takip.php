<?php
// user/konum_takip.php - HEADER2 İLE UYUMLU KONUM TAKİP
require_once '../includes/config.php';
require_once '../includes/auth.php';

// User yetkisi kontrolü
if ($_SESSION['role_id'] != 3) {
    header('Location: /unauthorized.php');
    exit;
}

// PHP fonksiyonlarını tanımla
function getLogTypeIcon($logType) {
    $icons = [
        'manual_refresh' => 'bi-geo-alt',
        'auto_track' => 'bi-record-circle',
        'periodic_log' => 'bi-clock'
    ];
    return $icons[$logType] ?? 'bi-geo-alt';
}

function getLogTypeText($logType) {
    $texts = [
        'manual_refresh' => 'Manuel',
        'auto_track' => 'Otomatik Takip',
        'periodic_log' => 'Periyodik'
    ];
    return $texts[$logType] ?? 'Bilinmeyen';
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

$user_id = $_SESSION['user_id'];

// Tarih filtreleri
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$log_type = $_GET['log_type'] ?? 'all';

// Konum geçmişini direkt PHP'de getir (API sorununu bypass etmek için)
try {
    $location_sql = "
        SELECT id, latitude, longitude, log_type, created_at, speed
        FROM user_location_logs 
        WHERE user_id = ? 
        AND DATE(created_at) BETWEEN ? AND ?
    ";
    
    $location_params = [$user_id, $start_date, $end_date];
    
    if ($log_type !== 'all') {
        $location_sql .= " AND log_type = ?";
        $location_params[] = $log_type;
    }
    
    $location_sql .= " ORDER BY created_at DESC LIMIT 100";
    
    $location_stmt = $pdo->prepare($location_sql);
    $location_stmt->execute($location_params);
    $direct_locations = $location_stmt->fetchAll();
    
} catch (PDOException $e) {
    $direct_locations = [];
    error_log("Location history error: " . $e->getMessage());
}

// İstatistikleri hesapla
$stats = [
    'total_locations' => count($direct_locations),
    'total_distance' => 0,
    'avg_speed' => 0,
    'max_speed' => 0,
    'total_duration' => 0,
    'active_days' => 0,
    'type_distribution' => [],
    'first_location' => null,
    'last_location' => null
];

if (!empty($direct_locations)) {
    // Mesafe hesapla (tarihe göre sıralı)
    $sortedForDistance = array_reverse($direct_locations); // Eskiden yeniye
    for ($i = 1; $i < count($sortedForDistance); $i++) {
        $prev = $sortedForDistance[$i - 1];
        $curr = $sortedForDistance[$i];
        
        $distance = calculateDistance(
            $prev['latitude'], $prev['longitude'],
            $curr['latitude'], $curr['longitude']
        );
        $stats['total_distance'] += $distance;
    }
    
    // Hız istatistikleri
    $speeds = array_filter(array_column($direct_locations, 'speed'));
    if (!empty($speeds)) {
        $stats['avg_speed'] = array_sum($speeds) / count($speeds);
        $stats['max_speed'] = max($speeds);
    }
    
    // Log tipi dağılımı
    $typeCounts = array_count_values(array_column($direct_locations, 'log_type'));
    $stats['type_distribution'] = $typeCounts;
    
    // Tarih aralığı
    $stats['first_location'] = end($direct_locations)['created_at'];
    $stats['last_location'] = $direct_locations[0]['created_at'];
    
    // Aktif günler
    $uniqueDays = array_unique(array_map(function($loc) {
        return date('Y-m-d', strtotime($loc['created_at']));
    }, $direct_locations));
    $stats['active_days'] = count($uniqueDays);
    
    // Toplam süre (saat cinsinden)
    if ($stats['first_location'] && $stats['last_location']) {
        $firstTime = strtotime($stats['first_location']);
        $lastTime = strtotime($stats['last_location']);
        $stats['total_duration'] = ($lastTime - $firstTime) / 3600;
    }
}

$page_title = "Konum Takip";
require_once '../includes/header2.php';
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    #trackingMap {
        height: 300px;
        width: 100%;
        border-radius: 8px;
    }
    
    .location-item {
        border-left: 3px solid #198754;
        transition: all 0.3s ease;
        padding: 12px 15px;
    }
    
    .location-item:hover {
        background-color: #f8f9fa;
        transform: translateX(2px);
    }
    
    .location-type-manual_refresh { border-left-color: #0dcaf0; }
    .location-type-auto_track { border-left-color: #dc3545; }
    .location-type-periodic_log { border-left-color: #ffc107; }
    
    .stat-card {
        border-radius: 10px;
        transition: transform 0.2s;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
    }
    
    .map-controls {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 1000;
    }
    
    .map-type-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        z-index: 1000;
    }
    
    .location-list {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .filter-card {
        border-radius: 12px;
        border: 1px solid #e0e0e0;
    }
</style>

<div class="p-3">
    
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-0">📍 Konum Takip</h5>
            <small class="text-muted"><?php echo htmlspecialchars($_SESSION['full_name']); ?></small>
        </div>
        <span class="badge bg-success"><?php echo $stats['total_locations']; ?> kayıt</span>
    </div>

    <!-- FİLTRE FORMU -->
    <div class="filter-card p-3 mb-3">
        <form id="filterForm" class="row g-2">
            <div class="col-6">
                <label class="form-label small">Başlangıç</label>
                <input type="date" class="form-control form-control-sm" name="start_date" 
                       value="<?php echo htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-6">
                <label class="form-label small">Bitiş</label>
                <input type="date" class="form-control form-control-sm" name="end_date" 
                       value="<?php echo htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-8">
                <label class="form-label small">Log Tipi</label>
                <select class="form-select form-select-sm" name="log_type">
                    <option value="all" <?php echo $log_type == 'all' ? 'selected' : ''; ?>>Tümü</option>
                    <option value="manual_refresh" <?php echo $log_type == 'manual_refresh' ? 'selected' : ''; ?>>Manuel</option>
                    <option value="auto_track" <?php echo $log_type == 'auto_track' ? 'selected' : ''; ?>>Otomatik</option>
                    <option value="periodic_log" <?php echo $log_type == 'periodic_log' ? 'selected' : ''; ?>>Periyodik</option>
                </select>
            </div>
            <div class="col-4">
                <label class="form-label small">&nbsp;</label>
                <button type="submit" class="btn btn-success btn-sm w-100">
                    <i class="bi bi-funnel"></i> Filtrele
                </button>
            </div>
        </form>
    </div>

    <!-- İSTATİSTİK KARTLARI -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card bg-primary text-white text-center p-2">
                <h6 class="mb-0"><?php echo $stats['total_locations']; ?></h6>
                <small class="opacity-75">Kayıt</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card bg-success text-white text-center p-2">
                <h6 class="mb-0"><?php echo number_format($stats['total_distance'], 1); ?></h6>
                <small class="opacity-75">km</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card bg-warning text-white text-center p-2">
                <h6 class="mb-0"><?php echo number_format($stats['avg_speed'], 1); ?></h6>
                <small class="opacity-75">km/s</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card bg-info text-white text-center p-2">
                <h6 class="mb-0"><?php echo $stats['active_days']; ?></h6>
                <small class="opacity-75">Gün</small>
            </div>
        </div>
    </div>

    <!-- HARİTA -->
    <div class="card mb-3">
        <div class="card-body p-0 position-relative">
            <div id="trackingMap"></div>
            <div class="map-type-badge">
                <span class="badge bg-success" id="mapTypeIndicator">Uydu Görünümü</span>
            </div>
            <div class="map-controls">
                <div class="btn-group-vertical">
                    <button class="btn btn-light btn-sm border" id="satelliteToggle" title="Harita Tipi">
                        <i class="bi bi-map"></i>
                    </button>
                    <button class="btn btn-light btn-sm border mt-1" id="fitBounds" title="Tüm Rotayı Göster">
                        <i class="bi bi-arrows-angle-contract"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- KONUM LİSTESİ -->
    <div class="card">
        <div class="card-header bg-light py-2">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-list-ul"></i> Konum Geçmişi</h6>
                <small class="text-muted"><?php echo $stats['total_locations']; ?> kayıt</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="location-list">
                <?php if (empty($direct_locations)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox display-4"></i>
                        <p class="mt-2">Bu tarih aralığında konum kaydı bulunamadı</p>
                        <small class="text-info">Konum eklemek için test yapın</small>
                    </div>
                <?php else: ?>
                    <?php foreach ($direct_locations as $location): ?>
                    <?php
                        $date = new DateTime($location['created_at']);
                        $time = $date->format('H:i');
                        $dateStr = $date->format('d.m.Y');
                        
                        $typeClass = 'location-type-' . $location['log_type'];
                        $typeIcon = getLogTypeIcon($location['log_type']);
                        $typeText = getLogTypeText($location['log_type']);
                    ?>
                    <div class="location-item <?php echo $typeClass; ?> border-bottom">
                        <div class="d-flex w-100 justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-1">
                                    <i class="bi <?php echo $typeIcon; ?> me-2 text-muted"></i>
                                    <small class="text-muted"><?php echo $typeText; ?></small>
                                </div>
                                <small class="text-success">
                                    <i class="bi bi-geo-alt"></i> 
                                    <?php echo number_format($location['latitude'], 4); ?>, <?php echo number_format($location['longitude'], 4); ?>
                                </small>
                                <?php if ($location['speed']): ?>
                                <div class="mt-1">
                                    <small class="text-muted">
                                        <i class="bi bi-speedometer2"></i> <?php echo number_format($location['speed'], 1); ?> km/s
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block"><?php echo $time; ?></small>
                                <small class="text-muted"><?php echo $dateStr; ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- DETAYLI İSTATİSTİKLER -->
    <?php if (!empty($direct_locations)): ?>
    <div class="card mt-3">
        <div class="card-header bg-light py-2">
            <h6 class="mb-0"><i class="bi bi-graph-up"></i> Detaylı İstatistikler</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <h6 class="text-success small">📍 Konum Dağılımı</h6>
                    <div id="locationTypeStats" class="small">
                        <?php if (!empty($stats['type_distribution'])): ?>
                            <?php foreach ($stats['type_distribution'] as $type => $count): ?>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><?php echo getLogTypeText($type); ?></span>
                                    <span class="badge bg-secondary"><?php echo $count; ?> (%<?php echo number_format(($count / $stats['total_locations']) * 100, 1); ?>)</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">Veri yok</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6 class="text-success small">📊 Aktivite Özeti</h6>
                    <div id="activitySummary" class="small">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>İlk Kayıt</span>
                            <small class="text-muted"><?php echo $stats['first_location'] ? date('d.m.Y H:i', strtotime($stats['first_location'])) : '-'; ?></small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Son Kayıt</span>
                            <small class="text-muted"><?php echo $stats['last_location'] ? date('d.m.Y H:i', strtotime($stats['last_location'])) : '-'; ?></small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>En Hızlı</span>
                            <small class="text-muted"><?php echo number_format($stats['max_speed'], 1); ?> km/s</small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Toplam Süre</span>
                            <small class="text-muted"><?php echo number_format($stats['total_duration'], 1); ?> saat</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// Global değişkenler
let trackingMap;
let locationRoute = null;
let locationMarkers = [];
let satelliteLayer = null;
let currentLayer = 'satellite'; // Varsayılan uydu

// PHP'den gelen verileri JavaScript'e aktar
const locationData = <?php echo json_encode($direct_locations); ?>;

document.addEventListener('DOMContentLoaded', function() {
    initializeTrackingMap();
    plotLocationsOnMap(locationData);
    setupEventListeners();
});

function initializeTrackingMap() {
    // Haritayı başlat - Varsayılan olarak UYDU
    trackingMap = L.map('trackingMap').setView([41.5731, 27.5175], 13);
    
    // Varsayılan: UYDU GÖRÜNÜMÜ
    satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri, Earthstar Geographics'
    }).addTo(trackingMap);
    
    // Normal harita layer (kullanıma hazır)
    const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    });
}

function setupEventListeners() {
    // Uydu/Normal görünüm toggle
    document.getElementById('satelliteToggle').addEventListener('click', function() {
        if (currentLayer === 'satellite') {
            // Normal görünüme geç
            trackingMap.removeLayer(satelliteLayer);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(trackingMap);
            currentLayer = 'street';
            this.innerHTML = '<i class="bi bi-globe"></i>';
            this.title = 'Uydu Görünümü';
            document.getElementById('mapTypeIndicator').textContent = 'Normal Harita';
            document.getElementById('mapTypeIndicator').className = 'badge bg-dark';
        } else {
            // Uydu görünümüne geç
            trackingMap.eachLayer(function(layer) {
                if (layer instanceof L.TileLayer && layer._url.includes('openstreetmap')) {
                    trackingMap.removeLayer(layer);
                }
            });
            satelliteLayer.addTo(trackingMap);
            currentLayer = 'satellite';
            this.innerHTML = '<i class="bi bi-map"></i>';
            this.title = 'Normal Görünüm';
            document.getElementById('mapTypeIndicator').textContent = 'Uydu Görünümü';
            document.getElementById('mapTypeIndicator').className = 'badge bg-success';
        }
    });
    
    // Tüm rotayı göster
    document.getElementById('fitBounds').addEventListener('click', function() {
        if (locationRoute) {
            trackingMap.fitBounds(locationRoute.getBounds(), { padding: [20, 20] });
        } else if (locationMarkers.length > 0) {
            const group = new L.featureGroup(locationMarkers);
            trackingMap.fitBounds(group.getBounds(), { padding: [20, 20] });
        } else {
            // Varsayılan görünüm
            trackingMap.setView([41.5731, 27.5175], 13);
        }
    });
}

function plotLocationsOnMap(locations) {
    // Önceki marker'ları ve rotayı temizle
    locationMarkers.forEach(marker => trackingMap.removeLayer(marker));
    locationMarkers = [];
    
    if (locationRoute) {
        trackingMap.removeLayer(locationRoute);
    }
    
    if (locations.length === 0) {
        console.log('Haritada gösterilecek konum yok');
        return;
    }
    
    // Koordinatları hazırla (tarihe göre sıralı)
    const sortedLocations = [...locations].sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
    const coordinates = sortedLocations.map(loc => [parseFloat(loc.latitude), parseFloat(loc.longitude)]);
    
    // Rota çiz
    locationRoute = L.polyline(coordinates, {
        color: '#198754',
        weight: 4,
        opacity: 0.7,
        smoothFactor: 1
    }).addTo(trackingMap);
    
    // Marker'lar ekle
    sortedLocations.forEach((location, index) => {
        const isFirst = index === 0;
        const isLast = index === sortedLocations.length - 1;
        
        let iconColor = '#198754'; // Orta noktalar
        if (isFirst) iconColor = '#0dcaf0'; // Başlangıç
        if (isLast) iconColor = '#dc3545'; // Bitiş
        
        const marker = L.circleMarker([location.latitude, location.longitude], {
            radius: isFirst || isLast ? 8 : 5,
            fillColor: iconColor,
            color: '#fff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.8
        }).addTo(trackingMap);
        
        const date = new Date(location.created_at);
        const popupContent = `
            <div class="text-center">
                <strong>${isFirst ? '🚀 Başlangıç' : isLast ? '🏁 Bitiş' : '📍 Konum'}</strong><br>
                <small>${date.toLocaleString('tr-TR')}</small><br>
                <small>${getLogTypeText(location.log_type)}</small><br>
                <small>${parseFloat(location.latitude).toFixed(4)}, ${parseFloat(location.longitude).toFixed(4)}</small>
                ${location.speed ? `<br><small>${parseFloat(location.speed).toFixed(1)} km/s</small>` : ''}
            </div>
        `;
        
        marker.bindPopup(popupContent);
        locationMarkers.push(marker);
    });
    
    // Harita bounds'ını ayarla
    if (locationRoute.getBounds().isValid()) {
        trackingMap.fitBounds(locationRoute.getBounds(), { padding: [20, 20] });
    }
}

// JavaScript fonksiyonları
function getLogTypeText(logType) {
    const texts = {
        'manual_refresh': 'Manuel',
        'auto_track': 'Otomatik Takip',
        'periodic_log': 'Periyodik'
    };
    return texts[logType] || 'Bilinmeyen';
}
</script>

<?php
// YENİ FOOTER KULLAN
require_once '../includes/footer2.php';
?>