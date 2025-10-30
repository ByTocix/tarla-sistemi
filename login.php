<?php
// login.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Auth instance oluştur
try {
    $auth = new Auth($pdo);
} catch (Exception $e) {
    die("Auth hatası: " . $e->getMessage());
}

$error = '';

// Ban kontrolü
if (isset($_GET['banned'])) {
    $error = 'Hesabınız banlanmış! Lütfen sistem yöneticisi ile iletişime geçin.';
}

if ($_POST['login'] ?? false) {
    // sanitize_input fonksiyonun varsa kullan; yoksa aşağıdakiyle devam et
    $username = function_exists('sanitize_input')
        ? sanitize_input($_POST['username'])
        : trim($_POST['username'] ?? '');

    $password = $_POST['password'] ?? '';

    $result = $auth->login($username, $password);

    if ($result['success']) {
        header('Location: /');
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <!-- Mobil ölçekleme — ÖNEMLİ -->
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Giriş - Tarla Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --bg1:#198754;
            --bg2:#146c43;
        }
        body {
            background: linear-gradient(135deg, var(--bg1), var(--bg2));
            min-height: 100vh;
        }
        .login-card {
            max-width: 420px;
            margin: 96px auto;
            border-radius: 16px;
        }
        .card-title i { vertical-align: -2px; }

        /* Dokunmatik boyutlar ve tipografi: küçük ekranlarda büyüt */
        @media (max-width: 576px) {
            .login-card { margin: 32px auto; }
            .card-body { padding: 1.25rem !important; }
            h3.card-title { font-size: 1.5rem; }
            label.form-label { font-size: 1rem; }
            .form-control {
                font-size: 1.05rem;
                padding: 0.9rem 1rem;
                min-height: 48px; /* 44px ve üzeri dokunmatik önerisi */
            }
            .btn {
                font-size: 1.05rem;
                padding: 0.9rem 1rem;
                min-height: 48px;
            }
            .text-muted small, .text-muted { font-size: .9rem; }
        }

        /* Orta ekranlarda hafif büyütmeler */
        @media (min-width: 577px) and (max-width: 768px) {
            .form-control, .btn {
                min-height: 46px;
            }
        }
    </style>
</head>
<body>
    <div class="container py-3">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-6 col-lg-4">
                <div class="card login-card shadow-lg">
                    <div class="card-body p-4">
                        <h3 class="card-title text-center text-success mb-4">
                            <i class="bi bi-geo-alt-fill"></i> Tarla Takip
                        </h3>

                        <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle"></i>
                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (stripos($error, 'ban') !== false): ?>
                                <br><small>Lütfen sistem yöneticisi ile iletişime geçin.</small>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <form method="post" novalidate>
                            <div class="mb-3">
                                <label class="form-label" for="username">Kullanıcı Adı veya Email</label>
                                <input
                                    type="text"
                                    name="username"
                                    id="username"
                                    class="form-control"
                                    required
                                    autofocus
                                    inputmode="text"
                                    autocomplete="username"
                                    spellcheck="false"
                                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                >
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Şifre</label>
                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    class="form-control"
                                    required
                                    autocomplete="current-password"
                                >
                            </div>
                            <button
                                type="submit"
                                name="login"
                                value="1"
                                class="btn btn-success w-100"
                            >
                                <i class="bi bi-box-arrow-in-right"></i> Giriş Yap
                            </button>
                        </form>

                        <div class="text-center mt-3">
                            <small class="text-muted d-block">
                                Test Kullanıcıları:
                            </small>
                            <small class="text-muted">
                                <strong>admin / 123456</strong> –
                                <strong>moderator / 123456</strong> –
                                <strong>user / 123456</strong>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Ek: alt boşluk küçük ekranlarda parmağa alan bıraksın -->
                <div class="my-4 d-sm-none"></div>
            </div>
        </div>
    </div>
</body>
</html>
