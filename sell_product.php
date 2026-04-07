<?php
$conn = new mysqli("localhost", "root", "", "supermarket_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$product_id = $_POST['product_id'];
$qty_sold   = $_POST['qty_sold'];

// Fetch product details
$sql = "SELECT * FROM products WHERE id = $product_id";
$res = $conn->query($sql);
$product = $res->fetch_assoc();

if (!$product) {
    die("Product not found.");
}

// Check stock availability
if ($product['quantity'] < $qty_sold) {
    die("Error: Not enough stock available.");
}

// Calculate totals
$cost_price    = $product['cost_price'];
$selling_price = $product['selling_price'];
$total_cost    = $cost_price * $qty_sold;
$total_selling = $selling_price * $qty_sold;
$profit        = $total_selling - $total_cost;

// 1. Update product stock
$update_qty = "UPDATE products SET quantity = quantity - $qty_sold WHERE id = $product_id";
$conn->query($update_qty);

// 2. Insert sales record
$insert_sale = "
INSERT INTO sales (product_id, quantity_sold, selling_price, cost_price, profit)
VALUES ($product_id, $qty_sold, $selling_price, $cost_price, $profit)
";

$conn->query($insert_sale);

echo "Sale recorded successfully. Profit: ₦$profit";
?>
