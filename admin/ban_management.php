<?php
// admin/ban_management.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Auth instance oluştur
$auth = new Auth($pdo);

// SADECE AJAX istekleri için header kontrolü - EN BAŞTA OLMALI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['ban_user']) || isset($_POST['unban_user']))) {
    // Admin yetkisi kontrolü
    if ($_SESSION['role_id'] != 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
        exit;
    }
    
    if ($_POST['ban_user'] ?? false) {
        $user_id = intval($_POST['user_id']);
        $ban_reason = sanitize_input($_POST['ban_reason'] ?? '');
        $ban_duration = intval($_POST['ban_duration'] ?? 0);
        
        $ban_until = $ban_duration > 0 ? date('Y-m-d H:i:s', strtotime("+$ban_duration days")) : null;
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET is_banned = 1, ban_reason = ?, ban_until = ? WHERE id = ?");
            if ($stmt->execute([$ban_reason, $ban_until, $user_id])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcı başarıyla banlandı!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Ban işlemi başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($_POST['unban_user'] ?? false) {
        $user_id = intval($_POST['user_id']);
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET is_banned = 0, ban_reason = NULL, ban_until = NULL WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcının banı kaldırıldı!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Ban kaldırma başarısız!']);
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

$page_title = "Ban Yönetimi";

// Arama parametresi
$search = $_GET['search'] ?? '';
$group_by_moderator = $_GET['group_by'] ?? 'true'; // Varsayılan olarak gruplu gösterim

// Kullanıcı listesi (hiyerarşik)
$sql = "
    SELECT 
        u.id, u.username, u.full_name, u.role_id, r.name as role_name, 
        u.is_banned, u.ban_reason, u.ban_until,
        u.subscription_type, u.subscription_until, u.max_drivers, u.max_fields,
        u.created_by,
        creator.username as creator_username,
        creator.full_name as creator_name,
        creator_role.name as creator_role_name
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    LEFT JOIN users creator ON u.created_by = creator.id
    LEFT JOIN roles creator_role ON creator.role_id = creator_role.id
    WHERE 1=1
";

$params = [];
if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR creator.username LIKE ? OR creator.full_name LIKE ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term, $search_term, $search_term];
}

$sql .= " ORDER BY u.role_id, u.username";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Moderator'lara göre grupla
$grouped_users = [];

// Önce tüm moderator'ları ekle
foreach ($users as $user) {
    if ($user['role_id'] == 2) { // Moderator
        $grouped_users[$user['id']] = [
            'moderator' => $user,
            'users' => []
        ];
    }
}

// Sistem grubu (bağımsız user'lar ve admin'ler)
$grouped_users[0] = [
    'moderator' => [
        'username' => 'sistem', 
        'full_name' => 'Sistem', 
        'role_name' => 'Sistem'
    ],
    'users' => []
];

// User'ları gruplara ata
foreach ($users as $user) {
    if ($user['role_id'] == 3) { // User
        if ($user['created_by'] && isset($grouped_users[$user['created_by']])) {
            // Moderator'a bağlı user
            $grouped_users[$user['created_by']]['users'][] = $user;
        } else {
            // Bağımsız user (sisteme ait)
            $grouped_users[0]['users'][] = $user;
        }
    } elseif ($user['role_id'] == 1) { // Admin
        // Admin'leri sisteme ekle
        $grouped_users[0]['users'][] = $user;
    }
}

// Boş moderator'ları temizle
foreach ($grouped_users as $moderator_id => $group) {
    if ($moderator_id != 0 && empty($group['users'])) {
        unset($grouped_users[$moderator_id]);
    }
}
?>

<div class="container">
    <h1>🚫 Ban Yönetimi</h1>

    <!-- Arama ve Gruplama Formu -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-md-8">
                    <input type="text" name="search" class="form-control" placeholder="Kullanıcı adı, isim veya moderator ara..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select name="group_by" class="form-select">
                        <option value="true" <?php echo $group_by_moderator === 'true' ? 'selected' : ''; ?>>Gruplu Görünüm</option>
                        <option value="false" <?php echo $group_by_moderator === 'false' ? 'selected' : ''; ?>>Normal Liste</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Uygula</button>
                </div>
            </form>
        </div>
    </div>

    <div id="alertContainer"></div>

    <?php if ($group_by_moderator === 'true'): ?>
        <!-- GRUPLANMIŞ GÖSTERİM -->
        <?php foreach ($grouped_users as $moderator_id => $group): ?>
            <?php if (!empty($group['users'])): ?>
                <div class="card mb-4">
                    <div class="card-header bg-<?php echo $moderator_id == 0 ? 'secondary' : 'light'; ?>">
                        <h5 class="mb-0">
                            <?php if ($moderator_id == 0): ?>
                                <i class="bi bi-gear"></i>
                            <?php else: ?>
                                <i class="bi bi-person-badge"></i>
                            <?php endif; ?>
                            
                            <?php echo htmlspecialchars($group['moderator']['full_name']); ?>
                            
                            <?php if ($moderator_id != 0): ?>
                                <small class="text-muted">(@<?php echo htmlspecialchars($group['moderator']['username']); ?>)</small>
                            <?php endif; ?>
                            
                            <span class="badge bg-<?php echo $moderator_id == 0 ? 'dark' : 'primary'; ?> float-end">
                                <?php echo count($group['users']); ?> kullanıcı
                            </span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kullanıcı</th>
                                        <th>Rol</th>
                                        <th>Durum</th>
                                        <th>Ban Sebebi</th>
                                        <th>Ban Bitiş</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($group['users'] as $user): ?>
                                    <tr class="<?php echo $user['is_banned'] ? 'table-danger' : ''; ?>" id="userRow_<?php echo $user['id']; ?>">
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
                                            <?php if ($user['is_banned']): ?>
                                                <span class="badge bg-danger">BANLI</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">AKTİF</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $user['ban_reason'] ? htmlspecialchars($user['ban_reason']) : '-'; ?></td>
                                        <td>
                                            <?php if ($user['ban_until']): ?>
                                                <?php echo date('d.m.Y H:i', strtotime($user['ban_until'])); ?>
                                                <?php if (strtotime($user['ban_until']) < time()): ?>
                                                    <span class="badge bg-warning">SÜRESİ DOLMUŞ</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$user['is_banned']): ?>
                                                <button class="btn btn-sm btn-danger ban-btn" 
                                                        data-userid="<?php echo $user['id']; ?>" 
                                                        data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                                    Banla
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-success unban-btn" 
                                                        data-userid="<?php echo $user['id']; ?>">
                                                    Banı Kaldır
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    <?php else: ?>
        <!-- NORMAL LİSTE -->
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
                                    <th>Moderator</th>
                                    <th>Durum</th>
                                    <th>Ban Sebebi</th>
                                    <th>Ban Bitiş</th>
                                    <th>İşlemler</th>
                                </tr>
                            </thead>
                            <tbody id="usersTable">
                                <?php foreach ($users as $user): ?>
                                <tr class="<?php echo $user['is_banned'] ? 'table-danger' : ''; ?>" id="userRow_<?php echo $user['id']; ?>">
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
                                        <?php if ($user['creator_username']): ?>
                                            <small>
                                                <strong><?php echo htmlspecialchars($user['creator_username']); ?></strong><br>
                                                <?php echo htmlspecialchars($user['creator_name']); ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">Sistem</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['is_banned']): ?>
                                            <span class="badge bg-danger">BANLI</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">AKTİF</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $user['ban_reason'] ? htmlspecialchars($user['ban_reason']) : '-'; ?></td>
                                    <td>
                                        <?php if ($user['ban_until']): ?>
                                            <?php echo date('d.m.Y H:i', strtotime($user['ban_until'])); ?>
                                            <?php if (strtotime($user['ban_until']) < time()): ?>
                                                <span class="badge bg-warning">SÜRESİ DOLMUŞ</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$user['is_banned']): ?>
                                            <button class="btn btn-sm btn-danger ban-btn" 
                                                    data-userid="<?php echo $user['id']; ?>" 
                                                    data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                                Banla
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-success unban-btn" 
                                                    data-userid="<?php echo $user['id']; ?>">
                                                Banı Kaldır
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
    <?php endif; ?>
</div>

<!-- Ban Modal -->
<div class="modal fade" id="banModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kullanıcıyı Banla</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="banForm">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="ban_user_id">
                    <div class="mb-3">
                        <label class="form-label">Kullanıcı:</label>
                        <input type="text" class="form-control" id="ban_username" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ban Sebebi:</label>
                        <textarea name="ban_reason" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ban Süresi:</label>
                        <select name="ban_duration" class="form-select">
                            <option value="1">1 Gün</option>
                            <option value="7">1 Hafta</option>
                            <option value="30">1 Ay</option>
                            <option value="365">1 Yıl</option>
                            <option value="0">Süresiz</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-danger">Banla</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ban Modal
    var banModal = new bootstrap.Modal(document.getElementById('banModal'));
    var banUserIdInput = document.getElementById('ban_user_id');
    var banUsernameInput = document.getElementById('ban_username');
    
    // Ban butonlarına tıklama
    document.querySelectorAll('.ban-btn').forEach(button => {
        button.addEventListener('click', function() {
            banUserIdInput.value = this.getAttribute('data-userid');
            banUsernameInput.value = this.getAttribute('data-username');
            banModal.show();
        });
    });
    
    // Ban formu AJAX
    document.getElementById('banForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('ban_user', '1');
        
        fetch('ban_management.php', {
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
                banModal.hide();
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
    
    // Unban butonları
    document.querySelectorAll('.unban-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-userid');
            const username = this.closest('tr').querySelector('strong').textContent;
            
            if (confirm(`${username} kullanıcısının banını kaldırmak istediğinizden emin misiniz?`)) {
                const formData = new FormData();
                formData.append('unban_user', '1');
                formData.append('user_id', userId);
                
                fetch('ban_management.php', {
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