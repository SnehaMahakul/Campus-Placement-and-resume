CREATE DATABASE IF NOT EXISTS campus_placement_ats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_placement_ats;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('student','recruiter','admin') NOT NULL DEFAULT 'student',
  branch VARCHAR(100) DEFAULT NULL,
  cgpa DECIMAL(4,2) DEFAULT NULL,
  graduation_year YEAR DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE drives (
  id INT AUTO_INCREMENT PRIMARY KEY,
  company VARCHAR(150) NOT NULL,
  job_role VARCHAR(150) NOT NULL,
  description TEXT,
  eligible_branch VARCHAR(255) DEFAULT NULL,
  min_cgpa DECIMAL(4,2) NOT NULL DEFAULT 0,
  graduation_year YEAR DEFAULT NULL,
  drive_date DATETIME NOT NULL,
  application_deadline DATETIME NOT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  drive_id INT NOT NULL,
  resume_path VARCHAR(255) NOT NULL,
  resume_text LONGTEXT,
  parsed_keywords TEXT,
  status ENUM('Applied','Shortlisted','Rejected','Selected','Offer Released') NOT NULL DEFAULT 'Applied',
  applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_application (student_id, drive_id),
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (drive_id) REFERENCES drives(id) ON DELETE CASCADE
);

CREATE TABLE application_rounds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  round_name VARCHAR(100) NOT NULL,
  round_number INT NOT NULL,
  round_date DATETIME DEFAULT NULL,
  status ENUM('Pending','Cleared','Rejected') NOT NULL DEFAULT 'Pending',
  remarks VARCHAR(500) DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_round (application_id, round_number),
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE TABLE offers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL UNIQUE,
  package_lpa DECIMAL(8,2) DEFAULT NULL,
  offer_date DATE DEFAULT NULL,
  joining_date DATE DEFAULT NULL,
  status ENUM('Pending','Accepted','Declined','Withdrawn') NOT NULL DEFAULT 'Pending',
  notes TEXT,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE TABLE student_resumes (
  student_id INT PRIMARY KEY,
  resume_path VARCHAR(255) NOT NULL,
  resume_text LONGTEXT,
  parsed_keywords TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Default placement cell admin (email: admin@campus.edu / password: Admin@123)
INSERT IGNORE INTO users (name, email, password, role)
VALUES (
  'Placement Cell',
  'admin@campus.edu',
  '$2y$12$dc0d5b0YGKWMgX1wy9a5vu5sa5ldYQcnjTeoKFPjXS90ikd0KT3NW',
  'admin'
);

SET @default_admin_id = (SELECT id FROM users WHERE email = 'admin@campus.edu' LIMIT 1);

-- Default active placement drives
INSERT INTO drives (company, job_role, description, eligible_branch, min_cgpa, graduation_year, drive_date, application_deadline, created_by)
VALUES
(
  'TCS',
  'Associate Software Engineer',
  'Campus hiring for entry-level software engineering roles covering web development, databases, and cloud fundamentals.',
  'BCA, B.Tech, CSE, IT, MCA',
  6.50,
  NULL,
  DATE_ADD(NOW(), INTERVAL 17 DAY),
  DATE_ADD(NOW(), INTERVAL 10 DAY),
  @default_admin_id
),
(
  'Infosys',
  'Systems Engineer Trainee',
  'Open campus drive for graduating students interested in full-stack engineering, testing, and enterprise applications.',
  NULL,
  6.00,
  NULL,
  DATE_ADD(NOW(), INTERVAL 21 DAY),
  DATE_ADD(NOW(), INTERVAL 14 DAY),
  @default_admin_id
),
(
  'Wipro',
  'Full Stack Web Developer',
  'Hiring developers with skills in PHP, MySQL, JavaScript, HTML/CSS, and problem solving.',
  'BCA, CSE, IT, MCA',
  7.00,
  NULL,
  DATE_ADD(NOW(), INTERVAL 25 DAY),
  DATE_ADD(NOW(), INTERVAL 18 DAY),
  @default_admin_id
),
(
  'Accenture',
  'Associate Software & Data Analyst',
  'Entry-level technology consulting and analytics role with structured training.',
  NULL,
  6.50,
  NULL,
  DATE_ADD(NOW(), INTERVAL 28 DAY),
  DATE_ADD(NOW(), INTERVAL 21 DAY),
  @default_admin_id
);
