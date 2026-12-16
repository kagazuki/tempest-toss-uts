CREATE DATABASE IF NOT EXISTS toss_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE toss_db;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(254) NOT NULL,
  staff_number VARCHAR(30) NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('student', 'coordinator', 'admin') NOT NULL DEFAULT 'student',
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_staff_number (staff_number)
) ENGINE=InnoDB;

CREATE TABLE study_programs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_code VARCHAR(30) NOT NULL,
  program_name VARCHAR(150) NOT NULL,
  faculty_name VARCHAR(150) NOT NULL,
  campus_name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_study_programs_code (program_code)
) ENGINE=InnoDB;

CREATE TABLE students (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  study_program_id BIGINT UNSIGNED NOT NULL,
  student_number VARCHAR(30) NOT NULL,
  academic_status ENUM('active', 'inactive', 'alumni', 'leave') NOT NULL DEFAULT 'active',
  enrollment_year YEAR,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_students_user (user_id),
  UNIQUE KEY uq_students_number (student_number),
  CONSTRAINT fk_students_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_students_program
    FOREIGN KEY (study_program_id) REFERENCES study_programs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE letter_types (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_letter_types_code (code),
  UNIQUE KEY uq_letter_types_name (name)
) ENGINE=InnoDB;

CREATE TABLE password_reset_tokens (
  email VARCHAR(255) NOT NULL,
  token VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL,
  PRIMARY KEY (email)
) ENGINE=InnoDB;

CREATE TABLE letter_applications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_number VARCHAR(40) NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  letter_type_id BIGINT UNSIGNED NOT NULL,
  document_language ENUM('id', 'en') NOT NULL DEFAULT 'id',
  status ENUM('waiting', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'waiting',
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_letter_applications_number (application_number),
  KEY idx_applications_student_status (student_id, status),
  KEY idx_applications_type_submitted (letter_type_id, submitted_at),
  CONSTRAINT fk_applications_student
    FOREIGN KEY (student_id) REFERENCES students (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_applications_letter_type
    FOREIGN KEY (letter_type_id) REFERENCES letter_types (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE application_status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id BIGINT UNSIGNED NOT NULL,
  changed_by_user_id BIGINT UNSIGNED NULL,
  old_status ENUM('waiting', 'approved', 'rejected', 'cancelled') NULL,
  new_status ENUM('waiting', 'approved', 'rejected', 'cancelled', 'file_uploaded', 'file_verified', 'file_rejected') NOT NULL,
  note TEXT NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_status_history_application_date (application_id, changed_at),
  CONSTRAINT fk_status_history_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_status_history_user
    FOREIGN KEY (changed_by_user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE approvals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id BIGINT UNSIGNED NOT NULL,
  approver_user_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  note TEXT NULL,
  decided_at TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_approvals_application (application_id),
  KEY idx_approvals_approver_decision (approver_user_id, decision),
  CONSTRAINT fk_approvals_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_approvals_approver
    FOREIGN KEY (approver_user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id CHAR(36) NOT NULL,
  type VARCHAR(255) NOT NULL,
  notifiable_type VARCHAR(255) NOT NULL,
  notifiable_id BIGINT UNSIGNED NOT NULL,
  data TEXT NOT NULL,
  read_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  KEY idx_notifications_notifiable (notifiable_type, notifiable_id, read_at)
) ENGINE=InnoDB;

CREATE TABLE letter_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id BIGINT UNSIGNED NOT NULL,
  uploaded_by_user_id BIGINT UNSIGNED NULL,
  document_kind ENUM('attachment', 'issued_letter') NOT NULL DEFAULT 'attachment',
  original_filename VARCHAR(255) NOT NULL,
  storage_path VARCHAR(500) NOT NULL,
  mime_type VARCHAR(127) NOT NULL,
  file_size_bytes BIGINT UNSIGNED NOT NULL,
  review_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  review_note TEXT NULL,
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at TIMESTAMP NULL,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_documents_application_kind (application_id, document_kind),
  KEY idx_documents_kind_review (document_kind, review_status),
  CONSTRAINT fk_documents_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_documents_uploader
    FOREIGN KEY (uploaded_by_user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_documents_reviewer
    FOREIGN KEY (reviewed_by_user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE course_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  course_code VARCHAR(30) NOT NULL,
  course_name VARCHAR(150) NOT NULL,
  class_name VARCHAR(50) NULL,
  semester VARCHAR(30) NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_course_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE research_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  research_type VARCHAR(100) NOT NULL,
  research_title VARCHAR(255) NOT NULL,
  institution_name VARCHAR(200) NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_research_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE internship_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  company_name VARCHAR(200) NOT NULL,
  position_name VARCHAR(150) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_internship_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dispensation_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  purpose VARCHAR(200) NOT NULL,
  event_name VARCHAR(200) NULL,
  start_date DATETIME NOT NULL,
  end_date DATETIME NOT NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_dispensation_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE scholarship_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  scholarship_name VARCHAR(200) NOT NULL,
  provider_name VARCHAR(200) NULL,
  scholarship_period VARCHAR(100) NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_scholarship_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE good_conduct_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  purpose VARCHAR(200) NOT NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_good_conduct_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE competition_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  competition_name VARCHAR(200) NOT NULL,
  organizer_name VARCHAR(200) NULL,
  competition_level VARCHAR(100) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_competition_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE active_letter_details (
  application_id BIGINT UNSIGNED NOT NULL,
  purpose VARCHAR(200) NOT NULL,
  purpose_description TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT fk_active_details_application
    FOREIGN KEY (application_id) REFERENCES letter_applications (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO letter_types (code, name) VALUES
  ('course', 'Course Cover Letter'),
  ('active', 'Active Student Certificate'),
  ('research', 'Research Cover Letter'),
  ('internship', 'Internship Cover Letter'),
  ('dispensation', 'Dispensation Letter'),
  ('scholarship', 'Scholarship Recommendation Letter'),
  ('good_conduct', 'Statement of Good Conduct'),
  ('competition', 'Competition Assignment Letter');
