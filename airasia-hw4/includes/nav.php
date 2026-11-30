<?php
/**
 * Shared navigation bar.
 *
 * Set before requiring:
 *   $user        - the logged-in user from require_login()
 *   $currentPage - e.g. 'card-list', to highlight the current link
 *
 * Only the links allowed for the user's role are shown. This is a
 * convenience only: every page also checks the role on the server
 * (includes/authorization.php), so a hidden page cannot be opened by URL.
 */
require_once __DIR__ . '/authorization.php';

$basePath    = $basePath ?? '';
$currentPage = $currentPage ?? '';

$navLinks = [];
if (isset($user)) {
    $navLinks['card-list'] = 'Gift Card List';
    if (can($user, 'add_card')) {
        $navLinks['card-add'] = 'Add Gift Card';
    }
    if (can($user, 'add_customer')) {
        $navLinks['cust-add'] = 'Add Customer';
    }
    if (can($user, 'redeem_card')) {
        $navLinks['redeem'] = 'Redeem Gift Card';
    }
    if (can($user, 'view_profile')) {
        $navLinks['customer-profile'] = 'My Profile & Points';
    }
}
?>
    <nav class="site-nav" aria-label="Main navigation">
        <?php foreach ($navLinks as $page => $label): ?>
            <a href="<?= $basePath . $page ?>.php"<?= $page === $currentPage ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
        <?php endforeach; ?>

        <?php if (isset($user)): ?>
            <form class="nav-user" method="post" action="<?= $basePath ?>logout.php">
                <span>Signed in as <strong><?= h($user['userName']) ?></strong> (<?= h($user['role']) ?>)</span>
                <?= csrf_field() ?>
                <button type="submit" class="button-link">Log Out</button>
            </form>
        <?php endif; ?>
    </nav>
