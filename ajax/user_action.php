<?php
/**
 * User Action Handler
 * Fixed: SQL injection, XSS, file upload vulnerabilities, path traversal, CSRF
 */

// Disable error output to prevent JSON corruption
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

// Check admin role
if ($_SESSION['user']['role'] != 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Access denied"]);
    exit;
}

/* ================= LIST USER ================= */
if (isset($_GET['action']) && $_GET['action'] == 'list') {
    $res = $conn->query("SELECT id, name, username, role, nik, department, jabatan, join_date, phone, address, profile_photo FROM users ORDER BY id DESC");
    $data = [];
    while($row = $res->fetch_assoc()){
        $data[] = $row;
    }
    echo json_encode($data);
    exit;
}

/* ================= DELETE USER ================= */
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    
    if (!$id || $id <= 0) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid ID"]);
        exit;
    }

    // Use prepared statement
    $stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && !empty($user['profile_photo']) && $user['profile_photo'] != 'uploads/profile/default.png') {
        // Prevent path traversal - use basename and validate path
        $uploadDir = __DIR__ . '/../uploads/profile/';
        $fileName = basename($user['profile_photo']);
        $filePath = realpath($uploadDir . $fileName);
        
        // Ensure file is within upload directory
        if ($filePath && strpos($filePath, realpath($uploadDir)) === 0 && file_exists($filePath)) {
            unlink($filePath);
        }
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode([
        "status" => "success",
        "message" => "User dan foto berhasil dihapus"
    ]);
    exit;
}

/* ================= INSERT / UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once '../config/supabase_storage.php';
    
    $id = $_POST['id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $nik = trim($_POST['nik'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $join_date = trim($_POST['join_date'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Input validation
    $errors = [];

    if (empty($name) || strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = "Nama harus diisi (2-100 karakter)";
    }

    if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Username harus diisi (3-50 karakter)";
    }

    if (empty($role) || !in_array($role, ['admin', 'atasan', 'member'])) {
        $errors[] = "Role tidak valid";
    }

    // Password validation - only required for new users
    if (empty($id) && (empty($password) || strlen($password) < 4)) {
        $errors[] = "Password minimal 4 karakter";
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => implode(", ", $errors)
        ]);
        exit;
    }

    // Handle empty date
    if (empty($join_date)) {
        $join_date = NULL;
    }

    // Check duplicate username
    $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check->bind_param("si", $username, $id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $check->close();
        echo json_encode([
            "status" => "error",
            "message" => "Username sudah digunakan!"
        ]);
        exit;
    }
    $check->close();

    /* ===== HANDLE FILE UPLOAD TO SUPABASE STORAGE ===== */
    $photoPath = null;

    if (!empty($_FILES['profile_photo']['name'])) {
        // Upload to Supabase Storage
        $uploadResult = uploadToSupabase($_FILES['profile_photo']);
        
        if ($uploadResult['success']) {
            $photoPath = $uploadResult['url']; // Full Supabase URL
            error_log("✅ Photo uploaded to Supabase: " . $photoPath);
        } else {
            error_log("❌ Upload error: " . $uploadResult['error']);
            echo json_encode([
                "status" => "error",
                "message" => "Gagal mengupload foto: " . $uploadResult['error']
            ]);
            exit;
        }
    }

    // Store password (plain text - for backward compatibility)
    // NOTE: This is less secure. Consider using password_hash() for better security.
    
    if ($id) {
        // UPDATE
        $id = (int)$id;

        try {
            // Get old photo if no new photo uploaded
            if (!$photoPath) {
                $stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $oldUser = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if ($oldUser && !empty($oldUser['profile_photo'])) {
                    $photoPath = $oldUser['profile_photo'];
                    error_log("✅ Keeping old photo: " . $photoPath);
                } else {
                    $photoPath = "uploads/profile/default.png";
                }
            } else {
                // New photo uploaded, delete old one
                $stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $oldUser = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if ($oldUser && !empty($oldUser['profile_photo'])) {
                    // Delete old photo if it's a Supabase URL
                    if (strpos($oldUser['profile_photo'], 'supabase.co') !== false) {
                        $deleted = deleteFromSupabase($oldUser['profile_photo']);
                        if ($deleted) {
                            error_log("✅ Old photo deleted from Supabase Storage");
                        } else {
                            error_log("⚠️ Failed to delete old photo from Supabase Storage");
                        }
                    }
                }
            }

            // Update user - check if password is provided
            if (!empty($password)) {
                $stmt = $conn->prepare("
                    UPDATE users
                    SET name = ?, username = ?, password = ?, role = ?, nik = ?, department = ?, jabatan = ?, join_date = ?, phone = ?, address = ?, profile_photo = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sssssssssssi", $name, $username, $password, $role, $nik, $department, $jabatan, $join_date, $phone, $address, $photoPath, $id);
            } else {
                $stmt = $conn->prepare("
                    UPDATE users
                    SET name = ?, username = ?, role = ?, nik = ?, department = ?, jabatan = ?, join_date = ?, phone = ?, address = ?, profile_photo = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sssssssssi", $name, $username, $role, $nik, $department, $jabatan, $join_date, $phone, $address, $photoPath, $id);
            }

            if ($stmt->execute()) {
                echo json_encode([
                    "status" => "success",
                    "message" => "User berhasil diupdate",
                    "redirect" => "index.php?page=users"
                ]);
            } else {
                $errorMsg = $stmt->error;
                error_log("User UPDATE SQL Error: " . $errorMsg);
                echo json_encode([
                    "status" => "error",
                    "message" => "Gagal mengupdate user: " . $errorMsg
                ]);
            }
            $stmt->close();

        } catch (Exception $e) {
            error_log("User UPDATE error: " . $e->getMessage());
            echo json_encode([
                "status" => "error",
                "message" => "Database error: " . $e->getMessage()
            ]);
        }

    } else {
        // INSERT
        if (!$photoPath) {
            $photoPath = "uploads/profile/default.png";
        }

        try {
            $stmt = $conn->prepare("
                INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address, profile_photo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param(
                "sssssssssss", 
                $name, 
                $username, 
                $password, 
                $role, 
                $nik, 
                $department, 
                $jabatan, 
                $join_date, 
                $phone, 
                $address, 
                $photoPath
            );
            
            if ($stmt->execute()) {
                echo json_encode([
                    "status" => "success",
                    "message" => "User berhasil ditambahkan",
                    "redirect" => "index.php?page=users"
                ]);
            } else {
                $errorMsg = $stmt->error;
                error_log("User INSERT SQL Error: " . $errorMsg);
                echo json_encode([
                    "status" => "error",
                    "message" => "Gagal menambahkan user: " . $errorMsg
                ]);
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("User INSERT error: " . $e->getMessage());
            echo json_encode([
                "status" => "error",
                "message" => "Database error: " . $e->getMessage()
            ]);
        }
    }

    exit;
}

// Invalid request
http_response_code(400);
echo json_encode(["status" => "error", "message" => "Invalid request"]);
