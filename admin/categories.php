<?php
// Database connection
require_once '../config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// Initialize message variables to avoid undefined variable warnings
$message = '';
$message_type = 'info';

// Initialize form variables
$name = '';
$description = '';
$edit_id = null;
$isEditing = false;

// Handle delete request early
if (isset($_GET['del_id'])) {
    $del_id = (int)$_GET['del_id'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$del_id]);
    $message = "Category deleted successfully!";
    $message_type = "success";
    echo "<script>window.location.href='categories.php';</script>";
    exit();
}

// If editing, load category to prefill form
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$edit_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($category) {
        $name = $category['name'];
        $description = $category['description'];
        $isEditing = true;
    }
}

// Handle form submit for update
if (isset($_POST['update_category'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $posted_edit_id = isset($_POST['edit_id']) && $_POST['edit_id'] !== '' ? (int)$_POST['edit_id'] : null;

    // Validation
    if (empty($name)) {
        $message = "Category name is required!";
        $message_type = "danger";
    } else {
        // Update existing category
        if ($posted_edit_id) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $description, $posted_edit_id]);
            $message = "Category updated successfully!";
            $message_type = "success";
            // After update, redirect back to clear GET/POST
            echo "<script>window.location.href='categories.php';</script>";
            exit();
        } else {
            $message = "Invalid edit request.";
            $message_type = "danger";
        }
    }
}

// Handle form submit for add
elseif (isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Validation
    if (empty($name)) {
        $message = "Category name is required!";
        $message_type = "danger";
    } else {
        // Insert new category
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description]);
        $message = "Category added successfully!";
        $message_type = "success";

        echo "<script>window.location.href='categories.php';</script>";
        exit();
    }
}
?>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="py-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap
align-items-center pb-2 mb-3 border-bottom">
            <h1 class="h2"> <i class="bi bi-tags"></i> Categories Management </h1>
        </div>
        <div id="messageContainer">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        </div>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Add New Category</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-4">
                        <label for="categoryName" class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="categoryName" name="name" value="<?php echo htmlspecialchars($name); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="categoryDescription" class="form-
        label">Description</label>
                        <input type="text" class="form-control" id="categoryDescription" name="description" value="<?php echo htmlspecialchars($description); ?>">
                    </div>
                    <div class="col-md-2">
                        <?php if ($isEditing): ?>
                            <input type="hidden" name="edit_id" value="<?php echo (int)$edit_id; ?>">
                        <?php endif; ?>
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100" name="<?php echo $isEditing ? 'update_category' : 'add_category'; ?>">
                            <i class="bi bi-plus-circle"></i> <?php echo $isEditing ? 'Update' : 'Add'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">All Categories</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="categoriesTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
// Fetch all categories from database
$stmt = $pdo->query("SELECT * FROM categories ORDER BY created_at
DESC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Display in table

foreach ($categories as $category) : ?>
    <tr>
        <td><?php echo $category['id']; ?></td>
        <td><?php echo htmlspecialchars($category['name']); ?></td>
        <td><?php echo htmlspecialchars($category['description']); ?></td>
        <td><?php echo htmlspecialchars($category['created_at']); ?></td>
        <td>
            <a href="categories.php?edit_id=<?php echo $category['id']; ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="categories.php?del_id=<?php echo $category['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this category?')">
                <i class="bi bi-trash"></i> Delete
            </a>
        </td>
    </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                        </tbody>
                    </table>
                </div> 
            </div>
        </div>
    </div>
</main>
<?php include 'includes/footer.php'; ?>