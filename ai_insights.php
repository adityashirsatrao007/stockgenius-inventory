<?php require_once 'includes/header.php';
require_once 'includes/ai_helpers.php';

// Get data for analysis
$healthScore = calculateHealthScore($conn);
$deadStock = identifyDeadStock($conn, 60);
$reorderSuggestions = suggestReorder($conn);
$categoryPerf = categoryPerformance($conn);
$abcAnalysis = abcAnalysis($conn);

// Get all products for detailed analysis
$allProducts = $conn->query("
    SELECT p.*, c.name as category_name, 
           (p.selling_price * p.quantity) as stock_value,
           (p.selling_price - p.cost_price) as profit_margin
    FROM products p 
    LEFT JOIN categories c ON p.category_id=c.id 
    ORDER BY p.name
");

// Stock movement summary
$monthlyMovements = $conn->query("
    SELECT TO_CHAR(created_at, 'YYYY-MM') as month_key,
           type,
           SUM(quantity) as total_qty,
           COUNT(*) as movement_count
    FROM stock_movements
    GROUP BY month_key, type
    ORDER BY month_key ASC
");
$movements = $monthlyMovements->fetch_all(PDO::FETCH_ASSOC);
?>

<h2>AI Insights & Analytics</h2>
<p style="color:#666; margin-bottom: 20px;">smart inventory analysis using statistical methods</p>

<!-- Health Score Detail -->
<div class="card" style="border-left: 4px solid #4285f4;">
    <h2 style="color: #4285f4;">Inventory Health Score: <?= $healthScore ?>/100</h2>
    <p style="color:#666; font-size:13px;">calculated based on stock levels, turnover, and dead stock</p>
    
    <?php
    $totalProducts = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
    $goodStock = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity > min_stock AND quantity < (min_stock * 3)")->fetch_assoc()['c'];
    $lowStock = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity <= min_stock")->fetch_assoc()['c'];
    $overstocked = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity > (min_stock * 5)")->fetch_assoc()['c'];
    ?>
    
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-top: 15px;">
        <div style="background:#e8f5e9; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:24px; color:#2d8e47;"><?= $goodStock ?></h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Healthy Stock</p>
        </div>
        <div style="background:#fce4ec; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:24px; color:#ea4335;"><?= $lowStock ?></h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Low Stock</p>
        </div>
        <div style="background:#fff3e0; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:24px; color:#fbbc04;"><?= $overstocked ?></h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Overstocked</p>
        </div>
        <div style="background:#f3e5f5; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:24px; color:#9c27b0;"><?= count($deadStock) ?></h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Dead Stock</p>
        </div>
    </div>
</div>

<!-- ABC Analysis -->
<div class="card" style="border-left: 4px solid #ff9800;">
    <h2 style="color: #ff9800;">ABC Analysis</h2>
    <p style="color:#666; font-size:13px;">classify products by value contribution (Pareto principle)</p>
    
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
        <div style="background:#e8f5e9; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:20px; color:#2d8e47;">A</h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Top 80% value</p>
            <p style="margin:2px 0 0; font-size:11px; color:#888;">Keep close watch</p>
        </div>
        <div style="background:#fff3e0; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:20px; color:#fbbc04;">B</h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Next 15% value</p>
            <p style="margin:2px 0 0; font-size:11px; color:#888;">Moderate tracking</p>
        </div>
        <div style="background:#f3e5f5; padding:12px; border-radius:8px; text-align:center;">
            <h3 style="margin:0; font-size:20px; color:#9c27b0;">C</h3>
            <p style="margin:5px 0 0; font-size:12px; color:#666;">Bottom 5% value</p>
            <p style="margin:2px 0 0; font-size:11px; color:#888;">Minimal tracking</p>
        </div>
    </div>
    
    <?php if (count($abcAnalysis) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Class</th>
                <th>Product</th>
                <th>SKU</th>
                <th>Stock Value</th>
                <th>% of Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($abcAnalysis as $item): ?>
            <tr>
                <td>
                    <span style="background: <?= $item['class'] == 'A' ? '#2d8e47' : ($item['class'] == 'B' ? '#fbbc04' : '#9c27b0') ?>; 
                         color: white; padding: 2px 8px; border-radius: 12px; font-weight: bold;">
                        <?= $item['class'] ?>
                    </span>
                </td>
                <td><?= $item['name'] ?></td>
                <td><?= $item['sku'] ?></td>
                <td><?= formatCurrency($item['value']) ?></td>
                <td><?= $item['pct_of_total'] ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Reorder Suggestions -->
<div class="card" style="border-left: 4px solid #ea4335;">
    <h2 style="color: #ea4335;">Smart Reorder Suggestions</h2>
    <p style="color:#666; font-size:13px;">calculated using sales velocity and lead time estimation</p>
    
    <?php if (count($reorderSuggestions) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Current</th>
                <th>Daily Rate</th>
                <th>Stockout In</th>
                <th>Reorder Qty</th>
                <th>Urgency</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($reorderSuggestions, 0, 15) as $item): ?>
            <tr>
                <td><?= $item['product']['name'] ?></td>
                <td><?= $item['product']['quantity'] ?></td>
                <td><?= $item['daily_rate'] ?>/day</td>
                <td><?= $item['days_until_stockout'] ?> days</td>
                <td><strong><?= $item['reorder_qty'] ?></strong></td>
                <td>
                    <span style="background: <?= 
                        $item['urgency'] == 'critical' ? '#ea4335' : 
                        ($item['urgency'] == 'high' ? '#ff9800' : 
                        ($item['urgency'] == 'medium' ? '#fbbc04' : '#2d8e47')) ?>; 
                         color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;">
                        <?= ucfirst($item['urgency']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="color:#888;">No reorder suggestions - all products are adequately stocked.</p>
    <?php endif; ?>
</div>

<!-- Dead Stock Analysis -->
<div class="card" style="border-left: 4px solid #9c27b0;">
    <h2 style="color: #9c27b0;">Dead Stock Analysis</h2>
    <p style="color:#666; font-size:13px;">products with no movement in 60+ days - you might want to discount or liquidate these</p>
    
    <?php if (count($deadStock) > 0): ?>
    <div style="background:#f3e5f5; padding:12px; border-radius:8px; margin-bottom:15px;">
        <p style="margin:0; font-size:14px;">
            Total locked capital: <strong style="color:#9c27b0;"><?= formatCurrency(array_sum(array_column($deadStock, 'locked_capital'))) ?></strong>
        </p>
    </div>
    <table>
        <thead>
            <tr><th>Product</th><th>SKU</th><th>Category</th><th>Qty</th><th>Value</th><th>Days Inactive</th></tr>
        </thead>
        <tbody>
            <?php foreach ($deadStock as $item): ?>
            <tr>
                <td><?= $item['name'] ?></td>
                <td><?= $item['sku'] ?></td>
                <td><?= $item['category_name'] ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= formatCurrency($item['locked_capital']) ?></td>
                <td><span style="color:#9c27b0;"><?= $item['days_inactive'] ?> days</span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="color:#2d8e47;">No dead stock detected - all products are moving well.</p>
    <?php endif; ?>
</div>

<!-- Category Performance -->
<div class="card">
    <h2>Category Performance</h2>
    <table>
        <thead>
            <tr><th>Category</th><th>Products</th><th>Total Units</th><th>Stock Value</th><th>Avg Price</th></tr>
        </thead>
        <tbody>
            <?php foreach ($categoryPerf as $cat): ?>
            <tr>
                <td><strong><?= $cat['category'] ?></strong></td>
                <td><?= $cat['product_count'] ?></td>
                <td><?= $cat['total_units'] ?></td>
                <td><?= formatCurrency($cat['stock_value']) ?></td>
                <td><?= formatCurrency($cat['avg_price']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<a href="index.php" class="btn btn-primary">← Back to Dashboard</a>

<?php require_once 'includes/footer.php'; ?>
