
-- =====================================================
-- HATIANLUMINA: SHARED EXPENSE SPLITTER
-- Database: it304_local
-- Importable more than once (resets sample data)
-- =====================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `expense_shares`;
DROP TABLE IF EXISTS `settlements`;
DROP TABLE IF EXISTS `expenses`;
DROP TABLE IF EXISTS `group_members`;
DROP TABLE IF EXISTS `groups`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- 1. USERS
-- =====================================================

CREATE TABLE `users` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('owner', 'member') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 2. GROUPS
-- =====================================================

CREATE TABLE `groups` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(150) NOT NULL,
    description TEXT,
    owner_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_groups_owner
        FOREIGN KEY (owner_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 3. GROUP MEMBERS
-- =====================================================

CREATE TABLE `group_members` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_group_member (group_id, user_id),

    CONSTRAINT fk_members_group
        FOREIGN KEY (group_id) REFERENCES `groups`(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_members_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 4. EXPENSES
-- =====================================================

CREATE TABLE `expenses` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    payer_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_expense_amount CHECK (amount > 0),

    CONSTRAINT fk_expenses_group
        FOREIGN KEY (group_id) REFERENCES `groups`(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_expenses_payer
        FOREIGN KEY (payer_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_expenses_creator
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 5. EXPENSE SHARES
-- =====================================================

CREATE TABLE `expense_shares` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_id INT NOT NULL,
    user_id INT NOT NULL,
    share_amount DECIMAL(10,2) NOT NULL,

    UNIQUE KEY unique_expense_share (expense_id, user_id),

    CONSTRAINT chk_share_amount CHECK (share_amount > 0),

    CONSTRAINT fk_shares_expense
        FOREIGN KEY (expense_id) REFERENCES expenses(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_shares_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 6. SETTLEMENTS
-- =====================================================

CREATE TABLE `settlements` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    settlement_date DATE NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_settlement_amount CHECK (amount > 0),
    CONSTRAINT chk_different_users CHECK (from_user_id <> to_user_id),

    CONSTRAINT fk_settlements_group
        FOREIGN KEY (group_id) REFERENCES `groups`(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_settlements_from
        FOREIGN KEY (from_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_settlements_to
        FOREIGN KEY (to_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_settlements_creator
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- SAMPLE DATA
-- Sample account password for all users: password
-- Change these accounts for your own testing.
-- =====================================================

INSERT INTO users (id, full_name, email, password, role) VALUES
(1, 'Romer Alicer', 'romer@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner'),

(2, 'Juan Dela Cruz', 'juan@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member'),

(3, 'Maria Santos', 'maria@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member');

INSERT INTO `groups` (id, group_name, description, owner_id) VALUES
(1, 'Boarding House Group', 'Shared rent, food, and household expenses', 1);

INSERT INTO group_members (group_id, user_id) VALUES
(1, 1),
(1, 2),
(1, 3);

INSERT INTO expenses
(id, group_id, payer_id, description, amount, expense_date, created_by)
VALUES
(1, 1, 1, 'Monthly groceries', 900.00, '2026-11-20', 1),
(2, 1, 2, 'Electricity bill', 600.00, '2026-11-21', 2);

INSERT INTO expense_shares (expense_id, user_id, share_amount) VALUES
(1, 1, 300.00),
(1, 2, 300.00),
(1, 3, 300.00),
(2, 1, 200.00),
(2, 2, 200.00),
(2, 3, 200.00);

INSERT INTO settlements
(id, group_id, from_user_id, to_user_id, amount, settlement_date, created_by)
VALUES
(1, 1, 2, 1, 100.00, '2026-11-22', 2);
