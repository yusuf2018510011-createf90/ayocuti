<?php
/**
 * Quick Setup - PostgreSQL Local
 * Lebih cepat untuk development di localhost
 */

error_reporting(0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Setup - AyoCuti</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #0a0b1e 0%, #1a1b3a 100%);
            color: #fff;
            padding: 40px 20px;
            min-height: 100vh;
        }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { 
            color: #595cf3; 
            text-align: center; 
            margin-bottom: 10px;
            font-size: 2.5em;
        }
        .subtitle {
            text-align: center;
            color: rgba(255,255,255,0.7);
            margin-bottom: 40px;
        }
        .card {
            background: rgba(255,255,255,0.05);
            padding: 30px;
            border-radius: 16px;
            margin: 20px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .card h2 {
            color: #595cf3;
            margin-bottom: 15px;
            font-size: 1.5em;
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        .info { color: #3b82f6; }
        
        .option {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: rgba(89, 92, 243, 0.1);
            border-radius: 12px;
            margin: 15px 0;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .option:hover {
            border-color: #595cf3;
            transform: translateX(5px);
        }
        .option.selected {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.1);
        }
        .option-icon {
            font-size: 2em;
            min-width: 50px;
            text-align: center;
        }
        .option-content { flex: 1; }
        .option-title { font-weight: 700; font-size: 1.2em; margin-bottom: 5px; }
        .option-desc { color: rgba(255,255,255,0.7); font-size: 0.9em; }
        .option-speed { 
            font-size: 0.85em; 
            padding: 4px 12px; 
            border-radius: 20px;
            display: inline-block;
            margin-top: 8px;
        }
        .speed-fast { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .speed-slow { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
        
        .btn {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1em;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 10px 5px;
        }
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(89, 92, 243, 0.4);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        .btn-large {
            padding: 20px 60px;
            font-size: 1.2em;
        }
        
        pre {
            background: rgba(0,0,0,0.3);
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 0.9em;
        }
        
        .comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        .compare-card {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        .compare-local {
            background: rgba(16, 185, 129, 0.1);
            border: 2px solid rgba(16, 185, 129, 0.3);
        }
        .compare-supabase {
            background: rgba(239, 68, 68, 0.1);
            border: 2px solid rgba(239, 68, 68, 0.3);
        }
        .compare-speed {
            font-size: 2.5em;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .steps {
            counter-reset: step;
            margin: 20px 0;
        }
        .step {
            display: flex;
            gap: 15px;
            margin: 15px 0;
            padding: 15px;
            background: rgba(255,255,255,0.03);
            border-radius: 8px;
        }
        .step::before {
            counter-increment: step;
            content: counter(step);
            width: 35px;
            height: 35px;
            background: #595cf3;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .config-box {
            background: rgba(0,0,0,0.3);
            padding: 20px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            margin: 15px 0;
        }
        .config-line {
            padding: 5px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .config-line:last-child { border-bottom: none; }
        .config-key { color: #595cf3; }
        .config-value { color: #10b981; }
    </style>
</head>
<body>
<div class="container">
    <h1>⚡ Quick Setup</h1>
    <p class="subtitle">Pilih mode database untuk performa optimal</p>
    
    <!-- Performance Comparison -->
    <div class="card">
        <h2>📊 Perbandingan Performa</h2>
        <div class="comparison">
            <div class="compare-card compare-local">
                <div>PostgreSQL Lokal</div>
                <div class="compare-speed success">~10ms</div>
                <div>Sangat Cepat!</div>
                <div class="success" style="margin-top: 10px;">✓ Recommended untuk Development</div>
            </div>
            <div class="compare-card compare-supabase">
                <div>Supabase (Cloud)</div>
                <div class="compare-speed error">~500-2000ms</div>
                <div>Lambat (Internet)</div>
                <div class="warning" style="margin-top: 10px;">⚠ Hanya untuk Production</div>
            </div>
        </div>
    </div>
    
    <!-- Option Selection -->
    <div class="card">
        <h2>🎯 Pilih Mode Database</h2>
        
        <div class="option" onclick="selectOption('local')" id="option-local">
            <div class="option-icon">🚀</div>
            <div class="option-content">
                <div class="option-title">PostgreSQL Lokal</div>
                <div class="option-desc">Database di komputer Anda - Sangat cepat untuk development</div>
                <div class="option-speed speed-fast">⚡ 10-50ms response time</div>
            </div>
        </div>
        
        <div class="option" onclick="selectOption('supabase')" id="option-supabase">
            <div class="option-icon">☁️</div>
            <div class="option-content">
                <div class="option-title">Supabase (Cloud)</div>
                <div class="option-desc">Database remote Supabase - Cocok untuk production</div>
                <div class="option-speed speed-slow">🐌 500-2000ms response time</div>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <button class="btn btn-large" onclick="applySelection()">Terapkan Pilihan</button>
        </div>
    </div>
    
    <!-- Installation Steps -->
    <div class="card" id="steps-local" style="display: none;">
        <h2>📥 Install PostgreSQL Lokal</h2>
        <div class="steps">
            <div class="step">
                <div>
                    <strong>Download PostgreSQL</strong>
                    <p style="color: rgba(255,255,255,0.7); margin-top: 5px;">
                        Download dari <a href="https://www.postgresql.org/download/windows/" target="_blank" style="color: #595cf3;">postgresql.org</a>
                        atau gunakan <a href="https://www.enterprisedb.com/downloads/postgres-postgresql-downloads" target="_blank" style="color: #595cf3;">EnterpriseDB</a>
                    </p>
                </div>
            </div>
            <div class="step">
                <div>
                    <strong>Install dengan setting default</strong>
                    <p style="color: rgba(255,255,255,0.7); margin-top: 5px;">
                        Password default: <code style="background: rgba(255,255,255,0.1); padding: 2px 8px; border-radius: 4px;">postgres</code>
                    </p>
                </div>
            </div>
            <div class="step">
                <div>
                    <strong>Jalankan setup_database.php</strong>
                    <p style="color: rgba(255,255,255,0.7); margin-top: 5px;">
                        <a href="setup_database.php" style="color: #10b981;">Klik disini</a> untuk membuat tabel otomatis
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card" id="steps-supabase" style="display: none;">
        <h2>☁️ Menggunakan Supabase</h2>
        <div class="steps">
            <div class="step">
                <div>
                    <strong>Pastikan koneksi internet aktif</strong>
                    <p style="color: rgba(255,255,255,0.7); margin-top: 5px;">
                        Supabase adalah database cloud yang membutuhkan koneksi internet
                    </p>
                </div>
            </div>
            <div class="step">
                <div>
                    <strong>Verifikasi credentials Supabase</strong>
                    <p style="color: rgba(255,255,255,0.7); margin-top: 5px;">
                        Cek file <code>config/database.php</code> untuk memastikan credentials benar
                    </p>
                </div>
            </div>
            <div class="step">
                <div>
                    <strong>Optimasi: Enable Connection Pooling</strong>
                    <p style="color: rgba(255,255,255,0.7); margin-top: 5px;">
                        Di Supabase Dashboard: Settings → Database → Connection Pooling → Enable
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Current Config -->
    <div class="card">
        <h2>🔧 Konfigurasi Saat Ini</h2>
        <div class="config-box">
            <?php
            require_once 'config/database.php';
            $dbType = $GLOBALS['DB_TYPE'] ?? 'UNKNOWN';
            ?>
            <div class="config-line">
                <span class="config-key">Database Type:</span> 
                <span class="config-value"><?php echo $dbType; ?></span>
            </div>
            <div class="config-line">
                <span class="config-key">Response Time:</span> 
                <span class="config-value" id="response-time">Testing...</span>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="performance_test.php" class="btn btn-secondary">📊 Test Performance</a>
            <a href="index.php" class="btn">🏠 Dashboard</a>
        </div>
    </div>
</div>

<script>
let selectedMode = '<?php echo $USE_LOCAL_DB ?? true ? "local" : "supabase"; ?>';

function selectOption(mode) {
    selectedMode = mode;
    document.querySelectorAll('.option').forEach(el => el.classList.remove('selected'));
    document.getElementById('option-' + mode).classList.add('selected');
    
    document.getElementById('steps-local').style.display = mode === 'local' ? 'block' : 'none';
    document.getElementById('steps-supabase').style.display = mode === 'supabase' ? 'block' : 'none';
}

function applySelection() {
    // Create a simple form to update config
    const config = {
        local: {
            useLocal: true,
            message: 'Mode PostgreSQL Lokal diaktifkan!'
        },
        supabase: {
            useLocal: false,
            message: 'Mode Supabase diaktifkan!'
        }
    };
    
    const selected = config[selectedMode];
    
    // Show config update instructions
    alert(selected.message + '\n\nEdit file config/database.php:\n$USE_LOCAL_DB = ' + (selected.useLocal ? 'true' : 'false') + ';');
}

// Test response time
async function testResponseTime() {
    const start = performance.now();
    try {
        await fetch('performance_test.php?quick=1');
        const end = performance.now();
        const time = (end - start).toFixed(0);
        document.getElementById('response-time').textContent = time + 'ms';
        
        if (time < 100) {
            document.getElementById('response-time').className = 'config-value success';
        } else if (time < 500) {
            document.getElementById('response-time').className = 'config-value warning';
        } else {
            document.getElementById('response-time').className = 'config-value error';
        }
    } catch (e) {
        document.getElementById('response-time').textContent = 'Error';
    }
}

// Initialize
selectOption(selectedMode);
testResponseTime();
</script>
</body>
</html>
