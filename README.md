# Campus Placement Management System

A complete, database-connected college mini-project built with **HTML5, CSS3, JavaScript, PHP, and MySQL** for **XAMPP & phpMyAdmin**.

---

## 1. Technologies Used

- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** PHP 7.4+ / PHP 8.x (MySQLi with prepared statements)
- **Database:** MySQL / MariaDB (`campus_placement`)
- **Local Server:** XAMPP (Apache + MySQL + phpMyAdmin)

---

## 2. Demo Login Accounts

All demo passwords are stored in MySQL using `password_hash()` (bcrypt `$2y$10$`) and verified with `password_verify()`.

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@campusplacement.edu` | `Admin@123` |
| **Placement Officer** | `officer@campusplacement.edu` | `Officer@123` |
| **Student (Main Demo)** | `student@campusplacement.edu` | `Student@123` |
| **Company (Approved)** | `company@techvista.com` | `Company@123` |
| **Company (Pending Approval)** | `talent@finpulse.com` | `Company@123` |

Additional student accounts (all use password `Student@123`):
- `priya.verma@campusplacement.edu`
- `rohan.das@campusplacement.edu`
- `sneha.iyer@campusplacement.edu`
- `kabir.singh@campusplacement.edu`

---

## 3. Step-by-Step Installation on XAMPP (Windows)

1. **Install XAMPP:** Download and install XAMPP (with Apache, PHP, and MySQL) if not already installed.
2. **Copy Project Folder:** Copy or move the `CampusPlacement` folder into your XAMPP `htdocs` directory so the final path is:
   `C:\xampp\htdocs\CampusPlacement`
3. **Start Apache & MySQL:** Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
4. **Open phpMyAdmin:** Open your browser and visit `http://localhost/phpmyadmin/`.
5. **Import Database:**
   - Click **Import** in the top menu (or create a database named `campus_placement` first and select it).
   - Click **Choose File** and select:
     `C:\xampp\htdocs\CampusPlacement\database\campus_placement.sql`
   - Scroll down and click **Import** (or **Go**).
   - Confirm that 9 tables (`users`, `students`, `companies`, `placement_officers`, `jobs`, `applications`, `interviews`, `announcements`, `application_history`) are created and populated.
6. **Verify Database Config (`config/db.php`):**
   - Default XAMPP settings are already configured:
     - Host: `localhost`
     - User: `root`
     - Password: `""` (empty)
     - Database: `campus_placement`
7. **Ensure Resume Folder Permissions:** Verify `uploads/resumes/` exists (it is already created in the project).
8. **Run the Website:** Open your browser and visit:
   `http://localhost/CampusPlacement/`

---

## 4. Folder Structure

```
CampusPlacement/
├── index.php                  # Public landing page with live stats & jobs
├── about.php                  # About the Training & Placement Cell
├── companies.php              # Approved partner companies directory
├── jobs.php                   # Public job search & filtering
├── job_details.php            # Public job description page
├── announcements.php          # Placement notices & updates
├── login.php                  # Role-based login with demo quick-fill
├── register.php               # Student & Company registration
├── logout.php                 # Secure session logout
├── config/
│   ├── .htaccess              # Blocks direct web access to config files
│   ├── db.php                 # MySQLi connection, helpers & PDF upload validator
│   └── auth.php               # Session & role-based access control
├── includes/
│   ├── header.php             # Public navbar & flash alerts
│   ├── sidebar.php            # Dashboard sidebar & topbar
│   ├── footer.php             # Shared footer & JS loader
│   ├── announcements_partial.php
│   └── reports_partial.php
├── student/
│   ├── dashboard.php          # Student overview & eligibility summary
│   ├── profile.php            # Profile edit & PDF resume upload
│   ├── jobs.php               # Job search & eligible-only filter
│   ├── job_details.php        # Job details & application form
│   ├── apply.php              # Backend job application processor
│   └── applications.php       # Application tracking & interview schedules
├── company/
│   ├── dashboard.php          # Company stats & recent applications
│   ├── profile.php            # Company profile management
│   ├── post_job.php           # Create, edit, toggle & delete jobs
│   └── applicants.php         # View resumes, shortlist/reject & schedule interviews
├── admin/
│   ├── dashboard.php          # System-wide stats & pending alerts
│   ├── students.php           # Add, edit, verify & delete students
│   ├── companies.php          # Approve, reject & delete companies
│   ├── jobs.php               # Verify, toggle & remove job postings
│   ├── applications.php       # Manage all student applications
│   ├── users.php              # Manage accounts & create officers/admins
│   ├── announcements.php      # Manage placement notices
│   └── reports.php            # Placement reports & CSV export
├── placement_officer/
│   ├── dashboard.php          # Officer overview & pending verifications
│   ├── students.php           # Verify student academic details
│   ├── companies.php          # View registered partner companies
│   ├── jobs.php               # Verify placement opportunities
│   ├── applications.php       # Monitor all applications
│   ├── interviews.php         # Schedule interviews & record outcomes
│   ├── announcements.php      # Publish placement notices
│   └── reports.php            # Placement reports & CSV export
├── assets/
│   ├── css/style.css
│   ├── js/script.js
│   └── images/campus-hero.svg
├── uploads/resumes/
└── database/campus_placement.sql
```

---

## 5. Step-by-Step Faculty Demonstration Guide

Follow this 5-minute flow during your viva or mini-project demo:

1. **Homepage (`index.php`):** Show the live MySQL statistics, latest approved jobs, and recruitment workflow.
2. **Student Registration & Resume (`register.php` -> `student/profile.php`):** Register a new student (or log in as `student@campusplacement.edu`), update skills/CGPA, and upload a sample `.pdf` resume.
3. **Eligibility Check & Application (`student/jobs.php` -> `student/job_details.php`):** Filter "Eligible Only" jobs, open a job, and submit an application. Show how ineligible jobs block submission automatically.
4. **Company Workflow (`company/post_job.php`):** Log in as `company@techvista.com`, post a new job (note it starts as **Pending** verification).
5. **Placement Officer / Admin Verification (`placement_officer/jobs.php` or `admin/jobs.php`):** Log in as `officer@campusplacement.edu` or `admin@campusplacement.edu`, approve the pending job (and approve `FinPulse Analytics` in `admin/companies.php`), and show it now appears to students.
6. **Shortlisting & Interview Scheduling (`company/applicants.php` & `placement_officer/interviews.php`):** View the student's PDF resume, shortlist the applicant, schedule an interview, and mark final selection (`Selected`).
7. **Student Result & Reports (`student/applications.php` & `admin/reports.php`):** Log back in as the student to show the scheduled interview and final `Selected` status, then show department-wise statistics and CSV export in Reports.

