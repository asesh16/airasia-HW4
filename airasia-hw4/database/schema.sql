-- AirAsia Rewards Redemption System - HW4 schema (SQLite)
-- Table and column names follow the AirAsia Requirements Document.
--
-- Rebuild the database from the project root with:
--   rm -f database/rewards.db
--   sqlite3 database/rewards.db < database/schema.sql
--   sqlite3 database/rewards.db < database/seed.sql
--
-- Relationships (from the requirements document ERD):
--   USER 1 ---< ACCOUNT        (ACCOUNT.userId    -> USER.userId)
--   ACCOUNT 1 ---< REDEMPTION  (REDEMPTION.accountId -> ACCOUNT.accountId)
--   GIFTCARD 1 ---< REDEMPTION (REDEMPTION.cardId    -> GIFTCARD.cardId)

PRAGMA foreign_keys = ON;

-- Drop child tables before the tables they reference.
DROP TABLE IF EXISTS REDEMPTION;
DROP TABLE IF EXISTS GIFTCARD;
DROP TABLE IF EXISTS ACCOUNT;
DROP TABLE IF EXISTS USER;

-- User table data structure
-- userId    int(11) auto, not null, primary key
-- userName  varchar(100) not null  (unique; used to log in)
-- password  varchar(100) not null  (stores a password_hash() value, never
--                                   the plain text password; a bcrypt hash
--                                   is 60 characters)
-- firstName varchar(100) not null
-- lastName  varchar(100) not null
-- role      varchar(100) not null  ('Admin' or 'Customer')
CREATE TABLE USER (
    userId    INTEGER      PRIMARY KEY AUTOINCREMENT NOT NULL,
    userName  VARCHAR(100) NOT NULL UNIQUE COLLATE NOCASE,
    password  VARCHAR(100) NOT NULL,
    firstName VARCHAR(100) NOT NULL,
    lastName  VARCHAR(100) NOT NULL,
    role      VARCHAR(100) NOT NULL CHECK (role IN ('Admin', 'Customer'))
);

-- Account table data structure
-- accountId   int(11) auto, not null, primary key
-- userId      int(11) not null  (references USER.userId)
-- accountType varchar(100) not null
-- points      int(50) not null  (available reward points; never negative)
CREATE TABLE ACCOUNT (
    accountId   INTEGER      PRIMARY KEY AUTOINCREMENT NOT NULL,
    userId      INTEGER      NOT NULL,
    accountType VARCHAR(100) NOT NULL,
    points      INTEGER      NOT NULL CHECK (points >= 0),
    FOREIGN KEY (userId) REFERENCES USER (userId) ON DELETE RESTRICT
);

-- Gift card table data structure
-- cardId    int(11) auto, not null, primary key
-- cardName  varchar(100) not null
-- cardType  varchar(100) not null
-- cardValue float(10) not null
-- points    int(50) not null  (points required to redeem the card)
CREATE TABLE GIFTCARD (
    cardId    INTEGER      PRIMARY KEY AUTOINCREMENT NOT NULL,
    cardName  VARCHAR(100) NOT NULL CHECK (length(trim(cardName)) > 0),
    cardType  VARCHAR(100) NOT NULL,
    cardValue FLOAT        NOT NULL CHECK (cardValue > 0),
    points    INTEGER      NOT NULL CHECK (points > 0)
);

-- Redemption table data structure
-- redeemId       int(11) auto, not null, primary key
-- date           varchar(100) not null  (stored as 'YYYY-MM-DD HH:MM:SS')
-- accountId      int(11) not null  (references ACCOUNT.accountId)
-- cardId         int(11) not null  (references GIFTCARD.cardId)
-- pointsRedeemed int(50) not null  (points deducted for this redemption)
--
-- ON DELETE RESTRICT: a gift card that has been redeemed cannot be deleted,
-- so the redemption history always points at a real card.
CREATE TABLE REDEMPTION (
    redeemId       INTEGER      PRIMARY KEY AUTOINCREMENT NOT NULL,
    date           VARCHAR(100) NOT NULL,
    accountId      INTEGER      NOT NULL,
    cardId         INTEGER      NOT NULL,
    pointsRedeemed INTEGER      NOT NULL CHECK (pointsRedeemed > 0),
    FOREIGN KEY (accountId) REFERENCES ACCOUNT (accountId) ON DELETE RESTRICT,
    FOREIGN KEY (cardId)    REFERENCES GIFTCARD (cardId)   ON DELETE RESTRICT
);
