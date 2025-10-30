<div class="container">
    <h1>🌾 Tarla Yönetimi</h1>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $field_stats['total_fields']; ?> / <?php echo $max_fields; ?></h4>
                    <small>Toplam Tarla (Limit)</small>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo number_format($field_stats['total_area'], 2); ?> ha</h4>
                    <small>Toplam Alan</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Harita ve Ekleme Butonları -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-8">
                    <button class="btn btn-outline-primary w-100" id="showMapBtn">
                        <i class="bi bi-map"></i> Tarlaları Haritada Göster
                    </button>
                </div>
                <div class="col-md-4">
                    <?php if ($can_add_field): ?>
                        <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#addFieldModal">
                            <i class="bi bi-plus-lg"></i> Yeni Tarla Ekle
                        </button>
                    <?php else: ?>
                        <button class="btn btn-secondary w-100" disabled>
                            <i class="bi bi-exclamation-triangle"></i> Limit Doldu (<?php echo $max_fields; ?>)
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="alertContainer"></div>

    <!-- Harita Konteyneri -->
    <div class="card mb-4 d-none" id="mapContainer">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-map"></i> Tarla Haritası</h5>
            <button class="btn btn-sm btn-outline-secondary" id="hideMapBtn">
                <i class="bi bi-x-lg"></i> Kapat
            </button>
        </div>
        <div class="card-body p-0">
            <div id="fieldsMap" style="height: 500px; width: 100%;"></div>
        </div>
    </div>

    <!-- Tarla Listesi -->
    <div class="card">
        <!-- Tarla Listesi başlığına ürün grupları linki ekle -->
<div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Tarla Listesi</h5>
    <div>
        <a href="product_groups.php" class="btn btn-outline-info btn-sm me-2">
            <i class="bi bi-tags"></i> Ürün Grupları
        </a>
        <span class="badge bg-primary"><?php echo count($fields); ?> tarla</span>
    </div>
</div>
        
        <div class="card-body">
            <?php if (empty($fields)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-map display-1 text-muted"></i>
                    <p class="text-muted mt-3">Henüz tarla eklenmemiş</p>
                    <?php if ($can_add_field): ?>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addFieldModal">
                            <i class="bi bi-plus-circle"></i> İlk Tarlayı Ekle
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tarla Bilgileri</th>
                                <th>Konum & Alan</th>
                                <th>Ürün Grubu</th>
                                <th>İstatistikler</th>
                                <th>Durum</th>
                                <th>Oluşturulma</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fields as $field): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($field['name']); ?></strong><br>
                                    <small class="text-muted">
                                        <?php if ($field['description']): ?>
                                            <?php echo htmlspecialchars($field['description']); ?><br>
                                        <?php endif; ?>
                                        <?php if ($field['is_rented']): ?>
                                            <span class="badge bg-warning">Kiralık</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">Sahip</span>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($field['full_location']): ?>
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($field['full_location']); ?><br>
                                    <?php endif; ?>
                                    <?php if ($field['area_hectare']): ?>
                                        <span class="badge bg-info"><?php echo number_format($field['area_hectare'], 2); ?> ha</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($field['product_group_name']): ?>
                                        <span class="badge" style="background-color: <?php echo $field['product_group_color']; ?>">
                                            <?php echo htmlspecialchars($field['product_group_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Belirtilmemiş</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small>
                                        <span class="badge bg-primary"><?php echo $field['total_tasks']; ?> görev</span><br>
                                        <span class="badge bg-secondary"><?php echo $field['total_drivers']; ?> şoför</span>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($field['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo date('d.m.Y', strtotime($field['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="field_detail.php?id=<?php echo $field['id']; ?>" class="btn btn-outline-info">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button class="btn btn-outline-primary show-on-map-btn" 
                                                data-fieldid="<?php echo $field['id']; ?>"
                                                data-fieldname="<?php echo htmlspecialchars($field['name']); ?>">
                                            <i class="bi bi-map"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-field-btn" 
                                                data-fieldid="<?php echo $field['id']; ?>"
                                                data-fieldname="<?php echo htmlspecialchars($field['name']); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal'lar buraya gelecek -->
<?php include 'views/modals_view.php'; ?>

<!-- JavaScript -->
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" />

<script>
// JavaScript kodları buraya gelecek
<?php include 'js/field_management.js'; ?>
</script>


<!-- JavaScript -->
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" />

<script>
// JavaScript kodları
<?php 
// JavaScript dosyasını direkt olarak include edelim
$js_file_path = __DIR__ . '/js/field_management.js';
if (file_exists($js_file_path)) {
    include $js_file_path;
} else {
    echo "// JavaScript file not found: " . $js_file_path;
}
?>
</script>

<style>
.leaflet-container {
    font-family: inherit;
}

.leaflet-popup-content {
    font-size: 14px;
}

.leaflet-draw-toolbar {
    margin-top: 10px;
}

.progress {
    height: 8px;
}

/* Ürün grubu renkleri için stiller */
.badge[style*="background-color"] {
    color: white;
    font-weight: bold;
}
</style>



<style>
.leaflet-container {
    font-family: inherit;
}

.leaflet-popup-content {
    font-size: 14px;
}

.leaflet-draw-toolbar {
    margin-top: 10px;
}

.progress {
    height: 8px;
}

/* Ürün grubu renkleri için stiller */
.badge[style*="background-color"] {
    color: white;
    font-weight: bold;
}

/* Manuel giriş alanları için */
.manual-input-section {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    border-left: 4px solid #007bff;
}
</style>