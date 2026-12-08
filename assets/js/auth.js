/**
 * Public Auth Pages Controller: Login, Registration, Forgot Password, Set/Reset Password, & Guest Theme
 */

document.addEventListener('DOMContentLoaded', () => {
    initGuestThemeToggle();
    if (document.getElementById('loginForm')) initLoginForm();
    if (document.getElementById('registerForm')) initRegisterForm();
    if (document.getElementById('forgotPasswordForm')) initForgotPasswordForm();
    if (document.getElementById('resetPasswordCard')) initResetPasswordPage();
});

function initGuestThemeToggle() {
    const btn = document.getElementById('guestThemeToggle');
    if (!btn) return;

    const sunSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
    const moonSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';

    const renderBtn = () => {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        btn.innerHTML = current === 'dark' ? sunSvg : moonSvg;
        btn.title = current === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
    };

    renderBtn();

    btn.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('wp_guest_theme', next);
        renderBtn();
    });
}

function initLoginForm() {
    const form = document.getElementById('loginForm');
    const roleInput = document.getElementById('loginRole');
    const emailInput = document.getElementById('loginEmail');
    const passwordInput = document.getElementById('loginPassword');
    const submitBtn = document.getElementById('loginSubmitBtn');
    const errorBox = document.getElementById('loginError');
    const portalTabs = document.querySelectorAll('.portal-tab');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const fillEmployeeDemo = document.getElementById('fillEmployeeDemo');
    const fillLeaderDemo = document.getElementById('fillLeaderDemo');
    const fillAdminDemo = document.getElementById('fillAdminDemo');

    function setPortal(portal) {
        roleInput.value = portal;
        portalTabs.forEach((tab) => {
            const isActive = tab.getAttribute('data-portal') === portal;
            tab.classList.toggle('active', isActive);
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        if (portal === 'admin') {
            submitBtn.textContent = 'Sign In as Admin';
        } else if (portal === 'team_leader') {
            submitBtn.textContent = 'Sign In as Team Leader';
        } else {
            submitBtn.textContent = 'Sign In as Employee';
        }
        errorBox.hidden = true;
    }

    portalTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            setPortal(tab.getAttribute('data-portal'));
        });
    });

    if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePasswordBtn.textContent = isPassword ? 'Hide' : 'Show';
        });
    }

    if (fillEmployeeDemo) {
        fillEmployeeDemo.addEventListener('click', () => {
            setPortal('employee');
            emailInput.value = 'arafat.rahman@company.com';
            passwordInput.value = 'Employee@123';
        });
    }

    if (fillLeaderDemo) {
        fillLeaderDemo.addEventListener('click', () => {
            setPortal('team_leader');
            emailInput.value = 'leader@company.com';
            passwordInput.value = 'Leader@123';
        });
    }

    if (fillAdminDemo) {
        fillAdminDemo.addEventListener('click', () => {
            setPortal('admin');
            emailInput.value = 'admin@company.com';
            passwordInput.value = 'Admin@123';
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.hidden = true;

        const email = emailInput.value.trim();
        const password = passwordInput.value;
        const role = roleInput.value;

        if (!email || !password) {
            errorBox.textContent = 'Please enter both email address and password.';
            errorBox.hidden = false;
            return;
        }

        submitBtn.disabled = true;
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Signing in...';

        try {
            const res = await App.api('api/auth/login.php', {
                method: 'POST',
                body: { email, password, role },
            });
            window.location.href = res.data.redirect_url;
        } catch (err) {
            errorBox.textContent = err.message || 'Login failed. Please verify your credentials.';
            errorBox.hidden = false;
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
}

function initRegisterForm() {
    const form = document.getElementById('registerForm');
    const errorBox = document.getElementById('registerError');
    const successBox = document.getElementById('registerSuccess');
    const submitBtn = document.getElementById('registerSubmitBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.hidden = true;
        successBox.hidden = true;

        const payload = {
            role: document.getElementById('regRole').value,
            full_name: document.getElementById('regFullName').value.trim(),
            email: document.getElementById('regEmail').value.trim(),
            phone: document.getElementById('regPhone').value.trim(),
            designation: document.getElementById('regDesignation').value.trim(),
        };

        if (!payload.full_name || !payload.email || !payload.phone || !payload.designation) {
            errorBox.textContent = 'Please fill in all required registration fields.';
            errorBox.hidden = false;
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';

        try {
            const res = await App.api('api/auth/register.php', {
                method: 'POST',
                body: payload,
            });
            successBox.textContent = res.message;
            successBox.hidden = false;
            form.reset();
        } catch (err) {
            errorBox.textContent = err.message || 'Registration failed.';
            errorBox.hidden = false;
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Registration Request';
        }
    });
}

function initForgotPasswordForm() {
    const form = document.getElementById('forgotPasswordForm');
    const errorBox = document.getElementById('forgotError');
    const successBox = document.getElementById('forgotSuccess');
    const submitBtn = document.getElementById('forgotSubmitBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.hidden = true;
        successBox.hidden = true;

        const email = document.getElementById('forgotEmail').value.trim();
        if (!email) {
            errorBox.textContent = 'Please enter your work email address.';
            errorBox.hidden = false;
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Sending...';

        try {
            const res = await App.api('api/auth/forgot-password.php', {
                method: 'POST',
                body: { email },
            });
            successBox.textContent = res.message;
            successBox.hidden = false;
            form.reset();
        } catch (err) {
            errorBox.textContent = err.message || 'Unable to process request.';
            errorBox.hidden = false;
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Send Reset Link';
        }
    });
}

async function initResetPasswordPage() {
    const card = document.getElementById('resetPasswordCard');
    const token = card.getAttribute('data-token') || '';
    const heading = document.getElementById('resetHeading');
    const subheading = document.getElementById('resetSubheading');
    const errorBox = document.getElementById('resetError');
    const successBox = document.getElementById('resetSuccess');
    const form = document.getElementById('resetPasswordForm');
    const submitBtn = document.getElementById('resetSubmitBtn');

    if (!token) {
        heading.textContent = 'Invalid Link';
        subheading.textContent = 'No password token was provided.';
        errorBox.textContent = 'This password setup or reset link is missing a token.';
        errorBox.hidden = false;
        return;
    }

    try {
        const res = await App.api(`api/auth/reset-password.php?token=${encodeURIComponent(token)}`);
        const { token_type, full_name, email } = res.data;
        if (token_type === 'setup') {
            heading.textContent = 'Create Your Password';
            subheading.textContent = `Welcome ${full_name} (${email}). Set a password to activate your account.`;
            submitBtn.textContent = 'Create Password & Activate Account';
        } else {
            heading.textContent = 'Reset Your Password';
            subheading.textContent = `Choose a new password for ${email}.`;
            submitBtn.textContent = 'Reset Password';
        }
        form.hidden = false;
    } catch (err) {
        heading.textContent = 'Link Unavailable';
        subheading.textContent = 'We could not validate this link.';
        errorBox.textContent = err.message;
        errorBox.hidden = false;
        return;
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.hidden = true;
        successBox.hidden = true;

        const password = document.getElementById('resetNewPassword').value;
        const confirmPassword = document.getElementById('resetConfirmPassword').value;

        if (password.length < 8) {
            errorBox.textContent = 'Password must be at least 8 characters long.';
            errorBox.hidden = false;
            return;
        }
        if (password !== confirmPassword) {
            errorBox.textContent = 'Passwords do not match.';
            errorBox.hidden = false;
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Saving...';

        try {
            const res = await App.api('api/auth/reset-password.php', {
                method: 'POST',
                body: {
                    token,
                    password,
                    confirm_password: confirmPassword,
                },
            });
            form.hidden = true;
            successBox.innerHTML = `${App.escapeHtml(res.message)} <a href="${App.escapeHtml(res.data.login_url)}" style="font-weight:700;margin-left:6px;">Sign In Now &rarr;</a>`;
            successBox.hidden = false;
        } catch (err) {
            errorBox.textContent = err.message;
            errorBox.hidden = false;
            submitBtn.disabled = false;
            submitBtn.textContent = 'Save Password';
        }
    });
}
