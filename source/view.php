<?php
// ============================================================
// view.php — read ONE blog post, in full
//
// ?id=<number> loads the post from MySQL. The body is printed
// paragraph by paragraph (nl2br) and escaped, so a post can
// never inject HTML. Below the post, up to 3 related posts
// from the same category are shown. Edit links back to
// index.php?edit=<id>, which opens the edit modal there.
// ============================================================
require __DIR__ . '/includes/config.php';

$id = $_GET['id'] ?? '';
if (!ctype_digit((string) $id)) {
    $post = false;
    $notFound = true;
} else {
    $id = (int) $id;
    try {
        $stmt = getDb()->prepare(
            'SELECT id, title, author, category, body, created_at, updated_at
               FROM posts WHERE id = ?'
        );
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        $notFound = ($post === false);
    } catch (PDOException $e) {
        error_log('Simple Blog view DB error: ' . $e->getMessage());
        $post = false;
        $notFound = true;
        $dbError = true;
    }
}

// Related posts: same category, newest first, not this post.
$related = [];
if ($post) {
    try {
        $stmt = getDb()->prepare(
            'SELECT id, title, created_at FROM posts
              WHERE category = ? AND id <> ?
              ORDER BY created_at DESC, id DESC LIMIT 3'
        );
        $stmt->execute([$post['category'], $post['id']]);
        $related = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Simple Blog related DB error: ' . $e->getMessage());
        $related = [];
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $post ? e($post['title']) . ' — Simple Blog' : 'Post not found — Simple Blog' ?></title>
<meta name="description" content="<?= $post ? e(excerpt($post['body'], 150)) : 'This blog post could not be found.' ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Merriweather:wght@700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ================= Top bar ================= -->
<nav class="navbar navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">
      <span class="brand-mark">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      </span>
      Simple Blog
    </a>
    <span class="navbar-text d-none d-sm-block">PHP &middot; MySQL &middot; Project #16</span>
  </div>
</nav>

<main class="container pb-5">

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mt-4" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <p class="mt-4 mb-3"><a href="index.php" class="back-link">&larr; Back to all posts</a></p>

  <?php if (!empty($dbError)): ?>
    <div class="empty-state">
      <p class="empty-title">Could not connect to the database</p>
      <p class="empty-text">Check that MySQL is running and that <code>database/schema.sql</code> has been imported, then refresh the page.</p>
    </div>
  <?php elseif ($notFound): ?>
    <div class="empty-state">
      <p class="empty-title">Post not found</p>
      <p class="empty-text">This post may have been deleted. <a href="index.php">See all posts</a> instead.</p>
    </div>
  <?php else: ?>
    <!-- ================= The post ================= -->
    <article class="card post-full">
      <div class="card-body">
        <span class="badge <?= categoryBadgeClass($post['category']) ?>"><?= e($post['category']) ?></span>
        <h1 class="post-full-title"><?= e($post['title']) ?></h1>
        <p class="post-meta">
          By <strong><?= e($post['author']) ?></strong>
          &middot; <?= date('d M Y', strtotime($post['created_at'])) ?>
          &middot; <?= wordCount($post['body']) ?> words
          &middot; <?= readingTime($post['body']) ?> min read
          <?php if ($post['updated_at'] !== $post['created_at']): ?>
            &middot; updated <?= date('d M Y', strtotime($post['updated_at'])) ?>
          <?php endif; ?>
        </p>
        <hr>
        <div class="post-body"><?= nl2br(e($post['body'])) ?></div>
        <hr>
        <div class="post-actions post-full-actions">
          <a href="index.php?edit=<?= (int) $post['id'] ?>" class="btn btn-sm btn-outline-primary">Edit Post</a>
          <form method="post" action="delete.php" class="d-inline"
                onsubmit="return confirm('Delete this post? This cannot be undone.');">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger">Delete Post</button>
          </form>
          <a href="index.php" class="btn btn-sm btn-outline-secondary ms-auto">All Posts</a>
        </div>
      </div>
    </article>

    <!-- ================= Related posts ================= -->
    <?php if (count($related) > 0): ?>
      <section class="related">
        <h2 class="related-title">More in <?= e($post['category']) ?></h2>
        <div class="row g-3">
          <?php foreach ($related as $rel): ?>
            <div class="col-12 col-md-4">
              <a href="view.php?id=<?= (int) $rel['id'] ?>" class="related-card">
                <span class="related-card-title"><?= e($rel['title']) ?></span>
                <span class="related-card-date"><?= date('d M Y', strtotime($rel['created_at'])) ?></span>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <footer class="page-footer">
    Built with HTML &middot; CSS &middot; Bootstrap &middot; PHP &middot; MySQL &mdash; Project #16 in the GitHub portfolio.
    Posts are stored in the <code>simple_blog</code> database.
  </footer>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
