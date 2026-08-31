<?php require_once 'includes/header.php';
$id = (int)$_GET['id'];
$product = $conn->query("SELECT * FROM products WHERE id=$id")->fetch_assoc();
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $sku = sanitize($_POST['sku']);
    $category_id = (int)$_POST['category_id'];
    $description = sanitize($_POST['description']);
    $cost_price = (float)$_POST['cost_price'];
    $selling_price = (float)$_POST['selling_price'];
    $min_stock = (int)$_POST['min_stock'];
    $unit = sanitize($_POST['unit']);
    
    $conn->query("UPDATE products SET name='$name', sku='$sku', category_id=$category_id, description='$description', 
                  cost_price=$cost_price, selling_price=$selling_price, min_stock=$min_stock, unit='$unit' WHERE id=$id");
    setMessage('success', 'Product updated');
    redirect('products.php');
}
?>

<h2>Edit Product</h2>
<div class="card">
    <form method="POST">
        <div class="form-row">
            <div class="form-group"><label>Product Name *</label><input type="text" name="name" value="<?= $product['name'] ?>" required></div>
            <div class="form-group"><label>SKU *</label><input type="text" name="sku" value="<?= $product['sku'] ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Category</label>
                <select name="category_id">
                    <option value="0">Select Category</option>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>" <?= $product['category_id']==$c['id']?'selected':'' ?>><?= $c['name'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group"><label>Unit</label>
                <select name="unit">
                    <option value="piece" <?= $product['unit']=='piece'?'selected':'' ?>>Piece</option>
                    <option value="kg" <?= $product['unit']=='kg'?'selected':'' ?>>Kg</option>
                    <option value="liter" <?= $product['unit']=='liter'?'selected':'' ?>>Liter</option>
                    <option value="box" <?= $product['unit']=='box'?'selected':'' ?>>Box</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="2"><?= $product['description'] ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Cost Price *</label><input type="number" name="cost_price" step="0.01" value="<?= $product['cost_price'] ?>" required></div>
            <div class="form-group"><label>Selling Price *</label><input type="number" name="selling_price" step="0.01" value="<?= $product['selling_price'] ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Current Stock</label><input type="number" value="<?= $product['quantity'] ?>" readonly></div>
            <div class="form-group"><label>Min Stock Alert</label><input type="number" name="min_stock" value="<?= $product['min_stock'] ?>"></div>
        </div>
        <button type="submit" class="btn btn-success">Update Product</button>
        <a href="products.php" class="btn btn-primary">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
