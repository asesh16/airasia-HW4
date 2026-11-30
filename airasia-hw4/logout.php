<?php
// Use case: Log out of the system
// The "Log Out" button in the navigation POSTs here with a CSRF token, so
// another website cannot silently log a user out. Opening logout.php with
// GET only shows a "Log Out" confirmation button.
require_once __DIR__ . '/includes/auth.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    // 1. Remove session values, 2. destroy the session (and expire its cookie).
    logout_session();

    // 3. Return to the login page.
    header('Location: login.php?logged_out=1', true, 303);
    exit;
}

// GET: nobody is logged in, so there is nothing to log out of.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php', true, 303);
    exit;
}

$user = require_login($pdo);
$pageTitle = 'Log Out';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
    <main class="page">
        <section class="panel form-panel">
            <h1>Log Out</h1>
            <p>Are you sure you want to log out?</p>
            <form method="post" action="logout.php" class="button-row">
                <?= csrf_field() ?>
                <button type="submit">Log Out</button>
                <a href="card-list.php">Cancel</a>
            </form>
        </section>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
