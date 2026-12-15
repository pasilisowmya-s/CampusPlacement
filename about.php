<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'About Placement Cell';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card mb-3">
            <div class="grid grid-2" style="align-items:center;">
                <div>
                    <span class="badge badge-info mb-1">Training &amp; Placement Cell</span>
                    <h1 class="section-title" style="font-size:2rem;">About the Campus Placement Management System</h1>
                    <p class="text-muted">
                        Our Campus Placement Management System digitizes and streamlines every stage of campus recruitment.
                        It replaces manual spreadsheets and notice boards with a secure, role-based portal for Students,
                        Partner Companies, Administrators, and Placement Officers.
                    </p>
                    <div class="mt-2">
                        <a href="<?php echo e(url('register.php')); ?>" class="btn btn-primary">Register Now</a>
                        <a href="<?php echo e(url('jobs.php')); ?>" class="btn btn-outline">Explore Open Drives</a>
                    </div>
                </div>
                <div>
                    <img src="<?php echo e(url('assets/images/campus-hero.svg')); ?>" alt="Placement Portal Overview" style="border-radius:14px;">
                </div>
            </div>
        </div>

        <div class="grid grid-2 mb-3">
            <div class="card">
                <h2 class="card-title mb-2">Vision &amp; Mission</h2>
                <p class="text-muted">
                    To bridge the gap between academic excellence and industry expectations by providing every eligible
                    engineering student fair, transparent, and timely access to top career opportunities.
                </p>
                <ul style="padding-left:20px;color:var(--text-secondary);">
                    <li>Automated CGPA and department eligibility verification.</li>
                    <li>Centralized PDF resume storage and instant recruiter review.</li>
                    <li>Real-time interview scheduling and application status tracking.</li>
                    <li>Department-wise and company-wise analytics for placement officers.</li>
                </ul>
            </div>
            <div class="card">
                <h2 class="card-title mb-2">Four Dedicated User Portals</h2>
                <ul style="padding-left:20px;color:var(--text-secondary);line-height:1.9;">
                    <li><strong>Student Portal:</strong> Profile management, PDF resume upload, job filtering, eligibility check, and status tracking.</li>
                    <li><strong>Company Portal:</strong> Job posting, applicant screening, shortlisting, interview scheduling, and selection updates.</li>
                    <li><strong>Placement Officer Portal:</strong> Student &amp; job verification, interview coordination, announcements, and reports.</li>
                    <li><strong>Admin Portal:</strong> Complete system oversight, company approvals, user management, and placement statistics.</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <h2 class="card-title mb-2">Training &amp; Placement Office Contact</h2>
            <div class="grid grid-3">
                <div>
                    <strong>Placement Officer</strong>
                    <p class="text-small text-muted">Prof. Meera Nair<br>Senior Training &amp; Placement Officer</p>
                </div>
                <div>
                    <strong>Office Location</strong>
                    <p class="text-small text-muted">Block B, 2nd Floor, Academic Placement Wing<br>Monday &ndash; Friday, 9:30 AM &ndash; 5:00 PM</p>
                </div>
                <div>
                    <strong>Official Email</strong>
                    <p class="text-small text-muted">officer@campusplacement.edu<br>admin@campusplacement.edu</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

