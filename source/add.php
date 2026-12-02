<?php
// ============================================================
// add.php — publish a NEW blog post
//
// Only accepts POST requests from the Write a Post form.
// Validates every field (see validatePost() in
// includes/config.php). If anything is wrong, the form is
// shown again with the errors highlighted and the typed
// values still in place. If everything is fine, the post
// is inserted and the user is sent back to index.php.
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

// Validate everything. $clean holds the safe values to save.
[$errors, $clean] = validatePost($_POST);

if (count($errors) > 0) {
    setFormState('add', $errors, $_POST);
    redirect('index.php');
}

try {
    $stmt = getDb()->prepare(
        'INSERT INTO posts (title, author, category, body)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $clean['title'],
        $clean['author'],
        $clean['category'],
        $clean['body'],
    ]);
    setFlash('success', 'Post published successfully: ' . $clean['title']);
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
