<?php
// Use case: View customer profile and points (Customer only)
//
// The customer is identified ONLY from the session (require_login). This
// page reads no id from the URL or a form, so changing a URL parameter
// (for example ?userId=4) cannot show another customer's profile or points.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/authorization.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/redemption.php';

$user = require_login($pdo);
require_permission($user, 'view_profile');

$userId      = (int) $user['userId'];
$accounts    = find_accounts_for_user($pdo, $userId);
$redemptions = find_redemptions_for_user($pdo, $userId);

$pageTitle   = 'My Profile';
$currentPage = 'customer-profile';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
    <main class="page">
        <section class="panel">
            <h1>My Profile</h1>

            <h2>Customer Information</h2>
            <dl class="card-details">
                <div><dt>Name:</dt><dd><?= h($user['firstName'] . ' ' . $user['lastName']) ?></dd></div>
                <div><dt>Username:</dt><dd><?= h($user['userName']) ?></dd></div>
                <div><dt>User ID:</dt><dd><?= h($user['userId']) ?></dd></div>
                <div><dt>Role:</dt><dd><?= h($user['role']) ?></dd></div>
            </dl>

            <h2>Rewards Account</h2>
            <?php if ($accounts === []): ?>
                <p class="alert alert-warning">No rewards account is linked to your login. Please contact AirAsia support.</p>
            <?php else: ?>
                <?php foreach ($accounts as $account): ?>
                    <dl class="card-details">
                        <div><dt>Account ID:</dt><dd><?= h($account['accountId']) ?></dd></div>
                        <div><dt>Account Type:</dt><dd><?= h($account['accountType']) ?></dd></div>
                        <div><dt>Available Points:</dt><dd><strong><?= h(format_points($account['points'])) ?></strong></dd></div>
                    </dl>
                <?php endforeach; ?>
                <div class="button-row">
                    <a class="button" href="redeem.php">Redeem a Gift Card</a>
                </div>
            <?php endif; ?>

            <h2>Redemption History</h2>
            <?php if ($redemptions === []): ?>
                <p>You have not redeemed any gift cards yet.</p>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="test-table">
                        <thead>
                            <tr>
                                <th scope="col">Redemption #</th>
                                <th scope="col">Date</th>
                                <th scope="col">Gift Card</th>
                                <th scope="col">Value</th>
                                <th scope="col">Points Redeemed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($redemptions as $row): ?>
                                <tr>
                                    <td><?= h($row['redeemId']) ?></td>
                                    <td><?= h($row['date']) ?></td>
                                    <td><?= h($row['cardName']) ?></td>
                                    <td><?= h(format_card_value($row['cardValue'])) ?></td>
                                    <td><?= h(format_points($row['pointsRedeemed'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
