<?php
// =======================
// START SESSION FIRST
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
            <p>Only ADMIN can manage stock losses.</p>
            <a href='login.php' class='btn btn-secondary'>Login Again</a>
        </div>
    </div>";
    exit;
}

// =======================
// HANDLE LOSS SUBMISSION
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_loss'])) {

    $product_id = intval($_POST['product_id']);
    $qty        = intval($_POST['quantity']);
    $reason     = trim($_POST['reason']);

    if ($qty <= 0) {
        echo "<div class='container mt-3'>
                <div class='alert alert-danger'>Quantity must be greater than 0</div>
              </div>";
    } else {

        // Record loss
        $stmt = $pdo->prepare("
            INSERT INTO stock_losses (product_id, quantity, reason)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$product_id, $qty, $reason]);

        // Reduce product quantity
        $pdo->prepare("
            UPDATE products
            SET quantity = quantity - ?
            WHERE id = ?
        ")->execute([$qty, $product_id]);

        echo "<div class='container mt-3'>
                <div class='alert alert-success'>Stock loss recorded successfully.</div>
              </div>";
    }
}

// =======================
// FETCH PRODUCTS
// =======================
$stmt = $pdo->query("
    SELECT id, name, quantity
    FROM products
    ORDER BY name
");
$products = $stmt->fetchAll();

// =======================
// FETCH RECENT LOSSES
// =======================
$stmt = $pdo->query("
    SELECT l.*, p.name
    FROM stock_losses l
    JOIN products p ON l.product_id = p.id
    ORDER BY l.created_at DESC
    LIMIT 20
");
$losses = $stmt->fetchAll();
?>

<!-- =======================
     PAGE CONTENT
======================= -->
<div class="container mt-4">

    <h4 class="mb-3">Stock Losses / Adjustments</h4>

    <div class="row">

        <!-- ADD LOSS FORM -->
        <div class="col-md-5 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white">
                    Record Stock Loss
                </div>
                <div class="card-body">
                    <form method="post">

                        <div class="mb-2">
                            <label class="form-label">Product</label>
                            <select name="product_id" class="form-select" required>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= $p['id']; ?>">
                                        <?= htmlspecialchars($p['name']); ?>
                                        (Stock: <?= $p['quantity']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Quantity to Remove</label>
                            <input name="quantity" type="number" class="form-control" value="1" min="1" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Reason</label>
                            <input name="reason" class="form-control" placeholder="Damaged, expired, stolen...">
                        </div>

                        <button type="submit" name="add_loss" class="btn btn-danger w-100">
                            Record Loss
                        </button>

                    </form>
                </div>
            </div>
        </div>

        <!-- LOSS HISTORY -->
        <div class="col-md-7 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    Recent Stock Adjustments
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-secondary">
                            <tr>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($losses): ?>
                            <?php foreach ($losses as $l): ?>
                                <tr>
                                    <td><?= $l['created_at']; ?></td>
                                    <td><?= htmlspecialchars($l['name']); ?></td>
                                    <td><?= $l['quantity']; ?></td>
                                    <td><?= htmlspecialchars($l['reason']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No records found.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- BACK BUTTON -->
    <a href="admin_dashboard.php" class="btn btn-primary mt-3">
        ← Back to Admin Dashboard
    </a>

</div>

<?php require 'footer.php'; ?>
