<?php
// includes/functions.php

// config.php'de zaten olan fonksiyonları TANIMLAMA
// Sadece config.php'de olmayan fonksiyonları buraya ekleyelim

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

function parseKMLManually($kml_content, $default_name = '') {
    error_log("=== MANUAL KML PARSING STARTED ===");
    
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
        error_log("Manual name found: " . $field_data['name']);
    }
    
    // Coordinates bul
    if (preg_match('/<coordinates>(.*?)<\/coordinates>/s', $kml_content, $matches)) {
        $coord_text = trim($matches[1]);
        error_log("Raw coordinates text length: " . strlen($coord_text));
        $field_data['coordinates'] = parseCoordinates($coord_text);
        error_log("Parsed coordinates count: " . count($field_data['coordinates']));
        
        // Alan hesapla
        if (!empty($field_data['coordinates'])) {
            $field_data['area_hectare'] = calculatePolygonArea($field_data['coordinates']);
            error_log("Manual area calculated: " . $field_data['area_hectare'] . " ha");
        }
    } else {
        error_log("No coordinates tag found in manual parsing");
    }
    
    // ExtendedData bul
    if (preg_match('/<ExtendedData>(.*?)<\/ExtendedData>/s', $kml_content, $matches)) {
        $extended_data = $matches[1];
        error_log("ExtendedData found in manual parsing");
        
        // Data elementlerini parse et
        preg_match_all('/<Data name="(.*?)">.*?<value>(.*?)<\/value>.*?<\/Data>/s', $extended_data, $data_matches, PREG_SET_ORDER);
        error_log("Data matches count: " . count($data_matches));
        
        foreach ($data_matches as $match) {
            $name = trim($match[1]);
            $value = trim($match[2]);
            error_log("Manual Data: $name = $value");
            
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
    } else {
        error_log("No ExtendedData found in manual parsing");
    }
    
    // Ada/Parsel'den otomatik isim oluştur
    if (!empty($field_data['ada']) && !empty($field_data['parsel_no'])) {
        $field_data['name'] = $field_data['ada'] . '/' . $field_data['parsel_no'];
        error_log("Manual auto-generated name: " . $field_data['name']);
    }
    
    error_log("=== MANUAL KML PARSING COMPLETED ===");
    error_log("Manual field data: " . print_r($field_data, true));
    
    return $field_data;
}



// includes/functions.php dosyasında parseKMLContent fonksiyonuna debug ekleyin
function parseKMLContent($kml_content, $default_name = '') {
    error_log("=== KML PARSING DEBUG ===");
    error_log("KML Content (first 1000 chars): " . substr($kml_content, 0, 1000));
    
    // Placemark sayısını kontrol et
    $placemark_count = substr_count($kml_content, '<Placemark>');
    error_log("Placemark count: " . $placemark_count);
    
    if ($placemark_count > 1) {
        error_log("MULTIPLE PLACEMARKS DETECTED: " . $placemark_count);
        return ['multiple_fields' => true, 'count' => $placemark_count];
    }
    
    
    try {
        // KML içeriğini temizle
        $kml_content = trim($kml_content);
        if (empty($kml_content)) {
            error_log("KML content is empty");
            return false;
        }
        
        // İlk 500 karakteri logla
        error_log("KML first 500 chars: " . substr($kml_content, 0, 500));
        
        // Birden fazla Placemark kontrolü
        $placemark_count = substr_count($kml_content, '<Placemark>');
        error_log("Placemark count: " . $placemark_count);
        
        if ($placemark_count > 1) {
            error_log("Multiple placemarks detected");
            return ['multiple_fields' => true, 'count' => $placemark_count];
        }
        
        // Basit KML doğrulama
        if (strpos($kml_content, '<kml') === false && strpos($kml_content, '<Placemark') === false) {
            error_log("Invalid KML format - no kml or placemark tags found");
            return false;
        }
        
        // XML parsing deneyelim
        error_log("Attempting XML parsing...");
        
        // XML hatalarını bastır
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($kml_content);
        $xml_errors = libxml_get_errors();
        libxml_clear_errors();
        
        if (!empty($xml_errors)) {
            error_log("XML parsing errors:");
            foreach ($xml_errors as $error) {
                error_log("XML Error: " . $error->message);
            }
        }
        
        if (!$xml) {
            error_log("XML parsing failed, trying manual parsing");
            return parseKMLManually($kml_content, $default_name);
        }
        
        error_log("XML parsing successful");
        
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
            error_log("Placemark found");
            
            // ExtendedData'dan bilgileri al
            if ($placemark->ExtendedData) {
                error_log("ExtendedData found");
                foreach ($placemark->ExtendedData->Data as $data) {
                    $name = (string)$data['name'];
                    $value = (string)$data->value;
                    error_log("Data: $name = $value");
                    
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
            } else {
                error_log("No ExtendedData found");
            }
            
            // Name alanını kontrol et
            if (!empty((string)$placemark->name)) {
                $field_data['name'] = (string)$placemark->name;
                error_log("Placemark name: " . $field_data['name']);
            }
            
            // Otomatik tarla adı oluştur (Ada/Parsel)
            if (!empty($field_data['ada']) && !empty($field_data['parsel_no'])) {
                $field_data['name'] = $field_data['ada'] . '/' . $field_data['parsel_no'];
                error_log("Auto-generated name from ada/parsel: " . $field_data['name']);
            }
            
            // Koordinatları al
            $coordinates = [];
            if ($placemark->Polygon) {
                error_log("Polygon found");
                $coord_text = (string)$placemark->Polygon->outerBoundaryIs->LinearRing->coordinates;
                $field_data['coordinates'] = parseCoordinates($coord_text);
                error_log("Polygon coordinates count: " . count($field_data['coordinates']));
            } elseif ($placemark->LineString) {
                error_log("LineString found");
                $coord_text = (string)$placemark->LineString->coordinates;
                $field_data['coordinates'] = parseCoordinates($coord_text);
                error_log("LineString coordinates count: " . count($field_data['coordinates']));
            } else {
                error_log("No Polygon or LineString found in Placemark");
            }
            
            // Alan hesapla (eğer ExtendedData'da yoksa)
            if (empty($field_data['area_hectare']) && !empty($field_data['coordinates'])) {
                $field_data['area_hectare'] = calculatePolygonArea($field_data['coordinates']);
                error_log("Area calculated: " . $field_data['area_hectare'] . " ha");
            }
        } else {
            error_log("No Placemark found in KML");
        }
        
        error_log("=== KML PARSING COMPLETED ===");
        error_log("Final field data: " . print_r($field_data, true));
        
        return $field_data;
        
    } catch (Exception $e) {
        error_log("KML Parse Exception: " . $e->getMessage());
        error_log("Exception trace: " . $e->getTraceAsString());
        // Manuel parsing deneyelim
        return parseKMLManually($kml_content, $default_name);
    }
}

?>