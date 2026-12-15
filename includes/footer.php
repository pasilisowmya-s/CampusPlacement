<?php if (!empty($isDashboardLayout)): ?>
        </main>
    </div>
</div>
<?php else: ?>
<footer class="footer">
    <div class="container">
        <div class="grid grid-3">
            <div>
                <h4>Campus Placement Portal</h4>
                <p class="text-small">
                    A centralized university recruitment platform connecting students, partner companies, administrators, and placement officers.
                </p>
            </div>
            <div>
                <h4>Quick Links</h4>
                <ul style="list-style:none;padding:0;margin:0;line-height:2;">
                    <li><a href="<?php echo e(url('index.php')); ?>">Home</a></li>
                    <li><a href="<?php echo e(url('about.php')); ?>">About Placement Cell</a></li>
                    <li><a href="<?php echo e(url('jobs.php')); ?>">Available Jobs</a></li>
                    <li><a href="<?php echo e(url('companies.php')); ?>">Registered Companies</a></li>
                </ul>
            </div>
            <div>
                <h4>Access Portals</h4>
                <ul style="list-style:none;padding:0;margin:0;line-height:2;">
                    <li><a href="<?php echo e(url('login.php')); ?>">Student / Company Login</a></li>
                    <li><a href="<?php echo e(url('register.php')); ?>">New Registration</a></li>
                    <li><a href="<?php echo e(url('announcements.php')); ?>">Placement Announcements</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?php echo date('Y'); ?> Campus Placement Management System &mdash; B.Tech CSE &amp; AI/ML Mini Project
        </div>
    </div>
</footer>
<?php endif; ?>
<script src="<?php echo e(url('assets/js/script.js')); ?>"></script>
</body>
</html>

