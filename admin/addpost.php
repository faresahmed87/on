<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Development error reporting (remove in production)
ini_set('display_errors', '1');
error_reporting(E_ALL);

$message = '';
$message_type = '';

// Ensure uploads directory exists
$uploadsDir = __DIR__ . '/../uploads';
if (!is_dir($uploadsDir)) {
		mkdir($uploadsDir, 0755, true);
}

// Load categories for select
try {
		$stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
		$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
		$categories = [];
}

// Handle POST create
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$title = trim($_POST['title'] ?? '');
		$content = trim($_POST['content'] ?? '');
		$category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
		$status = $_POST['status'] ?? 'draft';

		// Validate
		if ($title === '' || $content === '') {
				$message = 'Title and content are required.';
				$message_type = 'danger';
		} else {
				// Handle image
				$image = null;
				if (!empty($_FILES['image']['name'])) {
						$fileName = time() . '_' . basename($_FILES['image']['name']);
						$target = $uploadsDir . '/' . $fileName;
						if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
								$image = $fileName;
						}
				}

				// Ensure category exists or fall back to General
				try {
						if ($category_id <= 0) {
								$stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
								$stmt->execute(['General']);
								$row = $stmt->fetch(PDO::FETCH_ASSOC);
								if ($row) {
										$category_id = (int)$row['id'];
								} else {
										$stmt = $pdo->prepare('INSERT INTO categories (name, description, created_at) VALUES (?, ?, NOW())');
										$stmt->execute(['General', 'Default category']);
										$category_id = (int)$pdo->lastInsertId();
								}
						}

						$stmt = $pdo->prepare('INSERT INTO posts (title, content, image, category_id, status, views, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 0, NOW(), NOW())');
						$stmt->execute([$title, $content, $image, $category_id, $status]);
						$message = 'Post created successfully.';
						$message_type = 'success';
						// redirect to posts list
						echo "<script>window.location.href='posts.php';</script>";
						exit();
				} catch (Exception $e) {
						$message = 'Error creating post: ' . $e->getMessage();
						$message_type = 'danger';
				}
		}
}
?>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
	<div class="py-4">
		<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
			<h1 class="h2"><i class="bi bi-file-text"></i> Add New Post</h1>
			<a href="posts.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Posts</a>
		</div>

		<?php if (!empty($message)): ?>
			<div class="alert alert-<?php echo htmlspecialchars($message_type); ?>"><?php echo htmlspecialchars($message); ?></div>
		<?php endif; ?>


		<div class="card">
			<div class="card-header">
				<h5 class="card-title mb-0"><i class="bi bi-plus-circle"></i> Create New Blog Post</h5>
			</div>
			<div class="card-body">
				<form method="POST" enctype="multipart/form-data">
					<div class="mb-3">
						<label class="form-label">Post Title</label>
						<input type="text" class="form-control" name="title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Content</label>
						<textarea class="form-control" name="content" rows="8" required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
					</div>
					<div class="row">
						<div class="col-md-6 mb-3">
							<label class="form-label">Category</label>
							<select class="form-select" name="category_id" required>
								<option value="">Select category</option>
								<?php foreach ($categories as $c): ?>
									<option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-6 mb-3">
							<label class="form-label">Status</label>
							<select class="form-select" name="status">
								<option value="draft">Draft</option>
								<option value="published">Published</option>
							</select>
						</div>
					</div>
					<div class="mb-3">
						<label class="form-label">Featured Image</label>
						<input type="file" class="form-control" name="image">
					</div>
					<button type="submit" class="btn btn-primary w-100">Create Post</button>
				</form>
			</div>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>