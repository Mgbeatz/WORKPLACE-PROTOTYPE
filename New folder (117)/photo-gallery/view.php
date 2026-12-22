<?php
/* One photo, full size. Private photos are only visible to their owner. */
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, u.display_name, u.username
       FROM photos p JOIN users u ON u.id = p.user_id
      WHERE p.id = ?'
);
$stmt->execute([$id]);
$photo = $stmt->fetch();

$user = current_user();
$isOwner = $photo && $user && (int) $photo['user_id'] === (int) $user['id'];

if (!$photo || (!$photo['is_public'] && !$isOwner)) {
    http_response_code(404);
    page_header('Not found');
    echo '<div class="empty">That photo doesn\'t exist or is private.</div>';
    page_footer();
    exit;
}

page_header($photo['title']);
?>
<article class="viewer">
    <a href="image.php?id=<?= (int) $photo['id'] ?>" target="_blank" rel="noopener">
        <img src="image.php?id=<?= (int) $photo['id'] ?>" alt="<?= e($photo['title']) ?>">
    </a>
    <div class="viewer-info">
        <h1><?= e($photo['title']) ?></h1>
        <p class="muted">
            By <?= e($photo['display_name']) ?> (@<?= e($photo['username']) ?>)
            · <?= e(date('M j, Y', strtotime($photo['created_at']))) ?>
            · <?= (int) $photo['width'] ?>×<?= (int) $photo['height'] ?>
            · <?= e(human_size((int) $photo['size'])) ?>
            · <?= $photo['is_public'] ? 'Public' : 'Private' ?>
        </p>
        <div class="actions">
            <a class="button" href="image.php?id=<?= (int) $photo['id'] ?>&amp;download=1">Download</a>
            <?php if ($isOwner): ?>
                <a class="button secondary" href="dashboard.php">Manage in dashboard</a>
            <?php endif; ?>
            <a class="button secondary" href="index.php">Back to gallery</a>
        </div>
    </div>
</article>
<?php
page_footer();
