<?php
// moderator/driver_detail.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$driver_id = intval($_GET['id'] ?? 0);

// Şoför bilgilerini ve yetki kontrolü
try {
    $driver_stmt = $pdo->prepare("
        SELECT u.*, r.name as role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.id = ? AND u.created_by = ? AND u.role_id = 3
    ");
    $driver_stmt->execute([$driver_id, $user_id]);
    $driver = $driver_stmt->fetch();
    
    if (!$driver) {
        header('Location: drivers.php?error=driver_not_found');
        exit;
    }
} catch (PDOException $e) {
    header('Location: drivers.php?error=db_error');
    exit;
}

// İstatistikleri getir
try {
    // Toplam görev sayısı
    $total_tasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE driver_id = ?");
    $total_tasks->execute([$driver_id]);
    $total_tasks_count = $total_tasks->fetchColumn();
    
    // Tamamlanan görev sayısı
    $completed_tasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE driver_id = ? AND status = 'completed'");
    $completed_tasks->execute([$driver_id]);
    $completed_tasks_count = $completed_tasks->fetchColumn();
    
    // Devam eden görev sayısı
    $active_tasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE driver_id = ? AND status = 'active'");
    $active_tasks->execute([$driver_id]);
    $active_tasks_count = $active_tasks->fetchColumn();
    
    // Toplam çalışma süresi (tahmini)
    $total_hours = $pdo->prepare("SELECT COALESCE(SUM(estimated_hours), 0) FROM tasks WHERE driver_id = ? AND status = 'completed'");
    $total_hours->execute([$driver_id]);
    $total_hours_count = $total_hours->fetchColumn();
    
    // Bu ayki giriş-çıkış sayısı
    $current_month = date('Y-m');
    $monthly_logs = $pdo->prepare("
        SELECT COUNT(*) 
        FROM driver_logs 
        WHERE driver_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ?
    ");
    $monthly_logs->execute([$driver_id, $current_month]);
    $monthly_logs_count = $monthly_logs->fetchColumn();
    
    // Son 7 günlük aktivite
    $last_7_days = $pdo->prepare("
        SELECT DATE(created_at) as log_date, 
               COUNT(*) as log_count,
               GROUP_CONCAT(DISTINCT log_type) as activities
        FROM driver_logs 
        WHERE driver_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY log_date DESC
    ");
    $last_7_days->execute([$driver_id]);
    $weekly_activity = $last_7_days->fetchAll();
    
} catch (PDOException $e) {
    // Hata durumunda sıfır değerler
    $total_tasks_count = $completed_tasks_count = $active_tasks_count = 0;
    $total_hours_count = $monthly_logs_count = 0;
    $weekly_activity = [];
}

// Son görevler
try {
    $recent_tasks = $pdo->prepare("
        SELECT t.*, f.name as field_name, f.location as field_location
        FROM tasks t
        LEFT JOIN fields f ON t.field_id = f.id
        WHERE t.driver_id = ?
        ORDER BY t.created_at DESC
        LIMIT 10
    ");
    $recent_tasks->execute([$driver_id]);
    $recent_tasks_list = $recent_tasks->fetchAll();
} catch (PDOException $e) {
    $recent_tasks_list = [];
}

// Son log kayıtları
try {
    $recent_logs = $pdo->prepare("
        SELECT dl.*, f.name as field_name, t.title as task_title
        FROM driver_logs dl
        LEFT JOIN fields f ON dl.field_id = f.id
        LEFT JOIN tasks t ON dl.task_id = t.id
        WHERE dl.driver_id = ?
        ORDER BY dl.created_at DESC
        LIMIT 20
    ");
    $recent_logs->execute([$driver_id]);
    $recent_logs_list = $recent_logs->fetchAll();
} catch (PDOException $e) {
    $recent_logs_list = [];
}

require_once '../includes/header.php';
$page_title = "Şoför Detayı - " . $driver['full_name'];
?>

<div class="container">
    <!-- Üst Bilgi ve İstatistikler -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="d-flex align-items-center">
                <div class="me-3">
                    <img src="<?php echo $driver['profile_image'] ?: 'https://via.placeholder.com/80x80/198754/ffffff?text=' . urlencode($driver['username'][0]); ?>" 
                         alt="Profil" class="rounded-circle" width="80" height="80">
                </div>
                <div>
                    <h1 class="h3 mb-1"><?php echo htmlspecialchars($driver['full_name']); ?></h1>
                    <p class="text-muted mb-1">
                        <i class="bi bi-at"></i> @<?php echo htmlspecialchars($driver['username']); ?>
                        • <span class="badge bg-info">Şoför</span>
                        <?php if ($driver['is_active']): ?>
                            <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Pasif</span>
                        <?php endif; ?>
                    </p>
                    <p class="text-muted mb-0">
                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($driver['email']); ?>
                        <?php if ($driver['phone']): ?>
                            • <i class="bi bi-phone"></i> <?php echo htmlspecialchars($driver['phone']); ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="d-grid gap-2">
                <a href="drivers.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Şoför Listesi
                </a>
                <button class="btn btn-outline-primary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Yazdır
                </button>
            </div>
        </div>
    </div>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-2 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $total_tasks_count; ?></h4>
                    <small>Toplam Görev</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo $completed_tasks_count; ?></h4>
                    <small>Tamamlanan</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h4><?php echo $active_tasks_count; ?></h4>
                    <small>Devam Eden</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4><?php echo $total_hours_count; ?>s</h4>
                    <small>Toplam Süre</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $monthly_logs_count; ?></h4>
                    <small>Bu Ay Kayıt</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-dark text-white">
                <div class="card-body text-center">
                    <h4><?php echo $driver['is_active'] ? 'Aktif' : 'Pasif'; ?></h4>
                    <small>Durum</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sol Kolon: Genel Bilgiler ve Aktivite -->
        <div class="col-md-4">
            <!-- Genel Bilgiler -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Genel Bilgiler</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <td><strong>Üyelik Tarihi:</strong></td>
                            <td><?php echo date('d.m.Y', strtotime($driver['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Son Giriş:</strong></td>
                            <td>
                                <?php if ($driver['last_login']): ?>
                                    <?php echo date('d.m.Y H:i', strtotime($driver['last_login'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">Henüz giriş yapmamış</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Durum:</strong></td>
                            <td>
                                <?php if ($driver['is_banned']): ?>
                                    <span class="badge bg-danger">Yasaklı</span>
                                <?php elseif ($driver['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Pasif</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Premium:</strong></td>
                            <td>
                                <?php if ($driver['subscription_type'] == 'premium'): ?>
                                    <span class="badge bg-warning"><i class="bi bi-star-fill"></i> Premium</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Standart</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Son 7 Gün Aktivite -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-calendar-week"></i> Son 7 Gün</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($weekly_activity)): ?>
                        <p class="text-muted text-center">Son 7 günde aktivite yok</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($weekly_activity as $day): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <small><?php echo date('d.m', strtotime($day['log_date'])); ?></small>
                                    <br>
                                    <span class="badge bg-primary"><?php echo $day['log_count']; ?> kayıt</span>
                                </div>
                                <small class="text-muted">
                                    <?php 
                                    $activities = explode(',', $day['activities']);
                                    echo implode(', ', array_slice($activities, 0, 2));
                                    if (count($activities) > 2) echo '...';
                                    ?>
                                </small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Orta Kolon: Son Görevler -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-list-task"></i> Son Görevler</h6>
                    <a href="tasks.php?driver=<?php echo $driver_id; ?>" class="btn btn-sm btn-outline-primary">Tümü</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_tasks_list)): ?>
                        <p class="text-muted text-center">Henüz görev atanmamış</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_tasks_list as $task): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($task['title']); ?></h6>
                                    <span class="badge bg-<?php 
                                        switch($task['status']) {
                                            case 'completed': echo 'success'; break;
                                            case 'active': echo 'warning'; break;
                                            case 'pending': echo 'secondary'; break;
                                            default: echo 'danger';
                                        }
                                    ?>"><?php echo $task['status']; ?></span>
                                </div>
                                <p class="mb-1 small">
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($task['field_name']); ?>
                                    <?php if ($task['field_location']): ?>
                                        • <?php echo htmlspecialchars($task['field_location']); ?>
                                    <?php endif; ?>
                                </p>
                                <?php if ($task['due_date']): ?>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar"></i> 
                                        <?php echo date('d.m.Y', strtotime($task['due_date'])); ?>
                                        <?php if ($task['estimated_hours']): ?>
                                            • <?php echo $task['estimated_hours']; ?> saat
                                        <?php endif; ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sağ Kolon: Son Aktivite Logları -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-clock-history"></i> Son Aktivite</h6>
                    <a href="driver_logs.php?id=<?php echo $driver_id; ?>" class="btn btn-sm btn-outline-primary">Tümü</a>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($recent_logs_list)): ?>
                        <p class="text-muted text-center">Henüz aktivite kaydı yok</p>
                    <?php else: ?>
                        <div class="timeline">
                            <?php 
                            $current_date = null;
                            foreach ($recent_logs_list as $log): 
                                $log_date = date('Y-m-d', strtotime($log['created_at']));
                                if ($current_date != $log_date):
                                    $current_date = $log_date;
                            ?>
                                <div class="timeline-date">
                                    <hr>
                                    <small class="text-muted fw-bold"><?php echo date('d.m.Y', strtotime($log_date)); ?></small>
                                    <hr>
                                </div>
                            <?php endif; ?>
                            
                            <div class="timeline-item d-flex mb-2">
                                <div class="timeline-badge bg-<?php 
                                    switch($log['log_type']) {
                                        case 'login': echo 'success'; break;
                                        case 'logout': echo 'secondary'; break;
                                        case 'task_start': echo 'primary'; break;
                                        case 'task_complete': echo 'warning'; break;
                                        default: echo 'info';
                                    }
                                ?> me-2">
                                    <i class="bi bi-<?php 
                                        switch($log['log_type']) {
                                            case 'login': echo 'box-arrow-in-right'; break;
                                            case 'logout': echo 'box-arrow-right'; break;
                                            case 'task_start': echo 'play-fill'; break;
                                            case 'task_complete': echo 'check-circle-fill'; break;
                                            case 'break_start': echo 'cup-straw'; break;
                                            case 'break_end': echo 'cup'; break;
                                            default: echo 'circle';
                                        }
                                    ?>"></i>
                                </div>
                                <div class="timeline-content flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <strong class="text-capitalize"><?php echo str_replace('_', ' ', $log['log_type']); ?></strong>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($log['created_at'])); ?></small>
                                    </div>
                                    <?php if ($log['field_name']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['field_name']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($log['task_title']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($log['task_title']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($log['notes']): ?>
                                        <br><small><?php echo htmlspecialchars($log['notes']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Performans Özeti -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Performans Özeti</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="border rounded p-3">
                                <h4 class="text-success"><?php echo $completed_tasks_count; ?></h4>
                                <small>Tamamlanan Görev</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3">
                                <h4 class="text-warning"><?php echo $active_tasks_count; ?></h4>
                                <small>Devam Eden</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3">
                                <h4 class="text-info"><?php echo $total_hours_count; ?>s</h4>
                                <small>Toplam Çalışma</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3">
                                <h4 class="text-primary"><?php echo $monthly_logs_count; ?></h4>
                                <small>Bu Ay Kayıt</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline-badge {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

.timeline-date {
    text-align: center;
    margin: 10px 0;
}

.timeline-date hr {
    margin: 5px 0;
}

.timeline-item {
    position: relative;
}

.timeline-content {
    background: #f8f9fa;
    padding: 8px 12px;
    border-radius: 6px;
    border-left: 3px solid #198754;
}

@media print {
    .btn { display: none !important; }
    .card { border: 1px solid #ddd !important; }
}
</style>

<?php require_once '../includes/footer.php'; ?>