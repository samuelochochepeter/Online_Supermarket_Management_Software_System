<?php
// =======================
// START SESSION
// =======================
session_start();

// =======================
// DATABASE & HEADER
// =======================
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
            <p>Only ADMIN can manage products.</p>
            <a href='admin_dashboard.php' class='btn btn-secondary'>Go Back</a>
        </div>
    </div>";
    exit;
}

// =======================
// HANDLE ADD PRODUCT
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {

    $name          = trim($_POST['name']);
    $barcode       = trim($_POST['barcode']);
    $category      = trim($_POST['category']);
    $cost_price    = floatval($_POST['cost_price']);
    $selling_price = floatval($_POST['selling_price']);
    $quantity      = intval($_POST['quantity']);

    if ($name && $barcode && $cost_price >= 0 && $selling_price >= 0 && $quantity >= 0) {

        $stmt = $pdo->prepare("
            INSERT INTO products (name, barcode, category, cost_price, selling_price, quantity)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $name,
            $barcode,
            $category,
            $cost_price,
            $selling_price,
            $quantity
        ]);

        echo "
        <div class='container mt-3'>
            <div class='alert alert-success'>
                Product <strong>" . htmlspecialchars($name) . "</strong> added successfully.
            </div>
        </div>";
    }
}

// =======================
// FETCH PRODUCTS
// =======================
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll();
?>

<!-- =======================
     PAGE CONTENT
======================= -->
<div class="container mt-4">

    <div class="row">

        <!-- PRODUCT LIST -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Products List</h5>
                </div>

                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Barcode</th>
                                <th>Category</th>
                                <th>Cost</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($products): ?>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><?= $p['id']; ?></td>
                                    <td><?= htmlspecialchars($p['name']); ?></td>
                                    <td><?= htmlspecialchars($p['barcode']); ?></td>
                                    <td><?= htmlspecialchars($p['category']); ?></td>
                                    <td>₦<?= number_format($p['cost_price'], 2); ?></td>
                                    <td>₦<?= number_format($p['selling_price'], 2); ?></td>
                                    <td><?= $p['quantity']; ?></td>
                                    <td>
                                        <a href="product_edit.php?id=<?= $p['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="product_delete.php?id=<?= $p['id']; ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Delete this product?');">
                                           Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No products found.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

      <!-- ADD PRODUCT FORM -->
<div class="col-md-4 mb-4">
    <div class="card shadow-lg border-success">
        <div class="card-header bg-success text-white text-center">
            <h5 class="mb-0">➕ Add New Product</h5>
        </div>

        <div class="card-body">
            <form method="post">

                <div class="mb-2">
                    <label class="form-label fw-bold">Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="mb-2">
    <label class="form-label fw-bold">Barcode</label>
    <input type="text" name="barcode" class="form-control" required autofocus
           placeholder="Scan or type barcode">
    <small class="text-muted">
        Scan barcode using scanner
    </small>
</div>


                <div class="mb-2">
                    <label class="form-label fw-bold">Category</label>
                    <input type="text" name="category" class="form-control">
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">Cost Price (₦)</label>
                    <input type="number" name="cost_price" step="0.01" class="form-control" required>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">Selling Price (₦)</label>
                    <input type="number" name="selling_price" step="0.01" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Quantity</label>
                    <input type="number" name="quantity" class="form-control" value="0" required>
                </div>

                <button type="submit" name="add_product" class="btn btn-success w-100">
                    💾 Save Product
                </button>
            </form>
        </div>
    </div>

    <a href="admin_dashboard.php" class="btn btn-primary w-100 mt-3">
        ← Back to Dashboard
    </a>
</div>

