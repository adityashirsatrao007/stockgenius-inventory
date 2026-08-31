<?php require_once 'includes/header.php';
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $sku = sanitize($_POST['sku']);
    $category_id = (int)$_POST['category_id'];
    $description = sanitize($_POST['description']);
    $cost_price = (float)$_POST['cost_price'];
    $selling_price = (float)$_POST['selling_price'];
    $quantity = (int)$_POST['quantity'];
    $min_stock = (int)$_POST['min_stock'];
    $unit = sanitize($_POST['unit']);
    
    $conn->query("INSERT INTO products (name, sku, category_id, description, cost_price, selling_price, quantity, min_stock, unit) 
                  VALUES ('$name','$sku',$category_id,'$description',$cost_price,$selling_price,$quantity,$min_stock,'$unit')");
    
    if ($quantity > 0) {
        $product_id = $conn->insert_id();
        $conn->query("INSERT INTO stock_movements (product_id, type, quantity, reference, user_id) VALUES ($product_id,'in',$quantity,'Initial stock',{$_SESSION['user_id']})");
    }
    
    setMessage('success', 'Product added');
    redirect('products.php');
}
?>

<h2>Add Product</h2>
<div class="card">
    <form method="POST">
        <div class="form-row">
            <div class="form-group"><label>Product Name *</label><input type="text" name="name" required></div>
            <div class="form-group"><label>SKU *</label><input type="text" name="sku" required></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="0">Select Category</option>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group"><label>Unit</label>
                <select name="unit">
                    <option value="piece">Piece</option>
                    <option value="kg">Kg</option>
                    <option value="liter">Liter</option>
                    <option value="box">Box</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="2"></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Cost Price *</label><input type="number" name="cost_price" step="0.01" required></div>
            <div class="form-group"><label>Selling Price *</label><input type="number" name="selling_price" step="0.01" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Initial Stock</label><input type="number" name="quantity" value="0"></div>
            <div class="form-group"><label>Min Stock Alert</label><input type="number" name="min_stock" value="10"></div>
        </div>
        <button type="submit" class="btn btn-success">Save Product</button>
        <a href="products.php" class="btn btn-primary">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
