<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Safely starts a PHP session with secure cookie defaults.
 */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

start_app_session();

/**
 * Returns the currently logged-in admin array or null if unauthenticated.
 *
 * @return array{id:int,username:string,name:string}|null
 */
function current_admin(): ?array
{
    if (
        !isset($_SESSION['admin'])
        || !is_array($_SESSION['admin'])
        || !isset($_SESSION['admin']['id'], $_SESSION['admin']['username'], $_SESSION['admin']['name'])
    ) {
        return null;
    }

    return [
        'id'       => (int) $_SESSION['admin']['id'],
        'username' => (string) $_SESSION['admin']['username'],
        'name'     => (string) $_SESSION['admin']['name'],
    ];
}

/**
 * Checks whether an admin session is active.
 */
function is_logged_in(): bool
{
    return current_admin() !== null;
}

/**
 * Enforces admin authentication; redirects guests to auth/login.php.
 */
function require_admin(): void
{
    if (!is_logged_in()) {
        redirect(app_url('auth/login.php'));
    }
}

/**
 * Logs in an admin, regenerating the session ID to prevent session fixation.
 *
 * @param array{id:int|string,username:string,name:string} $admin
 */
function login_admin(array $admin): void
{
    start_app_session();
    session_regenerate_id(true);

    $_SESSION['admin'] = [
        'id'       => (int) $admin['id'],
        'username' => (string) $admin['username'],
        'name'     => (string) $admin['name'],
    ];

    // Rotate CSRF token on privilege change.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroys the current admin session and expires the session cookie.
 */
function logout_admin(): void
{
    start_app_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

/**
 * Returns the current session's CSRF token, creating one if needed.
 */
function csrf_token(): string
{
    start_app_session();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field for HTML forms.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Verifies a submitted CSRF token against the session token in constant time.
 */
function verify_csrf(?string $token): bool
{
    if ($token === null || $token === '') {
        return false;
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}
