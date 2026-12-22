<?php
/*
 * Handles every form on the dashboard. Each form sends an "action" field:
 * upload, rename, toggle, delete, profile, password, delete_account.
 * After doing the work we redirect back to the dashboard with a message.
 */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

// If the upload is bigger than the server's post_max_size, PHP throws the
// whole form away and $_POST arrives empty. Explain that instead of failing.
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('error', 'That upload was too large for the server. Try fewer or smaller photos (max '
        . human_size(max_upload_bytes()) . ' each).');
    redirect('dashboard.php?tab=upload');
}

csrf_check();
$user = require_login();
$userId = (int) $user['id'];
$action = (string) ($_POST['action'] ?? '');

/** Load one of the current user's photos, or stop if it isn't theirs. */
function own_photo(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM photos WHERE id = ? AND user_id = ?');
    $stmt->execute([(int) ($_POST['id'] ?? 0), $userId]);
    $photo = $stmt->fetch();
    if (!$photo) {
        flash('error', 'Photo not found.');
        redirect('dashboard.php');
    }
    return $photo;
}

function clean_title(string $title): string
{
    $title = trim(preg_replace('/\s+/u', ' ', $title));
    return mb_substr($title, 0, 100);
}

switch ($action) {

    case 'upload':
        $files = $_FILES['photos'] ?? null;
        if (!$files || !is_array($files['name'])) {
            flash('error', 'Choose at least one photo.');
            redirect('dashboard.php?tab=upload');
        }

        if (!is_dir(UPLOAD_DIR) || !is_writable(UPLOAD_DIR)) {
            flash('error', 'The uploads folder is missing or not writable. See the setup guide.');
            redirect('dashboard.php?tab=upload');
        }

        $maxBytes = max_upload_bytes();
        $titleInput = clean_title((string) ($_POST['title'] ?? ''));
        $isPublic = !empty($_POST['is_public']) ? 1 : 0;
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $saved = 0;
        $count = count($files['name']);

        for ($i = 0; $i < $count; $i++) {
            $original = (string) $files['name'][$i];
            $label = $original !== '' ? $original : 'File ' . ($i + 1);

            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($files['error'][$i] === UPLOAD_ERR_INI_SIZE || $files['error'][$i] === UPLOAD_ERR_FORM_SIZE
                || $files['size'][$i] > $maxBytes) {
                flash('error', "$label is too large (max " . human_size($maxBytes) . ').');
                continue;
            }
            if ($files['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($files['tmp_name'][$i])) {
                flash('error', "$label could not be uploaded (error code {$files['error'][$i]}).");
                continue;
            }

            // Check what the file really is from its contents, not its name.
            $tmp = $files['tmp_name'][$i];
            $mime = $finfo->file($tmp);
            $info = @getimagesize($tmp);
            if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || !$info) {
                flash('error', "$label isn't a JPG, PNG, GIF or WebP image.");
                continue;
            }

            // Random file name: users can't choose names, guess other files, or overwrite anything.
            $filename = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
            if (!move_uploaded_file($tmp, UPLOAD_DIR . '/' . $filename)) {
                flash('error', "$label could not be saved on the server.");
                continue;
            }

            if ($titleInput !== '') {
                $title = $count > 1 ? $titleInput . ' ' . ($saved + 1) : $titleInput;
            } else {
                $title = clean_title(pathinfo($original, PATHINFO_FILENAME)) ?: 'Untitled';
            }

            $stmt = db()->prepare(
                'INSERT INTO photos (user_id, title, filename, mime, size, width, height, is_public)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $title, $filename, $mime, (int) $files['size'][$i],
                            (int) $info[0], (int) $info[1], $isPublic]);
            $saved++;
        }

        if ($saved > 0) {
            flash('success', $saved === 1 ? 'Photo uploaded.' : "$saved photos uploaded.");
            redirect('dashboard.php?tab=photos');
        }
        redirect('dashboard.php?tab=upload');

    case 'rename':
        $photo = own_photo($userId);
        $title = clean_title((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            flash('error', 'The title can\'t be empty.');
        } else {
            db()->prepare('UPDATE photos SET title = ? WHERE id = ?')->execute([$title, $photo['id']]);
            flash('success', 'Photo renamed.');
        }
        redirect('dashboard.php');

    case 'toggle':
        $photo = own_photo($userId);
        $new = $photo['is_public'] ? 0 : 1;
        db()->prepare('UPDATE photos SET is_public = ? WHERE id = ?')->execute([$new, $photo['id']]);
        flash('success', $new ? 'Photo is now public.' : 'Photo is now private.');
        redirect('dashboard.php');

    case 'delete':
        $photo = own_photo($userId);
        db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$photo['id']]);
        delete_photo_file($photo['filename']);
        flash('success', 'Photo deleted.');
        redirect('dashboard.php');

    case 'profile':
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));

        if ($displayName === '' || mb_strlen($displayName) > 60) {
            flash('error', 'Display name must be 1–60 characters.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            flash('error', 'Enter a valid email address.');
        } else {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                flash('error', 'Another account already uses that email.');
            } else {
                db()->prepare('UPDATE users SET display_name = ?, email = ?, bio = ? WHERE id = ?')
                    ->execute([$displayName, $email, mb_substr($bio, 0, 500), $userId]);
                flash('success', 'Profile saved.');
            }
        }
        redirect('dashboard.php?tab=profile');

    case 'password':
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');

        if (!password_verify($current, $user['password_hash'])) {
            flash('error', 'Your current password is wrong.');
        } elseif (strlen($new) < 8) {
            flash('error', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            flash('error', 'The new passwords don\'t match.');
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
        }
        redirect('dashboard.php?tab=profile');

    case 'delete_account':
        if (!password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
            flash('error', 'Wrong password — account not deleted.');
            redirect('dashboard.php?tab=profile');
        }
        $stmt = db()->prepare('SELECT filename FROM photos WHERE user_id = ?');
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            delete_photo_file($row['filename']);
        }
        db()->prepare('DELETE FROM photos WHERE user_id = ?')->execute([$userId]);
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        $_SESSION = [];
        session_regenerate_id(true);
        flash('info', 'Your account and photos were deleted.');
        redirect('index.php');

    default:
        redirect('dashboard.php');
}
