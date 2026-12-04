-- Invoice App database schema (MySQL 8 / MariaDB 10.6+)
-- Money is stored in cents as INT. FLOAT can't store 0.10 exactly, so sums would drift.

SET NAMES utf8mb4;

CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    -- Company details that are printed on every invoice.
    company_name    VARCHAR(150) NOT NULL DEFAULT '',
    company_address TEXT NULL,
    tax_number      VARCHAR(30)  NOT NULL DEFAULT '',
    iban            VARCHAR(34)  NOT NULL DEFAULT '',
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clients (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    name       VARCHAR(150) NOT NULL,
    email      VARCHAR(150) NOT NULL DEFAULT '',
    address    VARCHAR(200) NOT NULL DEFAULT '',
    city       VARCHAR(100) NOT NULL DEFAULT '',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Every query filters by user_id, so it gets an index.
    INDEX idx_clients_user (user_id),
    CONSTRAINT fk_clients_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    client_id  INT UNSIGNED NOT NULL,
    -- NULL while the invoice is a draft. The number is given when it is sent,
    -- so deleted drafts never leave gaps in the numbering.
    number     VARCHAR(20)  NULL,
    status     ENUM('draft', 'sent', 'paid') NOT NULL DEFAULT 'draft',
    issue_date DATE         NOT NULL,
    due_date   DATE         NOT NULL,
    paid_at    DATETIME     NULL,
    notes      TEXT         NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- An invoice number may only exist once per user. Several NULLs (drafts) are allowed.
    UNIQUE KEY uq_invoices_user_number (user_id, number),
    INDEX idx_invoices_user_status (user_id, status),
    CONSTRAINT fk_invoices_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    -- RESTRICT: a client with invoices can't be deleted, the invoices must stay complete.
    CONSTRAINT fk_invoices_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_items (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id       INT UNSIGNED  NOT NULL,
    position         SMALLINT UNSIGNED NOT NULL,
    description      VARCHAR(255)  NOT NULL,
    quantity         DECIMAL(10,2) NOT NULL,
    unit_price_cents INT           NOT NULL,
    vat_rate         TINYINT UNSIGNED NOT NULL, -- 0, 7 or 19 (percent)
    INDEX idx_items_invoice (invoice_id, position),
    CONSTRAINT fk_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Last used invoice number per user and year.
-- When an invoice is sent, this row is locked (SELECT ... FOR UPDATE) and increased by one.
-- That way two requests at the same time can't get the same number.
CREATE TABLE invoice_counters (
    user_id     INT UNSIGNED NOT NULL,
    year        SMALLINT UNSIGNED NOT NULL,
    last_number INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, year),
    CONSTRAINT fk_counters_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
