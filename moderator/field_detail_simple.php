<?php
// moderator/field_detail.php - BASİT VERSİYON
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$field_id = intval($_GET['id'] ?? 0);

if ($field_id <= 0) {
    header('Location: fields.php');
    exit;
}

// Tarla bilgilerini getir - SADECE TEMEL BİLGİLER
try {
    $field_stmt = $pdo->prepare("
        SELECT 
            f.*,
            farm.name as farm_name,
            pg.name as product_group_name,
            pg.color as product_group_color
        FROM fields f
        LEFT JOIN farms farm ON f.farm_id = farm.id
        LEFT JOIN product_groups pg ON f.product_group_id = pg.id
        WHERE f.id = ? AND f.created_by = ?
    ");
    
    $field_stmt->execute([$field_id, $user_id]);
    $field = $field_stmt->fetch();
    
    if (!$field) {
        header('Location: fields.php');
        exit;
    }
    
    // Tarla koordinatlarını getir
    $coords_stmt = $pdo->prepare("
        SELECT latitude, longitude 
        FROM field_coordinates 
        WHERE field_id = ? 
        ORDER BY point_order
    ");
    $coords_stmt->execute([$field_id]);
    $coordinates = $coords_stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Field detail error: " . $e->getMessage());
    die("Tarla bilgileri alınırken hata oluştu: " . $e->getMessage());
}

// Listeleri getir
$product_groups = $pdo->prepare("
    SELECT id, name, color 
    FROM product_groups 
    WHERE created_by = ? AND is_active = 1 
    ORDER BY name
");
$product_groups->execute([$user_id]);
$product_group_list = $product_groups->fetchAll();

$owners = $pdo->prepare("
    SELECT id, full_name 
    FROM field_owners 
    WHERE created_by = ? 
    ORDER BY full_name
");
$owners->execute([$user_id]);
$owner_list = $owners->fetchAll();

$cities = $pdo->query("SELECT id, name FROM cities ORDER BY name")->fetchAll();
$districts = $pdo->query("SELECT id, city_id, name FROM districts ORDER BY name")->fetchAll();
$neighborhoods = $pdo->query("SELECT id, district_id, name FROM neighborhoods ORDER BY name")->fetchAll();

require_once '../includes/header.php';
$page_title = "Tarla Detayı - " . $field['name'];
?>

<div class="container">
    <!-- Üst Bilgi ve İşlemler -->
    <div class="row mb-4">
        <div class="col-md-8">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="fields.php">Tarla Yönetimi</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($field['name']); ?></li>
                </ol>
            </nav>
            <h1>🌾 <?php echo htmlspecialchars($field['name']); ?></h1>
            <p class="text-muted">
                <?php echo htmlspecialchars($field['il']); ?>
                <?php echo $field['ilce'] ? ', ' . htmlspecialchars($field['ilce']) : ''; ?>
                <?php echo $field['mahalle'] ? ', ' . htmlspecialchars($field['mahalle']) : ''; ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <div class="btn-group">
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editFieldModal">
                    <i class="bi bi-pencil"></i> Tarlayı Düzenle
                </button>
                <a href="fields.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Listeye Dön
                </a>
            </div>
        </div>
    </div>

    <div id="alertContainer"></div>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo number_format($field['area_hectare'], 2); ?> ha</h4>
                    <small>Toplam Alan</small>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4><?php echo $field['is_rented'] ? 'Kiralık' : 'Sahip'; ?></h4>
                    <small>Tarla Durumu</small>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo date('d.m.Y', strtotime($field['created_at'])); ?></h4>
                    <small>Oluşturulma</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sol Kolon - Tarla Bilgileri -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Tarla Bilgileri</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th width="40%">Tarla Adı:</th>
                            <td><?php echo htmlspecialchars($field['name']); ?></td>
                        </tr>
                        <tr>
                            <th>Alan:</th>
                            <td><?php echo number_format($field['area_hectare'], 2); ?> hektar</td>
                        </tr>
                        <tr>
                            <th>Konum:</th>
                            <td>
                                <?php echo htmlspecialchars($field['il']); ?>
                                <?php echo $field['ilce'] ? ', ' . htmlspecialchars($field['ilce']) : ''; ?>
                                <?php echo $field['mahalle'] ? ', ' . htmlspecialchars($field['mahalle']) : ''; ?>
                            </td>
                        </tr>
                        <?php if ($field['ada']): ?>
                        <tr>
                            <th>Ada:</th>
                            <td><?php echo htmlspecialchars($field['ada']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($field['parsel_no']): ?>
                        <tr>
                            <th>Parsel:</th>
                            <td><?php echo htmlspecialchars($field['parsel_no']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($field['product_group_name']): ?>
                        <tr>
                            <th>Ürün Grubu:</th>
                            <td>
                                <span class="badge" style="background-color: <?php echo $field['product_group_color']; ?>; color: white;">
                                    <?php echo htmlspecialchars($field['product_group_name']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Durum:</th>
                            <td>
                                <?php if ($field['is_rented']): ?>
                                    <span class="badge bg-warning">Kiralık</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Kendi Tarlam</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($field['description']): ?>
                        <tr>
                            <th>Açıklama:</th>
                            <td><?php echo htmlspecialchars($field['description']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Koordinat Bilgileri -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-geo-alt"></i> Koordinat Bilgileri</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($coordinates)): ?>
                        <p><strong><?php echo count($coordinates); ?> koordinat noktası</strong></p>
                        <div style="max-height: 200px; overflow-y: auto;">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Enlem</th>
                                        <th>Boylam</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($coordinates as $index => $coord): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo number_format($coord['latitude'], 6); ?></td>
                                        <td><?php echo number_format($coord['longitude'], 6); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Koordinat bilgisi bulunamadı.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sağ Kolon - Harita -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-map"></i> Tarla Haritası</h5>
                </div>
                <div class="card-body p-0">
                    <div id="fieldMap" style="height: 600px; width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tarla Düzenleme Modal (Aynı kalacak) -->
<div class="modal fade" id="editFieldModal" tabindex="-1">
    <!-- ... modal içeriği aynı ... -->
</div>

<!-- JavaScript (Aynı kalacak) -->
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />

<script>
// JavaScript kodu aynı kalacak
let fieldMap;

document.addEventListener('DOMContentLoaded', function() {
    initFieldMap();
    
    document.querySelectorAll('input[name="is_rented"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const ownerSelection = document.getElementById('editOwnerSelection');
            if (this.value === '1') {
                ownerSelection.classList.remove('d-none');
            } else {
                ownerSelection.classList.add('d-none');
            }
        });
    });

    document.getElementById('saveFieldBtn').addEventListener('click', function() {
        saveFieldChanges();
    });
});

function initFieldMap() {
    fieldMap = L.map('fieldMap');
    
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri',
        name: 'Uydu Görüntüsü'
    }).addTo(fieldMap);
    
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        name: 'OpenStreetMap'
    });
    
    L.control.layers({
        "Uydu Görüntüsü": satelliteLayer,
        "OpenStreetMap": osmLayer
    }).addTo(fieldMap);

    <?php if (!empty($coordinates)): ?>
        const coordinates = [
            <?php foreach ($coordinates as $coord): ?>
                [<?php echo $coord['latitude']; ?>, <?php echo $coord['longitude']; ?>],
            <?php endforeach; ?>
        ];
        
        const polygon = L.polygon(coordinates, {
            color: '<?php echo $field['is_rented'] ? 'orange' : ($field['product_group_color'] ?? '#3388ff'); ?>',
            fillColor: '<?php echo $field['is_rented'] ? 'orange' : ($field['product_group_color'] ?? '#3388ff'); ?>',
            fillOpacity: 0.3,
            weight: 2
        }).addTo(fieldMap);
        
        polygon.bindPopup(`
            <strong><?php echo htmlspecialchars($field['name']); ?></strong><br>
            Alan: <?php echo number_format($field['area_hectare'], 2); ?> ha<br>
            Durum: <?php echo $field['is_rented'] ? 'Kiralık' : 'Sahip'; ?>
        `);
        
        fieldMap.fitBounds(polygon.getBounds());
    <?php else: ?>
        fieldMap.setView([39.9208, 32.8541], 6);
    <?php endif; ?>
}

function saveFieldChanges() {
    const formData = new FormData(document.getElementById('editFieldForm'));
    formData.append('edit_field', '1');
    formData.append('field_id', <?php echo $field_id; ?>);
    
    const saveBtn = document.getElementById('saveFieldBtn');
    const originalText = saveBtn.innerHTML;
    
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Kaydediliyor...';
    
    fetch('field_detail.php?id=<?php echo $field_id; ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('editFieldModal')).hide();
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function showAlert(message, type) {
    const alertContainer = document.getElementById('alertContainer');
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    alertContainer.appendChild(alert);
    
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}
</script>

<?php require_once '../includes/footer.php'; ?>