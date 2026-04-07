<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "Wrong login details";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Supermarket Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    html, body {
        height: 100%;
        margin: 0;
        font-family: Arial, sans-serif;
    }
    body {
        background: url('images/supermarket.jpg') no-repeat center center fixed;
        background-size: cover;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .login-card {
        background: rgba(255, 255, 255, 0.9);
        padding: 40px 30px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        width: 360px;
        text-align: center;
    }
    .login-card h3 {
        color: #007bff;
        margin-bottom: 25px;
        font-weight: bold;
    }
    .form-control:focus {
        box-shadow: 0 0 5px rgba(0,123,255,0.5);
        border-color: #007bff;
    }
    .btn-login {
        background-color: #007bff;
        color: #fff;
        font-weight: bold;
    }
    .btn-login:hover {
        background-color: #0056b3;
    }
    .error-msg {
        color: red;
        margin-bottom: 15px;
    }
</style>
</head>
<body>

<div class="login-card">
    <h3>Supermarket Login</h3>
    <?php if(isset($error)) echo "<div class='error-msg'>{$error}</div>"; ?>
    <form method="post">
        <div class="mb-3">
            <input type="text" name="username" class="form-control" placeholder="Username" required>
        </div>
        <div class="mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
        </div>
        <button type="submit" class="btn btn-login w-100">Login</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
