<?php
session_start();
require 'config.php';
require 'header.php';

// =======================
// ACCESS CONTROL - ADMIN ONLY
// =======================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "
    <div class='container mt-5'>
        <div class='alert alert-danger text-center'>
            <h4>ACCESS DENIED</h4>
            <p>Only ADMIN can access this page.</p>
            <a href='login.php' class='btn btn-secondary'>Go to Login</a>
        </div>
    </div>";
    exit;
}

// Optional: Fetch some dashboard data
// Example: Total Products
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$total_products = $stmt->fetchColumn();

// Example: Total Sales
$stmt = $pdo->query("SELECT SUM(quantity_sold) FROM sales");
$total_sold = $stmt->fetchColumn() ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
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
        color: #fff;
    }

    .overlay {
        background-color: rgba(0, 0, 0, 0.65); /* Dark overlay for readability */
        min-height: 100vh;
        padding-top: 50px;
        padding-bottom: 50px;
    }

    .dashboard-card {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }

    .dashboard-card h5 {
        color: #fff;
        margin-bottom: 15px;
    }

    .btn-dashboard {
        margin: 5px;
    }

    a {
        text-decoration: none;
    }

</style>
</head>
<body>
<div class="overlay container">

    <div class="text-center mb-4">
        <h1>Welcome, <?= htmlspecialchars($_SESSION['username']); ?>!</h1>
        <p>Admin Dashboard</p>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="dashboard-card text-center">
                <h5>Total Products</h5>
                <p><?= number_format($total_products); ?></p>
                <a href="products.php" class="btn btn-primary btn-dashboard w-100">Manage Products</a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dashboard-card text-center">
                <h5>Total Items Sold</h5>
                <p><?= number_format($total_sold); ?></p>
                <a href="reports.php" class="btn btn-success btn-dashboard w-100">View Reports</a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dashboard-card text-center">
                <h5>Stock Adjustments</h5>
                <p>Track Lost/Damaged Items</p>
                <a href="losses.php" class="btn btn-warning btn-dashboard w-100">Manage Losses</a>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
