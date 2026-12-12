# Campus Placement & Resume ATS Portal

A beginner-friendly PHP + MySQL project for college campus placements.

## Features
- Student registration and login
- Student profile with branch, CGPA and graduation year
- PDF resume upload (with file validation)
- Resume text extraction and keyword parsing using `smalot/pdfparser`
- Recruiter/admin drive creation and scheduling
- Eligibility filtering using branch, CGPA and graduation year
- Student applications to eligible drives
- Multi-round shortlist pipeline (Aptitude, Technical, HR, etc.)
- Offer status tracking

## Requirements
- PHP 8.1+
- MySQL 5.7+ / MariaDB
- XAMPP, WAMP or LAMP
- Composer

## Installation (XAMPP)
1. Extract this folder into `C:\xampp\htdocs\campus_placement_ats`.
2. Start **Apache** and **MySQL** from XAMPP.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create/import the database by importing `database.sql`.
5. Open `config/database.php` and set your MySQL username/password.
6. Open a terminal in this project folder and run:
   ```bash
   composer install
   ```
   This installs the PDF parser used for resume keyword extraction.
7. Make sure PHP can write to `uploads/resumes/`. The folder is included; on Linux use suitable write permissions.
8. Visit `http://localhost/campus_placement_ats/`.

## First admin account
Register a normal student account first, then run this SQL in phpMyAdmin (replace the email):
```sql
UPDATE users SET role='admin' WHERE email='your-email@example.com';
```
Log out and log in again. Admin/recruiter users can create placement drives and manage application rounds.

## Test workflow
1. Register as a student and complete your profile.
2. Upload a text-based PDF resume.
3. Log in as admin and create a drive with eligibility requirements and dates.
4. Log in as student, open Drives and apply.
5. Admin opens Applications and updates each round status.
6. When selected, admin adds an offer and updates its status.

## Important notes
- This is an academic MVP, not a production-ready hiring system.
- Scanned/image-only PDFs need OCR; this project extracts text from text-based PDFs.
- Never upload executable files. Keep `uploads/resumes/.htaccess` enabled on Apache.
- For production, add CSRF protection, email verification, password reset, audit logs, rate limiting, malware scanning, HTTPS, and stricter recruiter permissions.
