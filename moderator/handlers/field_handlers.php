<?php

require_once '../includes/config.php';


// KML parsing fonksiyonları
function parseKMLManually($kml_content, $default_name = '') {
    $field_data = [
        'name' => $default_name,
        'description' => '',
        'area_hectare' => 0,
        'il' => '', 'ilce' => '', 'mahalle' => '',
        'ada' => '', 'parsel_no' => '', 'pafta' => '',
        'nitelik' => '', 'mevkii' => '',
        'coordinates' => []
    ];
    
    // Name tag'ini bul
    if (preg_match('/<name>(.*?)<\/name>/s', $kml_content, $matches)) {
        $field_data['name'] = trim($matches[1]);
    }
    
    // Coordinates bul
    if (preg_match('/<coordinates>(.*?)<\/coordinates>/s', $kml_content, $matches)) {
        $coord_text = trim($matches[1]);
        $field_data['coordinates'] = parseCoordinates($coord_text);
        
        // Alan hesapla
        if (!empty($field_data['coordinates'])) {
            $field_data['area_hectare'] = calculatePolygonArea($field_data['coordinates']);
        }
    }
    
    // ExtendedData bul
    if (preg_match('/<ExtendedData>(.*?)<\/ExtendedData>/s', $kml_content, $matches)) {
        $extended_data = $matches[1];
        
        // Data elementlerini parse et
        preg_match_all('/<Data name="(.*?)">.*?<value>(.*?)<\/value>.*?<\/Data>/s', $extended_data, $data_matches, PREG_SET_ORDER);
        
        foreach ($data_matches as $match) {
            $name = trim($match[1]);
            $value = trim($match[2]);
            
            switch ($name) {
                case 'İl': $field_data['il'] = $value; break;
                case 'İlçe': $field_data['ilce'] = $value; break;
                case 'Mahalle': $field_data['mahalle'] = $value; break;
                case 'Ada': $field_data['ada'] = $value; break;
                case 'ParselNo': $field_data['parsel_no'] = $value; break;
                case 'Alan': 
                    $clean_value = str_replace(['.', ','], ['', '.'], $value);
                    $field_data['area_hectare'] = floatval($clean_value);
                    break;
                case 'Pafta': $field_data['pafta'] = $value; break;
                case 'Nitelik': $field_data['nitelik'] = $value; break;
                case 'Mevkii': $field_data['mevkii'] = $value; break;
            }
        }
    }
    
    // Ada/Parsel'den otomatik isim oluştur
    if (!empty($field_data['ada']) && !empty($field_data['parsel_no'])) {
        $field_data['name'] = $field_data['ada'] . '/' . $field_data['parsel_no'];
    }
    
    return $field_data;
}

function parseKMLContent($kml_content, $default_name = '') {
    try {
        // KML içeriğini temizle
        $kml_content = trim($kml_content);
        if (empty($kml_content)) {
            return false;
        }
        
        // Birden fazla Placemark kontrolü
        $placemark_count = substr_count($kml_content, '<Placemark>');
        if ($placemark_count > 1) {
            return ['multiple_fields' => true, 'count' => $placemark_count];
        }
        
        // Basit KML doğrulama
        if (strpos($kml_content, '<kml') === false && strpos($kml_content, '<Placemark') === false) {
            return false;
        }
        
        $xml = simplexml_load_string($kml_content);
        if (!$xml) {
            return parseKMLManually($kml_content, $default_name);
        }
        
        $field_data = [
            'name' => $default_name,
            'description' => '',
            'area_hectare' => 0,
            'il' => '', 'ilce' => '', 'mahalle' => '',
            'ada' => '', 'parsel_no' => '', 'pafta' => '',
            'nitelik' => '', 'mevkii' => '',
            'coordinates' => []
        ];
        
        // Placemark bilgilerini al
        $placemark = $xml->Document->Placemark ?? $xml->Placemark;
        if ($placemark) {
            // ExtendedData'dan bilgileri al
            if ($placemark->ExtendedData) {
                foreach ($placemark->ExtendedData->Data as $data) {
                    $name = (string)$data['name'];
                    $value = (string)$data->value;
                    
                    switch ($name) {
                        case 'İl': $field_data['il'] = $value; break;
                        case 'İlçe': $field_data['ilce'] = $value; break;
                        case 'Mahalle': $field_data['mahalle'] = $value; break;
                        case 'Ada': $field_data['ada'] = $value; break;
                        case 'ParselNo': $field_data['parsel_no'] = $value; break;
                        case 'Alan': 
                            $clean_value = str_replace(['.', ','], ['', '.'], $value);
                            $field_data['area_hectare'] = floatval($clean_value);
                            break;
                        case 'Pafta': $field_data['pafta'] = $value; break;
                        case 'Nitelik': $field_data['nitelik'] = $value; break;
                        case 'Mevkii': $field_data['mevkii'] = $value; break;
                    }
                }
            }
            
            // Otomatik tarla adı oluştur (Ada/Parsel)
            if (!empty($field_data['ada']) && !empty($field_data['parsel_no'])) {
                $field_data['name'] = $field_data['ada'] . '/' . $field_data['parsel_no'];
            } elseif (!empty((string)$placemark->name)) {
                $field_data['name'] = (string)$placemark->name;
            }
            
            // Koordinatları al
            $coordinates = [];
            if ($placemark->Polygon) {
                $coord_text = (string)$placemark->Polygon->outerBoundaryIs->LinearRing->coordinates;
                $field_data['coordinates'] = parseCoordinates($coord_text);
            } elseif ($placemark->LineString) {
                $coord_text = (string)$placemark->LineString->coordinates;
                $field_data['coordinates'] = parseCoordinates($coord_text);
            }
            
            // Alan hesapla (eğer ExtendedData'da yoksa)
            if (empty($field_data['area_hectare']) && !empty($field_data['coordinates'])) {
                $field_data['area_hectare'] = calculatePolygonArea($field_data['coordinates']);
            }
        }
        
        return $field_data;
        
    } catch (Exception $e) {
        error_log("KML Parse Error: " . $e->getMessage());
        return parseKMLManually($kml_content, $default_name);
    }
}

function parseCoordinates($coord_text) {
    $coordinates = [];
    // Koordinatları temizle ve ayır
    $coord_text = preg_replace('/\s+/', ' ', trim($coord_text));
    $points = explode(' ', $coord_text);
    
    foreach ($points as $point) {
        if (empty(trim($point))) continue;
        $parts = explode(',', trim($point));
        if (count($parts) >= 2) {
            $coordinates[] = [
                'lng' => floatval(trim($parts[0])),
                'lat' => floatval(trim($parts[1]))
            ];
        }
    }
    
    return $coordinates;
}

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
    
    // Derece kare'den metrekare'ye çevir (yaklaşık)
    $area_m2 = $area * 111319.9 * 111319.9;
    
    // Hektara çevir
    return round($area_m2 / 10000, 2);
}

function saveKMLToFile($kml_content, $user_id) {
    $upload_dir = __DIR__ . '/../uploads/kml/' . $user_id . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $filename = 'field_' . time() . '_' . uniqid() . '.kml';
    $filepath = $upload_dir . $filename;
    
    file_put_contents($filepath, $kml_content);
    
    return '/uploads/kml/' . $user_id . '/' . $filename;
}

function saveFieldCoordinates($field_id, $coordinates) {
    global $pdo;
    
    // Önce mevcut koordinatları sil
    $delete_stmt = $pdo->prepare("DELETE FROM field_coordinates WHERE field_id = ?");
    $delete_stmt->execute([$field_id]);
    
    // Yeni koordinatları ekle
    $stmt = $pdo->prepare("
        INSERT INTO field_coordinates (field_id, latitude, longitude, point_order) 
        VALUES (?, ?, ?, ?)
    ");
    
    $order = 0;
    foreach ($coordinates as $coord) {
        $stmt->execute([$field_id, $coord['lat'], $coord['lng'], $order++]);
    }
}

function sanitize_input($data) {
    return htmlspecialchars(trim($data));
}
?>