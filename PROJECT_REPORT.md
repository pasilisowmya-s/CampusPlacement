# COLLEGE MINI-PROJECT REPORT
## CAMPUS PLACEMENT MANAGEMENT SYSTEM

---

## 1. Title Page

- **Project Title:** Campus Placement Management System
- **Domain:** Web Application Development (Full-Stack PHP & MySQL)
- **Course:** B.Tech Computer Science and Engineering (Artificial Intelligence & Machine Learning)
- **Technologies:** HTML5, CSS3, JavaScript, PHP, MySQL, XAMPP, phpMyAdmin
- **Database Name:** `campus_placement`

---

## 2. Abstract

The **Campus Placement Management System** is a role-based web application developed to automate and streamline campus recruitment activities within an educational institution. Traditionally, college placement cells rely on manual spreadsheets, paper resumes, and physical notice boards, leading to communication delays, eligibility errors, and difficulty tracking student outcomes. This system unifies four key stakeholders—**Students, Recruiting Companies, Placement Officers, and Administrators**—on a single responsive portal built using HTML5, CSS3, JavaScript, PHP, and MySQL. Students can manage academic profiles, upload PDF resumes, check automatic CGPA/department eligibility, apply for verified drives, and track interview schedules. Companies can post job opportunities, inspect student resumes, shortlist or reject applicants, and schedule interviews. Placement Officers and Administrators verify students, companies, and job postings while generating department-wise and company-wise placement reports.

---

## 3. Introduction

Campus recruitment is one of the most critical processes for final-year engineering students and college Training & Placement (T&P) Cells. Managing hundreds of student profiles, verifying academic eligibility criteria (such as minimum CGPA and eligible departments), coordinating company job drives, scheduling interviews, and compiling final placement statistics manually is time-consuming and error-prone. The Campus Placement Management System provides an organized, transparent, and secure digital workflow that handles the complete recruitment lifecycle from registration to final offer selection.

---

## 4. Problem Statement

In conventional manual placement workflows:
1. Student resumes and academic records are scattered across emails and Excel sheets.
2. Checking whether each applicant satisfies a company's minimum CGPA and branch eligibility requires tedious manual filtering.
3. Students often miss job deadlines, pre-placement announcements, or interview updates.
4. Placement officers lack real-time dashboards to track department-wise placement percentages and company-wise selections.

Therefore, a centralized database-driven portal is required to automate eligibility checks, role-based workflows, interview scheduling, and placement reporting.

---

## 5. Objectives

- To build a secure, session-authenticated web portal supporting four distinct user roles: **Student, Company, Placement Officer, and Admin**.
- To allow students to maintain academic profiles, upload PDF resumes, filter eligible jobs, and track application/interview statuses in real time.
- To enable recruiting companies to post jobs, review applicant resumes, update selection statuses, and schedule online/offline interviews.
- To empower Placement Officers and Administrators to verify companies, students, and job postings before they go live.
- To maintain an auditable database (`campus_placement`) using foreign keys, password hashing, and prepared SQL statements.
- To generate printable and CSV-exportable placement reports.

---

## 6. Existing System

In the existing manual/semi-digital system:
- Notices are circulated through physical notice boards or informal chat groups.
- Students fill out repetitive Google Forms for every recruiting company.
- Placement coordinators manually download and sort resumes into folders.
- Selection lists and interview schedules are compiled manually, creating delays and data inconsistency.

**Drawbacks of Existing System:** High manual effort, duplicate data entry, lack of eligibility validation, no centralized application history, and security risks when sharing student data.

---

## 7. Proposed System

The proposed **Campus Placement Management System** replaces fragmented manual steps with a single MySQL-backed PHP web application:
- **Single Profile & Resume:** Students enter academic details once and upload a validated PDF resume.
- **Automated Eligibility Engine:** Jobs specify `min_cgpa`, `eligible_departments`, and `deadline`; the system automatically evaluates student eligibility.
- **Two-Stage Verification:** Company registrations require Admin approval, and newly posted jobs require Admin/Placement Officer verification before appearing to students.
- **Integrated Interview Scheduling & Status History:** Every status transition (`Applied` -> `Shortlisted` -> `Interview Scheduled` -> `Selected` / `Rejected`) is tracked and stored in `application_history`.
- **Instant Analytics:** Admin and Placement Officer dashboards compute live placement rates, department statistics, and CSV reports.

---

## 8. Software and Hardware Requirements

### Software Requirements
- **Operating System:** Windows 10 / 11 (or Linux / macOS)
- **Web Server:** Apache HTTP Server (via XAMPP)
- **Backend Language:** PHP 7.4 or PHP 8.x
- **Database Server:** MySQL / MariaDB
- **Database Administration:** phpMyAdmin
- **Frontend:** HTML5, CSS3, JavaScript
- **Code Editor & Browser:** Visual Studio Code, Google Chrome / Firefox / Edge

### Hardware Requirements
- **Processor:** Intel Core i3 or equivalent (minimum)
- **RAM:** 4 GB minimum (8 GB recommended)
- **Storage:** 500 MB free disk space for XAMPP and project files
- **Display:** 1366 x 768 resolution or higher

---

## 9. Technologies Used

1. **HTML5:** Semantic structure for landing pages, forms, tables, and dashboards.
2. **CSS3:** Responsive grid/flexbox layouts, university blue-white-slate theme, sidebar navigation, status badges, and print stylesheets.
3. **JavaScript:** Client-side form validation (password match, CGPA bounds, PDF extension/size validation), mobile navigation toggles, and confirmation prompts.
4. **PHP:** Server-side business logic, role-based access control (`config/auth.php`), session management, file upload verification, `password_hash()` / `password_verify()`, and MySQLi prepared statements.
5. **MySQL & phpMyAdmin:** Relational schema with 9 InnoDB tables, primary/foreign keys, unique constraints, and transactions.
6. **XAMPP:** Local Apache + MySQL development stack running at `http://localhost/CampusPlacement/`.

---

## 10. System Architecture

The application follows a **3-Tier Web Architecture**:
1. **Presentation Tier (Client Browser):** HTML5, CSS3, and JavaScript render responsive public pages and role-specific dashboards.
2. **Application Tier (Apache + PHP):** Processes HTTP requests, enforces session and role checks (`require_role()`), validates inputs and PDF uploads, and executes prepared SQL queries.
3. **Data Tier (MySQL Database + File Storage):** Stores structured relational records in `campus_placement` and stores uploaded PDF resumes safely inside `uploads/resumes/`.

```
+-------------------------------------------------------------------+
|                   PRESENTATION TIER (Browser)                     |
|   Public Pages  |  Student UI  |  Company UI  |  Admin / TPO UI   |
+-------------------------------------------------------------------+
                                  | HTTP/HTTPS
                                  v
+-------------------------------------------------------------------+
|                 APPLICATION TIER (Apache + PHP)                   |
|  config/auth.php (RBAC)  |  config/db.php (Prepared Statements)   |
|  Business Logic: Eligibility, Resume Upload, Scheduling, Reports  |
+-------------------------------------------------------------------+
                                  | MySQLi / File I/O
                                  v
+-------------------------------------------------------------------+
|                        DATA TIER                                  |
|   MySQL (`campus_placement`)      |   File System (`uploads/`)    |
+-------------------------------------------------------------------+
```

---

## 11. Modules Description

1. **Public & Authentication Module (`index.php`, `about.php`, `jobs.php`, `companies.php`, `register.php`, `login.php`, `logout.php`):**
   Displays live statistics, public job listings, and handles secure registration and login for all roles.
2. **Student Module (`student/`):**
   Enables students to edit academic details, upload PDF resumes, search/filter eligible jobs, submit applications, and view interview schedules and placement results.
3. **Company Module (`company/`):**
   Allows approved companies to manage their profile, post/edit/delete job opportunities, view applicant profiles & PDF resumes, shortlist/reject students, schedule interviews, and mark selected candidates.
4. **Admin Module (`admin/`):**
   Grants full system control: manage students (add/edit/verify/delete), approve/reject companies, verify/delete jobs, manage applications and user accounts, publish announcements, and export placement reports.
5. **Placement Officer Module (`placement_officer/`):**
   Dedicated Training & Placement Officer workspace to verify student details, verify job postings, monitor recruitment progress, schedule and update interview outcomes, publish announcements, and generate placement reports.

---

## 12. Database Design

Database Name: **`campus_placement`**

| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `users` | Authentication & roles | `id` (PK), `name`, `email` (UQ), `password`, `role`, `status` |
| `students` | Student academic records | `id` (PK), `user_id` (FK), `roll_number` (UQ), `department`, `cgpa`, `graduation_year`, `resume_path`, `is_verified` |
| `companies` | Company profiles & approval | `id` (PK), `user_id` (FK), `company_name`, `industry`, `location`, `approval_status` |
| `placement_officers` | TPO profiles | `id` (PK), `user_id` (FK), `employee_id` (UQ), `department`, `designation` |
| `jobs` | Job openings & criteria | `id` (PK), `company_id` (FK), `title`, `salary_package`, `min_cgpa`, `eligible_departments`, `deadline`, `verification_status` |
| `applications` | Student job applications | `id` (PK), `job_id` (FK), `student_id` (FK), `status`, `remarks`, `applied_at` |
| `interviews` | Interview schedules & results | `id` (PK), `application_id` (FK), `interview_date`, `interview_time`, `mode`, `venue_or_link`, `result_status` |
| `announcements` | Placement notices | `id` (PK), `title`, `message`, `audience`, `posted_by` (FK) |
| `application_history` | Status transition log | `id` (PK), `application_id` (FK), `old_status`, `new_status`, `changed_by` (FK), `changed_at` |

---

## 13. ER Diagram

```mermaid
erDiagram
    USERS ||--o| STUDENTS : has
    USERS ||--o| COMPANIES : owns
    USERS ||--o| PLACEMENT_OFFICERS : has
    USERS ||--o{ ANNOUNCEMENTS : posts
    COMPANIES ||--o{ JOBS : posts
    JOBS ||--o{ APPLICATIONS : receives
    STUDENTS ||--o{ APPLICATIONS : submits
    APPLICATIONS ||--o| INTERVIEWS : schedules
    APPLICATIONS ||--o{ APPLICATION_HISTORY : tracks
```

---

## 14. Data Flow Diagram (DFD)

### Level 0 DFD (Context Diagram)

```mermaid
flowchart LR
    S[Student] -->|Registration, Profile, Resume, Job Application| CPMS((Campus Placement Management System))
    CPMS -->|Eligible Jobs, Interview Schedule, Results| S
    C[Company] -->|Profile, Job Posting, Shortlist, Interview, Selection| CPMS
    CPMS -->|Applicant Profiles & Resumes| C
    PO[Placement Officer] -->|Verify Students/Jobs, Interviews, Notices| CPMS
    CPMS -->|Reports & Recruitment Status| PO
    A[Admin] -->|Approve Companies, Manage Users/Jobs| CPMS
    CPMS -->|System Statistics & Reports| A
```

### Level 1 DFD (Core Recruitment Process)

```mermaid
flowchart TD
    U1[Student] -->|1.0 Register & Upload Resume| D1[(users / students)]
    U2[Company] -->|2.0 Register & Post Job| D2[(companies / jobs)]
    U3[Admin / Officer] -->|3.0 Verify Company, Student & Job| D2
    D2 -->|Approved Jobs| P4[4.0 Eligibility Check & Apply]
    D1 -->|CGPA & Dept| P4
    P4 -->|Save Application| D3[(applications)]
    U2 -->|5.0 Shortlist & Schedule Interview| D4[(interviews)]
    D3 --> D4
    D3 -->|6.0 Analytics & CSV Export| R[Placement Reports]
```

---

## 15. Screenshots of the Website

When compiling your printed college report, capture and paste screenshots of the following live pages from `http://localhost/CampusPlacement/`:
1. **Homepage (`index.php`):** Hero section, live placement counters, and latest job cards.
2. **Registration & Login (`register.php`, `login.php`):** Student/Company registration tabs and login screen.
3. **Student Dashboard & Job Filter (`student/dashboard.php`, `student/jobs.php`, `student/applications.php`):** Eligibility badges, PDF resume upload, and interview schedule view.
4. **Company Dashboard & Applicants (`company/dashboard.php`, `company/post_job.php`, `company/applicants.php`):** Job posting form and applicant screening with interview scheduler.
5. **Admin & Placement Officer Dashboards (`admin/dashboard.php`, `placement_officer/interviews.php`, `admin/reports.php`):** Approval queue, department-wise statistics, and printable report.

---

## 16. Testing

| Test Case ID | Scenario | Input / Action | Expected Output | Status |
| :--- | :--- | :--- | :--- | :--- |
| TC-01 | Duplicate Email Registration | Register with existing email | Error message shown; insertion blocked | Pass |
| TC-02 | Password Confirmation Check | Mismatched password & confirm | Alert shown; registration stopped | Pass |
| TC-03 | Role-Based Access Control | Student accesses `/admin/dashboard.php` | Access denied; redirected to Student Dashboard | Pass |
| TC-04 | PDF Resume Validation | Upload `.jpg` or `.exe` as resume | Rejected; only valid `.pdf` <= 2MB accepted | Pass |
| TC-05 | Pending Company Login | Unapproved company attempts login | Login blocked with pending approval notice | Pass |
| TC-06 | Eligibility Enforcement | Student with 6.8 CGPA applies to 7.5 job | Apply disabled; eligibility reason displayed | Pass |
| TC-07 | End-to-End Job Workflow | Post job -> Verify -> Apply -> Interview -> Select | Student sees scheduled interview and `Selected` status | Pass |
| TC-08 | SQL Injection Prevention | Special SQL chars in search/login | Handled safely via MySQLi prepared statements | Pass |

---

## 17. Advantages

- Eliminates manual paperwork, duplicate forms, and spreadsheet errors.
- Enforces strict role-based security and hashed password authentication.
- Saves student and recruiter time with automated CGPA/department eligibility checks.
- Provides real-time visibility into application status, interviews, and final selections.
- Generates instant department-wise and company-wise reports with CSV export.

---

## 18. Limitations

- Runs on a local XAMPP server unless deployed to a live cloud/university web host.
- Email/SMS notifications are displayed inside the portal dashboards rather than dispatched via external SMTP gateways.
- Resume parsing is stored as downloadable PDF files rather than automated NLP keyword extraction.

---

## 19. Future Enhancements

- Automated email/SMS alerts using PHPMailer when interviews are scheduled or results are declared.
- AI/ML-based resume screening and job recommendation engine tailored to student skills.
- Online aptitude test module integrated directly into the screening round.
- Multi-academic-year archive and alumni placement mentorship portal.

---

## 20. Conclusion

The **Campus Placement Management System** successfully fulfills all functional, security, and usability goals of a modern university recruitment portal. Built purely with standard web technologies (HTML5, CSS3, JavaScript, PHP, and MySQL), it demonstrates clean database normalization, secure authentication, role-based access control, and an intuitive user interface that simplifies campus placement operations for students, companies, placement officers, and administrators alike.

