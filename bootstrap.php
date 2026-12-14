<?php
declare(strict_types=1);

require __DIR__ . '/validate.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

const VISITOR_COOKIE = 'vp_visitor';

/** Reads .env once. Real environment variables win over the file. */
function env(string $key, string $default = ''): string
{
    static $file = null;
    if ($file === null) {
        $file = [];
        $path = dirname(__DIR__) . '/.env';
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $file[trim($k)] = trim($v);
            }
        }
    }
    $real = getenv($key);
    return $real !== false ? $real : ($file[$key] ?? $default);
}

function env_int(string $key, int $default): int
{
    $v = env($key, (string) $default);
    return ctype_digit($v) ? (int) $v : $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_NAME', 'visitor_slideshow')
        );
        try {
            $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Check the DB_* values in .env and that MySQL is running.');
        }
    }
    return $pdo;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* ---------- Flash messages ---------- */

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Returning-visitor identification ----------
 * A random 48-hex token lives in an HttpOnly cookie for one year. Only its
 * SHA-256 hash is stored in the database, so a database leak cannot be turned
 * into working cookies. No password, no email, no tracking across sites.
 */

function find_visitor(): ?array
{
    $t = $_COOKIE[VISITOR_COOKIE] ?? '';
    if (!is_string($t) || !preg_match('/^[a-f0-9]{48}$/', $t)) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM visitors WHERE token_hash = ?');
    $st->execute([hash('sha256', $t)]);
    $v = $st->fetch();
    return $v ?: null;
}

function create_visitor(string $name): array
{
    $token = bin2hex(random_bytes(24));
    $st = db()->prepare('INSERT INTO visitors (token_hash, name) VALUES (?, ?)');
    $st->execute([hash('sha256', $token), $name]);
    set_visitor_cookie($token);
    $_COOKIE[VISITOR_COOKIE] = $token;
    return find_visitor();
}

function set_visitor_cookie(string $token, bool $clear = false): void
{
    setcookie(VISITOR_COOKIE, $clear ? '' : $token, [
        'expires'  => $clear ? time() - 3600 : time() + 365 * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function photo_dir(): string
{
    return dirname(__DIR__) . '/public/uploads';
}
