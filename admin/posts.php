<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
ini_set('display_errors', '1');
error_reporting(E_ALL);

$message ='';
$message_type = '';
if (isset($_GET['del_id'])) {
	try {
		$del_id = (int)$_GET['del_id'];
		$stmt = $pdo->prepare('DELETE FROM posts WHERE id = ?');
		$stmt->execute([$del_id]);
		echo "<script>window.location.href='posts.php';</script>";
		exit();
	} catch (Exception $e) {
		$message = 'Error deleting post: ' . $e->getMessage();
		$message_type = 'danger';
	}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$title = trim($_POST['title'] ?? '');
		$content = trim($_POST['content'] ?? '');
		$category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
		$status = $_POST['status'] ?? 'published';
		$image = null;
		if (!empty($_FILES['image']['name'])) {
				$fileName = time() . '_' . basename($_FILES['image']['name']);
				$target = $uploadsDir . '/' . $fileName;
				if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
						$image = $fileName;
				}
		}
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
			} else {
				$stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
				$stmt->execute([$category_id]);
				$cnt = (int)$stmt->fetchColumn();
				if ($cnt === 0) {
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
			}
			$stmt = $pdo->prepare('INSERT INTO posts (title, content, image, category_id, status, views, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 0, NOW(), NOW())');
			$stmt->execute([$title, $content, $image, $category_id, $status]);
			$message = 'Post created successfully.';
			$message_type = 'success';
			echo "<script>window.location.href='posts.php';</script>";
			exit();
		} catch (Exception $e) {
			$message = 'Error creating post: ' . $e->getMessage();
			$message_type = 'danger';
		}
}
	try {
		$stmt = $pdo->query('SELECT id, title, image, status, views, created_at, category_id FROM posts ORDER BY created_at DESC');
		$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
	} catch (Exception $e) {
		$posts = [];
		if (empty($message)) {
			$message = 'Error loading posts: ' . $e->getMessage();
			$message_type = 'danger';
		}
	}
try {
    $stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categories = [];
}
?>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
	<div class="py-4">
		<div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
			<h1 class="h2"><i class="bi bi-file-text"></i> Posts Management</h1>
			<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPostModal"><i class="bi bi-plus-circle"></i> Add New Post</button>
		</div>

		<?php if (!empty($message)): ?>
			<div class="alert alert-<?php echo htmlspecialchars($message_type); ?>"><?php echo htmlspecialchars($message); ?></div>
		<?php endif; ?>

		<div class="card">
			<div class="card-header"><h5 class="card-title mb-0">All Posts</h5></div>
			<div class="card-body">
				<div class="table-responsive">
                    <table class="table table-hover table-modern align-middle">
						<thead>
							<tr>
								<th>ID</th>
								<th>Title</th>
								<th>Category</th>
								<th>Author</th>
								<th>Status</th>
								<th>Views</th>
								<th>Created</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($posts as $post): ?>
								<tr>
									<td><?php echo (int)$post['id']; ?></td>
									<td><?php echo htmlspecialchars($post['title']); ?></td>
									<td><?php echo htmlspecialchars($post['category_id']); ?></td>
									<td><?php echo htmlspecialchars($post['author'] ?? 'admin'); ?></td>
									<td>
										<?php if ($post['status'] === 'published'): ?>
											<span class="badge bg-success">Published</span>
										<?php else: ?>
											<span class="badge bg-secondary">Draft</span>
										<?php endif; ?>
									</td>
									<td><?php echo (int)($post['views'] ?? 0); ?></td>
									<td><?php echo htmlspecialchars(date('M j, Y', strtotime($post['created_at']))); ?></td>
									<td>
										<a href="editpost.php?id=<?php echo (int)$post['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
										<a href="posts.php?del_id=<?php echo (int)$post['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</main>
<div class="modal fade" id="addPostModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<form method="post" enctype="multipart/form-data">
				<div class="modal-header">
					<h5 class="modal-title">Add Post</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label">Title</label>
						<input type="text" name="title" class="form-control" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Content</label>
						<textarea name="content" rows="6" class="form-control" required></textarea>
					</div>
					<div class="row">
						<div class="col-md-4 mb-3">
							<label class="form-label">Image</label>
							<input type="file" name="image" class="form-control">
						</div>
						<div class="col-md-4 mb-3">
							<label class="form-label">Category</label>
							<select name="category_id" class="form-select" required>
								<option value="">Select category</option>
								<?php foreach ($categories as $c): ?>
									<option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-4 mb-3">
							<label class="form-label">Status</label>
							<select name="status" class="form-select">
								<option value="published">Published</option>
								<option value="draft">Draft</option>
							</select>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<button type="submit" class="btn btn-primary">Create Post</button>
				</div>
			</form>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>