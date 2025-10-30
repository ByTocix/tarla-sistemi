<?php
// Kullanıcı limit kontrolü
$user_limit = $pdo->prepare("SELECT max_fields FROM users WHERE id = ?");
$user_limit->execute([$user_id]);
$user_limits = $user_limit->fetch();
$max_fields = $user_limits['max_fields'] ?? 5;

// Mevcut tarla sayısı
$current_fields = $pdo->prepare("SELECT COUNT(*) FROM fields WHERE created_by = ?");
$current_fields->execute([$user_id]);
$field_count = $current_fields->fetchColumn();

// Limit kontrolü
$can_add_field = $field_count < $max_fields;

// Tarla listesi
$sql = "
    SELECT f.*, farm.name as farm_name, pg.name as product_group_name, pg.color as product_group_color,
           COUNT(DISTINCT t.id) as total_tasks,
           COUNT(DISTINCT fd.driver_id) as total_drivers,
           CONCAT_WS(', ', 
               NULLIF(f.il, ''), 
               NULLIF(f.ilce, ''), 
               NULLIF(f.mahalle, '')
           ) as full_location
    FROM fields f
    LEFT JOIN farms farm ON f.farm_id = farm.id
    LEFT JOIN product_groups pg ON f.product_group_id = pg.id
    LEFT JOIN tasks t ON f.id = t.field_id
    LEFT JOIN farm_drivers fd ON f.farm_id = fd.farm_id
    WHERE f.created_by = ?
    GROUP BY f.id 
    ORDER BY f.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$fields = $stmt->fetchAll();

// İstatistikler
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_fields,
        COALESCE(SUM(area_hectare), 0) as total_area
    FROM fields 
    WHERE created_by = ?
");
$stats->execute([$user_id]);
$field_stats = $stats->fetch();

// Tarla sahipleri
$owners = $pdo->prepare("
    SELECT id, full_name 
    FROM field_owners 
    WHERE created_by = ? 
    ORDER BY full_name
");
$owners->execute([$user_id]);
$owner_list = $owners->fetchAll();

// Ürün grupları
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