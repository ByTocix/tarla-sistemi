<?php
// admin/index.php
require_once '../includes/header.php';

// Admin yetkisi kontrolü
if ($_SESSION['role_id'] != 1) {
    header('Location: /unauthorized.php');
    exit;
}
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="h3 mb-4">Admin Paneli</h1>
            
            <div class="alert alert-success">
                <h4><i class="bi bi-shield-check"></i> Admin Yetkileri</h4>
                <p>Hoş geldiniz, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-people display-4 text-success"></i>
                            <h5 class="card-title mt-2">Kullanıcılar</h5>
                            <p class="card-text">Kullanıcıları yönet</p>
                            <a href="users.php" class="btn btn-success">Yönet</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-shield-lock display-4 text-warning"></i>
                            <h5 class="card-title mt-2">Ban Yönetimi</h5>
                            <p class="card-text">Kullanıcı banları</p>
                            <a href="ban_management.php" class="btn btn-warning">Yönet</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-star-fill display-4 text-info"></i>
                            <h5 class="card-title mt-2">Premium</h5>
                            <p class="card-text">Premium üyelikler</p>
                            <a href="premium_management.php" class="btn btn-info">Yönet</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-graph-up display-4 text-primary"></i>
                            <h5 class="card-title mt-2">Raporlar</h5>
                            <p class="card-text">Sistem raporları</p>
                            <a href="reports.php" class="btn btn-primary">Görüntüle</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>