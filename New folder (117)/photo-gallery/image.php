<?php
/*
 * Sends a photo file to the browser.
 *   image.php?id=5              -> show the image
 *   image.php?id=5&download=1   -> download it
 * Private photos are only sent to their owner.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM photos WHERE id = ?');
$stmt->execute([$id]);
$photo = $stmt->fetch();

$user = current_user();
$isOwner = $photo && $user && (int) $photo['user_id'] === (int) $user['id'];

if (!$photo || (!$photo['is_public'] && !$isOwner)) {
    http_response_code(404);
    exit('Photo not found.');
}

$path = UPLOAD_DIR . '/' . basename($photo['filename']);
if (!is_file($path)) {
    http_response_code(404);
    exit('Photo file is missing.');
}

session_write_close(); // let other requests use the session while the file is sent

header('Content-Type: ' . $photo['mime']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: ' . ($photo['is_public'] ? 'public, max-age=86400' : 'private, no-store'));

if (!empty($_GET['download'])) {
    // Build a safe download name from the photo's title.
    $ext  = pathinfo($photo['filename'], PATHINFO_EXTENSION);
    $name = preg_replace('/[^A-Za-z0-9 _.-]+/', '', $photo['title']);
    $name = trim($name) !== '' ? trim($name) : 'photo-' . $photo['id'];
    header('Content-Disposition: attachment; filename="' . $name . '.' . $ext . '"');
}

readfile($path);
