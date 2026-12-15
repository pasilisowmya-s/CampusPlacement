<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Home';

// Fetch live portal statistics from MySQL
$totalStudents = (int)$conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
$totalCompanies = (int)$conn->query("SELECT COUNT(*) AS c FROM companies WHERE approval_status = 'approved'")->fetch_assoc()['c'];
$totalJobs = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs WHERE verification_status = 'approved' AND is_active = 1 AND deadline >= CURDATE()")->fetch_assoc()['c'];
$totalSelected = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE status = 'Selected'")->fetch_assoc()['c'];

// Fetch latest 6 approved active jobs
$latestJobs = $conn->query(
    "SELECT j.*, c.company_name, c.location AS company_location
     FROM jobs j
     INNER JOIN companies c ON j.company_id = c.id
     WHERE j.verification_status = 'approved' AND j.is_active = 1 AND c.approval_status = 'approved'
     ORDER BY j.created_at DESC
     LIMIT 6"
);

// Fetch latest 3 active announcements
$latestAnnouncements = $conn->query(
    "SELECT a.*, u.name AS author_name
     FROM announcements a
     LEFT JOIN users u ON a.posted_by = u.id
     WHERE a.is_active = 1
     ORDER BY a.created_at DESC
     LIMIT 3"
);

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-badge">University Training &amp; Placement Cell</span>
            <h1>Launch Your Career Through Our Campus Placement Portal</h1>
            <p>
                A unified digital recruitment platform connecting final-year students, verified recruiting companies,
                placement officers, and administrators from job posting to final selection.
            </p>
            <div class="hero-buttons">
                <?php if (is_logged_in()): ?>
                    <a href="<?php echo e(url(dashboard_url_for_role($_SESSION['role']))); ?>" class="btn btn-hero-light btn-lg">Go to My Dashboard</a>
                <?php else: ?>
                    <a href="<?php echo e(url('register.php')); ?>" class="btn btn-hero-light btn-lg">Student / Company Register</a>
                    <a href="<?php echo e(url('login.php')); ?>" class="btn btn-hero-ghost btn-lg">Portal Login</a>
                <?php endif; ?>
                <a href="<?php echo e(url('jobs.php')); ?>" class="btn btn-hero-ghost btn-lg">Browse Open Jobs</a>
            </div>
        </div>
        <div>
            <img src="<?php echo e(url('assets/images/campus-hero.svg')); ?>" alt="Campus Placement Portal Illustration" style="border-radius:18px;box-shadow:0 20px 40px rgba(15,23,42,.25);">
        </div>
    </div>
</section>

<section class="section-sm" style="margin-top:-28px;">
    <div class="container">
        <div class="grid grid-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Registered Students</div>
                    <div class="stat-value"><?php echo $totalStudents; ?></div>
                </div>
                <div class="stat-icon">S</div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Approved Companies</div>
                    <div class="stat-value"><?php echo $totalCompanies; ?></div>
                </div>
                <div class="stat-icon success">C</div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Open Job Drives</div>
                    <div class="stat-value"><?php echo $totalJobs; ?></div>
                </div>
                <div class="stat-icon warning">J</div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Students Selected</div>
                    <div class="stat-value"><?php echo $totalSelected; ?></div>
                </div>
                <div class="stat-icon success">P</div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="flex-between mb-3">
            <div>
                <h2 class="section-title">Latest Placement Opportunities</h2>
                <p class="section-subtitle" style="margin-bottom:0;">Verified job and internship drives approved by the Training &amp; Placement Cell.</p>
            </div>
            <a href="<?php echo e(url('jobs.php')); ?>" class="btn btn-outline">View All Jobs &rarr;</a>
        </div>

        <div class="grid grid-3">
            <?php if ($latestJobs && $latestJobs->num_rows > 0): ?>
                <?php while ($job = $latestJobs->fetch_assoc()): ?>
                    <div class="card job-card">
                        <div>
                            <div class="flex-between mb-1">
                                <span class="badge badge-info"><?php echo e($job['job_type']); ?></span>
                                <span class="text-small text-muted">Min CGPA: <strong><?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></strong></span>
                            </div>
                            <h3 style="margin:8px 0 4px;font-size:1.08rem;color:var(--primary-dark);"><?php echo e($job['title']); ?></h3>
                            <div class="text-small mb-2" style="font-weight:600;color:var(--primary);"><?php echo e($job['company_name']); ?></div>
                            <p class="text-small text-muted" style="margin:0 0 12px;">
                                <?php echo e(mb_strimwidth($job['description'], 0, 110, '...')); ?>
                            </p>
                            <div class="job-meta">
                                <span><strong>Package:</strong> <?php echo e($job['salary_package']); ?></span>
                                <span><strong>Location:</strong> <?php echo e($job['location']); ?></span>
                                <span><strong>Deadline:</strong> <?php echo e(format_date($job['deadline'])); ?></span>
                            </div>
                        </div>
                        <div class="mt-2">
                            <a href="<?php echo e(url('job_details.php?id=' . (int)$job['id'])); ?>" class="btn btn-primary btn-sm" style="width:100%;">View Details &amp; Apply</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><p class="text-muted">No active job postings available right now.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" style="background:#fff;border-top:1px solid var(--border-color);border-bottom:1px solid var(--border-color);">
    <div class="container">
        <h2 class="section-title text-center">How Campus Recruitment Works</h2>
        <p class="section-subtitle text-center">A transparent, end-to-end digital placement workflow.</p>
        <div class="grid grid-4">
            <div class="card">
                <div class="step-badge">1</div>
                <h3 style="margin:0 0 6px;font-size:1rem;">Profile &amp; Resume</h3>
                <p class="text-small text-muted" style="margin:0;">Students register, enter academic details &amp; CGPA, and upload a verified PDF resume.</p>
            </div>
            <div class="card">
                <div class="step-badge">2</div>
                <h3 style="margin:0 0 6px;font-size:1rem;">Verified Drives</h3>
                <p class="text-small text-muted" style="margin:0;">Partner companies post roles which are verified by the Admin / Placement Officer before going live.</p>
            </div>
            <div class="card">
                <div class="step-badge">3</div>
                <h3 style="margin:0 0 6px;font-size:1rem;">Eligibility &amp; Apply</h3>
                <p class="text-small text-muted" style="margin:0;">The portal automatically checks CGPA and branch eligibility so students apply seamlessly.</p>
            </div>
            <div class="card">
                <div class="step-badge">4</div>
                <h3 style="margin:0 0 6px;font-size:1rem;">Interviews &amp; Results</h3>
                <p class="text-small text-muted" style="margin:0;">Companies shortlist candidates, schedule online/offline interviews, and publish final results.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="flex-between mb-3">
            <div>
                <h2 class="section-title">Latest Placement Announcements</h2>
                <p class="section-subtitle" style="margin-bottom:0;">Important notices from the Training &amp; Placement Cell.</p>
            </div>
            <a href="<?php echo e(url('announcements.php')); ?>" class="btn btn-outline">All Announcements &rarr;</a>
        </div>
        <div class="grid grid-3">
            <?php if ($latestAnnouncements && $latestAnnouncements->num_rows > 0): ?>
                <?php while ($ann = $latestAnnouncements->fetch_assoc()): ?>
                    <div class="card">
                        <div class="flex-between mb-1">
                            <span class="badge badge-info">Audience: <?php echo e(ucfirst($ann['audience'])); ?></span>
                            <span class="text-small text-muted"><?php echo e(format_date($ann['created_at'])); ?></span>
                        </div>
                        <h3 style="margin:10px 0 8px;font-size:1.05rem;color:var(--primary-dark);"><?php echo e($ann['title']); ?></h3>
                        <p class="text-small text-muted" style="margin:0;"><?php echo e($ann['message']); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><p class="text-muted">No announcements posted yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

