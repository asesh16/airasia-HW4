<?php
// Use case: Login (public page) - processes the login form from login.php.
// No HTML is displayed; the user is always redirected.
require_once __DIR__ . '/includes/auth.php';

// The login form must be submitted with POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php', true, 303);
    exit;
}

verify_csrf_token();

$username = is_string($_POST['username'] ?? null) ? normalize_username($_POST['username']) : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

// 1. Find the user by username with a prepared statement.
$user = ($username !== '' && strlen($username) <= 100) ? find_user_for_login($pdo, $username) : null;

// 2. Compare the submitted password with the stored hash.
//    When the username does not exist we still run password_verify() against
//    a dummy hash, so a wrong username takes as long as a wrong password and
//    the response time does not reveal which usernames exist.
$dummyHash = '$2y$12$iUFelcIbPWG.VulQh.tRKeyrhhTkFEXq45vhMCoSj7TRFhC6KO5NS';
$passwordOk = password_verify($password, $user['password'] ?? $dummyHash);

if ($user === null || !$passwordOk) {
    // 7. Safe, general failure: the same message for any wrong username or password.
    $_SESSION['login_failed']   = true;
    $_SESSION['login_username'] = $username;
    header('Location: login.php', true, 303);
    exit;
}

// Upgrade the stored hash if PHP now recommends a stronger algorithm or cost.
if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
    update_password_hash($pdo, (int) $user['userId'], password_hash($password, PASSWORD_DEFAULT));
}

// 3-5. Create the session only now: regenerate the session id and store only
//      the user id, username, and role.
login_session($user);

// 6. Requirements document: "Upon login, user is forwarded to card-list page."
header('Location: card-list.php', true, 303);
exit;
