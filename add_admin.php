<?php
require 'config.php';

$username = 'admin2';
$password = password_hash('samuel082456', PASSWORD_DEFAULT); // Hash password
$role = 'admin';

$stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
$stmt->execute([$username, $password, $role]);

echo "Admin created!";
?>
