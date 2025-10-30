<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

echo "<pre>";
echo "=== BASİT INSERT TEST ===\n\n";

// Test verisi
$test_data = [
    'field_id' => 1,
    'driver_id' => $_SESSION['user_id'],
    'operation_type_id' => 1,
    'scheduled_date' => date('Y-m-d'),
    'notes' => 'Test from debug page',
    'status' => 'pending',
    'created_by' => $_SESSION['user_id']
];

echo "Test Verisi:\n";
print_r($test_data);
echo "\n";

try {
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
        echo "✅ BAŞARILI! Yeni ID: " . $pdo->lastInsertId() . "\n";
    } else {
        echo "❌ EKLEME BAŞARISIZ! (execute false döndü)\n";
    }
    
} catch (PDOException $e) {
    echo "❌ HATA: " . $e->getMessage() . "\n";
    echo "Hata Kodu: " . $e->getCode() . "\n";
}

echo "\n=== SON 5 TASK ===\n";
try {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE driver_id = ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($tasks) {
        foreach ($tasks as $task) {
            echo "ID: {$task['id']}, Field: {$task['field_id']}, Status: {$task['status']}, Created: {$task['created_at']}\n";
        }
    } else {
        echo "Hiç task bulunamadı\n";
    }
} catch (PDOException $e) {
    echo "Sorgu hatası: " . $e->getMessage() . "\n";
}

echo "</pre>";