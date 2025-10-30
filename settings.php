<?php
// settings.php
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
    
    if ($_POST['change_password'] ?? false) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validasyon
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            echo json_encode(['success' => false, 'message' => 'Tüm alanları doldurun!']);
            exit;
        }
        
        if ($new_password !== $confirm_password) {
            echo json_encode(['success' => false, 'message' => 'Yeni şifreler eşleşmiyor!']);
            exit;
        }
        
        if (strlen($new_password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Yeni şifre en az 6 karakter olmalıdır!']);
            exit;
        }
        
        // Mevcut şifreyi kontrol et
        if (!password_verify($current_password, $user['password_hash'])) {
            echo json_encode(['success' => false, 'message' => 'Mevcut şifre hatalı!']);
            exit;
        }
        
        try {
            // Yeni şifreyi hashle ve güncelle
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            
            if ($stmt->execute([$new_password_hash, $user['id']])) {
                echo json_encode(['success' => true, 'message' => 'Şifre başarıyla değiştirildi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Şifre değiştirme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Bildirim ayarları
    if ($_POST['update_notifications'] ?? false) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $push_notifications = isset($_POST['push_notifications']) ? 1 : 0;
        $task_alerts = isset($_POST['task_alerts']) ? 1 : 0;
        
        try {
            // Burada bildirim ayarlarını kaydedebilirsiniz
            // Şimdilik örnek bir mesaj döndürüyoruz
            echo json_encode(['success' => true, 'message' => 'Bildirim ayarları kaydedildi!']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

require_once 'includes/header.php';
$page_title = "Hesap Ayarları";
?>

<div class="container">
    <div class="row">
        <div class="col-md-3">
            <!-- Ayarlar Menüsü -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-gear"></i> Ayarlar</h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="#passwordSection" class="list-group-item list-group-item-action active" data-bs-toggle="list">
                        <i class="bi bi-key me-2"></i>Şifre Değiştir
                    </a>
                    <a href="#notificationsSection" class="list-group-item list-group-item-action" data-bs-toggle="list">
                        <i class="bi bi-bell me-2"></i>Bildirimler
                    </a>
                    <a href="#privacySection" class="list-group-item list-group-item-action" data-bs-toggle="list">
                        <i class="bi bi-shield me-2"></i>Gizlilik
                    </a>
                    <a href="#dangerSection" class="list-group-item list-group-item-action text-danger" data-bs-toggle="list">
                        <i class="bi bi-exclamation-triangle me-2"></i>Tehlikeli Bölge
                    </a>
                </div>
            </div>
            
            <!-- Hızlı Bilgiler -->
            <div class="card mt-4">
                <div class="card-body">
                    <h6 class="card-title">Hesap Bilgileri</h6>
                    <div class="mb-2">
                        <small class="text-muted">Kullanıcı Adı:</small><br>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Rol:</small><br>
                        <span class="badge bg-<?php echo $user['role_id'] == 1 ? 'danger' : ($user['role_id'] == 2 ? 'warning' : 'info'); ?>">
                            <?php echo htmlspecialchars($user['role_name'] ?? 'Kullanıcı'); ?>
                        </span>
                    </div>
                    <div>
                        <small class="text-muted">Üyelik:</small><br>
                        <span class="badge bg-<?php echo $user['subscription_type'] == 'premium' ? 'warning' : 'secondary'; ?>">
                            <?php echo $user['subscription_type'] == 'premium' ? 'Premium' : 'Ücretsiz'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-9">
            <!-- Ayarlar İçeriği -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-sliders"></i> Hesap Ayarları</h5>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <!-- Şifre Değiştir -->
                        <div class="tab-pane fade show active" id="passwordSection">
                            <h6 class="mb-3"><i class="bi bi-key"></i> Şifre Değiştir</h6>
                            <div id="passwordAlert"></div>
                            
                            <form id="passwordForm">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Mevcut Şifre *</label>
                                            <input type="password" name="current_password" class="form-control" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Yeni Şifre *</label>
                                            <input type="password" name="new_password" class="form-control" required minlength="6">
                                            <div class="form-text">En az 6 karakter</div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Yeni Şifre (Tekrar) *</label>
                                            <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                        </div>
                                        
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-check-circle"></i> Şifreyi Değiştir
                                        </button>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h6 class="card-title">Şifre Güvenlik İpuçları</h6>
                                                <ul class="small">
                                                    <li>En az 6 karakter kullanın</li>
                                                    <li>Büyük ve küçük harf kullanın</li>
                                                    <li>Rakam ve özel karakter ekleyin</li>
                                                    <li>Kişisel bilgilerinizi kullanmayın</li>
                                                    <li>Düzenli olarak değiştirin</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Bildirimler -->
                        <div class="tab-pane fade" id="notificationsSection">
                            <h6 class="mb-3"><i class="bi bi-bell"></i> Bildirim Ayarları</h6>
                            <div id="notificationsAlert"></div>
                            
                            <form id="notificationsForm">
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="email_notifications" id="emailNotifications" checked>
                                        <label class="form-check-label" for="emailNotifications">
                                            Email Bildirimleri
                                        </label>
                                    </div>
                                    <div class="form-text">Sistem güncellemeleri ve önemli bilgiler için email alın</div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="push_notifications" id="pushNotifications" checked>
                                        <label class="form-check-label" for="pushNotifications">
                                            Anlık Bildirimler
                                        </label>
                                    </div>
                                    <div class="form-text">Görev ve güncelleme bildirimleri</div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="task_alerts" id="taskAlerts" checked>
                                        <label class="form-check-label" for="taskAlerts">
                                            Görev Hatırlatıcıları
                                        </label>
                                    </div>
                                    <div class="form-text">Görev bitiş tarihi yaklaştığında hatırlat</div>
                                </div>
                                
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Ayarları Kaydet
                                </button>
                            </form>
                        </div>
                        
                        <!-- Gizlilik -->
                        <div class="tab-pane fade" id="privacySection">
                            <h6 class="mb-3"><i class="bi bi-shield-check"></i> Gizlilik Ayarları</h6>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                <strong>Gizlilik politikamız:</strong> Kişisel verileriniz güvende. 
                                Verileriniz sadece sistem işleyişi için kullanılır ve üçüncü şahıslarla paylaşılmaz.
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Profil Görünürlüğü</label>
                                <select class="form-select">
                                    <option value="public">Herkese Açık</option>
                                    <option value="private" selected>Sadece Ben</option>
                                    <option value="moderators">Moderator'lara Açık</option>
                                </select>
                                <div class="form-text">Profil bilgilerinizin kimler tarafından görülebileceğini belirleyin</div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="dataCollection" checked>
                                    <label class="form-check-label" for="dataCollection">
                                        Anonim kullanım verileri toplansın
                                    </label>
                                </div>
                                <div class="form-text">Sistem geliştirme için anonim kullanım verileri toplanır</div>
                            </div>
                            
                            <button class="btn btn-success" disabled>
                                <i class="bi bi-check-circle"></i> Gizlilik Ayarlarını Kaydet
                            </button>
                        </div>
                        
                        <!-- Tehlikeli Bölge -->
                        <div class="tab-pane fade" id="dangerSection">
                            <h6 class="mb-3 text-danger"><i class="bi bi-exclamation-triangle"></i> Tehlikeli Bölge</h6>
                            
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-octagon"></i>
                                <strong>Uyarı:</strong> Bu bölümdeki işlemler geri alınamaz. Lütfen dikkatli olun.
                            </div>
                            
                            <div class="card border-danger">
                                <div class="card-header bg-danger text-white">
                                    <h6 class="mb-0">Hesabı Sil</h6>
                                </div>
                                <div class="card-body">
                                    <p>Hesabınızı silmek istediğinizden emin misiniz? Bu işlem:</p>
                                    <ul>
                                        <li>Tüm kişisel verilerinizi silecek</li>
                                        <li>Tüm görev ve tarla bilgileriniz kaybolacak</li>
                                        <li>Bu işlem geri alınamaz</li>
                                    </ul>
                                    
                                    <?php if ($user['role_id'] == 1): ?>
                                        <div class="alert alert-warning">
                                            <i class="bi bi-shield-exclamation"></i>
                                            <strong>Admin hesabı:</strong> Admin hesabını silemezsiniz. 
                                            Lütfen önce başka bir admin'e yetki devri yapın.
                                        </div>
                                        <button class="btn btn-danger" disabled>
                                            <i class="bi bi-trash"></i> Hesabı Sil (Devre Dışı)
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-danger" id="deleteAccountBtn">
                                            <i class="bi bi-trash"></i> Hesabımı Sil
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Şifre formu
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('change_password', '1');
        
        fetch('settings.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            showAlert('passwordAlert', data.message, data.success ? 'success' : 'danger');
            
            if (data.success) {
                this.reset();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('passwordAlert', 'Bir hata oluştu!', 'danger');
        });
    });
    
    // Bildirim formu
    document.getElementById('notificationsForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('update_notifications', '1');
        
        fetch('settings.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            showAlert('notificationsAlert', data.message, data.success ? 'success' : 'danger');
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('notificationsAlert', 'Bir hata oluştu!', 'danger');
        });
    });
    
    // Hesap silme
    document.getElementById('deleteAccountBtn')?.addEventListener('click', function() {
        const username = '<?php echo $user['username']; ?>';
        
        if (confirm(`HESAP SİLME İŞLEMİ\n\n"${username}" kullanıcı adlı hesabınızı silmek istediğinizden emin misiniz?\n\nBU İŞLEM GERİ ALINAMAZ!`)) {
            if (prompt(`Lütfen hesabınızı silmek için "${username}" yazın:`) === username) {
                alert('Hesap silme işlemi şu anda devre dışıdır. Lütfen sistem yöneticisi ile iletişime geçin.');
            } else {
                alert('Kullanıcı adı eşleşmedi. İşlem iptal edildi.');
            }
        }
    });
    
    function showAlert(containerId, message, type) {
        const alertContainer = document.getElementById(containerId);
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