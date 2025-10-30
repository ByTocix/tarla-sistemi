<?php
// moderator/product_groups.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// AJAX istekleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Yeni ürün grubu ekleme
    if ($_POST['add_product_group'] ?? false) {
        $name = sanitize_input($_POST['name'] ?? '');
        $color = sanitize_input($_POST['color'] ?? '#3388ff');
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Ürün grubu adı gereklidir!']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO product_groups (name, color, created_by) 
                VALUES (?, ?, ?)
            ");
            
            if ($stmt->execute([$name, $color, $user_id])) {
                $group_id = $pdo->lastInsertId();
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Ürün grubu başarıyla eklendi!',
                    'group_id' => $group_id
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Ürün grubu eklenemedi!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Ürün grubu düzenleme
    if ($_POST['edit_product_group'] ?? false) {
        $group_id = intval($_POST['group_id']);
        $name = sanitize_input($_POST['name'] ?? '');
        $color = sanitize_input($_POST['color'] ?? '#3388ff');
        
        try {
            // Yetki kontrolü
            $check_stmt = $pdo->prepare("SELECT id FROM product_groups WHERE id = ? AND created_by = ?");
            $check_stmt->execute([$group_id, $user_id]);
            if (!$check_stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                UPDATE product_groups 
                SET name = ?, color = ? 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$name, $color, $group_id])) {
                echo json_encode(['success' => true, 'message' => 'Ürün grubu güncellendi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Ürün grubu silme
    if ($_POST['delete_product_group'] ?? false) {
        $group_id = intval($_POST['group_id']);
        
        try {
            // Yetki kontrolü
            $check_stmt = $pdo->prepare("SELECT id FROM product_groups WHERE id = ? AND created_by = ?");
            $check_stmt->execute([$group_id, $user_id]);
            if (!$check_stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
                exit;
            }
            
            // Bu gruba ait tarla var mı kontrol et
            $field_check = $pdo->prepare("SELECT COUNT(*) FROM fields WHERE product_group_id = ?");
            $field_check->execute([$group_id]);
            $field_count = $field_check->fetchColumn();
            
            if ($field_count > 0) {
                echo json_encode(['success' => false, 'message' => 'Bu ürün grubuna ait tarlalar var! Önce tarlaları başka gruba taşıyın.']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE product_groups SET is_active = 0 WHERE id = ?");
            if ($stmt->execute([$group_id])) {
                echo json_encode(['success' => true, 'message' => 'Ürün grubu silindi!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Silme başarısız!']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        }
        exit;
    }
}

require_once '../includes/header.php';
$page_title = "Ürün Grupları Yönetimi";

// Ürün gruplarını getir
$product_groups = $pdo->prepare("
    SELECT pg.*, COUNT(f.id) as field_count 
    FROM product_groups pg 
    LEFT JOIN fields f ON pg.id = f.product_group_id 
    WHERE pg.created_by = ? AND pg.is_active = 1 
    GROUP BY pg.id 
    ORDER BY pg.name
");
$product_groups->execute([$user_id]);
$groups = $product_groups->fetchAll();
?>

<div class="container">
    <h1>🌱 Ürün Grupları Yönetimi</h1>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Ürün Grupları</h5>
                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addProductGroupModal">
                        <i class="bi bi-plus-circle"></i> Yeni Grup
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($groups)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-tags display-1 text-muted"></i>
                            <p class="text-muted mt-3">Henüz ürün grubu eklenmemiş</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Grup Adı</th>
                                        <th>Renk</th>
                                        <th>Tarla Sayısı</th>
                                        <th>Oluşturulma</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($groups as $group): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($group['name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge" style="background-color: <?php echo $group['color']; ?>; color: white;">
                                                <?php echo $group['color']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $group['field_count']; ?> tarla</span>
                                        </td>
                                        <td>
                                            <small><?php echo date('d.m.Y', strtotime($group['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary edit-group-btn" 
                                                        data-groupid="<?php echo $group['id']; ?>"
                                                        data-groupname="<?php echo htmlspecialchars($group['name']); ?>"
                                                        data-groupcolor="<?php echo $group['color']; ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($group['field_count'] == 0): ?>
                                                    <button class="btn btn-outline-danger delete-group-btn" 
                                                            data-groupid="<?php echo $group['id']; ?>"
                                                            data-groupname="<?php echo htmlspecialchars($group['name']); ?>">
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
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Bilgilendirme</h5>
                </div>
                <div class="card-body">
                    <p><strong>Ürün Grupları Nedir?</strong></p>
                    <ul>
                        <li>Tarlalarınızı gruplayın</li>
                        <li>Haritada renklerle ayırt edin</li>
                        <li>Raporlamada kolaylık sağlayın</li>
                    </ul>
                    <p class="text-muted"><small>Örnek: Buğday, Ayçiçek, Mısır, Nohut vb.</small></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ürün Grubu Ekleme Modal -->
<div class="modal fade" id="addProductGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Ürün Grubu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addProductGroupForm">
                    <div class="mb-3">
                        <label class="form-label">Grup Adı *</label>
                        <input type="text" name="name" class="form-control" required placeholder="Örnek: Buğday">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Renk *</label>
                        <input type="color" name="color" class="form-control form-control-color" value="#3388ff" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-success" id="saveProductGroupBtn">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- Ürün Grubu Düzenleme Modal -->
<div class="modal fade" id="editProductGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ürün Grubu Düzenle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editProductGroupForm">
                    <input type="hidden" name="group_id" id="editGroupId">
                    <div class="mb-3">
                        <label class="form-label">Grup Adı *</label>
                        <input type="text" name="name" id="editGroupName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Renk *</label>
                        <input type="color" name="color" id="editGroupColor" class="form-control form-control-color" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="updateProductGroupBtn">Güncelle</button>
            </div>
        </div>
    </div>
</div>

<script>
// Ürün grubu yönetimi JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Yeni grup ekleme
    document.getElementById('saveProductGroupBtn')?.addEventListener('click', function() {
        const formData = new FormData(document.getElementById('addProductGroupForm'));
        formData.append('add_product_group', '1');
        
        fetch('product_groups.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('addProductGroupModal')).hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    });

    // Grup düzenleme
    document.querySelectorAll('.edit-group-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const groupId = this.getAttribute('data-groupid');
            const groupName = this.getAttribute('data-groupname');
            const groupColor = this.getAttribute('data-groupcolor');
            
            document.getElementById('editGroupId').value = groupId;
            document.getElementById('editGroupName').value = groupName;
            document.getElementById('editGroupColor').value = groupColor;
            
            const modal = new bootstrap.Modal(document.getElementById('editProductGroupModal'));
            modal.show();
        });
    });

    // Grup güncelleme
    document.getElementById('updateProductGroupBtn')?.addEventListener('click', function() {
        const formData = new FormData(document.getElementById('editProductGroupForm'));
        formData.append('edit_product_group', '1');
        
        fetch('product_groups.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('editProductGroupModal')).hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Bir hata oluştu!', 'danger');
        });
    });

    // Grup silme
    document.querySelectorAll('.delete-group-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const groupId = this.getAttribute('data-groupid');
            const groupName = this.getAttribute('data-groupname');
            
            if (confirm(groupName + ' grubunu silmek istediğinizden emin misiniz?')) {
                const formData = new FormData();
                formData.append('delete_product_group', '1');
                formData.append('group_id', groupId);
                
                fetch('product_groups.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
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
                    showAlert('Bir hata oluştu!', 'danger');
                });
            }
        });
    });
});

function showAlert(message, type) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alert);
    
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}
</script>

<?php require_once '../includes/footer.php'; ?>