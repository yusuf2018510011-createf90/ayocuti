<?php
session_start();

// Handle database connection error gracefully
require_once 'config/database.php';

// Check if database connection failed
if (!isset($conn) || $conn === null || (isset($dbConnectionError) && $dbConnectionError)) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Service Unavailable - <?= APP_NAME ?></title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                background: white;
                border-radius: 16px;
                padding: 40px;
                max-width: 500px;
                text-align: center;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            }
            .icon { font-size: 64px; margin-bottom: 20px; }
            h1 { color: #333; margin-bottom: 16px; font-size: 28px; }
            p { color: #666; line-height: 1.6; margin-bottom: 24px; }
            .btn {
                display: inline-block;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 12px 32px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 600;
                transition: transform 0.2s;
            }
            .btn:hover { transform: translateY(-2px); }
            .status { 
                background: #fff3cd; 
                border: 1px solid #ffc107;
                color: #856404;
                padding: 12px;
                border-radius: 8px;
                margin-top: 20px;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="icon">🔧</div>
            <h1>Service Unavailable</h1>
            <p>Maaf, layanan sedang tidak tersedia. Silakan coba lagi beberapa saat.</p>
            <a href="index.php" class="btn">Coba Lagi</a>
            <?php if (defined('APP_NAME')): ?>
            <div class="status">
                <strong><?= htmlspecialchars(APP_NAME) ?></strong> - Database connection unavailable
            </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

include 'laman.php';
