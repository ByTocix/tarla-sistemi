<?php
// config.php
require_once 'functions.php';

// Session başlatma - sadece başlatılmamışsa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ob_start();

// Veritabanı bağlantısı
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'u927553505_tarla');
define('DB_USER', 'u927553505_tarla'); 
define('DB_PASS', 'U927553505_tarla');

// Sistem ayarları
define('SITE_URL', 'https://tarla.omerozbek.com');
define('SITE_PATH', __DIR__);
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 10485760);

// Hata ayıklama
define('DEBUG', true);
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Veritabanı bağlantısı
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    if (DEBUG) {
        error_log("✅ Veritabanı bağlantısı başarılı: " . DB_NAME);
    }
    
} catch(PDOException $e) {
    $error_message = "🚨 Veritabanı bağlantı hatası: " . $e->getMessage();
    error_log($error_message);
    
    if (DEBUG) {
        die($error_message);
    } else {
        die("Sistem bakımda, lütfen daha sonra tekrar deneyin.");
    }
}

// Otomatik class yükleme
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        include $file;
    }
});

// Güvenlik fonksiyonları - SADECE config.php'de tanımla
if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        if (empty($data)) return '';
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('json_response')) {
    function json_response($data, $status = 200) {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }
}

if (!function_exists('debug_log')) {
    function debug_log($message) {
        if (defined('DEBUG') && DEBUG) {
            error_log("DEBUG: " . $message);
        }
    }
}

// Alan hesaplama fonksiyonu
if (!function_exists('calculatePolygonArea')) {
    function calculatePolygonArea($coordinates) {
        if (count($coordinates) < 3) return 0;
        
        $area = 0;
        $num_points = count($coordinates);
        
        for ($i = 0; $i < $num_points; $i++) {
            $j = ($i + 1) % $num_points;
            $area += $coordinates[$i]['lng'] * $coordinates[$j]['lat'];
            $area -= $coordinates[$j]['lng'] * $coordinates[$i]['lat'];
        }
        
        $area = abs($area) / 2.0;
        $area_m2 = $area * 111319.9 * 111319.9;
        
        return round($area_m2 / 10000, 2);
    }
}
?>