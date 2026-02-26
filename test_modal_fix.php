<!DOCTYPE html>
<html>
<head>
    <title>Clear Cache & Test Modal</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <style>
        body { 
            font-family: monospace; 
            background: #1a1b3a; 
            color: #fff; 
            padding: 20px;
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        .box { 
            background: rgba(255,255,255,0.05); 
            padding: 20px; 
            border-radius: 12px; 
            margin: 20px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .btn {
            background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }
    </style>
</head>
<body>
    <h1>🔧 Fix Modal User Management</h1>
    
    <div class="box">
        <h2>✅ Masalah Ditemukan & Diperbaiki!</h2>
        <p class="info"><strong>Penyebab:</strong> Ada 2 modal dengan ID sama (<code>userModal</code>)</p>
        <ul>
            <li>❌ <code>components/header.php</code> - Modal lama (5 field) - <span class="success">SUDAH DIHAPUS</span></li>
            <li>✅ <code>components/user_modal_wizard.php</code> - Modal baru (3 steps) - <span class="success">AKTIF</span></li>
        </ul>
    </div>
    
    <div class="box">
        <h2>🔄 Clear Browser Cache</h2>
        <p>Modal lama mungkin masih muncul karena browser cache. Lakukan salah satu:</p>
        
        <h3>Cara 1: Hard Refresh (Recommended)</h3>
        <ul>
            <li><strong>Windows:</strong> Tekan <code>Ctrl + Shift + R</code> atau <code>Ctrl + F5</code></li>
            <li><strong>Mac:</strong> Tekan <code>Cmd + Shift + R</code></li>
        </ul>
        
        <h3>Cara 2: Clear Cache Manual</h3>
        <ol>
            <li>Buka DevTools (F12)</li>
            <li>Klik kanan tombol Refresh</li>
            <li>Pilih "Empty Cache and Hard Reload"</li>
        </ol>
        
        <h3>Cara 3: Clear via Settings</h3>
        <ol>
            <li>Chrome: Settings → Privacy → Clear browsing data</li>
            <li>Firefox: Options → Privacy → Clear Data</li>
            <li>Edge: Settings → Privacy → Clear browsing data</li>
        </ol>
    </div>
    
    <div class="box">
        <h2>📁 File yang Diperbaiki</h2>
        <ul>
            <li class="success">✅ <code>views/users.php</code> - Include wizard modal</li>
            <li class="success">✅ <code>components/header.php</code> - Hapus modal lama</li>
            <li class="success">✅ <code>components/user_modal_wizard.php</code> - Modal 3 steps</li>
        </ul>
    </div>
    
    <div class="box">
        <h2>🧪 Testing</h2>
        <ol>
            <li>Clear cache browser (lihat di atas)</li>
            <li>Buka halaman User Management</li>
            <li>Klik "Tambah User"</li>
            <li>Harusnya muncul modal dengan 3 steps:</li>
        </ol>
        <ul style="margin-left: 40px;">
            <li>Step 1: Informasi Pribadi (8 field)</li>
            <li>Step 2: Akun & Foto (3 field)</li>
            <li>Step 3: Konfirmasi Data</li>
        </ul>
    </div>
    
    <div class="box">
        <h2>🎯 Modal Baru Features</h2>
        <ul>
            <li>✅ 3 Step Wizard dengan progress bar</li>
            <li>✅ 11 total fields (bukan 5 lagi)</li>
            <li>✅ Password toggle visibility</li>
            <li>✅ Photo preview 120x120px</li>
            <li>✅ Validation per step</li>
            <li>✅ Confirmation page di step 3</li>
            <li>✅ Edit mode dengan password visible</li>
        </ul>
    </div>
    
    <div class="box">
        <h2>🔍 Troubleshooting</h2>
        <p class="error">Jika masih muncul modal lama setelah clear cache:</p>
        <ol>
            <li>Pastikan file <code>components/header.php</code> sudah tidak ada modal userModal</li>
            <li>Restart web server (Apache/XAMPP)</li>
            <li>Clear PHP opcode cache (restart Apache)</li>
            <li>Test di incognito/private mode</li>
        </ol>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="index.php?page=users" class="btn">📋 Buka User Management</a>
        <button onclick="location.reload()" class="btn">🔄 Refresh Page Ini</button>
    </div>
    
    <script>
        // Auto check if modal is correct
        setTimeout(() => {
            fetch('components/user_modal_wizard.php')
                .then(r => r.text())
                .then(html => {
                    if (html.includes('step1') && html.includes('step2') && html.includes('step3')) {
                        console.log('✅ Wizard modal loaded correctly');
                    } else {
                        console.error('❌ Wizard modal missing steps');
                    }
                });
        }, 1000);
    </script>
</body>
</html>
