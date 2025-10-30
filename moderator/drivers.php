<?php
// moderator/drivers.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// AJAX istekleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Yeni şoför ekleme
    if ($_POST['create_driver'] ?? false) {
        $username = sanitize_input($_POST['username']);
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $password = $_POST['password'];
        $phone = sanitize_input($_POST['phone'] ?? '');
        
        try {
            // Kontroller
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Bu kullanıcı adı veya email zaten kullanımda!']);
                exit;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (username, full_name, email, phone, password_hash, role_id, created_by, is_active) 
                VALUES (?, ?, ?, ?, ?, 3, ?, 1)
            ");
            
            if ($stmt->execute([$username, $full_name, $email, $phone, $password_hash, $user_id])) {
                echo json_encode(['success' => true, 'message' => 'Şoför başarıyla eklendi!', 'driver_id' => $pdo->lastInsertId()]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Şoför eklenemedi!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Şoför düzenleme
    if ($_POST['edit_driver'] ?? false) {
        $driver_id = intval($_POST['driver_id']);
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            // Yetki kontrolü - sadece kendi şoförlerini düzenleyebilir
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND created_by = ?");
            $check_stmt->execute([$driver_id, $user_id]);
            if (!$check_stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $phone, $is_active, $driver_id])) {
                echo json_encode(['success' => true, 'message' => 'Şoför bilgileri güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

require_once '../includes/header.php';
$page_title = "Şoför Yönetimi";

// Arama ve filtreleme
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'all';

// Şoför listesi - driver_logs tablosu yoksa hata vermemesi için LEFT JOIN kaldırıldı
$sql = "
    SELECT u.id, u.username, u.full_name, u.email, u.phone, u.is_active, u.is_banned, 
           u.last_login, u.created_at,
           COUNT(DISTINCT t.id) as total_tasks
    FROM users u
    LEFT JOIN tasks t ON u.id = t.driver_id
    WHERE u.created_by = ? AND u.role_id = 3
";

$params = [$user_id];

if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if ($status_filter !== 'all') {
    if ($status_filter === 'active') {
        $sql .= " AND u.is_active = 1 AND u.is_banned = 0";
    } elseif ($status_filter === 'inactive') {
        $sql .= " AND u.is_active = 0";
    } elseif ($status_filter === 'banned') {
        $sql .= " AND u.is_banned = 1";
    }
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$drivers = $stmt->fetchAll();

// İstatistikler
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_drivers,
        SUM(CASE WHEN is_active = 1 AND is_banned = 0 THEN 1 ELSE 0 END) as active_drivers,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_drivers,
        SUM(CASE WHEN is_banned = 1 THEN 1 ELSE 0 END) as banned_drivers
    FROM users 
    WHERE created_by = ? AND role_id = 3
");
$stats->execute([$user_id]);
$driver_stats = $stats->fetch();
?>

<div class="container">
    <h1>🚚 Şoför Yönetimi</h1>

    <!-- İstatistikler -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $driver_stats['total_drivers']; ?></h4>
                    <small>Toplam Şoför</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo $driver_stats['active_drivers']; ?></h4>
                    <small>Aktif Şoför</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h4><?php echo $driver_stats['inactive_drivers']; ?></h4>
                    <small>Pasif Şoför</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h4><?php echo $driver_stats['banned_drivers']; ?></h4>
                    <small>Yasaklı Şoför</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Arama ve Filtre -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <input type="text" class="form-control" placeholder="Şoför ara..." 
                           value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="statusFilter">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tüm Durumlar</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                        <option value="banned" <?php echo $status_filter === 'banned' ? 'selected' : ''; ?>>Yasaklı</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-grid gap-2 d-md-flex">
                        <button class="btn btn-primary w-100" id="filterButton">Filtrele</button>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createDriverModal">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="alertContainer"></div>

    <!-- Şoför Listesi -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Şoför Listesi</h5>
            <span class="badge bg-primary"><?php echo count($drivers); ?> şoför</span>
        </div>
        <div class="card-body">
            <?php if (empty($drivers)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-people display-1 text-muted"></i>
                    <p class="text-muted mt-3">Henüz şoför eklenmemiş</p>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createDriverModal">
                        <i class="bi bi-person-plus"></i> İlk Şoförü Ekle
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Şoför</th>
                                <th>İletişim</th>
                                <th>İstatistikler</th>
                                <th>Durum</th>
                                <th>Son Giriş</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($drivers as $driver): ?>
                            <tr class="<?php echo $driver['is_banned'] ? 'table-danger' : ($driver['is_active'] ? '' : 'table-warning'); ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($driver['full_name']); ?></strong><br>
                                    <small class="text-muted">@<?php echo htmlspecialchars($driver['username']); ?></small>
                                </td>
                                <td>
                                    <small>
                                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($driver['email']); ?><br>
                                        <?php if ($driver['phone']): ?>
                                            <i class="bi bi-phone"></i> <?php echo htmlspecialchars($driver['phone']); ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <small>
                                        <span class="badge bg-info"><?php echo $driver['total_tasks']; ?> görev</span><br>
                                        <span class="badge bg-secondary">0 kayıt</span>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($driver['is_banned']): ?>
                                        <span class="badge bg-danger">Yasaklı</span>
                                    <?php elseif ($driver['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($driver['last_login']): ?>
                                        <small><?php echo date('d.m.Y H:i', strtotime($driver['last_login'])); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                
<td>
    <div class="btn-group btn-group-sm">
        <button class="btn btn-outline-primary edit-driver-btn"
                data-driverid="<?php echo $driver['id']; ?>"
                data-username="<?php echo htmlspecialchars($driver['username']); ?>"
                data-fullname="<?php echo htmlspecialchars($driver['full_name']); ?>"
                data-email="<?php echo htmlspecialchars($driver['email']); ?>"
                data-phone="<?php echo htmlspecialchars($driver['phone']); ?>"
                data-isactive="<?php echo $driver['is_active']; ?>">
            <i class="bi bi-pencil"></i>
        </button>
        <a href="driver_detail.php?id=<?php echo $driver['id']; ?>" class="btn btn-outline-info">
            <i class="bi bi-eye"></i>
        </a>
        <!-- YENİ: Log Bağlantısı -->
        <a href="driver_logs.php?driver=<?php echo $driver['id']; ?>" class="btn btn-outline-warning">
            <i class="bi bi-clock-history"></i>
        </a>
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

<!-- Şoför Ekleme Modal -->
<div class="modal fade" id="createDriverModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Şoför Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createDriverForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Kullanıcı Adı *</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tam Ad *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Telefon</label>
                        <input type="tel" name="phone" class="form-control" placeholder="+90 5__ ___ __ __">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Şifre *</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                        <div class="form-text">En az 6 karakter</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-success">Şoför Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Şoför Düzenleme Modal -->
<div class="modal fade" id="editDriverModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Şoförü Düzenle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editDriverForm">
                <input type="hidden" name="driver_id" id="edit_driver_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kullanıcı Adı</label>
                        <input type="text" class="form-control" id="edit_username" readonly>
                        <div class="form-text">Kullanıcı adı değiştirilemez</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tam Ad *</label>
                        <input type="text" name="full_name" class="form-control" id="edit_full_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" id="edit_email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Telefon</label>
                        <input type="tel" name="phone" class="form-control" id="edit_phone" placeholder="+90 5__ ___ __ __">
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_active" class="form-check-input" id="edit_is_active" value="1">
                        <label class="form-check-label" for="edit_is_active">Aktif Şoför</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary">Güncelle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const createDriverModal = new bootstrap.Modal(document.getElementById('createDriverModal'));
    const editDriverModal = new bootstrap.Modal(document.getElementById('editDriverModal'));

    // Filtreleme
    document.getElementById('filterButton').addEventListener('click', function() {
        const search = document.getElementById('searchInput').value;
        const status = document.getElementById('statusFilter').value;
        
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (status !== 'all') params.append('status', status);
        
        window.location.href = 'drivers.php?' + params.toString();
    });

    // Enter tuşu ile filtreleme
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('filterButton').click();
        }
    });

    // Şoför ekleme formu
    document.getElementById('createDriverForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('create_driver', '1');
        
        fetch('drivers.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                createDriverModal.hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    });

    // Şoför düzenleme butonları
    document.querySelectorAll('.edit-driver-btn').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('edit_driver_id').value = this.getAttribute('data-driverid');
            document.getElementById('edit_username').value = this.getAttribute('data-username');
            document.getElementById('edit_full_name').value = this.getAttribute('data-fullname');
            document.getElementById('edit_email').value = this.getAttribute('data-email');
            document.getElementById('edit_phone').value = this.getAttribute('data-phone');
            document.getElementById('edit_is_active').checked = this.getAttribute('data-isactive') === '1';
            
            editDriverModal.show();
        });
    });

    // Şoför düzenleme formu
    document.getElementById('editDriverForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('edit_driver', '1');
        
        fetch('drivers.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                editDriverModal.hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    });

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
});
</script>

<?php require_once '../includes/footer.php'; ?>