<?php require_once 'includes/header.php';
$id = (int)$_GET['id'];
$cat = $conn->query("SELECT * FROM categories WHERE id=$id")->fetch_assoc();
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $conn->query("UPDATE categories SET name='$name', description='$description' WHERE id=$id");
    setMessage('success', 'Category updated');
    redirect('categories.php');
}
?>

<h2>Edit Category</h2>
<div class="card">
    <form method="POST">
        <div class="form-group"><label>Category Name *</label><input type="text" name="name" value="<?= $cat['name'] ?>" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"><?= $cat['description'] ?></textarea></div>
        <button type="submit" class="btn btn-success">Update</button>
        <a href="categories.php" class="btn btn-primary">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
