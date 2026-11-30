# Test Report – AirAsia Rewards Redemption System (HW3 + HW4)

- **Part 1 (T01–T08):** HW3 Gift Card CRUD tests, summarized.
- **Part 2 (T09–T20):** HW4 authentication, authorization, Add Customer, and redemption tests.
- **HW4 regression check:** with the HW4 code, T02–T08 were repeated while logged in as the Admin `bsmith`, and all still pass (see T21).

# Part 1 – HW3 Gift Card CRUD (summary)

These tests were run for HW3 on 2026-11-15. Full steps were in the HW3
submission. T21 confirms they still pass with the HW4 code, logged in as the
Admin `bsmith`.

| Test ID | Test                                  | What was checked                                                                                                        | Status |
| ------- | ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- | ------ |
| T01     | Validation test harness               | Every valid and invalid Gift Card input and `card_id` case got the expected result, and no database rows changed        | PASS   |
| T02     | View Gift Card List                   | All 20 cards are listed with image, name, and points, each linked to its details page; special characters are escaped   | PASS   |
| T03     | View Gift Card Details                | Card 12 (Spotify) matched its database row, with Update, Delete, and Return links                                       | PASS   |
| T04     | Add Gift Card                         | `Grab Ride` was added, the user was redirected to the list with a success message, and the new row was in GIFTCARD      | PASS   |
| T05     | Update Gift Card                      | The form was prepopulated; saving updated the row and showed the details page                                           | PASS   |
| T06     | Delete Gift Card                      | GET only shows a confirmation; a POST confirmation deleted the card                                                     | PASS   |
| T07     | Invalid or altered input handling     | Server-side errors appeared for each bad field, no row was added, script text was escaped, and array input was rejected | PASS   |
| T08     | Invalid Gift Card identifier handling | Malformed ids returned 400, unknown ids returned 404, and nothing changed                                               | PASS   |

## HW3 defects found and fixed

| #   | Problem                                                                                                                                                                                                                          | Fix                                                                                                                        | Retest                                                                                                                                                                                              |
| --- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | In the first draft of the shared Gift Card form, the `<form>` tag had `novalidate`, which turned off the browser's own checks (`required`, `min`, `step`). Server-side validation still worked, but users lost instant feedback. | Removed `novalidate` so the browser checks run first, and kept full server-side validation for altered requests.           | The rendered `card-add.php` HTML has no `novalidate`, and the inputs carry `required`, `min`, and `step` attributes. The altered requests in T07 still received the server error messages. PASS     |
| 2   | If `database/rewards.db` is missing, PDO's SQLite driver silently creates an empty database file, and pages then fail with "no such table".                                                                                      | `includes/db.php` checks that the database file exists before connecting and shows a message explaining how to rebuild it. | Renamed the database file and loaded `card-list.php`. It returned HTTP 500 with the rebuild instructions, and no empty `rewards.db` was created. Restored the file, and the page returned 200. PASS |

---

# Part 2 – HW4 Security, Authorization, and Redemption

**Test date:** 2026-11-29
**Environment:** PHP 8.5 built-in web server (`php -S`), SQLite 3.43, PDO SQLite
**Starting data:** `database/rewards.db` freshly built from the HW4 `schema.sql` + `seed.sql`
(5 USER, 5 ACCOUNT, 20 GIFTCARD, 0 REDEMPTION rows). It was rebuilt again after testing,
so the submitted database contains only seed data.

These tests were run with `curl` scripts that act like a browser. Each
script used a cookie jar for the session and copied the CSRF token from the
form, just as a browser submits it. Database results were confirmed with
`sqlite3`. The page text quoted below is from the HTML the server returned.
The status codes below are the HTTP response codes.

## Summary

| Test ID | Test                                                        | Status |
| ------- | ----------------------------------------------------------- | ------ |
| T09     | Admin login                                                 | PASS   |
| T10     | Customer login                                              | PASS   |
| T11     | Invalid login                                               | PASS   |
| T12     | Unauthenticated page access                                 | PASS   |
| T13     | Customer attempts Admin page access                         | PASS   |
| T14     | Add Customer                                                | PASS   |
| T15     | Successful redemption                                       | PASS   |
| T16     | Insufficient point redemption                               | PASS   |
| T17     | Logout                                                      | PASS   |
| T18     | Customer cannot view another customer's data                | PASS   |
| T19     | CSRF and altered redemption requests                        | PASS   |
| T20     | Transaction rollback on a failed deduction                  | PASS   |
| T21     | HW3 Gift Card CRUD still works (Admin) + validation harness | PASS   |

---

## T09 – Admin login

**Steps and input**

1. Open `login.php` and note the `PHPSESSID` cookie value.
2. Enter username `bsmith` and password `mysecret`, then click **Login**.
3. Check the navigation, then try `customer-profile.php` and `redeem.php`.

**Expected result**

- Login succeeds and the user is forwarded to `card-list.php`.
- The session id changes after login (`session_regenerate_id(true)`).
- The navigation shows the Admin links (Add Gift Card, Add Customer) and no Customer-only links.
- Customer-only pages are denied.

**Actual result**

- `authenticate.php` returned 303 → `card-list.php`.
- The `PHPSESSID` value after login differed from the one before login. The cookie was marked HttpOnly.
- The page showed "Signed in as **bsmith** (Admin)", with links to `card-add.php` and `cust-add.php` and no Redeem or Profile links.
- `customer-profile.php` and `redeem.php` returned 403 Access Denied.

**Status:** PASS

---

## T10 – Customer login

**Steps and input**

1. Log in with username `PJones` (mixed case, to check that the username is not case-sensitive) and password `acrobat`.
2. Check the navigation, the Gift Card List, and `card-details.php?card_id=10`.

**Expected result**

- Login succeeds and the user is forwarded to `card-list.php`.
- The Customer links (Redeem Gift Card, My Profile & Points) appear. The Admin links (Add Gift Card, Add Customer, Update, Delete) do not.

**Actual result**

- Login returned 303 → `card-list.php`.
- The page showed "Signed in as **pjones** (Customer)" and "Your available points: **12,500**".
- The navigation had Redeem Gift Card and My Profile & Points, with no `card-add.php` or `cust-add.php` links.
- The details page showed "Redeem This Gift Card" and no Update or Delete links.

**Status:** PASS

---

## T11 – Invalid login

**Steps and input**

1. Log in as `bsmith` with password `wrong`.
2. Log in as `nobody` with password `mysecret`.
3. Log in as `bsmith'--` with password `x` (SQL injection attempt).
4. POST to `authenticate.php` without the CSRF token.
5. Open `authenticate.php` directly with GET.

**Expected result**

- Each attempt fails, and no session is created.
- The same general message is shown for a wrong username and a wrong password.
- A request without a CSRF token is rejected.

**Actual result**

- Steps 1–3 redirected back to `login.php`, which showed "Invalid username or password. Please try again." for both a wrong password and an unknown username.
- `card-list.php` still redirected to Login afterwards.
- Step 3 was treated as an ordinary unknown username. The prepared statement prevented injection.
- Step 4 returned 403.
- Step 5 redirected to `login.php`.

**Status:** PASS

---

## T12 – Unauthenticated page access

**Steps and input**

1. With no session cookie, request each of these pages directly:
   - `card-list.php`
   - `card-details.php?card_id=1`
   - `card-add.php`
   - `card-update.php?card_id=1`
   - `card-delete.php?card_id=1`
   - `cust-add.php`
   - `customer-profile.php`
   - `redeem.php`
   - `process-redemption.php` (GET and POST)
   - `tests/validation-tests.php`
2. Check the response body of `card-list.php`.

**Expected result**

- Every page redirects to `login.php`, and no protected content is sent.

**Actual result**

- Every page returned 303 → `login.php`.
- `index.php` returned 302 → `card-list.php`, which then returned 303 → `login.php`.
- The `card-list.php` response body did not contain "Gift Card List", because `exit` runs right after the redirect.

**Status:** PASS

---

## T13 – Customer attempts Admin page access

**Steps and input**

1. Log in as `pjones`.
2. Type these Admin-only URLs directly:
   - `card-add.php`
   - `card-update.php?card_id=1`
   - `card-delete.php?card_id=1`
   - `cust-add.php`
3. Send hand-made POSTs, each with a valid CSRF token:
   - `card-delete.php` with `card_id=1&confirm=yes`
   - `cust-add.php` with a new user `hacker` and 99,999 points
   - `card-add.php` with a new card

**Expected result**

- Every request is denied with HTTP 403 and an "Access Denied" page.
- No database rows are added, changed, or deleted.

**Actual result**

- All four URLs and all three POSTs returned 403 with "Access Denied". The message read "Your account (Customer) does not have permission to open this page."
- GIFTCARD still had 20 rows and USER still had 5 rows.

**Status:** PASS

---

## T14 – Add Customer

**Steps and input**

1. Log in as `bsmith` and open **Add Customer**.
2. Submit:
   - First Name `Nina`, Last Name `Garcia`
   - Username `NGarcia`
   - Password and Confirm Password `Welcome2026`
   - Account Type `Silver`, Starting Points `2000`
3. Check the database.
4. Submit the username `ngarcia` again.
5. Submit invalid data:
   - Username `a b`, blank First Name
   - Password `short`
   - Account Type `Diamond` (altered form)
   - Starting Points `-1`
6. Log out, then log in as `ngarcia` / `Welcome2026`.

**Expected result**

- A USER row with role Customer and a hashed password is created, along with its ACCOUNT row.
- The confirmation shows the user information but not the password.
- Duplicate and invalid submissions are rejected with field messages, and nothing is inserted.
- The new customer can log in.

**Actual result**

- The POST returned 303 → `cust-add.php?created=6`, which showed "Customer Added" with:
  - User ID 6, Username `ngarcia`, Nina Garcia, Role Customer
  - Account Type Silver, Points 2,000
- The page HTML did not contain `Welcome2026`.
- The database had USER row `6|ngarcia|$2y$12$...|60|Customer` (the password column holds a 60-character bcrypt hash, not the plain text) and ACCOUNT row `6|6|Silver|2000`.
- Step 4 showed "That username is already in use. Please choose another."
- Step 5 showed these messages:
  - "First Name is required."
  - "Username can contain only letters, numbers, dots, dashes, and underscores."
  - "Password must be at least 8 characters."
  - "Account Type must be one of: Standard, Silver, Gold, Platinum."
  - "Starting Points cannot be negative."
- USER still had 6 rows after steps 4 and 5.
- Step 6 succeeded, and the profile showed 2,000 available points.

**Status:** PASS

---

## T15 – Successful redemption

**Steps and input**

1. Log in as `pjones` (starting balance 12,500).
2. Open **Redeem Gift Card** and select **IKEA** (`redeem.php?card_id=10`).
3. Check the confirmation details, then click **Confirm Redemption**.
4. Refresh the success page.
5. Check the database.

**Expected result**

- The confirmation shows the card name, value, points required, and balance after redemption.
- After confirming, a REDEMPTION row is created and ACCOUNT points drop by exactly 9,500.
- The success page shows the redeemed card and the new balance.
- Refreshing the page does not redeem the card again.

**Actual result**

- The confirmation showed Gift Card IKEA, Card Value $100.00, Points Required 9,500, and Points After Redemption 3,000.
- The POST returned 303 → `process-redemption.php?redeem_id=1`, which showed "Redemption Successful", Gift Card IKEA, and Current Point Balance **3,000**.
- The database had `ACCOUNT.points` for userId 2 at 3000 (was 12500) and REDEMPTION row `1|2026-11-30 03:09:46|2|10|9500` (redeemId, date, accountId, cardId, pointsRedeemed).
- After refreshing, the REDEMPTION count was still 1.

**Status:** PASS

---

## T16 – Insufficient point redemption

**Steps and input**

1. As `pjones` (balance 3,000 after T15), open `redeem.php?card_id=18` (**Booking.com**, 9,800 points).
2. Click **Confirm Redemption**.
3. Check the database.

**Expected result**

- The confirmation page warns that more points are needed.
- After submitting, the "Redemption Unsuccessful" page explains the shortfall.
- No REDEMPTION row is created and the points do not change.

**Actual result**

- The confirmation page showed "You need 6,800 more points to redeem this card."
- After submitting, the page showed "Redemption Unsuccessful". It said there were not enough points and no points were deducted, and listed Points Required 9,800, Your Available Points 3,000, and Points Still Needed 6,800.
- `ACCOUNT.points` stayed at 3000 and the REDEMPTION count stayed at 1.

**Status:** PASS

---

## T17 – Logout

**Steps and input**

1. While logged in as `pjones`, click **Log Out** in the navigation (POST with CSRF token).
2. Request `customer-profile.php` again with the same cookie.
3. Open `logout.php` directly with GET while logged in.

**Expected result**

- Session values are cleared, the session is destroyed, and the user returns to the Login page.
- Protected pages cannot be reopened.

**Actual result**

- The POST returned 303 → `login.php?logged_out=1`, which showed "You have been logged out."
- `customer-profile.php` then returned 303 → `login.php`.
- A GET to `logout.php` showed a "Log Out" confirmation button (200) and did not log the user out without a POST.

**Status:** PASS

---

## T18 – Customer cannot view another customer's data

**Steps and input**

1. As `pjones`, open `customer-profile.php?userId=4&accountId=4&user_id=4`. User 4 (`kchan`) has 30,250 points.
2. As `mlee`, open `process-redemption.php?redeem_id=1`, which is pjones's redemption.
3. As `bsmith` (Admin), open `customer-profile.php`.

**Expected result**

- The URL parameters are ignored, and only the logged-in customer's own data is shown.
- Another customer's redemption is not shown.
- The Admin is denied, because the profile is Customer-only.

**Actual result**

- Step 1 showed Username `pjones` and Available Points 12,500 (pjones's own data, not kchan's).
- Step 2 returned 404 "That redemption was not found." The query requires `ACCOUNT.userId = <session user>`.
- Step 3 returned 403.

**Status:** PASS

---

## T19 – CSRF and altered redemption requests

**Steps and input**

1. As `pjones`, send these requests to `process-redemption.php`:
   - a POST without `csrf_token`
   - `card_id=abc`
   - `card_id=999`
   - `card_id=5` with extra fields `accountId=4&userId=4`, trying to spend kchan's points
2. As `bsmith`, send a POST to `card-add.php` without a CSRF token.
3. As `bsmith`, try to delete IKEA (cardId 10), which was redeemed in T15.

**Expected result**

- A missing CSRF token gets 403 and nothing changes.
- A bad or missing card is rejected and no points are deducted.
- Extra account or user fields are ignored, so only pjones's own account can be charged.
- A redeemed card cannot be deleted.

**Actual result**

- The redemption POST without a token returned 403.
- `card_id=abc` returned 400 and `card_id=999` returned 404 ("No points were deducted").
- The altered request charged only pjones's account (3000 → 2400 for Tealive, 600 points). kchan's account stayed at 30250.
- The card-add POST without a token returned 403.
- Deleting IKEA returned 409 with the message "cannot be deleted because customers have already redeemed it", and the card still existed.

**Status:** PASS

---

## T20 – Transaction rollback on a failed deduction

**Steps and input**

1. Build a separate copy of the database from `schema.sql` and `seed.sql`.
2. Add a test-only trigger that makes every `UPDATE ACCOUNT` fail:
   `CREATE TRIGGER fail_deduct BEFORE UPDATE ON ACCOUNT BEGIN SELECT RAISE(ABORT, 'forced failure'); END;`
3. Call `redeem_gift_card($pdo, 2, 1)` against the copy from a small PHP script.

The REDEMPTION insert runs first, then the forced failure happens during the
point deduction.

**Expected result**

- The function throws, the transaction is rolled back, and neither change is kept.

**Actual result**

- The call threw "Integrity constraint violation: 19 forced failure".
- pjones's points were 12500 before and 12500 after.
- REDEMPTION had 0 rows, so the insert was undone.
- `inTransaction()` returned false afterwards.

**Status:** PASS

---

## T21 – HW3 Gift Card CRUD still works (Admin) + validation harness

**Steps and input**

1. As `bsmith`, add the card `Grab Ride` (Travel, 12.50, 1300 points).
2. Update it to `Grab Ride 2` (13.00, 1400 points).
3. Delete it through the POST confirmation.
4. Run `php tests/validation-tests.php`, and open `tests/validation-tests.php` in the browser while logged in.
5. Repeat the key checks from T02, T03, T05, T06, T07, and T08 while logged in as `bsmith`.
6. Check the idle timeout. Set `last_activity` in a `pjones` session file to an old time, then open `customer-profile.php`.

**Expected result**

- The HW3 add, update, and delete flows behave as before.
- All harness tests pass, including the new customer-validation and password-hash tests.

**Actual result**

- Add returned 302 → `card-list.php?status=added`.
- Update returned 302 → `card-details.php?card_id=21&status=updated`.
- Delete returned 302 → `card-list.php?status=deleted`, and GIFTCARD was back to 20 rows.
- The harness reported **46 of 46 tests passed** in both the terminal and the browser. This total includes:
  - 14 customer-validation tests
  - a username-normalization test
  - 4 password-hash tests
- Step 5 matched the HW3 results:
  - T02: "Available Cards (20)", with `McDonald&#039;s` and `Barnes &amp; Noble` escaped.
  - T03: card 12 showed `12 / Spotify / Entertainment / $10.00 / 1,100`.
  - T05: the update form was prepopulated, with Entertainment selected.
  - T06: a GET with `confirm=yes` returned 200 and the card was kept.
  - T07: all four field errors appeared, array input returned 200 with errors, and no row was added.
  - T08: `abc`, `0`, `-1`, `1 OR 1=1`, and an empty id returned 400, and `999` returned 404, on details, update, and delete.
- Step 6 returned 303 → `login.php?expired=1`.
- The PHP server log had no warnings or notices.

**Status:** PASS

---

## HW4 defects found and fixed

| #   | Problem                                                                                                                                                                                                                                         | Fix                                                                                                                     | Retest                                                                                     |
| --- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| 3   | The HW3 `login.php` was a static form. It submitted with **GET** straight to `card-list.php`, which put the password in the URL, and it linked to a stylesheet that does not exist (`css/style.css`).                                           | Rebuilt `login.php` to POST to `authenticate.php` with a CSRF token, and to use the shared header and `css/styles.css`. | The login form source shows `method="post" action="authenticate.php"`. T09–T11 pass. PASS  |
| 4   | The first draft of `logout.php` checked the CSRF token on POST but also logged the user out on any GET request. That made the CSRF check pointless.                                                                                             | A GET to `logout.php` now only shows a confirmation button. Only a POST with a valid token logs out.                    | T17: a GET returned 200 with a confirmation, and a POST returned 303 → Login. PASS         |
| 5   | Found during code review, before testing: the new REDEMPTION foreign key (`ON DELETE RESTRICT`) makes deleting a redeemed gift card fail. The HW3 `card-delete.php` did not catch that error, so it would have produced an HTTP 500 error page. | `card-delete.php` catches the foreign-key error. It returns 409 with a clear message, and the card is kept.             | T19: deleting IKEA after a redemption showed the message, and the card still existed. PASS |
