-- =============================================================
--  Unique VoIP Support Portal — database structure + demo data
--  CIT Final Project. ALL people, companies, emails and numbers
--  below are FICTIONAL. Emails use the reserved ".example" domain.
--
--  How to use:
--   1. In phpMyAdmin, create (or select) your database.
--   2. Import this file.
--  Re-importing this file at any time RESETS the demo data
--  (handy right before your presentation).
--
--  Demo logins (local testing only — the live site uses a different admin password):
--    Clients: melissa.carter@summitdental.example  / Client2026!
--             (all 5 client accounts use Client2026!)
--    IT Admin: jordan.reyes@uniquevoip.example     / Admin2026!
-- =============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ticket_replies;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------
-- users: both clients and IT administrators
-- -------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  company_name  VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('client','admin') NOT NULL DEFAULT 'client'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- tickets: one user (client) can submit many tickets
-- -------------------------------------------------------------
CREATE TABLE tickets (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  subject          VARCHAR(150) NOT NULL,
  category         ENUM('Network Connectivity','Dropped Calls','One-Way Audio',
                        'SMS & Messaging','Call Routing & Forwarding',
                        'Device Registration','Number Porting','Voicemail & IVR',
                        'General Technical Support') NOT NULL,
  description      TEXT NOT NULL,
  extension_number VARCHAR(10) NOT NULL,
  device_type      VARCHAR(50) NOT NULL,
  priority         ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  status           ENUM('Open','In Progress','Pending','Resolved') NOT NULL DEFAULT 'Open',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_tickets_user (user_id),
  INDEX idx_tickets_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1001;

-- -------------------------------------------------------------
-- ticket_replies: one ticket can have many replies
-- (written by the client who owns it or by an IT admin)
-- -------------------------------------------------------------
CREATE TABLE ticket_replies (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  message    TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_replies_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_replies_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  INDEX idx_replies_ticket (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================================
--  DEMO DATA (fictional)
-- =============================================================

-- Passwords are stored as bcrypt hashes (PHP password_hash).
-- Client2026! -> $2y$10$6a9y...   Admin2026! -> $2y$10$cBLr...
INSERT INTO users (id, name, company_name, email, password_hash, role) VALUES
(1, 'Jordan Reyes',   'Unique VoIP',            'jordan.reyes@uniquevoip.example',      '$2y$10$cBLrqPfo/LYRsnrx5p3ZweH7yANW1iWjvfmkL8GdxA3SBPkaSxJsK', 'admin'),
(2, 'Priya Nair',     'Unique VoIP',            'priya.nair@uniquevoip.example',        '$2y$10$cBLrqPfo/LYRsnrx5p3ZweH7yANW1iWjvfmkL8GdxA3SBPkaSxJsK', 'admin'),
(3, 'Melissa Carter', 'Summit Dental Group',    'melissa.carter@summitdental.example',  '$2y$10$6a9yngkupLGgKTP8rcanueIB5.EBxg3kUj7LCvs5MfkM3NCmjrQb6', 'client'),
(4, 'Derek Owens',    'Pacific Auto Solutions', 'derek.owens@pacificauto.example',      '$2y$10$6a9yngkupLGgKTP8rcanueIB5.EBxg3kUj7LCvs5MfkM3NCmjrQb6', 'client'),
(5, 'Angela Brooks',  'Horizon Medical Center', 'angela.brooks@horizonmedical.example', '$2y$10$6a9yngkupLGgKTP8rcanueIB5.EBxg3kUj7LCvs5MfkM3NCmjrQb6', 'client'),
(6, 'Marcus Lee',     'Oakline Financial',      'marcus.lee@oaklinefinancial.example',  '$2y$10$6a9yngkupLGgKTP8rcanueIB5.EBxg3kUj7LCvs5MfkM3NCmjrQb6', 'client'),
(7, 'Sofia Ramirez',  'Westbridge Logistics',   'sofia.ramirez@westbridge.example',     '$2y$10$6a9yngkupLGgKTP8rcanueIB5.EBxg3kUj7LCvs5MfkM3NCmjrQb6', 'client');

-- Dates are relative to "now" so the demo always looks current.
INSERT INTO tickets (id, user_id, subject, category, description, extension_number, device_type, priority, status, created_at, updated_at) VALUES
-- Summit Dental Group
(1001, 3, 'Calls dropping after about 30 seconds at front desk', 'Dropped Calls',
 'Since Monday, every call at the front desk disconnects at roughly the 30-second mark. Callers hear silence and then the line drops. It happens on inbound and outbound calls. Patients are calling back frustrated.',
 '101', 'Desk Phone', 'High', 'In Progress', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 1 DAY),
(1002, 3, 'Update after-hours greeting for holiday schedule', 'Voicemail & IVR',
 'We will be closed December 24 through December 26. Please update the after-hours greeting so patients know when we reopen and who to call for dental emergencies.',
 '100', 'Desk Phone', 'Low', 'Resolved', NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 10 DAY),
(1003, 3, 'Add hygienist extension to main ring group', 'Call Routing & Forwarding',
 'We hired a new hygienist at extension 104. Please add her phone to the main reception ring group so it rings with the front desk phones.',
 '104', 'Desk Phone', 'Medium', 'Open', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),

-- Pacific Auto Solutions
(1004, 4, 'Service desk phones show "No Service" after power outage', 'Device Registration',
 'We had a power outage this morning. Since power came back, all four phones at the service desk show "No Service" and cannot make or receive calls. We already unplugged and restarted them.',
 '210', 'Desk Phone', 'Critical', 'Open', NOW() - INTERVAL 3 HOUR, NOW() - INTERVAL 3 HOUR),
(1005, 4, 'Set up softphone for new mobile sales rep', 'Device Registration',
 'Our new sales rep works off-site and needs the softphone app on his cell phone using extension 225.',
 '225', 'Softphone (Mobile)', 'Medium', 'Resolved', NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 13 DAY),
(1006, 4, 'Port main number for our second location', 'Number Porting',
 'We are opening a second shop and want to move its existing main number from the old carrier to our Unique VoIP account.',
 '200', 'Desk Phone', 'Medium', 'Pending', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 4 DAY),

-- Horizon Medical Center
(1007, 5, 'Nurses station cannot hear callers (one-way audio)', 'One-Way Audio',
 'At the 2nd floor nurses station we can be heard by callers, but we cannot hear them at all. This is happening on most outside calls since this morning. Internal calls are fine.',
 '320', 'Desk Phone', 'Critical', 'In Progress', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 20 HOUR),
(1008, 5, 'Callers stuck in auto attendant loop when pressing 2', 'Voicemail & IVR',
 'Patients who press 2 for billing hear the main menu again instead of reaching the billing department. Some patients have given up and called our cell phones instead.',
 '300', 'Desk Phone', 'High', 'Pending', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY),
(1009, 5, 'Choppy audio in the afternoons', 'Network Connectivity',
 'Between about 1pm and 4pm, call audio becomes choppy and robotic. Mornings are fine.',
 '312', 'Conference Phone', 'Low', 'Resolved', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 17 DAY),

-- Oakline Financial
(1010, 6, 'Outbound text messages not being delivered', 'SMS & Messaging',
 'Text messages we send to clients from our business number show as sent in the app, but clients say they never receive them. Incoming texts still work.',
 '410', 'Softphone (Desktop)', 'High', 'In Progress', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY),
(1011, 6, 'How do I park a call and pick it up at another desk?', 'General Technical Support',
 'Our advisors want to answer a call at reception and transfer it to whoever is free. What is the easiest way to do that?',
 '400', 'Desk Phone', 'Low', 'Resolved', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 8 DAY),
(1012, 6, 'Forward after-hours calls to on-call advisor', 'Call Routing & Forwarding',
 'After 6pm on weekdays, we want calls to the main line to forward to our on-call advisor''s cell phone instead of going to voicemail.',
 '400', 'Desk Phone', 'Medium', 'Open', NOW() - INTERVAL 10 HOUR, NOW() - INTERVAL 10 HOUR),

-- Westbridge Logistics
(1013, 7, 'Call forwarding to dispatch cell phone not working', 'Call Routing & Forwarding',
 'Dispatch extension 520 is set to forward to the dispatcher''s cell phone when unanswered, but calls just ring out and go to voicemail.',
 '520', 'Desk Phone', 'High', 'Pending', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 3 DAY),
(1014, 7, 'Cordless handset drops calls on the loading dock', 'Dropped Calls',
 'Our cordless (DECT) handsets drop calls when warehouse staff walk out to the back loading dock.',
 '540', 'Cordless / DECT Handset', 'Medium', 'Resolved', NOW() - INTERVAL 18 DAY, NOW() - INTERVAL 14 DAY),
(1015, 7, 'Request: add a toll-free number for customer service', 'Number Porting',
 'We would like a new toll-free number that rings our customer service team at extensions 501 through 504.',
 '501', 'Desk Phone', 'Low', 'Open', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY);

INSERT INTO ticket_replies (ticket_id, user_id, message, created_at) VALUES
-- 1001 Summit Dental — dropped calls
(1001, 1, 'Hi Melissa, thanks for the detailed report. Calls that drop at a consistent ~30 seconds usually mean the call setup is not completing through the office router. Is this happening on all front desk phones, and has any network equipment changed recently?', NOW() - INTERVAL 5 DAY),
(1001, 3, 'It is all three front desk phones. Our internet provider replaced our router last week.', NOW() - INTERVAL 5 DAY + INTERVAL 2 HOUR),
(1001, 1, 'That lines up. Many new routers have a feature called "SIP ALG" turned on by default, which interferes with VoIP calls. We are coordinating with your provider to disable it and will update you shortly.', NOW() - INTERVAL 1 DAY),
-- 1002 Summit Dental — holiday greeting
(1002, 2, 'Your holiday greeting has been recorded and scheduled to play December 24–26. Emergency callers will be directed to Dr. Carter''s on-call line.', NOW() - INTERVAL 10 DAY - INTERVAL 3 HOUR),
(1002, 3, 'Perfect, thank you!', NOW() - INTERVAL 10 DAY),
-- 1005 Pacific Auto — softphone
(1005, 1, 'Extension 225 is ready. We sent setup instructions to the rep. He just needs to install the softphone app and sign in. Let us know if he has any trouble.', NOW() - INTERVAL 14 DAY),
(1005, 4, 'He is up and running. Thanks!', NOW() - INTERVAL 13 DAY),
-- 1006 Pacific Auto — porting (pending on customer)
(1006, 2, 'Happy to help with the port. To submit the request we need the account holder name and service address exactly as they appear on the current carrier''s bill. Could you reply with those details?', NOW() - INTERVAL 4 DAY),
-- 1007 Horizon Medical — one-way audio
(1007, 1, 'Hi Angela, one-way audio is usually caused by a firewall blocking the voice traffic coming back in. Did your IT team make any firewall or network changes yesterday?', NOW() - INTERVAL 22 HOUR),
(1007, 5, 'Yes, our IT contractor installed a new firewall last night.', NOW() - INTERVAL 21 HOUR),
(1007, 1, 'Thanks, that is very likely the cause. We are sending your contractor the list of voice ports that need to be allowed. We will confirm once audio is restored.', NOW() - INTERVAL 20 HOUR),
-- 1008 Horizon Medical — IVR loop (pending on customer)
(1008, 2, 'We found that option 2 currently points back to the main menu. Which extension or ring group should billing calls go to?', NOW() - INTERVAL 2 DAY),
-- 1009 Horizon Medical — choppy audio
(1009, 1, 'We reviewed your network graphs. Afternoon backups were saturating your internet connection. We enabled voice priority (QoS) on your router so calls always get bandwidth first.', NOW() - INTERVAL 18 DAY),
(1009, 5, 'Calls sound clear this week. Thank you!', NOW() - INTERVAL 17 DAY),
-- 1010 Oakline — SMS
(1010, 2, 'Hi Marcus, outbound business texting now requires the sending number to be registered with the carriers. Your number''s registration is incomplete. We have resubmitted it and are waiting for approval.', NOW() - INTERVAL 1 DAY),
-- 1011 Oakline — call park
(1011, 1, 'Press the Park key during the call and note the slot number (for example, 701). At any other phone, dial that slot number to pick up the call. We have added Park keys to all your phones.', NOW() - INTERVAL 8 DAY - INTERVAL 2 HOUR),
(1011, 6, 'Works great, thanks.', NOW() - INTERVAL 8 DAY),
-- 1013 Westbridge — forwarding (pending on customer)
(1013, 1, 'We corrected the forwarding rule on extension 520. Could you place a test call to the dispatch line and let it ring, then let us know if it reaches the cell phone?', NOW() - INTERVAL 3 DAY),
-- 1014 Westbridge — DECT drops
(1014, 2, 'The loading dock is outside the range of your current base station. We shipped a DECT repeater for the back wall. Once it is plugged in, the handsets will pair automatically.', NOW() - INTERVAL 16 DAY),
(1014, 7, 'Repeater is installed and calls no longer drop on the dock.', NOW() - INTERVAL 14 DAY);
