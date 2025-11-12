<?php
require_once __DIR__ . '/../config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';
if ($_POST) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $comment = $_POST['comment'];
    if ($name && $email && $comment) {
        $pdo->prepare("INSERT INTO comments (post_id, name, email,
comment) VALUES (?, ?, ?, ?)")
            ->execute([$post_id, $name, $email, $comment]);
    }
}
// Get comments
// Ensure we have a post_id (from GET or POST) so inserts and selects work
$post_id = $_GET['post_id'] ?? $_POST['post_id'] ?? null;

// Fetch comments for this post if we have a post_id, otherwise keep an empty array
try {
    if ($post_id) {
        $stmt = $pdo->prepare('SELECT * FROM comments WHERE post_id = ? ORDER BY created_at DESC');
        $stmt->execute([$post_id]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $comments = [];
    }
} catch (Exception $e) {
    // On any DB error, fall back to an empty list to avoid warnings on the page
    $comments = [];
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>

<body>
    <h3>Comments</h3>
    <form method="POST">
        <div class="row">
            <div class="col-md-6">
                <input type="text" name="name" class="form-control mb-2" placeholder="Your Name" required>

            </div>
            <div class="col-md-6">
                <input type="email" name="email" class="form-control mb-2" placeholder="Your Email" required>
            </div>
        </div>
        <textarea name="comment" placeholder="Your Comment" required></textarea>
        <button type="submit" class="btn btn-primary"> Post Comment
        </button>
    </form>
    </div>
    </div>
    </main>
    </article>



    </form>
    <!-- Comments List -->
    <?php foreach ($comments as $comment): ?>
        <div class="border p-3 mb-2">
            <strong><?php echo $comment['name']; ?></strong>
            <small class="text-muted"> - <?php echo $comment['created_at']; ?>
            </small>
            <p class="mb-0"><?php echo $comment['comment']; ?></p>
        </div>
    <?php endforeach; ?>
    </div> <!-- mt-5 -->
    </div> <!-- col-md-8 -->
</body>

</html>
<?php include 'includes/footer.php'; ?>