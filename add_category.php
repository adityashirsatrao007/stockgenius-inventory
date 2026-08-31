<?php require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $conn->query("INSERT INTO categories (name, description) VALUES ('$name','$description')");
    setMessage('success', 'Category added');
    redirect('categories.php');
}
?>

<h2>Add Category</h2>
<div class="card">
    <form method="POST">
        <div class="form-group"><label>Category Name *</label><input type="text" name="name" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"></textarea></div>
        <button type="submit" class="btn btn-success">Save</button>
        <a href="categories.php" class="btn btn-primary">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
