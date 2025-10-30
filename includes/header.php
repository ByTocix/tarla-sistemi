<?php
// includes/header.php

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

// Session değişkenlerini güncelle (eski kodla uyumluluk için)
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role_id'] = $user['role_id'];
$_SESSION['role_name'] = $_SESSION['role_name'] ?? 'Kullanıcı'; // Auth'tan geliyor
$_SESSION['role'] = $_SESSION['role_name']; // Eski kod için compatibility

// Role mapping
$role_mapping = [
    1 => ['name' => 'Admin', 'menu' => 'admin'],
    2 => ['name' => 'Moderatör', 'menu' => 'moderator'], 
    3 => ['name' => 'Kullanıcı', 'menu' => 'user']
];

$current_role = $role_mapping[$_SESSION['role_id']] ?? $role_mapping[3];
$_SESSION['role_name'] = $current_role['name'];

$page_title = $page_title ?? 'Tarla Takip Sistemi';
?>
<!DOCTYPE html>
<html lang="tr" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    
    <style>
        .navbar-brand { font-weight: 600; }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-2px); }
        .dropdown-menu { min-width: 200px; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>/">
                <i class="bi bi-geo-alt-fill me-2"></i>Tarla Takip
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if ($_SESSION['role_id'] == 1): ?>
                        <!-- Admin Menu -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/ban_management.php">
                                <i class="bi bi-shield-lock me-1"></i>Ban Yönetimi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/premium_management.php">
                                <i class="bi bi-star-fill me-1"></i>Premium Yönetim
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/users.php">
                                <i class="bi bi-people me-1"></i>Kullanıcılar
                            </a>
                        </li>

                    <?php elseif ($_SESSION['role_id'] == 2): ?>
                        <!-- Moderator Menu -->
                        

                           

    <!-- Moderator Menu -->
    <li class="nav-item">
        <a class="nav-link" href="<?php echo SITE_URL; ?>/moderator/">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="<?php echo SITE_URL; ?>/moderator/fields.php">
            <i class="bi bi-map me-1"></i>Tarlalarım
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="<?php echo SITE_URL; ?>/moderator/drivers.php">
            <i class="bi bi-people me-1"></i>Şoförlerim
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="<?php echo SITE_URL; ?>/moderator/tasks.php">
            <i class="bi bi-list-task me-1"></i>Görevler
        </a>
    </li>
    <!-- YENİ: Log Menüsü -->
    <li class="nav-item">
        <a class="nav-link" href="<?php echo SITE_URL; ?>/moderator/driver_logs.php">
            <i class="bi bi-clock-history me-1"></i>Loglar
        </a>
    </li>





                    <?php else: ?>
                        <!-- User Menu -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/user/">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/user/fields.php">
                                <i class="bi bi-map me-1"></i>Tarlalarım
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/user/tasks.php">
                                <i class="bi bi-list-task me-1"></i>İşlerim
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/user/konum_takip.php">
                                <i class="bi bi-person-circle me-1"></i>Konum Takip
                            </a>
                        </li>
                        
                    <?php endif; ?>
                </ul>
                
                <!-- User Menu -->
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                            <?php if (($_SESSION['is_premium'] ?? false) || ($user['subscription_type'] ?? 'free') == 'premium'): ?>
                                <span class="badge bg-warning ms-1"><i class="bi bi-star-fill"></i> Premium</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text">
                                    <small class="text-muted">Kullanıcı Adı:</small><br>
                                    <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                                </span>
                            </li>
                            <li>
                                <span class="dropdown-item-text">
                                    <small class="text-muted">Rol:</small><br>
                                    <span class="badge bg-success"><?php echo htmlspecialchars($_SESSION['role_name']); ?></span>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>/profile.php">
                                    <i class="bi bi-person me-2"></i>Profil Düzenle
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>/settings.php">
                                    <i class="bi bi-gear me-2"></i>Ayarlar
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
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                
                <?php if (isset($breadcrumbs)): ?>
                    <?php foreach ($breadcrumbs as $breadcrumb): ?>
                        <li class="breadcrumb-item <?php echo $breadcrumb['active'] ? 'active' : ''; ?>">
                            <?php if (!$breadcrumb['active']): ?>
                                <a href="<?php echo $breadcrumb['url']; ?>" class="text-success"><?php echo $breadcrumb['title']; ?></a>
                            <?php else: ?>
                                <?php echo $breadcrumb['title']; ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ol>
        </nav>

        <div id="alerts-container">
            <!-- Dinamik alert mesajları buraya gelecek -->
            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- AJAX Loading -->
        <div id="loading" class="text-center d-none">
            <div class="spinner-border text-success" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2 text-muted">İşlem yapılıyor, lütfen bekleyin...</p>
        </div>