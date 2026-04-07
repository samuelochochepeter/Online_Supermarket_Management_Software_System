<?php
session_start();
require 'config.php';
require 'header.php';

/* =======================
   FETCH PRODUCTS (WITH BARCODE)
======================= */
$products = $pdo->query("
    SELECT id, name, barcode, selling_price, quantity
    FROM products
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

/* =======================
   HANDLE SALE
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_sale'])) {

    $items = $_POST['items'] ?? [];

    if (empty($items)) {
        $error = "Add at least one product to complete the sale.";
    } else {

        $total_amount = 0;

        foreach ($items as $item) {
            $total_amount += $item['quantity'] * $item['selling_price'];
        }

        // 1️⃣ Create sale
        $stmt = $pdo->prepare("
            INSERT INTO sales (sale_date, total_amount)
            VALUES (NOW(), ?)
        ");
        $stmt->execute([$total_amount]);
        $sale_id = $pdo->lastInsertId();

        // 2️⃣ Insert sale items + update stock
        $stmtItem = $pdo->prepare("
            INSERT INTO sale_items (sale_id, product_id, quantity, selling_price)
            VALUES (?, ?, ?, ?)
        ");

        $stmtStock = $pdo->prepare("
            UPDATE products
            SET quantity = quantity - ?
            WHERE id = ?
        ");

        foreach ($items as $item) {
            $stmtItem->execute([
                $sale_id,
                $item['product_id'],
                $item['quantity'],
                $item['selling_price']
            ]);

            $stmtStock->execute([
                $item['quantity'],
                $item['product_id']
            ]);
        }

        header("Location: receipt.php?sale_id=" . $sale_id);
        exit;
    }
}

/* =======================
   RECENT SALES
======================= */
$sales = $pdo->query("
    SELECT s.sale_date, p.name, si.quantity, si.selling_price
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    JOIN products p ON si.product_id = p.id
    ORDER BY s.sale_date DESC
    LIMIT 20
")->fetchAll();
?>

<div class="row">

<!-- =======================
     SALE FORM
======================= -->
<div class="col-md-5">
    <h4>Record Sale</h4>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="post" id="saleForm">

        <!-- Barcode Scanner -->
        <div class="mb-2">
            <label class="fw-bold">Scan Barcode</label>
            <input type="text"
                   id="barcodeInput"
                   class="form-control"
                   placeholder="Scan product barcode"
                   autofocus>
        </div>

        <div id="saleItemsContainer"></div>

        <button type="button" id="addItemBtn" class="btn btn-secondary mb-2">
            ➕ Add Product
        </button>

        <button type="submit" name="record_sale" class="btn btn-primary w-100">
            Complete Sale
        </button>

    </form>
</div>

<!-- =======================
     RECENT SALES
======================= -->
<div class="col-md-7">
    <h4>Recent Sales</h4>

    <table class="table table-sm table-striped">
        <thead>
            <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($sales as $s): ?>
            <tr>
                <td><?= $s['sale_date'] ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= $s['quantity'] ?></td>
                <td>₦<?= number_format($s['selling_price'], 2) ?></td>
                <td>₦<?= number_format($s['quantity'] * $s['selling_price'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const products = <?= json_encode($products) ?>;
    const container = document.getElementById("saleItemsContainer");
    const addItemBtn = document.getElementById("addItemBtn");
    const barcodeInput = document.getElementById("barcodeInput");

    /* =======================
       ADD SALE ROW
    ======================= */
    function addSaleItemRow(productId = "", qty = 1) {

        const index = container.children.length;
        const row = document.createElement("div");
        row.className = "d-flex gap-2 mb-2 align-items-end";

        row.innerHTML = `
            <div class="flex-grow-1">
                <label>Product</label>
                <select name="items[${index}][product_id]"
                        class="form-select productSelect" required>
                    <option value="">-- Select Product --</option>
                    ${products.map(p =>
                        `<option value="${p.id}" data-price="${p.selling_price}">
                            ${p.name} — ₦${p.selling_price}
                        </option>`
                    ).join("")}
                </select>
            </div>

            <div style="width:90px;">
                <label>Qty</label>
                <input type="number"
                       name="items[${index}][quantity]"
                       class="form-control qtyInput"
                       value="${qty}" min="1" required>
            </div>

            <div style="width:120px;">
                <label>Price</label>
                <input type="text"
                       name="items[${index}][selling_price]"
                       class="form-control priceInput"
                       readonly>
            </div>

            <button type="button" class="btn btn-danger removeBtn">✖</button>
        `;

        container.appendChild(row);

        const select = row.querySelector(".productSelect");
        const priceInput = row.querySelector(".priceInput");

        if (productId) {
            select.value = productId;
            const product = products.find(p => p.id == productId);
            priceInput.value = product ? product.selling_price : '';
        }

        select.addEventListener("change", function () {
            const product = products.find(p => p.id == this.value);
            priceInput.value = product ? product.selling_price : '';
        });

        row.querySelector(".removeBtn").addEventListener("click", () => row.remove());
    }

    addSaleItemRow();

    addItemBtn.addEventListener("click", () => addSaleItemRow());

    /* =======================
       BARCODE SCANNING (FIXED)
    ======================= */
    let buffer = "";

    barcodeInput.addEventListener("keydown", function (e) {

        if (e.key === "Enter") {
            e.preventDefault();

            const scannedBarcode = buffer.trim();
            const product = products.find(p => p.barcode === scannedBarcode);

            if (product) {
                addSaleItemRow(product.id, 1);
            } else {
                alert("Product not found for barcode: " + scannedBarcode);
            }

            buffer = "";
            barcodeInput.value = "";
        }
        else if (e.key.length === 1) {
            buffer += e.key;
        }
    });

});
</script>

<?php require 'footer.php'; ?>
