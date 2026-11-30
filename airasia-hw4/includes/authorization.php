<?php
/**
 * Role-based authorization (reusable role checking).
 *
 * The AirAsia system has two roles, stored in USER.role:
 *   Admin    - manages gift cards and adds customers
 *   Customer - views their own profile/points and redeems gift cards
 *
 * Use after require_login():
 *
 *     $user = require_login($pdo);
 *     require_role($user, [ROLE_ADMIN]);
 *
 * Hiding a navigation link is not enough. require_role() runs on the server
 * for every request, so typing an Admin-only URL directly is still denied.
 */

const ROLE_ADMIN    = 'Admin';
const ROLE_CUSTOMER = 'Customer';

/**
 * Permission matrix: which roles may use each feature.
 *
 * Note: the requirements document lists Admin as well as Customer for
 * "Redeem gift cards". HW4 defines redemption and the customer profile as
 * Customer-only workflows (Part 6, Part 7, grading rubric), so this
 * application follows the HW4 rules for those two features.
 */
const PERMISSIONS = [
    'view_cards'    => [ROLE_ADMIN, ROLE_CUSTOMER],
    'add_card'      => [ROLE_ADMIN],
    'update_card'   => [ROLE_ADMIN],
    'delete_card'   => [ROLE_ADMIN],
    'add_customer'  => [ROLE_ADMIN],
    'view_profile'  => [ROLE_CUSTOMER],
    'redeem_card'   => [ROLE_CUSTOMER],
];

function has_role(array $user, array $allowedRoles): bool
{
    return in_array($user['role'] ?? null, $allowedRoles, true);
}

/**
 * True when the user may use a feature from PERMISSIONS.
 * Used by pages and by the navigation to decide which links to show.
 */
function can(array $user, string $permission): bool
{
    return has_role($user, PERMISSIONS[$permission] ?? []);
}

/**
 * Deny the request with HTTP 403 and stop, unless the user has one of the
 * allowed roles.
 */
function require_role(array $user, array $allowedRoles): void
{
    if (!has_role($user, $allowedRoles)) {
        deny_access($user);
    }
}

function require_permission(array $user, string $permission): void
{
    require_role($user, PERMISSIONS[$permission] ?? []);
}

/**
 * Show an "Access denied" page (HTTP 403) and stop processing.
 */
function deny_access(array $user): void
{
    http_response_code(403);

    $pageTitle   = 'Access Denied';
    $currentPage = '';
    require __DIR__ . '/header.php';
    require __DIR__ . '/nav.php';
    ?>
    <main class="page">
        <section class="panel">
            <h1>Access Denied</h1>
            <p class="alert alert-error" role="alert">
                Your account (<?= h($user['role']) ?>) does not have permission to open this page.
            </p>
            <div class="button-row">
                <a class="button" href="card-list.php">Return to Gift Card List</a>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}
