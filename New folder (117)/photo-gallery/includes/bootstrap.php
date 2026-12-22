<?php
/*
 * Loaded by every page. Sets up settings, the login session, the database
 * connection and a few small helper functions.
 */

require_once __DIR__ . '/../config.php';

if (SHOW_ERRORS) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// ---------- Session (this is what keeps someone logged in) ----------
session_set_cookie_params([
    'httponly' => true,                          // JavaScript can't read the cookie
    'samesite' => 'Lax',                         // basic protection against other sites
    'secure'   => !empty($_SERVER['HTTPS']),     // only sent over HTTPS when you use it
]);
session_name('gallery_session');
session_start();

// ---------- Database ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = defined('DB_DSN')
            ? DB_DSN
            : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<h1>Can\'t connect to the database</h1>'
               . '<p>Check DB_NAME, DB_USER and DB_PASS in config.php, and that the user '
               . 'was added to the database in cPanel with all privileges.</p>';
            if (SHOW_ERRORS) {
                echo '<pre>' . e($ex->getMessage()) . '</pre>';
            }
            exit;
        }
    }
    return $pdo;
}

// ---------- Small helpers ----------

/** Escape text before printing it into HTML (stops script injection). */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** One-time message shown on the next page ("Photo deleted", etc.). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------- CSRF protection ----------
// Every form includes a secret token so other websites can't submit forms
// on behalf of a logged-in user.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your form expired. Go back, refresh the page and try again.');
    }
}

// ---------- Logged-in user ----------
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please log in first.');
        redirect('login.php');
    }
    return $user;
}

function log_in(int $userId): void
{
    session_regenerate_id(true);   // new session ID on login (prevents session fixation)
    $_SESSION['user_id'] = $userId;
}

// ---------- Uploads ----------

/** Turn "2M" style php.ini values into bytes. */
function ini_bytes(string $value): int
{
    $value = trim($value);
    $number = (int) $value;
    switch (strtolower(substr($value, -1))) {
        case 'g': $number *= 1024;
        // no break
        case 'm': $number *= 1024;
        // no break
        case 'k': $number *= 1024;
    }
    return $number;
}

/** The real upload limit: the smallest of our setting and the host's PHP limits. */
function max_upload_bytes(): int
{
    $limits = [MAX_UPLOAD_MB * 1024 * 1024];
    foreach (['upload_max_filesize', 'post_max_size'] as $key) {
        $bytes = ini_bytes((string) ini_get($key));
        if ($bytes > 0) {
            $limits[] = $bytes;
        }
    }
    return min($limits);
}

function human_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    return max(1, round($bytes / 1024)) . ' KB';
}

/** Allowed image types => file extension we save them with. */
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

/** Delete a photo's file from disk (database row is removed separately). */
function delete_photo_file(string $filename): void
{
    $path = UPLOAD_DIR . '/' . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

// ---------- Page layout ----------
function page_header(string $title): void
{
    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><?= e(SITE_NAME) ?></a>
    <nav>
        <a href="index.php">Public gallery</a>
        <?php if ($user): ?>
            <a href="dashboard.php">Dashboard</a>
            <form method="post" action="logout.php" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="link">Log out (<?= e($user['username']) ?>)</button>
            </form>
        <?php else: ?>
            <a href="login.php">Log in</a>
            <a href="register.php" class="button small">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?php
}

function page_footer(): void
{
    ?>
</main>
<footer class="footer">Made with plain PHP + MySQL · a learning project</footer>
</body>
</html>
    <?php
}
