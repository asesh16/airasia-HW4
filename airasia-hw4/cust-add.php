<?php
// Use case: Add a customer (Admin only)
// Requirements document: "Upon submission, show the user information."
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/authorization.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login($pdo);
require_permission($user, 'add_customer');

$errors = [];
// The password fields are never refilled, so the plain text password is
// never sent back to the browser.
$formValues = ['userName' => '', 'firstName' => '', 'lastName' => '', 'accountType' => '', 'points' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    // 1. Validate submitted values on the server.
    $result = validate_customer($_POST);
    $errors = $result['errors'];

    // 2. Confirm that the username is not already in use.
    if ($errors === [] && username_exists($pdo, $result['data']['userName'])) {
        $errors['userName'] = 'That username is already in use. Please choose another.';
    }

    if ($errors === []) {
        try {
            // 3-5. Hash the password and insert USER + ACCOUNT (prepared statements, one transaction).
            $newUserId = create_customer($pdo, $result['data']);

            // 6. Post/Redirect/Get to the confirmation, so a refresh cannot add the customer twice.
            header('Location: cust-add.php?created=' . $newUserId, true, 303);
            exit;
        } catch (PDOException $e) {
            // The UNIQUE constraint on USER.userName also catches a duplicate
            // that was added between the check above and the insert.
            if (!str_contains($e->getMessage(), 'UNIQUE')) {
                throw $e;
            }
            $errors['userName'] = 'That username is already in use. Please choose another.';
        }
    }

    foreach ($formValues as $field => $unused) {
        $formValues[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
    }
}

// Confirmation view: show the new customer's information (never the password).
$created = null;
$createdAccounts = [];
$createdId = validate_card_id($_GET['created'] ?? null);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $createdId !== null) {
    $created = find_user_by_id($pdo, $createdId);
    if ($created !== null && $created['role'] === ROLE_CUSTOMER) {
        $createdAccounts = find_accounts_for_user($pdo, $createdId);
    } else {
        $created = null;
    }
}

$fieldError = function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '';
};

$pageTitle   = $created ? 'Customer Added' : 'Add Customer';
$currentPage = 'cust-add';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>
    <main class="page">
        <?php if ($created !== null): ?>
            <section class="panel">
                <h1>Customer Added</h1>
                <p class="alert alert-success" role="status">
                    The customer account was created. The password was saved as a secure hash and is not shown.
                </p>

                <h2>User Information</h2>
                <dl class="card-details">
                    <div><dt>User ID:</dt><dd><?= h($created['userId']) ?></dd></div>
                    <div><dt>Username:</dt><dd><?= h($created['userName']) ?></dd></div>
                    <div><dt>First Name:</dt><dd><?= h($created['firstName']) ?></dd></div>
                    <div><dt>Last Name:</dt><dd><?= h($created['lastName']) ?></dd></div>
                    <div><dt>Role:</dt><dd><?= h($created['role']) ?></dd></div>
                </dl>

                <?php foreach ($createdAccounts as $account): ?>
                    <h2>Rewards Account</h2>
                    <dl class="card-details">
                        <div><dt>Account ID:</dt><dd><?= h($account['accountId']) ?></dd></div>
                        <div><dt>Account Type:</dt><dd><?= h($account['accountType']) ?></dd></div>
                        <div><dt>Points:</dt><dd><?= h(format_points($account['points'])) ?></dd></div>
                    </dl>
                <?php endforeach; ?>

                <div class="button-row">
                    <a class="button" href="cust-add.php">Add Another Customer</a>
                    <a href="card-list.php">Return to Gift Card List</a>
                </div>
            </section>
        <?php else: ?>
            <section class="panel form-panel">
                <h1>Add Customer</h1>
                <p class="form-intro">Creates a Customer login and the customer's rewards account.</p>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-error" role="alert">
                        <p><strong>Please fix the following and submit again:</strong></p>
                        <ul>
                            <?php foreach ($errors as $message): ?>
                                <li><?= h($message) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="cust-add.php" autocomplete="off">
                    <?= csrf_field() ?>

                    <div class="form-field">
                        <label for="firstName">First Name</label>
                        <input id="firstName" name="firstName" type="text" maxlength="<?= PERSON_NAME_MAX_LENGTH ?>"
                               value="<?= h($formValues['firstName']) ?>" required<?= $fieldError('firstName') ?>>
                        <?php if (isset($errors['firstName'])): ?>
                            <p id="firstName-error" class="field-error"><?= h($errors['firstName']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="lastName">Last Name</label>
                        <input id="lastName" name="lastName" type="text" maxlength="<?= PERSON_NAME_MAX_LENGTH ?>"
                               value="<?= h($formValues['lastName']) ?>" required<?= $fieldError('lastName') ?>>
                        <?php if (isset($errors['lastName'])): ?>
                            <p id="lastName-error" class="field-error"><?= h($errors['lastName']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="userName">Username</label>
                        <input id="userName" name="userName" type="text" autocomplete="off"
                               minlength="<?= USERNAME_MIN_LENGTH ?>" maxlength="<?= USERNAME_MAX_LENGTH ?>"
                               pattern="[A-Za-z0-9._\-]+" aria-describedby="userName-hint"
                               value="<?= h($formValues['userName']) ?>" required<?= $fieldError('userName') ?>>
                        <p id="userName-hint" class="field-hint">3&ndash;30 letters, numbers, dots, dashes, or underscores.</p>
                        <?php if (isset($errors['userName'])): ?>
                            <p id="userName-error" class="field-error"><?= h($errors['userName']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password"
                               minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="<?= PASSWORD_MAX_LENGTH ?>"
                               required<?= $fieldError('password') ?>>
                        <?php if (isset($errors['password'])): ?>
                            <p id="password-error" class="field-error"><?= h($errors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="confirmPassword">Confirm Password</label>
                        <input id="confirmPassword" name="confirmPassword" type="password" autocomplete="new-password"
                               minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="<?= PASSWORD_MAX_LENGTH ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="accountType">Account Type</label>
                        <select id="accountType" name="accountType" required<?= $fieldError('accountType') ?>>
                            <option value="" disabled<?= $formValues['accountType'] === '' ? ' selected' : '' ?>>Select an account type</option>
                            <?php foreach (ACCOUNT_TYPES as $type): ?>
                                <option value="<?= h($type) ?>"<?= $formValues['accountType'] === $type ? ' selected' : '' ?>><?= h($type) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['accountType'])): ?>
                            <p id="accountType-error" class="field-error"><?= h($errors['accountType']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="points">Starting Points</label>
                        <input id="points" name="points" type="number" min="0" max="<?= STARTING_POINTS_MAX ?>" step="1"
                               value="<?= h($formValues['points']) ?>" required<?= $fieldError('points') ?>>
                        <?php if (isset($errors['points'])): ?>
                            <p id="points-error" class="field-error"><?= h($errors['points']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="button-row">
                        <button type="submit">Add Customer</button>
                        <a href="card-list.php">Cancel</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
