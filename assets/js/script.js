/**
 * Campus Placement Management System - Frontend Interactions & Validation
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile public navbar toggle
  const mobileToggle = document.getElementById('mobileNavToggle');
  const navCollapse = document.getElementById('navCollapse');
  if (mobileToggle && navCollapse) {
    mobileToggle.addEventListener('click', function () {
      navCollapse.classList.toggle('open');
    });
  }

  // 2. Mobile dashboard sidebar toggle
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('dashboardSidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
    document.addEventListener('click', function (e) {
      if (
        sidebar.classList.contains('open') &&
        !sidebar.contains(e.target) &&
        !sidebarToggle.contains(e.target)
      ) {
        sidebar.classList.remove('open');
      }
    });
  }

  // 3. Dismissible alert banners
  document.querySelectorAll('.alert-close').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const alertBox = btn.closest('.alert');
      if (alertBox) {
        alertBox.remove();
      }
    });
  });

  // 4. Confirmation dialogs for important actions (delete, reject, status changes)
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      const message = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (!window.confirm(message)) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('form[data-confirm-submit]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      const message = form.getAttribute('data-confirm-submit') || 'Confirm this action?';
      if (!window.confirm(message)) {
        e.preventDefault();
      }
    });
  });

  // 5. Password visibility toggles
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (input) {
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        btn.textContent = isPass ? 'Hide' : 'Show';
      }
    });
  });

  // 6. Registration role tab switcher (Student vs Company)
  const roleTabButtons = document.querySelectorAll('.role-tab-btn');
  const roleHiddenInput = document.getElementById('reg_role');
  const studentFields = document.getElementById('studentFields');
  const companyFields = document.getElementById('companyFields');

  if (roleTabButtons.length && roleHiddenInput && studentFields && companyFields) {
    function switchRegRole(role) {
      roleHiddenInput.value = role;
      roleTabButtons.forEach(function (b) {
        b.classList.toggle('active', b.getAttribute('data-role') === role);
      });

      const isStudent = role === 'student';
      studentFields.style.display = isStudent ? 'block' : 'none';
      companyFields.style.display = isStudent ? 'none' : 'block';

      studentFields.querySelectorAll('[data-req]').forEach(function (inp) {
        inp.required = isStudent;
      });
      companyFields.querySelectorAll('[data-req]').forEach(function (inp) {
        inp.required = !isStudent;
      });
    }

    roleTabButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        switchRegRole(btn.getAttribute('data-role'));
      });
    });

    switchRegRole(roleHiddenInput.value || 'student');
  }

  // 7. Registration password confirmation & CGPA validation
  const registerForm = document.getElementById('registerForm');
  if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
      const pw = document.getElementById('reg_password');
      const cpw = document.getElementById('reg_confirm_password');
      const role = document.getElementById('reg_role').value;

      if (pw && cpw) {
        if (pw.value.length < 6) {
          alert('Password must be at least 6 characters long.');
          pw.focus();
          e.preventDefault();
          return;
        }
        if (pw.value !== cpw.value) {
          alert('Password and Confirm Password do not match.');
          cpw.focus();
          e.preventDefault();
          return;
        }
      }

      if (role === 'student') {
        const cgpaInput = document.getElementById('cgpa');
        if (cgpaInput) {
          const val = parseFloat(cgpaInput.value);
          if (isNaN(val) || val < 0 || val > 10) {
            alert('Please enter a valid CGPA between 0.00 and 10.00.');
            cgpaInput.focus();
            e.preventDefault();
            return;
          }
        }
      }
    });
  }

  // 8. PDF Resume Upload Validation (client-side)
  document.querySelectorAll('input[type="file"][data-pdf-only]').forEach(function (fileInput) {
    fileInput.addEventListener('change', function () {
      const file = fileInput.files[0];
      if (!file) return;
      const fileName = file.name.toLowerCase();
      if (!fileName.endsWith('.pdf')) {
        alert('Invalid file type! Please upload a PDF (.pdf) resume only.');
        fileInput.value = '';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        alert('Resume file size exceeds 2 MB. Please upload a smaller PDF.');
        fileInput.value = '';
      }
    });
  });

  // 9. Demo credential autofill helper on login page
  document.querySelectorAll('[data-fill-login]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const email = btn.getAttribute('data-email');
      const pass = btn.getAttribute('data-pass');
      const emailEl = document.getElementById('login_email');
      const passEl = document.getElementById('login_password');
      if (emailEl && passEl) {
        emailEl.value = email;
        passEl.value = pass;
        emailEl.focus();
      }
    });
  });
});

