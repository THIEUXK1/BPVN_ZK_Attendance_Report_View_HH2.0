/**
 * Trang dang nhap: gui bang fetch, khong tai lai trang khi sai mat khau.
 * Chi dieu huong dung mot lan khi da dang nhap thanh cong.
 *
 * Ghi nho dang nhap: o tich gui len server (cookie ghi nho co chu ky HMAC),
 * ten dang nhap luu them o localStorage de lan sau dien san. Mat khau KHONG
 * bao gio luu o trinh duyet bang JS — viec do de trinh quan ly mat khau lam.
 */
const REMEMBER_KEY = 'hh.login.remember';
const USER_KEY = 'hh.login.user';
const THEME_KEY = 'hh.theme';
const THEME_CLASS = 'is-dark';

const body = document.body;
const form = document.querySelector('[data-js-login-form]');
const errorBox = document.querySelector('[data-js="login-error"]');
const submitBtn = document.querySelector('[data-js="login-submit"]');
const submitText = document.querySelector('[data-js="login-submit-text"]');
const usernameInput = document.querySelector('[data-js="login-username"]');
const passwordInput = document.querySelector('#password');
const rememberBox = document.querySelector('[data-js="login-remember"]');
const passwordToggle = document.querySelector('[data-js="password-toggle"]');
const themeToggle = document.querySelector('[data-js="theme-toggle"]');

// --- Sang / toi: dung chung khoa voi phan con lai cua ung dung ---
if (themeToggle) {
    const applyTheme = (dark) => {
        body.classList.toggle(THEME_CLASS, dark);
        themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
    };

    const saved = localStorage.getItem(THEME_KEY);
    applyTheme(saved === null
        ? window.matchMedia('(prefers-color-scheme: dark)').matches
        : saved === 'dark');

    themeToggle.addEventListener('click', (event) => {
        event.preventDefault();
        const dark = !body.classList.contains(THEME_CLASS);
        applyTheme(dark);
        localStorage.setItem(THEME_KEY, dark ? 'dark' : 'light');
    });
}

// --- Hien / an mat khau ---
passwordToggle?.addEventListener('click', (event) => {
    event.preventDefault();
    const shown = passwordInput.type === 'text';
    passwordInput.type = shown ? 'password' : 'text';
    passwordToggle.setAttribute('aria-pressed', shown ? 'false' : 'true');
    passwordToggle.setAttribute('aria-label', shown ? 'Hiện mật khẩu' : 'Ẩn mật khẩu');
    passwordToggle.title = shown ? 'Hiện mật khẩu' : 'Ẩn mật khẩu';
    passwordToggle.textContent = shown ? '👁️' : '🙈';
    passwordInput.focus();
});

// --- Khoi phuc lua chon ghi nho cua lan truoc ---
if (rememberBox) {
    const remembered = localStorage.getItem(REMEMBER_KEY) !== '0';
    rememberBox.checked = remembered;

    const savedUser = localStorage.getItem(USER_KEY) || '';
    if (remembered && savedUser !== '' && usernameInput && usernameInput.value === '') {
        usernameInput.value = savedUser;
        passwordInput?.focus();
    }

    rememberBox.addEventListener('change', () => {
        localStorage.setItem(REMEMBER_KEY, rememberBox.checked ? '1' : '0');
        if (!rememberBox.checked) {
            localStorage.removeItem(USER_KEY);
        }
    });
}

const showError = (message) => {
    errorBox.textContent = message;
    errorBox.classList.remove('is-hidden');
};

const clearError = () => {
    errorBox.textContent = '';
    errorBox.classList.add('is-hidden');
};

const setBusy = (busy) => {
    submitBtn.disabled = busy;
    submitBtn.classList.toggle('is-busy', busy);
    submitText.textContent = busy ? 'Đang kiểm tra…' : 'Đăng nhập';
};

form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearError();
    setBusy(true);

    try {
        const response = await fetch(form.dataset.endpoint, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: new FormData(form),
        });
        const data = await response.json();

        if (!response.ok || !data.ok) {
            showError(data.error || 'Đăng nhập không thành công.');
            form.classList.remove('is-shake');
            void form.offsetWidth;   // ep trinh duyet chay lai animation
            form.classList.add('is-shake');
            passwordInput.select();
            return;
        }

        if (rememberBox?.checked) {
            localStorage.setItem(USER_KEY, usernameInput?.value.trim() || '');
        }

        // Ngoai le duy nhat cua quy tac "khong reload": chuyen tu trang dang nhap
        // vao ung dung sau khi da xac thuc.
        window.location.replace(data.redirect);
    } catch (error) {
        showError('Không kết nối được máy chủ. Thử lại sau.');
    } finally {
        setBusy(false);
    }
});
