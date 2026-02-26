<?php
/**
 * Create Supabase Storage Bucket
 */
require_once 'config/supabase_storage.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Create Bucket</title>
    <style>
        body { font-family: monospace; background: #0a0b1e; color: #fff; padding: 20px; }
        .box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin: 20px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #595cf3; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; overflow-x: auto; }
        .btn { background: #595cf3; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; }
    </style>
</head>
<body>
<h1>🪣 Create Supabase Storage Bucket</h1>
";

echo "<div class='box'>";
echo "<h2>Bucket Information</h2>";
echo "<p><strong>URL:</strong> " . SUPABASE_URL . "</p>";
echo "<p><strong>Bucket Name:</strong> " . SUPABASE_BUCKET . "</p>";
echo "</div>";

// Create bucket
echo "<div class='box'>";
echo "<h2>Creating Bucket...</h2>";

$url = SUPABASE_URL . '/storage/v1/buckets';
$data = json_encode([
    'id' => SUPABASE_BUCKET,
    'name' => SUPABASE_BUCKET,
    'public' => true,
    'file_size_limit' => 5242880, // 5MB
    'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
]);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . SUPABASE_ANON_KEY,
    'Content-Type: application/json',
    'x-upsert: true'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<p>HTTP Code: <strong>$httpCode</strong></p>";

if ($error) {
    echo "<p class='error'>cURL Error: $error</p>";
}

echo "<pre>" . json_encode(json_decode($response, true), JSON_PRETTY_PRINT) . "</pre>";

if ($httpCode == 200 || $httpCode == 201 || $httpCode == 409) {
    echo "<p class='success'>✅ Bucket created successfully! (or already exists)</p>";
    echo "<p><a href='test_supabase_upload.php' class='btn'>🧪 Test Upload Now</a></p>";
} else {
    echo "<p class='error'>❌ Failed to create bucket</p>";
    echo "<h3>Manual Creation Required:</h3>";
    echo "<ol>";
    echo "<li>Go to <a href='https://supabase.com/dashboard/project/niifycyypvhaossecvdk/storage' target='_blank' style='color: #595cf3;'>Supabase Storage Dashboard</a></li>";
    echo "<li>Click <strong>'New Bucket'</strong></li>";
    echo "<li>Bucket name: <code>profile-photos</code></li>";
    echo "<li>✅ Check <strong>'Public bucket'</strong></li>";
    echo "<li>Click <strong>'Create bucket'</strong></li>";
    echo "</ol>";
}

echo "</div>";

// List existing buckets
echo "<div class='box'>";
echo "<h2>Existing Buckets</h2>";

$url = SUPABASE_URL . '/storage/v1/buckets';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . SUPABASE_ANON_KEY
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $buckets = json_decode($response, true);
    if (is_array($buckets)) {
        echo "<p>Found <strong>" . count($buckets) . "</strong> bucket(s):</p>";
        echo "<ul>";
        foreach ($buckets as $bucket) {
            $isPublic = $bucket['public'] ? '🌍 Public' : '🔒 Private';
            echo "<li><strong>{$bucket['name']}</strong> ($isPublic)</li>";
        }
        echo "</ul>";
        
        // Check if our bucket exists
        $ourBucketExists = false;
        foreach ($buckets as $bucket) {
            if ($bucket['id'] === SUPABASE_BUCKET) {
                $ourBucketExists = true;
                break;
            }
        }
        
        if ($ourBucketExists) {
            echo "<p class='success'>✅ Bucket '" . SUPABASE_BUCKET . "' exists!</p>";
            echo "<p><a href='test_supabase_upload.php' class='btn'>🧪 Test Upload</a></p>";
        } else {
            echo "<p class='error'>❌ Bucket '" . SUPABASE_BUCKET . "' not found. Please create it manually.</p>";
        }
    }
} else {
    echo "<p class='error'>Cannot list buckets (HTTP $httpCode)</p>";
}

echo "</div>";

echo "<p><a href='index.php?page=settings' class='btn'>⚙️ Go to Settings</a></p>";
echo "</body></html>";
?>
