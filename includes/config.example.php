<?php
// Copy this file to config.php and adjust values for your environment.

$host = "127.0.0.1";
$user = "root";
$password = "";
$dbname = "bookwithme_db";
$port = 3306;

$conn = @mysqli_connect($host, $user, $password, null, $port);
if (!$conn) {
    die("Connection failed: ".mysqli_connect_error());
}
@mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbname`");
@mysqli_select_db($conn, $dbname);
@mysqli_set_charset($conn, 'utf8mb4');

if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('Asia/Kolkata');
}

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
