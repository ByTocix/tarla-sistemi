<?php
// admin/premium_management.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Auth instance oluştur
$auth = new Auth($pdo);

// SADECE AJAX istekleri için header kontrolü - EN BAŞTA OLMALI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['make_premium']) || isset($_POST['remove_premium']))) {
    // Admin yetkisi kontrolü
    if ($_SESSION['role_id'] != 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
        exit;
    }
    
    if ($_POST['make_premium'] ?? false) {
        $user_id = intval($_POST['user_id']);
        $premium_duration = intval($_POST['premium_duration'] ?? 30);
        $max_drivers = intval($_POST['max_drivers'] ?? 5);
        $max_fields = intval($_POST['max_fields'] ?? 20);
        
        $subscription_until = date('Y-m-d', strtotime("+$premium_duration days"));
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET subscription_type = 'premium', subscription_until = ?, max_drivers = ?, max_fields = ? WHERE id = ?");
            if ($stmt->execute([$subscription_until, $max_drivers, $max_fields, $user_id])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcı premium yapıldı!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Premium işlemi başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($_POST['remove_premium'] ?? false) {
        $user_id = intval($_POST['user_id']);
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET subscription_type = 'free', subscription_until = NULL, max_drivers = 1, max_fields = 5 WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcının premium üyeliği kaldırıldı!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Premium kaldırma işlemi başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

// NORMAL SAYFA için devam
require_once '../includes/header.php';

// Admin yetkisi kontrolü
if ($_SESSION['role_id'] != 1) {
    header('Location: /unauthorized.php');
    exit;
}

$page_title = "Premium Yönetimi";

// Arama parametresi
$search = $_GET['search'] ?? '';
$subscription_type = $_GET['subscription_type'] ?? 'all';

// Kullanıcı listesi (arama ve filtre ile)
$sql = "
    SELECT u.id, u.username, u.full_name, u.role_id, r.name as role_name, 
           u.subscription_type, u.subscription_until, u.max_drivers, u.max_fields,
           u.is_banned, u.created_at
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE 1=1
";

$params = [];
if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if ($subscription_type !== 'all') {
    $sql .= " AND u.subscription_type = ?";
    $params[] = $subscription_type;
}

$sql .= " ORDER BY u.subscription_type DESC, u.role_id, u.username";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// İstatistikler
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN subscription_type = 'premium' THEN 1 ELSE 0 END) as premium_users,
        SUM(CASE WHEN subscription_type = 'free' THEN 1 ELSE 0 END) as free_users
    FROM users
")->fetch();
?>

<div class="container">
    <h1>⭐ Premium Yönetimi</h1>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $stats['total_users']; ?></h4>
                            <p class="mb-0">Toplam Kullanıcı</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-people display-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $stats['premium_users']; ?></h4>
                            <p class="mb-0">Premium Kullanıcı</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-star-fill display-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $stats['free_users']; ?></h4>
                            <p class="mb-0">Ücretsiz Kullanıcı</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-person display-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Arama ve Filtre Formu -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Kullanıcı adı, isim veya email ara..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="subscription_type" class="form-select">
                        <option value="all" <?php echo $subscription_type === 'all' ? 'selected' : ''; ?>>Tüm Üyelikler</option>
                        <option value="premium" <?php echo $subscription_type === 'premium' ? 'selected' : ''; ?>>Premium</option>
                        <option value="free" <?php echo $subscription_type === 'free' ? 'selected' : ''; ?>>Ücretsiz</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filtrele</button>
                </div>
                <div class="col-md-2">
                    <a href="premium_management.php" class="btn btn-secondary w-100">Temizle</a>
                </div>
            </form>
        </div>
    </div>

    <div id="alertContainer"></div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Kullanıcı Listesi</h5>
            <span class="badge bg-primary"><?php echo count($users); ?> kullanıcı</span>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="text-center py-4">
                    <p class="text-muted">Kullanıcı bulunamadı.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kullanıcı</th>
                                <th>Rol</th>
                                <th>Üyelik</th>
                                <th>Üyelik Bitiş</th>
                                <th>Limitler</th>
                                <th>Durum</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody id="usersTable">
                            <?php foreach ($users as $user): ?>
                            <tr class="<?php echo $user['subscription_type'] == 'premium' ? 'table-success' : ''; ?>" id="userRow_<?php echo $user['id']; ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($user['full_name']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $user['role_id'] == 1 ? 'danger' : ($user['role_id'] == 2 ? 'warning' : 'info'); ?>">
                                        <?php echo htmlspecialchars($user['role_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['subscription_type'] == 'premium'): ?>
                                        <span class="badge bg-warning"><i class="bi bi-star-fill"></i> PREMIUM</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">ÜCRETSİZ</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['subscription_until']): ?>
                                        <?php echo date('d.m.Y', strtotime($user['subscription_until'])); ?>
                                        <?php if (strtotime($user['subscription_until']) < time()): ?>
                                            <br><span class="badge bg-danger">SÜRESİ DOLMUŞ</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small>
                                        <i class="bi bi-truck"></i> <?php echo $user['max_drivers']; ?> şoför<br>
                                        <i class="bi bi-map"></i> <?php echo $user['max_fields']; ?> tarla
                                    </small>
                                </td>
                                <td>
                                    <?php if ($user['is_banned']): ?>
                                        <span class="badge bg-danger">BANLI</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">AKTİF</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['subscription_type'] == 'free'): ?>
                                        <button class="btn btn-sm btn-warning make-premium-btn" 
                                                data-userid="<?php echo $user['id']; ?>" 
                                                data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                            <i class="bi bi-star-fill"></i> Premium Yap
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary remove-premium-btn" 
                                                data-userid="<?php echo $user['id']; ?>"
                                                data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                            <i class="bi bi-star"></i> Premium'u Kaldır
                                        </button>
                                    <?php endif; ?>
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

<!-- Premium Modal -->
<div class="modal fade" id="premiumModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kullanıcıyı Premium Yap</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="premiumForm">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="premium_user_id">
                    <div class="mb-3">
                        <label class="form-label">Kullanıcı:</label>
                        <input type="text" class="form-control" id="premium_username" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Premium Süre (gün):</label>
                        <select name="premium_duration" class="form-select">
                            <option value="7">1 Hafta</option>
                            <option value="30" selected>1 Ay</option>
                            <option value="90">3 Ay</option>
                            <option value="180">6 Ay</option>
                            <option value="365">1 Yıl</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Maksimum Şoför:</label>
                                <input type="number" name="max_drivers" class="form-control" value="5" min="1" max="50">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Maksimum Tarla:</label>
                                <input type="number" name="max_fields" class="form-control" value="20" min="1" max="10000">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-warning">Premium Yap</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Premium Modal
    var premiumModal = new bootstrap.Modal(document.getElementById('premiumModal'));
    var premiumUserIdInput = document.getElementById('premium_user_id');
    var premiumUsernameInput = document.getElementById('premium_username');
    
    // Premium butonlarına tıklama
    document.querySelectorAll('.make-premium-btn').forEach(button => {
        button.addEventListener('click', function() {
            premiumUserIdInput.value = this.getAttribute('data-userid');
            premiumUsernameInput.value = this.getAttribute('data-username');
            premiumModal.show();
        });
    });
    
    // Premium formu AJAX
    document.getElementById('premiumForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('make_premium', '1');
        
        fetch('premium_management.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            return response.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (err) {
                    console.error('JSON Parse Error:', text);
                    throw new Error('Geçersiz JSON yanıtı');
                }
            });
        })
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                premiumModal.hide();
                // Sayfayı yenile
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu: ' + error.message, 'danger');
        });
    });
    
    // Premium kaldırma butonları
    document.querySelectorAll('.remove-premium-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-userid');
            const username = this.getAttribute('data-username');
            
            if (confirm(`${username} kullanıcısının premium üyeliğini kaldırmak istediğinizden emin misiniz?`)) {
                const formData = new FormData();
                formData.append('remove_premium', '1');
                formData.append('user_id', userId);
                
                fetch('premium_management.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    return response.text().then(text => {
                        try {
                            return JSON.parse(text);
                        } catch (err) {
                            console.error('JSON Parse Error:', text);
                            throw new Error('Geçersiz JSON yanıtı');
                        }
                    });
                })
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        // Sayfayı yenile
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Bir hata oluştu: ' + error.message, 'danger');
                });
            }
        });
    });
    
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
});
</script>

<?php require_once '../includes/footer.php'; ?>