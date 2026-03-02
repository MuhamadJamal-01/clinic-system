-- Clinic Queue REAL v3 (PHP + MySQL)
-- Features: doctor schedules, recurring slots, queue numbers, check-in, waiting screen, roles, patient lookup/cancel OTP (queued SMS), reports export.
CREATE DATABASE IF NOT EXISTS clinic_queue
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clinic_queue;

-- Doctors with schedule settings
CREATE TABLE IF NOT EXISTS doctors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  specialty VARCHAR(100) NULL,
  is_active TINYINT(1) DEFAULT 1,

  work_start TIME NOT NULL DEFAULT '09:00:00',
  work_end   TIME NOT NULL DEFAULT '21:00:00',
  slot_min   INT NOT NULL DEFAULT 20,

  break_start TIME NULL,
  break_end   TIME NULL,

  -- 0=Sun .. 6=Sat. store like JSON: [0,1,2,3,4,5] or [1,2,3,4,5]
  working_days_json VARCHAR(50) NOT NULL DEFAULT '[0,1,2,3,4,5,6]'
);

CREATE TABLE IF NOT EXISTS time_slots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  day_date DATE NOT NULL,
  time_from TIME NOT NULL,
  time_to TIME NOT NULL,
  is_available TINYINT(1) DEFAULT 1,
  is_closed TINYINT(1) DEFAULT 0, -- for holidays/closures
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_slot (doctor_id, day_date, time_from),
  INDEX idx_doc_day (doctor_id, day_date),
  INDEX idx_day_time (day_date, time_from)
);

CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  slot_id INT NOT NULL,

  patient_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,

  -- queue number per doctor/day: Q001, Q002...
  queue_no VARCHAR(10) NOT NULL,

  status ENUM('PENDING','APPROVED','CHECKED_IN','DONE','CANCELLED') DEFAULT 'PENDING',
  checked_in TINYINT(1) DEFAULT 0,

  -- cancellation OTP
  otp_code VARCHAR(10) NULL,
  otp_expires_at DATETIME NULL,

  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
  FOREIGN KEY (slot_id) REFERENCES time_slots(id) ON DELETE CASCADE,
  UNIQUE KEY unique_slot (slot_id),
  INDEX idx_phone (phone),
  INDEX idx_status (status),
  INDEX idx_doc_queue (doctor_id, queue_no)
);

-- Track "current serving" number per doctor per day
CREATE TABLE IF NOT EXISTS queue_state (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  day_date DATE NOT NULL,
  current_queue_no VARCHAR(10) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_state (doctor_id, day_date),
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- Admins with roles
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('MANAGER','RECEPTION','DOCTOR') NOT NULL DEFAULT 'MANAGER',
  doctor_id INT NULL,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_username VARCHAR(50) NULL,
  action VARCHAR(50) NOT NULL,
  details VARCHAR(255) NULL,
  ip VARCHAR(60) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_action (action),
  INDEX idx_created (created_at)
);

-- Optional SMS queue
CREATE TABLE IF NOT EXISTS sms_queue (
  id INT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(30) NOT NULL,
  message VARCHAR(400) NOT NULL,
  status ENUM('PENDING','SENT','FAILED') DEFAULT 'PENDING',
  provider_response VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  sent_at TIMESTAMP NULL
);

-- Seed doctors
INSERT INTO doctors (name, specialty, working_days_json) VALUES
('Dr. Ahmed Karim', 'General', '[0,1,2,3,4,5]'),
('Dr. Sara Ali', 'Internal Medicine', '[0,1,2,3,4,5]'),
('Dr. Rawan Hassan', 'Dentist', '[0,1,2,3,4,5]'),
('Dr. Yasin Mahmood', 'Pediatrics', '[0,1,2,3,4,5]'),
('Dr. Lana Omer', 'Dermatology', '[0,1,2,3,4,5]')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Default manager admin: admin / 123456
INSERT INTO admins (username, password_hash, role)
VALUES ('admin', '$2y$10$PpQqjzUoT3i8x2nCwTg9uOQq0aXKf3mV5Qm4oQW8h6d8R6Xb2oU4S', 'MANAGER')
ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role='MANAGER';
