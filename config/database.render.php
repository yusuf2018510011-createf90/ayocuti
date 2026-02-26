<?php
/**
 * Database Configuration for Render
 * Uses environment variables from Render dashboard
 */

// Prevent direct access
defined('APP_NAME') or define('APP_NAME', 'cutiku');

// Disable mysqli exception mode
mysqli_report(MYSQLI_REPORT_OFF);

// Get database config from environment variables (Render) or fallback
$host = getenv('DB_HOST') ?: "sql200.infinityfree.com";
$user = getenv('DB_USER') ?: "if0_41247369";
$pass = getenv('DB_PASS') ?: "AyoCutirGeotek";
$db   = getenv('DB_NAME') ?: "if0_41247369_ayocuti";

// Create connection with @ to suppress errors
$conn = @new mysqli($host, $user, $pass, $db);

// Check connection - set error flag but don't die
if ($conn->connect_error) {
    $dbConnectionError = $conn->connect_error;
    error_log("Database connection failed: " . $dbConnectionError);
    $conn = null; // Set to null to indicate failed connection
} else {
    // Set charset to prevent SQL injection via character encoding
    $conn->set_charset("utf8mb4");

    // Set SQL mode for strict validation
    $conn->query("SET SQL_MODE = 'STRICT_ALL_TABLES'");
}
?>
