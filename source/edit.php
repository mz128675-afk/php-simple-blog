<?php
// ============================================================
// edit.php — save CHANGES to an existing blog post
//
// Only accepts POST requests from the Edit Post form.
// Works like add.php, except it also needs the post's id
// and it runs an UPDATE instead of an INSERT. When editing,
// the post's own title is not flagged as a duplicate
// (see validatePost($data, $excludeId)).
// ============================================================
require __DIR__ . '/includes/config.php';

// Only the form may call this page — not a direct visit.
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

// Validate everything (excluding this post's own row from
// the duplicate title check).
[$errors, $clean] = validatePost($_POST, $id);

if (count($errors) > 0) {
    setFormState('edit', $errors, $_POST, $id);
    redirect('index.php');
}

try {
    $stmt = getDb()->prepare(
        'UPDATE posts
            SET title = ?, author = ?, category = ?, body = ?
          WHERE id = ?'
    );
    $stmt->execute([
        $clean['title'],
        $clean['author'],
        $clean['category'],
        $clean['body'],
        $id,
    ]);
    if ($stmt->rowCount() === 0) {
        // No row with that id (e.g. it was deleted meanwhile).
        setFlash('danger', 'Post not found.');
    } else {
        setFlash('success', 'Post updated successfully: ' . $clean['title']);
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
