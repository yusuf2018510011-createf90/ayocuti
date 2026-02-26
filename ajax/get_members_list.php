<?php
/**
 * Get Members List for Admin
 * Returns list of all members for cuti assignment
 */
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get all members
$membersQuery = $conn->query("SELECT id, name FROM users WHERE role = 'member' ORDER BY name ASC");
$members = [];
while($m = $membersQuery->fetch_assoc()) {
    $members[] = $m;
}

echo json_encode(['members' => $members]);
?>
