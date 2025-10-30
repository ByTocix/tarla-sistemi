<?php
// user/fields.php - MOBİL TARLA HARİTA SİSTEMİ
require_once '../includes/config.php';
require_once '../includes/auth.php';

// User yetkisi kontrolü
if ($_SESSION['role_id'] != 3) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Tarlalarım - Şoför Paneli";

try {
    // Mevcut kullanıcı bilgilerini getir
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current_user) {
        die("Kullanıcı bulunamadı!");
    }

    // Şoförün bağlı olduğu moderator ve tarlaları getir
    $moderator_id = $current_user['created_by'];
    
    // Moderator bilgileri
    $stmt = $pdo->prepare("SELECT id, username, full_name FROM users WHERE id = ?");
    $stmt->execute([$moderator_id]);
    $moderator = $stmt->fetch(PDO::FETCH_ASSOC);

    // Moderator'un tarlalarını getir
    $stmt = $pdo->prepare("SELECT f.*, 
                          pg.name as product_name,
                          pg.color as product_color
                          FROM fields f
                          LEFT JOIN farms fa ON f.farm_id = fa.id
                          LEFT JOIN product_groups pg ON f.product_group_id = pg.id
                          WHERE fa.owner_id = ? AND f.is_active = 1");
    $stmt->execute([$moderator_id]);
    $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tarla koordinatlarını getir
    $field_coordinates = [];
    foreach ($fields as $field) {
        $stmt_coords = $pdo->prepare("SELECT latitude, longitude, point_order 
                                    FROM field_coordinates 
                                    WHERE field_id = ? 
                                    ORDER BY point_order");
        $stmt_coords->execute([$field['id']]);
        $field_coordinates[$field['id']] = $stmt_coords->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ürün gruplarını getir (filtreleme için)
    $stmt_products = $pdo->prepare("SELECT id, name, color FROM product_groups WHERE created_by = ? AND is_active = 1");
    $stmt_products->execute([$moderator_id]);
    $product_groups = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

    // Kırklareli Pınarhisar Sütlüce koordinatları (merkez için)
    $default_lat = 41.50116;
    $default_lng = 27.59421;

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("Sistem hatası oluştu.");
}

// YENİ BASİT HEADER KULLAN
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
    
    /* Harita Container - TAM EKRAN */
    #map {
        height: calc(100vh - 56px);
        width: 100%;
        z-index: 1;
    }
    
    /* Kontrol Butonları */
    .map-controls {
        position: fixed;
        top: 70px;
        right: 15px;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .control-btn {
        width: 50px;
        height: 50px;
        background: white;
        border: none;
        border-radius: 50%;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .control-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }
    
    /* Filtre Paneli */
    .filter-panel {
        position: fixed;
        top: 0;
        right: -100%;
        width: 85%;
        height: 100%;
        background: white;
        z-index: 1001;
        transition: right 0.3s ease;
        box-shadow: -2px 0 10px rgba(0,0,0,0.1);
        padding: 20px;
        overflow-y: auto;
    }
    
    .filter-panel.active {
        right: 0;
    }
    
    .filter-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }
    
    .filter-title {
        font-size: 20px;
        font-weight: 600;
        color: #2d5016;
    }
    
    .close-filter {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #666;
    }
    
    .filter-group {
        margin-bottom: 25px;
    }
    
    .filter-group-title {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 15px;
        color: #333;
    }
    
    .product-filter {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .product-option {
        display: flex;
        align-items: center;
        padding: 15px;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .product-option.selected {
        border-color: #2d5016;
        background: #f0f7e6;
    }
    
    .product-color {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        margin-right: 12px;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #ddd;
    }
    
    .product-name {
        font-size: 16px;
        font-weight: 500;
    }
    
    .action-button {
        width: 100%;
        padding: 15px;
        background: #2d5016;
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 10px;
        transition: background 0.2s ease;
    }
    
    .action-button:hover {
        background: #3a6520;
    }
    
    /* Tarla Detay Paneli */
    .field-details {
        position: fixed;
        bottom: -100%;
        left: 0;
        right: 0;
        background: white;
        z-index: 1000;
        border-radius: 20px 20px 0 0;
        padding: 25px 20px;
        box-shadow: 0 -2px 20px rgba(0,0,0,0.15);
        transition: bottom 0.3s ease;
        max-height: 70vh;
        overflow-y: auto;
    }
    
    .field-details.active {
        bottom: 0;
    }
    
    .field-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .field-title {
        font-size: 22px;
        font-weight: 700;
        color: #2d5016;
    }
    
    .close-details {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #666;
    }
    
    .field-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .info-item {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 12px;
        text-align: center;
    }
    
    .info-label {
        font-size: 12px;
        color: #666;
        margin-bottom: 5px;
    }
    
    .info-value {
        font-size: 18px;
        font-weight: 600;
        color: #333;
    }
    
    .field-location {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 20px;
    }
    
    .location-title {
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 8px;
        color: #333;
    }
    
    .location-details {
        font-size: 14px;
        color: #666;
        line-height: 1.4;
    }
    
    .task-list {
        margin-top: 15px;
    }
    
    .task-item {
        padding: 12px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        margin-bottom: 8px;
        background: #fafafa;
    }
    
    .task-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 5px;
    }
    
    .task-type {
        font-weight: 600;
        color: #333;
    }
    
    .task-status {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .status-pending { background: #fff3cd; color: #856404; }
    .status-in_progress { background: #cce7ff; color: #004085; }
    .status-completed { background: #d4edda; color: #155724; }
    
    .task-date {
        font-size: 12px;
        color: #666;
    }
    
    .no-tasks {
        text-align: center;
        padding: 20px;
        color: #666;
        font-style: italic;
    }
    
    .detail-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 20px;
    }
    
    .detail-btn {
        padding: 15px;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        transition: all 0.2s ease;
    }
    
    .btn-outline {
        background: white;
        color: #2d5016;
        border: 2px solid #2d5016;
    }
    
    .btn-primary {
        background: #2d5016;
        color: white;
    }
    
    /* Overlay */
    .overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 999;
        display: none;
    }
    
    .overlay.active {
        display: block;
    }
</style>

<!-- HARİTA ve ARAYÜZ ELEMENTLERİ -->
<div id="map"></div>

<div class="map-controls">
    <button class="control-btn" onclick="toggleMapType()" title="Harita Tipi">🌍</button>
    <button class="control-btn" onclick="toggleFilter()" title="Filtrele">☰</button>
    <button class="control-btn" onclick="fitAllFields()" title="Tüm Parseller">🗺️</button>
</div>

<div class="filter-panel" id="filterPanel">
    <div class="filter-header">
        <div class="filter-title">Filtrele</div>
        <button class="close-filter" onclick="toggleFilter()">×</button>
    </div>
    
    <div class="filter-group">
        <div class="filter-group-title">Ürün Grupları</div>
        <div class="product-filter" id="productFilter">
            <div class="product-option selected" data-product="all">
                <div class="product-color" style="background: #fae718ff;"></div>
                <div class="product-name">Tüm Parseller</div>
            </div>
            <?php foreach ($product_groups as $product): ?>
            <div class="product-option" data-product="<?php echo $product['id']; ?>">
                <div class="product-color" style="background: <?php echo $product['color']; ?>;"></div>
                <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <button class="action-button" onclick="fitAllFields()">
        Tüm Parselleri Gör
    </button>
</div>

<div class="field-details" id="fieldDetails">
    <div class="field-header">
        <div class="field-title" id="detailFieldName">Parsel Adı</div>
        <button class="close-details" onclick="closeDetails()">×</button>
    </div>
    
    <div class="field-info">
        <div class="info-item">
            <div class="info-label">Alan</div>
            <div class="info-value" id="detailArea">0 hektar</div>
        </div>
        <div class="info-item">
            <div class="info-label">Ürün</div>
            <div class="info-value" id="detailProduct">-</div>
        </div>
    </div>
    
    <div class="field-location">
        <div class="location-title">Konum Bilgisi</div>
        <div class="location-details" id="detailLocation">
            İl/İlçe/Mahalle bilgisi yükleniyor...
        </div>
    </div>
    
    <div class="task-list" id="taskList">
        <!-- Görevler buraya dinamik olarak eklenecek -->
    </div>
    
    <div class="detail-actions">
        <button class="detail-btn btn-outline" onclick="viewFieldDetails()">Detaylar</button>
        <button class="detail-btn btn-primary" onclick="addNewTask()">İş Ekle</button>
    </div>
</div>

<div class="overlay" id="overlay" onclick="closeAllPanels()"></div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    // PHP verilerini JavaScript'e aktar
    const fields = <?php echo json_encode($fields); ?>;
    const fieldCoordinates = <?php echo json_encode($field_coordinates); ?>;
    const productGroups = <?php echo json_encode($product_groups); ?>;
    const defaultLat = <?php echo $default_lat; ?>;
    const defaultLng = <?php echo $default_lng; ?>;
    
    let map;
    let fieldLayers = {};
    let selectedField = null;
    let currentMapType = 'satellite';
    let osmLayer, satelliteLayer;

    // Haritayı başlat
    function initMap() {
        // Kırklareli Pınarhisar Sütlüce merkez
        map = L.map('map').setView([defaultLat, defaultLng], 15);
        
        // Harita katmanları
        osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        });
        
        satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: '© Esri'
        });
        
        // Varsayılan olarak uydu görünümü
        satelliteLayer.addTo(map);
        
        // Tüm parselleri haritaya ekle
        renderFields('all');
    }

    // Harita tipini değiştir
    function toggleMapType() {
        if (currentMapType === 'satellite') {
            map.removeLayer(satelliteLayer);
            osmLayer.addTo(map);
            currentMapType = 'osm';
        } else {
            map.removeLayer(osmLayer);
            satelliteLayer.addTo(map);
            currentMapType = 'satellite';
        }
    }

    // Tüm parselleri ekrana sığdır
    function fitAllFields() {
        const bounds = L.latLngBounds();
        
        Object.values(fieldLayers).forEach(layer => {
            if (layer) {
                bounds.extend(layer.getBounds());
            }
        });
        
        if (bounds.isValid()) {
            map.fitBounds(bounds, { padding: [20, 20] });
        }
        
        closeAllPanels();
    }

    // Parselleri haritada göster
    function renderFields(productFilter) {
        // Önceki layer'ları temizle
        Object.values(fieldLayers).forEach(layer => {
            if (layer) map.removeLayer(layer);
        });
        fieldLayers = {};

        fields.forEach(field => {
            // Filtreleme kontrolü
            if (productFilter !== 'all' && field.product_group_id != productFilter) {
                return;
            }

            const coordinates = fieldCoordinates[field.id];
            if (coordinates && coordinates.length > 0) {
                const latlngs = coordinates.map(coord => [coord.latitude, coord.longitude]);
                
                // Ürün grubu rengini belirle
                let color = '#fae718ff';
                let productName = 'Belirtilmemiş';
                
                if (field.product_group_id && field.product_color) {
                    color = field.product_color;
                    productName = field.product_name;
                }

                // Polygon oluştur
                const polygon = L.polygon(latlngs, {
                    color: color,
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.3
                }).addTo(map);

                // Popup ekle
                polygon.bindPopup(`
                    <div style="min-width: 200px;">
                        <h3 style="margin: 0 0 10px 0; color: #333;">${field.name}</h3>
                        <p style="margin: 5px 0;"><strong>Alan:</strong> ${field.area_hectare} hektar</p>
                        <p style="margin: 5px 0;"><strong>Ürün:</strong> ${productName}</p>
                        <button onclick="showFieldDetails(${field.id})" 
                                style="width: 100%; padding: 8px; background: #2d5016; color: white; border: none; border-radius: 5px; cursor: pointer;">
                            Detayları Gör
                        </button>
                    </div>
                `);

                // Tıklama olayı
                polygon.on('click', function(e) {
                    showFieldDetails(field.id);
                });

                fieldLayers[field.id] = polygon;
            }
        });
    }

    // Tarla detaylarını göster
    function showFieldDetails(fieldId) {
        const field = fields.find(f => f.id == fieldId);
        if (!field) return;

        selectedField = field;
        
        // Detayları doldur
        document.getElementById('detailFieldName').textContent = field.name;
        document.getElementById('detailArea').textContent = field.area_hectare + ' hektar';
        document.getElementById('detailProduct').textContent = field.product_name || 'Belirtilmemiş';
        
        // Konum bilgisi
        let locationText = '';
        if (field.il) locationText += field.il;
        if (field.ilce) locationText += (locationText ? ' / ' : '') + field.ilce;
        if (field.mahalle) locationText += (locationText ? ' / ' : '') + field.mahalle;
        if (field.mevkii) locationText += (locationText ? ' / ' : '') + field.mevkii;
        
        document.getElementById('detailLocation').textContent = locationText || 'Konum bilgisi bulunamadı';
        
        // Görevleri yükle
        loadFieldTasks(fieldId);
        
        // Paneli aç
        document.getElementById('fieldDetails').classList.add('active');
        document.getElementById('overlay').classList.add('active');
    }

    // Tarla görevlerini yükle
    function loadFieldTasks(fieldId) {
        const taskList = document.getElementById('taskList');
        taskList.innerHTML = '<div class="no-tasks">Görevler yükleniyor...</div>';
        
        // AJAX ile görevleri getir
        fetch(`get_field_tasks.php?field_id=${fieldId}`)
            .then(response => response.json())
            .then(tasks => {
                if (tasks.length > 0) {
                    let html = '';
                    tasks.forEach(task => {
                        const statusClass = `task-status status-${task.status}`;
                        const statusText = getStatusText(task.status);
                        const date = new Date(task.created_at).toLocaleDateString('tr-TR');
                        
                        html += `
                            <div class="task-item">
                                <div class="task-header">
                                    <div class="task-type">${task.operation_name}</div>
                                    <div class="${statusClass}">${statusText}</div>
                                </div>
                                <div class="task-date">${date}</div>
                                ${task.notes ? `<div style="margin-top: 5px; font-size: 12px; color: #666;">${task.notes}</div>` : ''}
                            </div>
                        `;
                    });
                    taskList.innerHTML = html;
                } else {
                    taskList.innerHTML = '<div class="no-tasks">Bu parsel için henüz iş kaydı bulunmamaktadır.</div>';
                }
            })
            .catch(error => {
                console.error('Görev yükleme hatası:', error);
                taskList.innerHTML = '<div class="no-tasks">Görevler yüklenirken hata oluştu.</div>';
            });
    }

    // Durum metnini döndür
    function getStatusText(status) {
        const statusMap = {
            'pending': 'Bekliyor',
            'in_progress': 'Devam Ediyor', 
            'completed': 'Tamamlandı'
        };
        return statusMap[status] || status;
    }

    // Filtre panelini aç/kapa
    function toggleFilter() {
        const panel = document.getElementById('filterPanel');
        const overlay = document.getElementById('overlay');
        
        panel.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    // Detay panelini kapat
    function closeDetails() {
        document.getElementById('fieldDetails').classList.remove('active');
        document.getElementById('overlay').classList.remove('active');
    }

    // Tüm panelleri kapat
    function closeAllPanels() {
        document.getElementById('filterPanel').classList.remove('active');
        document.getElementById('fieldDetails').classList.remove('active');
        document.getElementById('overlay').classList.remove('active');
    }

    // Parsel detayları butonu
    function viewFieldDetails() {
        if (selectedField) {
            alert(`"${selectedField.name}" parselinin detayları gösterilecek`);
        }
    }

    // Yeni iş ekle butonu
    function addNewTask() {
        if (selectedField) {
            window.location.href = `add_task.php?field_id=${selectedField.id}`;
        }
    }

    // Sayfa yüklendiğinde haritayı başlat
    document.addEventListener('DOMContentLoaded', function() {
        initMap();
        
        // Filtreleme event'leri
        document.querySelectorAll('.product-option').forEach(option => {
            option.addEventListener('click', function() {
                // Seçili class'ını güncelle
                document.querySelectorAll('.product-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
                
                // Filtreyi uygula
                const productId = this.getAttribute('data-product');
                renderFields(productId);
                
                // Filtre panelini kapat
                closeAllPanels();
            });
        });
    });
</script>

<?php
// YENİ BASİT FOOTER KULLAN
require_once '../includes/footer2.php';
?>