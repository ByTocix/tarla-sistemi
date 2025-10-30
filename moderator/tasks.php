<?php
// moderator/tasks.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Önce tasks tablosuna sadece priority ve description kolonlarını ekleyelim
try {
    // Priority kolonunu ekle (eğer yoksa)
    $pdo->exec("ALTER TABLE tasks ADD COLUMN IF NOT EXISTS priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium'");
    
    // Description kolonunu ekle (eğer yoksa)
    $pdo->exec("ALTER TABLE tasks ADD COLUMN IF NOT EXISTS description TEXT");
} catch (PDOException $e) {
    error_log("Table alter error: " . $e->getMessage());
}

// AJAX istekleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Yeni görev ekleme
    if ($_POST['add_task'] ?? false) {
        $field_id = intval($_POST['field_id']);
        $task_type = sanitize_input($_POST['task_type']);
        $description = sanitize_input($_POST['description'] ?? '');
        $planned_date = sanitize_input($_POST['planned_date'] ?? '');
        $assigned_driver_id = intval($_POST['assigned_driver_id'] ?? 0);
        $priority = sanitize_input($_POST['priority'] ?? 'medium');
        $estimated_duration = intval($_POST['estimated_duration'] ?? 0);
        $required_equipment = sanitize_input($_POST['required_equipment'] ?? '');
        
        // Field kontrolü - kullanıcının kendi tarlası mı?
        $field_check = $pdo->prepare("SELECT id FROM fields WHERE id = ? AND created_by = ?");
        $field_check->execute([$field_id, $user_id]);
        if (!$field_check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz tarla seçimi!']);
            exit;
        }
        
        try {
            // Operation type ID'sini al veya oluştur
            $op_type_stmt = $pdo->prepare("SELECT id FROM operation_types WHERE name = ?");
            $op_type_stmt->execute([$task_type]);
            $op_type = $op_type_stmt->fetch();
            
            if (!$op_type) {
                // Yeni operation type oluştur
                $op_type_stmt = $pdo->prepare("INSERT INTO operation_types (name, description) VALUES (?, ?)");
                $op_type_stmt->execute([$task_type, $task_type . ' işlemi']);
                $operation_type_id = $pdo->lastInsertId();
            } else {
                $operation_type_id = $op_type['id'];
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO tasks 
                (field_id, driver_id, operation_type_id, scheduled_date, estimated_hours, machine_used, 
                 status, notes, priority, description, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([
                $field_id, 
                $assigned_driver_id, 
                $operation_type_id,
                $planned_date, 
                $estimated_duration,
                $required_equipment,
                $description,
                $priority,
                $description,
                $user_id
            ])) {
                $task_id = $pdo->lastInsertId();
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Görev başarıyla eklendi!',
                    'task_id' => $task_id
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Görev eklenemedi!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Görev durumu güncelleme
    if ($_POST['update_task_status'] ?? false) {
        $task_id = intval($_POST['task_id']);
        $status = sanitize_input($_POST['status']);
        $completion_notes = sanitize_input($_POST['completion_notes'] ?? '');
        
        // Görev kontrolü - kullanıcının kendi görevi mi?
        $task_check = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND created_by = ?");
        $task_check->execute([$task_id, $user_id]);
        if (!$task_check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz görev!']);
            exit;
        }
        
        try {
            $completed_date = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
            $performed_at = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
            
            $stmt = $pdo->prepare("
                UPDATE tasks 
                SET status = ?, notes = ?, completed_date = ?, performed_at = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$status, $completion_notes, $completed_date, $performed_at, $task_id])) {
                echo json_encode(['success' => true, 'message' => 'Görev durumu güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Görev düzenleme
    if ($_POST['edit_task'] ?? false) {
        $task_id = intval($_POST['task_id']);
        $task_type = sanitize_input($_POST['task_type']);
        $description = sanitize_input($_POST['description'] ?? '');
        $planned_date = sanitize_input($_POST['planned_date'] ?? '');
        $assigned_driver_id = intval($_POST['assigned_driver_id'] ?? 0);
        $priority = sanitize_input($_POST['priority'] ?? 'medium');
        $estimated_duration = intval($_POST['estimated_duration'] ?? 0);
        $required_equipment = sanitize_input($_POST['required_equipment'] ?? '');
        
        // Görev kontrolü - kullanıcının kendi görevi mi?
        $task_check = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND created_by = ?");
        $task_check->execute([$task_id, $user_id]);
        if (!$task_check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz görev!']);
            exit;
        }
        
        try {
            // Operation type ID'sini al veya oluştur
            $op_type_stmt = $pdo->prepare("SELECT id FROM operation_types WHERE name = ?");
            $op_type_stmt->execute([$task_type]);
            $op_type = $op_type_stmt->fetch();
            
            if (!$op_type) {
                // Yeni operation type oluştur
                $op_type_stmt = $pdo->prepare("INSERT INTO operation_types (name, description) VALUES (?, ?)");
                $op_type_stmt->execute([$task_type, $task_type . ' işlemi']);
                $operation_type_id = $pdo->lastInsertId();
            } else {
                $operation_type_id = $op_type['id'];
            }
            
            $stmt = $pdo->prepare("
                UPDATE tasks 
                SET operation_type_id = ?, notes = ?, scheduled_date = ?, driver_id = ?,
                    priority = ?, estimated_hours = ?, machine_used = ?, description = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            if ($stmt->execute([
                $operation_type_id, 
                $description, 
                $planned_date, 
                $assigned_driver_id,
                $priority, 
                $estimated_duration, 
                $required_equipment,
                $description,
                $task_id
            ])) {
                echo json_encode(['success' => true, 'message' => 'Görev başarıyla güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Görev silme
    if ($_POST['delete_task'] ?? false) {
        $task_id = intval($_POST['task_id']);
        
        // Görev kontrolü - kullanıcının kendi görevi mi?
        $task_check = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND created_by = ?");
        $task_check->execute([$task_id, $user_id]);
        if (!$task_check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz görev!']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            if ($stmt->execute([$task_id])) {
                echo json_encode(['success' => true, 'message' => 'Görev başarıyla silindi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Görev silinemedi!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

require_once '../includes/header.php';
$page_title = "Görev Yönetimi";

// Görev listesi - mevcut kolonlara göre uyarlanmış
$sql = "
    SELECT 
        t.*,
        f.name as field_name,
        f.area_hectare,
        CONCAT_WS(', ', NULLIF(f.il, ''), NULLIF(f.ilce, '')) as field_location,
        u.full_name as driver_name,
        u.phone as driver_phone,
        ot.name as operation_type_name,
        CASE 
            WHEN t.scheduled_date IS NOT NULL THEN DATEDIFF(t.scheduled_date, CURDATE())
            ELSE NULL 
        END as days_until,
        CASE 
            WHEN t.status = 'completed' THEN 'success'
            WHEN t.status = 'in_progress' THEN 'warning'
            WHEN t.status = 'pending' AND t.scheduled_date IS NOT NULL AND DATEDIFF(t.scheduled_date, CURDATE()) < 0 THEN 'danger'
            WHEN t.status = 'pending' AND t.scheduled_date IS NOT NULL AND DATEDIFF(t.scheduled_date, CURDATE()) <= 2 THEN 'warning'
            ELSE 'info'
        END as status_badge
    FROM tasks t
    LEFT JOIN fields f ON t.field_id = f.id
    LEFT JOIN users u ON t.driver_id = u.id
    LEFT JOIN operation_types ot ON t.operation_type_id = ot.id
    WHERE t.created_by = ?
    ORDER BY 
        CASE 
            WHEN t.status = 'pending' AND t.scheduled_date IS NOT NULL AND DATEDIFF(t.scheduled_date, CURDATE()) < 0 THEN 1
            WHEN t.status = 'pending' AND t.scheduled_date IS NOT NULL AND DATEDIFF(t.scheduled_date, CURDATE()) <= 2 THEN 2
            WHEN t.status = 'in_progress' THEN 3
            ELSE 4
        END,
        t.priority DESC,
        t.scheduled_date ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll();

// İstatistikler
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks,
        SUM(CASE WHEN status = 'pending' AND scheduled_date < CURDATE() THEN 1 ELSE 0 END) as overdue_tasks
    FROM tasks 
    WHERE created_by = ?
");
$stats->execute([$user_id]);
$task_stats = $stats->fetch();

// Kullanıcının tarlaları
$fields = $pdo->prepare("
    SELECT id, name, area_hectare, 
           CONCAT_WS(', ', NULLIF(il, ''), NULLIF(ilce, '')) as location 
    FROM fields 
    WHERE created_by = ? AND is_active = 1
    ORDER BY name
");
$fields->execute([$user_id]);
$user_fields = $fields->fetchAll();

// Şoförler (driver'lar)
$drivers = $pdo->prepare("
    SELECT u.id, u.full_name, u.phone, u.email 
    FROM users u
    WHERE u.role_id = 3 AND u.is_active = 1
    ORDER BY u.full_name
");
$drivers->execute();
$driver_list = $drivers->fetchAll();

// Eğer şoför yoksa, kullanıcının kendi şoförlerini getir
if (empty($driver_list)) {
    $drivers = $pdo->prepare("
        SELECT u.id, u.full_name, u.phone, u.email 
        FROM users u
        WHERE u.is_active = 1 AND u.id != ?
        ORDER BY u.full_name
    ");
    $drivers->execute([$user_id]);
    $driver_list = $drivers->fetchAll();
}

// Görev tipleri
$task_types = [
    'sulama' => 'Sulama',
    'gübreleme' => 'Gübreleme',
    'ilaçlama' => 'İlaçlama',
    'hasat' => 'Hasat',
    'ekim' => 'Ekim',
    'toprak_hazırlığı' => 'Toprak Hazırlığı',
    'bakım' => 'Bakım',
    'temizlik' => 'Temizlik',
    'onarım' => 'Onarım',
    'diğer' => 'Diğer'
];

// Öncelik seviyeleri
$priorities = [
    'low' => 'Düşük',
    'medium' => 'Orta', 
    'high' => 'Yüksek',
    'urgent' => 'Acil'
];

// Operation types tablosunu kontrol et ve gerekli verileri ekle
$existing_op_types = $pdo->query("SELECT name FROM operation_types")->fetchAll(PDO::FETCH_COLUMN);
foreach ($task_types as $type => $name) {
    if (!in_array($type, $existing_op_types)) {
        $pdo->prepare("INSERT INTO operation_types (name, description) VALUES (?, ?)")
            ->execute([$type, $name . ' işlemi']);
    }
}
?>

<div class="container">
    <h1>📋 Görev Yönetimi</h1>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center p-3">
                    <h4 class="mb-0"><?php echo $task_stats['total_tasks']; ?></h4>
                    <small>Toplam Görev</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center p-3">
                    <h4 class="mb-0"><?php echo $task_stats['completed_tasks']; ?></h4>
                    <small>Tamamlanan</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center p-3">
                    <h4 class="mb-0"><?php echo $task_stats['in_progress_tasks']; ?></h4>
                    <small>Devam Eden</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center p-3">
                    <h4 class="mb-0"><?php echo $task_stats['pending_tasks']; ?></h4>
                    <small>Bekleyen</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center p-3">
                    <h4 class="mb-0"><?php echo $task_stats['overdue_tasks']; ?></h4>
                    <small>Geciken</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center p-3">
                    <h4 class="mb-0"><?php echo count($user_fields); ?></h4>
                    <small>Toplam Tarla</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtreleme ve Ekleme Butonları -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <select class="form-select" id="statusFilter">
                        <option value="">Tüm Durumlar</option>
                        <option value="pending">Bekleyen</option>
                        <option value="in_progress">Devam Eden</option>
                        <option value="completed">Tamamlanan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="priorityFilter">
                        <option value="">Tüm Öncelikler</option>
                        <option value="urgent">Acil</option>
                        <option value="high">Yüksek</option>
                        <option value="medium">Orta</option>
                        <option value="low">Düşük</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="fieldFilter">
                        <option value="">Tüm Tarlalar</option>
                        <?php foreach ($user_fields as $field): ?>
                            <option value="<?php echo $field['id']; ?>"><?php echo htmlspecialchars($field['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                        <i class="bi bi-plus-lg"></i> Yeni Görev Ekle
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="alertContainer"></div>

    <!-- Görev Listesi -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Görev Listesi</h5>
            <span class="badge bg-primary"><?php echo count($tasks); ?> görev</span>
        </div>
        <div class="card-body">
            <?php if (empty($tasks)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-clipboard-check display-1 text-muted"></i>
                    <p class="text-muted mt-3">Henüz görev eklenmemiş</p>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                        <i class="bi bi-plus-circle"></i> İlk Görevi Ekle
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="tasksTable">
                        <thead>
                            <tr>
                                <th>Görev Bilgileri</th>
                                <th>Tarla & Konum</th>
                                <th>Planlanan Tarih</th>
                                <th>Atanan Şoför</th>
                                <th>Öncelik</th>
                                <th>Durum</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                            <tr class="task-row" 
                                data-status="<?php echo $task['status']; ?>"
                                data-priority="<?php echo $task['priority']; ?>"
                                data-field="<?php echo $task['field_id']; ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($task['operation_type_name'] ?? $task_types[$task['operation_type_name']] ?? $task['operation_type_name']); ?></strong>
                                    <?php if ($task['description']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($task['description']); ?></small>
                                    <?php elseif ($task['notes']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($task['notes']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($task['estimated_hours']): ?>
                                        <br><small><i class="bi bi-clock"></i> <?php echo $task['estimated_hours']; ?> saat</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($task['field_name']); ?></strong>
                                    <?php if ($task['field_location']): ?>
                                        <br><small class="text-muted"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($task['field_location']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($task['area_hectare']): ?>
                                        <br><small class="badge bg-info"><?php echo number_format($task['area_hectare'], 2); ?> ha</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($task['scheduled_date']): ?>
                                        <strong><?php echo date('d.m.Y', strtotime($task['scheduled_date'])); ?></strong>
                                        <?php if ($task['status'] === 'pending' && $task['days_until'] !== null): ?>
                                            <br>
                                            <?php if ($task['days_until'] < 0): ?>
                                                <small class="text-danger">
                                                    <i class="bi bi-exclamation-triangle"></i> 
                                                    <?php echo abs($task['days_until']); ?> gün geçmiş
                                                </small>
                                            <?php elseif ($task['days_until'] == 0): ?>
                                                <small class="text-warning">
                                                    <i class="bi bi-clock"></i> Bugün
                                                </small>
                                            <?php elseif ($task['days_until'] <= 2): ?>
                                                <small class="text-warning">
                                                    <i class="bi bi-clock"></i> 
                                                    <?php echo $task['days_until']; ?> gün kaldı
                                                </small>
                                            <?php else: ?>
                                                <small class="text-success">
                                                    <i class="bi bi-clock"></i> 
                                                    <?php echo $task['days_until']; ?> gün kaldı
                                                </small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Planlanmadı</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($task['driver_name']): ?>
                                        <strong><?php echo htmlspecialchars($task['driver_name']); ?></strong>
                                        <?php if ($task['driver_phone']): ?>
                                            <br><small class="text-muted"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($task['driver_phone']); ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Atanmadı</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $priority_badges = [
                                        'urgent' => 'danger',
                                        'high' => 'warning',
                                        'medium' => 'info',
                                        'low' => 'secondary'
                                    ];
                                    $priority_text = [
                                        'urgent' => 'Acil',
                                        'high' => 'Yüksek',
                                        'medium' => 'Orta',
                                        'low' => 'Düşük'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $priority_badges[$task['priority']] ?? 'secondary'; ?>">
                                        <?php echo $priority_text[$task['priority']] ?? ($task['priority'] ?: 'Orta'); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $task['status_badge']; ?>" id="statusBadge-<?php echo $task['id']; ?>">
                                        <?php 
                                        $status_text = [
                                            'pending' => 'Bekliyor',
                                            'in_progress' => 'Devam Ediyor',
                                            'completed' => 'Tamamlandı',
                                            'approved' => 'Onaylandı',
                                            'rejected' => 'Reddedildi'
                                        ];
                                        echo $status_text[$task['status']] ?? $task['status'];
                                        ?>
                                    </span>
                                    <?php if ($task['completed_date']): ?>
                                        <br><small class="text-muted"><?php echo date('d.m.Y', strtotime($task['completed_date'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary update-status-btn" 
                                                data-taskid="<?php echo $task['id']; ?>"
                                                data-currentstatus="<?php echo $task['status']; ?>">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                        <?php if ($task['status'] !== 'completed'): ?>
                                            <button class="btn btn-outline-info edit-task-btn" 
                                                    data-taskid="<?php echo $task['id']; ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-outline-danger delete-task-btn" 
                                                data-taskid="<?php echo $task['id']; ?>"
                                                data-taskname="<?php echo htmlspecialchars($task['operation_type_name'] ?? 'Görev'); ?>">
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

<!-- Yeni Görev Ekleme Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Görev Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addTaskForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Görev Tipi *</label>
                                <select name="task_type" class="form-select" required>
                                    <option value="">Seçiniz</option>
                                    <?php foreach ($task_types as $value => $label): ?>
                                        <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tarla *</label>
                                <select name="field_id" class="form-select" required>
                                    <option value="">Seçiniz</option>
                                    <?php foreach ($user_fields as $field): ?>
                                        <option value="<?php echo $field['id']; ?>">
                                            <?php echo htmlspecialchars($field['name']); ?> (<?php echo number_format($field['area_hectare'], 2); ?> ha)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Görev detaylarını yazın..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Planlanan Tarih</label>
                                <input type="date" name="planned_date" class="form-control" min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tahmini Süre (saat)</label>
                                <input type="number" name="estimated_duration" class="form-control" min="1" max="24" placeholder="Örn: 4">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Atanan Şoför</label>
                                <select name="assigned_driver_id" class="form-select">
                                    <option value="">Şoför Seçin</option>
                                    <?php foreach ($driver_list as $driver): ?>
                                        <option value="<?php echo $driver['id']; ?>">
                                            <?php echo htmlspecialchars($driver['full_name']); ?>
                                            <?php if ($driver['phone']): ?> - <?php echo htmlspecialchars($driver['phone']); ?><?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Öncelik</label>
                                <select name="priority" class="form-select">
                                    <?php foreach ($priorities as $value => $label): ?>
                                        <option value="<?php echo $value; ?>" <?php echo $value === 'medium' ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Gerekli Ekipman</label>
                        <input type="text" name="required_equipment" class="form-control" placeholder="Örn: Traktör, sulama sistemi...">
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Görevi Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filtreleme
    document.getElementById('statusFilter').addEventListener('change', filterTasks);
    document.getElementById('priorityFilter').addEventListener('change', filterTasks);
    document.getElementById('fieldFilter').addEventListener('change', filterTasks);

    // Form gönderimi
    document.getElementById('addTaskForm').addEventListener('submit', function(e) {
        e.preventDefault();
        addNewTask();
    });

    // Durum güncelleme butonları
    document.querySelectorAll('.update-status-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const taskId = this.getAttribute('data-taskid');
            const currentStatus = this.getAttribute('data-currentstatus');
            updateTaskStatus(taskId, currentStatus);
        });
    });

    // Görev düzenleme butonları
    document.querySelectorAll('.edit-task-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const taskId = this.getAttribute('data-taskid');
            editTask(taskId);
        });
    });

    // Görev silme butonları
    document.querySelectorAll('.delete-task-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const taskId = this.getAttribute('data-taskid');
            const taskName = this.getAttribute('data-taskname');
            deleteTask(taskId, taskName);
        });
    });
});

// Görev filtreleme
function filterTasks() {
    const statusFilter = document.getElementById('statusFilter').value;
    const priorityFilter = document.getElementById('priorityFilter').value;
    const fieldFilter = document.getElementById('fieldFilter').value;

    document.querySelectorAll('.task-row').forEach(row => {
        const status = row.getAttribute('data-status');
        const priority = row.getAttribute('data-priority');
        const field = row.getAttribute('data-field');

        const statusMatch = !statusFilter || status === statusFilter;
        const priorityMatch = !priorityFilter || priority === priorityFilter;
        const fieldMatch = !fieldFilter || field === fieldFilter;

        if (statusMatch && priorityMatch && fieldMatch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Yeni görev ekleme
function addNewTask() {
    const formData = new FormData(document.getElementById('addTaskForm'));
    formData.append('add_task', '1');

    const submitBtn = document.querySelector('#addTaskForm button[type="submit"]');
    const originalText = submitBtn.innerHTML;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Ekleniyor...';

    fetch('tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'danger');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

// Görev durumu güncelleme
function updateTaskStatus(taskId, currentStatus) {
    let newStatus;
    let completionNotes = '';
    
    if (currentStatus === 'pending') {
        newStatus = 'in_progress';
    } else if (currentStatus === 'in_progress') {
        newStatus = 'completed';
        completionNotes = prompt('Tamamlanma notlarını girin:') || '';
    } else {
        newStatus = 'pending';
    }

    const formData = new FormData();
    formData.append('update_task_status', '1');
    formData.append('task_id', taskId);
    formData.append('status', newStatus);
    formData.append('completion_notes', completionNotes);

    fetch('tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
    });
}

// Görev düzenleme
function editTask(taskId) {
    // Basit bir düzenleme modalı göster
    const newDescription = prompt('Yeni açıklamayı girin:');
    if (newDescription === null) return;

    const formData = new FormData();
    formData.append('edit_task', '1');
    formData.append('task_id', taskId);
    formData.append('description', newDescription);

    fetch('tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
    });
}

// Görev silme
function deleteTask(taskId, taskName) {
    if (!confirm(`"${taskName}" görevini silmek istediğinizden emin misiniz?`)) {
        return;
    }

    const formData = new FormData();
    formData.append('delete_task', '1');
    formData.append('task_id', taskId);

    fetch('tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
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
    });
}

// Alert gösterimi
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
        alert.remove();
    }, 5000);
}
</script>

<style>
.task-row:hover {
    background-color: #f8f9fa;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
    background-color: #f8f9fa;
}

.badge {
    font-size: 0.75em;
}
</style>

<?php require_once '../includes/footer.php'; ?>