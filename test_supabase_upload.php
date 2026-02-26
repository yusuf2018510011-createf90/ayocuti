<?php
/**
 * Test Supabase Upload
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/supabase_storage.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Supabase Upload</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>🧪 Test Supabase Storage Upload</h1>
";

echo "<div class='box'>";
echo "<h2>Configuration</h2>";
echo "<p><strong>SUPABASE_URL:</strong> " . SUPABASE_URL . "</p>";
echo "<p><strong>SUPABASE_ANON_KEY:</strong> " . substr(SUPABASE_ANON_KEY, 0, 20) . "...</p>";
echo "<p><strong>SUPABASE_BUCKET:</strong> " . SUPABASE_BUCKET . "</p>";
echo "</div>";

// Test 1: Check connection
echo "<div class='box'>";
echo "<h2>Test 1: Check Bucket Access</h2>";

$url = SUPABASE_URL . '/storage/v1/buckets/' . SUPABASE_BUCKET;
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . SUPABASE_ANON_KEY
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p>HTTP Code: <strong>$httpCode</strong></p>";
if ($error) {
    echo "<p class='error'>Error: $error</p>";
}
echo "<pre>" . htmlspecialchars($response) . "</pre>";

if ($httpCode == 200) {
    echo "<p class='success'>✅ Bucket accessible!</p>";
} else {
    echo "<p class='error'>❌ Cannot access bucket. Check:</p>";
    echo "<ul>";
    echo "<li>Bucket name is correct</li>";
    echo "<li>Token is valid</li>";
    echo "<li>Bucket policies allow access</li>";
    echo "</ul>";
}
echo "</div>";

// Test 2: Upload test image
echo "<div class='box'>";
echo "<h2>Test 2: Upload Test Image</h2>";

// Create a test image
$testImage = imagecreatetruecolor(100, 100);
$white = imagecolorallocate($testImage, 255, 255, 255);
$blue = imagecolorallocate($testImage, 89, 92, 243);
imagefill($testImage, 0, 0, $white);
imagefilledrectangle($testImage, 25, 25, 75, 75, $blue);

$testFileName = 'test_' . time() . '.png';
$tempFile = tempnam(sys_get_temp_dir(), 'upload_test');
imagepng($testImage, $tempFile);
imagedestroy($testImage);

echo "<p>Test file created: $testFileName</p>";

// Upload
$uploadUrl = SUPABASE_URL . '/storage/v1/object/' . SUPABASE_BUCKET . '/' . $testFileName;
$fileContent = file_get_contents($tempFile);

$ch = curl_init($uploadUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . SUPABASE_ANON_KEY,
    'Content-Type: image/png',
    'x-upsert: true',
    'Cache-Control: public, max-age=31536000'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p>HTTP Code: <strong>$httpCode</strong></p>";
if ($error) {
    echo "<p class='error'>cURL Error: $error</p>";
}
echo "<pre>Response: " . htmlspecialchars($response) . "</pre>";

if ($httpCode >= 200 && $httpCode < 300) {
    $publicUrl = SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/' . $testFileName;
    echo "<p class='success'>✅ Upload successful!</p>";
    echo "<p><strong>Public URL:</strong> <a href='$publicUrl' target='_blank' style='color: #595cf3;'>$publicUrl</a></p>";
    echo "<img src='$publicUrl' style='max-width: 200px; border: 2px solid #595cf3; border-radius: 8px;'>";
} else {
    echo "<p class='error'>❌ Upload failed</p>";
    echo "<h3>Possible Issues:</h3>";
    echo "<ul>";
    echo "<li>Bucket doesn't exist</li>";
    echo "<li>Bucket is not public</li>";
    echo "<li>Token doesn't have upload permission</li>";
    echo "<li>Bucket policies block uploads</li>";
    echo "</ul>";
}

// Cleanup
unlink($tempFile);

echo "</div>";

// Test 3: Check token type
echo "<div class='box'>";
echo "<h2>Test 3: Token Information</h2>";

$tokenParts = explode('.', SUPABASE_ANON_KEY);
echo "<p>Token parts: <strong>" . count($tokenParts) . "</strong></p>";

if (count($tokenParts) == 3) {
    echo "<p class='info'>ℹ️ Token looks like a JWT (anon/service token)</p>";
    $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[1])), true);
    if ($payload) {
        echo "<pre>" . json_encode($payload, JSON_PRETTY_PRINT) . "</pre>";
    }
} else {
    echo "<p class='error'>⚠️ Token doesn't look like JWT. This might be a service token (sbp_...)</p>";
    echo "<p>Service tokens (sbp_...) should be used differently. Try using the anon 'public' key instead.</p>";
}

echo "</div>";

echo "<div class='box'>";
echo "<h2>How to Fix:</h2>";
echo "<ol>";
echo "<li>Go to <a href='https://supabase.com/dashboard/project/niifycyypvhaossecvdk/settings/api' target='_blank' style='color: #595cf3;'>Supabase Dashboard → Settings → API</a></li>";
echo "<li>Copy the <strong>'anon' 'public'</strong> key (starts with eyJ...)</li>";
echo "<li>Replace SUPABASE_ANON_KEY in config/supabase_storage.php</li>";
echo "<li>Make sure bucket 'profile-photos' exists and is public</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>
