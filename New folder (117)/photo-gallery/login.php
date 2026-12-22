<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login    = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        log_in((int) $user['id']);
        redirect('dashboard.php');
    }
    // Same message whether the username or the password was wrong,
    // so nobody can use this form to discover which usernames exist.
    $error = 'Wrong username/email or password.';
    usleep(500000); // small delay slows down password-guessing scripts
}

page_header('Log in');
?>
<div class="card narrow">
    <h1>Log in</h1>
    <?php if ($error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Username or email
            <input name="login" value="<?= e($login) ?>" required autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="button">Log in</button>
    </form>
    <p class="muted">No account yet? <a href="register.php">Register</a></p>
</div>
<?php
page_footer();
