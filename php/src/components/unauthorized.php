<?php
/**
 * Unauthorized Access Page
 * Shows when user tries to access a page they don't have permission for
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - Nimonspedia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .unauthorized-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 60px 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }

        .unauthorized-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        .unauthorized-title {
            font-size: 32px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 16px;
        }

        .unauthorized-message {
            font-size: 18px;
            color: #718096;
            margin-bottom: 12px;
            line-height: 1.6;
        }

        .unauthorized-submessage {
            font-size: 14px;
            color: #a0aec0;
            margin-bottom: 32px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            display: inline-block;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f7fafc;
            color: #4a5568;
            border: 2px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #edf2f7;
            border-color: #cbd5e0;
        }

        .divider {
            margin: 24px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-text {
            font-size: 14px;
            color: #718096;
            margin-top: 20px;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 32px;
            text-decoration: none;
            display: inline-block;
        }

        @media (max-width: 480px) {
            .unauthorized-container {
                padding: 40px 24px;
            }

            .unauthorized-title {
                font-size: 24px;
            }

            .unauthorized-message {
                font-size: 16px;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="unauthorized-container">
        <a href="/" class="logo">🛒 nimonspedia</a>
        
        <div class="unauthorized-icon">🔒</div>
        
        <h1 class="unauthorized-title">Akses Ditolak</h1>
        
        <p class="unauthorized-message">
            Maaf, Anda tidak memiliki izin untuk mengakses halaman ini.
        </p>
        
        <p class="unauthorized-submessage">
            <?php if (!isset($_SESSION['user_id'])): ?>
                Silakan login terlebih dahulu untuk mengakses halaman ini.
            <?php else: ?>
                Halaman ini hanya dapat diakses oleh <?= htmlspecialchars($_GET['required_role'] ?? 'pengguna tertentu') ?>.
            <?php endif; ?>
        </p>

        <div class="button-group">
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="/login.php" class="btn btn-primary">🔑 Login</a>
                <a href="/register.php" class="btn btn-secondary">📝 Daftar</a>
            <?php else: ?>
                <a href="javascript:history.back()" class="btn btn-secondary">← Kembali</a>
                <a href="/" class="btn btn-primary">🏠 Beranda</a>
            <?php endif; ?>
        </div>

        <div class="divider"></div>

        <p class="info-text">
            Jika Anda yakin ini adalah kesalahan, silakan hubungi administrator.
        </p>
    </div>
</body>
</html>
