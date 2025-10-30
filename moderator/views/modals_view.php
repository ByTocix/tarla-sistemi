<?php
// moderator/views/modals_view.php

// Tarla sahipleri listesi
$owners = $pdo->prepare("
    SELECT id, full_name 
    FROM field_owners 
    WHERE created_by = ? 
    ORDER BY full_name
");
$owners->execute([$user_id]);
$owner_list = $owners->fetchAll();

// Ürün grupları listesi
$product_groups = $pdo->prepare("
    SELECT id, name, color 
    FROM product_groups 
    WHERE created_by = ? AND is_active = 1 
    ORDER BY name
");
$product_groups->execute([$user_id]);
$product_group_list = $product_groups->fetchAll();

// İl, ilçe, mahalle listeleri
$cities = $pdo->query("SELECT id, name FROM cities ORDER BY name")->fetchAll();
$districts = $pdo->query("SELECT id, city_id, name FROM districts ORDER BY name")->fetchAll();
$neighborhoods = $pdo->query("SELECT id, district_id, name FROM neighborhoods ORDER BY name")->fetchAll();
?>

<!-- Yeni Tarla Ekleme Modal -->
<div class="modal fade" id="addFieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Tarla Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if (!$can_add_field): ?>
                    <div class="alert alert-warning text-center">
                        <i class="bi bi-exclamation-triangle display-4"></i>
                        <h4 class="mt-3">Tarla Ekleme Limiti Doldu!</h4>
                        <p>Maksimum <?php echo $max_fields; ?> tarla ekleyebilirsiniz.</p>
                        <p>Premium üyelik ile limitinizi artırabilirsiniz.</p>
                    </div>
                <?php else: ?>
                    <!-- Seçim Butonları -->
                    <div class="row text-center mb-4">
                        <div class="col-md-6 mb-3">
                            <button class="btn btn-outline-primary w-100 py-3" id="manualDrawBtn">
                                <i class="bi bi-pencil-square display-6"></i><br>
                                <strong>Haritadan Çizerek Ekle</strong><br>
                                <small>El ile tarla çizimi</small>
                            </button>
                        </div>
                        <div class="col-md-6 mb-3">
                            <button class="btn btn-outline-success w-100 py-3" id="kmlUploadBtn">
                                <i class="bi bi-file-earmark-arrow-up display-6"></i><br>
                                <strong>KML Dosyası ile Ekle</strong><br>
                                <small>TKGM veya diğer KML formatları</small>
                            </button>
                        </div>
                    </div>

                    <!-- Manuel Çizim Formu (Başlangıçta gizli) -->
                    <div id="manualDrawForm" class="d-none">
                        <hr>
                        <h6><i class="bi bi-pencil-square"></i> Haritadan Çizim</h6>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Haritada tarla sınırlarını çizin. En az 3 nokta gereklidir.
                        </div>
                        <div id="drawingMap" style="height: 300px; width: 100%; border: 1px solid #ddd; border-radius: 5px;" class="mb-3"></div>
                        <div class="d-flex gap-2 mb-3">
                            <button class="btn btn-sm btn-outline-danger" id="clearDrawingBtn">
                                <i class="bi bi-eraser"></i> Çizimi Temizle
                            </button>
                            <button class="btn btn-sm btn-outline-success" id="finishDrawingBtn">
                                <i class="bi bi-check-circle"></i> Çizimi Tamamla
                            </button>
                        </div>
                        
                        <form id="manualFieldForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Tarla Adı *</label>
                                        <input type="text" name="name" class="form-control" required placeholder="Örnek: 146/2">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Hesaplanan Alan</label>
                                        <div class="input-group">
                                            <input type="text" id="calculatedArea" class="form-control" readonly>
                                            <span class="input-group-text">ha</span>
                                        </div>
                                        <small class="text-muted">Otomatik hesaplanır</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">İl *</label>
                                        <select name="il" class="form-select" required>
                                            <option value="">İl Seçin</option>
                                            <?php foreach ($cities as $city): ?>
                                                <option value="<?php echo htmlspecialchars($city['name']); ?>">
                                                    <?php echo htmlspecialchars($city['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">İlçe *</label>
                                        <select name="ilce" class="form-select" required>
                                            <option value="">İlçe Seçin</option>
                                            <?php foreach ($districts as $district): ?>
                                                <option value="<?php echo htmlspecialchars($district['name']); ?>">
                                                    <?php echo htmlspecialchars($district['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Mahalle</label>
                                        <select name="mahalle" class="form-select">
                                            <option value="">Mahalle Seçin</option>
                                            <?php foreach ($neighborhoods as $neighborhood): ?>
                                                <option value="<?php echo htmlspecialchars($neighborhood['name']); ?>">
                                                    <?php echo htmlspecialchars($neighborhood['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            
                            <!-- Ürün Grubu -->
<div class="mb-3">
    <label class="form-label">Ürün Grubu</label>
    <select name="product_group_id" class="form-select" id="kmlProductGroup">
        <option value="0">Ürün Grubu Seçin</option>
        <?php foreach ($product_group_list as $group): ?>
            <option value="<?php echo $group['id']; ?>" data-color="<?php echo $group['color']; ?>">
                <?php echo htmlspecialchars($group['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <div class="form-text">
        <a href="product_groups.php" target="_blank" class="text-decoration-none">
            <i class="bi bi-plus-circle"></i> Yeni ürün grubu eklemek için tıklayın
        </a>
    </div>
</div>
                            
                            <!-- Tarla Sahipliği -->
                            <div class="mb-3">
                                <label class="form-label">Tarla Durumu</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="is_rented" id="owned" value="0" checked>
                                        <label class="form-check-label" for="owned">Kendi Tarlam</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="is_rented" id="rented" value="1">
                                        <label class="form-check-label" for="rented">Kiralık Tarla</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3 d-none" id="ownerSelection">
                                <label class="form-label">Tarla Sahibi</label>
                                <div class="input-group">
                                    <select name="owner_id" class="form-select" id="manualOwnerSelect">
                                        <option value="0">Tarla Sahibi Seçin</option>
                                        <?php foreach ($owner_list as $owner): ?>
                                            <option value="<?php echo $owner['id']; ?>">
                                                <?php echo htmlspecialchars($owner['full_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addOwnerModal">
                                        <i class="bi bi-person-plus"></i> Yeni Ekle
                                    </button>
                                </div>
                            </div>
                            
                            <input type="hidden" name="coordinates" id="manualCoordinates">
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Tarlayı Kaydet
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- KML Yükleme Formu (Başlangıçta gizli) -->
                    <div id="kmlUploadForm" class="d-none">
                        <hr>
                        <h6><i class="bi bi-file-earmark-arrow-up"></i> KML Dosyası Yükle</h6>
                        
                        <form id="kmlFieldForm">
                            <div class="mb-3">
                                <label class="form-label">KML Dosyası *</label>
                                <input type="file" class="form-control" id="kmlFile" accept=".kml" required>
                                <div class="form-text">TKGM veya diğer KML formatlarını yükleyebilirsiniz</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Tarla Adı (Opsiyonel)</label>
                                <input type="text" name="field_name" class="form-control" placeholder="KML'den otomatik alınacak">
                                <div class="form-text">Boş bırakılırsa KML dosyasındaki isim kullanılacak</div>
                            </div>
                            
                            <!-- KML Önizleme -->
                            <div id="kmlPreview" class="d-none">
                                <hr>
                                <h6><i class="bi bi-eye"></i> KML Önizleme</h6>
                                <div id="kmlPreviewMap" style="height: 200px; width: 100%; border: 1px solid #ddd; border-radius: 5px;" class="mb-3"></div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Alan:</strong> <span id="previewArea">0 ha</span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Koordinat Sayısı:</strong> <span id="previewPoints">0</span>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-md-6">
                                        <strong>Ada:</strong> <span id="previewAda">-</span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Parsel:</strong> <span id="previewParsel">-</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Konum Bilgileri -->
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">İl</label>
                                        <select name="il" class="form-select" id="kmlIl">
                                            <option value="">İl Seçin</option>
                                            <?php foreach ($cities as $city): ?>
                                                <option value="<?php echo htmlspecialchars($city['name']); ?>">
                                                    <?php echo htmlspecialchars($city['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">İlçe</label>
                                        <select name="ilce" class="form-select" id="kmlIlce">
                                            <option value="">İlçe Seçin</option>
                                            <?php foreach ($districts as $district): ?>
                                                <option value="<?php echo htmlspecialchars($district['name']); ?>">
                                                    <?php echo htmlspecialchars($district['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Mahalle</label>
                                        <select name="mahalle" class="form-select" id="kmlMahalle">
                                            <option value="">Mahalle Seçin</option>
                                            <?php foreach ($neighborhoods as $neighborhood): ?>
                                                <option value="<?php echo htmlspecialchars($neighborhood['name']); ?>">
                                                    <?php echo htmlspecialchars($neighborhood['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Ürün Grubu -->
                            <div class="mb-3">
                                <label class="form-label">Ürün Grubu</label>
                                <select name="product_group_id" class="form-select" id="kmlProductGroup">
                                    <option value="0">Ürün Grubu Seçin</option>
                                    <?php foreach ($product_group_list as $group): ?>
                                        <option value="<?php echo $group['id']; ?>" data-color="<?php echo $group['color']; ?>">
                                            <?php echo htmlspecialchars($group['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Tarla Sahipliği -->
                            <div class="mb-3">
                                <label class="form-label">Tarla Durumu</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="is_rented" id="kml_owned" value="0" checked>
                                        <label class="form-check-label" for="kml_owned">Kendi Tarlam</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="is_rented" id="kml_rented" value="1">
                                        <label class="form-check-label" for="kml_rented">Kiralık Tarla</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3 d-none" id="kmlOwnerSelection">
                                <label class="form-label">Tarla Sahibi</label>
                                <div class="input-group">
                                    <select name="owner_id" class="form-select" id="kmlOwnerSelect">
                                        <option value="0">Tarla Sahibi Seçin</option>
                                        <?php foreach ($owner_list as $owner): ?>
                                            <option value="<?php echo $owner['id']; ?>">
                                                <?php echo htmlspecialchars($owner['full_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addOwnerModal">
                                        <i class="bi bi-person-plus"></i> Yeni Ekle
                                    </button>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> KML'den Tarla Ekle
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Sahip Ekleme Modal -->
<div class="modal fade" id="addOwnerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Tarla Sahibi Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addOwnerForm">
                    <div class="mb-3">
                        <label class="form-label">Ad Soyad *</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon</label>
                        <input type="tel" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">E-posta</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adres</label>
                        <textarea name="address" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-success" id="saveOwnerBtn">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- Tarla Silme Onay Modal -->
<div class="modal fade" id="deleteFieldModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tarla Silme Onayı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong id="deleteFieldName"></strong> isimli tarlayı silmek istediğinizden emin misiniz?</p>
                <p class="text-danger"><small>Bu işlem geri alınamaz! Tarlaya ait tüm veriler (koordinatlar, görevler vb.) silinecektir.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Sil</button>
            </div>
        </div>
    </div>
</div>