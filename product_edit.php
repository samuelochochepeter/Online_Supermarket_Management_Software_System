<?php
require 'config.php';

if (!isset($_GET['id'])) {
    header('Location: products.php');
    exit;
}
$id = intval($_GET['id']);

// fetch
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    header('Location: products.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $cost_price = floatval($_POST['cost_price']);
    $selling_price = floatval($_POST['selling_price']);
    $quantity = intval($_POST['quantity']);

    $stmt = $pdo->prepare("UPDATE products SET name=?, category=?, cost_price=?, selling_price=?, quantity=? WHERE id=?");
    $stmt->execute([$name, $category, $cost_price, $selling_price, $quantity, $id]);
    header('Location: products.php');
    exit;
}
require 'header.php';
?>

<h4>Edit Product</h4>
<form method="post">
  <div class="mb-2"><label>Name</label><input required name="name" value="<?php echo htmlspecialchars($product['name']); ?>" class="form-control"></div>
  <div class="mb-2"><label>Category</label><input name="category" value="<?php echo htmlspecialchars($product['category']); ?>" class="form-control"></div>
  <div class="mb-2"><label>Cost Price</label><input required name="cost_price" type="number" step="0.01" value="<?php echo $product['cost_price']; ?>" class="form-control"></div>
  <div class="mb-2"><label>Selling Price</label><input required name="selling_price" type="number" step="0.01" value="<?php echo $product['selling_price']; ?>" class="form-control"></div>
  <div class="mb-2"><label>Quantity</label><input required name="quantity" type="number" value="<?php echo $product['quantity']; ?>" class="form-control"></div>
  <button class="btn btn-success">Update</button>
  <a class="btn btn-secondary" href="products.php">Cancel</a>
</form>

<?php require 'footer.php'; ?>
