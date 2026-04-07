<?php
session_start();
require 'config.php';

$sale_id = intval($_GET['sale_id'] ?? 0);
if (!$sale_id) exit("Invalid sale ID");

// Fetch sale items
$stmt = $pdo->prepare("
    SELECT si.*, p.name, p.cost_price
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll();

$total = 0;
$total_cost = 0;

foreach ($items as $i) {
    $total += $i['quantity'] * $i['selling_price'];
    $total_cost += $i['quantity'] * $i['cost_price'];
}
$profit = $total - $total_cost;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt - Sale #<?= $sale_id ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background: #f5f7fa;
    }
    .receipt-card {
        max-width: 700px;
        margin: auto;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,.1);
    }
    .receipt-header {
        border-bottom: 2px dashed #ccc;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    .total-box {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
    }
    .profit {
        color: #198754;
        font-weight: bold;
    }
    @media print {
        .no-print {
            display: none;
        }
        body {
            background: #fff;
        }
    }
</style>
</head>

<body>

<div class="container mt-5">

    <div class="card receipt-card p-4">

        <!-- HEADER -->
        <div class="receipt-header text-center">
            <h3 class="fw-bold mb-1">🧾 SuperMarket Receipt</h3>
            <p class="mb-0 text-muted">Sale ID: <?= $sale_id ?></p>
            <small class="text-muted"><?= date("d M Y, h:i A"); ?></small>
        </div>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark text-center">
                    <tr>
                        <th>Product</th>
                        <th width="80">Qty</th>
                        <th width="130">Unit Price</th>
                        <th width="130">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($i['name']); ?></td>
                        <td class="text-center"><?= $i['quantity']; ?></td>
                        <td class="text-end">₦<?= number_format($i['selling_price'], 2); ?></td>
                        <td class="text-end fw-bold">
                            ₦<?= number_format($i['quantity'] * $i['selling_price'], 2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- TOTALS -->
        <div class="row mt-3">
            <div class="col-md-6"></div>
            <div class="col-md-6">
                <div class="total-box">
                    <div class="d-flex justify-content-between">
                        <span>Total Amount:</span>
                        <span class="fw-bold">₦<?= number_format($total, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span>Profit:</span>
                        <span class="profit">₦<?= number_format($profit, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ACTIONS -->
        <div class="d-flex justify-content-between mt-4 no-print">
            <a href="sales.php" class="btn btn-secondary">
                ← Back to Sales
            </a>

            <button onclick="window.print()" class="btn btn-primary">
                🖨️ Print Receipt
            </button>
        </div>

    </div>

</div>

</body>
</html>
