<?php
// unauthorized.php - YETKİSİZ ERİŞİM SAYFASI
header("refresh:5;url=index.php");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yetkisiz Erişim - Tarla Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .error-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 1.5rem;
        }
        .countdown {
            font-size: 1.2rem;
            font-weight: 600;
            color: #6c757d;
            margin-top: 1rem;
        }
        .btn-home {
            background: #198754;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }
        .btn-home:hover {
            background: #146c43;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(25, 135, 84, 0.3);
        }
        .pulse {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="error-container pulse">
        <div class="error-icon">
            <i class="bi bi-shield-lock"></i>
        </div>
        
        <h1 class="text-danger mb-3">Yetkisiz Erişim</h1>
        
        <p class="text-muted mb-4">
            Bu sayfaya erişim izniniz bulunmamaktadır. 
            Lütfen sistem yöneticinizle iletişime geçin veya giriş yapmayı deneyin.
        </p>
        
        <div class="countdown" id="countdown">
            5 saniye içinde ana sayfaya yönlendirileceksiniz...
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-home">
                <i class="bi bi-house-fill me-2"></i>
                Hemen Ana Sayfaya Git
            </a>
        </div>
        
        <div class="mt-4">
            <small class="text-muted">
                <i class="bi bi-info-circle me-1"></i>
                Sorun devam ederse lütfen yöneticinize başvurun
            </small>
        </div>
    </div>

    <script>
        // Geri sayım animasyonu
        let seconds = 5;
        const countdownElement = document.getElementById('countdown');
        
        const countdownInterval = setInterval(function() {
            seconds--;
            countdownElement.innerHTML = `${seconds} saniye içinde ana sayfaya yönlendirileceksiniz...`;
            
            if (seconds <= 0) {
                clearInterval(countdownInterval);
                countdownElement.innerHTML = 'Yönlendiriliyor...';
            }
        }, 1000);
        
        // Manuel yönlendirme için
        document.querySelector('.btn-home').addEventListener('click', function() {
            countdownElement.innerHTML = 'Yönlendiriliyor...';
            clearInterval(countdownInterval);
        });
    </script>
</body>
</html>