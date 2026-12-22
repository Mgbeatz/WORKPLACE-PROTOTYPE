<?php
/*
 * SETTINGS — edit this file before uploading.
 *
 * Create the database and database user in cPanel:
 *   1. "Manage My Databases"  -> Create New Database (e.g. "gallery")
 *   2. "Database Users"       -> Add New User (e.g. "gallery") with a strong password
 *   3. "Add User To Database" -> pick both, click Add, tick ALL PRIVILEGES
 * cPanel adds your account prefix, so the full names become e.g. mgbeatzc_gallery.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'mgbeatzc_gallery');   // full database name, including the prefix
define('DB_USER', 'mgbeatzc_1');   // full database username, including the prefix
define('DB_PASS', 'Sydney@1994');

define('SITE_NAME', 'My Gallery');

// Largest photo you'll accept, in megabytes. Your host's PHP limit may be lower
// (cPanel > MultiPHP INI Editor > upload_max_filesize / post_max_size).
define('MAX_UPLOAD_MB', 10);

// Where photo files are stored. The uploads/.htaccess file blocks direct access,
// so every image is served through image.php, which checks who may see it.
define('UPLOAD_DIR', __DIR__ . '/uploads');

// Leave false on a real site. Set true only while debugging to see PHP errors.
define('SHOW_ERRORS', false);
