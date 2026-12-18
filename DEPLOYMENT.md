# Deploy the GPLC LMS

This guide assumes one Linux server with SSH, Bash, PHP 8.4, MySQL 8 and HTTPS. It covers a VPS with Nginx and a managed Apache/LiteSpeed host such as Hostinger. Replace `lms.example.com`, the paths and the example account details with your own. Run commands as the deployment user, not root, unless marked `sudo`.

**Choose one path before starting:**

- **Move an existing LMS:** keep the original `APP_KEY`, database and `storage/app/` together. Git alone does not contain student records or uploaded files. Rehearse the restore on a private staging server. Pause writes on the old site before taking the final copy and keep it offline until cutover is complete.
- **Start empty:** use a new database, generate a new key and create the first administrator in step 4. Do not run the default seeder: it creates a test administrator and 100 sample students.

## 1. Prepare the host

1. Point the domain's DNS to the server when ready for cutover. Keep the site restricted to the deployment team until HTTPS and login are verified.
2. Select **64-bit PHP 8.4** for both CLI and web requests. The locked dependencies require it even though `composer.json` allows 8.3. Enable PDO MySQL, cURL, DOM/XML, Fileinfo, GD, Mbstring, OpenSSL and ZIP. Install Composer 2 and Git.
3. Create an empty MySQL database using `utf8mb4` and a dedicated user with privileges on that database only, including schema changes for migrations. Record the database host, port, full database name and username from the hosting panel.
4. For asset builds, use Node.js 22.12+ or 24 LTS with npm. If the host lacks Node, build on your computer or in CI and upload the complete `public/build/` directory from the same release.

## 2. Install the release

Use a private application directory owned by the deployment user. On shared hosting, substitute a directory under your home folder outside `public_html`. For a Git deployment, replace `REPOSITORY_URL` with the repository's clone address:

```bash
git clone --branch main REPOSITORY_URL /var/www/gplc-lms
cd /var/www/gplc-lms
php -v
composer --version
cp -n .env.example .env
chmod 600 .env
```

Alternatively, extract a clean release archive there, including hidden files such as `public/.htaccess`. Exclude local `.env`, `public/hot`, `public/storage`, `vendor/`, `node_modules/`, logs and generated caches. Keep the two lockfiles. From the directory containing `artisan`, run the checks and `.env` setup above, skipping `git clone`.

Edit `.env` privately. Update the existing lines rather than adding duplicates:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://lms.example.com
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gplc_lms
DB_USERNAME=gplc_app
DB_PASSWORD="REPLACE_WITH_DATABASE_PASSWORD"
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LMS_PUBLIC_STORAGE_URL_PREFIX=storage
LMS_APP_TIMEZONE=Asia/Karachi
```

For an existing LMS, set `APP_KEY` to its original value now. For a fresh installation, leave `APP_KEY=` blank until step 3. Keep `.env` out of Git and restrict it to the deployment and PHP users. Configure SMTP if sending email; `MAIL_MAILER=log` does not deliver mail. Leave `LMS_ENQUIRY_API_KEY` blank unless connecting the admissions website.

On a VPS where PHP-FPM and Nginx run as `www-data`, grant write access only where Laravel needs it. On managed hosting, use the panel's ownership settings instead. Never use `777`.

```bash
sudo chgrp www-data .env
chmod 640 .env
sudo chgrp -R www-data storage bootstrap/cache
chmod -R ug+rwX,o-rwx storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +
```

On both hosting types, install the locked production dependencies:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
```

Build the frontend in a clean checkout, or on the server if Node is available. This repository tracks `public/build/`; building outside the live Git checkout avoids local changes that can block future pulls.

```bash
npm ci --include=dev
npm run build
```

Verify `public/build/manifest.json` and all its referenced assets are in the deployed release. Do not run the Vite development server or `php artisan serve` in production.

## 3. Set up the data

**Existing LMS only:** export the source database with phpMyAdmin or `mysqldump`, including the `migrations` table. Transfer the dump securely outside the web root and import it into the **empty** target database before running Laravel migrations. For example, with a local MySQL server on each machine:

```bash
# Source server, after pausing writes
umask 077
mysqldump --single-transaction --no-tablespaces -u SOURCE_USER -p SOURCE_DB > "$HOME/lms.sql"
# Target server, after transferring the dump
mysql -h 127.0.0.1 -u gplc_app -p gplc_lms < "$HOME/lms.sql"
```

Copy the contents of `storage/app/` to the same location on the target, including `public/` and `private/`. Recheck ownership and permissions after copying. Keep an encrypted backup and remove temporary dumps once the restore is verified. **Do not regenerate the key.**

**Fresh installation only:** generate the key once, then back it up securely:

```bash
php artisan key:generate --force --no-interaction
```

**Both paths:** double-check the target database name, then run:

```bash
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
php artisan storage:link --no-interaction
```

The link maps `public/storage` to `storage/app/public`. If symlinks are disabled, ask the host to map `/storage/` to **only** `storage/app/public/`. Use `LMS_PUBLIC_STORAGE_URL_PREFIX=storage/app/public` only if the host actually serves that specific URL prefix. Changing the variable does not create the mapping. Never expose all of `storage/`. Files on the public disk can be accessed by anyone with their URL; review which student files may be published before going live.

## 4. Create the first administrator (empty database only)

Skip this step if you imported existing accounts. Replace the institute, unique administrator name and email below. Run in a private Bash terminal. The password is read without echoing it or putting it in shell history. The `User` model hashes it automatically.

```bash
read -r -s -p 'New admin password (at least 16 characters): ' admin_password
printf '\n'
printf '%s' "$admin_password" | php artisan tinker --no-interaction --execute '
$password = stream_get_contents(STDIN);
throw_if(strlen($password) < 16, RuntimeException::class, "Password too short.");
\Illuminate\Support\Facades\DB::transaction(function () use ($password) {
    throw_if(\App\Models\Institute::exists() || \App\Models\User::exists(), RuntimeException::class, "Existing data: stop and check the database.");
    \App\Models\Institute::create(["name" => "Premier Law College, Gujranwala", "code" => "PLC", "roll_number_prefix" => "PLC"]);
    \App\Models\User::create(["name" => "College Administrator", "email" => "admin@example.com", "role" => "admin", "password" => $password]);
});'
unset admin_password
```

Once HTTPS is working in step 5, sign in with the administrator's **name**, not email. In **System → Institute settings**, confirm branding, roll prefix and timezone. Under **Academic setup**, create the academic year, levels and batches before adding students.

## 5. Configure the website and HTTPS

**Managed hosting:** set the domain's document root to the application's `public/` directory, retain `public/.htaccess`, enable rewriting and activate SSL with forced HTTPS. If the panel fixes the root at `public_html`, ask the host to map it to `public/`. Never put the entire Laravel project in the web root.

**Nginx VPS:** use the following server block in `/etc/nginx/sites-available/gplc-lms` on a Debian-style installation. Adjust the PHP-FPM socket to your server. For dashboard videos up to 100 MiB, also set PHP-FPM's `upload_max_filesize=100M` and `post_max_size=128M`, then reload PHP-FPM.

```nginx
server {
    listen 80;
    server_name lms.example.com;
    root /var/www/gplc-lms/public;
    index index.php;
    client_max_body_size 128m;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~* \.php(?:/|$) { return 404; }
    location ~ /\.(?!well-known).* { deny all; }
}
```

With DNS in place, ports 80 and 443 open, and Certbot's Nginx plugin installed:

```bash
sudo ln -s /etc/nginx/sites-available/gplc-lms /etc/nginx/sites-enabled/gplc-lms
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx --redirect -d lms.example.com
sudo certbot renew --dry-run
```

## 6. Verify before opening access

```bash
php artisan optimize --no-interaction
curl -fsS -o /dev/null -w '%{http_code}\n' https://lms.example.com/up
```

- Expect `200` from `/up`. This checks Laravel startup, not that the data transfer succeeded. Verify `/` (admin), `/staff` (teachers and librarians) and `/student` over HTTPS. Check sign-in, sign-out and page styling.
- Compare student counts and fee balances with the source. Open an existing photo, upload a permitted document, download a challan PDF and export a spreadsheet. For errors, check `storage/logs/laravel.log` and the web server logs; keep debug mode off.
- Student challan PDFs fall back to DomPDF. To match browser printing more closely, install Chrome/Chromium and Node on the server, run `npm ci --omit=dev` after the build, and ensure PHP can run them. With cached configuration, supply custom `LMS_NODE_PATH` and `LMS_CHROME_PATH` through the PHP-FPM environment, not only `.env`.
- This setup runs jobs synchronously. If using `QUEUE_CONNECTION=database` instead, supervise `php artisan queue:work --no-interaction` and restart workers after releases. No recurring LMS tasks are currently defined in `routes/console.php`.

## 7. Updates and recovery

Schedule encrypted off-server backups of MySQL, `storage/app/` and the production secrets, and test restoring them. Before each update, record the current release, take a consistent backup and prepare the new assets. For an in-place update, run `php artisan down --no-interaction`, deploy the reviewed code and matching assets, preserve `.env` and uploads, repeat Composer installation, run `php artisan migrate --force --no-interaction` and `php artisan optimize --no-interaction`, then `php artisan up --no-interaction`. Repeat step 6's checks.

If a step fails, keep the site offline. Restore the previous code and assets; if database changes are incompatible, restore the matching database and uploads before reopening. Reconcile any writes made since the backup. Never use `migrate:fresh`, `db:wipe`, `composer setup` or demo seeders on production data.
