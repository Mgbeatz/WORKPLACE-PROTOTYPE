<?php
/*
 * Run this ONCE by visiting yoursite.com/install.php after uploading.
 * It creates the two database tables. Delete this file afterwards.
 */
require __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';

if ($isSqlite) {
    // Only used for local testing.
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        display_name TEXT NOT NULL,
        bio TEXT NOT NULL DEFAULT \'\',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS photos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        title TEXT NOT NULL,
        filename TEXT NOT NULL UNIQUE,
        mime TEXT NOT NULL,
        size INTEGER NOT NULL,
        width INTEGER NOT NULL,
        height INTEGER NOT NULL,
        is_public INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
} else {
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(30) NOT NULL UNIQUE,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        display_name VARCHAR(60) NOT NULL,
        bio VARCHAR(500) NOT NULL DEFAULT \'\',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $pdo->exec('CREATE TABLE IF NOT EXISTS photos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        title VARCHAR(100) NOT NULL,
        filename VARCHAR(64) NOT NULL UNIQUE,
        mime VARCHAR(20) NOT NULL,
        size INT UNSIGNED NOT NULL,
        width INT UNSIGNED NOT NULL,
        height INT UNSIGNED NOT NULL,
        is_public TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (is_public, created_at),
        CONSTRAINT fk_photos_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

$uploadsOk = is_dir(UPLOAD_DIR) && is_writable(UPLOAD_DIR);

page_header('Install');
?>
<div class="card narrow">
    <h1>Setup complete</h1>
    <p>The <code>users</code> and <code>photos</code> tables are ready.
       You can see them in phpMyAdmin under your database.</p>
    <?php if ($uploadsOk): ?>
        <p class="ok">The uploads folder is writable.</p>
    <?php else: ?>
        <p class="error">The <code>uploads</code> folder is missing or not writable.
           In cPanel File Manager, create it next to index.php and set its permissions to 755.</p>
    <?php endif; ?>
    <p><strong>Now delete <code>install.php</code> from your server</strong>, then
       <a href="register.php">create your first account</a>.</p>
</div>
<?php
page_footer();
