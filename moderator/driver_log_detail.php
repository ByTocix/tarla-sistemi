<?php
// moderator/driver_log_detail.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/classes/DriverLogger.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$driverLogger = new DriverLogger($pdo);

// Log ID kontrolü
$log_id = intval($_GET['id'] ?? 0);
if (!$log_id) {
    header('Location: driver_logs.php?error=no_log_id');
    exit;
}

// Log detayını getir
$log_detail = $driverLogger->getLogDetail($log_id);
if (!$log_detail) {
    header('Location: driver_logs.php?error=log_not_found');
    exit;
}

// Yetki kontrolü - sadece kendi şoförlerinin loglarını görebilir
$check_stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND created_by = ?");
$check_stmt->execute([$log_detail['driver_id'], $user_id]);
if (!$check_stmt->fetch()) {
    header('Location: driver_logs.php?error=unauthorized');
    exit;
}

require_once '../includes/header.php';
$page_title = "Log Detayı - " . $driverLogger->getLogTypeDescription($log_detail['log_type']);

// Şoför bilgilerini getir
$driver_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$driver_stmt->execute([$log_detail['driver_id']]);
$driver = $driver_stmt->fetch();

// Benzer logları getir (son 24 saat)
$similar_logs = $driverLogger->getDriverLogs($log_detail['driver_id'], 10, 0, [
    'start_date' => date('Y-m-d', strtotime('-1 day'))
]);

// İstatistikler (son 7 gün)
$week_stats = $driverLogger->getDriverStats($log_detail['driver_id'], 'week');
?>

<div class="container">
    <!-- Üst Bilgi -->
    <div class="row mb-4">
        <div class="col-md-8">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="drivers.php" class="text-success">Şoförler</a></li>
                    <li class="breadcrumb-item"><a href="driver_logs.php" class="text-success">Loglar</a></li>
                    <li class="breadcrumb-item active">Log Detayı</li>
                </ol>
            </nav>
            
            <h1 class="h3 mb-2">
                <i class="bi <?php echo $driverLogger->getLogTypeIcon($log_detail['log_type']); ?> text-<?php echo $driverLogger->getLogTypeColor($log_detail['log_type']); ?>"></i>
                <?php echo $driverLogger->getLogTypeDescription($log_detail['log_type']); ?>
            </h1>
            <p class="text-muted">
                <i class="bi bi-calendar"></i> 
                <?php echo date('d.m.Y H:i:s', strtotime($log_detail['created_at'])); ?>
                • 
                <i class="bi bi-person"></i> 
                <?php echo htmlspecialchars($log_detail['driver_name']); ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <div class="btn-group">
                <a href="driver_logs.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Log Listesi
                </a>
                <a href="driver_detail.php?id=<?php echo $log_detail['driver_id']; ?>" class="btn btn-outline-primary">
                    <i class="bi bi-person"></i> Şoför Detayı
                </a>
                <button class="btn btn-outline-success" onclick="window.print()">
                    <i class="bi bi-printer"></i> Yazdır
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sol Kolon: Log Detayları -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Log Detayları</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <td class="fw-bold" style="width: 40%;">Şoför:</td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($log_detail['driver_name']); ?></strong>
                                        <br>
                                        <small class="text-muted">@<?php echo htmlspecialchars($log_detail['driver_username']); ?></small>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Aktivite:</td>
                                    <td>
                                        <span class="badge bg-<?php echo $driverLogger->getLogTypeColor($log_detail['log_type']); ?>">
                                            <i class="bi <?php echo $driverLogger->getLogTypeIcon($log_detail['log_type']); ?>"></i>
                                            <?php echo $driverLogger->getLogTypeDescription($log_detail['log_type']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Tarih/Saat:</td>
                                    <td>
                                        <?php echo date('d.m.Y', strtotime($log_detail['created_at'])); ?>
                                        <br>
                                        <strong><?php echo date('H:i:s', strtotime($log_detail['created_at'])); ?></strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Log ID:</td>
                                    <td>#<?php echo $log_detail['id']; ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <?php if ($log_detail['field_name']): ?>
                                <tr>
                                    <td class="fw-bold" style="width: 40%;">Tarla:</td>
                                    <td>
                                        <?php echo htmlspecialchars($log_detail['field_name']); ?>
                                        <?php if ($log_detail['field_location']): ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-geo-alt"></i> 
                                                <?php echo htmlspecialchars($log_detail['field_location']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                                
                                <?php if ($log_detail['task_title']): ?>
                                <tr>
                                    <td class="fw-bold">Görev:</td>
                                    <td>
                                        <?php echo htmlspecialchars($log_detail['task_title']); ?>
                                        <?php if ($log_detail['task_description']): ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($log_detail['task_description']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                                
                                <?php if ($log_detail['latitude'] && $log_detail['longitude']): ?>
                                <tr>
                                    <td class="fw-bold">Konum:</td>
                                    <td>
                                        <div class="mb-2">
                                            <i class="bi bi-geo-alt"></i> 
                                            <?php echo number_format($log_detail['latitude'], 6); ?>, 
                                            <?php echo number_format($log_detail['longitude'], 6); ?>
                                        </div>
                                        <button class="btn btn-sm btn-outline-primary" onclick="showOnMap(<?php echo $log_detail['latitude']; ?>, <?php echo $log_detail['longitude']; ?>)">
                                            <i class="bi bi-map"></i> Haritada Göster
                                        </button>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="copyCoordinates('<?php echo $log_detail['latitude']; ?>', '<?php echo $log_detail['longitude']; ?>')">
                                            <i class="bi bi-clipboard"></i> Kopyala
                                        </button>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                    <!-- Notlar -->
                    <?php if ($log_detail['notes']): ?>
                    <div class="mt-4">
                        <h6><i class="bi bi-chat-text"></i> Notlar</h6>
                        <div class="alert alert-info">
                            <?php echo nl2br(htmlspecialchars($log_detail['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Konum Haritası (basit görsel) -->
                    <?php if ($log_detail['latitude'] && $log_detail['longitude']): ?>
                    <div class="mt-4">
                        <h6><i class="bi bi-map"></i> Konum</h6>
                        <div class="border rounded p-3 bg-light text-center">
                            <div id="staticMap" style="height: 200px; background: #e9ecef; display: flex; align-items: center; justify-content: center;">
                                <div class="text-center">
                                    <i class="bi bi-geo-alt-fill text-primary display-4"></i>
                                    <p class="mt-2 mb-1">
                                        <strong>Enlem:</strong> <?php echo number_format($log_detail['latitude'], 6); ?><br>
                                        <strong>Boylam:</strong> <?php echo number_format($log_detail['longitude'], 6); ?>
                                    </p>
                                    <button class="btn btn-sm btn-primary mt-2" onclick="showOnMap(<?php echo $log_detail['latitude']; ?>, <?php echo $log_detail['longitude']; ?>)">
                                        <i class="bi bi-arrow-up-right-square"></i> Haritada Aç
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Benzer Loglar -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Son 24 Saat - Benzer Aktiviteler</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($similar_logs)): ?>
                        <p class="text-muted text-center">Son 24 saatte başka aktivite bulunmuyor.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($similar_logs as $log): ?>
                                <?php if ($log['id'] != $log_detail['id']): ?>
                                <a href="driver_log_detail.php?id=<?php echo $log['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <div>
                                            <span class="badge bg-<?php echo $driverLogger->getLogTypeColor($log['log_type']); ?> me-2">
                                                <i class="bi <?php echo $driverLogger->getLogTypeIcon($log['log_type']); ?>"></i>
                                            </span>
                                            <strong><?php echo $driverLogger->getLogTypeDescription($log['log_type']); ?></strong>
                                        </div>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($log['created_at'])); ?></small>
                                    </div>
                                    <?php if ($log['field_name']): ?>
                                        <small class="text-muted"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($log['field_name']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($log['notes']): ?>
                                        <br><small><?php echo htmlspecialchars(substr($log['notes'], 0, 100)); ?>...</small>
                                    <?php endif; ?>
                                </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sağ Kolon: İstatistikler ve Hızlı Bilgiler -->
        <div class="col-md-4">
            <!-- Şoför Bilgileri -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-person"></i> Şoför Bilgileri</h6>
                </div>
                <div class="card-body text-center">
                    <img src="<?php echo $driver['profile_image'] ?: 'https://via.placeholder.com/80x80/198754/ffffff?text=' . urlencode($driver['username'][0]); ?>" 
                         alt="Profil" class="rounded-circle mb-3" width="80" height="80">
                    
                    <h5><?php echo htmlspecialchars($driver['full_name']); ?></h5>
                    <p class="text-muted">@<?php echo htmlspecialchars($driver['username']); ?></p>
                    
                    <div class="mb-3">
                        <span class="badge bg-info">Şoför</span>
                        <?php if ($driver['is_active']): ?>
                            <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Pasif</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="small text-muted">
                        <div><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($driver['email']); ?></div>
                        <?php if ($driver['phone']): ?>
                            <div><i class="bi bi-phone"></i> <?php echo htmlspecialchars($driver['phone']); ?></div>
                        <?php endif; ?>
                        <div><i class="bi bi-calendar"></i> Üyelik: <?php echo date('d.m.Y', strtotime($driver['created_at'])); ?></div>
                    </div>
                    
                    <div class="mt-3">
                        <a href="driver_detail.php?id=<?php echo $driver['id']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-person-lines-fill"></i> Şoför Detayı
                        </a>
                    </div>
                </div>
            </div>

            <!-- Hızlı İstatistikler -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Son 7 Gün İstatistikleri</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2">
                                <h5 class="text-primary mb-1"><?php echo $week_stats['total_logs'] ?? 0; ?></h5>
                                <small>Toplam Log</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2">
                                <h5 class="text-success mb-1"><?php echo $week_stats['login_count'] ?? 0; ?></h5>
                                <small>Giriş</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <h5 class="text-warning mb-1"><?php echo $week_stats['task_start_count'] ?? 0; ?></h5>
                                <small>Görev Baş.</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <h5 class="text-info mb-1"><?php echo $week_stats['task_complete_count'] ?? 0; ?></h5>
                                <small>Görev Tam.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hızlı İşlemler -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-lightning"></i> Hızlı İşlemler</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="driver_logs.php?driver=<?php echo $log_detail['driver_id']; ?>" class="btn btn-outline-primary">
                            <i class="bi bi-filter"></i> Bu Şoförün Tüm Logları
                        </a>
                        <a href="driver_logs.php?log_type=<?php echo $log_detail['log_type']; ?>" class="btn btn-outline-info">
                            <i class="bi bi-funnel"></i> Bu Türdeki Tüm Loglar
                        </a>
                        <button class="btn btn-outline-success" onclick="shareLog()">
                            <i class="bi bi-share"></i> Log'u Paylaş
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showOnMap(lat, lng) {
    const url = `https://www.google.com/maps?q=${lat},${lng}`;
    window.open(url, '_blank');
}

function copyCoordinates(lat, lng) {
    const text = `${lat}, ${lng}`;
    navigator.clipboard.writeText(text).then(() => {
        // Basit bildirim
        const alert = document.createElement('div');
        alert.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3';
        alert.style.zIndex = '9999';
        alert.innerHTML = `
            <i class="bi bi-check-circle"></i> Koordinatlar panoya kopyalandı!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(alert);
        
        setTimeout(() => {
            alert.remove();
        }, 3000);
    }).catch(err => {
        console.error('Kopyalama hatası:', err);
        alert('Kopyalama başarısız!');
    });
}

function shareLog() {
    const logUrl = window.location.href;
    const logTitle = 'Log Detayı - <?php echo $driverLogger->getLogTypeDescription($log_detail['log_type']); ?>';
    
    if (navigator.share) {
        navigator.share({
            title: logTitle,
            url: logUrl
        }).catch(err => {
            console.log('Paylaşım iptal edildi:', err);
        });
    } else {
        // Fallback: URL'yi kopyala
        navigator.clipboard.writeText(logUrl).then(() => {
            const alert = document.createElement('div');
            alert.className = 'alert alert-info alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3';
            alert.style.zIndex = '9999';
            alert.innerHTML = `
                <i class="bi bi-link"></i> Log linki panoya kopyalandı!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alert);
            
            setTimeout(() => {
                alert.remove();
            }, 3000);
        });
    }
}

// Sayfa yüklendiğinde otomatik işlemler
document.addEventListener('DOMContentLoaded', function() {
    // Log ID'sini sayfa başlığına ekle
    document.title = "Log #<?php echo $log_detail['id']; ?> - " + document.title;
    
    // Yazdırma için özel stil
    const style = document.createElement('style');
    style.innerHTML = `
        @media print {
            .btn, .card-header .btn-group, .breadcrumb {
                display: none !important;
            }
            .card {
                border: 1px solid #000 !important;
                margin-bottom: 20px !important;
            }
            .card-header {
                background: #f8f9fa !important;
                border-bottom: 1px solid #000 !important;
            }
        }
    `;
    document.head.appendChild(style);
});
</script>

<style>
.log-detail-header {
    background: linear-gradient(135deg, #198754, #146c43);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    border-radius: 0 0 10px 10px;
}

.coordinate-box {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 10px;
    font-family: monospace;
}

@media (max-width: 768px) {
    .btn-group {
        flex-direction: column;
    }
    
    .btn-group .btn {
        margin-bottom: 5px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
