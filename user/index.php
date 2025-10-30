<?php
// user/index.php - SADELEŞTİRİLMİŞ MOBİL DASHBOARD
require_once '../includes/config.php';
require_once '../includes/auth.php';

// User yetkisi kontrolü
if ($_SESSION['role_id'] != 3) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Şoför Paneli";

// Basit veri sorguları
try {
    // Toplam tarla sayısı
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_fields 
        FROM fields f 
        JOIN farms fa ON f.farm_id = fa.id 
        WHERE fa.owner_id = (SELECT created_by FROM users WHERE id = ?) 
        AND f.is_active = 1
    ");
    $stmt->execute([$user_id]);
    $total_fields = $stmt->fetchColumn();
    
    // Aktif görev sayısı
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as active_tasks 
        FROM tasks 
        WHERE driver_id = ? AND status = 'in_progress'
    ");
    $stmt->execute([$user_id]);
    $active_tasks = $stmt->fetchColumn();
    
    // Bekleyen görev sayısı
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as pending_tasks 
        FROM tasks 
        WHERE driver_id = ? AND status = 'pending'
    ");
    $stmt->execute([$user_id]);
    $pending_tasks = $stmt->fetchColumn();

} catch (PDOException $e) {
    $total_fields = $active_tasks = $pending_tasks = 0;
    error_log("Dashboard error: " . $e->getMessage());
}

// YENİ HEADER KULLAN
require_once '../includes/header2.php';
?>

<style>
    .stat-card {
        border-radius: 12px;
        transition: transform 0.2s;
    }
    .stat-card:hover {
        transform: translateY(-2px);
    }
    .action-btn {
        height: 80px;
        border-radius: 12px;
        border: none;
        transition: all 0.3s ease;
    }
    .action-btn:hover {
        transform: scale(1.05);
    }
    .quick-stats {
        background: linear-gradient(135deg, #2d5016, #3a6520);
        color: white;
        border-radius: 12px;
    }
</style>

<!-- SADE DASHBOARD -->
<div class="p-3">
    
    <!-- HOŞGELDİN MESAJI -->
    <div class="quick-stats p-3 mb-3">
        <h5 class="mb-1">👋 Hoş Geldin, <?php echo explode(' ', $_SESSION['full_name'])[0]; ?>!</h5>
        <p class="mb-0 small opacity-75">Bugün <?php echo date('d.m.Y'); ?></p>
    </div>

    <!-- HIZLI İSTATİSTİKLER -->
    <div class="row g-2 mb-4">
        <div class="col-4">
            <div class="stat-card bg-primary text-white text-center p-2">
                <h6 class="mb-0"><?php echo $total_fields; ?></h6>
                <small class="opacity-75">Tarla</small>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card bg-success text-white text-center p-2">
                <h6 class="mb-0"><?php echo $active_tasks; ?></h6>
                <small class="opacity-75">Aktif</small>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card bg-warning text-white text-center p-2">
                <h6 class="mb-0"><?php echo $pending_tasks; ?></h6>
                <small class="opacity-75">Bekleyen</small>
            </div>
        </div>
    </div>

    <!-- HIZLI AKSİYON BUTONLARI -->
    <div class="row g-2 mb-4">
        <div class="col-6">
            <a href="tasks.php" class="btn btn-primary action-btn w-100 d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-list-task fs-2 mb-1"></i>
                <small>İşlerim</small>
            </a>
        </div>
        <div class="col-6">
            <a href="fields.php" class="btn btn-success action-btn w-100 d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-map fs-2 mb-1"></i>
                <small>Harita</small>
            </a>
        </div>
    </div>

    <!-- İKİNCİ BUTON SATIRI -->
    <div class="row g-2 mb-4">
        <div class="col-6">
            <a href="add_task.php" class="btn btn-info action-btn w-100 d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-plus-circle fs-2 mb-1"></i>
                <small>İş Ekle</small>
            </a>
        </div>
        <div class="col-6">
            <a href="konum_takip.php" class="btn btn-secondary action-btn w-100 d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-geo-alt fs-2 mb-1"></i>
                <small>Konum</small>
            </a>
        </div>
    </div>

    <!-- BOŞ DURUM -->
    <?php if ($total_fields == 0 && $active_tasks == 0 && $pending_tasks == 0): ?>
    <div class="text-center py-4 text-muted">
        <i class="bi bi-inbox display-4"></i>
        <p class="mt-3">Henüz tarla veya iş bulunmuyor</p>
        <p class="small">Moderatörünüz sizi bir tarlaya atadığında burada görünecek</p>
    </div>
    <?php endif; ?>

    <!-- HIZLI İPUCU -->
    <div class="card border-0 bg-light">
        <div class="card-body text-center py-3">
            <small class="text-muted">
                <i class="bi bi-lightbulb"></i> 
                Tarlalarınızı haritada görmek için "Harita" butonuna tıklayın
            </small>
        </div>
    </div>

</div>

<?php
// YENİ FOOTER KULLAN
require_once '../includes/footer2.php';
?>