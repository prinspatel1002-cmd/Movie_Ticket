<?php
// Database connection
$host = "127.0.0.1";           // XAMPP MySQL host
$user = "root";                // XAMPP default user
$password = "";               // set here if you configured a password
$dbname = "bookwithme_db";    // database name (must match phpMyAdmin)
$port = 3306;

// Single connection used by both site and admin
$conn = @mysqli_connect($host, $user, $password, null, $port);
if (!$conn) {
    die("Connection failed: ".mysqli_connect_error());
}
@mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbname`");
@mysqli_select_db($conn, $dbname);
@mysqli_set_charset($conn, 'utf8mb4');

// Set a consistent timezone to avoid past/future time issues
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('Asia/Kolkata');
}
// echo "Connected successfully"; // Uncomment to test connection

/**
 * Resolve a poster/image path for use in HTML src attributes.
 * Supports external URLs and local filenames stored in the database.
 */
function asset_image($path) {
    if (empty($path)) {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return 'assets/images/' . ltrim($path, '/');
}
?>
