<?php require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = intval($_POST['product_id']);
    $type = sanitize($_POST['type']);
    $quantity = intval($_POST['quantity']);
    $reference = sanitize($_POST['reference']);
    $notes = sanitize($_POST['notes']);
    $user_id = $_SESSION['user_id'];
    
    // update product quantity
    if ($type == 'in') {
        $conn->query("UPDATE products SET quantity = quantity + $quantity WHERE id = $product_id");
    } else {
        // check sufficient stock before dispatch
        $prod = $conn->query("SELECT quantity FROM products WHERE id = $product_id")->fetch_assoc();
        if ($prod && $prod['quantity'] < $quantity) {
            setMessage('error', "Insufficient stock! Available: {$prod['quantity']}, Requested: $quantity");
            redirect('stock.php');
        }
        $conn->query("UPDATE products SET quantity = quantity - $quantity WHERE id = $product_id");
    }
    
    // log the movement
    $conn->query("INSERT INTO stock_movements (product_id, type, quantity, reference, notes, user_id) 
                  VALUES ($product_id, '$type', $quantity, '$reference', '$notes', $user_id)");
    
    setMessage('success', ucfirst($type) . " stock recorded: $quantity units");
    redirect('stock.php');
}

$products = $conn->query("SELECT id, name, sku, quantity FROM products ORDER BY name");
?>

<h2>Add Stock Movement</h2>

<div class="card">
    <form method="POST">
        <div class="form-group">
            <label>Product *</label>
            <select name="product_id" class="form-control" required>
                <?php while ($p = $products->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"><?= $p['sku'] ?> - <?= $p['name'] ?> (Current: <?= $p['quantity'] ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label>Type *</label>
                <select name="type" class="form-control" required>
                    <option value="in">Stock In (Receiving)</option>
                    <option value="out">Stock Out (Dispatch)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity *</label>
                <input type="number" name="quantity" class="form-control" required min="1">
            </div>
        </div>
        
        <div class="form-group">
            <label>Reference (PO/Invoice Number)</label>
            <input type="text" name="reference" class="form-control" placeholder="e.g. PO-001 or INV-001">
        </div>
        
        <div class="form-group">
            <label>Notes</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="optional notes"></textarea>
        </div>
        
        <button type="submit" class="btn btn-success">Record Movement</button>
        <a href="stock.php" class="btn">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
