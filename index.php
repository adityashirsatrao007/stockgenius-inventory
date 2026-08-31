<?php require_once 'includes/header.php';
require_once 'includes/ai_helpers.php';

$totalProducts = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$totalCategories = $conn->query("SELECT COUNT(*) as c FROM categories")->fetch_assoc()['c'];
$totalStockValue = $conn->query("SELECT COALESCE(SUM(quantity * selling_price),0) as t FROM products")->fetch_assoc()['t'];
$lowStock = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity <= min_stock")->fetch_assoc()['c'];
$recentMovements = $conn->query("SELECT s.*, p.name as product_name FROM stock_movements s JOIN products p ON s.product_id=p.id ORDER BY s.created_at DESC LIMIT 5");
$lowStockProducts = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.quantity <= p.min_stock ORDER BY p.quantity ASC");

// AI Features
$healthScore = calculateHealthScore($conn);
$deadStock = identifyDeadStock($conn, 60); // 60 days threshold
$reorderSuggestions = suggestReorder($conn);
?>

<h2>Dashboard</h2>
<div class="stats-grid">
    <div class="stat-card"><h3><?= $totalProducts ?></h3><p>Total Products</p></div>
    <div class="stat-card"><h3><?= $totalCategories ?></h3><p>Categories</p></div>
    <div class="stat-card"><h3><?= formatCurrency($totalStockValue) ?></h3><p>Stock Value</p></div>
    <div class="stat-card"><h3 style="color:#ea4335"><?= $lowStock ?></h3><p>Low Stock Items</p></div>
</div>

<!-- AI Health Score -->
<div class="card" style="border-left: 4px solid #4285f4; margin-bottom: 20px;">
    <h2 style="color: #4285f4;">Inventory Health Score</h2>
    <div style="display: flex; align-items: center; gap: 20px;">
        <div style="width: 120px; height: 120px; border-radius: 50%; 
            background: conic-gradient(#<?= $healthScore >= 70 ? '2d8e47' : ($healthScore >= 40 ? 'fbbc04' : 'ea4335') ?> <?= $healthScore * 3.6 ?>deg, #e0e0e0 0deg);
            display: flex; align-items: center; justify-content: center;">
            <div style="width: 90px; height: 90px; border-radius: 50%; background: white; 
                display: flex; align-items: center; justify-content: center;">
                <span style="font-size: 28px; font-weight: bold; color: #<?= $healthScore >= 70 ? '2d8e47' : ($healthScore >= 40 ? 'fbbc04' : 'ea4335') ?>;"><?= $healthScore ?>/100</span>
            </div>
        </div>
        <div>
            <p style="margin:0; font-size: 14px;">
                <?php if ($healthScore >= 70): ?>
                    <span style="color: #2d8e47;">Good</span> - your inventory is well balanced
                <?php elseif ($healthScore >= 40): ?>
                    <span style="color: #fbbc04;">Fair</span> - some items need attention
                <?php else: ?>
                    <span style="color: #ea4335;">Poor</span> - too many stock issues, check reorder suggestions
                <?php endif; ?>
            </p>
            <p style="margin:5px 0 0; font-size: 12px; color: #888;">
                score based on stock levels, turnover rate, and dead stock percentage
            </p>
        </div>
    </div>
</div>

<!-- AI Reorder Suggestions -->
<?php 
$criticalItems = array_filter($reorderSuggestions, function($s) { return $s['urgency'] == 'critical' || $s['urgency'] == 'high'; });
if (count($criticalItems) > 0): ?>
<div class="card" style="border-left: 4px solid #ea4335;">
    <h2 style="color: #ea4335;">Smart Reorder Suggestions</h2>
    <p style="color:#666; font-size:12px;">AI-calculated based on sales velocity and current stock</p>
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Current Stock</th>
                <th>Daily Sales Rate</th>
                <th>Days Until Stockout</th>
                <th>Suggested Reorder</th>
                <th>Urgency</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($criticalItems, 0, 5) as $item): ?>
            <tr>
                <td><?= $item['product']['name'] ?></td>
                <td><?= $item['product']['quantity'] ?></td>
                <td><?= $item['daily_rate'] ?>/day</td>
                <td>
                    <span style="color: <?= $item['days_until_stockout'] <= 3 ? '#ea4335' : '#fbbc04' ?>;">
                        <?= $item['days_until_stockout'] ?> days
                    </span>
                </td>
                <td><strong><?= $item['reorder_qty'] ?></strong> units</td>
                <td>
                    <span style="background: <?= $item['urgency'] == 'critical' ? '#ea4335' : '#fbbc04' ?>; 
                         color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;">
                        <?= ucfirst($item['urgency']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>
    <a href="ai_insights.php" class="btn btn-primary">View All Suggestions</a>
</div>
<?php endif; ?>

<!-- Dead Stock Alert -->
<?php if (count($deadStock) > 0): ?>
<div class="card" style="border-left: 4px solid #9c27b0;">
    <h2 style="color: #9c27b0;">Dead Stock Alert</h2>
    <p style="color:#666; font-size:12px;">products with no movement for 60+ days - capital locked: <?= formatCurrency(array_sum(array_column($deadStock, 'locked_capital'))) ?></p>
    <table>
        <thead>
            <tr><th>Product</th><th>SKU</th><th>Qty</th><th>Value</th><th>Days Inactive</th></tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($deadStock, 0, 5) as $item): ?>
            <tr>
                <td><?= $item['name'] ?></td>
                <td><?= $item['sku'] ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= formatCurrency($item['locked_capital']) ?></td>
                <td><span style="color:#9c27b0;"><?= $item['days_inactive'] ?> days</span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($lowStockProducts->num_rows > 0): ?>
<div class="card">
    <h2 style="color:#ea4335">Low Stock Alert</h2>
    <table>
        <thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Current Stock</th><th>Min Stock</th></tr></thead>
        <tbody>
            <?php while ($p = $lowStockProducts->fetch_assoc()): ?>
            <tr>
                <td><?= $p['name'] ?></td>
                <td><?= $p['sku'] ?></td>
                <td><?= $p['category_name'] ?></td>
                <td><span class="badge badge-low"><?= $p['quantity'] ?></span></td>
                <td><?= $p['min_stock'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <h2>Recent Stock Movements</h2>
    <table>
        <thead><tr><th>Product</th><th>Type</th><th>Quantity</th><th>Reference</th><th>Date</th></tr></thead>
        <tbody>
            <?php while ($m = $recentMovements->fetch_assoc()): ?>
            <tr>
                <td><?= $m['product_name'] ?></td>
                <td><span class="badge badge-<?= $m['type'] ?>"><?= strtoupper($m['type']) ?></span></td>
                <td><?= $m['quantity'] ?></td>
                <td><?= $m['reference'] ?></td>
                <td><?= date('d M Y H:i', strtotime($m['created_at'])) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <br>
    <a href="stock.php" class="btn btn-primary">View All Movements</a>
    <a href="add_stock.php" class="btn btn-success">+ Stock Entry</a>
    <a href="ai_insights.php" class="btn" style="background:#4285f4; color:white;">🤖 AI Insights</a>
</div>

<?php require_once 'includes/footer.php'; ?>
