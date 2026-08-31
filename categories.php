<?php require_once 'includes/header.php';

if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM categories WHERE id=" . (int)$_GET['delete']);
    setMessage('success', 'Category deleted');
    redirect('categories.php');
}

$categories = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id=c.id) as product_count FROM categories c ORDER BY c.name");
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <h2>Categories</h2>
    <a href="add_category.php" class="btn btn-success">+ Add Category</a>
</div>

<div class="card">
    <table>
        <thead><tr><th>Name</th><th>Description</th><th>Products</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while ($c = $categories->fetch_assoc()): ?>
            <tr>
                <td><?= $c['name'] ?></td>
                <td><?= $c['description'] ?></td>
                <td><?= $c['product_count'] ?></td>
                <td class="actions">
                    <a href="edit_category.php?id=<?= $c['id'] ?>" class="btn btn-warning">Edit</a>
                    <a href="?delete=<?= $c['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
