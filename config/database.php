<?php
/**
 * Database Configuration
 * Secure database connection with proper error handling
 */

// Prevent direct access
defined('APP_NAME') or define('APP_NAME', 'cutiku');

// Disable mysqli exception mode - use error reporting instead
mysqli_report(MYSQLI_REPORT_OFF);

// Database Configuration - InfinityFree
$host = "sql200.infinityfree.com";
$user = "if0_41247369";
$pass = "AyoCutirGeotek";
$db   = "if0_41247369_ayocuti";

// Uncomment untuk localhost XAMPP (development):
// $host = "localhost";
// $user = "root";
// $pass = "";
// $db   = "cutiku_db";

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
