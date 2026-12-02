<?php
// ============================================================
// delete.php — permanently delete a blog post
//
// Only accepts POST requests (from the delete modal on
// index.php, or the delete button on view.php). The CSRF
// token is checked, the id must be a real number, and the
// user is sent back to index.php with a flash message.
// ============================================================
require __DIR__ . '/includes/config.php';

// Only a form may call this page — not a direct visit.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// CSRF check: the form must carry this session's token.
if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Your session expired. Please try again.');
    redirect('index.php');
}

// The id must be a real number — anything else is rejected.
$id = $_POST['id'] ?? '';
if (!ctype_digit((string) $id)) {
    setFlash('danger', 'Post not found.');
    redirect('index.php');
}
$id = (int) $id;

try {
    $stmt = getDb()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        setFlash('danger', 'Post not found.');
    } else {
        setFlash('success', 'Post deleted successfully.');
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
