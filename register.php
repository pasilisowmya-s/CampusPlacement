<?php
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role($_SESSION['role']));
}

$pageTitle = 'Register';
$selectedRole = ($_POST['role'] ?? ($_GET['role'] ?? 'student')) === 'company' ? 'company' : 'student';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedRole = ($_POST['role'] ?? 'student') === 'company' ? 'company' : 'student';
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors[] = 'Full name / contact name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // Check duplicate email
    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'An account with this email address already exists.';
        }
        $check->close();
    }

    if ($selectedRole === 'student') {
        $phone = trim($_POST['phone'] ?? '');
        $rollNumber = strtoupper(trim($_POST['roll_number'] ?? ''));
        $department = trim($_POST['department'] ?? '');
        $yearOfStudy = trim($_POST['year_of_study'] ?? '');
        $cgpa = (float)($_POST['cgpa'] ?? -1);
        $graduationYear = (int)($_POST['graduation_year'] ?? 0);

        if ($phone === '' || $rollNumber === '' || $department === '' || $yearOfStudy === '') {
            $errors[] = 'Please fill in all required student academic fields.';
        }
        if ($cgpa < 0 || $cgpa > 10) {
            $errors[] = 'CGPA must be between 0.00 and 10.00.';
        }
        if ($graduationYear < 2024 || $graduationYear > 2035) {
            $errors[] = 'Please enter a valid graduation year.';
        }

        if (empty($errors)) {
            $checkRoll = $conn->prepare("SELECT id FROM students WHERE roll_number = ? LIMIT 1");
            $checkRoll->bind_param('s', $rollNumber);
            $checkRoll->execute();
            if ($checkRoll->get_result()->num_rows > 0) {
                $errors[] = 'This Roll Number is already registered.';
            }
            $checkRoll->close();
        }

        if (empty($errors)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();
            try {
                $stmtUser = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'student', 'active')");
                $stmtUser->bind_param('sss', $name, $email, $hashed);
                $stmtUser->execute();
                $userId = $stmtUser->insert_id;
                $stmtUser->close();

                $stmtStu = $conn->prepare(
                    "INSERT INTO students (user_id, roll_number, phone, department, year_of_study, cgpa, graduation_year)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmtStu->bind_param('issssdi', $userId, $rollNumber, $phone, $department, $yearOfStudy, $cgpa, $graduationYear);
                $stmtStu->execute();
                $stmtStu->close();

                $conn->commit();
                set_flash('success', 'Student registration successful! You can now log in and complete your resume upload.');
                redirect('login.php');
            } catch (Throwable $ex) {
                $conn->rollback();
                $errors[] = 'Registration failed. Please verify your details and try again.';
            }
        }
    } else {
        $companyName = trim($_POST['company_name'] ?? '');
        $contactNumber = trim($_POST['contact_number'] ?? '');
        $location = trim($_POST['company_location'] ?? '');
        $industry = trim($_POST['industry'] ?? 'Information Technology');
        $website = trim($_POST['website'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($companyName === '' || $contactNumber === '' || $description === '') {
            $errors[] = 'Company name, contact number, and description are required.';
        }

        if (empty($errors)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();
            try {
                $stmtUser = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'company', 'pending')");
                $stmtUser->bind_param('sss', $name, $email, $hashed);
                $stmtUser->execute();
                $userId = $stmtUser->insert_id;
                $stmtUser->close();

                $stmtComp = $conn->prepare(
                    "INSERT INTO companies (user_id, company_name, contact_number, website, industry, location, description, approval_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
                );
                $stmtComp->bind_param('issssss', $userId, $companyName, $contactNumber, $website, $industry, $location, $description);
                $stmtComp->execute();
                $stmtComp->close();

                $conn->commit();
                set_flash('info', 'Company registration submitted! An Admin will review and approve your account before login.');
                redirect('login.php');
            } catch (Throwable $ex) {
                $conn->rollback();
                $errors[] = 'Company registration failed. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="auth-card wide">
        <h1 class="section-title text-center" style="margin-bottom:4px;">Create Portal Account</h1>
        <p class="text-small text-muted text-center mb-3">Register as a Student or Recruiting Company</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div>&bull; <?php echo e($err); ?></div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
        <?php endif; ?>

        <div class="tab-buttons">
            <button type="button" class="tab-btn role-tab-btn <?php echo $selectedRole === 'student' ? 'active' : ''; ?>" data-role="student">Student Registration</button>
            <button type="button" class="tab-btn role-tab-btn <?php echo $selectedRole === 'company' ? 'active' : ''; ?>" data-role="company">Company Registration</button>
        </div>

        <form method="post" id="registerForm" novalidate>
            <input type="hidden" name="role" id="reg_role" value="<?php echo e($selectedRole); ?>">

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="name">Full Name / Recruiter Contact Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required value="<?php echo e($_POST['name'] ?? ''); ?>" placeholder="e.g., Aarav Patel">
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="name@example.com">
                </div>
            </div>

            <!-- Student-specific fields -->
            <div id="studentFields">
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number *</label>
                        <input type="text" id="phone" name="phone" class="form-control" data-req value="<?php echo e($_POST['phone'] ?? ''); ?>" placeholder="10-digit mobile number">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="roll_number">University Roll Number *</label>
                        <input type="text" id="roll_number" name="roll_number" class="form-control" data-req value="<?php echo e($_POST['roll_number'] ?? ''); ?>" placeholder="e.g., 23AIML045">
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label" for="department">Department *</label>
                        <select id="department" name="department" class="form-control" data-req>
                            <option value="">Select Department</option>
                            <?php foreach (get_departments() as $dept): ?>
                                <option value="<?php echo e($dept); ?>" <?php echo ($_POST['department'] ?? '') === $dept ? 'selected' : ''; ?>>
                                    <?php echo e($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="year_of_study">Current Year *</label>
                        <select id="year_of_study" name="year_of_study" class="form-control" data-req>
                            <option value="">Select Year</option>
                            <?php foreach (['2nd Year', '3rd Year', '4th Year'] as $yr): ?>
                                <option value="<?php echo e($yr); ?>" <?php echo ($_POST['year_of_study'] ?? '') === $yr ? 'selected' : ''; ?>>
                                    <?php echo e($yr); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label" for="cgpa">Current CGPA (0 - 10) *</label>
                        <input type="number" step="0.01" min="0" max="10" id="cgpa" name="cgpa" class="form-control" data-req value="<?php echo e($_POST['cgpa'] ?? ''); ?>" placeholder="e.g., 8.40">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="graduation_year">Graduation Year *</label>
                        <input type="number" min="2024" max="2035" id="graduation_year" name="graduation_year" class="form-control" data-req value="<?php echo e($_POST['graduation_year'] ?? '2027'); ?>">
                    </div>
                </div>
            </div>

            <!-- Company-specific fields -->
            <div id="companyFields" style="display:none;">
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label" for="company_name">Company Name *</label>
                        <input type="text" id="company_name" name="company_name" class="form-control" data-req value="<?php echo e($_POST['company_name'] ?? ''); ?>" placeholder="e.g., NextGen AI Pvt. Ltd.">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="contact_number">Company Contact Number *</label>
                        <input type="text" id="contact_number" name="contact_number" class="form-control" data-req value="<?php echo e($_POST['contact_number'] ?? ''); ?>" placeholder="e.g., 080-23456789">
                    </div>
                </div>

                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label" for="industry">Industry</label>
                        <input type="text" id="industry" name="industry" class="form-control" value="<?php echo e($_POST['industry'] ?? 'Software & IT'); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="company_location">Headquarters / City</label>
                        <input type="text" id="company_location" name="company_location" class="form-control" value="<?php echo e($_POST['company_location'] ?? ''); ?>" placeholder="e.g., Bengaluru">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="website">Website</label>
                        <input type="url" id="website" name="website" class="form-control" value="<?php echo e($_POST['website'] ?? ''); ?>" placeholder="https://company.com">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Company Description *</label>
                    <textarea id="description" name="description" class="form-control" data-req placeholder="Briefly describe your company, tech stack, and campus hiring roles..."><?php echo e($_POST['description'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="reg_password">Password (min 6 chars) *</label>
                    <input type="password" id="reg_password" name="password" class="form-control" required placeholder="Create password">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg_confirm_password">Confirm Password *</label>
                    <input type="password" id="reg_confirm_password" name="confirm_password" class="form-control" required placeholder="Re-enter password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Create Account</button>
        </form>

        <p class="text-small text-muted text-center mt-2" style="margin-bottom:0;">
            Already registered? <a href="<?php echo e(url('login.php')); ?>">Sign in to your portal</a>
        </p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

