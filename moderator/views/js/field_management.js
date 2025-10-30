// moderator/views/js/field_management.js

// Manuel form gönderimi
document.getElementById('manualFieldForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    submitManualFieldForm();
});

// KML form gönderimi
document.getElementById('kmlFieldForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    submitKMLFieldForm();
});

// Tarla sahipliği değişikliği - SADECE bir kez tanımla
document.querySelectorAll('input[name="is_rented"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const ownerSelection = document.getElementById('ownerSelection');
        const kmlOwnerSelection = document.getElementById('kmlOwnerSelection');
        
        if (this.value === '1') {
            if (ownerSelection) ownerSelection.classList.remove('d-none');
            if (kmlOwnerSelection) kmlOwnerSelection.classList.remove('d-none');
        } else {
            if (ownerSelection) ownerSelection.classList.add('d-none');
            if (kmlOwnerSelection) kmlOwnerSelection.classList.add('d-none');
        }
    });
});

// Global değişkenler
let fieldsMap, drawingMap, kmlPreviewMap;
let drawnItems = new L.FeatureGroup();
let currentFieldCoordinates = [];
let currentFieldIdToDelete = null;

document.addEventListener('DOMContentLoaded', function() {
    initEventListeners();
});

function initEventListeners() {
    // Harita göster/gizle
    document.getElementById('showMapBtn')?.addEventListener('click', function() {
        document.getElementById('mapContainer').classList.remove('d-none');
        initFieldsMap();
    });

    document.getElementById('hideMapBtn')?.addEventListener('click', function() {
        document.getElementById('mapContainer').classList.add('d-none');
    });

    // Tarla ekleme seçenekleri
    document.getElementById('manualDrawBtn')?.addEventListener('click', function() {
        document.getElementById('manualDrawForm').classList.remove('d-none');
        document.getElementById('kmlUploadForm').classList.add('d-none');
        initDrawingMap();
    });

    document.getElementById('kmlUploadBtn')?.addEventListener('click', function() {
        document.getElementById('manualDrawForm').classList.add('d-none');
        document.getElementById('kmlUploadForm').classList.remove('d-none');
        initKMLPreviewMap();
    });

    // Çizim kontrolleri
    document.getElementById('clearDrawingBtn')?.addEventListener('click', clearDrawing);
    document.getElementById('finishDrawingBtn')?.addEventListener('click', finishDrawing);

    // Tarla sahipliği değişikliği
    document.querySelectorAll('input[name="is_rented"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const ownerSelection = document.getElementById('ownerSelection');
            const kmlOwnerSelection = document.getElementById('kmlOwnerSelection');
            
            if (this.value === '1') {
                if (ownerSelection) ownerSelection.classList.remove('d-none');
                if (kmlOwnerSelection) kmlOwnerSelection.classList.remove('d-none');
            } else {
                if (ownerSelection) ownerSelection.classList.add('d-none');
                if (kmlOwnerSelection) kmlOwnerSelection.classList.add('d-none');
            }
        });
    });

    // KML dosyası yükleme
    document.getElementById('kmlFile')?.addEventListener('change', function(e) {
        handleKMLFileUpload(e);
    });

    // Manuel form gönderimi
    document.getElementById('manualFieldForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        submitManualFieldForm();
    });

    // KML form gönderimi
    document.getElementById('kmlFieldForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        submitKMLFieldForm();
    });

    // Yeni sahip ekleme
    document.getElementById('saveOwnerBtn')?.addEventListener('click', function() {
        addNewOwner();
    });

    // Haritada tarla göster butonları
    document.querySelectorAll('.show-on-map-btn').forEach(button => {
        button.addEventListener('click', function() {
            const fieldId = this.getAttribute('data-fieldid');
            const fieldName = this.getAttribute('data-fieldname');
            showFieldOnMap(fieldId, fieldName);
        });
    });

    // Tarla silme butonları
    document.querySelectorAll('.delete-field-btn').forEach(button => {
        button.addEventListener('click', function() {
            const fieldId = this.getAttribute('data-fieldid');
            const fieldName = this.getAttribute('data-fieldname');
            confirmDeleteField(fieldId, fieldName);
        });
    });

    // Silme onayı
    document.getElementById('confirmDeleteBtn')?.addEventListener('click', function() {
        deleteField();
    });
}

// Haritaları başlatma fonksiyonları
function initFieldsMap() {
    if (fieldsMap) fieldsMap.remove();
    
    // Pınarhisar, Sütlüce koordinatlarına odaklan
    fieldsMap = L.map('fieldsMap').setView([41.501, 27.594], 14);
    
    // Uydu görüntüsü ile başlat
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri',
        name: 'Uydu Görüntüsü'
    }).addTo(fieldsMap);
    
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        name: 'OpenStreetMap'
    });
    
    // Katman kontrolü ekle
    L.control.layers({
        "Uydu Görüntüsü": satelliteLayer,
        "OpenStreetMap": osmLayer
    }).addTo(fieldsMap);

    // Tarlaları haritaya ekle
    <?php foreach ($fields as $field): ?>
        <?php
        // Tarla koordinatlarını getir
        $coords_stmt = $pdo->prepare("SELECT latitude, longitude FROM field_coordinates WHERE field_id = ? ORDER BY point_order");
        $coords_stmt->execute([$field['id']]);
        $coordinates = $coords_stmt->fetchAll();
        ?>
        
        <?php if (!empty($coordinates)): ?>
            var coordinates = [
                <?php foreach ($coordinates as $coord): ?>
                    [<?php echo $coord['latitude']; ?>, <?php echo $coord['longitude']; ?>],
                <?php endforeach; ?>
            ];
            
            // Ürün grubu rengini kullan
            var fillColor = '<?php echo $field['is_rented'] ? 'orange' : ($field['product_group_color'] ?? '#3388ff'); ?>';
            
            var polygon = L.polygon(coordinates, {
                color: fillColor,
                fillColor: fillColor,
                fillOpacity: 0.3,
                weight: 2
            }).addTo(fieldsMap);
            
            polygon.bindPopup(`
                <strong><?php echo htmlspecialchars($field['name']); ?></strong><br>
                Alan: <?php echo number_format($field['area_hectare'], 2); ?> ha<br>
                Durum: <?php echo $field['is_rented'] ? 'Kiralık' : 'Sahip'; ?><br>
                <?php if ($field['product_group_name']): ?>
                    Ürün: <?php echo htmlspecialchars($field['product_group_name']); ?>
                <?php endif; ?>
            `);
        <?php endif; ?>
    <?php endforeach; ?>
}

function initDrawingMap() {
    if (drawingMap) drawingMap.remove();
    
    // Pınarhisar, Sütlüce koordinatlarına odaklan
    drawingMap = L.map('drawingMap').setView([41.501, 27.594], 14);
    
    // Uydu görüntüsü ile başlat
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri',
        name: 'Uydu Görüntüsü'
    }).addTo(drawingMap);
    
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        name: 'OpenStreetMap'
    });
    
    L.control.layers({
        "Uydu Görüntüsü": satelliteLayer,
        "OpenStreetMap": osmLayer
    }).addTo(drawingMap);

    // Çizim aracı
    const drawControl = new L.Control.Draw({
        draw: {
            polygon: {
                allowIntersection: false,
                drawError: {
                    color: '#e1e100',
                    message: 'Geçersiz çizim!'
                },
                shapeOptions: {
                    color: '#3388ff',
                    fillOpacity: 0.3,
                    weight: 2
                }
            },
            polyline: false,
            rectangle: false,
            circle: false,
            marker: false,
            circlemarker: false
        },
        edit: {
            featureGroup: drawnItems
        }
    });
    
    drawingMap.addControl(drawControl);
    drawingMap.addLayer(drawnItems);

    // Çizim event'leri
    drawingMap.on(L.Draw.Event.CREATED, function(e) {
        const layer = e.layer;
        drawnItems.clearLayers();
        drawnItems.addLayer(layer);
        
        const latlngs = layer.getLatLngs()[0];
        currentFieldCoordinates = latlngs.map(latlng => ({
            lat: latlng.lat,
            lng: latlng.lng
        }));
        
        // Alan hesapla
        const area = calculatePolygonArea(currentFieldCoordinates);
        document.getElementById('calculatedArea').value = area.toFixed(2);
        
        document.getElementById('manualCoordinates').value = JSON.stringify(currentFieldCoordinates);
        
        showAlert('Çizim tamamlandı! Alan: ' + area.toFixed(2) + ' hektar', 'success');
    });
}

function initKMLPreviewMap() {
    if (kmlPreviewMap) kmlPreviewMap.remove();
    
    kmlPreviewMap = L.map('kmlPreviewMap').setView([41.501, 27.594], 14);
    
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri'
    }).addTo(kmlPreviewMap);
}

function clearDrawing() {
    drawnItems.clearLayers();
    currentFieldCoordinates = [];
    document.getElementById('calculatedArea').value = '';
    document.getElementById('manualCoordinates').value = '';
    showAlert('Çizim temizlendi', 'info');
}

function finishDrawing() {
    if (currentFieldCoordinates.length < 3) {
        showAlert('En az 3 nokta çizmelisiniz!', 'warning');
        return;
    }
    
    const area = calculatePolygonArea(currentFieldCoordinates);
    showAlert('Çizim tamamlandı! Alan: ' + area.toFixed(2) + ' hektar', 'success');
}

function handleKMLFileUpload(e) {
    const file = e.target.files[0];
    if (!file) return;

    // Yükleme durumu göster
    const submitBtn = document.querySelector('#kmlFieldForm button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> KML İşleniyor...';

    const reader = new FileReader();
    
    reader.onload = function(e) {
        processKMLFile(e.target.result, submitBtn, originalText);
    };
    
    reader.onerror = function() {
        showAlert('Dosya okunurken hata oluştu!', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    };
    
    reader.readAsText(file);
}

function processKMLFile(kmlContent, submitBtn = null, originalText = null) {
    console.log("🚀 KML Processing started");
    
    // Yükleme durumu göster
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> KML İşleniyor...';
    }

    // KML içeriğini ön işleme
    const formData = new FormData();
    formData.append('upload_kml', '1');
    formData.append('kml_content', kmlContent);
    // SADECE önizleme için, kaydetme değil
    formData.append('preview_only', '1');

    console.log("📤 Sending KML to server for preview...");

    fetch('fields.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log("📥 Response received, status:", response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return response.text().then(text => {
            console.log("📄 Raw response:", text);
            
            if (!text) {
                throw new Error("Empty response from server");
            }
            
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error("❌ JSON parsing error:", e);
                throw new Error("Invalid JSON response from server");
            }
        });
    })
    .then(data => {
        console.log("✅ KML Processing response:", data);
        
        if (data.success) {
            // Sadece önizleme için, henüz kaydetmiyoruz
            document.getElementById('kmlFile').dataset.kmlContent = kmlContent;
            document.getElementById('kmlFile').dataset.previewData = JSON.stringify(data.preview_data);
            
            document.getElementById('kmlPreview').classList.remove('d-none');
            
            // Önizleme bilgilerini doldur
            document.getElementById('previewArea').textContent = (data.preview_data.area_hectare || '0') + ' ha';
            document.getElementById('previewPoints').textContent = data.preview_data.coordinates?.length || '0';
            document.getElementById('previewAda').textContent = data.preview_data.ada || '-';
            document.getElementById('previewParsel').textContent = data.preview_data.parsel_no || '-';
            
            // Form alanlarını otomatik doldur (manuel düzenleme için)
            if (data.preview_data.name) {
                document.querySelector('#kmlUploadForm input[name="field_name"]').value = data.preview_data.name;
            }
            
            // Konum bilgilerini otomatik doldur
            if (data.preview_data.il) {
                const ilSelect = document.getElementById('kmlIl');
                if (ilSelect) {
                    ilSelect.value = data.preview_data.il;
                    // Dropdown'da yoksa ekle
                    if (!ilSelect.querySelector(`option[value="${data.preview_data.il}"]`)) {
                        const newOption = document.createElement('option');
                        newOption.value = data.preview_data.il;
                        newOption.textContent = data.preview_data.il;
                        ilSelect.appendChild(newOption);
                        ilSelect.value = data.preview_data.il;
                    }
                }
            }
            if (data.preview_data.ilce) {
                const ilceSelect = document.getElementById('kmlIlce');
                if (ilceSelect) {
                    ilceSelect.value = data.preview_data.ilce;
                    if (!ilceSelect.querySelector(`option[value="${data.preview_data.ilce}"]`)) {
                        const newOption = document.createElement('option');
                        newOption.value = data.preview_data.ilce;
                        newOption.textContent = data.preview_data.ilce;
                        ilceSelect.appendChild(newOption);
                        ilceSelect.value = data.preview_data.ilce;
                    }
                }
            }
            if (data.preview_data.mahalle) {
                const mahalleSelect = document.getElementById('kmlMahalle');
                if (mahalleSelect) {
                    mahalleSelect.value = data.preview_data.mahalle;
                    if (!mahalleSelect.querySelector(`option[value="${data.preview_data.mahalle}"]`)) {
                        const newOption = document.createElement('option');
                        newOption.value = data.preview_data.mahalle;
                        newOption.textContent = data.preview_data.mahalle;
                        mahalleSelect.appendChild(newOption);
                        mahalleSelect.value = data.preview_data.mahalle;
                    }
                }
            }
            
            // Ada ve Parsel bilgilerini input alanlarına da ekleyelim
            if (data.preview_data.ada || data.preview_data.parsel_no) {
                // Manuel giriş için input alanları oluşturalım
                const adaParselHTML = `
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Ada</label>
                                <input type="text" name="ada" class="form-control" value="${data.preview_data.ada || ''}" placeholder="Ada numarası">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parsel</label>
                                <input type="text" name="parsel_no" class="form-control" value="${data.preview_data.parsel_no || ''}" placeholder="Parsel numarası">
                            </div>
                        </div>
                    </div>
                `;
                
                // Eğer daha önce eklenmediyse ekle
                if (!document.getElementById('manualAdaParsel')) {
                    const konumSection = document.querySelector('#kmlUploadForm .row.mt-3');
                    if (konumSection) {
                        konumSection.insertAdjacentHTML('afterend', adaParselHTML);
                    }
                }
            }
            
            // Haritada göster
            if (data.preview_data.coordinates && data.preview_data.coordinates.length > 0) {
                showKMLOnPreviewMap(data.preview_data.coordinates);
            } else {
                console.warn("No coordinates found for preview");
                showAlert('KML dosyasında koordinat bulunamadı!', 'warning');
            }
            
            showAlert('KML dosyası başarıyla işlendi! Şimdi ayarları kontrol edip kaydedebilirsiniz.', 'success');
        } else {
            console.error("❌ KML Processing failed:", data);
            if (data.multiple_fields) {
                showAlert('Bu KML dosyasında ' + data.count + ' adet tarla bulunuyor. Lütfen tek bir tarla içeren KML dosyası yükleyin.', 'warning');
            } else {
                showAlert(data.message || 'KML işlenirken bilinmeyen bir hata oluştu!', 'danger');
            }
        }
    })
    .catch(error => {
        console.error('❌ KML Processing Error:', error);
        showAlert('KML işlenirken hata oluştu: ' + error.message, 'danger');
    })
    .finally(() => {
        if (submitBtn && originalText) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
}

function showKMLOnPreviewMap(coordinates) {
    if (!kmlPreviewMap) return;
    
    // Mevcut çizimleri temizle
    kmlPreviewMap.eachLayer(layer => {
        if (layer instanceof L.Polygon) {
            kmlPreviewMap.removeLayer(layer);
        }
    });

    if (coordinates.length >= 3) {
        const latlngs = coordinates.map(coord => [coord.lat, coord.lng]);
        const polygon = L.polygon(latlngs, {
            color: 'blue',
            fillColor: '#3388ff',
            fillOpacity: 0.3,
            weight: 2
        }).addTo(kmlPreviewMap);
        
        kmlPreviewMap.fitBounds(polygon.getBounds());
    }
}

function submitManualFieldForm() {
    if (currentFieldCoordinates.length < 3) {
        showAlert('En az 3 koordinat noktası gereklidir!', 'danger');
        return;
    }

    const formData = new FormData(document.getElementById('manualFieldForm'));
    formData.append('add_manual_field', '1');
    formData.append('coordinates', JSON.stringify(currentFieldCoordinates));

    submitFieldForm(formData, 'manualFieldForm');
}

let isSubmitting = false; // Global değişken - çift gönderimi engellemek için

function submitKMLFieldForm() {
    // Çift gönderim kontrolü
    if (isSubmitting) {
        showAlert('İşlem zaten devam ediyor, lütfen bekleyin...', 'warning');
        return;
    }
    
    const kmlContent = document.getElementById('kmlFile').dataset.kmlContent;
    if (!kmlContent) {
        showAlert('Lütfen geçerli bir KML dosyası yükleyin!', 'danger');
        return;
    }

    const formData = new FormData(document.getElementById('kmlFieldForm'));
    formData.append('upload_kml', '1');
    formData.append('kml_content', kmlContent);
    // Önizleme modu DEĞİL, gerçek kayıt
    formData.append('preview_only', '0');

    // Ürün grubu kontrolü
    const productGroupId = formData.get('product_group_id');
    if (productGroupId === '0') {
        if (!confirm('Ürün grubu seçili değil. Ürün grubu olmadan devam etmek istiyor musunuz?')) {
            return;
        }
    }

    // Submit butonunu devre dışı bırak
    isSubmitting = true;
    const submitBtn = document.querySelector('#kmlFieldForm button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Kaydediliyor...';

    fetch('fields.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            // Modal'ı kapat ve sayfayı yenile
            const modal = bootstrap.Modal.getInstance(document.getElementById('addFieldModal'));
            if (modal) modal.hide();
            
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
    })
    .finally(() => {
        // Submit durumunu sıfırla
        isSubmitting = false;
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function submitFieldForm(formData, formId) {
    const submitBtn = document.querySelector(`#${formId} button[type="submit"]`);
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> İşleniyor...';

    fetch('fields.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            // Modal'ı kapat ve sayfayı yenile
            const modal = bootstrap.Modal.getInstance(document.getElementById('addFieldModal'));
            if (modal) modal.hide();
            
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'danger');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function addNewOwner() {
    const formData = new FormData(document.getElementById('addOwnerForm'));
    formData.append('add_owner', '1');
    
    const saveBtn = document.getElementById('saveOwnerBtn');
    const originalText = saveBtn.innerHTML;
    
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Kaydediliyor...';
    
    fetch('fields.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Yeni seçeneği dropdown'lara ekle
            const newOption = `<option value="${data.owner_id}" selected>${data.full_name}</option>`;
            document.getElementById('kmlOwnerSelect').insertAdjacentHTML('beforeend', newOption);
            document.getElementById('manualOwnerSelect').insertAdjacentHTML('beforeend', newOption);
            
            // Seçili yap
            document.getElementById('kmlOwnerSelect').value = data.owner_id;
            document.getElementById('manualOwnerSelect').value = data.owner_id;
            
            // Modal'ı kapat ve formu temizle
            bootstrap.Modal.getInstance(document.getElementById('addOwnerModal')).hide();
            document.getElementById('addOwnerForm').reset();
            
            showAlert('Yeni tarla sahibi başarıyla eklendi!', 'success');
        } else {
            showAlert(data.message, 'danger');
        }
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}

function showFieldOnMap(fieldId, fieldName) {
    // Haritayı göster
    document.getElementById('mapContainer').classList.remove('d-none');
    
    // Önce mevcut haritayı temizle
    if (fieldsMap) {
        fieldsMap.remove();
    }
    
    // Yeni harita oluştur
    fieldsMap = L.map('fieldsMap').setView([41.501, 27.594], 14);
    
    // Uydu görüntüsü ile başlat
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '© Esri',
        name: 'Uydu Görüntüsü'
    }).addTo(fieldsMap);
    
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        name: 'OpenStreetMap'
    });
    
    // Katman kontrolü ekle
    L.control.layers({
        "Uydu Görüntüsü": satelliteLayer,
        "OpenStreetMap": osmLayer
    }).addTo(fieldsMap);

    // AJAX ile tarla koordinatlarını getir - URL'yi düzelttik
    fetch(`../moderator/get_field_coordinates.php?field_id=${fieldId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.coordinates.length > 0) {
                const coordinates = data.coordinates.map(coord => [coord.latitude, coord.longitude]);
                
                const polygon = L.polygon(coordinates, {
                    color: 'red',
                    fillColor: '#ff0000',
                    fillOpacity: 0.3,
                    weight: 3
                }).addTo(fieldsMap);
                
                polygon.bindPopup(`
                    <strong>${data.field_info.name}</strong><br>
                    Alan: ${data.field_info.area_hectare || 'Bilinmiyor'} ha<br>
                    Konum: ${data.field_info.location || 'Belirtilmemiş'}<br>
                    Tarla ID: ${fieldId}
                `);
                
                // Sadece bu tarlaya odaklan
                fieldsMap.fitBounds(polygon.getBounds());
                
                showAlert(data.field_info.name + ' tarlası haritada gösteriliyor', 'success');
            } else {
                showAlert('Tarla koordinatları bulunamadı!', 'warning');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Tarla bilgileri alınırken hata oluştu!', 'danger');
        });
}

function confirmDeleteField(fieldId, fieldName) {
    currentFieldIdToDelete = fieldId;
    document.getElementById('deleteFieldName').textContent = fieldName;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteFieldModal'));
    modal.show();
}

function deleteField() {
    if (!currentFieldIdToDelete) return;

    const formData = new FormData();
    formData.append('delete_field', '1');
    formData.append('field_id', currentFieldIdToDelete);

    fetch('fields.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            // Modal'ı kapat
            bootstrap.Modal.getInstance(document.getElementById('deleteFieldModal')).hide();
            // Sayfayı yenile
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showAlert(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu!', 'danger');
    });
}

// Alan hesaplama (client-side)
function calculatePolygonArea(coordinates) {
    if (coordinates.length < 3) return 0;
    
    let area = 0;
    const num_points = coordinates.length;
    
    for (let i = 0; i < num_points; i++) {
        const j = (i + 1) % num_points;
        area += coordinates[i].lng * coordinates[j].lat;
        area -= coordinates[j].lng * coordinates[i].lat;
    }
    
    area = Math.abs(area) / 2.0;
    const area_m2 = area * 111319.9 * 111319.9;
    
    return parseFloat((area_m2 / 10000).toFixed(2));
}

// Alert gösterimi
function showAlert(message, type) {
    const alertContainer = document.getElementById('alertContainer');
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    alertContainer.appendChild(alert);
    
    // Otomatik kaldırma
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}

// Sayfa yüklendiğinde haritayı hazırla
document.addEventListener('DOMContentLoaded', function() {
    // Varsayılan olarak uydu katmanını kullan
    if (typeof L !== 'undefined') {
        // Harita stilleri için hazırlık
        console.log('Leaflet loaded successfully');
    }
});