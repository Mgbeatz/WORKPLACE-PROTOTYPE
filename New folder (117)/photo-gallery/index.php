<?php
/* Public gallery: every photo marked "public", newest first. */
require __DIR__ . '/includes/bootstrap.php';

$perPage = 24;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$total = (int) db()->query('SELECT COUNT(*) FROM photos WHERE is_public = 1')->fetchColumn();
$stmt = db()->prepare(
    'SELECT p.id, p.title, p.created_at, u.display_name
       FROM photos p JOIN users u ON u.id = p.user_id
      WHERE p.is_public = 1
      ORDER BY p.created_at DESC, p.id DESC
      LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute();
$photos = $stmt->fetchAll();
$pages = max(1, (int) ceil($total / $perPage));

page_header('Public gallery');
?>
<section class="hero">
    <h1>Public gallery</h1>
    <p class="muted"><?= $total ?> photo<?= $total === 1 ? '' : 's' ?> shared by members.
        <?php if (!current_user()): ?>
            <a href="register.php">Register</a> to upload your own.
        <?php endif; ?>
    </p>
</section>

<?php if (!$photos): ?>
    <div class="empty">No public photos yet.</div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($photos as $p): ?>
            <a class="tile" href="view.php?id=<?= (int) $p['id'] ?>">
                <img src="image.php?id=<?= (int) $p['id'] ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                <span class="tile-caption">
                    <strong><?= e($p['title']) ?></strong>
                    <span>by <?= e($p['display_name']) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pager">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">&larr; Newer</a><?php endif; ?>
            <span>Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">Older &rarr;</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php
page_footer();
