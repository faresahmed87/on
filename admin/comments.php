<?php
// Frontend comments fragment for inclusion on post pages
require_once __DIR__ . '/../config/database.php';

// Determine current post id (from GET id / post_id or POST)
$post_id = 0;
if (isset($_GET['post_id'])) {
    $post_id = (int)$_GET['post_id'];
} elseif (isset($_GET['id'])) {
    $post_id = (int)$_GET['id'];
} elseif (isset($_POST['post_id'])) {
    $post_id = (int)$_POST['post_id'];
}

// Add comment php code (only when post_id is known)
// If form was submitted, allow post_id to come from POST (useful when adding from admin page)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$post_id = (int)($_POST['post_id'] ?? $post_id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $post_id > 0) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $comment_text = trim($_POST['comment'] ?? '');
    if ($name !== '' && $email !== '' && $comment_text !== '') {
        $stmt = $pdo->prepare('INSERT INTO comments (post_id, name, email, comment) VALUES (?, ?, ?, ?)');
        $stmt->execute([$post_id, $name, $email, $comment_text]);
    }
}

// Get comments (only when we have a valid post_id)
$comments = [];
if ($post_id > 0) {
    $comments_stmt = $pdo->prepare("SELECT * FROM comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at DESC");
    $comments_stmt->execute([$post_id]);
    $comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Load posts for admin add-comment form (so admin can select a post when creating a comment)
$posts = [];
try {
	$pstmt = $pdo->query('SELECT id, title FROM posts ORDER BY created_at DESC');
	$posts = $pstmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	$posts = [];
}
?><?php
// admin/comments.php - ADMIN MANAGEMENT

// Handle admin actions (approve, reject, delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
	$action = $_GET['action'];
	$id = (int)$_GET['id'];
	try {
		if ($action === 'approve') {
			$stmt = $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = ?");
			$stmt->execute([$id]);
		} elseif ($action === 'reject') {
			$stmt = $pdo->prepare("UPDATE comments SET status = 'rejected' WHERE id = ?");
			$stmt->execute([$id]);
		} elseif ($action === 'delete') {
			$stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
			$stmt->execute([$id]);
		}
		header('Location: comments.php');
		exit();
	} catch (Exception $e) {
		// ignore and continue to render page with possible error
	}
}

// Fetch all comments for admin table
try {
	$stmt = $pdo->query("SELECT * FROM comments ORDER BY created_at DESC");
	$all_comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	$all_comments = [];
}

// Compute counts for dashboard cards
try {
	$total_comments = (int)$pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
	$pending_count = (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
	$approved_count = (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'approved'")->fetchColumn();
	$rejected_count = (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'rejected'")->fetchColumn();
} catch (Exception $e) {
	$total_comments = $pending_count = $approved_count = $rejected_count = 0;
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="py-4">
        <!-- Page Title -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap
align-items-center pb-2 mb-3 border-bottom">
            <h1 class="h2">
                <i class="bi bi-chat-dots"></i> Comments Management
            </h1>
        </div>
        <a href="./addcomments.php"></a>
        <!-- Comments Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">All Comments</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Comment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($all_comments)): ?>
                            <?php foreach ($all_comments as $c): ?>
                            <tr>
                                <td><?php echo (int)$c['id']; ?></td>
                                <td><?php echo htmlspecialchars($c['name']); ?></td>
                                <td><?php echo htmlspecialchars($c['comment']); ?></td>
                                <td>
                                    <?php if ($c['status'] === 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                    <?php elseif ($c['status'] === 'pending'): ?>
                                    <span class="badge bg-warning">Pending</span>
                                    <?php else: ?>
                                    <span class="badge bg-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars(date('M j, Y', strtotime($c['created_at']))); ?></td>
                                <td>
                                    <?php if ($c['status'] !== 'approved'): ?>
                                    <a href="comments.php?action=approve&id=<?php echo (int)$c['id']; ?>"
                                        class="btn btn-sm btn-outline-success"><i class="bi bi-check"></i> Approve</a>
                                    <?php endif; ?>
                                    <?php if ($c['status'] !== 'rejected'): ?>
                                    <a href="comments.php?action=reject&id=<?php echo (int)$c['id']; ?>"
                                        class="btn btn-sm btn-outline-warning"><i class="bi bi-x"></i> Reject</a>
                                    <?php endif; ?>
                                    <a href="comments.php?action=delete&id=<?php echo (int)$c['id']; ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Delete this comment?')"><i class="bi bi-trash"></i>
                                        Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No comments found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- Stats Cards -->
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 style="font-size: 2.5rem; font-weight: 700; color: rgba(0,0,0,0.8)">
                            <?php echo (int)$total_comments; ?></h4>
                        <p class="mb-0">Total Comments</p>
</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4 g-3">
            <div class="col-sm-6 col-md-4">
                <div class="stats-card card text-white" style="background: #eab308">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 style="font-size: 2.5rem; font-weight: 700; color: rgba(255,255,255,0.9)">
                                    <?php echo (int)$pending_count; ?></h4>
                                <p class="mb-0">Pending</p>
                            </div>
                            <div>
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-4">
                <div class="stats-card card text-white" style="background: #22c55e">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 style="font-size: 2.5rem; font-weight: 700; color: rgba(255,255,255,0.9)">
                                    <?php echo (int)$approved_count; ?></h4>
                                <p class="mb-0">Approved</p>
                            </div>
                            <div>
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-4">
                <div class="stats-card card text-white" style="background: #ef4444">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 style="font-size: 2.5rem; font-weight: 700; color: rgba(255,255,255,0.9)">
                                    <?php echo (int)$rejected_count; ?></h4>
                                <p class="mb-0">Rejected</p>
                            </div>
                            <div>
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="mb-3 d-flex justify-content-end">
            <button class="btn btn-primary text-white" type="button" data-bs-toggle="collapse"
                data-bs-target="#addCommentForm" aria-expanded="false" aria-controls="addCommentForm">
                <i class="bi bi-plus-circle"></i> Add Comment
            </button>
        </div>
        <div class="collapse mt-3" id="addCommentForm">
            <div class="card card-body mb-3">
                <form method="POST" class="mb-0">
                    <?php if ($post_id > 0): ?>
                    <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($post_id); ?>">
                    <?php else: ?>
                    <?php if (!empty($posts)): ?>
                    <div class="mb-2">
                        <label for="post_id" class="form-label">Select Post</label>
                        <select name="post_id" id="post_id" class="form-select" required>
                            <option value="">Choose post...</option>
                            <?php foreach ($posts as $p): ?>
                            <option value="<?php echo (int)$p['id']; ?>"><?php echo htmlspecialchars($p['title']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-warning">No posts available. Create a post first.</div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-6">
                            <input type="text" name="name" class="form-control mb-2" placeholder="Your Name" required>
                        </div>
                        <div class="col-md-6">
                            <input type="email" name="email" class="form-control mb-2" placeholder="Your Email"
                                required>
                        </div>
                    </div>
                    <textarea name="comment" class="form-control mb-2" rows="4" placeholder="Your Comment"
                        required></textarea>
                    <button type="submit" class="btn btn-primary">Post Comment</button>
                </form>
            </div>
        </div>
    </div>

</main>
</article>

<?php include 'includes/footer.php'; ?>