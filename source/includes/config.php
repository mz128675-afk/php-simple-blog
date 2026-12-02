<?php
// ============================================================
// config.php — database connection + shared helpers
// Plain PHP, no framework. Uses PDO with prepared statements,
// so user input can never break the SQL (SQL-injection safe).
//
// SECURITY NOTES:
// - Database credentials live ONLY here (XAMPP defaults for
//   local use). No other file has credentials.
// - Every form carries a CSRF token (one per session). The
//   add / edit / delete scripts reject requests without it.
// - Errors sent to the browser are generic — the real database
//   error is written to the server log only (error_log).
// - All values printed into the HTML go through e(), which
//   escapes them (no stored XSS from a post's title or body).
// ============================================================

// --- Database settings (XAMPP defaults) ---
// On XAMPP: host = localhost, database = simple_blog,
// username = root, password = empty.
define('DB_HOST', 'localhost');
define('DB_NAME', 'simple_blog');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- The 5 valid categories (used for validation + the form) ---
function validCategories() {
    return ['Web Development', 'Programming', 'Projects', 'Study Tips', 'Life'];
}

// Category badge colours (CSS classes in assets/css/style.css).
function categoryBadgeClass($category) {
    switch ($category) {
        case 'Web Development': return 'badge-web';
        case 'Programming':     return 'badge-programming';
        case 'Projects':        return 'badge-projects';
        case 'Study Tips':      return 'badge-study';
        default:                return 'badge-life';
    }
}

// --- Start the session (flash messages + CSRF token) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Connect to MySQL with PDO ---
function getDb() {
    static $pdo = null; // connect once, reuse the same connection
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors throw exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as arrays
        ]);
    }
    return $pdo;
}

// --- Escape a value before printing it into HTML ---
// Example: e($post['title'])
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// --- Redirect to another page and stop ---
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// --- Flash message: shown once on the next page load ---
// Example: setFlash('success', 'Post published successfully.');
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Returns the flash message (if any) and clears it, so it
// shows only once even if the page is refreshed.
function getFlash() {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// --- CSRF token: one random token per session ---
// Every form sends it as a hidden field; the action scripts
// check it with checkCsrfToken(). A form posted from another
// site will not have the token, so it is rejected.
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function checkCsrfToken($token) {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// --- Remember a failed form (errors + what was typed) ---
// The action script saves it, then redirects back to index.php,
// which re-opens the same modal with the errors highlighted
// and the typed values still in the fields.
function setFormState($mode, $errors, $old, $id = null) {
    $_SESSION['form'] = [
        'mode'   => $mode,   // 'add' or 'edit'
        'errors' => $errors, // ['field' => 'message']
        'old'    => $old,    // ['field' => 'typed value']
        'id'     => $id,
    ];
}

// Returns the saved form state (if any) and clears it.
function getFormState() {
    if (empty($_SESSION['form'])) {
        return null;
    }
    $form = $_SESSION['form'];
    unset($_SESSION['form']);
    return $form;
}

// ============================================================
// Blog helpers
// ============================================================

// --- How many words are in a post body? ---
function wordCount($body) {
    return str_word_count((string) $body);
}

// --- Reading time in minutes (about 200 words a minute) ---
// A very short post still shows "1 min read".
function readingTime($body) {
    return max(1, (int) ceil(wordCount($body) / 200));
}

// --- Short preview of a post body (for the cards) ---
// Cuts at a word boundary so no word is chopped in half.
function excerpt($body, $length = 200) {
    $body = trim((string) $body);
    if (mb_strlen($body) <= $length) {
        return $body;
    }
    $cut = mb_substr($body, 0, $length);
    $lastSpace = mb_strrpos($cut, ' ');
    if ($lastSpace !== false) {
        $cut = mb_substr($cut, 0, $lastSpace);
    }
    return $cut . '…';
}

// ============================================================
// Validation helpers (used by add.php and edit.php)
// ============================================================

// --- Validate all post fields. Returns [errors, clean]. ---
// $excludeId: when editing, the post's own id is excluded
// from the "title already exists" check (so keeping your own
// title is not flagged as a duplicate).
function validatePost($data, $excludeId = null) {
    $errors = [];

    $title    = trim($data['title'] ?? '');
    $author   = trim($data['author'] ?? '');
    $category = trim($data['category'] ?? '');
    $body     = trim($data['body'] ?? '');

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($title) < 5) {
        $errors['title'] = 'Title must be at least 5 characters.';
    } elseif (mb_strlen($title) > 120) {
        $errors['title'] = 'Title must be 120 characters or less.';
    }

    if ($author === '') {
        $errors['author'] = 'Author name is required.';
    } elseif (mb_strlen($author) < 3) {
        $errors['author'] = 'Author name must be at least 3 characters.';
    } elseif (mb_strlen($author) > 50) {
        $errors['author'] = 'Author name must be 50 characters or less.';
    }

    if ($category === '') {
        $errors['category'] = 'Please select a category.';
    } elseif (!in_array($category, validCategories(), true)) {
        $errors['category'] = 'Invalid category. Choose one of the 5 categories.';
    }

    if ($body === '') {
        $errors['body'] = 'Post content is required — a blog post needs something to say.';
    } elseif (mb_strlen($body) < 20) {
        $errors['body'] = 'Post content must be at least 20 characters.';
    } elseif (mb_strlen($body) > 10000) {
        $errors['body'] = 'Post content must be 10,000 characters or less.';
    }

    // --- "Title already exists" check (only if the title is valid) ---
    if (empty($errors['title'])) {
        try {
            $db = getDb();
            $sql = 'SELECT id FROM posts WHERE title = ?';
            $params = [$title];
            if ($excludeId !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $excludeId;
            }
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch()) {
                $errors['title'] = 'A post with this title already exists. Please use a different title.';
            }
        } catch (PDOException $e) {
            error_log('Simple Blog validation DB error: ' . $e->getMessage());
            $errors['general'] = 'Something went wrong. Please try again later.';
        }
    }

    // Clean values, ready to save.
    $clean = [
        'title'    => $title,
        'author'   => $author,
        'category' => $category,
        'body'     => $body,
    ];

    return [$errors, $clean];
}

// --- Log the real error, show the user something generic ---
function dbError(PDOException $e) {
    error_log('Simple Blog database error: ' . $e->getMessage());
    setFlash('danger', 'Something went wrong. Please try again later.');
    redirect('index.php');
}
