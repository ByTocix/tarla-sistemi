<?php
// moderator/fields.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Moderator yetkisi kontrolü
if ($_SESSION['role_id'] != 2) {
    header('Location: /unauthorized.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// AJAX istekleri için handler - SADECE POST isteklerinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'handlers/ajax_handlers.php';
    exit;
}

// Normal sayfa yükleme için devam et
require_once '../includes/header.php';
$page_title = "Tarla Yönetimi";

// İstatistikler ve listeler
require_once 'handlers/data_handlers.php';

// HTML görünümünü include et
include 'views/field_management_view.php';

require_once '../includes/footer.php';
?>