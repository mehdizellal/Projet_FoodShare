<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Paris');
define('FOODSHARE_ROOT', dirname(__DIR__));

if (session_status() === PHP_SESSION_NONE) {
    $sessionDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'foodshare-sessions';
    if (!is_dir($sessionDirectory)) {
        @mkdir($sessionDirectory, 0700, true);
    }
    if (is_dir($sessionDirectory) && is_writable($sessionDirectory)) {
        session_save_path($sessionDirectory);
    }
    session_name('foodshare_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function fs_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URLs relatives à l'application, y compris dans un sous-dossier XAMPP. */
function fs_url(string $path = ''): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $directory = str_replace('\\', '/', dirname($script));
    if (basename($directory) === 'actions') {
        $directory = str_replace('\\', '/', dirname($directory));
    }
    $base = rtrim($directory === '.' ? '' : $directory, '/');
    return $base . '/' . ltrim($path, '/');
}

function fs_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function fs_verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && hash_equals(fs_csrf_token(), $token);
}

function fs_current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function fs_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function fs_flashes(): array
{
    $messages = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $messages;
}

function fs_redirect(string $path): never
{
    header('Location: ' . fs_url($path), true, 303);
    exit;
}

function fs_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

function fs_database(): ?PDO
{
    static $connection = null;
    static $attempted = false;
    if ($attempted) {
        return $connection;
    }
    $attempted = true;
    $settings = require FOODSHARE_ROOT . '/config/database.php';
    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $settings['host'], $settings['port'], $settings['database'], $settings['charset']);
        $candidate = new PDO($dsn, $settings['username'], $settings['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        // Le catalogue reste consultable si le schéma n'a pas encore été importé.
        $candidate->query('SELECT id FROM offres LIMIT 1');
        $connection = $candidate;
    } catch (PDOException $exception) {
        $connection = null;
    }
    return $connection;
}

function fs_is_database_available(): bool
{
    return fs_database() !== null;
}

function fs_login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = array_intersect_key($user, array_flip(['id', 'prenom', 'nom', 'email', 'role']));
    unset($_SESSION['login_attempts']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function fs_database_help(): string
{
    return fs_t('Le catalogue de démonstration est disponible. Pour créer un compte, se connecter ou réserver, démarrez MySQL, importez database/foodshare.sql puis renseignez config/database.php.');
}

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/repository.php';

require_once __DIR__ . '/faq.php';
