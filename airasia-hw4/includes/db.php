<?php
/**
 * Shared PDO connection to the SQLite rewards database.
 * Pages use it with: require_once __DIR__ . '/includes/db.php';
 * The connection is available as $pdo.
 */

$databasePath = __DIR__ . '/../database/rewards.db';

// PDO's SQLite driver would silently create an empty database file if the
// path were wrong, so check that the real database exists first.
if (!is_file($databasePath)) {
    http_response_code(500);
    exit('The rewards database was not found. Build it with: '
        . 'sqlite3 database/rewards.db < database/schema.sql && '
        . 'sqlite3 database/rewards.db < database/seed.sql');
}

try {
    $pdo = new PDO('sqlite:' . $databasePath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Database connection failed: ' . $e->getMessage());
    exit('Sorry, the rewards database is unavailable right now.');
}

/**
 * Look up one gift card by its id with a prepared statement.
 * Returns the row as an array, or null when no card has that id.
 */
function find_gift_card(PDO $pdo, int $cardId): ?array
{
    $statement = $pdo->prepare(
        'SELECT cardId, cardName, cardType, cardValue, points
         FROM GIFTCARD
         WHERE cardId = :cardId'
    );
    $statement->execute([':cardId' => $cardId]);
    $card = $statement->fetch();

    return $card === false ? null : $card;
}

/* ------------------------------------------------------------------
 * USER and ACCOUNT queries (HW4). All use prepared statements.
 * ------------------------------------------------------------------ */

/**
 * Find a user by userName for login. This is the only query that returns
 * the password hash, and only so authenticate.php can pass it to
 * password_verify(). userName is compared case-insensitively.
 */
function find_user_for_login(PDO $pdo, string $userName): ?array
{
    $statement = $pdo->prepare(
        'SELECT userId, userName, password, firstName, lastName, role
         FROM USER
         WHERE userName = :userName'
    );
    $statement->execute([':userName' => $userName]);
    $user = $statement->fetch();

    return $user === false ? null : $user;
}

/**
 * Find a user by id (used by the session guard). Never returns the password.
 */
function find_user_by_id(PDO $pdo, int $userId): ?array
{
    $statement = $pdo->prepare(
        'SELECT userId, userName, firstName, lastName, role
         FROM USER
         WHERE userId = :userId'
    );
    $statement->execute([':userId' => $userId]);
    $user = $statement->fetch();

    return $user === false ? null : $user;
}

function username_exists(PDO $pdo, string $userName): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM USER WHERE userName = :userName');
    $statement->execute([':userName' => $userName]);

    return $statement->fetchColumn() !== false;
}

/**
 * Replace a user's password hash (used to upgrade old hashes at login).
 */
function update_password_hash(PDO $pdo, int $userId, string $hash): void
{
    $statement = $pdo->prepare('UPDATE USER SET password = :password WHERE userId = :userId');
    $statement->execute([':password' => $hash, ':userId' => $userId]);
}

/**
 * All ACCOUNT rows owned by a user. The userId always comes from the
 * session (require_login), never from the URL or a form, so a customer can
 * only ever see their own accounts.
 */
function find_accounts_for_user(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT accountId, userId, accountType, points
         FROM ACCOUNT
         WHERE userId = :userId
         ORDER BY accountId'
    );
    $statement->execute([':userId' => $userId]);

    return $statement->fetchAll();
}

/**
 * The rewards account used for redemption: the user's first account.
 * (cust-add.php creates exactly one ACCOUNT for each new customer.)
 */
function find_rewards_account(PDO $pdo, int $userId): ?array
{
    $accounts = find_accounts_for_user($pdo, $userId);

    return $accounts[0] ?? null;
}

/**
 * Create a Customer: one USER row and its ACCOUNT row, in one transaction,
 * so a USER is never left without an ACCOUNT (or the reverse).
 *
 * $data comes from validate_customer(); the password is still plain text
 * here and is hashed before it reaches the database.
 * Returns the new userId.
 */
function create_customer(PDO $pdo, array $data): int
{
    $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            'INSERT INTO USER (userName, password, firstName, lastName, role)
             VALUES (:userName, :password, :firstName, :lastName, :role)'
        );
        $statement->execute([
            ':userName'  => $data['userName'],
            ':password'  => $passwordHash,
            ':firstName' => $data['firstName'],
            ':lastName'  => $data['lastName'],
            ':role'      => 'Customer',
        ]);
        $userId = (int) $pdo->lastInsertId();

        $statement = $pdo->prepare(
            'INSERT INTO ACCOUNT (userId, accountType, points)
             VALUES (:userId, :accountType, :points)'
        );
        $statement->execute([
            ':userId'      => $userId,
            ':accountType' => $data['accountType'],
            ':points'      => $data['points'],
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $userId;
}
