<?php
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'phpblog';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // In production, hide details; for development show message.
    die('Database connection failed: ' . $e->getMessage());
}

$host = "localhost"; // Your database host
$dbname = "phpblog"; // Your database name
$username = "root"; // Your database username
$password = ""; // Your database password 
try {
$pdo = new PDO("mysql:host=$host;dbname=$dbname",
$username, $password);
$pdo->setAttribute(PDO::ATTR_ERRMODE,
PDO::ERRMODE_EXCEPTION);
$pdo->exec("SET NAMES utf8");
} catch(PDOException $e) {
die("Connection failed: " . $e->getMessage());
}
// At the top of any PHP file(index.php) where you need databa
    
?>