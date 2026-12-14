# Visitor Photo Slideshow

Visitors open a page on their phone, type their name, tick a consent box and upload photos.
As soon as the upload finishes, the photos play on a display screen (smart TV or computer browser)
for a set number of seconds. If the same person comes back, their earlier photos play after the new ones.

## Pages
| Page | URL | Purpose |
|------|-----|---------|
| Upload | `public/index.php` | Name, photos, consent |
| Thank you | `public/thanks.php` | Confirms the photos are queued |
| My photos | `public/me.php` | Review and delete your own photos or all your data |
| Display | `public/display.php` | Open this on the TV / computer screen |

## Tech stack
PHP 8.1+ (no framework), MySQL/MariaDB (managed with phpMyAdmin), GD for image processing, plain HTML/CSS/JavaScript.
Each page has its own stylesheet and visual treatment.

## Setup (Windows + XAMPP + VS Code)
1. Install XAMPP (PHP 8.1 or newer). Open the XAMPP Control Panel and **Start Apache and MySQL**.
2. Unzip this project into `C:\xampp\htdocs\visitor-slideshow` and open that folder in VS Code (`File → Open Folder`).
3. Open **http://localhost/phpmyadmin**:
   - Click **New**, database name `visitor_slideshow`, collation `utf8mb4_unicode_ci`, **Create**.
   - Select the new database → **Import** tab → choose `database/schema.sql` → **Import**.
4. In VS Code copy `.env.example` to `.env`. On a default XAMPP the values already work (user `root`, empty password).
5. Open **http://localhost/visitor-slideshow/public/** (upload page) and **http://localhost/visitor-slideshow/public/display.php** (screen).

### Using it with a phone and a TV on the same Wi-Fi
1. Find your PC's IP address (`ipconfig` → IPv4, e.g. `192.168.1.20`).
2. On the TV browser (webOS) open `http://192.168.1.20/visitor-slideshow/public/display.php`.
3. On phones open `http://192.168.1.20/visitor-slideshow/public/`.
4. If it does not load, allow Apache through Windows Firewall (private networks).

### Without XAMPP (PHP installed, MySQL running)
```
php -S 0.0.0.0:8000 -t public
```
then open `http://localhost:8000/` and `http://localhost:8000/display.php`.
Needed PHP extensions: `pdo_mysql`, `gd`, `fileinfo`, `mbstring` (`exif` optional, for photo rotation). All are on in XAMPP.

### PHP limits
If big photos fail, check `php.ini` (XAMPP → Apache → Config → PHP): `upload_max_filesize` and `post_max_size`
must be larger than `MAX_FILES × MAX_FILE_MB` (XAMPP default 40M is fine for the defaults). Restart Apache after changes.

## Configuration
All settings are in `.env` (see `.env.example`): display seconds, file size, files per upload, hourly limit, DB credentials.

## Tests
`php tests/run_tests.php` (automated) and the manual checklist in `tests/TEST_PLAN.md`.

## Documents
`ASSUMPTIONS.md`, `ARCHITECTURE.md`, `AI_LOG.md`.

## Deployed link
_None yet. Add one here if you deploy it (any PHP + MySQL host)._
