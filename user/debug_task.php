<?php
// debug_task.php - VERİTABANI DEBUG
require_once '../includes/config.php';
require_once '../includes/auth.php';

echo "<pre>";
echo "=== TASK DEBUG ===\n\n";

// 1. Kullanıcı bilgileri
echo "1. KULLANICI BİLGİLERİ:\n";
echo "User ID: " . $_SESSION['user_id'] . "\n";
echo "Role ID: " . $_SESSION['role_id'] . "\n";
echo "Username: " . $_SESSION['username'] . "\n\n";

// 2. Field bilgileri
$field_id = 1; // Test için
echo "2. FIELD BİLGİLERİ (ID: $field_id):\n";
try {
    $stmt = $pdo->prepare("
        SELECT f.*, pg.name as product_name, fa.name as farm_name
        FROM fields f
        LEFT JOIN product_groups pg ON f.product_group_id = pg.id
        LEFT JOIN farms fa ON f.farm_id = fa.id
        WHERE f.id = ?
    ");
    $stmt->execute([$field_id]);
    $field_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($field_info) {
        print_r($field_info);
    } else {
        echo "FIELD BULUNAMADI!\n";
    }
} catch (PDOException $e) {
    echo "FIELD SORGUSU HATASI: " . $e->getMessage() . "\n";
}
echo "\n";

// 3. Work Types kontrolü
echo "3. WORK TYPES KONTROLÜ:\n";
try {
    $stmt = $pdo->prepare("
        SELECT id, name, created_by, is_active
        FROM work_types 
        WHERE created_by = (SELECT created_by FROM users WHERE id = ?)
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $work_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($work_types) {
        echo "Work Types Bulundu:\n";
        print_r($work_types);
    } else {
        echo "WORK TYPES BULUNAMADI!\n";
        
        // Moderator ID'yi kontrol et
        $stmt = $pdo->prepare("SELECT created_by FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $moderator = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "Moderator ID: " . ($moderator['created_by'] ?? 'BULUNAMADI') . "\n";
    }
} catch (PDOException $e) {
    echo "WORK TYPES SORGUSU HATASI: " . $e->getMessage() . "\n";
}
echo "\n";

// 4. Tasks tablosu yapısı
echo "4. TASKS TABLOSU YAPISI:\n";
try {
    $stmt = $pdo->prepare("DESCRIBE tasks");
    $stmt->execute();
    $table_structure = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Tasks Tablosu Kolonları:\n";
    foreach ($table_structure as $column) {
        echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
    }
} catch (PDOException $e) {
    echo "TABLO YAPISI SORGUSU HATASI: " . $e->getMessage() . "\n";
}
echo "\n";

// 5. Test veri ekleme
echo "5. TEST VERİ EKLEME:\n";
if ($_POST['test_insert'] ?? false) {
    try {
        $test_data = [
            'field_id' => $field_id,
            'driver_id' => $_SESSION['user_id'],
            'operation_type_id' => 1, // Varsayılan
            'scheduled_date' => date('Y-m-d'),
            'notes' => 'Test iş - Debug',
            'status' => 'pending',
            'created_by' => $_SESSION['user_id']
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO tasks 
            (field_id, driver_id, operation_type_id, scheduled_date, notes, status, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            $test_data['field_id'],
            $test_data['driver_id'],
            $test_data['operation_type_id'],
            $test_data['scheduled_date'],
            $test_data['notes'],
            $test_data['status'],
            $test_data['created_by']
        ]);
        
        if ($result) {
            echo "✅ TEST VERİSİ BAŞARIYLA EKLENDİ!\n";
            echo "Eklenen ID: " . $pdo->lastInsertId() . "\n";
        } else {
            echo "❌ TEST VERİSİ EKLENEMEDİ!\n";
        }
        
    } catch (PDOException $e) {
        echo "❌ TEST EKLEME HATASI: " . $e->getMessage() . "\n";
    }
} else {
    echo "Test eklemek için: <form method='post' style='display:inline'><button name='test_insert' value='1'>Test Ekle</button></form>\n";
}
echo "\n";

// 6. Mevcut tasks kayıtları
echo "6. MEVCUT TASKS KAYITLARI:\n";
try {
    $stmt = $pdo->prepare("
        SELECT id, field_id, driver_id, status, operation_type_id, created_at
        FROM tasks 
        WHERE driver_id = ?
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $existing_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($existing_tasks) {
        echo "Son 5 task:\n";
        print_r($existing_tasks);
    } else {
        echo "HİÇ TASK KAYDI BULUNAMADI!\n";
    }
} catch (PDOException $e) {
    echo "TASKS SORGUSU HATASI: " . $e->getMessage() . "\n";
}

echo "</pre>";

// Basit form testi
echo "<hr><h3>BASİT FORM TESTİ</h3>";
echo "<form method='post'>";
echo "<input type='hidden' name='field_id' value='1'>";
echo "<input type='hidden' name='operation_type_id' value='1'>";
echo "<input type='hidden' name='notes' value='Test from debug'>";
echo "<button type='submit' name='debug_add_task'>Debug ile Ekle</button>";
echo "</form>";

if ($_POST['debug_add_task'] ?? false) {
    echo "<h4>DEBUG INSERT SONUCU:</h4>";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tasks 
            (field_id, driver_id, operation_type_id, scheduled_date, notes, status, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())
        ");
        
        $result = $stmt->execute([
            $_POST['field_id'],
            $_SESSION['user_id'],
            $_POST['operation_type_id'],
            date('Y-m-d'),
            $_POST['notes'],
            $_SESSION['user_id']
        ]);
        
        if ($result) {
            echo "<p style='color:green'>✅ BAŞARILI! ID: " . $pdo->lastInsertId() . "</p>";
        } else {
            echo "<p style='color:red'>❌ EKLEME BAŞARISIZ!</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color:red'>❌ HATA: " . $e->getMessage() . "</p>";
    }
}