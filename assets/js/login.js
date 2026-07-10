// ── Tab switching ─────────────────────────────────────
const tabLogin  = document.getElementById('tab-login');
const tabSignup = document.getElementById('tab-signup');
const loginForm  = document.getElementById('login-form');
const signupForm = document.getElementById('signup-form');
const slider     = document.querySelector('.tab-slider');
const goSignup   = document.getElementById('go-signup');
const goLogin    = document.getElementById('go-login');

function showLogin() {
    loginForm.classList.remove('hidden');
    signupForm.classList.add('hidden');
    tabLogin.classList.add('active');
    tabSignup.classList.remove('active');
    slider.classList.remove('moved');
}

function showSignup() {
    signupForm.classList.remove('hidden');
    loginForm.classList.add('hidden');
    tabSignup.classList.add('active');
    tabLogin.classList.remove('active');
    slider.classList.add('moved');
}

tabLogin.addEventListener('click', showLogin);
tabSignup.addEventListener('click', showSignup);
goSignup && goSignup.addEventListener('click', (e) => { e.preventDefault(); showSignup(); });
goLogin  && goLogin.addEventListener('click',  (e) => { e.preventDefault(); showLogin();  });

// Auto-switch to signup tab if signup error/success is present
if (document.querySelector('#signup-form .alert')) {
    showSignup();
}

// ── Password eye toggle ───────────────────────────────
document.querySelectorAll('.eye-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const input = document.getElementById(this.dataset.target);
        const icon  = this.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
});

// ── Password strength meter ───────────────────────────
const passInput     = document.getElementById('su-pass');
const strengthFill  = document.getElementById('strength-fill');
const strengthLabel = document.getElementById('strength-label');

const levels = [
    { color: '#e74c3c', label: 'Weak',   width: '25%' },
    { color: '#e67e22', label: 'Fair',   width: '50%' },
    { color: '#f4a261', label: 'Good',   width: '75%' },
    { color: '#2D6A4F', label: 'Strong', width: '100%' },
];

function calcStrength(pw) {
    let score = 0;
    if (pw.length >= 6)  score++;
    if (pw.length >= 10) score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/\d/.test(pw))   score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    return Math.min(Math.floor(score / 5 * 4), 3);
}

passInput && passInput.addEventListener('input', function () {
    const pw = this.value;
    if (!pw) {
        strengthFill.style.width = '0%';
        strengthLabel.textContent = '';
        return;
    }
    const lvl = levels[calcStrength(pw)];
    strengthFill.style.width      = lvl.width;
    strengthFill.style.background = lvl.color;
    strengthLabel.textContent     = lvl.label;
    strengthLabel.style.color     = lvl.color;
});

// ── Client-side confirm-password check ────────────────
const cpassInput = document.getElementById('su-cpass');
cpassInput && cpassInput.addEventListener('input', function () {
    if (passInput.value && this.value && this.value !== passInput.value) {
        this.setCustomValidity('Passwords do not match.');
        this.style.borderColor = '#f5a5a5';
    } else {
        this.setCustomValidity('');
        this.style.borderColor = '';
    }
});

// ── Basic client-side validation on submit ────────────
signupForm && signupForm.addEventListener('submit', function (e) {
    const pass  = document.getElementById('su-pass').value;
    const cpass = document.getElementById('su-cpass').value;
    if (pass !== cpass) {
        e.preventDefault();
        cpassInput.setCustomValidity('Passwords do not match.');
        cpassInput.reportValidity();
    }
});
