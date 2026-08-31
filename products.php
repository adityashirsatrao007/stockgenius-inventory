<?php require_once 'includes/header.php';

if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM products WHERE id=" . (int)$_GET['delete']);
    setMessage('success', 'Product deleted');
    redirect('products.php');
}

$products = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.name");
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
if ($search) {
    $products = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.name LIKE '%$search%' OR p.sku LIKE '%$search%' ORDER BY p.name");
}
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <h2>Products</h2>
    <div>
        <form method="GET" style="display:inline">
            <input type="text" name="search" placeholder="Search products..." value="<?= $search ?>" style="padding:8px;border:1px solid #ddd;border-radius:4px">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <a href="add_product.php" class="btn btn-success">+ Add Product</a>
    </div>
</div>

<div class="card">
    <table>
        <thead><tr><th>SKU</th><th>Name</th><th>Category</th><th>Cost</th><th>Selling</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while ($p = $products->fetch_assoc()): ?>
            <tr>
                <td><?= $p['sku'] ?></td>
                <td><?= $p['name'] ?></td>
                <td><?= $p['category_name'] ?></td>
                <td><?= formatCurrency($p['cost_price']) ?></td>
                <td><?= formatCurrency($p['selling_price']) ?></td>
                <td><?= $p['quantity'] ?></td>
                <td>
                    <?php if ($p['quantity'] <= $p['min_stock']): ?>
                        <span class="badge badge-low">Low Stock</span>
                    <?php else: ?>
                        <span class="badge badge-in">In Stock</span>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-warning">Edit</a>
                    <a href="?delete=<?= $p['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
