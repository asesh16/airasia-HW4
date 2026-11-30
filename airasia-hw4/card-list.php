<?php
// Use case: View a List of Gift Cards (Admin and Customer)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/authorization.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login($pdo);
require_permission($user, 'view_cards');

// Customers see their current balance so they know what they can redeem.
$account = can($user, 'redeem_card') ? find_rewards_account($pdo, (int) $user['userId']) : null;

// No user input in this query, so a plain query() is safe here.
$cards = $pdo->query(
    'SELECT cardId, cardName, cardType, cardValue, points
     FROM GIFTCARD
     ORDER BY cardName COLLATE NOCASE'
)->fetchAll();

// Confirmation messages after a redirect. Only known keys are shown,
// so the URL cannot inject arbitrary text into the page.
$statusMessages = [
    'added'   => 'The gift card was added.',
    'deleted' => 'The gift card was deleted.',
];
$status = $_GET['status'] ?? '';
$statusMessage = is_string($status) ? ($statusMessages[$status] ?? null) : null;

$pageTitle   = 'Gift Card List';
$currentPage = 'card-list';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
    <main class="page">
        <section class="panel">
            <div class="page-heading">
                <h1>Gift Card List</h1>
                <?php if (can($user, 'add_card') || can($user, 'add_customer')): ?>
                    <div class="button-row heading-actions">
                        <?php if (can($user, 'add_card')): ?>
                            <a class="button" href="card-add.php">Add Gift Card</a>
                        <?php endif; ?>
                        <?php if (can($user, 'add_customer')): ?>
                            <a class="button" href="cust-add.php">Add Customer</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($account !== null): ?>
                <p class="points-banner">
                    Your available points: <strong><?= h(format_points($account['points'])) ?></strong>
                    &middot; <a href="redeem.php">Redeem a gift card</a>
                </p>
            <?php endif; ?>

            <?php if ($statusMessage !== null): ?>
                <p class="alert alert-success" role="status"><?= h($statusMessage) ?></p>
            <?php endif; ?>

            <h2>Available Cards (<?= count($cards) ?>)</h2>

            <?php if ($cards === []): ?>
                <p>There are no gift cards yet.<?php if (can($user, 'add_card')): ?> <a href="card-add.php">Add the first gift card</a>.<?php endif; ?></p>
            <?php else: ?>
                <div class="gift-card-list">
                    <?php foreach ($cards as $card): ?>
                        <?php $detailsUrl = 'card-details.php?card_id=' . urlencode((string) $card['cardId']); ?>
                        <article class="gift-card">
                            <a href="<?= h($detailsUrl) ?>">
                                <img src="<?= h(card_image_path($card)) ?>" alt="<?= h($card['cardName']) ?> gift card">
                            </a>
                            <div>
                                <h3><a href="<?= h($detailsUrl) ?>"><?= h($card['cardName']) ?></a></h3>
                                <p>Points required: <?= h(format_points($card['points'])) ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
