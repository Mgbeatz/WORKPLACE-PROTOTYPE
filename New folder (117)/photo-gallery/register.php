<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3–30 characters: letters, numbers or _.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords don\'t match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp($row['username'], $username) === 0) {
                $errors[] = 'That username is taken.';
            }
            if (strcasecmp($row['email'], $email) === 0) {
                $errors[] = 'An account with that email already exists.';
            }
        }
    }

    if (!$errors) {
        // password_hash() scrambles the password one-way; we never store the real one.
        $stmt = db()->prepare(
            'INSERT INTO users (username, email, password_hash, display_name) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $username]);
        log_in((int) db()->lastInsertId());
        flash('success', 'Welcome! Your account is ready. Upload your first photo.');
        redirect('dashboard.php?tab=upload');
    }
}

page_header('Register');
?>
<div class="card narrow">
    <h1>Create an account</h1>
    <?php foreach ($errors as $error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endforeach; ?>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Username
            <input name="username" value="<?= e($username) ?>" required maxlength="30"
                   pattern="[A-Za-z0-9_]{3,30}" autocomplete="username">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email">
        </label>
        <label>Password <span class="hint">(at least 8 characters)</span>
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>
        <label>Password again
            <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
        </label>
        <button type="submit" class="button">Register</button>
    </form>
    <p class="muted">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php
page_footer();
