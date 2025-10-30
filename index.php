<?php
// index.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Rol kontrolü ve yönlendirme
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role_id']) {
        case 1: // Admin
            header('Location: /admin/');
            break;
        case 2: // Moderator
            header('Location: /moderator/');
            break;
        case 3: // User
            header('Location: /user/');
            break;
        default:
            header('Location: /login.php');
    }
    exit;
} else {
    header('Location: /login.php');
    exit;
}
?>