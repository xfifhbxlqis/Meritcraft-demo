CREATE DATABASE IF NOT EXISTS meritcraft CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE meritcraft;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('teacher','admin') NOT NULL DEFAULT 'teacher',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
  student_id INT AUTO_INCREMENT PRIMARY KEY,
  student_number VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  class_name VARCHAR(50) NOT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_students_creator FOREIGN KEY (created_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activities (
  activity_id INT AUTO_INCREMENT PRIMARY KEY,
  activity_name VARCHAR(150) NOT NULL,
  category ENUM('Club and Association','Uniformed Unit','Sports and Games','Extra Cocurricular') NOT NULL,
  activity_date DATE NULL,
  description TEXT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activities_creator FOREIGN KEY (created_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS submissions (
  submission_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  activity_id INT NOT NULL,
  entered_by INT NOT NULL,
  merit_value DECIMAL(5,2) NOT NULL DEFAULT 0,
  activity_date DATE NOT NULL,
  remarks TEXT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sub_student FOREIGN KEY (student_id) REFERENCES students(student_id),
  CONSTRAINT fk_sub_activity FOREIGN KEY (activity_id) REFERENCES activities(activity_id),
  CONSTRAINT fk_sub_teacher FOREIGN KEY (entered_by) REFERENCES users(user_id),
  INDEX idx_submission_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS evidence (
  evidence_id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_evidence_submission FOREIGN KEY (submission_id) REFERENCES submissions(submission_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS verifications (
  verification_id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL UNIQUE,
  teacher_id INT NOT NULL,
  status ENUM('Approved','Rejected') NOT NULL,
  remarks TEXT NULL,
  verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_verification_submission FOREIGN KEY (submission_id) REFERENCES submissions(submission_id),
  CONSTRAINT fk_verification_teacher FOREIGN KEY (teacher_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS merit_records (
  merit_record_id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL UNIQUE,
  student_id INT NOT NULL,
  merit_points DECIMAL(5,2) NOT NULL,
  school_year YEAR NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_merit_submission FOREIGN KEY (submission_id) REFERENCES submissions(submission_id),
  CONSTRAINT fk_merit_student FOREIGN KEY (student_id) REFERENCES students(student_id)
) ENGINE=InnoDB;
