-- Demo data. All demo accounts use the password "password".
-- Dates are relative to today (CURDATE()), so the demo always has a fresh mix of
-- paid, open and overdue invoices, no matter when the database is created.
-- All companies, addresses and numbers are made up. The IBAN is the common example IBAN.

SET NAMES utf8mb4;

INSERT INTO users (id, name, email, password_hash, company_name, company_address, tax_number, iban) VALUES
(1, 'Mia Schneider', 'demo@example.com',
 '$2y$10$Zq6htVcuGJ0AxGSs2KjQW.8kguXijWYqUJ/Hxw8XvOzks1JRFQ0A2',
 'Schneider Webdesign', 'Mia Schneider\nGoethestraße 14\n30169 Hannover', '25/123/45678', 'DE89370400440532013000'),
-- A second account, so we can check that users never see each other's data.
(2, 'Jonas Becker', 'other@example.com',
 '$2y$10$Zq6htVcuGJ0AxGSs2KjQW.8kguXijWYqUJ/Hxw8XvOzks1JRFQ0A2',
 'Becker IT-Service', 'Jonas Becker\nHauptstraße 3\n31134 Hildesheim', '30/987/65432', 'DE89370400440532013000');

INSERT INTO clients (id, user_id, name, email, address, city) VALUES
(1, 1, 'Bäckerei Krüger GmbH',          'info@baeckerei-krueger.example', 'Lindenstraße 12',     '30159 Hannover'),
(2, 1, 'Nordlicht Yoga',                'hallo@nordlicht-yoga.example',   'Am Markt 3',          '29221 Celle'),
(3, 1, 'Weber & Partner Steuerberatung','kontakt@weber-partner.example',  'Podbielskistraße 88', '30177 Hannover'),
(4, 1, 'Café Morgenrot',                'team@cafe-morgenrot.example',    'Ostertorsteinweg 5',  '28203 Bremen'),
(5, 1, 'Hofmann Elektrotechnik',        'buero@hofmann-elektro.example',  'Industriestraße 21',  '38102 Braunschweig'),
(6, 2, 'Praxis Dr. Wolff',              'empfang@praxis-wolff.example',   'Bahnhofsallee 7',     '31134 Hildesheim');

-- Invoices start without a number; numbers are given below, in date order.
INSERT INTO invoices (id, user_id, client_id, status, issue_date, due_date, paid_at, notes) VALUES
(1,  1, 1, 'paid',  CURDATE() - INTERVAL 80 DAY, CURDATE() - INTERVAL 66 DAY, CURDATE() - INTERVAL 70 DAY, NULL),
(2,  1, 2, 'paid',  CURDATE() - INTERVAL 65 DAY, CURDATE() - INTERVAL 51 DAY, CURDATE() - INTERVAL 52 DAY, NULL),
(3,  1, 3, 'paid',  CURDATE() - INTERVAL 50 DAY, CURDATE() - INTERVAL 36 DAY, CURDATE() - INTERVAL 40 DAY, NULL),
(4,  1, 4, 'paid',  CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 26 DAY, CURDATE() - INTERVAL 30 DAY, NULL),
(5,  1, 1, 'sent',  CURDATE() - INTERVAL 35 DAY, CURDATE() - INTERVAL 21 DAY, NULL, 'Monthly maintenance as agreed.'),
(6,  1, 5, 'paid',  CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 6 DAY,  CURDATE() - INTERVAL 3 DAY,  NULL),
(7,  1, 3, 'sent',  CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 4 DAY,  NULL, NULL),
(8,  1, 5, 'sent',  CURDATE() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 9 DAY,  NULL, NULL),
(9,  1, 2, 'draft', CURDATE(),                   CURDATE() + INTERVAL 14 DAY, NULL, NULL),
(10, 1, 4, 'draft', CURDATE(),                   CURDATE() + INTERVAL 14 DAY, NULL, 'Photos from the shooting on site.'),
(11, 2, 6, 'sent',  CURDATE() - INTERVAL 12 DAY, CURDATE() + INTERVAL 2 DAY,  NULL, NULL);

-- quantity, unit_price_cents (e.g. 7500 = 75,00 €), vat_rate in percent
INSERT INTO invoice_items (invoice_id, position, description, quantity, unit_price_cents, vat_rate) VALUES
(1,  1, 'Website redesign',                         1.00, 180000, 19),
(1,  2, 'Hosting (12 months)',                     12.00,    990, 19),
(2,  1, 'Logo design',                              1.00,  45000, 19),
(2,  2, 'Flyer design',                             2.00,  12000, 19),
(3,  1, 'WordPress maintenance (hours)',            6.00,   7500, 19),
(4,  1, 'Menu card design',                         1.00,  28000, 19),
(4,  2, 'Book "Responsive Web Design" (passed on)', 1.00,   3990,  7),
(5,  1, 'Website maintenance (hours)',              4.00,   7500, 19),
(6,  1, 'Landing page',                             1.00,  95000, 19),
(7,  1, 'Newsletter template',                      1.00,  38000, 19),
(8,  1, 'SEO audit',                                1.00,  60000, 19),
(8,  2, 'Workshop for staff (hours)',               2.50,   9000, 19),
(9,  1, 'Social media graphics',                    5.00,   4000, 19),
(10, 1, 'Website photos',                           1.00,  25000, 19),
(11, 1, 'Network setup (hours)',                    3.00,   8500, 19);

-- Give every invoice that is not a draft its number: RE-<year>-0001, RE-<year>-0002, ...
-- ROW_NUMBER() counts the invoices per user and year in date order.
UPDATE invoices i
JOIN (
    SELECT id,
           CONCAT('RE-', YEAR(issue_date), '-',
                  LPAD(ROW_NUMBER() OVER (PARTITION BY user_id, YEAR(issue_date) ORDER BY issue_date, id), 4, '0')) AS new_number
    FROM invoices
    WHERE status <> 'draft'
) numbered ON numbered.id = i.id
SET i.number = numbered.new_number;

-- Remember the last used number, so the app continues with the next one.
INSERT INTO invoice_counters (user_id, year, last_number)
SELECT user_id, YEAR(issue_date), COUNT(*)
FROM invoices
WHERE status <> 'draft'
GROUP BY user_id, YEAR(issue_date);
