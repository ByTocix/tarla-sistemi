<?php
// user/add_task.php - DEBUG VERSİYON
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Temel dosyaları include et
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Header'ı include et (session ve auth işlemleri header içinde yapılıyor)
require_once '../includes/header.php';

// Sadece şoförler
if ($_SESSION['role_id'] != 3) {
    die("Bu sayfaya erişim izniniz yok");
}

$user_id = $_SESSION['user_id'];
$field_id = isset($_GET['field_id']) ? intval($_GET['field_id']) : 0;

// Sayfa başlığı
$page_title = "Yeni İş Ekle - Tarla Takip Sistemi";

// Breadcrumb
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php', 'active' => false],
    ['title' => 'İş Listesi', 'url' => 'tasks.php', 'active' => false],
    ['title' => 'Yeni İş Ekle', 'url' => '', 'active' => true]
];

echo "<!-- Debug: Script started -->";
echo "<!-- Debug: User ID: $user_id -->";
echo "<!-- Debug: Field ID from URL: $field_id -->";

// 1. Kullanıcının moderator ID'sini bul
try {
    $stmt = $pdo->prepare("SELECT created_by FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $moderator_id = $user_data['created_by'];
    echo "<!-- Debug: Moderator ID: $moderator_id -->";
    
    // Moderator bilgilerini de al
    $stmt_mod = $pdo->prepare("SELECT id, username, full_name FROM users WHERE id = ?");
    $stmt_mod->execute([$moderator_id]);
    $moderator_info = $stmt_mod->fetch(PDO::FETCH_ASSOC);
    echo "<!-- Debug: Moderator Info: " . ($moderator_info ? $moderator_info['username'] . ' - ' . $moderator_info['full_name'] : 'Not found') . " -->";
    
} catch (Exception $e) {
    die("Kullanıcı bilgileri alınamadı: " . $e->getMessage());
}

// 2. Tarla bilgileri
$field_info = null;
if ($field_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT f.*, fa.name as farm_name, fa.owner_id
            FROM fields f 
            JOIN farms fa ON f.farm_id = fa.id 
            WHERE f.id = ? AND fa.owner_id = ?
        ");
        $stmt->execute([$field_id, $moderator_id]);
        $field_info = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($field_info) {
            echo "<!-- Debug: Field info loaded: " . $field_info['name'] . " - Farm: " . $field_info['farm_name'] . " - Owner ID: " . $field_info['owner_id'] . " -->";
        } else {
            echo "<!-- Debug: Field not found or not authorized -->";
        }
    } catch (Exception $e) {
        echo "<!-- Debug: Field error: " . $e->getMessage() . " -->";
    }
}

// 3. İş tipleri - SADECE MODERATÖRE ÖZEL
$operation_types = [];
try {
    // SADECE moderatörün kendi iş tiplerini getir
    $stmt = $pdo->prepare("
        SELECT id, name, description, estimated_hours, fuel_consumption, created_by
        FROM operation_types 
        WHERE created_by = ?
        ORDER BY name ASC
    ");
    $stmt->execute([$moderator_id]);
    $operation_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<!-- Debug: Operation types count: " . count($operation_types) . " -->";
} catch (Exception $e) {
    echo "<!-- Debug: Operation types error: " . $e->getMessage() . " -->";
}

// 4. Tüm tarlaları önizleme için al - DEBUG EKLENDİ
$all_fields = [];
try {
    echo "<!-- Debug: Starting fields query with moderator_id: $moderator_id -->";
    
    // Önce çiftlikleri kontrol et
    $stmt_farms = $pdo->prepare("SELECT id, name, owner_id FROM farms WHERE owner_id = ?");
    $stmt_farms->execute([$moderator_id]);
    $farms = $stmt_farms->fetchAll(PDO::FETCH_ASSOC);
    echo "<!-- Debug: Farms count for moderator: " . count($farms) . " -->";
    foreach ($farms as $farm) {
        echo "<!-- Debug: Farm - ID: " . $farm['id'] . ", Name: " . $farm['name'] . ", Owner: " . $farm['owner_id'] . " -->";
    }
    
    // Tarlaları getir
    $stmt = $pdo->prepare("
        SELECT f.id, f.name, f.area_hectare as area, f.crop_type, f.location, fa.name as farm_name, fa.id as farm_id
        FROM fields f 
        JOIN farms fa ON f.farm_id = fa.id 
        WHERE fa.owner_id = ? AND f.is_active = 1
        ORDER BY f.name ASC
    ");
    $stmt->execute([$moderator_id]);
    $all_fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<!-- Debug: All fields count: " . count($all_fields) . " -->";
    
    foreach ($all_fields as $field) {
        echo "<!-- Debug: Field - ID: " . $field['id'] . ", Name: " . $field['name'] . ", Farm: " . $field['farm_name'] . " -->";
    }
    
} catch (Exception $e) {
    echo "<!-- Debug: All fields error: " . $e->getMessage() . " -->";
}

// 5. Alternatif sorgu - direkt fields tablosundan created_by ile
$alternative_fields = [];
try {
    echo "<!-- Debug: Trying alternative query with created_by -->";
    $stmt_alt = $pdo->prepare("
        SELECT id, name, area_hectare as area, crop_type, location, farm_id
        FROM fields 
        WHERE created_by = ? AND is_active = 1
        ORDER BY name ASC
    ");
    $stmt_alt->execute([$moderator_id]);
    $alternative_fields = $stmt_alt->fetchAll(PDO::FETCH_ASSOC);
    echo "<!-- Debug: Alternative fields count: " . count($alternative_fields) . " -->";
    
    foreach ($alternative_fields as $field) {
        echo "<!-- Debug: Alt Field - ID: " . $field['id'] . ", Name: " . $field['name'] . ", Farm ID: " . $field['farm_id'] . " -->";
    }
    
} catch (Exception $e) {
    echo "<!-- Debug: Alternative fields error: " . $e->getMessage() . " -->";
}

// Hangi tarlaları kullanacağımızı belirle
$fields_to_use = !empty($all_fields) ? $all_fields : $alternative_fields;

// 6. Form işleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    echo "<!-- Debug: Form submitted -->";
    
    $operation_type_id = intval($_POST['operation_type_id']);
    $task_field_id = intval($_POST['field_id']);
    $notes = trim($_POST['notes'] ?? '');
    
    // Basit validasyon
    if ($operation_type_id > 0 && $task_field_id > 0) {
        try {
            // Seçilen iş tipinin moderator'a ait olup olmadığını kontrol et
            $stmt = $pdo->prepare("
                SELECT id FROM operation_types 
                WHERE id = ? AND created_by = ?
            ");
            $stmt->execute([$operation_type_id, $moderator_id]);
            $valid_operation = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$valid_operation) {
                $error = "Geçersiz iş tipi seçildi";
            } else {
                // İşi ekle
                $stmt = $pdo->prepare("
                    INSERT INTO tasks 
                    (field_id, driver_id, operation_type_id, scheduled_date, notes, status, created_by, created_at)
                    VALUES (?, ?, ?, CURDATE(), ?, 'pending', ?, NOW())
                ");
                
                $result = $stmt->execute([
                    $task_field_id,
                    $user_id,
                    $operation_type_id,
                    $notes,
                    $user_id
                ]);
                
                if ($result) {
                    $new_task_id = $pdo->lastInsertId();
                    echo "<!-- Debug: Task added successfully, ID: $new_task_id -->";
                    
                    // Başarıyla yönlendir
                    header("Location: tasks.php?success=1&message=İş başarıyla eklendi");
                    exit;
                }
            }
        } catch (Exception $e) {
            $error = "Veritabanı hatası: " . $e->getMessage();
            echo "<!-- Debug: DB Error: " . $e->getMessage() . " -->";
        }
    } else {
        $error = "Lütfen tüm alanları doldurun";
    }
}
?>

<div class="container-fluid py-4">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sol Taraf - Form -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-plus-circle me-2"></i>Yeni İş Ekle
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($field_info): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Haritadan seçildi:</strong> <?php echo htmlspecialchars($field_info['name']); ?>
                        <?php if ($field_info['farm_name']): ?>
                            - <?php echo htmlspecialchars($field_info['farm_name']); ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" id="taskForm">
                        <!-- Tarla Seçimi -->
                        <div class="mb-3">
                            <label for="field_id" class="form-label">
                                <i class="bi bi-map me-1"></i>Tarla Seçimi
                            </label>
                            <?php if ($field_id > 0 && $field_info): ?>
                                <input type="hidden" name="field_id" id="field_id" value="<?php echo $field_id; ?>">
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($field_info['name']); ?> (<?php echo htmlspecialchars($field_info['farm_name']); ?>)" disabled>
                                <div class="form-text">Tarla haritadan seçildi</div>
                            <?php else: ?>
                                <select name="field_id" id="field_select" class="form-select" required onchange="updateFieldPreview()">
                                    <option value="">Tarla seçin...</option>
                                    <?php if (!empty($fields_to_use)): ?>
                                        <?php foreach ($fields_to_use as $field): ?>
                                            <?php 
                                            // Çiftlik adını al
                                            $farm_name = '';
                                            if (isset($field['farm_name'])) {
                                                $farm_name = $field['farm_name'];
                                            } else {
                                                try {
                                                    $stmt_farm = $pdo->prepare("SELECT name FROM farms WHERE id = ?");
                                                    $stmt_farm->execute([$field['farm_id']]);
                                                    $farm_data = $stmt_farm->fetch(PDO::FETCH_ASSOC);
                                                    $farm_name = $farm_data ? $farm_data['name'] : 'Bilinmeyen Çiftlik';
                                                } catch (Exception $e) {
                                                    $farm_name = 'Bilinmeyen Çiftlik';
                                                }
                                            }
                                            ?>
                                            <option value="<?php echo $field['id']; ?>" 
                                                    data-area="<?php echo htmlspecialchars($field['area'] ?? ''); ?>"
                                                    data-crop="<?php echo htmlspecialchars($field['crop_type'] ?? ''); ?>"
                                                    data-location="<?php echo htmlspecialchars($field['location'] ?? ''); ?>"
                                                    data-farm="<?php echo htmlspecialchars($farm_name); ?>">
                                                <?php echo htmlspecialchars($field['name']); ?> (<?php echo htmlspecialchars($farm_name); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">Tarla bulunamadı</option>
                                    <?php endif; ?>
                                </select>
                                <div class="form-text">
                                    <?php if (empty($fields_to_use)): ?>
                                        <span class="text-danger">Moderatörünüzün henüz tarla eklemesi yok</span>
                                    <?php else: ?>
                                        Tarla seçildiğinde sağ tarafta önizlemesi görünecektir
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- İş Tipi -->
                        <div class="mb-3">
                            <label for="operation_type" class="form-label">
                                <i class="bi bi-gear me-1"></i>İş Tipi
                            </label>
                            <?php if (empty($operation_types)): ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    <strong>Henüz iş tipi tanımlanmamış!</strong><br>
                                    <small>Moderatörünüzün iş tipi eklemesini bekleyin veya moderatörünüzle iletişime geçin.</small>
                                </div>
                            <?php else: ?>
                                <select name="operation_type_id" id="operation_type" class="form-select" required onchange="showOperationInfo()">
                                    <option value="">İş tipi seçin...</option>
                                    <?php foreach ($operation_types as $type): ?>
                                        <?php 
                                        $description = isset($type['description']) ? $type['description'] : '';
                                        $hours = isset($type['estimated_hours']) ? $type['estimated_hours'] : '';
                                        $fuel = isset($type['fuel_consumption']) ? $type['fuel_consumption'] : '';
                                        ?>
                                        <option value="<?php echo $type['id']; ?>" 
                                                data-description="<?php echo htmlspecialchars($description); ?>"
                                                data-hours="<?php echo htmlspecialchars($hours); ?>"
                                                data-fuel="<?php echo htmlspecialchars($fuel); ?>">
                                            <?php echo htmlspecialchars($type['name']); ?> (Özel)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <!-- İş tipi detayları -->
                                <div id="operation_info" class="mt-2 p-3 border rounded" style="display: none; background: #f8f9fa;">
                                    <h6 class="mb-3"><i class="bi bi-info-circle me-1"></i>İş Tipi Detayları</h6>
                                    <div id="operation_description" class="mb-2"></div>
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Tahmini Süre:</small>
                                            <div id="operation_hours" class="fw-bold">-</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Yakıt Tüketimi:</small>
                                            <div id="operation_fuel" class="fw-bold">-</div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Notlar -->
                        <div class="mb-4">
                            <label for="notes" class="form-label">
                                <i class="bi bi-pencil me-1"></i>Notlar
                            </label>
                            <textarea name="notes" id="notes" class="form-control" rows="4" placeholder="İş ile ilgili notlarınızı buraya yazın..."></textarea>
                        </div>

                        <!-- Butonlar -->
                        <div class="d-flex gap-2">
                            <a href="tasks.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-1"></i>İş Listesine Dön
                            </a>
                            <?php if (!empty($operation_types) && !empty($fields_to_use)): ?>
                                <button type="submit" name="add_task" class="btn btn-success">
                                    <i class="bi bi-check-circle me-1"></i>İşi Ekle
                                </button>
                            <?php else: ?>
                                <button type="button" disabled class="btn btn-secondary">
                                    <i class="bi bi-x-circle me-1"></i>
                                    <?php echo empty($operation_types) ? 'İş Tipi Yok' : 'Tarla Yok'; ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sağ Taraf - Tarla Önizleme -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-eye me-2"></i>Tarla Önizleme
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Varsayılan mesaj -->
                    <div id="field_preview_default" class="text-center text-muted" style="<?php echo ($field_id > 0 && $field_info) ? 'display: none;' : ''; ?>">
                        <i class="bi bi-map display-4 mb-3"></i>
                        <p>Lütfen sol taraftan bir tarla seçin</p>
                        <?php if (empty($fields_to_use)): ?>
                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <small>Moderatörünüzün henüz tarla eklemesi bulunmamaktadır.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Dropdown'dan seçilen tarla için -->
                    <div id="field_preview_selected" style="display: none;">
                        <div class="text-center mb-4">
                            <h4 id="preview_name" class="text-success mb-2"></h4>
                            <span id="preview_farm" class="badge bg-secondary"></span>
                        </div>
                        
                        <div class="row">
                            <div class="col-6 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center py-3">
                                        <i class="bi bi-rulers text-primary fs-4"></i>
                                        <div class="mt-2">
                                            <small class="text-muted">Alan</small>
                                            <div id="preview_area" class="fw-bold fs-5">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center py-3">
                                        <i class="bi bi-tree text-success fs-4"></i>
                                        <div class="mt-2">
                                            <small class="text-muted">Ürün Tipi</small>
                                            <div id="preview_crop" class="fw-bold fs-5">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-muted">Konum:</label>
                            <div id="preview_location" class="fw-bold">-</div>
                        </div>
                        
                        <div class="alert alert-warning mt-3">
                            <i class="bi bi-question-circle me-2"></i>
                            <small>Seçtiğiniz tarla doğru mu? Lütfen kontrol edin.</small>
                        </div>
                    </div>

                    <!-- Haritadan seçilen tarla için özel önizleme -->
                    <div id="field_preview_from_map" style="<?php echo ($field_id > 0 && $field_info) ? '' : 'display: none;'; ?>">
                        <?php if ($field_id > 0 && $field_info): ?>
                            <div class="text-center mb-4">
                                <h4 class="text-success mb-2"><?php echo htmlspecialchars($field_info['name']); ?></h4>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($field_info['farm_name']); ?></span>
                            </div>
                            
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center py-3">
                                            <i class="bi bi-rulers text-primary fs-4"></i>
                                            <div class="mt-2">
                                                <small class="text-muted">Alan</small>
                                                <div class="fw-bold fs-5">
                                                    <?php echo $field_info['area_hectare'] ? htmlspecialchars($field_info['area_hectare']) . ' hektar' : 'Belirtilmemiş'; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 mb-3">
                                    <div class="card bg-light">
                                        <div class="card-body text-center py-3">
                                            <i class="bi bi-tree text-success fs-4"></i>
                                            <div class="mt-2">
                                                <small class="text-muted">Ürün Tipi</small>
                                                <div class="fw-bold fs-5">
                                                    <?php echo $field_info['crop_type'] ? htmlspecialchars($field_info['crop_type']) : 'Belirtilmemiş'; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label text-muted">Konum:</label>
                                <div class="fw-bold">
                                    <?php echo $field_info['location'] ? htmlspecialchars($field_info['location']) : 'Belirtilmemiş'; ?>
                                </div>
                            </div>

                            <!-- KML dosyası varsa göster -->
                            <?php if ($field_info['kml_path']): ?>
                            <div class="mb-3">
                                <label class="form-label text-muted">KML Dosyası:</label>
                                <div class="fw-bold">
                                    <i class="bi bi-file-earmark-text me-1"></i>
                                    <small>Yüklü</small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-success mt-3">
                                <i class="bi bi-check-circle me-2"></i>
                                <small>Bu tarla haritadan seçildi. İşleme devam edebilirsiniz.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Tarla önizleme güncelleme
function updateFieldPreview() {
    const select = document.getElementById('field_select');
    const previewDefault = document.getElementById('field_preview_default');
    const previewSelected = document.getElementById('field_preview_selected');
    const previewFromMap = document.getElementById('field_preview_from_map');
    const selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.value === '') {
        previewDefault.style.display = 'block';
        previewSelected.style.display = 'none';
        previewFromMap.style.display = 'none';
        return;
    }
    
    // Tarla bilgilerini al
    const area = selectedOption.getAttribute('data-area');
    const crop = selectedOption.getAttribute('data-crop');
    const location = selectedOption.getAttribute('data-location');
    const farm = selectedOption.getAttribute('data-farm');
    
    // Bilgileri güncelle
    document.getElementById('preview_name').textContent = selectedOption.text.split(' (')[0];
    document.getElementById('preview_farm').textContent = farm;
    document.getElementById('preview_area').textContent = area ? area + ' hektar' : 'Belirtilmemiş';
    document.getElementById('preview_crop').textContent = crop || 'Belirtilmemiş';
    document.getElementById('preview_location').textContent = location || 'Belirtilmemiş';
    
    // Görünümü değiştir
    previewDefault.style.display = 'none';
    previewSelected.style.display = 'block';
    previewFromMap.style.display = 'none';
}

// İş tipi bilgilerini göster
function showOperationInfo() {
    const select = document.getElementById('operation_type');
    const infoDiv = document.getElementById('operation_info');
    const descriptionDiv = document.getElementById('operation_description');
    const hoursSpan = document.getElementById('operation_hours');
    const fuelSpan = document.getElementById('operation_fuel');
    
    const selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.value === '') {
        infoDiv.style.display = 'none';
        return;
    }
    
    const description = selectedOption.getAttribute('data-description');
    const hours = selectedOption.getAttribute('data-hours');
    const fuel = selectedOption.getAttribute('data-fuel');
    
    // Açıklama
    if (description && description !== '') {
        descriptionDiv.innerHTML = '<strong>Açıklama:</strong> ' + description;
    } else {
        descriptionDiv.innerHTML = '<strong>Açıklama:</strong> Belirtilmemiş';
    }
    
    // Tahmini süre
    if (hours && hours !== 'null' && hours !== '') {
        hoursSpan.textContent = hours + ' saat';
    } else {
        hoursSpan.textContent = '-';
    }
    
    // Yakıt tüketimi
    if (fuel && fuel !== 'null' && fuel !== '') {
        fuelSpan.textContent = fuel + ' L';
    } else {
        fuelSpan.textContent = '-';
    }
    
    infoDiv.style.display = 'block';
}

// Sayfa yüklendiğinde
document.addEventListener('DOMContentLoaded', function() {
    // Eğer URL'den field_id gelmişse haritadan seçilmiş demektir
    const urlParams = new URLSearchParams(window.location.search);
    const fieldId = urlParams.get('field_id');
    
    console.log('URL Field ID:', fieldId);
    
    if (fieldId) {
        // Haritadan seçilmişse, önizlemeyi göster
        const previewDefault = document.getElementById('field_preview_default');
        const previewSelected = document.getElementById('field_preview_selected');
        const previewFromMap = document.getElementById('field_preview_from_map');
        
        if (previewDefault) previewDefault.style.display = 'none';
        if (previewSelected) previewSelected.style.display = 'none';
        if (previewFromMap) previewFromMap.style.display = 'block';
    }
    
    // İş tipi seçiliyse bilgileri göster
    const operationSelect = document.getElementById('operation_type');
    if (operationSelect && operationSelect.value !== '') {
        showOperationInfo();
    }
});

// Form validasyonu
document.getElementById('taskForm')?.addEventListener('submit', function(e) {
    const fieldId = this.querySelector('[name="field_id"]').value;
    const operationType = this.querySelector('[name="operation_type_id"]')?.value;
    
    if (!fieldId || !operationType) {
        e.preventDefault();
        alert('Lütfen tüm alanları doldurun');
        return false;
    }
});
</script>

<?php
// Footer include
require_once '../includes/footer.php';
?>