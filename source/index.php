<?php
// ============================================================
// index.php — Simple Blog: list, search, filter + stats
//
// This page reads the posts from MySQL and prints them as
// cards. Writing, editing and deleting happen through the
// forms in the modals below (add.php, edit.php, delete.php);
// a full post is read on view.php.
//
// Filters come from the address bar (?q=..., ?category=Life,
// ?sort=oldest) so a search can be bookmarked or shared.
// ============================================================
require __DIR__ . '/includes/config.php';

// ---------- Read the filters (GET) ----------
$search   = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$sort     = trim($_GET['sort'] ?? 'newest');

// Ignore a category / sort that is not a real value.
if ($category !== '' && !in_array($category, validCategories(), true)) {
    $category = '';
}
if (!in_array($sort, ['newest', 'oldest', 'title'], true)) {
    $sort = 'newest';
}

// ---------- Stats (always about ALL posts) ----------
try {
    $db = getDb();
    $totalPosts = (int) $db->query('SELECT COUNT(*) FROM posts')->fetchColumn();
    $categoryCount = (int) $db->query('SELECT COUNT(DISTINCT category) FROM posts')->fetchColumn();
    $latestPost = $db->query(
        'SELECT title, created_at FROM posts ORDER BY created_at DESC, id DESC LIMIT 1'
    )->fetch();
    // Total words: read every body and count in PHP (a blog has
    // few posts, so this is simple and exact).
    $totalWords = 0;
    $allBodies = $db->query('SELECT body FROM posts')->fetchAll();
    foreach ($allBodies as $row) {
        $totalWords += wordCount($row['body']);
    }
} catch (PDOException $e) {
    error_log('Simple Blog stats DB error: ' . $e->getMessage());
    // The page still loads — the list below shows the same
    // friendly message instead of crashing.
    $totalPosts = 0;
    $categoryCount = 0;
    $latestPost = false;
    $totalWords = 0;
    $dbError = true;
}

// ---------- Post list (with filters) ----------
// LIKE wildcards in the search box are escaped, so typing
// "%" searches for a real "%" instead of matching everything.
$posts = [];
if (empty($dbError)) {
    $sql    = 'SELECT id, title, author, category, body, created_at, updated_at
               FROM posts WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $sql .= ' AND (title LIKE ? OR body LIKE ? OR author LIKE ?)';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
    }
    if ($category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }

    // Sort: newest first, oldest first, or title A–Z.
    if ($sort === 'oldest') {
        $sql .= ' ORDER BY created_at ASC, id ASC';
    } elseif ($sort === 'title') {
        $sql .= ' ORDER BY title ASC';
    } else {
        $sql .= ' ORDER BY created_at DESC, id DESC';
    }

    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $posts = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Simple Blog list DB error: ' . $e->getMessage());
        $dbError = true;
    }
}

// ---------- Flash message + failed-form state ----------
$flash = getFlash();
$form  = getFormState(); // ['mode' => 'add'|'edit', 'errors' => [...], 'old' => [...], 'id' => ...]
$hasFilters = ($search !== '' || $category !== '' || $sort !== 'newest');

// ---------- Edit from the "Read" page? ----------
// view.php links "Edit" to index.php?edit=<id>. If the id is
// real, the modal opens pre-filled in edit mode.
if ($form === null && isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if (empty($dbError)) {
        try {
            $stmt = getDb()->prepare('SELECT id, title, author, category, body FROM posts WHERE id = ?');
            $stmt->execute([$editId]);
            $editPost = $stmt->fetch();
            if ($editPost) {
                $form = ['mode' => 'edit', 'errors' => [], 'old' => $editPost, 'id' => $editId];
            } else {
                setFlash('danger', 'Post not found.');
                $flash = getFlash();
            }
        } catch (PDOException $e) {
            error_log('Simple Blog edit-load DB error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Simple Blog — Write posts, read them, share them</title>
<meta name="description" content="Simple Blog app: write, read, edit and delete blog posts, with categories and search. Built with HTML, CSS, Bootstrap, PHP and MySQL.">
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

<!-- ================= Hero ================= -->
<header class="hero">
  <div class="container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <h1 class="hero-title">My Blog</h1>
      <p class="hero-sub">Notes, lessons and stories from a BSCS student — all stored in a MySQL database.</p>
    </div>
    <button type="button" class="btn btn-light btn-add" data-bs-toggle="modal" data-bs-target="#postModal" data-mode="add">
      <span class="plus">&#9998;</span> Write a Post
    </button>
  </div>
</header>

<main class="container pb-5">

  <!-- Flash message (after an add / edit / delete) -->
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mt-4" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- ================= Stats ================= -->
  <section class="row g-3 stats-row" aria-label="Overview">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Posts</div>
        <div class="stat-value"><?= $totalPosts ?></div>
        <div class="stat-note">published on the blog</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Categories</div>
        <div class="stat-value"><?= $categoryCount ?></div>
        <div class="stat-note">of 5 in use</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Words</div>
        <div class="stat-value"><?= number_format($totalWords) ?></div>
        <div class="stat-note">written across all posts</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Latest Post</div>
        <div class="stat-value stat-value-sm"><?= $latestPost ? e($latestPost['title']) : '&mdash;' ?></div>
        <div class="stat-note"><?= $latestPost ? date('d M Y', strtotime($latestPost['created_at'])) : 'no posts yet' ?></div>
      </div>
    </div>
  </section>

  <!-- ================= Posts card ================= -->
  <section class="card records-card">
    <div class="card-body">

      <!-- Search + filters -->
      <form method="get" action="index.php" class="row g-2 align-items-end toolbar">
        <div class="col-12 col-md-4">
          <label for="q" class="form-label">Search</label>
          <input type="search" class="form-control" id="q" name="q" placeholder="Search titles, content or authors&hellip;"
                 value="<?= e($search) ?>">
        </div>
        <div class="col-6 col-md-3">
          <label for="category" class="form-label">Category</label>
          <select class="form-select" id="category" name="category">
            <option value="">All categories</option>
            <?php foreach (validCategories() as $c): ?>
              <option value="<?= $c ?>" <?= $category === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label for="sort" class="form-label">Sort by</label>
          <select class="form-select" id="sort" name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
            <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title A–Z</option>
          </select>
        </div>
        <div class="col-12 col-md-3 d-flex align-items-end gap-2">
          <button type="submit" class="btn btn-primary flex-fill">Search</button>
          <?php if ($hasFilters): ?>
            <a href="index.php" class="btn btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </div>
      </form>

      <!-- Post cards -->
      <?php if (!empty($dbError)): ?>
        <div class="empty-state">
          <p class="empty-title">Could not connect to the database</p>
          <p class="empty-text">Check that MySQL is running and that <code>database/schema.sql</code> has been imported, then refresh the page.</p>
        </div>
      <?php elseif (count($posts) === 0): ?>
        <div class="empty-state">
          <p class="empty-title">No posts found</p>
          <?php if ($hasFilters): ?>
            <p class="empty-text">Nothing matches your search. <a href="index.php">Clear the filters</a> to see all posts.</p>
          <?php else: ?>
            <p class="empty-text">The blog is empty. Click <strong>Write a Post</strong> to publish the first one.</p>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($posts as $post): ?>
            <div class="col-12 col-md-6">
              <article class="post-card h-100">
                <span class="badge <?= categoryBadgeClass($post['category']) ?>"><?= e($post['category']) ?></span>
                <h2 class="post-title">
                  <a href="view.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a>
                </h2>
                <p class="post-excerpt"><?= e(excerpt($post['body'])) ?></p>
                <p class="post-meta">
                  By <strong><?= e($post['author']) ?></strong>
                  &middot; <?= date('d M Y', strtotime($post['created_at'])) ?>
                  &middot; <?= wordCount($post['body']) ?> words
                  &middot; <?= readingTime($post['body']) ?> min read
                </p>
                <div class="post-actions">
                  <a href="view.php?id=<?= (int) $post['id'] ?>" class="btn btn-sm btn-primary">Read Post &rarr;</a>
                  <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                          data-bs-toggle="modal" data-bs-target="#postModal" data-mode="edit"
                          data-id="<?= (int) $post['id'] ?>"
                          data-title="<?= e($post['title']) ?>"
                          data-author="<?= e($post['author']) ?>"
                          data-category="<?= e($post['category']) ?>"
                          data-body="<?= e($post['body']) ?>">Edit</button>
                  <button type="button" class="btn btn-sm btn-outline-danger btn-delete"
                          data-bs-toggle="modal" data-bs-target="#deleteModal"
                          data-id="<?= (int) $post['id'] ?>"
                          data-title="<?= e($post['title']) ?>">Delete</button>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <p class="records-count">
        Showing <?= count($posts) ?> of <?= $totalPosts ?> post<?= $totalPosts === 1 ? '' : 's' ?>
        <?php if ($hasFilters): ?>matching your search<?php endif; ?>
      </p>

    </div>
  </section>

  <footer class="page-footer">
    Built with HTML &middot; CSS &middot; Bootstrap &middot; PHP &middot; MySQL &mdash; Project #16 in the GitHub portfolio.
    Posts are stored in the <code>simple_blog</code> database.
  </footer>
</main>

<!-- ================= Add / Edit modal ================= -->
<?php
// If a save failed validation, the modal re-opens with the
// errors highlighted and the typed values still in place.
$formMode   = $form['mode'] ?? 'add';
$formErrors = $form['errors'] ?? [];
$formOld    = $form['old'] ?? [];
$formId     = $form['id'] ?? null;
$isEditForm = ($formMode === 'edit');
?>
<div class="modal fade" id="postModal" tabindex="-1" aria-labelledby="postModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="postForm" method="post" action="<?= $isEditForm ? 'edit.php' : 'add.php' ?>" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="postModalLabel"><?= $isEditForm ? 'Edit Post' : 'Write a Post' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if (!empty($formErrors['general'])): ?>
            <div class="alert alert-danger"><?= e($formErrors['general']) ?></div>
          <?php endif; ?>

          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="fieldId" value="<?= $formId !== null ? (int) $formId : '' ?>">

          <div class="mb-3">
            <label for="fieldTitle" class="form-label">Title *</label>
            <input type="text" class="form-control <?= isset($formErrors['title']) ? 'is-invalid' : '' ?>"
                   id="fieldTitle" name="title" placeholder="e.g. How I Built My First Portfolio Website" maxlength="120"
                   value="<?= e($formOld['title'] ?? '') ?>" required>
            <?php if (isset($formErrors['title'])): ?><div class="invalid-feedback"><?= e($formErrors['title']) ?></div><?php endif; ?>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="fieldAuthor" class="form-label">Author *</label>
              <input type="text" class="form-control <?= isset($formErrors['author']) ? 'is-invalid' : '' ?>"
                     id="fieldAuthor" name="author" placeholder="e.g. Mirza Zubair" maxlength="50"
                     value="<?= e($formOld['author'] ?? 'Mirza Zubair') ?>" required>
              <?php if (isset($formErrors['author'])): ?><div class="invalid-feedback"><?= e($formErrors['author']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6 mb-3">
              <label for="fieldCategory" class="form-label">Category *</label>
              <select class="form-select <?= isset($formErrors['category']) ? 'is-invalid' : '' ?>"
                      id="fieldCategory" name="category" required>
                <option value="">Select category</option>
                <?php foreach (validCategories() as $c): ?>
                  <option value="<?= $c ?>" <?= ($formOld['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($formErrors['category'])): ?><div class="invalid-feedback"><?= e($formErrors['category']) ?></div><?php endif; ?>
            </div>
          </div>

          <div class="mb-1">
            <label for="fieldBody" class="form-label">Post Content *</label>
            <textarea class="form-control <?= isset($formErrors['body']) ? 'is-invalid' : '' ?>"
                      id="fieldBody" name="body" rows="8" maxlength="10000"
                      placeholder="Write your post here. Use a blank line between paragraphs."><?= e($formOld['body'] ?? '') ?></textarea>
            <?php if (isset($formErrors['body'])): ?><div class="invalid-feedback"><?= e($formErrors['body']) ?></div><?php endif; ?>
          </div>
          <p class="char-count"><span id="bodyCharCount">0</span> / 10,000 characters &middot; <span id="bodyWordCount">0</span> words</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="postSubmitBtn"><?= $isEditForm ? 'Save Changes' : 'Publish Post' ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= Delete confirm modal ================= -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <form method="post" action="delete.php">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteModalLabel">Delete post?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="deleteId" value="">
          <p class="mb-0">This will permanently delete <strong id="deleteTitle"></strong> from your blog. This cannot be undone.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if ($form): ?>
  <!-- A save failed validation (or Edit was opened from view.php):
       re-open the same modal on load. -->
  <script>window.FORM_STATE = <?= json_encode(['mode' => $formMode, 'id' => $formId]) ?>;</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
