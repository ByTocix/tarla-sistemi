<?php
// moderator/field_detail.php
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

// DEBUG: Hata ayıklama için
error_log("Field Detail - User ID: $user_id, Field ID: $field_id");

// Tarla bilgilerini getir - BASİT SORGULARLA BAŞLAYALIM
try {
    // Önce temel tarla bilgilerini getir
    $field_stmt = $pdo->prepare("
        SELECT f.*
        FROM fields f
        WHERE f.id = ? AND f.created_by = ?
    ");
    
    $field_stmt->execute([$field_id, $user_id]);
    $field = $field_stmt->fetch();
    
    if (!$field) {
        error_log("Field not found or no permission - Field ID: $field_id, User ID: $user_id");
        header('Location: fields.php');
        exit;
    }
    
    error_log("Field found: " . $field['name']);
    
    // Çiftlik bilgisini getir
    $farm_stmt = $pdo->prepare("SELECT name FROM farms WHERE id = ?");
    $farm_stmt->execute([$field['farm_id']]);
    $farm = $farm_stmt->fetch();
    $field['farm_name'] = $farm['name'] ?? 'Belirtilmemiş';
    
    // Ürün grubu bilgisini getir
    if ($field['product_group_id']) {
        $pg_stmt = $pdo->prepare("SELECT name, color FROM product_groups WHERE id = ?");
        $pg_stmt->execute([$field['product_group_id']]);
        $product_group = $pg_stmt->fetch();
        if ($product_group) {
            $field['product_group_name'] = $product_group['name'];
            $field['product_group_color'] = $product_group['color'];
        }
    }
    
    // Tarla sahibi bilgisini getir
    if ($field['rented_from']) {
        $owner_stmt = $pdo->prepare("SELECT full_name FROM field_owners WHERE id = ?");
        $owner_stmt->execute([$field['rented_from']]);
        $owner = $owner_stmt->fetch();
        $field['owner_name'] = $owner['full_name'] ?? 'Belirtilmemiş';
    }
    
    // Görev sayısını getir
    try {
        $task_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE field_id = ?");
        $task_count_stmt->execute([$field_id]);
        $field['task_count'] = $task_count_stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Tasks table might not exist: " . $e->getMessage());
        $field['task_count'] = 0;
    }
    
    // Şoför sayısını getir
    try {
        $driver_count_stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT driver_id) 
            FROM tasks 
            WHERE field_id = ? AND driver_id IS NOT NULL
        ");
        $driver_count_stmt->execute([$field_id]);
        $field['driver_count'] = $driver_count_stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Driver count error: " . $e->getMessage());
        $field['driver_count'] = 0;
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
    
    error_log("Coordinates count: " . count($coordinates));
    
    // Tarlada yapılan işleri (görevleri) getir - tablo yoksa hata vermesin
    $tasks = [];
    try {
        $tasks_stmt = $pdo->prepare("
            SELECT 
                t.*,
                u.full_name as driver_name,
                u.phone as driver_phone
            FROM tasks t
            LEFT JOIN users u ON t.driver_id = u.id
            WHERE t.field_id = ? 
            ORDER BY t.task_date DESC, t.created_at DESC
        ");
        $tasks_stmt->execute([$field_id]);
        $tasks = $tasks_stmt->fetchAll();
        error_log("Tasks count: " . count($tasks));
    } catch (Exception $e) {
        error_log("Tasks query error (table might not exist): " . $e->getMessage());
        $tasks = [];
    }
    
} catch (PDOException $e) {
    error_log("Field detail error: " . $e->getMessage());
    // Kullanıcı dostu hata mesajı
    die("<div class='container mt-4'>
        <div class='alert alert-danger'>
            <h4>Tarla Bilgileri Alınamadı</h4>
            <p>Tarla bilgileri yüklenirken bir hata oluştu. Lütfen daha sonra tekrar deneyin.</p>
            <p><small>Hata: " . htmlspecialchars($e->getMessage()) . "</small></p>
            <a href='fields.php' class='btn btn-primary'>Tarla Listesine Dön</a>
        </div>
    </div>");
}

// AJAX istekleri için
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Tarla düzenleme
    if ($_POST['edit_field'] ?? false) {
        $name = sanitize_input($_POST['name'] ?? '');
        $il = sanitize_input($_POST['il'] ?? '');
        $ilce = sanitize_input($_POST['ilce'] ?? '');
        $mahalle = sanitize_input($_POST['mahalle'] ?? '');
        $ada = sanitize_input($_POST['ada'] ?? '');
        $parsel_no = sanitize_input($_POST['parsel_no'] ?? '');
        $area_hectare = floatval($_POST['area_hectare'] ?? 0);
        $description = sanitize_input($_POST['description'] ?? '');
        $product_group_id = intval($_POST['product_group_id'] ?? 0);
        $is_rented = intval($_POST['is_rented'] ?? 0);
        $owner_id = intval($_POST['owner_id'] ?? 0);
        
        try {
            // Yetki kontrolü
            $check_stmt = $pdo->prepare("SELECT id FROM fields WHERE id = ? AND created_by = ?");
            $check_stmt->execute([$field_id, $user_id]);
            if (!$check_stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                UPDATE fields 
                SET name = ?, description = ?, area_hectare = ?, il = ?, ilce = ?, mahalle = ?, 
                    ada = ?, parsel_no = ?, product_group_id = ?, is_rented = ?, rented_from = ?
                WHERE id = ?
            ");
            
            $rented_from = $is_rented ? ($owner_id > 0 ? $owner_id : NULL) : NULL;
            
            if ($stmt->execute([
                $name, $description, $area_hectare, $il, $ilce, $mahalle, 
                $ada, $parsel_no, $product_group_id, $is_rented, $rented_from, $field_id
            ])) {
                echo json_encode(['success' => true, 'message' => 'Tarla bilgileri güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            error_log("Field update error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

// Listeleri getir
try {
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
    
} catch (Exception $e) {
    error_log("List queries error: " . $e->getMessage());
    // Varsayılan değerler
    $product_group_list = [];
    $owner_list = [];
    $cities = [];
    $districts = [];
    $neighborhoods = [];
}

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
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo number_format($field['area_hectare'], 2); ?> ha</h4>
                    <small>Toplam Alan</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo $field['task_count']; ?></h4>
                    <small>Toplam Görev</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4><?php echo $field['driver_count']; ?></h4>
                    <small>Atanmış Şoför</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card <?php echo $field['is_rented'] ? 'bg-warning' : 'bg-secondary'; ?> text-white">
                <div class="card-body text-center">
                    <h4><?php echo $field['is_rented'] ? 'Kiralık' : 'Sahip'; ?></h4>
                    <small>Tarla Durumu</small>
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
                        <?php if (isset($field['product_group_name'])): ?>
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
                                    <?php if (isset($field['owner_name'])): ?>
                                        <br><small>Sahip: <?php echo htmlspecialchars($field['owner_name']); ?></small>
                                    <?php endif; ?>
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
                        <tr>
                            <th>Oluşturulma:</th>
                            <td><?php echo date('d.m.Y H:i', strtotime($field['created_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Koordinat Bilgileri -->
            <div class="card mb-4">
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

        <!-- Sağ Kolon - Harita ve Görevler -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-map"></i> Tarla Haritası</h5>
                </div>
                <div class="card-body p-0">
                    <div id="fieldMap" style="height: 400px; width: 100%;"></div>
                </div>
            </div>

            <!-- Yapılan İşler (Görevler) -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-list-task"></i> Yapılan İşler</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($tasks)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Tarih</th>
                                        <th>İş Tipi</th>
                                        <th>Şoför</th>
                                        <th>Açıklama</th>
                                        <th>Durum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <?php echo date('d.m.Y', strtotime($task['task_date'])); ?>
                                            <?php if ($task['start_time']): ?>
                                                <br><small><?php echo date('H:i', strtotime($task['start_time'])); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($task['work_type'] ?? 'Belirtilmemiş'); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($task['driver_name']): ?>
                                                <strong><?php echo htmlspecialchars($task['driver_name']); ?></strong>
                                                <?php if ($task['driver_phone']): ?>
                                                    <br><small><?php echo htmlspecialchars($task['driver_phone']); ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Atanmadı</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($task['description']): ?>
                                                <?php echo htmlspecialchars($task['description']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Açıklama yok</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $status_badge = [
                                                'pending' => 'warning',
                                                'in_progress' => 'info', 
                                                'completed' => 'success',
                                                'cancelled' => 'danger'
                                            ];
                                            $status_text = [
                                                'pending' => 'Bekliyor',
                                                'in_progress' => 'Devam Ediyor',
                                                'completed' => 'Tamamlandı',
                                                'cancelled' => 'İptal Edildi'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $status_badge[$task['status']] ?? 'secondary'; ?>">
                                                <?php echo $status_text[$task['status']] ?? $task['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox display-4 text-muted"></i>
                            <p class="text-muted mt-3">Bu tarlada henüz iş kaydı bulunmuyor</p>
                            <p class="text-muted small">Görev sistemi henüz kurulmadı</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tarla Düzenleme Modal -->
<div class="modal fade" id="editFieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tarla Bilgilerini Düzenle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editFieldForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tarla Adı *</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($field['name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Alan (hektar) *</label>
                                <input type="number" name="area_hectare" class="form-control" step="0.01" value="<?php echo $field['area_hectare']; ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">İl *</label>
                                <select name="il" class="form-select" required>
                                    <option value="">İl Seçin</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo htmlspecialchars($city['name']); ?>" <?php echo $field['il'] == $city['name'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($city['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">İlçe *</label>
                                <select name="ilce" class="form-select" required>
                                    <option value="">İlçe Seçin</option>
                                    <?php foreach ($districts as $district): ?>
                                        <option value="<?php echo htmlspecialchars($district['name']); ?>" <?php echo $field['ilce'] == $district['name'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($district['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Mahalle</label>
                                <select name="mahalle" class="form-select">
                                    <option value="">Mahalle Seçin</option>
                                    <?php foreach ($neighborhoods as $neighborhood): ?>
                                        <option value="<?php echo htmlspecialchars($neighborhood['name']); ?>" <?php echo $field['mahalle'] == $neighborhood['name'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($neighborhood['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Ada</label>
                                <input type="text" name="ada" class="form-control" value="<?php echo htmlspecialchars($field['ada'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parsel No</label>
                                <input type="text" name="parsel_no" class="form-control" value="<?php echo htmlspecialchars($field['parsel_no'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Ürün Grubu</label>
                        <select name="product_group_id" class="form-select">
                            <option value="0">Ürün Grubu Seçin</option>
                            <?php foreach ($product_group_list as $group): ?>
                                <option value="<?php echo $group['id']; ?>" <?php echo $field['product_group_id'] == $group['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($group['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($field['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tarla Durumu</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="is_rented" id="edit_owned" value="0" <?php echo !$field['is_rented'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="edit_owned">Kendi Tarlam</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="is_rented" id="edit_rented" value="1" <?php echo $field['is_rented'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="edit_rented">Kiralık Tarla</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 <?php echo !$field['is_rented'] ? 'd-none' : ''; ?>" id="editOwnerSelection">
                        <label class="form-label">Tarla Sahibi</label>
                        <select name="owner_id" class="form-select">
                            <option value="0">Tarla Sahibi Seçin</option>
                            <?php foreach ($owner_list as $owner): ?>
                                <option value="<?php echo $owner['id']; ?>" <?php echo $field['rented_from'] == $owner['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($owner['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="saveFieldBtn">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />

<script>
let fieldMap;

document.addEventListener('DOMContentLoaded', function() {
    // Haritayı başlat
    initFieldMap();
    
    // Tarla durumu değişikliği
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

    // Kaydet butonu
    document.getElementById('saveFieldBtn').addEventListener('click', function() {
        saveFieldChanges();
    });
});

function initFieldMap() {
    // Haritayı oluştur
    fieldMap = L.map('fieldMap');
    
    // Uydu görüntüsü
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri',
        name: 'Uydu Görüntüsü'
    }).addTo(fieldMap);
    
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        name: 'OpenStreetMap'
    });
    
    // Katman kontrolü
    L.control.layers({
        "Uydu Görüntüsü": satelliteLayer,
        "OpenStreetMap": osmLayer
    }).addTo(fieldMap);

    // Tarla koordinatlarını çiz
    <?php if (!empty($coordinates)): ?>
        const coordinates = [
            <?php foreach ($coordinates as $coord): ?>
                [<?php echo $coord['latitude']; ?>, <?php echo $coord['longitude']; ?>],
            <?php endforeach; ?>
        ];
        
        const polygon = L.polygon(coordinates, {
            color: '<?php echo $field['is_rented'] ? 'orange' : (isset($field['product_group_color']) ? $field['product_group_color'] : '#3388ff'); ?>',
            fillColor: '<?php echo $field['is_rented'] ? 'orange' : (isset($field['product_group_color']) ? $field['product_group_color'] : '#3388ff'); ?>',
            fillOpacity: 0.3,
            weight: 2
        }).addTo(fieldMap);
        
        // Popup ekle
        polygon.bindPopup(`
            <strong><?php echo htmlspecialchars($field['name']); ?></strong><br>
            Alan: <?php echo number_format($field['area_hectare'], 2); ?> ha<br>
            Durum: <?php echo $field['is_rented'] ? 'Kiralık' : 'Sahip'; ?>
        `);
        
        // Haritayı tarlaya odakla
        fieldMap.fitBounds(polygon.getBounds());
    <?php else: ?>
        // Koordinat yoksa Türkiye'ye odaklan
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
            // Modal'ı kapat ve sayfayı yenile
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