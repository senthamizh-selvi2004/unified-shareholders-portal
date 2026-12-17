-- =======================================================
-- Shareholders Service Portal Database Schema & Seed Data
-- Designed for MySQL / MariaDB (XAMPP compatible)
-- Includes Email & Phone SMS Price Drop Notifications
-- =======================================================

CREATE DATABASE IF NOT EXISTS `shareholder_portal_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `shareholder_portal_db`;

-- Drop tables in reverse order of foreign keys if re-running
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `grievance_messages`;
DROP TABLE IF EXISTS `grievances`;
DROP TABLE IF EXISTS `votes`;
DROP TABLE IF EXISTS `resolutions`;
DROP TABLE IF EXISTS `share_holdings`;
DROP TABLE IF EXISTS `companies`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table (Registrar Admin & Shareholders)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'shareholder') NOT NULL DEFAULT 'shareholder',
  `phone` VARCHAR(30) NULL,
  `folio_number` VARCHAR(50) NULL UNIQUE,
  `pan_number` VARCHAR(30) NULL,
  `address` TEXT NULL,
  `bank_name` VARCHAR(100) NULL,
  `bank_account_no` VARCHAR(50) NULL,
  `kyc_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `kyc_document` VARCHAR(255) NULL,
  `kyc_notes` TEXT NULL,
  `notify_email` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_sms` TINYINT(1) NOT NULL DEFAULT 1,
  `drop_alert_threshold` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `password_reset_tokens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `otp` VARCHAR(10) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `used_at` DATETIME NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Companies Table
CREATE TABLE `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `symbol` VARCHAR(30) NOT NULL UNIQUE,
  `cin` VARCHAR(50) NOT NULL UNIQUE,
  `isin` VARCHAR(50) NOT NULL UNIQUE,
  `face_value` DECIMAL(10,2) NOT NULL DEFAULT 10.00,
  `market_price` DECIMAL(12,2) NOT NULL DEFAULT 100.00,
  `total_shares` BIGINT NOT NULL DEFAULT 1000000,
  `contact_email` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `sector` VARCHAR(100) DEFAULT 'Technology',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Share Holdings Table (All company shares mapped to shareholder)
CREATE TABLE `share_holdings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `folio_number` VARCHAR(50) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `avg_buy_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `certificate_no` VARCHAR(60) NOT NULL,
  `allotment_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Resolutions Table (E-Voting Agendas)
CREATE TABLE `resolutions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `resolution_type` ENUM('Ordinary', 'Special') NOT NULL DEFAULT 'Ordinary',
  `start_date` DATETIME NOT NULL,
  `end_date` DATETIME NOT NULL,
  `status` ENUM('active', 'closed') NOT NULL DEFAULT 'active',
  `created_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Votes Table (Weighted by share count)
CREATE TABLE `votes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `resolution_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `vote_choice` ENUM('FOR', 'AGAINST', 'ABSTAIN') NOT NULL,
  `shares_counted` INT NOT NULL DEFAULT 1,
  `voted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) NULL,
  UNIQUE KEY `unique_vote` (`resolution_id`, `user_id`),
  FOREIGN KEY (`resolution_id`) REFERENCES `resolutions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Grievances Table (Support / Complaints Desk)
CREATE TABLE `grievances` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `ticket_number` VARCHAR(50) NOT NULL UNIQUE,
  `category` ENUM('Dividend', 'Share Transfer', 'Dematerialisation', 'Annual Report', 'Address Change', 'General') NOT NULL DEFAULT 'General',
  `subject` VARCHAR(255) NOT NULL,
  `status` ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
  `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Grievance Messages (Threaded reply trail)
CREATE TABLE `grievance_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `grievance_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `sender_role` ENUM('admin', 'shareholder') NOT NULL,
  `message` TEXT NOT NULL,
  `attachment` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`grievance_id`) REFERENCES `grievances`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Direct Contact Messages
CREATE TABLE `contact_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `reply` TEXT NULL,
  `status` ENUM('unread', 'replied') NOT NULL DEFAULT 'unread',
  `replied_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `replied_at` DATETIME NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`replied_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Notifications Table (Email & SMS Delivery Logs & Inboxes)
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `company_id` INT NULL,
  `type` ENUM('price_drop', 'dividend', 'voting', 'grievance_reply', 'general') NOT NULL DEFAULT 'general',
  `channel` ENUM('email', 'sms', 'both') NOT NULL DEFAULT 'both',
  `recipient_email` VARCHAR(150) NULL,
  `recipient_phone` VARCHAR(30) NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `old_price` DECIMAL(12,2) NULL,
  `new_price` DECIMAL(12,2) NULL,
  `drop_percent` DECIMAL(6,2) NULL,
  `individual_shares_held` INT NULL,
  `individual_impact_value` DECIMAL(14,2) NULL,
  `status` ENUM('sent', 'delivered', 'failed') NOT NULL DEFAULT 'delivered',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- SEED DATA
-- Default Passwords:
-- Admin: admin123
-- Shareholders: shareholder123
-- =======================================================

-- Seed Users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `folio_number`, `pan_number`, `address`, `bank_name`, `bank_account_no`, `kyc_status`, `kyc_notes`, `notify_email`, `notify_sms`, `drop_alert_threshold`) VALUES
(1, 'Central Registrar Admin (RTA)', 'admin@registrar.com', '$2y$10$wE68/bZz6r4Gk3oV2u2nRe0JjU1Uj.6G4U01P19mK0X1K7C71UeG6', 'admin', '+1 (800) 555-0199', 'RTA-HQ-001', 'AAACR1234A', 'Corporate Towers, 7th Floor, Financial District', 'National Reserve Bank', '998877665544', 'verified', 'Official Registrar of Companies', 1, 1, 0.00),
(2, 'John Doe (Shareholder)', 'john.shareholder@gmail.com', '$2y$10$wE68/bZz6r4Gk3oV2u2nRe0JjU1Uj.6G4U01P19mK0X1K7C71UeG6', 'shareholder', '+1 (555) 234-5678', 'FOL-APX-88219', 'ABCDE1234F', '742 Evergreen Terrace, Springfield', 'Chase Bank', '123456789012', 'verified', 'KYC verified via National ID and Bank Records', 1, 1, 0.00),
(3, 'Sarah Jenkins (Shareholder)', 'sarah.investor@gmail.com', '$2y$10$wE68/bZz6r4Gk3oV2u2nRe0JjU1Uj.6G4U01P19mK0X1K7C71UeG6', 'shareholder', '+1 (555) 987-6543', 'FOL-HRE-99042', 'FGHIJ5678K', '104 Park Avenue, New York, NY', 'Bank of America', '456789012345', 'pending', 'Submitted PAN card copy awaiting Registrar approval', 1, 1, 0.00),
(4, 'Michael Chang (Shareholder)', 'michael.chang@gmail.com', '$2y$10$wE68/bZz6r4Gk3oV2u2nRe0JjU1Uj.6G4U01P19mK0X1K7C71UeG6', 'shareholder', '+1 (555) 432-1098', 'FOL-TGL-55102', 'LMNOP9012Q', '45 Ocean Drive, Miami, FL', 'Wells Fargo', '789012345678', 'verified', 'KYC validated with Demat depository', 1, 1, 0.00);

-- Seed Companies
INSERT INTO `companies` (`id`, `name`, `symbol`, `cin`, `isin`, `face_value`, `market_price`, `total_shares`, `contact_email`, `description`, `sector`) VALUES
(1, 'Apex Technologies Limited', 'APEX', 'L72200MH2010PLC123456', 'INE123A01019', 10.00, 485.50, 5000000, 'investors@apextech.com', 'Leading enterprise AI and cloud solutions provider.', 'Information Technology'),
(2, 'Horizon Green Energy Corp', 'HREN', 'L40100DL2014PLC234567', 'INE234B01027', 10.00, 240.25, 8000000, 'secretarial@horizonenergy.com', 'Pioneering solar, wind and clean hydrogen renewable assets.', 'Energy & Utilities'),
(3, 'Titan Global Logistics Ltd', 'TGL', 'L63000KA2012PLC345678', 'INE345C01035', 5.00, 315.80, 3500000, 'shares@titanlogistics.com', 'Global freight forwarding and multimodal supply chain network.', 'Logistics & Supply'),
(4, 'Nexus Pharmaceuticals Inc', 'NEXUS', 'L24230GJ2008PLC456789', 'INE456D01043', 2.00, 890.00, 2000000, 'registrar@nexuspharma.com', 'Next-generation biopharma and therapeutics research.', 'Healthcare & Pharma');

-- Seed Multi-Company Share Holdings
INSERT INTO `share_holdings` (`id`, `user_id`, `company_id`, `folio_number`, `quantity`, `avg_buy_price`, `certificate_no`, `allotment_date`) VALUES
(1, 2, 1, 'FOL-APX-88219', 450, 410.00, 'CERT-APX-00452', '2023-03-15'),
(2, 2, 2, 'FOL-HRE-88219', 1200, 195.50, 'CERT-HRE-01194', '2023-07-20'),
(3, 2, 3, 'FOL-TGL-88219', 300, 280.00, 'CERT-TGL-00871', '2024-01-10'),
(4, 3, 1, 'FOL-APX-99042', 150, 430.00, 'CERT-APX-00789', '2023-11-05'),
(5, 3, 4, 'FOL-NEX-99042', 80, 810.00, 'CERT-NEX-00213', '2024-02-18'),
(6, 4, 2, 'FOL-HRE-55102', 500, 205.00, 'CERT-HRE-01450', '2023-09-12'),
(7, 4, 3, 'FOL-TGL-55102', 650, 290.00, 'CERT-TGL-00992', '2024-03-01');

-- Seed Resolutions (E-Voting)
INSERT INTO `resolutions` (`id`, `company_id`, `title`, `description`, `resolution_type`, `start_date`, `end_date`, `status`, `created_by`) VALUES
(1, 1, 'Approval of Annual Financial Statements & Dividend of $4.50/share', 'To receive, consider and adopt the audited Balance Sheet as at March 31 and the Profit and Loss Account for the year ended along with the Reports of the Directors and Auditors thereon and declare a final dividend.', 'Ordinary', '2026-08-01 09:00:00', '2026-09-30 17:00:00', 'active', 1),
(2, 1, 'Appointment of M/s PriceWaterhouse as Statutory Auditors', 'To appoint M/s PriceWaterhouse & Co LLP, Chartered Accountants, as the Statutory Auditors of the Company to hold office from the conclusion of this 15th AGM until the conclusion of the 20th AGM.', 'Ordinary', '2026-08-01 09:00:00', '2026-09-30 17:00:00', 'active', 1),
(3, 2, 'Issuance of Green Bonds for $50 Million Clean Hydrogen Expansion', 'Special Resolution pursuant to Section 62(1)(c) and other applicable provisions for private placement of non-convertible debentures/green bonds to finance 500MW solar-to-hydrogen plant.', 'Special', '2026-08-10 09:00:00', '2026-09-25 18:00:00', 'active', 1),
(4, 3, 'Re-appointment of Managing Director Mr. Robert Vance for 3 Years', 'To approve re-appointment and remuneration package of Robert Vance as Managing Director & CEO from October 1, 2026 to September 30, 2029.', 'Special', '2026-08-15 10:00:00', '2026-09-15 18:00:00', 'active', 1);

-- Seed Votes Cast
INSERT INTO `votes` (`id`, `resolution_id`, `user_id`, `vote_choice`, `shares_counted`, `voted_at`, `ip_address`) VALUES
(1, 1, 3, 'FOR', 150, '2026-08-12 11:30:00', '192.168.1.45'),
(2, 3, 4, 'FOR', 500, '2026-08-14 14:15:00', '192.168.1.88');

-- Seed Grievances
INSERT INTO `grievances` (`id`, `user_id`, `company_id`, `ticket_number`, `category`, `subject`, `status`, `priority`, `created_at`) VALUES
(1, 2, 1, 'TKT-2026-0801', 'Dividend', 'Non-receipt of Dividend Warrant for FY 2025-26', 'in_progress', 'high', '2026-08-10 10:20:00'),
(2, 2, 2, 'TKT-2026-0802', 'Dematerialisation', 'Assistance with converting physical certificate to Demat', 'resolved', 'medium', '2026-08-05 14:35:00'),
(3, 3, 1, 'TKT-2026-0803', 'Annual Report', 'Request for hard copy of Annual Report 2026', 'open', 'low', '2026-08-18 09:12:00');

-- Seed Grievance Conversation Messages
INSERT INTO `grievance_messages` (`id`, `grievance_id`, `sender_id`, `sender_role`, `message`, `created_at`) VALUES
(1, 1, 2, 'shareholder', 'Hello Registrar, I have not received my dividend payout of $4.50 per share for my 450 shares in Apex Tech. My bank details are updated on the portal.', '2026-08-10 10:20:00'),
(2, 1, 1, 'admin', 'Dear Mr. John Doe, We have verified your record. The ECS mandate returned an IFSC update requirement. We have re-queued the transfer to your Chase Bank account ending in 9012. It will reflect in 48 banking hours.', '2026-08-11 11:45:00'),
(3, 2, 2, 'shareholder', 'Could you please provide the DRF (Demat Request Form) and procedure for Horizon Energy shares?', '2026-08-05 14:35:00'),
(4, 2, 1, 'admin', 'Dear Shareholder, Please submit the physical certificate along with DRF duly signed to our corporate office. We have sent the form instructions to your registered email.', '2026-08-06 16:00:00'),
(5, 3, 3, 'shareholder', 'I would like a printed copy of Apex Technologies Integrated Annual Report mailed to my postal address.', '2026-08-18 09:12:00');

-- Seed Contact Messages
INSERT INTO `contact_messages` (`id`, `user_id`, `company_id`, `subject`, `message`, `reply`, `status`, `replied_by`, `created_at`, `replied_at`) VALUES
(1, 2, 3, 'Query regarding Q2 Investor Conference Call Schedule', 'When will Titan Global Logistics be hosting the Q2 earnings conference call for retail shareholders?', 'Dear Mr. Doe, The Q2 investor call is scheduled for September 28 at 4:00 PM EST. Webcast link has been posted in company announcements.', 'replied', 1, '2026-08-12 16:30:00', '2026-08-13 10:15:00'),
(2, 3, 4, 'Change in tax deduction certificate request', 'Please send the TDS certificate for dividend withheld during last financial quarter.', NULL, 'unread', NULL, '2026-08-19 14:20:00', NULL);

-- Seed Initial Price Drop Notifications
INSERT INTO `notifications` (`id`, `user_id`, `company_id`, `type`, `channel`, `recipient_email`, `recipient_phone`, `title`, `message`, `old_price`, `new_price`, `drop_percent`, `individual_shares_held`, `individual_impact_value`, `status`, `is_read`, `created_at`) VALUES
(1, 2, 1, 'price_drop', 'both', 'john.shareholder@gmail.com', '+1 (555) 234-5678', 'ALERT: Apex Technologies (APEX) Share Price Dropped by -4.8%', 'Apex Technologies (APEX) market price dropped from $510.00 to $485.50 (-4.80%). For your 450 shares, total holding valuation decreased by -$11,025.00.', 510.00, 485.50, 4.80, 450, 11025.00, 'delivered', 0, '2026-08-20 14:30:00'),
(2, 2, 2, 'dividend', 'both', 'john.shareholder@gmail.com', '+1 (555) 234-5678', 'Dividend Credited: Horizon Green Energy Corp', 'Interim dividend of $2.20 per share ($2,640.00 for your 1,200 shares) has been queued to your bank account.', NULL, NULL, NULL, 1200, 2640.00, 'delivered', 1, '2026-08-19 10:00:00'),
(3, 3, 1, 'price_drop', 'both', 'sarah.investor@gmail.com', '+1 (555) 987-6543', 'ALERT: Apex Technologies (APEX) Share Price Dropped by -4.8%', 'Apex Technologies (APEX) market price dropped from $510.00 to $485.50 (-4.80%). For your 150 shares, total holding valuation decreased by -$3,675.00.', 510.00, 485.50, 4.80, 150, 3675.00, 'delivered', 0, '2026-08-20 14:30:00');
