<?php
// logout.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/classes/DriverLogger.php';

try {
    // Auth instance oluştur
    $auth = new Auth($pdo);
    
    // ✅ YENİ: ÇIKIŞ YAPMADAN ÖNCE LOG KAYDET (sadece şoförler için)
    if (isset($_SESSION['user_id']) && isset($_SESSION['role_id']) && $_SESSION['role_id'] == 3) {
        $driverLogger = new DriverLogger($pdo);
        $driverLogger->logLogout($_SESSION['user_id'], null, null, 'Web çıkışı');
    }
    
    // Çıkış yap
    $result = $auth->logout();
    
    // Başarı mesajı ile login sayfasına yönlendir
    header('Location: /login.php?message=' . urlencode($result['message']));
    exit;
    
} catch (Exception $e) {
    // Hata durumunda direkt login sayfasına yönlendir
    header('Location: /login.php?message=Çıkış yapıldı');
    exit;
}
?>
