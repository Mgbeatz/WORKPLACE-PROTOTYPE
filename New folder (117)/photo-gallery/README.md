# My Gallery: a simple PHP photo gallery (learning project)

Members can register, log in, upload photos, and manage them from a dashboard
(rename, delete, download, public/private). Public photos show on the home page.

## Files

| File | What it does |
|---|---|
| `config.php` | Your settings: database name, user, password. **Edit this first.** |
| `install.php` | Creates the database tables. Run once, then delete it. |
| `index.php` | Public gallery (all public photos) |
| `register.php`, `login.php`, `logout.php` | Accounts |
| `dashboard.php` | Profile card + tabs: My photos, Upload, Profile & settings |
| `actions.php` | Handles every dashboard form (upload, rename, delete, …) |
| `view.php` | One photo, full size |
| `image.php` | Sends the actual image file, checking who may see it |
| `includes/bootstrap.php` | Shared code: database connection, login session, helpers, page layout |
| `assets/style.css` | All the styling |
| `uploads/` | Where photo files are saved (direct access blocked by `.htaccess`) |

## Setup on cPanel

1. **Create the database.** In cPanel → *Manage My Databases*, create a database, e.g. `gallery`
   (it becomes `mgbeatzc_gallery`).
2. **Create the database user.** In *Database Users* → *Add New User*, e.g. `gallery`
   (it becomes `mgbeatzc_gallery`). Use *Password Generator* and copy the password.
3. **Connect them.** In *Add User To Database*, pick that user and database, click **Add**,
   tick **ALL PRIVILEGES**, and save.
4. **Edit `config.php`** in VS Code: set `DB_NAME`, `DB_USER`, `DB_PASS` to the values above.
5. **Upload the files.** In cPanel → *File Manager*, open `public_html`. To keep the site in its
   own folder, create a `gallery` folder there. Upload the zip, then right-click → *Extract*.
   Make sure the hidden `.htaccess` files came along (*Settings* → *Show Hidden Files*).
6. **Install.** Visit `https://yourdomain.com/gallery/install.php`. It should say
   "Setup complete" and that the uploads folder is writable. **Then delete `install.php`.**
7. **Try it.** Go to `https://yourdomain.com/gallery/`, register, and upload a photo.

## If something goes wrong

- **"Can't connect to the database"**: the name, user or password in `config.php` doesn't match
  cPanel, or step 3 wasn't done.
- **Blank page or "500 error"**: set `SHOW_ERRORS` to `true` in `config.php` to see the
  message. Set it back to `false` afterwards.
- **Uploads fail for big photos**: your host's PHP limit is lower than 10 MB. In cPanel →
  *MultiPHP INI Editor*, raise `upload_max_filesize` and `post_max_size` (e.g. to 16M).
- **Uploads folder not writable**: in File Manager, set the `uploads` folder permissions to `755`.
- **Turn on HTTPS**: cPanel → *SSL/TLS Status* → *Run AutoSSL*, so passwords are encrypted.

## How it stays safe

- Passwords are stored with `password_hash()`. The real password is never saved.
- Every database query uses prepared statements, so SQL injection doesn't work.
- Every form has a hidden CSRF token, so other websites can't submit forms as you.
- Uploads are checked by their actual contents (JPG/PNG/GIF/WebP only), get random file names,
  and live in a folder the web server refuses to serve or run directly.
- Private photos are only sent by `image.php` to their owner.
- Everything users type is escaped with `e()` before it's shown on a page.

## Not included (ideas for learning next)

Password reset by email, email verification, login-attempt limits, thumbnails (images are
shown full size and scaled by the browser), albums, likes or comments, and admin moderation.
Add some of these before letting strangers use the site.
