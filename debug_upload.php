<?php
/**
 * Debug Upload - Detailed Error Information
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

require_once 'config/supabase_storage.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Debug Upload</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; border: 1px solid rgba(255,255,255,0.1); }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        .info { color: #3b82f6; font-weight: bold; }
        pre { background: rgba(0,0,0,0.4); padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 12px; white-space: pre-wrap; word-wrap: break-word; }
        .btn { background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%); color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; margin: 5px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 10px; border: 1px solid rgba(255,255,255,0.1); text-align: left; }
    </style>
</head>
<body>
<h1>🔍 Debug Supabase Upload</h1>
";

// Test 1: Configuration
echo "<div class='box'>";
echo "<h2>1. Configuration Check</h2>";
echo "<table>";
echo "<tr><th>Setting</th><th>Value</th></tr>";
echo "<tr><td>SUPABASE_URL</td><td>" . htmlspecialchars(SUPABASE_URL) . "</td></tr>";
echo "<tr><td>SUPABASE_ANON_KEY</td><td>" . htmlspecialchars(substr(SUPABASE_ANON_KEY, 0, 50)) . "...</td></tr>";
echo "<tr><td>SUPABASE_BUCKET</td><td>" . htmlspecialchars(SUPABASE_BUCKET) . "</td></tr>";
echo "</table>";

// Check if key is JWT
$keyParts = explode('.', SUPABASE_ANON_KEY);
if (count($keyParts) == 3) {
    echo "<p class='success'>✅ Key format is valid JWT</p>";
} else {
    echo "<p class='error'>❌ Key format is NOT JWT - This might be the problem!</p>";
    echo "<p class='info'>Anon key should start with 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...'</p>";
}
echo "</div>";

// Test 2: Check Bucket Exists
echo "<div class='box'>";
echo "<h2>2. Check Bucket Exists</h2>";

$url = SUPABASE_URL . '/storage/v1/buckets';
echo "<p><strong>Request:</strong> GET $url</p>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . SUPABASE_ANON_KEY
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
$errno = curl_errno($ch);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> <span class='" . ($httpCode == 200 ? 'success' : 'error') . "'>$httpCode</span></p>";
if ($errno || $error) {
    echo "<p class='error'><strong>cURL Error ($errno):</strong> $error</p>";
}

if ($httpCode == 200) {
    $buckets = json_decode($response, true);
    if (is_array($buckets)) {
        echo "<p class='success'>✅ Found " . count($buckets) . " bucket(s)</p>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Public</th><th>Exists</th></tr>";
        foreach ($buckets as $bucket) {
            $isPublic = $bucket['public'] ? '✅ Yes' : '❌ No';
            $exists = ($bucket['id'] === SUPABASE_BUCKET) ? '<span class="success">✅ THIS BUCKET</span>' : '❌';
            echo "<tr>";
            echo "<td>" . htmlspecialchars($bucket['id']) . "</td>";
            echo "<td>" . htmlspecialchars($bucket['name']) . "</td>";
            echo "<td>$isPublic</td>";
            echo "<td>$exists</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check if our bucket exists and is public
        $bucketFound = false;
        $bucketIsPublic = false;
        foreach ($buckets as $bucket) {
            if ($bucket['id'] === SUPABASE_BUCKET) {
                $bucketFound = true;
                $bucketIsPublic = $bucket['public'];
                break;
            }
        }
        
        if (!$bucketFound) {
            echo "<p class='error'>❌ Bucket '" . SUPABASE_BUCKET . "' NOT FOUND!</p>";
            echo "<p class='info'>Create bucket manually at: <a href='https://supabase.com/dashboard/project/niifycyypvhaossecvdk/storage/new' target='_blank' style='color: #595cf3;'>Supabase Storage Dashboard</a></p>";
        } elseif (!$bucketIsPublic) {
            echo "<p class='warning'>⚠️ Bucket exists but is NOT PUBLIC!</p>";
            echo "<p class='info'>Make bucket public in Supabase Dashboard → Storage → profile-photos → Settings</p>";
        } else {
            echo "<p class='success'>✅ Bucket exists and is public!</p>";
        }
    }
} else {
    echo "<p class='error'>❌ Failed to list buckets</p>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}
echo "</div>";

// Test 3: Upload Test Image
echo "<div class='box'>";
echo "<h2>3. Upload Test Image</h2>";

// Create test image
$testImage = imagecreatetruecolor(100, 100);
$white = imagecolorallocate($testImage, 255, 255, 255);
$blue = imagecolorallocate($testImage, 89, 92, 243);
imagefill($testImage, 0, 0, $white);
imagefilledrectangle($testImage, 25, 25, 75, 75, $blue);

$testFileName = 'test_upload_' . time() . '.png';
$tempFile = tempnam(sys_get_temp_dir(), 'upload_test');
imagepng($testImage, $tempFile);
imagedestroy($testImage);

$fileSize = filesize($tempFile);
$fileType = mime_content_type($tempFile);

echo "<p><strong>Test File:</strong> $testFileName</p>";
echo "<p><strong>File Size:</strong> " . number_format($fileSize) . " bytes</p>";
echo "<p><strong>File Type:</strong> $fileType</p>";

// Upload
$uploadUrl = SUPABASE_URL . '/storage/v1/object/' . SUPABASE_BUCKET . '/' . $testFileName;
echo "<p><strong>Upload URL:</strong> <a href='$uploadUrl' target='_blank' style='color: #595cf3;'>" . htmlspecialchars($uploadUrl) . "</a></p>";

$fileContent = file_get_contents($tempFile);

$ch = curl_init($uploadUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . SUPABASE_ANON_KEY,
    'Content-Type: ' . $fileType,
    'x-upsert: true',
    'Cache-Control: public, max-age=31536000'
]);
curl_setopt($ch, CURLOPT_VERBOSE, true);

$verbose = fopen('php://temp', 'w+');
curl_setopt($ch, CURLOPT_STDERR, $verbose);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
$errno = curl_errno($ch);
rewind($verbose);
$verboseLog = stream_get_contents($verbose);

curl_close($ch);

echo "<p><strong>HTTP Code:</strong> <span class='" . (($httpCode >= 200 && $httpCode < 300) ? 'success' : 'error') . "'>$httpCode</span></p>";

if ($errno || $error) {
    echo "<p class='error'><strong>cURL Error ($errno):</strong> $error</p>";
}

echo "<h3>Response:</h3>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

if ($verboseLog) {
    echo "<h3>cURL Verbose Log:</h3>";
    echo "<pre>" . htmlspecialchars($verboseLog) . "</pre>";
}

if ($httpCode >= 200 && $httpCode < 300) {
    $publicUrl = SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/' . $testFileName;
    echo "<p class='success'>✅ UPLOAD SUCCESSFUL!</p>";
    echo "<p><strong>Public URL:</strong> <a href='$publicUrl' target='_blank' style='color: #595cf3;'>$publicUrl</a></p>";
    echo "<img src='$publicUrl' style='max-width: 200px; border: 3px solid #10b981; border-radius: 8px;'>";
} else {
    echo "<p class='error'>❌ UPLOAD FAILED</p>";
    echo "<h3>Common Issues:</h3>";
    echo "<ul>";
    echo "<li>Bucket doesn't exist</li>";
    echo "<li>Bucket is not public</li>";
    echo "<li>Bucket policies block uploads</li>";
    echo "<li>Wrong anon key</li>";
    echo "<li>CORS issues</li>";
    echo "</ul>";
    
    if ($httpCode == 401 || $httpCode == 403) {
        echo "<p class='warning'>⚠️ Authentication/Authorization error - Check your anon key!</p>";
    } elseif ($httpCode == 404) {
        echo "<p class='warning'>⚠️ Bucket not found - Create bucket 'profile-photos' in Supabase Dashboard!</p>";
    }
}

unlink($tempFile);
echo "</div>";

// Test 4: Error Log Check
echo "<div class='box'>";
echo "<h2>4. PHP Error Log</h2>";
$logFile = ini_get('error_log');
if ($logFile && file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $supabaseLogs = preg_grep('/supabase|upload|storage/i', explode("\n", $logContent));
    if ($supabaseLogs) {
        echo "<p>Found " . count($supabaseLogs) . " relevant log entries:</p>";
        echo "<pre>" . htmlspecialchars(implode("\n", array_slice($supabaseLogs, -10))) . "</pre>";
    } else {
        echo "<p class='info'>No Supabase-related logs found</p>";
    }
} else {
    echo "<p class='info'>Error log not available or empty</p>";
}
echo "</div>";

echo "<div class='box'>";
echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Check HTTP Code above</li>";
echo "<li>If 404: Create bucket 'profile-photos' in Supabase Dashboard</li>";
echo "<li>If 401/403: Check anon key is correct</li>";
echo "<li>If bucket exists: Check bucket is PUBLIC</li>";
echo "<li>Screenshot this page and share if still having issues</li>";
echo "</ol>";
echo "<p><a href='index.php?page=settings' class='btn'>⚙️ Go to Settings</a></p>";
echo "</div>";

echo "</body></html>";
?>
