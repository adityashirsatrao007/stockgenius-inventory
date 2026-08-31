<?php require_once 'includes/header.php';

$lowStock = $conn->query("SELECT p.*, c.name as category_name, (p.selling_price * p.quantity) as stock_value 
                          FROM products p LEFT JOIN categories c ON p.category_id=c.id 
                          WHERE p.quantity <= p.min_stock ORDER BY p.quantity ASC");

$allProducts = $conn->query("SELECT p.*, c.name as category_name, (p.selling_price * p.quantity) as stock_value, 
                             (p.selling_price - p.cost_price) as profit_margin 
                             FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.name");

$totalValue = $conn->query("SELECT COALESCE(SUM(quantity * selling_price),0) as t FROM products")->fetch_assoc()['t'];
$totalCost = $conn->query("SELECT COALESCE(SUM(quantity * cost_price),0) as t FROM products")->fetch_assoc()['t'];
$totalProfit = $totalValue - $totalCost;
?>

<h2>Reports</h2>

<div class="stats-grid">
    <div class="stat-card"><h3><?= formatCurrency($totalValue) ?></h3><p>Total Stock Value</p></div>
    <div class="stat-card"><h3><?= formatCurrency($totalCost) ?></h3><p>Total Cost</p></div>
    <div class="stat-card"><h3 style="color:#2d8e47"><?= formatCurrency($totalProfit) ?></h3><p>Expected Profit</p></div>
    <div class="stat-card"><h3><?= $lowStock->num_rows ?></h3><p>Low Stock Items</p></div>
</div>

<?php if ($lowStock->num_rows > 0): ?>
<div class="card">
    <h2 style="color:#ea4335">Low Stock Report</h2>
    <table>
        <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Current</th><th>Min Required</th><th>Shortage</th></tr></thead>
        <tbody>
            <?php while ($p = $lowStock->fetch_assoc()): ?>
            <tr>
                <td><?= $p['sku'] ?></td>
                <td><?= $p['name'] ?></td>
                <td><?= $p['category_name'] ?></td>
                <td><span class="badge badge-low"><?= $p['quantity'] ?></span></td>
                <td><?= $p['min_stock'] ?></td>
                <td style="color:#ea4335"><?= $p['min_stock'] - $p['quantity'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <h2>Complete Stock Report</h2>
    <table>
        <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Qty</th><th>Cost</th><th>Selling</th><th>Stock Value</th><th>Margin</th></tr></thead>
        <tbody>
            <?php while ($p = $allProducts->fetch_assoc()): ?>
            <tr>
                <td><?= $p['sku'] ?></td>
                <td><?= $p['name'] ?></td>
                <td><?= $p['category_name'] ?></td>
                <td><?= $p['quantity'] ?></td>
                <td><?= formatCurrency($p['cost_price']) ?></td>
                <td><?= formatCurrency($p['selling_price']) ?></td>
                <td><?= formatCurrency($p['stock_value']) ?></td>
                <td><?= formatCurrency($p['profit_margin']) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
