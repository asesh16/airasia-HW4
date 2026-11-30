<?php
// Use case: Redeem gift cards (Customer only) - step 1 and 2
//
//   redeem.php              -> list available gift cards with the customer's balance
//   redeem.php?card_id=12   -> show the card name, value, and points required,
//                              and ask the customer to confirm
//
// The confirmation form POSTs to process-redemption.php, which performs the
// redemption inside a database transaction.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/authorization.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login($pdo);
require_permission($user, 'redeem_card');

// The account always comes from the session user, never from the URL.
$account = find_rewards_account($pdo, (int) $user['userId']);
$balance = $account !== null ? (int) $account['points'] : 0;

$card = null;
$errorMessage = null;
$selecting = isset($_GET['card_id']);

if ($selecting) {
    $cardId = validate_card_id($_GET['card_id']);
    if ($cardId === null) {
        http_response_code(400);
        $errorMessage = 'That gift card link is not valid. Please choose a card from the list.';
    } else {
        $card = find_gift_card($pdo, $cardId);
        if ($card === null) {
            http_response_code(404);
            $errorMessage = 'No gift card was found with ID ' . $cardId . '. It may have been deleted.';
        }
    }
    $cards = [];
} else {
    $cards = $pdo->query(
        'SELECT cardId, cardName, cardType, cardValue, points
         FROM GIFTCARD
         ORDER BY points, cardName COLLATE NOCASE'
    )->fetchAll();
}

$pageTitle   = $card ? 'Redeem ' . $card['cardName'] : 'Redeem a Gift Card';
$currentPage = 'redeem';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
    <main class="page">
        <section class="panel">
            <?php if ($account === null): ?>
                <h1>Redeem a Gift Card</h1>
                <p class="alert alert-warning">No rewards account is linked to your login, so gift cards cannot be redeemed.</p>

            <?php elseif ($errorMessage !== null): ?>
                <h1>Gift Card Not Found</h1>
                <p class="alert alert-error" role="alert"><?= h($errorMessage) ?></p>
                <div class="button-row">
                    <a class="button" href="redeem.php">Choose a Gift Card</a>
                </div>

            <?php elseif ($card !== null): ?>
                <h1>Confirm Redemption</h1>
                <p class="points-banner">Your available points: <strong><?= h(format_points($balance)) ?></strong></p>

                <div class="details-layout">
                    <img src="<?= h(card_image_path($card)) ?>" alt="<?= h($card['cardName']) ?> gift card">
                    <dl class="card-details">
                        <div><dt>Gift Card:</dt><dd><?= h($card['cardName']) ?></dd></div>
                        <div><dt>Card Value:</dt><dd><?= h(format_card_value($card['cardValue'])) ?></dd></div>
                        <div><dt>Points Required:</dt><dd><?= h(format_points($card['points'])) ?></dd></div>
                        <?php if ($balance >= (int) $card['points']): ?>
                            <div><dt>Points After Redemption:</dt><dd><?= h(format_points($balance - (int) $card['points'])) ?></dd></div>
                        <?php endif; ?>
                    </dl>
                </div>

                <?php if ($balance < (int) $card['points']): ?>
                    <p class="alert alert-warning">
                        You need <?= h(format_points((int) $card['points'] - $balance)) ?> more points to redeem this card.
                    </p>
                <?php endif; ?>

                <form method="post" action="process-redemption.php" class="button-row">
                    <?= csrf_field() ?>
                    <input type="hidden" name="card_id" value="<?= h($card['cardId']) ?>">
                    <button type="submit">Confirm Redemption</button>
                    <a href="redeem.php">Cancel</a>
                </form>

            <?php else: ?>
                <h1>Redeem a Gift Card</h1>
                <p class="points-banner">Your available points: <strong><?= h(format_points($balance)) ?></strong></p>
                <p>Select a gift card to redeem. Cards that need more points than you have are marked.</p>

                <div class="gift-card-list">
                    <?php foreach ($cards as $row): ?>
                        <?php $redeemUrl = 'redeem.php?card_id=' . urlencode((string) $row['cardId']); ?>
                        <article class="gift-card">
                            <a href="<?= h($redeemUrl) ?>">
                                <img src="<?= h(card_image_path($row)) ?>" alt="<?= h($row['cardName']) ?> gift card">
                            </a>
                            <div>
                                <h3><a href="<?= h($redeemUrl) ?>"><?= h($row['cardName']) ?></a></h3>
                                <p>Value: <?= h(format_card_value($row['cardValue'])) ?></p>
                                <p>Points required: <?= h(format_points($row['points'])) ?></p>
                                <?php if ($balance < (int) $row['points']): ?>
                                    <p class="not-enough">Not enough points</p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
