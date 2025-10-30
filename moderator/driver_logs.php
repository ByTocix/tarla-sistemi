<?php
// moderator/driver_logs.php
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

// AJAX istekleri için
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Log detayını getir
    if ($_POST['get_log_detail'] ?? false) {
        $log_id = intval($_POST['log_id']);
        
        $log_detail = $driverLogger->getLogDetail($log_id);
        
        if ($log_detail) {
            // Yetki kontrolü - sadece kendi şoförlerinin loglarını görebilir
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND created_by = ?");
            $check_stmt->execute([$log_detail['driver_id'], $user_id]);
            
            if ($check_stmt->fetch()) {
                echo json_encode(['success' => true, 'data' => $log_detail]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Log bulunamadı!']);
        }
        exit;
    }
}

require_once '../includes/header.php';
$page_title = "Şoför Logları";

// Filtre parametreleri
$driver_filter = $_GET['driver'] ?? 'all';
$log_type_filter = $_GET['log_type'] ?? 'all';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

// Filtreleme için veriler
$filters = [];
if (!empty($start_date)) $filters['start_date'] = $start_date;
if (!empty($end_date)) $filters['end_date'] = $end_date;
if ($driver_filter !== 'all') $filters['driver_id'] = $driver_filter;
if ($log_type_filter !== 'all') $filters['log_type'] = $log_type_filter;

// Logları getir
$logs = $driverLogger->getModeratorDriverLogs($user_id, $limit, $filters);

// Şoför listesi (filtreleme için)
$drivers_stmt = $pdo->prepare("
    SELECT id, username, full_name 
    FROM users 
    WHERE created_by = ? AND role_id = 3 AND is_active = 1 
    ORDER BY full_name
");
$drivers_stmt->execute([$user_id]);
$drivers = $drivers_stmt->fetchAll();

// İstatistikler
$today_stats = $driverLogger->getDriverStats($user_id, 'today');
$week_stats = $driverLogger->getDriverStats($user_id, 'week');
$month_stats = $driverLogger->getDriverStats($user_id, 'month');

// Log tipleri
$log_types = [
    'login' => 'Giriş',
    'logout' => 'Çıkış', 
    'task_start' => 'Görev Başlangıç',
    'task_complete' => 'Görev Tamamlanma',
    'break_start' => 'Mola Başlangıç',
    'break_end' => 'Mola Bitiş'
];
?>

<div class="container">
    <h1>📊 Şoför Logları</h1>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-2 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $today_stats['total_logs'] ?? 0; ?></h4>
                    <small>Bugün</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo $week_stats['total_logs'] ?? 0; ?></h4>
                    <small>Bu Hafta</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4><?php echo $month_stats['total_logs'] ?? 0; ?></h4>
                    <small>Bu Ay</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h4><?php echo $today_stats['task_start_count'] ?? 0; ?></h4>
                    <small>Bugün Görev</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h4><?php echo $today_stats['task_complete_count'] ?? 0; ?></h4>
                    <small>Tamamlanan</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center">
                    <h4><?php echo count($logs); ?></h4>
                    <small>Listelenen</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtreleme Formu -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtreleme</h5>
        </div>
        <div class="card-body">
            <form method="GET" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Şoför</label>
                        <select name="driver" class="form-select" id="driverFilter">
                            <option value="all">Tüm Şoförler</option>
                            <?php foreach ($drivers as $driver): ?>
                                <option value="<?php echo $driver['id']; ?>" 
                                    <?php echo $driver_filter == $driver['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($driver['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Log Tipi</label>
                        <select name="log_type" class="form-select" id="logTypeFilter">
                            <option value="all">Tüm Loglar</option>
                            <?php foreach ($log_types as $key => $label): ?>
                                <option value="<?php echo $key; ?>" 
                                    <?php echo $log_type_filter == $key ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Başlangıç Tarihi</label>
                        <input type="date" name="start_date" class="form-control" 
                               value="<?php echo htmlspecialchars($start_date); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Bitiş Tarihi</label>
                        <input type="date" name="end_date" class="form-control" 
                               value="<?php echo htmlspecialchars($end_date); ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="d-grid w-100">
                            <button type="submit" class="btn btn-primary">Filtrele</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="alertContainer"></div>

    <!-- Log Listesi -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-clock-history"></i> Log Kayıtları
                <span class="badge bg-primary ms-2"><?php echo count($logs); ?> kayıt</span>
            </h5>
            <div>
                <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Yazdır
                </button>
                <button class="btn btn-sm btn-outline-success" id="exportBtn">
                    <i class="bi bi-download"></i> Dışa Aktar
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (empty($logs)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted"></i>
                    <h5 class="text-muted mt-3">Log kaydı bulunamadı</h5>
                    <p class="text-muted">Şoförlerinizin aktiviteleri burada görünecek</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tarih/Saat</th>
                                <th>Şoför</th>
                                <th>Aktivite</th>
                                <th>Konum</th>
                                <th>Notlar</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('d.m.Y', strtotime($log['created_at'])); ?><br>
                                        <strong><?php echo date('H:i:s', strtotime($log['created_at'])); ?></strong>
                                    </small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($log['driver_name']); ?></strong><br>
                                    <small class="text-muted">@<?php echo htmlspecialchars($log['driver_username']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $driverLogger->getLogTypeColor($log['log_type']); ?>">
                                        <i class="bi <?php echo $driverLogger->getLogTypeIcon($log['log_type']); ?>"></i>
                                        <?php echo $driverLogger->getLogTypeDescription($log['log_type']); ?>
                                    </span>
                                    <?php if ($log['task_title']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($log['task_title']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($log['field_name']): ?>
                                        <br><small class="text-muted"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($log['field_name']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($log['latitude'] && $log['longitude']): ?>
                                        <small>
                                            <i class="bi bi-geo-alt"></i> 
                                            <?php echo number_format($log['latitude'], 6); ?>, <?php echo number_format($log['longitude'], 6); ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($log['notes']): ?>
                                        <small><?php echo htmlspecialchars($log['notes']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary view-log-btn" 
                                                data-logid="<?php echo $log['id']; ?>"
                                                title="Log Detayı">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-info" 
                                                onclick="showOnMap(<?php echo $log['latitude'] ?: 'null'; ?>, <?php echo $log['longitude'] ?: 'null'; ?>)"
                                                <?php echo (!$log['latitude'] || !$log['longitude']) ? 'disabled' : ''; ?>
                                                title="Haritada Göster">
                                            <i class="bi bi-map"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Sayfalama -->
                <?php if (count($logs) >= $limit): ?>
                <div class="card-footer">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Önceki</a>
                            </li>
                            <li class="page-item active">
                                <span class="page-link">Sayfa <?php echo $page; ?></span>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Sonraki</a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Log Detay Modal -->
<div class="modal fade" id="logDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Detayı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="logDetailContent">
                <!-- Log detayı buraya yüklenecek -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const logDetailModal = new bootstrap.Modal(document.getElementById('logDetailModal'));

    // Log detayı görüntüleme
    document.querySelectorAll('.view-log-btn').forEach(button => {
        button.addEventListener('click', function() {
            const logId = this.getAttribute('data-logid');
            loadLogDetail(logId);
        });
    });

    // Dışa aktarma butonu
    document.getElementById('exportBtn').addEventListener('click', function() {
        exportLogsToCSV();
    });

    function loadLogDetail(logId) {
        const formData = new FormData();
        formData.append('get_log_detail', '1');
        formData.append('log_id', logId);
        
        fetch('driver_logs.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayLogDetail(data.data);
                logDetailModal.show();
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    }

    function displayLogDetail(log) {
        const content = document.getElementById('logDetailContent');
        
        let html = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Genel Bilgiler</h6>
                    <table class="table table-sm">
                        <tr>
                            <td><strong>Şoför:</strong></td>
                            <td>${log.driver_name} (@${log.driver_username})</td>
                        </tr>
                        <tr>
                            <td><strong>Aktivite:</strong></td>
                            <td>
                                <span class="badge bg-${getLogColor(log.log_type)}">
                                    <i class="bi ${getLogIcon(log.log_type)}"></i>
                                    ${getLogDescription(log.log_type)}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Tarih/Saat:</strong></td>
                            <td>${formatDateTime(log.created_at)}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Detaylar</h6>
                    <table class="table table-sm">
        `;
        
        if (log.field_name) {
            html += `
                <tr>
                    <td><strong>Tarla:</strong></td>
                    <td>${log.field_name}</td>
                </tr>
            `;
        }
        
        if (log.task_title) {
            html += `
                <tr>
                    <td><strong>Görev:</strong></td>
                    <td>${log.task_title}</td>
                </tr>
            `;
        }
        
        if (log.latitude && log.longitude) {
            html += `
                <tr>
                    <td><strong>Konum:</strong></td>
                    <td>
                        ${log.latitude}, ${log.longitude}<br>
                        <button class="btn btn-sm btn-outline-primary mt-1" onclick="showOnMap(${log.latitude}, ${log.longitude})">
                            <i class="bi bi-map"></i> Haritada Göster
                        </button>
                    </td>
                </tr>
            `;
        }
        
        html += `
                    </table>
                </div>
            </div>
        `;
        
        if (log.notes) {
            html += `
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Notlar</h6>
                        <div class="alert alert-info">
                            ${log.notes}
                        </div>
                    </div>
                </div>
            `;
        }
        
        content.innerHTML = html;
    }

    function exportLogsToCSV() {
        // Basit CSV export
        let csv = 'Tarih,Saat,Şoför,Aktivite,Tarla,Görev,Enlem,Boylam,Notlar\\n';
        
        document.querySelectorAll('tbody tr').forEach(row => {
            const cells = row.querySelectorAll('td');
            const dateTime = cells[0].textContent.trim().split('\\n');
            const driver = cells[1].textContent.trim().split('\\n')[0];
            const activity = cells[2].querySelector('.badge').textContent.trim();
            const location = cells[3].textContent.trim();
            const notes = cells[4].textContent.trim();
            
            csv += `"${dateTime[0]}","${dateTime[1]}","${driver}","${activity}","","","${location}","${notes}"\\n`;
        });
        
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', `surocu_loglari_${new Date().toISOString().split('T')[0]}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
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
        
        setTimeout(() => alert.remove(), 5000);
    }

    // Yardımcı fonksiyonlar
    function getLogColor(logType) {
        const colors = {
            'login': 'success', 'logout': 'secondary', 'task_start': 'primary',
            'task_complete': 'warning', 'break_start': 'info', 'break_end': 'dark'
        };
        return colors[logType] || 'light';
    }

    function getLogIcon(logType) {
        const icons = {
            'login': 'bi-box-arrow-in-right', 'logout': 'bi-box-arrow-right',
            'task_start': 'bi-play-fill', 'task_complete': 'bi-check-circle-fill',
            'break_start': 'bi-cup-straw', 'break_end': 'bi-cup'
        };
        return icons[logType] || 'bi-circle';
    }

    function getLogDescription(logType) {
        const descriptions = {
            'login': 'Sisteme Giriş', 'logout': 'Sistemden Çıkış',
            'task_start': 'Görev Başlangıcı', 'task_complete': 'Görev Tamamlandı',
            'break_start': 'Mola Başlangıcı', 'break_end': 'Mola Bitişi'
        };
        return descriptions[logType] || logType;
    }

    function formatDateTime(dateTimeStr) {
        const date = new Date(dateTimeStr);
        return date.toLocaleDateString('tr-TR') + ' ' + date.toLocaleTimeString('tr-TR');
    }
});

// Haritada göster fonksiyonu
function showOnMap(lat, lng) {
    if (lat && lng) {
        const url = `https://www.google.com/maps?q=${lat},${lng}`;
        window.open(url, '_blank');
    } else {
        alert('Bu kayıt için konum bilgisi bulunmuyor.');
    }
}
</script>

<style>
.log-timeline {
    border-left: 3px solid #198754;
    margin-left: 15px;
    padding-left: 20px;
}

.log-item {
    position: relative;
    margin-bottom: 20px;
}

.log-item::before {
    content: '';
    position: absolute;
    left: -26px;
    top: 5px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #198754;
}

@media print {
    .btn, .card-header .btn, .pagination {
        display: none !important;
    }
    
    .card {
        border: 1px solid #ddd !important;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
