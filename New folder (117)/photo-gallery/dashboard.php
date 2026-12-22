<?php
/* The logged-in user's dashboard: My photos, Upload, Profile & settings. */
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$tab = $_GET['tab'] ?? 'photos';
if (!in_array($tab, ['photos', 'upload', 'profile'], true)) {
    $tab = 'photos';
}

$stmt = db()->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(size), 0) AS bytes, COALESCE(SUM(is_public), 0) AS pub
                         FROM photos WHERE user_id = ?');
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();

page_header('Dashboard');
?>
<div class="dashboard">
    <aside class="sidebar card">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['display_name'], 0, 1))) ?></div>
        <h2><?= e($user['display_name']) ?></h2>
        <p class="muted">@<?= e($user['username']) ?></p>
        <?php if ($user['bio'] !== ''): ?>
            <p class="bio"><?= nl2br(e($user['bio'])) ?></p>
        <?php endif; ?>
        <ul class="stats">
            <li><strong><?= (int) $stats['n'] ?></strong> photos</li>
            <li><strong><?= (int) $stats['pub'] ?></strong> public</li>
            <li><strong><?= e(human_size((int) $stats['bytes'])) ?></strong> used</li>
        </ul>
        <nav class="tabs">
            <a href="?tab=photos"  class="<?= $tab === 'photos'  ? 'active' : '' ?>">My photos</a>
            <a href="?tab=upload"  class="<?= $tab === 'upload'  ? 'active' : '' ?>">Upload photos</a>
            <a href="?tab=profile" class="<?= $tab === 'profile' ? 'active' : '' ?>">Profile &amp; settings</a>
        </nav>
    </aside>

    <section class="panel">
    <?php if ($tab === 'photos'): ?>
        <?php
        $stmt = db()->prepare('SELECT * FROM photos WHERE user_id = ? ORDER BY created_at DESC, id DESC');
        $stmt->execute([$user['id']]);
        $photos = $stmt->fetchAll();
        ?>
        <h1>My photos</h1>
        <?php if (!$photos): ?>
            <div class="empty">You haven't uploaded anything yet. <a href="?tab=upload">Upload a photo</a>.</div>
        <?php else: ?>
            <div class="grid manage">
                <?php foreach ($photos as $p): $pid = (int) $p['id']; ?>
                    <div class="tile card">
                        <a href="view.php?id=<?= $pid ?>">
                            <img src="image.php?id=<?= $pid ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                        </a>
                        <div class="tile-body">
                            <div class="tile-title">
                                <strong title="<?= e($p['title']) ?>"><?= e($p['title']) ?></strong>
                                <span class="badge <?= $p['is_public'] ? 'public' : 'private' ?>">
                                    <?= $p['is_public'] ? 'Public' : 'Private' ?>
                                </span>
                            </div>
                            <p class="muted small"><?= e(date('M j, Y', strtotime($p['created_at']))) ?>
                                · <?= e(human_size((int) $p['size'])) ?></p>

                            <details>
                                <summary>Rename</summary>
                                <form method="post" action="actions.php" class="row">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="rename">
                                    <input type="hidden" name="id" value="<?= $pid ?>">
                                    <input name="title" value="<?= e($p['title']) ?>" maxlength="100" required>
                                    <button class="button small" type="submit">Save</button>
                                </form>
                            </details>

                            <div class="tile-actions">
                                <a class="button small secondary" href="view.php?id=<?= $pid ?>">Open</a>
                                <a class="button small secondary" href="image.php?id=<?= $pid ?>&amp;download=1">Download</a>
                                <form method="post" action="actions.php" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $pid ?>">
                                    <button class="button small secondary" type="submit">
                                        Make <?= $p['is_public'] ? 'private' : 'public' ?>
                                    </button>
                                </form>
                                <form method="post" action="actions.php" class="inline"
                                      onsubmit="return confirm('Delete this photo for good?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $pid ?>">
                                    <button class="button small danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'upload'): ?>
        <h1>Upload photos</h1>
        <div class="card">
            <form method="post" action="actions.php" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">
                <label>Choose photos
                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>
                </label>
                <p class="hint">JPG, PNG, GIF or WebP · up to <?= e(human_size(max_upload_bytes())) ?> each.
                    You can pick several at once.</p>
                <label>Title <span class="hint">(optional — if empty, the file name is used)</span>
                    <input name="title" maxlength="100">
                </label>
                <label class="check">
                    <input type="checkbox" name="is_public" value="1" checked>
                    Show in the public gallery
                </label>
                <button type="submit" class="button">Upload</button>
            </form>
        </div>

    <?php else: ?>
        <h1>Profile &amp; settings</h1>

        <div class="card">
            <h2>Profile</h2>
            <form method="post" action="actions.php" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <label>Display name
                    <input name="display_name" value="<?= e($user['display_name']) ?>" maxlength="60" required>
                </label>
                <label>Email
                    <input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="190" required>
                </label>
                <label>About you
                    <textarea name="bio" rows="3" maxlength="500"><?= e($user['bio']) ?></textarea>
                </label>
                <button type="submit" class="button">Save profile</button>
            </form>
        </div>

        <div class="card">
            <h2>Change password</h2>
            <form method="post" action="actions.php" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <label>Current password
                    <input type="password" name="current" required autocomplete="current-password">
                </label>
                <label>New password <span class="hint">(at least 8 characters)</span>
                    <input type="password" name="new" required minlength="8" autocomplete="new-password">
                </label>
                <label>New password again
                    <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
                </label>
                <button type="submit" class="button">Change password</button>
            </form>
        </div>

        <div class="card danger-zone">
            <h2>Delete account</h2>
            <p class="muted">Removes your account and all your photos. This can't be undone.</p>
            <form method="post" action="actions.php" class="stack"
                  onsubmit="return confirm('Really delete your account and every photo?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_account">
                <label>Type your password to confirm
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                <button type="submit" class="button danger">Delete my account</button>
            </form>
        </div>
    <?php endif; ?>
    </section>
</div>
<?php
page_footer();
