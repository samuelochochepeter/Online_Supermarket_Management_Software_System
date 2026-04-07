<?php
require 'config.php';
if (!isset($_GET['id'])) { header('Location: products.php'); exit; }
$id = intval($_GET['id']);
$pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
header('Location: products.php');
exit;
