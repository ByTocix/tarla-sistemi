<?php
/**
 * Authentication System - UPDATED for existing database structure
 */

class Auth {
    private $pdo;
    private $user;
    
    public function __construct($pdo = null) {
        // Eğer PDO bağlantısı verilmezse global $pdo'yu kullan
        if ($pdo === null) {
            global $pdo;
        }
        
        // PDO bağlantı kontrolü
        if (!$pdo || !($pdo instanceof PDO)) {
            throw new Exception("Veritabanı bağlantısı kurulamadı!");
        }
        
        $this->pdo = $pdo;
        $this->user = null;
    }
    
    /**
     * Kullanıcı giriş işlemi - BASİT VE GÜVENLİ
     */
    public function login($username, $password) {
        error_log("Login attempt for username: " . $username);
        
        try {
            // Giriş bilgilerini doğrula
            if (empty($username) || empty($password)) {
                return [
                    'success' => false,
                    'message' => 'Kullanıcı adı ve şifre gereklidir!'
                ];
            }
            
            $username = sanitize_input($username);
            
            // BASİT SORGULAMA - önce sadece users tablosundan alalım
            $stmt = $this->pdo->prepare("
                SELECT 
                    u.*
                FROM users u 
                WHERE (u.username = :username OR u.email = :username)
                LIMIT 1
            ");
            
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                error_log("User not found: " . $username);
                return [
                    'success' => false,
                    'message' => 'Kullanıcı bulunamadı!'
                ];
            }
            
            error_log("User found: " . $user['username'] . " (ID: " . $user['id'] . ", Role ID: " . $user['role_id'] . ")");
            
            // Ban kontrolü
            if ($user['is_banned']) {
                $ban_info = "";
                if ($user['ban_until']) {
                    $ban_until = date('d.m.Y H:i', strtotime($user['ban_until']));
                    $ban_info = " Ban süresi: " . $ban_until;
                }
                if ($user['ban_reason']) {
                    $ban_info .= " Sebep: " . $user['ban_reason'];
                }
                
                error_log("User is banned: " . $user['id'] . $ban_info);
                return [
                    'success' => false,
                    'message' => 'Hesabınız banlanmış!' . $ban_info
                ];
            }
            
            // Aktiflik kontrolü
            if (!$user['is_active']) {
                error_log("User is not active: " . $user['id']);
                return [
                    'success' => false,
                    'message' => 'Hesabınız pasif durumda!'
                ];
            }
            
            // Şifre doğrulama - password_hash alanını kullanıyoruz
            if (!password_verify($password, $user['password_hash'])) {
                error_log("Password verification failed for user: " . $user['id']);
                return [
                    'success' => false,
                    'message' => 'Geçersiz şifre!'
                ];
            }
            
            error_log("✅ Password verified successfully");
            
            // Rol ismini almak için roles tablosuna bakalım
            $role_name = $this->getRoleName($user['role_id']);
            
            // Oturum başlat
            $this->startSession($user, $role_name);

            // ✅ YENİ: GİRİŞ LOGU KAYDET (sadece şoförler için - role_id = 3)
            if ($user['role_id'] == 3) {
                $this->logDriverLogin($user['id']);
            }
            
            // Son giriş tarihini güncelle
            $this->updateLastLogin($user['id']);
            
            error_log("✅ LOGIN SUCCESSFUL for user: " . $user['username']);
            
            return [
                'success' => true,
                'message' => 'Başarıyla giriş yapıldı!',
                'user' => $user
            ];
            
        } catch (PDOException $e) {
            error_log("Auth Login PDO Error: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Veritabanı hatası! Lütfen daha sonra tekrar deneyin.'
            ];
            
        } catch (Exception $e) {
            error_log("Auth Login General Error: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Sistem hatası! Lütfen daha sonra tekrar deneyin.'
            ];
        }
    }

    // ✅ YENİ: Şoför giriş logu fonksiyonu
    private function logDriverLogin($driver_id) {
    try {
        require_once __DIR__ . '/classes/DriverLogger.php';
        $driverLogger = new DriverLogger($this->pdo);
        $log_id = $driverLogger->logLogin($driver_id, null, null, 'Web girişi');
        
        if ($log_id) {
            error_log("✅ Driver login log created: " . $log_id);
        }
    } catch (Exception $e) {
        error_log("🚨 Driver login log error: " . $e->getMessage());
    }
    }
    
    /**
     * Rol ismini al
     */
    private function getRoleName($role_id) {
        try {
            // Roles tablosundan rol ismini al
            $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id = :role_id");
            $stmt->execute([':role_id' => $role_id]);
            $role = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($role) {
                // Hangi kolonun rol ismi olduğunu bulalım
                if (isset($role['name'])) return $role['name'];
                if (isset($role['role_name'])) return $role['role_name'];
                if (isset($role['title'])) return $role['title'];
            }
            
            // Rol bulunamazsa role_id'ye göre varsayılan değer
            $default_roles = [
                1 => 'Admin',
                2 => 'Moderatör', 
                3 => 'Kullanıcı'
            ];
            
            return $default_roles[$role_id] ?? 'Kullanıcı';
            
        } catch (PDOException $e) {
            error_log("Get Role Name Error: " . $e->getMessage());
            
            // Hata durumunda role_id'ye göre varsayılan değer
            $default_roles = [
                1 => 'Admin',
                2 => 'Moderatör',
                3 => 'Kullanıcı'
            ];
            
            return $default_roles[$role_id] ?? 'Kullanıcı';
        }
    }
    
   // auth.php dosyasında startSession fonksiyonuna şunu ekleyin:
    private function startSession($user, $role_name) {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Mevcut database yapısına göre session değişkenlerini ayarla
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = $user['role_id'];
    $_SESSION['role_name'] = $role_name;
    $_SESSION['role'] = $role_name; // Eski kod için compatibility
    $_SESSION['is_premium'] = ($user['subscription_type'] == 'premium');
    $_SESSION['is_active'] = $user['is_active'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    $this->user = $user;
    }
    
    /**
     * Son giriş tarihini güncelle
     */
    private function updateLastLogin($userId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET last_login = NOW() 
                WHERE id = :user_id
            ");
            
            $stmt->execute([':user_id' => $userId]);
            
        } catch (PDOException $e) {
            error_log("Last login update failed: " . $e->getMessage());
        }
    }
    
    /**
     * Giriş kontrolü
     */
    public function isLoggedIn() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            // Oturum zaman aşımı kontrolü (8 saat)
            if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 28800)) {
                $this->logout();
                return false;
            }
            return true;
        }
        
        return false;
    }
    
    /**
     * Kullanıcı bilgilerini getir
     */
    public function getUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        if ($this->user === null) {
            try {
                $stmt = $this->pdo->prepare("
                    SELECT u.*
                    FROM users u 
                    WHERE u.id = :user_id
                ");
                
                $stmt->execute([':user_id' => $_SESSION['user_id']]);
                $this->user = $stmt->fetch(PDO::FETCH_ASSOC);
                
            } catch (PDOException $e) {
                error_log("Get User Error: " . $e->getMessage());
                return null;
            }
        }
        
        return $this->user;
    }
    
    /**
     * Giriş kontrolü ve yönlendirme
     */
    public function checkAuth($redirectToLogin = true) {
        if (!$this->isLoggedIn() && $redirectToLogin) {
            header('Location: ' . SITE_URL . '/login.php');
            exit;
        }
        return $this->isLoggedIn();
    }
    
    /**
     * Kullanıcı çıkış işlemi
     */
    public function logout() {
        // Oturum değişkenlerini temizle
        $_SESSION = array();
        
        // Oturumu tamamen yok et
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        $this->user = null;
        
        return [
            'success' => true,
            'message' => 'Başarıyla çıkış yapıldı!'
        ];
    }
    
    /**
     * Yetki kontrolü
     */
    public function checkRole($requiredRole) {
        $user = $this->getUser();
        if (!$user) return false;
        
        // Role ID'ye göre kontrol
        $requiredRoleId = 3; // Default: user
        if ($requiredRole == 'moderator') $requiredRoleId = 2;
        if ($requiredRole == 'admin') $requiredRoleId = 1;
        
        return $user['role_id'] <= $requiredRoleId; // Küçük sayı daha yüksek yetki
    }
}
?>