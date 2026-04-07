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
            <p>Only ADMIN can view reports.</p>
            <a href='login.php' class='btn btn-secondary'>Login Again</a>
        </div>
    </div>";
    exit;
}

// =======================
// MONTH FILTER
// =======================
$selected = $_GET['month'] ?? date('Y-m');
$start = $selected . "-01 00:00:00";
$end   = date("Y-m-t 23:59:59", strtotime($start));

// =======================
// TOTAL REVENUE
// =======================
$stmt = $pdo->prepare("
    SELECT SUM(si.selling_price * si.quantity) 
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
");
$stmt->execute([$start, $end]);
$total_revenue = $stmt->fetchColumn() ?? 0;

// =======================
// TOTAL COST
// =======================
$stmt = $pdo->prepare("
    SELECT SUM(p.cost_price * si.quantity)
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
");
$stmt->execute([$start, $end]);
$total_cost = $stmt->fetchColumn() ?? 0;

$total_profit = $total_revenue - $total_cost;

// =======================
// PROFIT BY PRODUCT (FOR CHART)
// =======================
$stmt = $pdo->prepare("
    SELECT p.name,
           SUM((si.selling_price - p.cost_price) * si.quantity) AS profit
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY profit DESC
");
$stmt->execute([$start, $end]);
$profit_rows = $stmt->fetchAll();

$labels = [];
$values = [];

foreach ($profit_rows as $row) {
    $labels[] = $row['name'];
    $values[] = (float)$row['profit'];
}

// =======================
// REMAINING STOCK
// =======================
$stmt = $pdo->query("
    SELECT name, quantity, cost_price, selling_price
    FROM products
    ORDER BY quantity ASC
");
$stock = $stmt->fetchAll();

// =======================
// PRODUCTS NOT SOLD THIS MONTH
// =======================
$stmt = $pdo->prepare("
    SELECT name
    FROM products
    WHERE id NOT IN (
        SELECT DISTINCT si.product_id
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        WHERE s.sale_date BETWEEN ? AND ?
    )
");
$stmt->execute([$start, $end]);
$unsold = $stmt->fetchAll();

// =======================
// PRODUCTS WITH ZERO OR NEGATIVE PROFIT
// =======================
$stmt = $pdo->prepare("
    SELECT p.name, SUM((si.selling_price - p.cost_price) * si.quantity) AS profit
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
    GROUP BY p.id
    HAVING profit <= 0
");
$stmt->execute([$start, $end]);
$loss_products = $stmt->fetchAll();
?>

<div class="container mt-4">

<h4 class="mb-3">Sales Report — <?= htmlspecialchars($selected); ?></h4>

<!-- SUMMARY CARDS -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card p-3 shadow-sm text-center">
            <h6>Total Revenue</h6>
            <h5>₦<?= number_format($total_revenue, 2); ?></h5>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 shadow-sm text-center">
            <h6>Total Cost</h6>
            <h5>₦<?= number_format($total_cost, 2); ?></h5>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 shadow-sm text-center">
            <h6>Total Profit</h6>
            <h5>₦<?= number_format($total_profit, 2); ?></h5>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 shadow-sm text-center">
            <h6>Products Sold</h6>
            <h5><?= count($profit_rows); ?></h5>
        </div>
    </div>
</div>

<!-- PROFIT CHART -->
<div class="card p-3 mb-4 shadow-sm">
    <h5>Profit by Product (This Month)</h5>
    <canvas id="profitChart" height="120"></canvas>
</div>

<!-- STOCK & ANALYSIS -->
<div class="row">
    <div class="col-md-6">
        <h5>Remaining Stock</h5>
        <table class="table table-sm table-bordered">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Cost</th>
                    <th>Price</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($stock as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['name']); ?></td>
                    <td><?= $s['quantity']; ?></td>
                    <td>₦<?= number_format($s['cost_price'], 2); ?></td>
                    <td>₦<?= number_format($s['selling_price'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="col-md-6">
        <h5>Products With Zero or Negative Profit</h5>
        <?php if (!$loss_products): ?>
            <p>None</p>
        <?php else: ?>
            <ul>
                <?php foreach ($loss_products as $lp): ?>
                    <li><?= htmlspecialchars($lp['name']); ?> — ₦<?= number_format($lp['profit'], 2); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h5 class="mt-3">Products Not Sold This Month</h5>
        <?php if (!$unsold): ?>
            <p>All products sold.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($unsold as $u): ?>
                    <li><?= htmlspecialchars($u['name']); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<a href="admin_dashboard.php" class="btn btn-primary mt-4">
    ← Back to Admin Dashboard
</a>

</div>

<!-- CHART SCRIPT -->
<script>
const labels = <?= json_encode($labels); ?>;
const data   = <?= json_encode($values); ?>;

const ctx = document.getElementById('profitChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Profit (₦)',
            data: data,
            backgroundColor: '#007bff'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true }}
    }
});
</script>

<?php require 'footer.php'; ?>
