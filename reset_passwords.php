<?php
// reset_passwords.php - BU DOSYAYI OLUŞTUR VE ÇALIŞTIR
require_once 'includes/config.php';

echo "<h3>Şifre Sıfırlama İşlemi</h3>";

// 123456 şifresinin hash'i
$new_password = '123456';
$password_hash = password_hash($new_password, PASSWORD_DEFAULT);

// Tüm kullanıcıların şifresini güncelle
$users = ['admin', 'moderator', 'user'];
$updated_count = 0;

foreach ($users as $username) {
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = ?");
    if ($stmt->execute([$password_hash, $username])) {
        echo "✅ $username şifresi güncellendi: $new_password<br>";
        $updated_count++;
    } else {
        echo "❌ $username şifresi güncellenemedi<br>";
    }
}

echo "<br><strong>Toplam $updated_count kullanıcı güncellendi.</strong>";
echo "<p>Bu dosyayı hemen sil!</p>";
?>