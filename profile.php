<?php
// profile.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Auth instance oluştur
$auth = new Auth($pdo);

// Giriş kontrolü
if (!$auth->isLoggedIn()) {
    header('Location: /login.php');
    exit;
}

// Kullanıcı bilgilerini al
$user = $auth->getUser();
if (!$user) {
    header('Location: /login.php');
    exit;
}

// AJAX istekleri için
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if ($_POST['update_profile'] ?? false) {
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone'] ?? '');
        
        try {
            // Email kontrolü (kendisi hariç)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Bu email adresi zaten kullanımda!']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $phone, $user['id']])) {
                // Session'ı güncelle
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                
                echo json_encode(['success' => true, 'message' => 'Profil bilgileri başarıyla güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Profil güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Profil fotoğrafı yükleme
    if ($_POST['upload_avatar'] ?? false) {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['avatar']['type'], $allowed_types)) {
                echo json_encode(['success' => false, 'message' => 'Sadece JPG, PNG ve GIF dosyaları yükleyebilirsiniz!']);
                exit;
            }
            
            if ($_FILES['avatar']['size'] > $max_size) {
                echo json_encode(['success' => false, 'message' => 'Dosya boyutu 2MB\'dan küçük olmalıdır!']);
                exit;
            }
            
            // Dosya adını oluştur
            $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $extension;
            $upload_path = __DIR__ . '/uploads/avatars/';
            
            // Upload dizinini kontrol et
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0755, true);
            }
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path . $filename)) {
                // Eski avatarı sil
                if ($user['profile_image']) {
                    $old_avatar = $upload_path . basename($user['profile_image']);
                    if (file_exists($old_avatar)) {
                        unlink($old_avatar);
                    }
                }
                
                // Veritabanını güncelle
                $image_url = SITE_URL . '/uploads/avatars/' . $filename;
                $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                if ($stmt->execute([$image_url, $user['id']])) {
                    echo json_encode(['success' => true, 'message' => 'Profil fotoğrafı başarıyla yüklendi!', 'image_url' => $image_url]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Profil fotoğrafı güncelleme başarısız!']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Dosya yükleme hatası!']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Lütfen bir dosya seçin!']);
        }
        exit;
    }
}

require_once 'includes/header.php';
$page_title = "Profil Düzenle";
?>

<div class="container">
    <div class="row">
        <div class="col-md-4">
            <!-- Profil Kartı -->
            <div class="card">
                <div class="card-body text-center">
                    <div class="position-relative d-inline-block">
                        <img src="<?php echo $user['profile_image'] ?: 'https://via.placeholder.com/150x150/198754/ffffff?text=' . urlencode($user['username'][0]); ?>" 
                             alt="Profil Fotoğrafı" 
                             class="rounded-circle mb-3" 
                             width="150" 
                             height="150"
                             id="profileAvatar">
                        <button class="btn btn-sm btn-success position-absolute bottom-0 end-0 rounded-circle" 
                                style="width: 40px; height: 40px;"
                                data-bs-toggle="modal" 
                                data-bs-target="#avatarModal">
                            <i class="bi bi-camera"></i>
                        </button>
                    </div>
                    
                    <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                    <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
                    
                    <div class="d-grid gap-2">
                        <span class="badge bg-<?php echo $user['role_id'] == 1 ? 'danger' : ($user['role_id'] == 2 ? 'warning' : 'info'); ?>">
                            <?php echo htmlspecialchars($user['role_name'] ?? 'Kullanıcı'); ?>
                        </span>
                        
                        <?php if ($user['subscription_type'] == 'premium'): ?>
                            <span class="badge bg-warning">
                                <i class="bi bi-star-fill"></i> Premium Üye
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card-footer">
                    <small class="text-muted">
                        <i class="bi bi-calendar"></i> 
                        Üyelik: <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                    </small>
                    <br>
                    <small class="text-muted">
                        <i class="bi bi-clock"></i> 
                        Son Giriş: <?php echo $user['last_login'] ? date('d.m.Y H:i', strtotime($user['last_login'])) : 'İlk giriş'; ?>
                    </small>
                </div>
            </div>
            
            <!-- Hızlı İstatistikler -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Hızlı İstatistikler</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2">
                                <h5 class="text-success mb-1" id="driverCount">0</h5>
                                <small>Şoför</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2">
                                <h5 class="text-success mb-1" id="fieldCount">0</h5>
                                <small>Tarla</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <h5 class="text-success mb-1" id="taskCount">0</h5>
                                <small>Görev</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <h5 class="text-success mb-1" id="completedTaskCount">0</h5>
                                <small>Tamamlanan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- Profil Düzenleme Formu -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person-gear"></i> Profil Bilgileri</h5>
                </div>
                <div class="card-body">
                    <div id="profileAlert"></div>
                    
                    <form id="profileForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kullanıcı Adı</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                                    <div class="form-text">Kullanıcı adı değiştirilemez</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Rol</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['role_name'] ?? 'Kullanıcı'); ?>" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tam Ad *</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Adresi *</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Telefon</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+90 5__ ___ __ __">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Üyelik Türü</label>
                            <input type="text" class="form-control" value="<?php echo $user['subscription_type'] == 'premium' ? 'Premium Üyelik' : 'Ücretsiz Üyelik'; ?>" readonly>
                        </div>
                        
                        <?php if ($user['subscription_until']): ?>
                        <div class="mb-3">
                            <label class="form-label">Üyelik Bitiş Tarihi</label>
                            <input type="text" class="form-control" value="<?php echo date('d.m.Y', strtotime($user['subscription_until'])); ?>" readonly>
                        </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Profili Güncelle
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Güvenlik Kartı -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-check"></i> Güvenlik</h5>
                </div>
                <div class="card-body">
                    <p>Hesap güvenliğinizi artırmak için şifrenizi düzenli olarak güncelleyin.</p>
                    <a href="settings.php" class="btn btn-outline-success">
                        <i class="bi bi-key"></i> Şifre Değiştir
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Avatar Yükleme Modal -->
<div class="modal fade" id="avatarModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Profil Fotoğrafı Yükle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="avatarForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Fotoğraf Seçin</label>
                        <input type="file" name="avatar" class="form-control" accept="image/*" required>
                        <div class="form-text">
                            JPG, PNG veya GIF formatı<br>
                            Maksimum 2MB boyut
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-success">Yükle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const avatarModal = new bootstrap.Modal(document.getElementById('avatarModal'));
    
    // Profil formu
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('update_profile', '1');
        
        fetch('profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    });
    
    // Avatar formu
    document.getElementById('avatarForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('upload_avatar', '1');
        
        fetch('profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                document.getElementById('profileAvatar').src = data.image_url;
                avatarModal.hide();
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    });
    
    // İstatistikleri yükle
    loadUserStats();
    
    function loadUserStats() {
        // Burada kullanıcı istatistiklerini AJAX ile yükleyebilirsiniz
        // Şimdilik örnek değerler gösteriyoruz
        document.getElementById('driverCount').textContent = '<?php echo $user['max_drivers'] ?? 0; ?>';
        document.getElementById('fieldCount').textContent = '<?php echo $user['max_fields'] ?? 0; ?>';
        document.getElementById('taskCount').textContent = '0';
        document.getElementById('completedTaskCount').textContent = '0';
    }
    
    function showAlert(message, type) {
        const alertContainer = document.getElementById('profileAlert');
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

<?php require_once 'includes/footer.php'; ?>