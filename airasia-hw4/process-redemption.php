<?php
// Use case: Redeem gift cards (Customer only) - step 3 and 4
//
//   POST card_id           -> redeem the card in one transaction (includes/redemption.php)
//                             success: redirect to the confirmation below
//                             not enough points: show the "unsuccessful" page
//   GET  ?redeem_id=7      -> confirmation for one of the customer's own redemptions
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/authorization.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/redemption.php';

$user = require_login($pdo);
require_permission($user, 'redeem_card');
$userId = (int) $user['userId'];  // 1. The customer is identified from the session only.

$view = null;      // 'success', 'insufficient', or 'error'
$result = null;
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $cardId = validate_card_id($_POST['card_id'] ?? null);
    if ($cardId === null) {
        http_response_code(400);
        $view = 'error';
        $errorMessage = 'That gift card is not valid. Please choose a card from the list.';
    } else {
        try {
            // 2-7. Retrieve the card, check points, insert REDEMPTION, deduct
            //      points, and commit - or roll back everything.
            $result = redeem_gift_card($pdo, $userId, $cardId);
        } catch (Throwable $e) {
            error_log('Redemption failed: ' . $e->getMessage());
            http_response_code(500);
            $view = 'error';
            $errorMessage = 'Sorry, the redemption could not be completed. No points were deducted. Please try again.';
        }

        if ($result !== null) {
            switch ($result['status']) {
                case REDEEM_SUCCESS:
                    // Post/Redirect/Get: refreshing the confirmation cannot redeem twice.
                    header('Location: process-redemption.php?redeem_id=' . $result['redeemId'], true, 303);
                    exit;
                case REDEEM_INSUFFICIENT:
                    $view = 'insufficient';
                    break;
                case REDEEM_NO_CARD:
                    http_response_code(404);
                    $view = 'error';
                    $errorMessage = 'No gift card was found with ID ' . $cardId . '. It may have been deleted. No points were deducted.';
                    break;
                default:
                    http_response_code(409);
                    $view = 'error';
                    $errorMessage = 'No rewards account is linked to your login, so the gift card could not be redeemed.';
            }
        }
    }
} else {
    $redeemId = validate_card_id($_GET['redeem_id'] ?? null);
    if ($redeemId === null) {
        header('Location: redeem.php', true, 303);
        exit;
    }
    // Only finds the redemption when it belongs to this customer's account.
    $redemption = find_redemption_for_user($pdo, $redeemId, $userId);
    if ($redemption === null) {
        http_response_code(404);
        $view = 'error';
        $errorMessage = 'That redemption was not found.';
    } else {
        $view = 'success';
    }
}

$pageTitle = match ($view) {
    'success'      => 'Redemption Successful',
    'insufficient' => 'Redemption Unsuccessful',
    default        => 'Redemption Error',
};
$currentPage = 'redeem';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
    <main class="page">
        <section class="panel">
            <?php if ($view === 'success'): ?>
                <h1>Redemption Successful</h1>
                <p class="alert alert-success" role="status">
                    You redeemed the <strong><?= h($redemption['cardName']) ?></strong> gift card.
                </p>
                <div class="details-layout">
                    <img src="<?= h(card_image_path($redemption)) ?>" alt="<?= h($redemption['cardName']) ?> gift card">
                    <dl class="card-details">
                        <div><dt>Redemption #:</dt><dd><?= h($redemption['redeemId']) ?></dd></div>
                        <div><dt>Date:</dt><dd><?= h($redemption['date']) ?></dd></div>
                        <div><dt>Gift Card:</dt><dd><?= h($redemption['cardName']) ?></dd></div>
                        <div><dt>Card Value:</dt><dd><?= h(format_card_value($redemption['cardValue'])) ?></dd></div>
                        <div><dt>Points Redeemed:</dt><dd><?= h(format_points($redemption['pointsRedeemed'])) ?></dd></div>
                        <div><dt>Current Point Balance:</dt><dd><strong><?= h(format_points($redemption['balance'])) ?></strong></dd></div>
                    </dl>
                </div>
                <div class="button-row">
                    <a class="button" href="redeem.php">Redeem Another Gift Card</a>
                    <a href="customer-profile.php">View My Profile &amp; Points</a>
                </div>

            <?php elseif ($view === 'insufficient'): ?>
                <h1>Redemption Unsuccessful</h1>
                <p class="alert alert-error" role="alert">
                    You do not have enough points to redeem the <strong><?= h($result['card']['cardName']) ?></strong> gift card.
                    No points were deducted.
                </p>
                <dl class="card-details">
                    <div><dt>Points Required:</dt><dd><?= h(format_points($result['card']['points'])) ?></dd></div>
                    <div><dt>Your Available Points:</dt><dd><?= h(format_points($result['account']['points'])) ?></dd></div>
                    <div><dt>Points Still Needed:</dt><dd><?= h(format_points($result['shortBy'])) ?></dd></div>
                </dl>
                <div class="button-row">
                    <a class="button" href="redeem.php">Choose a Different Gift Card</a>
                    <a href="customer-profile.php">View My Profile &amp; Points</a>
                </div>

            <?php else: ?>
                <h1>Redemption Error</h1>
                <p class="alert alert-error" role="alert"><?= h($errorMessage) ?></p>
                <div class="button-row">
                    <a class="button" href="redeem.php">Choose a Gift Card</a>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
