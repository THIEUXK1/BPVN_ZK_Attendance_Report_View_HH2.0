// Khung trang: thu gon / mo rong sidebar + doi giao dien sang / toi.
// Trang thai luu o localStorage, khong tai lai trang, khong dung toi noi dung tung trang.

const NAV_KEY = 'hh.nav.collapsed';
const NAV_CLASS = 'is-nav-collapsed';
const THEME_KEY = 'hh.theme';
const THEME_CLASS = 'is-dark';

const body = document.body;

// --- Sidebar ---
const navToggle = document.querySelector('[data-js="nav-toggle"]');
if (navToggle) {
    const applyNav = (collapsed) => {
        body.classList.toggle(NAV_CLASS, collapsed);
        navToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    };

    applyNav(localStorage.getItem(NAV_KEY) === '1');

    navToggle.addEventListener('click', (event) => {
        event.preventDefault();
        const collapsed = !body.classList.contains(NAV_CLASS);
        applyNav(collapsed);
        localStorage.setItem(NAV_KEY, collapsed ? '1' : '0');
    });
}

// --- Nhom menu co muc con ---
// Trang thai mo/dong nho theo tung nhom; nhom cua trang dang xem mo san (server da
// dat sau class is-open) nen khong doc localStorage de khoi dong nham lai.
document.querySelectorAll('[data-js="nav-group"]').forEach((group) => {
    const btn = group.querySelector('[data-js="nav-group-btn"]');
    const sub = group.querySelector('[data-js="nav-sub"]');
    if (!btn || !sub) {
        return;
    }

    const key = `hh.nav.group.${group.dataset.key || 'x'}`;

    const applyGroup = (open) => {
        group.classList.toggle('is-open', open);
        sub.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    // Nhom dang chua trang hien tai thi luon mo, bo qua lua chon da luu.
    if (!group.classList.contains('is-open')) {
        applyGroup(localStorage.getItem(key) === '1');
    }

    btn.addEventListener('click', (event) => {
        event.preventDefault();
        const open = sub.hidden;
        applyGroup(open);
        localStorage.setItem(key, open ? '1' : '0');
    });
});

// --- Sang / toi ---
const themeToggle = document.querySelector('[data-js="theme-toggle"]');
if (themeToggle) {
    const applyTheme = (dark) => {
        body.classList.toggle(THEME_CLASS, dark);
        themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        themeToggle.title = dark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối';
    };

    // Chua chon lan nao thi theo thiet lap cua he dieu hanh.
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

/**
 * Phien dang nhap het han: moi endpoint JSON deu tra 401.
 * Tra ve true neu da xu ly (dang chuyen ve trang dang nhap) de goi ben ngoai dung lai.
 */
window.handleUnauthorized = (response) => {
    if (response.status !== 401) {
        return false;
    }

    const loginUrl = document.body.dataset.loginUrl;
    if (!loginUrl) {
        return false;
    }

    // Ngoai le cua quy tac "khong reload": phien da mat, phai quay ve trang dang nhap.
    window.location.replace(`${loginUrl}?next=${encodeURIComponent(location.pathname + location.search)}`);
    return true;
};
