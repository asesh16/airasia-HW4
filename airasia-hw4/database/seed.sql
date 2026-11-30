-- AirAsia Rewards Redemption System - HW4 seed data
-- Run after schema.sql:
--   sqlite3 database/rewards.db < database/seed.sql
--
-- USER.password holds password_hash() output (bcrypt, PASSWORD_DEFAULT).
-- The plain text passwords are NOT stored anywhere in the database. They are
-- listed here only so the instructor can log in for grading:
--
--   Role      userName  plain text password (testing only)
--   Admin     bsmith    mysecret
--   Customer  pjones    acrobat
--   Customer  mlee      rewards123
--   Customer  kchan     rewards123
--   Customer  rtan      rewards123
--
-- The hashes were generated with:
--   php -r 'echo password_hash("mysecret", PASSWORD_DEFAULT), "\n";'

-- 5 USER records (userId 1-5 match the ACCOUNT.userId values from HW3)
INSERT INTO USER (userId, userName, password, firstName, lastName, role) VALUES
    (1, 'bsmith', '$2y$12$iUFelcIbPWG.VulQh.tRKeyrhhTkFEXq45vhMCoSj7TRFhC6KO5NS', 'Bob',    'Smith', 'Admin'),
    (2, 'pjones', '$2y$12$A0wMERfnHDwyJH2czXkC1eVUeEPMeCTQwgoaCJcMkxmEttxGWJ/UC', 'Pat',    'Jones', 'Customer'),
    (3, 'mlee',   '$2y$12$bOUlkzLEwc566/mKH6KU9uOnNh9jXjE5ejkxdFC1lpGp0MudxywVa', 'Mei',    'Lee',   'Customer'),
    (4, 'kchan',  '$2y$12$bOUlkzLEwc566/mKH6KU9uOnNh9jXjE5ejkxdFC1lpGp0MudxywVa', 'Kenji',  'Chan',  'Customer'),
    (5, 'rtan',   '$2y$12$bOUlkzLEwc566/mKH6KU9uOnNh9jXjE5ejkxdFC1lpGp0MudxywVa', 'Rania',  'Tan',   'Customer');

-- 5 ACCOUNT records (unchanged from HW3; each belongs to the USER above)
INSERT INTO ACCOUNT (userId, accountType, points) VALUES
    (1, 'Admin',    0),
    (2, 'Gold',     12500),
    (3, 'Silver',   4800),
    (4, 'Platinum', 30250),
    (5, 'Standard', 900);

-- 20 GIFTCARD records
-- cardType values must match the allowed list in includes/validation.php
INSERT INTO GIFTCARD (cardName, cardType, cardValue, points) VALUES
    ('Starbucks',              'Food and Beverage', 10.00,  1500),
    ('Amazon',                 'Shopping',          25.00,  2500),
    ('Target',                 'Shopping',          20.00,  2000),
    ('Grab Food',              'Food and Beverage', 15.00,  1800),
    ('Tealive',                'Food and Beverage',  5.00,   600),
    ('McDonald''s',            'Food and Beverage', 10.00,  1200),
    ('Shopee',                 'Shopping',          50.00,  5000),
    ('Lazada',                 'Shopping',          30.00,  3200),
    ('Uniqlo',                 'Shopping',          40.00,  4200),
    ('IKEA',                   'Shopping',         100.00,  9500),
    ('Netflix',                'Entertainment',     15.00,  1600),
    ('Spotify',                'Entertainment',     10.00,  1100),
    ('GSC Cinemas',            'Entertainment',     20.00,  2100),
    ('Steam',                  'Entertainment',     25.00,  2600),
    ('Agoda',                  'Travel',            50.00,  4800),
    ('Klook',                  'Travel',            30.00,  3000),
    ('AirAsia Flight Voucher', 'Travel',            75.00,  6500),
    ('Booking.com',            'Travel',           100.00,  9800),
    ('Sephora',                'Other',             25.00,  2700),
    ('Barnes & Noble',         'Other',             20.00,  2200);

-- REDEMPTION starts empty. Rows are inserted by process-redemption.php
-- inside a transaction that also deducts the ACCOUNT points.
