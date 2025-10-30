<?php
// moderator/handlers/ajax_handlers.php
require_once '../includes/config.php';

// Hata yakalama için setup
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("AJAX Handler Error: $errstr in $errfile on line $errline");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası: ' . $errstr]);
    exit;
});

set_exception_handler(function($exception) {
    error_log("AJAX Handler Exception: " . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'İstisna hatası: ' . $exception->getMessage()]);
    exit;
});

// Oturum ve kullanıcı kontrolü
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum bulunamadı!']);
    exit;
}

$user_id = $_SESSION['user_id'];
header('Content-Type: application/json');

// Kullanıcı limit kontrolü
try {
    $user_limit = $pdo->prepare("SELECT max_fields FROM users WHERE id = ?");
    $user_limit->execute([$user_id]);
    $user_limits = $user_limit->fetch();
    $max_fields = $user_limits['max_fields'] ?? 5;

    $current_fields = $pdo->prepare("SELECT COUNT(*) FROM fields WHERE created_by = ?");
    $current_fields->execute([$user_id]);
    $field_count = $current_fields->fetchColumn();

    $can_add_field = $field_count < $max_fields;
} catch (PDOException $e) {
    error_log("Limit check error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Sistem hatası!']);
    exit;
}

// Yeni sahip ekleme
if ($_POST['add_owner'] ?? false) {
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    
    if (empty($full_name)) {
        echo json_encode(['success' => false, 'message' => 'Ad soyad gereklidir!']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO field_owners (full_name, phone, email, address, created_by) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$full_name, $phone, $email, $address, $user_id])) {
            $owner_id = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Tarla sahibi başarıyla eklendi!',
                'owner_id' => $owner_id,
                'full_name' => $full_name
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Tarla sahibi eklenemedi!']);
        }
    } catch (PDOException $e) {
        error_log("Add owner error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    }
    exit;
}

// KML yükleme ve parse
if ($_POST['upload_kml'] ?? false) {
    error_log("=== KML UPLOAD PROCESS STARTED ===");
    
    // Önizleme modu kontrolü
    $preview_only = ($_POST['preview_only'] ?? '0') === '1';
    
    try {
        if (!$preview_only && !$can_add_field) {
            echo json_encode(['success' => false, 'message' => 'Tarla ekleme limitiniz doldu! Maksimum: ' . $max_fields . ' tarla']);
            exit;
        }
        
        $kml_content = $_POST['kml_content'] ?? '';
        error_log("KML content received, length: " . strlen($kml_content));
        
        if (empty($kml_content)) {
            echo json_encode(['success' => false, 'message' => 'KML içeriği boş!']);
            exit;
        }

        $field_name = sanitize_input($_POST['field_name'] ?? '');
        
        error_log("Starting KML parsing..." . ($preview_only ? " (PREVIEW MODE)" : ""));
        
        // KML içeriğini parse et
        $field_data = parseKMLContent($kml_content, $field_name);
        
        if (!$field_data) {
            error_log("KML parsing returned false");
            echo json_encode(['success' => false, 'message' => 'KML dosyası işlenemedi! Geçerli bir KML dosyası yükleyin.']);
            exit;
        }
        
        // Birden fazla tarla kontrolü
        if (isset($field_data['multiple_fields']) && $field_data['multiple_fields']) {
            echo json_encode([
                'success' => false, 
                'multiple_fields' => true,
                'message' => 'KML dosyasında ' . $field_data['count'] . ' adet tarla bulundu. Lütfen tek bir tarla içeren KML dosyası yükleyin.'
            ]);
            exit;
        }
        
        error_log("KML parsed successfully: " . print_r($field_data, true));
        
        // Eğer sadece önizleme modundaysa, veritabanına kaydetmeden dön
        if ($preview_only) {
            echo json_encode([
                'success' => true, 
                'message' => 'KML önizleme başarılı!',
                'preview_data' => $field_data
            ]);
            exit;
        }
        
        // === ÇİFT KAYIT KONTROLÜ ===
        // Aynı ada ve koordinatlara sahip tarla var mı kontrol et
        $existing_check = $pdo->prepare("
            SELECT id FROM fields 
            WHERE name = ? AND created_by = ? 
            AND area_hectare = ? 
            LIMIT 1
        ");
        $existing_check->execute([
            $field_data['name'], 
            $user_id, 
            $field_data['area_hectare']
        ]);
        
        if ($existing_check->fetch()) {
            error_log("Duplicate field found: " . $field_data['name']);
            echo json_encode(['success' => false, 'message' => 'Bu tarla zaten mevcut!']);
            exit;
        }
        
        // Gerçek kayıt işlemi
        $is_rented = intval($_POST['is_rented'] ?? 0);
        $owner_id = intval($_POST['owner_id'] ?? 0);
        $product_group_id = intval($_POST['product_group_id'] ?? 0);
        
        // Product group kontrolü - eğer 0 ise NULL yap
        if ($product_group_id <= 0) {
            $product_group_id = NULL;
        } else {
            // Product group'ın var olduğunu ve kullanıcıya ait olduğunu kontrol et
            $pg_check = $pdo->prepare("SELECT id FROM product_groups WHERE id = ? AND created_by = ?");
            $pg_check->execute([$product_group_id, $user_id]);
            if (!$pg_check->fetch()) {
                $product_group_id = NULL; // Geçersiz ise NULL yap
            }
        }
        
        // Manuel olarak girilen ada/parsel bilgilerini kontrol et
        $manual_ada = sanitize_input($_POST['ada'] ?? '');
        $manual_parsel = sanitize_input($_POST['parsel_no'] ?? '');
        
        if (!empty($manual_ada)) {
            $field_data['ada'] = $manual_ada;
        }
        if (!empty($manual_parsel)) {
            $field_data['parsel_no'] = $manual_parsel;
        }
        
        // Ada/Parsel'den otomatik isim oluştur
        if (!empty($field_data['ada']) && !empty($field_data['parsel_no'])) {
            $field_data['name'] = $field_data['ada'] . '/' . $field_data['parsel_no'];
        }
        
        // Çiftlik kontrolü
        $farm_stmt = $pdo->prepare("SELECT id FROM farms WHERE owner_id = ? LIMIT 1");
        $farm_stmt->execute([$user_id]);
        $farm = $farm_stmt->fetch();
        
        if (!$farm) {
            $location = $field_data['il'] . ($field_data['ilce'] ? ', ' . $field_data['ilce'] : '');
            $farm_stmt = $pdo->prepare("INSERT INTO farms (owner_id, name, location, total_area) VALUES (?, ?, ?, ?)");
            $farm_stmt->execute([$user_id, 'Ana Çiftlik', $location, $field_data['area_hectare']]);
            $farm_id = $pdo->lastInsertId();
            error_log("New farm created with ID: " . $farm_id);
        } else {
            $farm_id = $farm['id'];
            error_log("Using existing farm ID: " . $farm_id);
        }
        
        // Tarla oluştur - product_group_id NULL olabilir
        $field_stmt = $pdo->prepare("
            INSERT INTO fields 
            (farm_id, product_group_id, name, description, area_hectare, il, ilce, mahalle, ada, parsel_no, 
             pafta, nitelik, mevkii, is_rented, rented_from, kml_path, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $kml_path = saveKMLToFile($kml_content, $user_id);
        $rented_from = $is_rented ? ($owner_id == $user_id ? NULL : $owner_id) : NULL;
        
        error_log("Executing field insert...");
        
        $result = $field_stmt->execute([
            $farm_id, 
            $product_group_id, 
            $field_data['name'], 
            $field_data['description'], 
            $field_data['area_hectare'],
            $field_data['il'], 
            $field_data['ilce'], 
            $field_data['mahalle'], 
            $field_data['ada'],
            $field_data['parsel_no'], 
            $field_data['pafta'], 
            $field_data['nitelik'], 
            $field_data['mevkii'],
            $is_rented, 
            $rented_from, 
            $kml_path, 
            $user_id
        ]);
        
        if ($result) {
            $field_id = $pdo->lastInsertId();
            error_log("Field created successfully with ID: " . $field_id);
            
            // Koordinatları kaydet
            if (!empty($field_data['coordinates'])) {
                error_log("Saving coordinates, count: " . count($field_data['coordinates']));
                saveFieldCoordinates($field_id, $field_data['coordinates']);
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Tarla KML dosyasından başarıyla eklendi!', 
                'field_id' => $field_id,
                'preview_data' => $field_data
            ]);
            
        } else {
            error_log("Field insert failed");
            echo json_encode(['success' => false, 'message' => 'Tarla eklenemedi!']);
        }
        
    } catch (PDOException $e) {
        error_log("PDO Exception in KML upload: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    } catch (Exception $e) {
        error_log("General Exception in KML upload: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'İşlem hatası: ' . $e->getMessage()]);
    }
    exit;
}

// Manuel tarla ekleme
if ($_POST['add_manual_field'] ?? false) {
    try {
        if (!$can_add_field) {
            echo json_encode(['success' => false, 'message' => 'Tarla ekleme limitiniz doldu! Maksimum: ' . $max_fields . ' tarla']);
            exit;
        }
        
        $name = sanitize_input($_POST['name']);
        $coordinates_json = $_POST['coordinates'] ?? '[]';
        $coordinates = json_decode($coordinates_json, true);
        $il = sanitize_input($_POST['il'] ?? '');
        $ilce = sanitize_input($_POST['ilce'] ?? '');
        $mahalle = sanitize_input($_POST['mahalle'] ?? '');
        $is_rented = intval($_POST['is_rented'] ?? 0);
        $owner_id = intval($_POST['owner_id'] ?? 0);
        $product_group_id = intval($_POST['product_group_id'] ?? 0);
        
        if (empty($coordinates) || count($coordinates) < 3) {
            echo json_encode(['success' => false, 'message' => 'En az 3 koordinat noktası gereklidir!']);
            exit;
        }
        
        // Alan hesapla
        $area = calculatePolygonArea($coordinates);
        
        // Çiftlik kontrolü
        $farm_stmt = $pdo->prepare("SELECT id FROM farms WHERE owner_id = ? LIMIT 1");
        $farm_stmt->execute([$user_id]);
        $farm = $farm_stmt->fetch();
        
        if (!$farm) {
            $location = $il . ($ilce ? ', ' . $ilce : '');
            $farm_stmt = $pdo->prepare("INSERT INTO farms (owner_id, name, location, total_area) VALUES (?, ?, ?, ?)");
            $farm_stmt->execute([$user_id, 'Ana Çiftlik', $location, $area]);
            $farm_id = $pdo->lastInsertId();
        } else {
            $farm_id = $farm['id'];
        }
        
        // Tarla oluştur
        $field_stmt = $pdo->prepare("
            INSERT INTO fields 
            (farm_id, product_group_id, name, area_hectare, il, ilce, mahalle, is_rented, rented_from, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $rented_from = $is_rented ? ($owner_id == $user_id ? NULL : $owner_id) : NULL;
        
        if ($field_stmt->execute([
            $farm_id, $product_group_id, $name, $area, $il, $ilce, $mahalle, $is_rented, $rented_from, $user_id
        ])) {
            $field_id = $pdo->lastInsertId();
            
            // Koordinatları kaydet
            saveFieldCoordinates($field_id, $coordinates);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Tarla başarıyla eklendi!', 
                'field_id' => $field_id,
                'area' => $area
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Tarla eklenemedi!']);
        }
    } catch (PDOException $e) {
        error_log("Manual field error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    }
    exit;
}

// Tarla düzenleme
if ($_POST['edit_field'] ?? false) {
    $field_id = intval($_POST['field_id']);
    $name = sanitize_input($_POST['name']);
    $il = sanitize_input($_POST['il'] ?? '');
    $ilce = sanitize_input($_POST['ilce'] ?? '');
    $mahalle = sanitize_input($_POST['mahalle'] ?? '');
    $area_hectare = floatval($_POST['area_hectare'] ?? 0);
    $description = sanitize_input($_POST['description'] ?? '');
    $product_group_id = intval($_POST['product_group_id'] ?? 0);
    
    try {
        // Yetki kontrolü
        $check_stmt = $pdo->prepare("SELECT id FROM fields WHERE id = ? AND created_by = ?");
        $check_stmt->execute([$field_id, $user_id]);
        if (!$check_stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE fields 
            SET name = ?, description = ?, area_hectare = ?, il = ?, ilce = ?, mahalle = ?, product_group_id = ?
            WHERE id = ?
        ");
        if ($stmt->execute([$name, $description, $area_hectare, $il, $ilce, $mahalle, $product_group_id, $field_id])) {
            echo json_encode(['success' => true, 'message' => 'Tarla bilgileri güncellendi!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız!']);
        }
    } catch (PDOException $e) {
        error_log("Edit field error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    }
    exit;
}

// Tarla silme
if ($_POST['delete_field'] ?? false) {
    $field_id = intval($_POST['field_id']);
    
    try {
        // Yetki kontrolü
        $check_stmt = $pdo->prepare("SELECT id FROM fields WHERE id = ? AND created_by = ?");
        $check_stmt->execute([$field_id, $user_id]);
        if (!$check_stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
            exit;
        }
        
        // Transaction başlat
        $pdo->beginTransaction();
        
        // Koordinatları sil
        $delete_coords = $pdo->prepare("DELETE FROM field_coordinates WHERE field_id = ?");
        $delete_coords->execute([$field_id]);
        
        // Tarlayı sil
        $delete_field = $pdo->prepare("DELETE FROM fields WHERE id = ?");
        $delete_field->execute([$field_id]);
        
        // Transaction commit
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Tarla başarıyla silindi!']);
        
    } catch (PDOException $e) {
        // Rollback on error
        $pdo->rollBack();
        error_log("Delete field error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    }
    exit;
}

// Tarla koordinatlarını getir
if ($_POST['get_field_coordinates'] ?? false) {
    $field_id = intval($_POST['field_id'] ?? 0);
    
    if ($field_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz tarla ID!']);
        exit;
    }
    
    try {
        // Yetki kontrolü
        $check_stmt = $pdo->prepare("SELECT id FROM fields WHERE id = ? AND created_by = ?");
        $check_stmt->execute([$field_id, $user_id]);
        if (!$check_stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok!']);
            exit;
        }
        
        // Koordinatları getir
        $coords_stmt = $pdo->prepare("SELECT latitude, longitude FROM field_coordinates WHERE field_id = ? ORDER BY point_order");
        $coords_stmt->execute([$field_id]);
        $coordinates = $coords_stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'coordinates' => $coordinates
        ]);
        
    } catch (PDOException $e) {
        error_log("Get coordinates error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    }
    exit;
}

// Eğer hiçbir POST işlemi eşleşmezse
echo json_encode(['success' => false, 'message' => 'Geçersiz istek!']);
?>