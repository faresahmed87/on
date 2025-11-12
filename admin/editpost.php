<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

ini_set('display_errors', '1');
error_reporting(E_ALL);

$message = '';
$message_type = '';

$uploadsDir = __DIR__ . '/../uploads';
if (!is_dir($uploadsDir)) {
		mkdir($uploadsDir, 0755, true);
}

// Get post id
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($post_id <= 0) {
		// invalid id, redirect
		header('Location: posts.php');
		exit();
}

// Load post
try {
		$stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
		$stmt->execute([$post_id]);
		$post = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$post) {
				header('Location: posts.php');
				exit();
		}
} catch (Exception $e) {
		$post = null;
}

// Load categories
try {
		$stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
		$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
		$categories = [];
}

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$title = trim($_POST['title'] ?? '');
		$content = trim($_POST['content'] ?? '');
		$category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
		$status = $_POST['status'] ?? 'draft';

		if ($title === '' || $content === '') {
				$message = 'Title and content are required.';
				$message_type = 'danger';
		} else {
				// Handle image replacement
				$newImage = null;
				$oldImage = $post['image'] ?? null;
				if (!empty($_FILES['image']['name'])) {
						$fileName = time() . '_' . basename($_FILES['image']['name']);
						$target = $uploadsDir . '/' . $fileName;
						if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
								$newImage = $fileName;
						}
				}

				try {
						// Ensure category exists or create General if needed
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

						if ($newImage !== null) {
								$stmt = $pdo->prepare('UPDATE posts SET title = ?, content = ?, image = ?, category_id = ?, status = ?, updated_at = NOW() WHERE id = ?');
								$stmt->execute([$title, $content, $newImage, $category_id, $status, $post_id]);
								// remove old image file if exists
								if ($oldImage) {
										$oldPath = $uploadsDir . '/' . $oldImage;
										if (is_file($oldPath)) {
												@unlink($oldPath);
										}
								}
						} else {
								$stmt = $pdo->prepare('UPDATE posts SET title = ?, content = ?, category_id = ?, status = ?, updated_at = NOW() WHERE id = ?');
								$stmt->execute([$title, $content, $category_id, $status, $post_id]);
						}

						// success
						header('Location: posts.php');
						exit();
				} catch (Exception $e) {
						$message = 'Error updating post: ' . $e->getMessage();
						$message_type = 'danger';
				}
		}
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
	<div class="py-4">
		<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
			<h1 class="h2"><i class="bi bi-pencil-square"></i> Edit Post</h1>
			<a href="posts.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Posts</a>
		</div>

		<?php if (!empty($message)): ?>
			<div class="alert alert-<?php echo htmlspecialchars($message_type); ?>"><?php echo htmlspecialchars($message); ?></div>
		<?php endif; ?>

		<div class="card">
			<div class="card-header"><h5 class="card-title mb-0">Edit Post</h5></div>
			<div class="card-body">
				<form method="POST" enctype="multipart/form-data">
					<div class="mb-3">
						<label class="form-label">Post Title</label>
						<input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($post['title'] ?? ''); ?>" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Content</label>
						<textarea class="form-control" name="content" rows="8" required><?php echo htmlspecialchars($post['content'] ?? ''); ?></textarea>
					</div>
					<div class="row">
						<div class="col-md-6 mb-3">
							<label class="form-label">Category</label>
							<select class="form-select" name="category_id" required>
								<option value="">Select category</option>
								<?php foreach ($categories as $c): ?>
									<option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)$post['category_id'] === (int)$c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-6 mb-3">
							<label class="form-label">Status</label>
							<select class="form-select" name="status">
								<option value="draft" <?php echo ($post['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
								<option value="published" <?php echo ($post['status'] === 'published') ? 'selected' : ''; ?>>Published</option>
							</select>
						</div>
					</div>
					<div class="mb-3">
						<label class="form-label">Featured Image</label>
						<?php if (!empty($post['image'])): ?>
							<div class="mb-2">
								<img src="<?php echo '../uploads/' . htmlspecialchars($post['image']); ?>" alt="current image" style="max-width:200px; height:auto;" />
							</div>
						<?php endif; ?>
						<input type="file" class="form-control" name="image">
						<div class="form-text">Upload a new image to replace the current one.</div>
					</div>
					<button type="submit" class="btn btn-primary">Save Changes</button>
				</form>
			</div>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
