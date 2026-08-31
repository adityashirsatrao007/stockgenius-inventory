<?php require_once 'includes/header.php';

$movements = $conn->query("SELECT s.*, p.name as product_name, u.full_name as user_name FROM stock_movements s 
                           JOIN products p ON s.product_id=p.id LEFT JOIN users u ON s.user_id=u.id ORDER BY s.created_at DESC");
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <h2>Stock Movements</h2>
    <a href="add_stock.php" class="btn btn-success">+ New Stock Entry</a>
</div>

<div class="card">
    <table>
        <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Reference</th><th>By</th></tr></thead>
        <tbody>
            <?php while ($m = $movements->fetch_assoc()): ?>
            <tr>
                <td><?= date('d M Y H:i', strtotime($m['created_at'])) ?></td>
                <td><?= $m['product_name'] ?></td>
                <td><span class="badge badge-<?= $m['type'] ?>"><?= strtoupper($m['type']) ?></span></td>
                <td><?= $m['quantity'] ?></td>
                <td><?= $m['reference'] ?></td>
                <td><?= $m['user_name'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
