<?php
// Use case: Login (public page)
// Shows the login form. The form POSTs to authenticate.php.
require_once __DIR__ . '/includes/auth.php';

start_secure_session();

// Someone already logged in goes straight to the starting page.
if (!empty($_SESSION['user_id'])) {
    header('Location: card-list.php', true, 303);
    exit;
}

// One-time values left by authenticate.php after a failed attempt.
$loginFailed  = !empty($_SESSION['login_failed']);
$lastUsername = is_string($_SESSION['login_username'] ?? null) ? $_SESSION['login_username'] : '';
unset($_SESSION['login_failed'], $_SESSION['login_username']);

// Only known keys produce a message, so the URL cannot inject text.
$notice = null;
if (isset($_GET['logged_out'])) {
    $notice = 'You have been logged out.';
} elseif (isset($_GET['expired'])) {
    $notice = 'Your session expired after 20 minutes of inactivity. Please log in again.';
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
    <main class="page">
        <section class="panel form-panel login-panel">
            <h1>Login</h1>
            <p>Log in to view and redeem AirAsia rewards gift cards.</p>

            <?php if ($notice !== null): ?>
                <p class="alert alert-success" role="status"><?= h($notice) ?></p>
            <?php endif; ?>

            <?php if ($loginFailed): ?>
                <!-- One general message: it never says whether the username or the password was wrong. -->
                <p class="alert alert-error" role="alert">Invalid username or password. Please try again.</p>
            <?php endif; ?>

            <form action="authenticate.php" method="post">
                <?= csrf_field() ?>
                <div class="form-field">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" autocomplete="username"
                           maxlength="100" value="<?= h($lastUsername) ?>" required autofocus>
                </div>
                <div class="form-field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password"
                           maxlength="<?= PASSWORD_MAX_LENGTH ?>" required>
                </div>
                <div class="button-row">
                    <button type="submit">Login</button>
                </div>
            </form>
        </section>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
