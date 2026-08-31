<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

const DB_HOST = '127.0.0.1';
const DB_NAME = 'papoutsomageia_v2';
const DB_USER = 'root';
const DB_PASS = '';


/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {

        $dsn = 'mysql:host=' . DB_HOST .
               ';dbname=' . DB_NAME .
               ';charset=utf8mb4';

        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    return $pdo;
}


/*
|--------------------------------------------------------------------------
| HTML ESCAPE
|--------------------------------------------------------------------------
*/

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| SESSION
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}


/*
|--------------------------------------------------------------------------
| CSRF PROTECTION
|--------------------------------------------------------------------------
*/

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $token
        )
    ) {
        http_response_code(419);

        exit(
            'Μη έγκυρο αίτημα. Κάνε refresh και προσπάθησε ξανά.'
        );
    }
}


/*
|--------------------------------------------------------------------------
| PASSWORD HASHING
|--------------------------------------------------------------------------
*/

function hash_password(string $password): string
{
    /*
     * Χρησιμοποιούμε Argon2id όπου υποστηρίζεται.
     * Διαφορετικά χρησιμοποιείται PASSWORD_DEFAULT.
     *
     * Το password_hash() δημιουργεί αυτόματα
     * ασφαλές, τυχαίο salt για κάθε κωδικό.
     */

    $algorithm = defined('PASSWORD_ARGON2ID')
        ? PASSWORD_ARGON2ID
        : PASSWORD_DEFAULT;

    return password_hash(
        $password,
        $algorithm
    );
}


/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT
            id,
            first_name,
            last_name,
            email,
            phone,
            role
         FROM users
         WHERE id = ?
         AND active = 1'
    );

    $stmt->execute([
        (int) $_SESSION['user_id']
    ]);

    $user = $stmt->fetch();

    return $user ?: null;
}


/*
|--------------------------------------------------------------------------
| REQUIRE LOGIN
|--------------------------------------------------------------------------
*/

function require_user(): array
{
    $user = current_user();

    if (!$user) {

        $_SESSION['after_login'] =
            $_SERVER['REQUEST_URI'] ?? 'account.php';

        header('Location: login.php');

        exit;
    }

    return $user;
}


/*
|--------------------------------------------------------------------------
| CART COUNT
|--------------------------------------------------------------------------
*/

function cart_count(?int $userId = null): int
{
    if ($userId === null) {

        $userId = !empty($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : 0;
    }

    if ($userId <= 0) {
        return 0;
    }

    $stmt = db()->prepare(
        'SELECT COALESCE(SUM(quantity), 0)
         FROM cart_items
         WHERE user_id = ?'
    );

    $stmt->execute([
        $userId
    ]);

    return (int) $stmt->fetchColumn();
}