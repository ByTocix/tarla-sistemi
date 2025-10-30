<?php
// includes/header2.php - TÜM MOBİL SAYFALAR İÇİN ORTAK HEADER

// Auth instance kontrolü ve oturum başlatma
if (!isset($auth)) {
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/auth.php';
    $auth = new Auth($pdo);
}

// Giriş kontrolü
if (!$auth->isLoggedIn()) {
    header('Location: ' . SITE_URL . '/login.php');
    exit;
}

// Kullanıcı bilgilerini al
$user = $auth->getUser();
if (!$user) {
    header('Location: ' . SITE_URL . '/login.php');
    exit;
}

// Session değişkenlerini güncelle
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role_id'] = $user['role_id'];

$page_title = $page_title ?? 'Tarla Takip Sistemi';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- SADECE GEREKLİ KÜTÜPHANELER -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        .navbar-brand { font-weight: 600; }
        .simple-navbar {
            background: #2d5016 !important;
            padding: 0.5rem 1rem;
        }
        .mobile-container {
            padding: 0;
            margin: 0;
            max-width: 100%;
        }
    </style>
</head>
<body style="margin: 0; padding: 0; overflow-x: hidden;">
    <!-- Basit Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark simple-navbar">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>/user/">
                <i class="bi bi-geo-alt-fill me-2"></i>Tarla Takip
            </a>
            
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text">
                                <small class="text-muted">Rol:</small><br>
                                <span class="badge bg-success">Şoför</span>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo SITE_URL; ?>/user/">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo SITE_URL; ?>/user/fields.php">
                                <i class="bi bi-map me-2"></i>Tarlalarım
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo SITE_URL; ?>/user/tasks.php">
                                <i class="bi bi-list-task me-2"></i>İşlerim
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo SITE_URL; ?>/user/konum_takip.php">
                                <i class="bi bi-geo-alt me-2"></i>Konum Takip
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Çıkış Yap
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- ANA İÇERİK - CONTAINER YOK -->
    <div class="mobile-container">