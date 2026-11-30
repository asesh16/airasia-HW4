<?php
/**
 * Authentication and session management (reusable session protection).
 *
 * Every protected page starts with:
 *
 *     require_once __DIR__ . '/includes/auth.php';
 *     $user = require_login($pdo);
 *
 * require_login() runs before any HTML is sent, so it can still redirect.
 * It stops the page with exit after the redirect, so no protected content
 * is ever displayed to a visitor who is not logged in.
 *
 * Only login.php and authenticate.php are public.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

// Log out after 20 minutes without a request.
const SESSION_IDLE_LIMIT_SECONDS = 1200;

/**
 * Configure the session cookie and start (or resume) the session.
 * Cookie settings must be set before session_start().
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,         // cookie ends when the browser closes
        'path'     => '/',
        'secure'   => $https,    // only sent over HTTPS when the site uses HTTPS
        'httponly' => true,      // JavaScript cannot read the session cookie
        'samesite' => 'Lax',     // not sent with most cross-site requests
    ]);
    ini_set('session.use_strict_mode', '1'); // reject session ids PHP did not create
    session_start();
}

/**
 * Called by authenticate.php only after password_verify() succeeds.
 * Creates a fresh session id (prevents session fixation) and stores only the
 * values needed to identify the user and their role.
 */
function login_session(array $user): void
{
    start_secure_session();
    session_regenerate_id(true);

    $_SESSION = [];
    $_SESSION['user_id']       = (int) $user['userId'];
    $_SESSION['username']      = $user['userName'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['last_activity'] = time();

    // New CSRF token for the authenticated session.
    csrf_token();
}

/**
 * Remove session values, expire the session cookie, and destroy the
 * server-side session.
 */
function logout_session(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

/**
 * Session guard for protected pages.
 *
 * 1. Starts or resumes the session.
 * 2. Redirects to login.php when no user is logged in.
 * 3. Ends sessions that have been idle for more than 20 minutes.
 * 4. Reloads the user from the USER table, so a deleted account or a changed
 *    role takes effect immediately (the role is never trusted from the browser).
 *
 * Returns the current user's row (without the password hash).
 */
function require_login(PDO $pdo): array
{
    start_secure_session();

    if (empty($_SESSION['user_id'])) {
        redirect_to_login();
    }

    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
    if (time() - $lastActivity > SESSION_IDLE_LIMIT_SECONDS) {
        logout_session();
        redirect_to_login('expired');
    }

    $user = find_user_by_id($pdo, (int) $_SESSION['user_id']);
    if ($user === null) {
        logout_session();
        redirect_to_login();
    }

    $_SESSION['last_activity'] = time();
    $_SESSION['username']      = $user['userName'];
    $_SESSION['role']          = $user['role'];

    return $user;
}

/**
 * Send the browser to the login page and stop the current page.
 */
function redirect_to_login(?string $reason = null): void
{
    $location = 'login.php' . ($reason !== null ? '?' . $reason . '=1' : '');
    // Pages in sub-folders (tests/) need to go up one level.
    if (basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'tests') {
        $location = '../' . $location;
    }
    header('Location: ' . $location, true, 303);
    exit;
}

/**
 * Return the CSRF token for this session, creating it if needed.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Hidden form field that carries the CSRF token. Use inside every POST form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/**
 * Stop a POST request whose CSRF token is missing or wrong (HTTP 403),
 * before any data is changed.
 */
function verify_csrf_token(): void
{
    start_secure_session();
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submitted) || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Your form expired or could not be verified. Please go back, reload the page, and try again.');
    }
}
