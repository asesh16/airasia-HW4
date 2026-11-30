<?php
/**
 * Reusable server-side validation and safe-output helpers for Gift Cards.
 * This file never touches the database, so tests/validation-tests.php can
 * exercise it without changing any records.
 */

// Allowed GIFTCARD.cardType values (also used to build the form dropdown).
const CARD_TYPES = [
    'Food and Beverage',
    'Shopping',
    'Entertainment',
    'Travel',
    'Other',
];

const CARD_NAME_MAX_LENGTH = 100;   // GIFTCARD.cardName is varchar(100)
const CARD_VALUE_MAX       = 10000; // upper limit on the dollar value
const CARD_POINTS_MAX      = 1000000;

/**
 * Escape a value for safe output in HTML text or attribute values.
 */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate a Gift Card identifier (from a URL parameter or hidden field).
 * Returns the id as a positive int, or null if it is not a valid id.
 */
function validate_card_id($value): ?int
{
    if (is_int($value)) {
        return $value > 0 ? $value : null;
    }
    // Digits only, no leading zero, at most 10 digits (fits int(11)).
    if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/', $value)) {
        return null;
    }
    $id = (int) $value;

    return $id <= 2147483647 ? $id : null;
}

/**
 * Validate the Card Name: required, 1-100 characters after trimming.
 * Returns an error message, or null when the value is valid.
 */
function validate_card_name($value): ?string
{
    if (!is_string($value) || trim($value) === '') {
        return 'Card Name is required.';
    }
    if (mb_strlen(trim($value), 'UTF-8') > CARD_NAME_MAX_LENGTH) {
        return 'Card Name must be ' . CARD_NAME_MAX_LENGTH . ' characters or fewer.';
    }

    return null;
}

/**
 * Validate the Card Type: must exactly match one of CARD_TYPES.
 */
function validate_card_type($value): ?string
{
    if (!is_string($value) || $value === '') {
        return 'Please choose a Card Type.';
    }
    if (!in_array($value, CARD_TYPES, true)) {
        return 'Card Type must be one of: ' . implode(', ', CARD_TYPES) . '.';
    }

    return null;
}

/**
 * Validate the Card Value: a positive dollar amount with at most 2 decimals.
 */
function validate_card_value($value): ?string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return 'Card Value must be a number.';
    }
    $value = trim((string) $value);
    if ($value === '') {
        return 'Card Value is required.';
    }
    if (!preg_match('/^-?[0-9]+(\.[0-9]+)?$/', $value)) {
        return 'Card Value must be a number, such as 25 or 25.00.';
    }
    if ((float) $value <= 0) {
        return 'Card Value must be greater than zero.';
    }
    if (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $value)) {
        return 'Card Value can have at most two decimal places.';
    }
    if ((float) $value > CARD_VALUE_MAX) {
        return 'Card Value cannot be more than $' . number_format(CARD_VALUE_MAX) . '.';
    }

    return null;
}

/**
 * Validate Points Required: a positive whole number.
 */
function validate_points($value): ?string
{
    if (!is_string($value) && !is_int($value)) {
        return 'Points Required must be a whole number.';
    }
    $value = trim((string) $value);
    if ($value === '') {
        return 'Points Required is required.';
    }
    if (!preg_match('/^-?[0-9]+$/', $value)) {
        return 'Points Required must be a whole number (no decimals or letters).';
    }
    if ((int) $value <= 0) {
        return 'Points Required must be greater than zero.';
    }
    if (strlen(ltrim($value, '0')) > 7 || (int) $value > CARD_POINTS_MAX) {
        return 'Points Required cannot be more than ' . number_format(CARD_POINTS_MAX) . '.';
    }

    return null;
}

/**
 * Validate a full Gift Card submission (e.g. $_POST).
 *
 * Returns ['data' => cleaned values ready for the database,
 *          'errors' => [field name => message]].
 * The submission is valid when 'errors' is empty.
 */
function validate_gift_card(array $input): array
{
    $checks = [
        'cardName'  => validate_card_name($input['cardName'] ?? null),
        'cardType'  => validate_card_type($input['cardType'] ?? null),
        'cardValue' => validate_card_value($input['cardValue'] ?? null),
        'points'    => validate_points($input['points'] ?? null),
    ];
    $errors = array_filter($checks, fn ($message) => $message !== null);

    $data = [];
    if ($errors === []) {
        $data = [
            'cardName'  => trim($input['cardName']),
            'cardType'  => $input['cardType'],
            'cardValue' => round((float) trim((string) $input['cardValue']), 2),
            'points'    => (int) trim((string) $input['points']),
        ];
    }

    return ['data' => $data, 'errors' => $errors];
}

/* ------------------------------------------------------------------
 * Customer validation (HW4, used by cust-add.php)
 * ------------------------------------------------------------------ */

// Allowed ACCOUNT.accountType values for new customers.
const ACCOUNT_TYPES = ['Standard', 'Silver', 'Gold', 'Platinum'];

const USERNAME_MIN_LENGTH   = 3;
const USERNAME_MAX_LENGTH   = 30;
const PERSON_NAME_MAX_LENGTH = 100;  // USER.firstName / lastName are varchar(100)
const PASSWORD_MIN_LENGTH   = 8;
const PASSWORD_MAX_LENGTH   = 72;   // bcrypt only uses the first 72 bytes
const STARTING_POINTS_MAX   = 10000000;

/**
 * Username: 3-30 letters, digits, dots, dashes, or underscores.
 * Usernames are stored in lower case so "PJones" and "pjones" are the same.
 */
function validate_username($value): ?string
{
    if (!is_string($value) || trim($value) === '') {
        return 'Username is required.';
    }
    $value = trim($value);
    $length = strlen($value);
    if ($length < USERNAME_MIN_LENGTH || $length > USERNAME_MAX_LENGTH) {
        return 'Username must be ' . USERNAME_MIN_LENGTH . ' to ' . USERNAME_MAX_LENGTH . ' characters.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $value)) {
        return 'Username can contain only letters, numbers, dots, dashes, and underscores.';
    }

    return null;
}

function normalize_username(string $value): string
{
    return strtolower(trim($value));
}

/**
 * First or last name: required, at most 100 characters.
 */
function validate_person_name($value, string $label): ?string
{
    if (!is_string($value) || trim($value) === '') {
        return $label . ' is required.';
    }
    if (mb_strlen(trim($value), 'UTF-8') > PERSON_NAME_MAX_LENGTH) {
        return $label . ' must be ' . PERSON_NAME_MAX_LENGTH . ' characters or fewer.';
    }

    return null;
}

/**
 * Password: 8-72 characters, and the confirmation must match.
 * The password is never trimmed, echoed back, or logged.
 */
function validate_password($password, $confirm): ?string
{
    if (!is_string($password) || $password === '') {
        return 'Password is required.';
    }
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if (strlen($password) > PASSWORD_MAX_LENGTH) {
        return 'Password must be ' . PASSWORD_MAX_LENGTH . ' characters or fewer.';
    }
    if (!is_string($confirm) || !hash_equals($password, $confirm)) {
        return 'The two passwords do not match.';
    }

    return null;
}

function validate_account_type($value): ?string
{
    if (!is_string($value) || $value === '') {
        return 'Please choose an Account Type.';
    }
    if (!in_array($value, ACCOUNT_TYPES, true)) {
        return 'Account Type must be one of: ' . implode(', ', ACCOUNT_TYPES) . '.';
    }

    return null;
}

/**
 * Starting reward points: a whole number from 0 to 10,000,000.
 */
function validate_starting_points($value): ?string
{
    if (!is_string($value) && !is_int($value)) {
        return 'Starting Points must be a whole number.';
    }
    $value = trim((string) $value);
    if ($value === '') {
        return 'Starting Points is required (enter 0 for none).';
    }
    if (!preg_match('/^-?[0-9]+$/', $value)) {
        return 'Starting Points must be a whole number (no decimals or letters).';
    }
    if ((int) $value < 0) {
        return 'Starting Points cannot be negative.';
    }
    if (strlen(ltrim($value, '0')) > 8 || (int) $value > STARTING_POINTS_MAX) {
        return 'Starting Points cannot be more than ' . number_format(STARTING_POINTS_MAX) . '.';
    }

    return null;
}

/**
 * Validate a full Add Customer submission.
 * Returns ['data' => cleaned values, 'errors' => [field => message]].
 * Checking that the username is not already taken needs the database, so
 * cust-add.php does that after this function passes.
 */
function validate_customer(array $input): array
{
    $checks = [
        'userName'    => validate_username($input['userName'] ?? null),
        'firstName'   => validate_person_name($input['firstName'] ?? null, 'First Name'),
        'lastName'    => validate_person_name($input['lastName'] ?? null, 'Last Name'),
        'password'    => validate_password($input['password'] ?? null, $input['confirmPassword'] ?? null),
        'accountType' => validate_account_type($input['accountType'] ?? null),
        'points'      => validate_starting_points($input['points'] ?? null),
    ];
    $errors = array_filter($checks, fn ($message) => $message !== null);

    $data = [];
    if ($errors === []) {
        $data = [
            'userName'    => normalize_username($input['userName']),
            'firstName'   => trim($input['firstName']),
            'lastName'    => trim($input['lastName']),
            'password'    => $input['password'],
            'accountType' => $input['accountType'],
            'points'      => (int) trim((string) $input['points']),
        ];
    }

    return ['data' => $data, 'errors' => $errors];
}
