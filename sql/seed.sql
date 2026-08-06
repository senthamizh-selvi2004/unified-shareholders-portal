-- =====================================================================
-- OneVault demo seed data (MySQL / MariaDB, for XAMPP)
-- Import this AFTER schema.sql, into the same `onevault` database.
--
-- NOTE ON THE DEMO PASSWORD:
-- MySQL has no built-in bcrypt function (unlike PostgreSQL's pgcrypto),
-- so this script inserts the demo user with a PLACEHOLDER password hash.
-- After importing this file, open this URL once in your browser to set
-- the real password using PHP's own password_hash() function:
--
--     http://localhost/onevault/api/setup_demo_user.php
--
-- That page sets the password for Client ID AAOV1234C to: demo@123
-- =====================================================================

INSERT INTO users (full_name, pan_or_client_id, email, password_hash, role, status)
VALUES ('Anita Rao', 'AAOV1234C', 'anita.rao@example.com', 'PLACEHOLDER_RUN_setup_demo_user.php', 'SHAREHOLDER', 'ACTIVE');

-- ---------------------------------------------------------------------
-- Companies (same six used in the front-end prototype)
-- ---------------------------------------------------------------------
INSERT INTO companies (name, sector, isin, rta_name, exchange_name) VALUES
 ('Tata Steel Ltd.',         'Metals & Mining',   'INE081A01020', 'TSR Darashaw',      'NSE'),
 ('Infosys Ltd.',            'IT Services',       'INE009A01021', 'KFin Technologies', 'NSE'),
 ('HDFC Bank Ltd.',          'Banking',           'INE040A01034', 'MUFG Intime',       'NSE'),
 ('Reliance Industries Ltd.','Energy & Retail',   'INE002A01018', 'KFin Technologies', 'NSE'),
 ('ITC Ltd.',                'FMCG',              'INE154A01025', 'MUFG Intime',       'NSE'),
 ('Wipro Ltd.',              'IT Services',       'INE075A01022', 'KFin Technologies', 'NSE');

-- ---------------------------------------------------------------------
-- Link the demo shareholder to all six companies, with holdings
-- matching the values shown in the front-end prototype
-- ---------------------------------------------------------------------
INSERT INTO company_links (user_id, company_id, folio_no, dp_id, client_id_at_rta)
SELECT u.user_id, c.company_id, x.folio_no, 'IN-DP-88213', x.folio_no
FROM users u
JOIN (
  SELECT 'Tata Steel Ltd.'          AS name, 'TS-441209' AS folio_no UNION ALL
  SELECT 'Infosys Ltd.',                     'IN-772045' UNION ALL
  SELECT 'HDFC Bank Ltd.',                   'HB-220198' UNION ALL
  SELECT 'Reliance Industries Ltd.',         'RI-990211' UNION ALL
  SELECT 'ITC Ltd.',                         'IT-330456' UNION ALL
  SELECT 'Wipro Ltd.',                       'WP-118873'
) x ON 1 = 1
JOIN companies c ON c.name = x.name
WHERE u.pan_or_client_id = 'AAOV1234C';

-- ---------------------------------------------------------------------
-- Holdings (quantity / avg cost / last traded price)
-- ---------------------------------------------------------------------
INSERT INTO holdings (link_id, quantity, avg_cost, current_price, last_price_update)
SELECT cl.link_id, x.qty, x.avg_cost, x.ltp, NOW()
FROM company_links cl
JOIN companies c ON c.company_id = cl.company_id
JOIN (
  SELECT 'Tata Steel Ltd.'          AS name, 320 AS qty, 118.4 AS avg_cost, 151.2 AS ltp UNION ALL
  SELECT 'Infosys Ltd.',                      85,        1340.0,           1512.5      UNION ALL
  SELECT 'HDFC Bank Ltd.',                   150,        1450.0,           1698.3      UNION ALL
  SELECT 'Reliance Industries Ltd.',          60,        2210.0,           2465.1      UNION ALL
  SELECT 'ITC Ltd.',                         500,        210.5,            236.9       UNION ALL
  SELECT 'Wipro Ltd.',                       275,        238.0,            221.4
) x ON x.name = c.name
JOIN users u ON u.user_id = cl.user_id AND u.pan_or_client_id = 'AAOV1234C';

-- ---------------------------------------------------------------------
-- One BUY transaction per holding, dated ~200 days ago
-- ---------------------------------------------------------------------
INSERT INTO transactions (link_id, txn_type, quantity, price, txn_date)
SELECT h.link_id, 'BUY', h.quantity, h.avg_cost, DATE_SUB(CURDATE(), INTERVAL 200 DAY)
FROM holdings h
JOIN company_links cl ON cl.link_id = h.link_id
JOIN users u ON u.user_id = cl.user_id AND u.pan_or_client_id = 'AAOV1234C';

-- ---------------------------------------------------------------------
-- One dividend per company + a matching credit for the demo shareholder
-- ---------------------------------------------------------------------
INSERT INTO dividends (company_id, dividend_type, per_share_amount, record_date, payment_date)
SELECT company_id, 'FINAL', 5.0, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY)
FROM companies;

INSERT INTO dividend_credits (dividend_id, link_id, quantity_eligible, gross_amount, tds_amount, net_amount, status, credited_date)
SELECT d.dividend_id, cl.link_id, h.quantity, h.quantity * 5.0, h.quantity * 5.0 * 0.1,
       h.quantity * 5.0 * 0.9, 'PAID', DATE_SUB(CURDATE(), INTERVAL 10 DAY)
FROM dividends d
JOIN companies c ON c.company_id = d.company_id
JOIN company_links cl ON cl.company_id = c.company_id
JOIN holdings h ON h.link_id = cl.link_id
JOIN users u ON u.user_id = cl.user_id AND u.pan_or_client_id = 'AAOV1234C';

-- ---------------------------------------------------------------------
-- One corporate action (AGM) and one document per company
-- ---------------------------------------------------------------------
INSERT INTO corporate_actions (company_id, action_type, description, record_date, effective_date)
SELECT company_id, 'AGM', CONCAT(name, ' Annual General Meeting'),
       DATE_ADD(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY)
FROM companies;

INSERT INTO documents (company_id, title, doc_type, file_url, published_date)
SELECT company_id, CONCAT(name, ' Annual Report FY 2025-26'), 'ANNUAL_REPORT',
       CONCAT('https://example.com/reports/', isin, '.pdf'), DATE_SUB(CURDATE(), INTERVAL 60 DAY)
FROM companies;

-- ---------------------------------------------------------------------
-- One open e-voting resolution, on the first company, for a live demo
-- ---------------------------------------------------------------------
INSERT INTO voting_resolutions (company_id, resolution_text, voting_start, voting_end, status)
SELECT company_id, 'Re-appointment of Independent Director',
       DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), 'OPEN'
FROM companies ORDER BY company_id LIMIT 1;
