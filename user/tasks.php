<?php
// user/tasks.php - İŞLERİM SAYFASI
require_once '../includes/config.php';
require_once '../includes/auth.php';

// User yetkisi kontrolü
if ($_SESSION['role_id'] != 3) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "İşlerim";

// Filtreleme parametreleri
$status_filter = $_GET['status'] ?? 'all';
$field_filter = $_GET['field_id'] ?? 'all';
$date_filter = $_GET['date'] ?? '';

// Görevleri getir
$tasks = [];
$fields = [];

try {
    // Kullanıcının erişebileceği tarlaları getir
    $stmt = $pdo->prepare("
        SELECT f.id, f.name, fa.name as farm_name
        FROM fields f
        JOIN farms fa ON f.farm_id = fa.id
        WHERE fa.owner_id = (SELECT created_by FROM users WHERE id = ?)
        AND f.is_active = 1
        ORDER BY fa.name, f.name
    ");
    $stmt->execute([$user_id]);
    $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Görevleri getir
    $tasks_sql = "
        SELECT t.*, 
               f.name as field_name,
               f.area_hectare,
               fa.name as farm_name,
               ot.name as operation_name,
               wt.name as work_type_name
        FROM tasks t
        LEFT JOIN fields f ON t.field_id = f.id
        LEFT JOIN farms fa ON f.farm_id = fa.id
        LEFT JOIN operation_types ot ON t.operation_type_id = ot.id
        LEFT JOIN work_types wt ON t.operation_type_id = wt.id
        WHERE t.driver_id = ?
    ";
    
    $tasks_params = [$user_id];
    
    // Status filtreleme
    if ($status_filter !== 'all') {
        $tasks_sql .= " AND t.status = ?";
        $tasks_params[] = $status_filter;
    }
    
    // Tarla filtreleme
    if ($field_filter !== 'all') {
        $tasks_sql .= " AND t.field_id = ?";
        $tasks_params[] = $field_filter;
    }
    
    // Tarih filtreleme
    if ($date_filter) {
        $tasks_sql .= " AND DATE(t.created_at) = ?";
        $tasks_params[] = $date_filter;
    }
    
    $tasks_sql .= " ORDER BY t.created_at DESC";
    
    $stmt = $pdo->prepare($tasks_sql);
    $stmt->execute($tasks_params);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Tasks error: " . $e->getMessage());
    $error = "Görevler yüklenirken bir hata oluştu";
}

// İstatistikleri hesapla
$stats = [
    'total' => count($tasks),
    'pending' => 0,
    'in_progress' => 0,
    'completed' => 0
];

foreach ($tasks as $task) {
    if ($task['status'] === 'pending') $stats['pending']++;
    if ($task['status'] === 'in_progress') $stats['in_progress']++;
    if ($task['status'] === 'completed') $stats['completed']++;
}

require_once '../includes/header2.php';
?>

<style>
    .task-card {
        border-radius: 12px;
        border: 1px solid #e0e0e0;
        transition: all 0.3s ease;
        margin-bottom: 1rem;
    }
    .task-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-in_progress { background: #cce7ff; color: #004085; }
    .status-completed { background: #d4edda; color: #155724; }
    .stat-card {
        border-radius: 10px;
        transition: transform 0.2s;
    }
    .stat-card:hover {
        transform: translateY(-2px);
    }
    .filter-card {
        border-radius: 12px;
        border: 1px solid #e0e0e0;
    }
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }
    .action-btn {
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
    }
</style>

<div class="p-3">
    
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="mb-0">📋 İşlerim</h5>
            <small class="text-muted">Tüm iş kayıtlarınız</small>
        </div>
        <a href="add_task.php" class="btn btn-success btn-sm">
            <i class="bi bi-plus-circle"></i> Yeni İş Ekle
        </a>
    </div>

    <!-- HATA MESAJI -->
    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- BAŞARI MESAJI -->
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php 
        $success_messages = [
            'task_added' => 'İş başarıyla eklendi!',
            'task_updated' => 'İş başarıyla güncellendi!'
        ];
        echo $success_messages[$_GET['success']] ?? 'İşlem başarılı!';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- İSTATİSTİK KARTLARI -->
    <div class="row g-2 mb-4">
        <div class="col-3">
            <div class="stat-card bg-primary text-white text-center p-2">
                <h6 class="mb-0"><?php echo $stats['total']; ?></h6>
                <small class="opacity-75">Toplam</small>
            </div>
        </div>
        <div class="col-3">
            <div class="stat-card bg-warning text-white text-center p-2">
                <h6 class="mb-0"><?php echo $stats['pending']; ?></h6>
                <small class="opacity-75">Bekleyen</small>
            </div>
        </div>
        <div class="col-3">
            <div class="stat-card bg-info text-white text-center p-2">
                <h6 class="mb-0"><?php echo $stats['in_progress']; ?></h6>
                <small class="opacity-75">Devam Eden</small>
            </div>
        </div>
        <div class="col-3">
            <div class="stat-card bg-success text-white text-center p-2">
                <h6 class="mb-0"><?php echo $stats['completed']; ?></h6>
                <small class="opacity-75">Tamamlanan</small>
            </div>
        </div>
    </div>

    <!-- FİLTRELEME -->
    <div class="filter-card p-3 mb-4">
        <form method="GET" class="row g-2">
            <div class="col-md-4">
                <label class="form-label small">Durum</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tüm Durumlar</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Bekleyen</option>
                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>Devam Eden</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Tamamlanan</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Tarla</label>
                <select class="form-select form-select-sm" name="field_id">
                    <option value="all" <?php echo $field_filter === 'all' ? 'selected' : ''; ?>>Tüm Tarlalar</option>
                    <?php foreach ($fields as $field): ?>
                    <option value="<?php echo $field['id']; ?>" 
                        <?php echo $field_filter == $field['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($field['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Tarih</label>
                <input type="date" class="form-control form-control-sm" name="date" 
                       value="<?php echo htmlspecialchars($date_filter); ?>">
            </div>
            <div class="col-12 mt-2">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-funnel"></i> Filtrele
                    </button>
                    <a href="tasks.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-clockwise"></i> Sıfırla
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- GÖREV LİSTESİ -->
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">İş Listesi</h6>
            <small class="text-muted"><?php echo count($tasks); ?> iş bulundu</small>
        </div>

        <?php if (empty($tasks)): ?>
            <div class="empty-state">
                <i class="bi bi-inbox display-4 text-muted"></i>
                <h6 class="mt-3 text-muted">Henüz iş bulunmuyor</h6>
                <p class="text-muted mb-3">Yeni iş eklemek için aşağıdaki butonu kullanın</p>
                <a href="add_task.php" class="btn btn-success">
                    <i class="bi bi-plus-circle"></i> İlk İşini Ekle
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
            <div class="task-card p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="flex-grow-1">
                        <h6 class="mb-1">
                            <?php 
                            $task_name = $task['operation_name'] ?? $task['work_type_name'] ?? 'İş';
                            echo htmlspecialchars($task_name);
                            ?>
                        </h6>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="status-badge status-<?php echo $task['status']; ?>">
                                <?php 
                                $status_text = [
                                    'pending' => '⏳ Bekliyor',
                                    'in_progress' => '🚀 Devam Ediyor', 
                                    'completed' => '✅ Tamamlandı'
                                ];
                                echo $status_text[$task['status']] ?? $task['status'];
                                ?>
                            </span>
                            <small class="text-muted">
                                <i class="bi bi-geo-alt"></i> 
                                <?php echo htmlspecialchars($task['field_name']); ?>
                            </small>
                            <?php if ($task['farm_name']): ?>
                                <small class="text-muted">
                                    <i class="bi bi-house"></i> 
                                    <?php echo htmlspecialchars($task['farm_name']); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block">
                            <?php echo date('d.m.Y', strtotime($task['created_at'])); ?>
                        </small>
                        <small class="text-muted">
                            <?php echo date('H:i', strtotime($task['created_at'])); ?>
                        </small>
                    </div>
                </div>

                <!-- İŞ DETAYLARI -->
                <div class="row g-2 mt-2">
                    <?php if ($task['scheduled_date']): ?>
                    <div class="col-auto">
                        <small class="text-muted">
                            <i class="bi bi-calendar"></i> 
                            <?php echo date('d.m.Y', strtotime($task['scheduled_date'])); ?>
                        </small>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($task['area_hectare']): ?>
                    <div class="col-auto">
                        <small class="text-muted">
                            <i class="bi bi-rulers"></i> 
                            <?php echo $task['area_hectare']; ?> hektar
                        </small>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($task['estimated_hours']): ?>
                    <div class="col-auto">
                        <small class="text-muted">
                            <i class="bi bi-clock"></i> 
                            <?php echo $task['estimated_hours']; ?> saat
                        </small>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- NOTLAR -->
                <?php if ($task['notes']): ?>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="bi bi-chat-left-text"></i> 
                        <?php echo htmlspecialchars($task['notes']); ?>
                    </small>
                </div>
                <?php endif; ?>

                <!-- AKSİYON BUTONLARI -->
                <div class="d-flex gap-2 mt-3">
                    <?php if ($task['status'] === 'pending'): ?>
                        <button class="btn btn-success btn-sm action-btn start-task-btn" 
                                data-taskid="<?php echo $task['id']; ?>">
                            <i class="bi bi-play-fill"></i> Başlat
                        </button>
                    <?php elseif ($task['status'] === 'in_progress'): ?>
                        <button class="btn btn-warning btn-sm action-btn complete-task-btn" 
                                data-taskid="<?php echo $task['id']; ?>">
                            <i class="bi bi-check-circle"></i> Tamamla
                        </button>
                    <?php endif; ?>
                    
                    <a href="fields.php?focus_field=<?php echo $task['field_id']; ?>" 
                       class="btn btn-outline-primary btn-sm action-btn">
                        <i class="bi bi-map"></i> Haritada Göster
                    </a>
                    
                    <?php if ($task['status'] === 'pending'): ?>
                        <button class="btn btn-outline-danger btn-sm action-btn cancel-task-btn" 
                                data-taskid="<?php echo $task['id']; ?>">
                            <i class="bi bi-x-circle"></i> İptal Et
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Görev başlatma
    document.querySelectorAll('.start-task-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const taskId = this.getAttribute('data-taskid');
            if (confirm('Bu işi başlatmak istediğinizden emin misiniz?')) {
                updateTaskStatus(taskId, 'in_progress');
            }
        });
    });

    // Görev tamamlama
    document.querySelectorAll('.complete-task-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const taskId = this.getAttribute('data-taskid');
            if (confirm('Bu işi tamamladığınızı onaylıyor musunuz?')) {
                updateTaskStatus(taskId, 'completed');
            }
        });
    });

    // Görev iptal
    document.querySelectorAll('.cancel-task-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const taskId = this.getAttribute('data-taskid');
            if (confirm('Bu işi iptal etmek istediğinizden emin misiniz?')) {
                updateTaskStatus(taskId, 'cancelled');
            }
        });
    });
});

function updateTaskStatus(taskId, newStatus) {
    const formData = new FormData();
    formData.append('task_id', taskId);
    formData.append('new_status', newStatus);
    formData.append('update_task_status', '1');

    fetch('api/tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('✅ ' + data.message, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification('❌ ' + data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('❌ Bir hata oluştu!', 'danger');
    });
}

function showNotification(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'danger' ? 'alert-danger' : 'alert-info';
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 250px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.parentNode.removeChild(alertDiv);
        }
    }, 3000);
}
</script>

<?php
require_once '../includes/footer2.php';
?>