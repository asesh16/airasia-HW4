<?php
/**
 * Gift card redemption business rules (HW4).
 *
 * redeem_gift_card() is the one place that changes points. It uses a PDO
 * transaction so the REDEMPTION insert and the ACCOUNT point deduction are
 * committed together or not at all.
 */

require_once __DIR__ . '/db.php';

const REDEEM_SUCCESS      = 'success';
const REDEEM_INSUFFICIENT = 'insufficient';
const REDEEM_NO_CARD      = 'card_not_found';
const REDEEM_NO_ACCOUNT   = 'account_not_found';

/**
 * Redeem one gift card for the logged-in customer.
 *
 * $userId must come from the session (require_login), never from the form,
 * so a customer can only spend points from their own account.
 *
 * Returns an array with 'status' (one of the REDEEM_* constants) plus:
 *   success      -> redeemId, card, account, pointsRedeemed, newBalance
 *   insufficient -> card, account, shortBy
 *
 * Throws on an unexpected database error; the transaction is rolled back
 * first, so no points are deducted without a REDEMPTION record.
 */
function redeem_gift_card(PDO $pdo, int $userId, int $cardId): array
{
    $pdo->beginTransaction();

    try {
        // 1. The customer's rewards account (ownership comes from the session userId).
        $statement = $pdo->prepare(
            'SELECT accountId, userId, accountType, points
             FROM ACCOUNT
             WHERE userId = :userId
             ORDER BY accountId
             LIMIT 1'
        );
        $statement->execute([':userId' => $userId]);
        $account = $statement->fetch();
        if ($account === false) {
            $pdo->rollBack();
            return ['status' => REDEEM_NO_ACCOUNT];
        }

        // 2-3. Retrieve the gift card safely and confirm it exists.
        $card = find_gift_card($pdo, $cardId);
        if ($card === null) {
            $pdo->rollBack();
            return ['status' => REDEEM_NO_CARD];
        }

        // 4. Confirm the customer has enough points. If not, nothing is written.
        $required = (int) $card['points'];
        $balance  = (int) $account['points'];
        if ($balance < $required) {
            $pdo->rollBack();
            return [
                'status'  => REDEEM_INSUFFICIENT,
                'card'    => $card,
                'account' => $account,
                'shortBy' => $required - $balance,
            ];
        }

        // 5. Insert the REDEMPTION record.
        $statement = $pdo->prepare(
            'INSERT INTO REDEMPTION (date, accountId, cardId, pointsRedeemed)
             VALUES (:date, :accountId, :cardId, :pointsRedeemed)'
        );
        $statement->execute([
            ':date'           => date('Y-m-d H:i:s'),
            ':accountId'      => $account['accountId'],
            ':cardId'         => $card['cardId'],
            ':pointsRedeemed' => $required,
        ]);
        $redeemId = (int) $pdo->lastInsertId();

        // 6. Deduct the points. The "points >= :required" condition re-checks
        //    the balance inside the UPDATE itself, so two redemptions at the
        //    same moment can never push the balance below zero.
        $statement = $pdo->prepare(
            'UPDATE ACCOUNT
             SET points = points - :required
             WHERE accountId = :accountId AND points >= :required'
        );
        $statement->execute([
            ':required'  => $required,
            ':accountId' => $account['accountId'],
        ]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Point deduction failed for account ' . $account['accountId']);
        }

        // 7. Both changes succeeded: make them permanent together.
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'status'         => REDEEM_SUCCESS,
        'redeemId'       => $redeemId,
        'card'           => $card,
        'account'        => $account,
        'pointsRedeemed' => $required,
        'newBalance'     => $balance - $required,
    ];
}

/**
 * One redemption, only if it belongs to the given user. The ownership rule
 * is part of the SQL (ACCOUNT.userId = :userId), so changing redeem_id in the
 * URL cannot show another customer's redemption.
 */
function find_redemption_for_user(PDO $pdo, int $redeemId, int $userId): ?array
{
    $statement = $pdo->prepare(
        'SELECT r.redeemId, r.date, r.pointsRedeemed,
                a.accountId, a.accountType, a.points AS balance,
                g.cardId, g.cardName, g.cardType, g.cardValue
         FROM REDEMPTION r
         JOIN ACCOUNT a  ON a.accountId = r.accountId
         JOIN GIFTCARD g ON g.cardId = r.cardId
         WHERE r.redeemId = :redeemId AND a.userId = :userId'
    );
    $statement->execute([':redeemId' => $redeemId, ':userId' => $userId]);
    $row = $statement->fetch();

    return $row === false ? null : $row;
}

/**
 * Redemption history for the logged-in user, newest first.
 */
function find_redemptions_for_user(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT r.redeemId, r.date, r.pointsRedeemed, g.cardName, g.cardValue
         FROM REDEMPTION r
         JOIN ACCOUNT a  ON a.accountId = r.accountId
         JOIN GIFTCARD g ON g.cardId = r.cardId
         WHERE a.userId = :userId
         ORDER BY r.redeemId DESC'
    );
    $statement->execute([':userId' => $userId]);

    return $statement->fetchAll();
}
