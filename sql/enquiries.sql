-- Non-destructive table creation for BCA Classes in Ranchi enquiries.
-- Safe to run on an existing database without affecting other tables.

CREATE TABLE IF NOT EXISTS bca_enquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  student_name VARCHAR(120) NOT NULL,
  whatsapp_number VARCHAR(20) NOT NULL,
  email VARCHAR(190) DEFAULT NULL,
  college_name VARCHAR(180) NOT NULL,
  current_semester VARCHAR(60) NOT NULL,
  interested_course VARCHAR(140) NOT NULL,
  message TEXT DEFAULT NULL,
  ip_hash CHAR(64) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_created_at (created_at),
  KEY idx_semester (current_semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

