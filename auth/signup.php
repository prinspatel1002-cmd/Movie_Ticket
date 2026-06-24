<?php
require_once __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $rawPassword = $_POST['password'];

    // Strong password policy: min 8 chars, letters, numbers, special
    $hasMin = strlen($rawPassword) >= 8;
    $hasLetter = preg_match('/[A-Za-z]/', $rawPassword);
    $hasNumber = preg_match('/[0-9]/', $rawPassword);
    $hasSpecial = preg_match('/[^A-Za-z0-9]/', $rawPassword);
    if (!($hasMin && $hasLetter && $hasNumber && $hasSpecial)) {
        die('Password must be at least 8 characters and include letters, numbers, and special characters.');
    }

    $password = password_hash($rawPassword, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$password')";
    if (mysqli_query($conn, $sql)) {
        echo "Signup successful! <a href='login.html'>Login here</a>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
