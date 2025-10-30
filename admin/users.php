<?php
// admin/users.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Auth instance oluştur
$auth = new Auth($pdo);

// SADECE AJAX istekleri için header kontrolü - EN BAŞTA OLMALI
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Admin yetkisi kontrolü
    if ($_SESSION['role_id'] != 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
        exit;
    }
    
    // Kullanıcı silme
    if ($_POST['delete_user'] ?? false) {
        $user_id = intval($_POST['user_id']);
        
        try {
            // Kendi hesabını silmeyi engelle
            if ($user_id == $_SESSION['user_id']) {
                echo json_encode(['success' => false, 'message' => 'Kendi hesabınızı silemezsiniz!']);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcı başarıyla silindi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Kullanıcı silme işlemi başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Kullanıcı düzenleme
    if ($_POST['edit_user'] ?? false) {
        $user_id = intval($_POST['user_id']);
        $username = sanitize_input($_POST['username']);
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $role_id = intval($_POST['role_id']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $created_by = intval($_POST['created_by']);
        
        try {
            // Username ve email kontrolü (kendisi hariç)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $user_id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Bu kullanıcı adı veya email zaten kullanımda!']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, role_id = ?, is_active = ?, created_by = ? WHERE id = ?");
            if ($stmt->execute([$username, $full_name, $email, $role_id, $is_active, $created_by, $user_id])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcı başarıyla güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Kullanıcı güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Yeni kullanıcı oluşturma
    if ($_POST['create_user'] ?? false) {
        $username = sanitize_input($_POST['username']);
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $role_id = intval($_POST['role_id']);
        $password = $_POST['password'];
        $created_by = intval($_POST['created_by']);
        
        try {
            // Username ve email kontrolü
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Bu kullanıcı adı veya email zaten kullanımda!']);
                exit;
            }
            
            // Şifreyi hashle
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, full_name, email, role_id, password_hash, created_by, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            if ($stmt->execute([$username, $full_name, $email, $role_id, $password_hash, $created_by])) {
                echo json_encode(['success' => true, 'message' => 'Kullanıcı başarıyla oluşturuldu!', 'user_id' => $pdo->lastInsertId()]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Kullanıcı oluşturma başarısız!']);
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

$page_title = "Kullanıcı Yönetimi";

// Arama ve filtre parametreleri
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role_filter'] ?? 'all';
$status_filter = $_GET['status_filter'] ?? 'all';
$view_type = $_GET['view_type'] ?? 'grouped'; // Varsayılan gruplu görünüm

// Rolleri getir (sadece moderator ve user)
$roles = $pdo->query("SELECT * FROM roles WHERE id IN (2,3) ORDER BY id")->fetchAll();

// Moderator'ları getir (created_by seçimi için)
$moderators = $pdo->query("SELECT id, username, full_name FROM users WHERE role_id = 2 AND is_active = 1 ORDER BY username")->fetchAll();

// Kullanıcı listesi
$sql = "
    SELECT 
        u.id, u.username, u.full_name, u.email, u.role_id, r.name as role_name, 
        u.is_active, u.is_banned, u.created_by, u.last_login, u.created_at,
        u.subscription_type, u.subscription_until,
        creator.username as creator_username,
        creator.full_name as creator_name
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    LEFT JOIN users creator ON u.created_by = creator.id
    WHERE u.role_id IN (2,3)  -- Sadece moderator ve user'lar
";

$params = [];
if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR creator.username LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if ($role_filter !== 'all') {
    $sql .= " AND u.role_id = ?";
    $params[] = $role_filter;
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

// Bağımsız user'lar için sistem grubu
$grouped_users[0] = [
    'moderator' => [
        'username' => 'sistem', 
        'full_name' => 'Bağımsız Kullanıcılar', 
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
    }
}

// Boş moderator'ları temizle
foreach ($grouped_users as $moderator_id => $group) {
    if ($moderator_id != 0 && empty($group['users'])) {
        unset($grouped_users[$moderator_id]);
    }
}

// İstatistikler
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN is_active = 1 AND is_banned = 0 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users,
        SUM(CASE WHEN is_banned = 1 THEN 1 ELSE 0 END) as banned_users,
        SUM(CASE WHEN role_id = 2 THEN 1 ELSE 0 END) as moderator_users,
        SUM(CASE WHEN role_id = 3 THEN 1 ELSE 0 END) as user_users
    FROM users WHERE role_id IN (2,3)
")->fetch();
?>

<div class="container">
    <h1>👥 Kullanıcı Yönetimi</h1>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-2 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $stats['total_users']; ?></h4>
                    <small>Toplam</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4><?php echo $stats['active_users']; ?></h4>
                    <small>Aktif</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h4><?php echo $stats['inactive_users']; ?></h4>
                    <small>Pasif</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h4><?php echo $stats['banned_users']; ?></h4>
                    <small>Banlı</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4><?php echo $stats['moderator_users']; ?></h4>
                    <small>Moderator</small>
                </div>
            </div>
        </div>
        <div class="col-md-2 mb-3">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center">
                    <h4><?php echo $stats['user_users']; ?></h4>
                    <small>User</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Arama, Filtre ve Görünüm Formu -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Kullanıcı adı, isim veya email ara..." 
                           value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                </div>
                <div class="col-md-2">
                    <select name="role_filter" class="form-select" id="roleFilter">
                        <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>Tüm Roller</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['id']; ?>" <?php echo $role_filter == $role['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($role['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status_filter" class="form-select" id="statusFilter">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tüm Durumlar</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                        <option value="banned" <?php echo $status_filter === 'banned' ? 'selected' : ''; ?>>Banlı</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="view_type" class="form-select" id="viewType">
                        <option value="grouped" <?php echo $view_type === 'grouped' ? 'selected' : ''; ?>>Gruplu Görünüm</option>
                        <option value="list" <?php echo $view_type === 'list' ? 'selected' : ''; ?>>Liste Görünümü</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary w-100" id="filterButton">Filtrele</button>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#createUserModal" title="Yeni Kullanıcı">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="alertContainer"></div>

    <?php if ($view_type === 'grouped'): ?>
        <!-- GRUPLU GÖRÜNÜM -->
        <?php foreach ($grouped_users as $moderator_id => $group): ?>
            <?php if (!empty($group['users']) || $moderator_id == 0): ?>
                <div class="card mb-4">
                    <div class="card-header bg-<?php echo $moderator_id == 0 ? 'secondary' : 'light'; ?> d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <?php if ($moderator_id == 0): ?>
                                <i class="bi bi-people"></i>
                                <?php echo htmlspecialchars($group['moderator']['full_name']); ?>
                            <?php else: ?>
                                <i class="bi bi-person-badge"></i>
                                <?php echo htmlspecialchars($group['moderator']['full_name']); ?>
                                <small class="text-muted">(@<?php echo htmlspecialchars($group['moderator']['username']); ?>)</small>
                            <?php endif; ?>
                        </h5>
                        <div>
                            <span class="badge bg-<?php echo $moderator_id == 0 ? 'dark' : 'primary'; ?>">
                                <?php echo count($group['users']); ?> kullanıcı
                            </span>
                            <?php if ($moderator_id != 0): ?>
                                <span class="badge bg-warning ms-1">Moderator</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kullanıcı</th>
                                        <th>İletişim</th>
                                        <th>Rol</th>
                                        <th>Durum</th>
                                        <th>Son Giriş</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($moderator_id != 0): ?>
                                        <!-- Moderator kendisi -->
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($group['moderator']['username']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($group['moderator']['full_name']); ?></small>
                                                <?php if ($group['moderator']['subscription_type'] == 'premium'): ?>
                                                    <br><span class="badge bg-warning"><i class="bi bi-star-fill"></i> Premium</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($group['moderator']['email']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning">Moderator</span>
                                            </td>
                                            <td>
                                                <?php if ($group['moderator']['is_banned']): ?>
                                                    <span class="badge bg-danger">BANLI</span>
                                                <?php elseif ($group['moderator']['is_active']): ?>
                                                    <span class="badge bg-success">AKTİF</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">PASİF</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($group['moderator']['last_login']): ?>
                                                    <small><?php echo date('d.m.Y H:i', strtotime($group['moderator']['last_login'])); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary edit-user-btn" 
                                                            data-userid="<?php echo $group['moderator']['id']; ?>"
                                                            data-username="<?php echo htmlspecialchars($group['moderator']['username']); ?>"
                                                            data-fullname="<?php echo htmlspecialchars($group['moderator']['full_name']); ?>"
                                                            data-email="<?php echo htmlspecialchars($group['moderator']['email']); ?>"
                                                            data-roleid="<?php echo $group['moderator']['role_id']; ?>"
                                                            data-isactive="<?php echo $group['moderator']['is_active']; ?>"
                                                            data-createdby="<?php echo $group['moderator']['created_by']; ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <?php if ($group['moderator']['id'] != $_SESSION['user_id']): ?>
                                                        <button class="btn btn-outline-danger delete-user-btn" 
                                                                data-userid="<?php echo $group['moderator']['id']; ?>"
                                                                data-username="<?php echo htmlspecialchars($group['moderator']['username']); ?>">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <!-- User'lar -->
                                    <?php foreach ($group['users'] as $user): ?>
                                    <tr class="<?php echo $user['is_banned'] ? 'table-danger' : ($user['is_active'] ? '' : 'table-warning'); ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['full_name']); ?></small>
                                            <?php if ($user['subscription_type'] == 'premium'): ?>
                                                <br><span class="badge bg-warning"><i class="bi bi-star-fill"></i> Premium</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small>
                                                <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">User</span>
                                        </td>
                                        <td>
                                            <?php if ($user['is_banned']): ?>
                                                <span class="badge bg-danger">BANLI</span>
                                            <?php elseif ($user['is_active']): ?>
                                                <span class="badge bg-success">AKTİF</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">PASİF</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['last_login']): ?>
                                                <small><?php echo date('d.m.Y H:i', strtotime($user['last_login'])); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary edit-user-btn" 
                                                        data-userid="<?php echo $user['id']; ?>"
                                                        data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                        data-fullname="<?php echo htmlspecialchars($user['full_name']); ?>"
                                                        data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                        data-roleid="<?php echo $user['role_id']; ?>"
                                                        data-isactive="<?php echo $user['is_active']; ?>"
                                                        data-createdby="<?php echo $user['created_by']; ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <button class="btn btn-outline-danger delete-user-btn" 
                                                            data-userid="<?php echo $user['id']; ?>"
                                                            data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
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
        <!-- LİSTE GÖRÜNÜMÜ -->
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
                                    <th>İletişim</th>
                                    <th>Rol</th>
                                    <th>Moderator</th>
                                    <th>Durum</th>
                                    <th>Son Giriş</th>
                                    <th>İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr class="<?php echo $user['is_banned'] ? 'table-danger' : ($user['is_active'] ? '' : 'table-warning'); ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($user['full_name']); ?></small>
                                        <?php if ($user['subscription_type'] == 'premium'): ?>
                                            <br><span class="badge bg-warning"><i class="bi bi-star-fill"></i> Premium</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small>
                                            <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['role_id'] == 2 ? 'warning' : 'info'; ?>">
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
                                            <span class="text-muted">Bağımsız</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['is_banned']): ?>
                                            <span class="badge bg-danger">BANLI</span>
                                        <?php elseif ($user['is_active']): ?>
                                            <span class="badge bg-success">AKTİF</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">PASİF</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <small><?php echo date('d.m.Y H:i', strtotime($user['last_login'])); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary edit-user-btn" 
                                                    data-userid="<?php echo $user['id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                    data-fullname="<?php echo htmlspecialchars($user['full_name']); ?>"
                                                    data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                    data-roleid="<?php echo $user['role_id']; ?>"
                                                    data-isactive="<?php echo $user['is_active']; ?>"
                                                    data-createdby="<?php echo $user['created_by']; ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button class="btn btn-outline-danger delete-user-btn" 
                                                        data-userid="<?php echo $user['id']; ?>"
                                                        data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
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
    <?php endif; ?>
</div>

<!-- Yeni Kullanıcı Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Kullanıcı Oluştur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createUserForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kullanıcı Adı *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tam Ad *</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol *</label>
                        <select name="role_id" class="form-select" required id="createRoleSelect">
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="moderatorSelectContainer">
                        <label class="form-label">Moderator Seçin *</label>
                        <select name="created_by" class="form-select" required id="createModeratorSelect">
                            <option value="">Moderator Seçin</option>
                            <?php foreach ($moderators as $moderator): ?>
                                <option value="<?php echo $moderator['id']; ?>">
                                    <?php echo htmlspecialchars($moderator['full_name']); ?> (@<?php echo htmlspecialchars($moderator['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Bu user'ın bağlı olacağı moderator'u seçin</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Şifre *</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-success">Oluştur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Kullanıcı Düzenleme Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kullanıcıyı Düzenle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editUserForm">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="mb-3">
                        <label class="form-label">Kullanıcı Adı *</label>
                        <input type="text" name="username" class="form-control" id="edit_username" required>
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
                        <label class="form-label">Rol *</label>
                        <select name="role_id" class="form-select" id="edit_role_id" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="editModeratorContainer">
                        <label class="form-label">Moderator *</label>
                        <select name="created_by" class="form-select" id="edit_created_by" required>
                            <option value="">Moderator Seçin</option>
                            <?php foreach ($moderators as $moderator): ?>
                                <option value="<?php echo $moderator['id']; ?>">
                                    <?php echo htmlspecialchars($moderator['full_name']); ?> (@<?php echo htmlspecialchars($moderator['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_active" class="form-check-input" id="edit_is_active" value="1">
                        <label class="form-check-label" for="edit_is_active">Aktif Kullanıcı</label>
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
    // Modal instances
    const createUserModal = new bootstrap.Modal(document.getElementById('createUserModal'));
    const editUserModal = new bootstrap.Modal(document.getElementById('editUserModal'));

    // Rol değişikliğinde moderator seçimini göster/gizle
    document.getElementById('createRoleSelect').addEventListener('change', function() {
        const roleId = this.value;
        const moderatorContainer = document.getElementById('moderatorSelectContainer');
        
        if (roleId == '3') { // User
            moderatorContainer.style.display = 'block';
            document.getElementById('createModeratorSelect').required = true;
        } else { // Moderator
            moderatorContainer.style.display = 'none';
            document.getElementById('createModeratorSelect').required = false;
        }
    });

    // Filtreleme
    document.getElementById('filterButton').addEventListener('click', function() {
        const search = document.getElementById('searchInput').value;
        const roleFilter = document.getElementById('roleFilter').value;
        const statusFilter = document.getElementById('statusFilter').value;
        const viewType = document.getElementById('viewType').value;
        
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (roleFilter !== 'all') params.append('role_filter', roleFilter);
        if (statusFilter !== 'all') params.append('status_filter', statusFilter);
        params.append('view_type', viewType);
        
        window.location.href = 'users.php?' + params.toString();
    });

    // Enter tuşu ile filtreleme
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('filterButton').click();
        }
    });

    // Yeni kullanıcı formu
    document.getElementById('createUserForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('create_user', '1');
        
        fetch('users.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (err) {
                throw new Error('Geçersiz JSON yanıtı');
            }
        }))
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                createUserModal.hide();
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

    // Kullanıcı düzenleme butonları
    document.querySelectorAll('.edit-user-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-userid');
            const username = this.getAttribute('data-username');
            const fullName = this.getAttribute('data-fullname');
            const email = this.getAttribute('data-email');
            const roleId = this.getAttribute('data-roleid');
            const isActive = this.getAttribute('data-isactive');
            const createdBy = this.getAttribute('data-createdby');
            
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_full_name').value = fullName;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role_id').value = roleId;
            document.getElementById('edit_is_active').checked = isActive === '1';
            document.getElementById('edit_created_by').value = createdBy;
            
            // Rol değişikliğinde moderator container'ı ayarla
            const moderatorContainer = document.getElementById('editModeratorContainer');
            if (roleId == '3') {
                moderatorContainer.style.display = 'block';
            } else {
                moderatorContainer.style.display = 'none';
            }
            
            editUserModal.show();
        });
    });

    // Kullanıcı düzenleme formu
    document.getElementById('editUserForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('edit_user', '1');
        
        fetch('users.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (err) {
                throw new Error('Geçersiz JSON yanıtı');
            }
        }))
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                editUserModal.hide();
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

    // Kullanıcı silme butonları
    document.querySelectorAll('.delete-user-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-userid');
            const username = this.getAttribute('data-username');
            
            if (confirm(`${username} kullanıcısını silmek istediğinizden emin misiniz? Bu işlem geri alınamaz!`)) {
                const formData = new FormData();
                formData.append('delete_user', '1');
                formData.append('user_id', userId);
                
                fetch('users.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (err) {
                        throw new Error('Geçersiz JSON yanıtı');
                    }
                }))
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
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

    // Sayfa yüklendiğinde moderator seçimini kontrol et
    const createRoleSelect = document.getElementById('createRoleSelect');
    if (createRoleSelect) {
        createRoleSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>