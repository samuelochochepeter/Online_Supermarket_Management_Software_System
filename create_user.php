<?php
require 'config.php';

$username = 'admin';
$plainPassword = 'admin123'; // your chosen password
$role = 'admin';

$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "INSERT INTO users (username, password, role) VALUES (?, ?, ?)"
);
$stmt->execute([$username, $hashedPassword, $role]);

echo "User created successfully";
