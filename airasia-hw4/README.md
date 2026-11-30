# AirAsia Rewards Redemption System (HW4)

A PHP + SQLite (PDO) application for the AirAsia Rewards Redemption System.
HW3 built Gift Card management (full CRUD). HW4 adds:

- secure login with `password_hash()` / `password_verify()`
- session protection on every page except Login
- role-based authorization (Admin and Customer) enforced on the server
- Admin-only "Add Customer"
- a Customer profile showing the account's reward points
- gift card redemption that uses a PDO transaction

## Running the app in GitHub Codespaces

1. Open the repository in a Codespace.
2. In the terminal, start PHP's built-in web server from the project root:

   ```bash
   php -S 0.0.0.0:8000
   ```

3. Open the forwarded port 8000 (Ports tab → globe icon). Every page
   redirects to `login.php` until you log in.
4. Run the validation tests in the terminal with `php tests/validation-tests.php`,
   or in the browser at `/tests/validation-tests.php` (after logging in).

### Test accounts

| Role     | Username | Password   | Starting points |
|----------|----------|------------|-----------------|
| Admin    | `bsmith` | `mysecret` | 0 (Admin account) |
| Customer | `pjones` | `acrobat`  | 12,500 (Gold) |
| Customer | `mlee`   | `rewards123` | 4,800 (Silver) |
| Customer | `kchan`  | `rewards123` | 30,250 (Platinum) |
| Customer | `rtan`   | `rewards123` | 900 (Standard) |

Only password **hashes** are stored in the database (`USER.password`). The
plain text passwords above exist only in this README and in a comment in
`seed.sql`, so the instructor can log in. Usernames are not case-sensitive.

### Rebuilding the database

`database/rewards.db` is included and already contains the seed data. To
reset it to the original users, accounts, and gift cards with no redemptions:

```bash
rm -f database/rewards.db
sqlite3 database/rewards.db < database/schema.sql
sqlite3 database/rewards.db < database/seed.sql
```

## Project structure

```
├── index.php                 Redirects to card-list.php (then Login if needed)
├── login.php                 Login form (public)            - POSTs to authenticate.php
├── authenticate.php          Checks credentials (public)    - prepared query + password_verify
├── logout.php                Ends the session (POST + CSRF token)
├── card-list.php             View a list of gift cards       (Admin, Customer)
├── card-details.php          View details of one gift card   (Admin, Customer)
├── card-add.php              Add a gift card                 (Admin)
├── card-update.php           Update a gift card              (Admin)
├── card-delete.php           Delete a gift card              (Admin)
├── cust-add.php              Add a customer                  (Admin)
├── customer-profile.php      Own profile and points          (Customer)
├── redeem.php                Choose a card and confirm       (Customer)
├── process-redemption.php    Redeem in a transaction; success / unsuccessful page (Customer)
├── includes/
│   ├── header.php            Document setup, stylesheet link, site title
│   ├── nav.php               Role-based navigation + signed-in user + Log Out button
│   ├── footer.php            Common closing content
│   ├── db.php                PDO connection + USER / ACCOUNT / GIFTCARD queries
│   ├── auth.php              Sessions: start, login, require_login(), logout, CSRF
│   ├── authorization.php     Roles: permission matrix, can(), require_permission(), 403 page
│   ├── redemption.php        redeem_gift_card() transaction + redemption queries
│   ├── validation.php        Gift card + customer validation, h() escaping
│   ├── helpers.php           Card image lookup and number formatting
│   └── card-form.php         Gift Card form shared by add and update
├── database/
│   ├── schema.sql            Creates USER, ACCOUNT, GIFTCARD, REDEMPTION
│   ├── seed.sql              5 USER, 5 ACCOUNT, 20 GIFTCARD rows (REDEMPTION empty)
│   └── rewards.db            SQLite database built from the two scripts
├── tests/
│   └── validation-tests.php  Validation + password-hash test harness (PASS/FAIL)
├── css/styles.css
├── images/
├── README.md
├── test-report.md
└── ai-use.txt
```

## Database

Table and column names follow the AirAsia Requirements Document.
Foreign keys are enforced (`PRAGMA foreign_keys = ON` in `includes/db.php`).

```
USER 1 ──< ACCOUNT 1 ──< REDEMPTION >── 1 GIFTCARD
```

**USER**

| Attribute | Type         | Notes |
|-----------|--------------|-------|
| userId    | INTEGER      | Primary key, auto-increment |
| userName  | VARCHAR(100) | Not null, unique (case-insensitive) |
| password  | VARCHAR(100) | Not null; a `password_hash()` value (60-character bcrypt hash), never plain text |
| firstName | VARCHAR(100) | Not null |
| lastName  | VARCHAR(100) | Not null |
| role      | VARCHAR(100) | Not null; `Admin` or `Customer` |

**ACCOUNT**

| Attribute   | Type         | Notes |
|-------------|--------------|-------|
| accountId   | INTEGER      | Primary key, auto-increment |
| userId      | INTEGER      | Not null; foreign key → USER.userId |
| accountType | VARCHAR(100) | Not null |
| points      | INTEGER      | Not null; available reward points, cannot go below 0 |

**GIFTCARD**

| Attribute | Type          | Notes |
|-----------|---------------|-------|
| cardId    | INTEGER       | Primary key, auto-increment |
| cardName  | VARCHAR(100)  | Not null |
| cardType  | VARCHAR(100)  | Not null; one of the allowed types |
| cardValue | FLOAT         | Not null; greater than 0 |
| points    | INTEGER       | Not null; points required, greater than 0 |

**REDEMPTION**

| Attribute      | Type         | Notes |
|----------------|--------------|-------|
| redeemId       | INTEGER      | Primary key, auto-increment |
| date           | VARCHAR(100) | Not null; `YYYY-MM-DD HH:MM:SS` (server time, UTC by default) |
| accountId      | INTEGER      | Not null; foreign key → ACCOUNT.accountId |
| cardId         | INTEGER      | Not null; foreign key → GIFTCARD.cardId |
| pointsRedeemed | INTEGER      | Not null; points deducted for this redemption |

A gift card that has already been redeemed cannot be deleted
(`ON DELETE RESTRICT`), so redemption history always points to a real card.
`card-delete.php` explains this to the Admin instead of failing.

## Security design

### Authentication (`login.php`, `authenticate.php`, `includes/auth.php`)

- The login form POSTs to `authenticate.php` with a CSRF token.
- The user is found with a **prepared statement** on `userName`. The password
  never appears in SQL. It is checked only with `password_verify()`.
- On failure the user sees one general message, "Invalid username or
  password", whether the username or the password was wrong. A dummy
  `password_verify()` runs for unknown usernames, so response timing doesn't
  reveal which usernames exist either.
- On success, `login_session()` calls `session_regenerate_id(true)` (this
  prevents session fixation) and stores only `user_id`, `username`, `role`,
  `last_activity`, and a new CSRF token. The user is then forwarded to
  `card-list.php`, as the requirements document specifies.
- Session cookie: `httponly`, `samesite=Lax`, `secure` when served over HTTPS,
  and strict session-id mode.

### Session protection

Every page except `login.php` and `authenticate.php` starts with:

```php
require_once __DIR__ . '/includes/auth.php';
$user = require_login($pdo);
```

`require_login()` redirects unauthenticated visitors to `login.php` and calls
`exit`, so no protected content is sent. It also ends sessions after 20
minutes of inactivity. On every request it reloads the user from the USER
table, so the role is never taken from the browser.

### Logout (`logout.php`)

The navigation's **Log Out** button POSTs with a CSRF token. `logout_session()`
clears `$_SESSION`, expires the session cookie, and calls `session_destroy()`.
The user is then redirected to `login.php`. Opening `logout.php` with GET only
shows a confirmation button.

### Authorization (`includes/authorization.php`)

| Function | Admin | Customer | Enforced in |
|----------|-------|----------|-------------|
| View Gift Card List and Gift Card Details | Yes | Yes | `card-list.php`, `card-details.php` |
| Add / Update / Delete Gift Cards | Yes | No | `card-add.php`, `card-update.php`, `card-delete.php` |
| Add Customers | Yes | No | `cust-add.php` |
| View own profile and account points | No | Yes | `customer-profile.php` |
| Redeem Gift Cards | No | Yes | `redeem.php`, `process-redemption.php` |

- Each page calls `require_permission($user, '...')` right after
  `require_login()`. A user without the role gets an **HTTP 403 Access
  Denied** page before any data is read or changed. This applies to GET and
  POST requests, so typing an Admin URL or posting a hand-made form is
  blocked.
- The navigation and page buttons use `can()` to show only links allowed for
  the role. This is for convenience only; it isn't the security control.
- **Ownership:** the profile, redemption, and redemption-confirmation pages
  identify the customer **only from the session**. They read no user or
  account id from the URL or form. The redemption confirmation query includes
  `ACCOUNT.userId = :userId`, so changing `redeem_id` in the URL returns 404
  for another customer's redemption.
- **Role decision:** the requirements document lists Admin as well as Customer
  for "Redeem gift cards". The HW4 assignment defines redemption and the
  profile as **Customer-only** workflows (Parts 6–7 and the grading rubric), so
  this app follows HW4 for those two features.
- **CSRF:** every state-changing form (login, logout, add/update/delete card,
  add customer, redeem) includes a CSRF token. A missing or wrong token gets
  HTTP 403 before anything runs.

### Add Customer (`cust-add.php`)

1. Validates every field on the server (`validate_customer()`): username,
   first and last name, password and confirmation, account type, and
   starting points.
2. Checks that the username isn't already in use. The `UNIQUE` constraint on
   `USER.userName` is a second safeguard.
3. Hashes the password with `password_hash($password, PASSWORD_DEFAULT)`.
4. Inserts the USER row (role `Customer`) and its ACCOUNT row with prepared
   statements, in **one transaction** (`create_customer()` in `includes/db.php`).
5. Redirects to a confirmation showing the new user's information, as the
   requirements document asks: "Upon submission, show the user information".
   The password is never displayed, refilled into the form, or stored as text.

### Redemption (`redeem.php` → `process-redemption.php` → `includes/redemption.php`)

1. `redeem.php` lists the gift cards with the customer's balance.
   `redeem.php?card_id=N` shows the card's name, value, points required, and
   the balance after redemption, plus a **Confirm Redemption** button.
2. `process-redemption.php` (POST + CSRF) calls `redeem_gift_card($pdo, $userId, $cardId)`.
   `$userId` comes from the session. Inside one PDO transaction it:
   - finds the customer's ACCOUNT by session `userId`
   - retrieves the GIFTCARD with a prepared statement and confirms it exists
   - confirms `ACCOUNT.points >= GIFTCARD.points`
   - inserts the REDEMPTION row
   - runs `UPDATE ACCOUNT SET points = points - :required WHERE accountId = :id AND points >= :required`
     and requires that exactly one row changed
   - commits

   If any step fails or throws, it calls `rollBack()`, so points are never
   deducted without a REDEMPTION record (and the reverse).
3. **Success:** the customer is redirected to `process-redemption.php?redeem_id=N`.
   That page shows the redeemed card and the updated point balance. Refreshing
   it cannot redeem the card twice.
4. **Insufficient points:** the transaction is rolled back before any write,
   and the "Redemption Unsuccessful" page shows how many more points are
   needed. No REDEMPTION row is created and no points change.

## Validation rules (`includes/validation.php`)

| Field           | Rule |
|-----------------|------|
| Card Name       | Required, cannot be only spaces, at most 100 characters |
| Card Type       | Must exactly match one of: Food and Beverage, Shopping, Entertainment, Travel, Other |
| Card Value      | Positive number, at most 2 decimal places, at most $10,000 |
| Points Required | Positive whole number, at most 1,000,000 |
| card_id / ids   | Positive whole number (digits only); anything else is rejected before any query runs |
| Username        | 3–30 letters, numbers, `.`, `-`, `_`; stored in lower case; must be unique |
| First / Last Name | Required, at most 100 characters |
| Password        | 8–72 characters; must match Confirm Password; never echoed back |
| Account Type    | One of: Standard, Silver, Gold, Platinum |
| Starting Points | Whole number from 0 to 10,000,000 |

Every query that uses form, URL, or session values is a PDO prepared
statement. Every value displayed from a form or the database is escaped with
`htmlspecialchars()` through the `h()` helper.

## Use Case Traceability

Use case names follow the requirements document. "Log out" and "View customer
profile and points" come from the HW4 assignment.

| Requirements document use case | PHP page or pages | Database table or tables | Test evidence |
|--------------------------------|-------------------|--------------------------|---------------|
| View a list of gift cards | `card-list.php` | GIFTCARD (ACCOUNT for a Customer's balance) | All 20 cards listed with image, name, and points, linking to details (T02). Login required (T12). |
| View details of one gift card | `card-details.php` | GIFTCARD | All attributes match the database. Invalid ids are handled safely (T03, T08). Update/Delete links are shown only to Admin (T10). |
| Add data for a new gift card | `card-add.php` (+ `includes/card-form.php`) | GIFTCARD | Admin adds a card; invalid data is rejected (T04, T07). Customer gets 403 (T13). |
| Update data for one gift card | `card-update.php` (+ `includes/card-form.php`) | GIFTCARD | Admin updates a prepopulated form (T05). Customer gets 403 (T13). |
| Delete a card | `card-delete.php` | GIFTCARD, REDEMPTION (restrict) | Admin deletes after a POST confirmation (T06). Customer gets 403 (T13). A redeemed card cannot be deleted (T19). |
| Login | `login.php`, `authenticate.php` | USER | Successful login with the required Admin (`bsmith`) and Customer (`pjones`) accounts (T09, T10). Invalid logins fail with one general message (T11). |
| Log out of the system | `logout.php` | Session only | User is returned to the Login page and cannot reopen a protected page (T17). |
| Add a customer | `cust-add.php` | USER, ACCOUNT | New customer is created with a hashed password and shown on a confirmation; duplicate usernames and invalid data are rejected (T14). |
| View customer profile and points | `customer-profile.php` | USER, ACCOUNT, REDEMPTION, GIFTCARD | Customer sees only their own account information, even with altered URL parameters (T18). Admin gets 403 (T09). |
| Redeem gift cards | `redeem.php`, `process-redemption.php` (+ `includes/redemption.php`) | ACCOUNT, GIFTCARD, REDEMPTION | Successful redemption inserts a record and reduces points (T15). Insufficient points change nothing (T16). A forced failure rolls back (T20). |

Full test steps and results are in [test-report.md](test-report.md).
