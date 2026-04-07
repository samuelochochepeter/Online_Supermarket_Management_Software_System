<?php
require 'config.php';
require 'header.php';

// =======================
// CURRENT MONTH
// =======================
$year = date('Y');
$month = date('m');
$start = "$year-$month-01 00:00:00";
$end   = date("Y-m-t 23:59:59", strtotime($start));

// =======================
// TOTAL REVENUE
// =======================
$stmt = $pdo->prepare("
    SELECT SUM(si.quantity * si.selling_price) 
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
    SELECT SUM(si.quantity * p.cost_price)
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
");
$stmt->execute([$start, $end]);
$total_cost = $stmt->fetchColumn() ?? 0;

$total_profit = $total_revenue - $total_cost;

// =======================
// TOTAL ITEMS SOLD
// =======================
$stmt = $pdo->prepare("
    SELECT SUM(si.quantity) 
    FROM sale_items si 
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
");
$stmt->execute([$start, $end]);
$total_items = $stmt->fetchColumn() ?? 0;

// =======================
// BEST PROFIT PRODUCT
// =======================
$stmt = $pdo->prepare("
    SELECT p.name, SUM((si.selling_price - p.cost_price) * si.quantity) AS profit
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY profit DESC
    LIMIT 1
");
$stmt->execute([$start, $end]);
$best = $stmt->fetch();

// =======================
// PRODUCT PROFIT LIST
// =======================
$stmt = $pdo->prepare("
    SELECT p.name, SUM((si.selling_price - p.cost_price) * si.quantity) AS profit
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
foreach ($profit_rows as $r) {
    $labels[] = $r['name'];
    $values[] = (float)$r['profit'];
}
?>

<!-- ==================== DASHBOARD HTML ==================== -->
<style>
.hero {
    background-image: url('images/supermarket.jpg');
    background-size: cover;
    background-position: center;
    padding: 120px 20px;
    color: white;
    position: relative;
}
.hero::after {
    content: '';
    position: absolute; top:0; left:0;
    width:100%; height:100%;
    background: rgba(0,0,0,0.65);
}
.hero-content { position: relative; z-index:5; }
.dashboard-card {
    background: #ffffffd9; border-radius:10px; padding:25px;
    box-shadow:0 3px 10px rgba(0,0,0,0.1);
}
</style>

<div class="hero mb-4">
  <div class="hero-content text-center">
    <h1 class="display-5 fw-bold">Sales & Analysis Dashboard</h1>
    <p class="lead">Monitor your supermarket performance with real-time insights</p>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-3 mb-3">
    <div class="dashboard-card text-center">
      <h6>Total Revenue</h6>
      <h3 class="text-success">₦<?= number_format($total_revenue, 2) ?></h3>
    </div>
  </div>
  <div class="col-md-3 mb-3">
    <div class="dashboard-card text-center">
      <h6>Total Cost</h6>
      <h3 class="text-danger">₦<?= number_format($total_cost, 2) ?></h3>
    </div>
  </div>
  <div class="col-md-3 mb-3">
    <div class="dashboard-card text-center">
      <h6>Total Profit</h6>
      <h3 class="text-primary">₦<?= number_format($total_profit, 2) ?></h3>
    </div>
  </div>
  <div class="col-md-3 mb-3">
    <div class="dashboard-card text-center">
      <h6>Items Sold</h6>
      <h3><?= number_format($total_items) ?></h3>
    </div>
  </div>
</div>

<div class="dashboard-card mb-4">
  <h5>Top Profit Product</h5>
  <?php if ($best): ?>
    <p><strong><?= htmlspecialchars($best['name']) ?></strong> — ₦<?= number_format($best['profit'],2) ?></p>
  <?php else: ?>
    <p>No sales this month yet.</p>
  <?php endif; ?>
</div>

<div class="dashboard-card mb-4">
  <h5>Profit by Product (this month)</h5>
  <canvas id="profitChart" height="120"></canvas>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels = <?= json_encode($labels) ?>;
const data = <?= json_encode($values) ?>;
const ctx = document.getElementById('profitChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: { labels, datasets:[{ label:'Profit (₦)', data }] },
    options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
});
</script>

<?php require 'footer.php'; ?>
