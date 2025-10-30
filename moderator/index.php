<?php
// moderator/index.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

require_once '../includes/header.php';
$page_title = "Moderator Dashboard";

// İstatistikleri getir
$user_id = $_SESSION['user_id'];

// Debug: Kullanıcı bilgilerini kontrol et
echo "<!-- Debug: User ID: $user_id, Role: {$_SESSION['role_id']} -->";

// Toplam şoför sayısı
try {
    $total_drivers = $pdo->prepare("SELECT COUNT(*) FROM users WHERE created_by = ? AND role_id = 3");
    $total_drivers->execute([$user_id]);
    $total_drivers_count = $total_drivers->fetchColumn();
} catch (PDOException $e) {
    $total_drivers_count = 0;
    echo "<!-- Driver count error: " . $e->getMessage() . " -->";
}

// Aktif şoför sayısı
try {
    $active_drivers = $pdo->prepare("SELECT COUNT(*) FROM users WHERE created_by = ? AND role_id = 3 AND is_active = 1 AND is_banned = 0");
    $active_drivers->execute([$user_id]);
    $active_drivers_count = $active_drivers->fetchColumn();
} catch (PDOException $e) {
    $active_drivers_count = 0;
}

// Toplam tarla sayısı
try {
    $total_fields = $pdo->prepare("SELECT COUNT(*) FROM fields WHERE created_by = ?");
    $total_fields->execute([$user_id]);
    $total_fields_count = $total_fields->fetchColumn();
} catch (PDOException $e) {
    $total_fields_count = 0;
}

// Aktif görev sayısı
try {
    $active_tasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE created_by = ? AND status = 'active'");
    $active_tasks->execute([$user_id]);
    $active_tasks_count = $active_tasks->fetchColumn();
} catch (PDOException $e) {
    $active_tasks_count = 0;
}

// Bugünkü giriş-çıkış sayıları
try {
    $today = date('Y-m-d');
    $today_logs = $pdo->prepare("
        SELECT COUNT(*) as total_logs 
        FROM driver_logs 
        WHERE driver_id IN (SELECT id FROM users WHERE created_by = ?) 
        AND DATE(created_at) = ?
    ");
    $today_logs->execute([$user_id, $today]);
    $today_logs_count = $today_logs->fetchColumn();
} catch (PDOException $e) {
    $today_logs_count = 0;
}

// Son 5 şoför
try {
    $recent_drivers = $pdo->prepare("
        SELECT id, username, full_name, is_active, last_login 
        FROM users 
        WHERE created_by = ? AND role_id = 3 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recent_drivers->execute([$user_id]);
    $recent_drivers_list = $recent_drivers->fetchAll();
} catch (PDOException $e) {
    $recent_drivers_list = [];
}

// Aktif görevler
try {
    $recent_tasks = $pdo->prepare("
        SELECT t.*, f.name as field_name, u.full_name as driver_name
        FROM tasks t
        LEFT JOIN fields f ON t.field_id = f.id
        LEFT JOIN users u ON t.driver_id = u.id
        WHERE t.created_by = ? AND t.status = 'active'
        ORDER BY t.due_date ASC
        LIMIT 5
    ");
    $recent_tasks->execute([$user_id]);
    $recent_tasks_list = $recent_tasks->fetchAll();
} catch (PDOException $e) {
    $recent_tasks_list = [];
}

// Tamamlanan görev sayısı
try {
    $completed_tasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE created_by = ? AND status = 'completed'");
    $completed_tasks->execute([$user_id]);
    $completed_tasks_count = $completed_tasks->fetchColumn();
} catch (PDOException $e) {
    $completed_tasks_count = 0;
}
?>

<div class="container">
    <h1>👨‍💼 Moderator Dashboard</h1>
    <p class="text-muted">Hoş geldiniz, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-2 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3><?php echo $total_drivers_count; ?></h3>
                    <small>Toplam Şoför</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3><?php echo $active_drivers_count; ?></h3>
                    <small>Aktif Şoför</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h3><?php echo $total_fields_count; ?></h3>
                    <small>Toplam Tarla</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3><?php echo $active_tasks_count; ?></h3>
                    <small>Aktif Görev</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center">
                    <h3><?php echo $today_logs_count; ?></h3>
                    <small>Bugünkü Kayıt</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-dark text-white">
                <div class="card-body text-center">
                    <h3><?php echo $completed_tasks_count; ?></h3>
                    <small>Tamamlanan</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Son Şoförler -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-people"></i> Son Eklenen Şoförler</h5>
                    <a href="drivers.php" class="btn btn-sm btn-outline-primary">Tümü</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_drivers_list)): ?>
                        <p class="text-muted text-center">Henüz şoför eklenmemiş</p>
                        <div class="text-center">
                            <a href="drivers.php?action=create" class="btn btn-success btn-sm">
                                <i class="bi bi-person-plus"></i> Şoför Ekle
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_drivers_list as $driver): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($driver['full_name']); ?></h6>
                                    <small class="text-muted">@<?php echo htmlspecialchars($driver['username']); ?></small>
                                </div>
                                <div>
                                    <?php if ($driver['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pasif</span>
                                    <?php endif; ?>
                                    <?php if ($driver['last_login']): ?>
                                        <br><small class="text-muted"><?php echo date('d.m H:i', strtotime($driver['last_login'])); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Aktif Görevler -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-list-task"></i> Aktif Görevler</h5>
                    <a href="tasks.php" class="btn btn-sm btn-outline-primary">Tümü</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_tasks_list)): ?>
                        <p class="text-muted text-center">Aktif görev bulunmuyor</p>
                        <div class="text-center">
                            <a href="tasks.php?action=create" class="btn btn-warning btn-sm">
                                <i class="bi bi-plus-circle"></i> Görev Ekle
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_tasks_list as $task): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($task['title']); ?></h6>
                                    <small class="text-<?php echo ($task['due_date'] && strtotime($task['due_date']) < time()) ? 'danger' : 'success'; ?>">
                                        <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Tarihsiz'; ?>
                                    </small>
                                </div>
                                <p class="mb-1 small">
                                    <?php if ($task['field_name']): ?>
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($task['field_name']); ?>
                                    <?php endif; ?>
                                    <?php if ($task['driver_name']): ?>
                                        • <i class="bi bi-person"></i> <?php echo htmlspecialchars($task['driver_name']); ?>
                                    <?php endif; ?>
                                </p>
                                <?php if ($task['description']): ?>
                                    <small class="text-muted"><?php echo htmlspecialchars($task['description']); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Hızlı Erişim Butonları -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-lightning"></i> Hızlı Erişim</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3 mb-3">
                            <a href="drivers.php?action=create" class="btn btn-success w-100">
                                <i class="bi bi-person-plus"></i><br>
                                <small>Şoför Ekle</small>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="fields.php?action=create" class="btn btn-info w-100">
                                <i class="bi bi-map"></i><br>
                                <small>Tarla Ekle</small>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="tasks.php?action=create" class="btn btn-warning w-100">
                                <i class="bi bi-plus-circle"></i><br>
                                <small>Görev Ekle</small>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="reports.php" class="btn btn-secondary w-100">
                                <i class="bi bi-graph-up"></i><br>
                                <small>Raporlar</small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>