<?php
require 'config.php';

header('Content-Type: application/json');

if (!isset($_GET['barcode'])) {
    echo json_encode(['error' => 'No barcode']);
    exit;
}

$barcode = trim($_GET['barcode']);

$stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");
$stmt->execute([$barcode]);
$product = $stmt->fetch();

if ($product) {
    echo json_encode([
        'id' => $product['id']
    ]);
} else {
    echo json_encode([
        'error' => 'Product not found'
    ]);
}
