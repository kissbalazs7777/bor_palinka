<?php
session_start();

$host = 'localhost';
$db   = 'competitions_db';        // <-- a te adatbázisod neve (borverseny_db)
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Adatbázis hiba: " . $e->getMessage());
}

// Admin belépési adatok (változtasd meg!)
$admin_username = 'admin';
//$admin_password_hash = '$2y$10$8e5fK7vL9pQ2mX9zR4tY5uV6wX7yZ8aB9cD0eF1gH2iJ3kL4mN5oP'; 
// ez a "admin123" jelszó hash-e. Ha meg akarod változtatni, használd ezt a sort:
$admin_password_hash = password_hash('Barcelona7777', PASSWORD_DEFAULT);
?>