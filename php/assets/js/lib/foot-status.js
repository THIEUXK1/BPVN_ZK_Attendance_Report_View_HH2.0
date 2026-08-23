/**
 * Chân sidebar: đồng hồ chạy theo giây + thời tiết (Open-Meteo).
 * Bấm khối thời tiết -> menu 2 mục: Lịch thời tiết (hộp thoại 7 ngày) · Bản đồ thời tiết (VNDMS, tab mới).
 * Mạng bị chặn / API lỗi -> hạ cấp êm về nhãn "Bản đồ thời tiết", không báo lỗi ồn ào.
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-js="foot-status"]');
    if (!root) return;

    const clockEl = root.querySelector('[data-js="foot-clock"]');
    const dateEl = root.querySelector('[data-js="foot-date"]');
    const weatherEl = root.querySelector('[data-js="foot-weather"]');
    const menuEl = root.querySelector('[data-js="foot-weather-menu"]');
    const wrapEl = root.querySelector('[data-js="foot-weather-wrap"]');
    const calBtn = root.querySelector('[data-js="foot-weather-cal"]');
    const secEl = root.querySelector('[data-js="foot-sec"]');
    const iconEl = root.querySelector('[data-js="foot-weather-icon"]');
    const tempEl = root.querySelector('[data-js="foot-weather-temp"]');
    const descEl = root.querySelector('[data-js="foot-weather-desc"]');

    /* ---------- Đồng hồ ---------- */

    const WEEKDAYS = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];

    const pad = (n) => String(n).padStart(2, '0');

    const tickClock = () => {
        const now = new Date();
        if (clockEl) {
            clockEl.firstChild.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
        }
        if (secEl) {
            secEl.textContent = pad(now.getSeconds());
        }
        if (dateEl) {
            dateEl.textContent = `${WEEKDAYS[now.getDay()]}, ${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()}`;
        }
    };

    tickClock();
    setInterval(tickClock, 1000);

    /* ---------- Thời tiết ---------- */

    // Doi thanh pho: sua dung mot cho nay (ten hien thi + toa do).
    const CITY = { name: 'Hải Dương', lat: 20.9373, lon: 106.3145 };
    const API = 'https://api.open-meteo.com/v1/forecast'
        + `?latitude=${CITY.lat}&longitude=${CITY.lon}`
        + '&current=temperature_2m,relative_humidity_2m,weather_code'
        + '&timezone=Asia%2FBangkok';
    // Khoa dem gan voi toa do -> doi thanh pho la bo dem cu ngay, khong hien so lieu lac.
    const CACHE_KEY = `hh.weather.${CITY.lat},${CITY.lon}`;
    const CACHE_TTL = 10 * 60 * 1000;
    const REFRESH = 15 * 60 * 1000;

    // Mã WMO -> biểu tượng + mô tả tiếng Việt (gộp các mã cùng nhóm cho gọn).
    const WMO = [
        [[0], '☀️', 'Trời quang'],
        [[1, 2], '🌤️', 'Ít mây'],
        [[3], '☁️', 'Nhiều mây'],
        [[45, 48], '🌫️', 'Sương mù'],
        [[51, 53, 55, 56, 57], '🌦️', 'Mưa phùn'],
        [[61, 63, 80, 81], '🌧️', 'Mưa'],
        [[65, 82], '⛈️', 'Mưa to'],
        [[66, 67], '🌧️', 'Mưa lạnh'],
        [[71, 73, 75, 77, 85, 86], '🌨️', 'Tuyết'],
        [[95, 96, 99], '⛈️', 'Dông'],
    ];

    const describe = (code) => {
        for (const [codes, icon, label] of WMO) {
            if (codes.includes(code)) return { icon, label };
        }
        return { icon: '🌡️', label: 'Thời tiết' };
    };

    const render = (data) => {
        const { icon, label } = describe(Number(data.weather_code));
        const temp = Math.round(Number(data.temperature_2m));
        const humid = Math.round(Number(data.relative_humidity_2m));

        weatherEl.classList.remove('is-loading', 'is-offline');
        iconEl.textContent = icon;
        tempEl.textContent = `${CITY.name} · ${temp}°C`;
        descEl.textContent = `${label} · độ ẩm ${humid}%`;
        weatherEl.title = `${CITY.name} ${temp}°C · ${label} · độ ẩm ${humid}% — bấm để xem lịch / bản đồ thời tiết`;
    };

    const renderOffline = () => {
        weatherEl.classList.remove('is-loading');
        weatherEl.classList.add('is-offline');
        iconEl.textContent = '🗺️';
        tempEl.textContent = 'Thời tiết';
        descEl.textContent = 'Không lấy được dữ liệu';
        weatherEl.title = 'Không lấy được thời tiết — bấm để xem lịch / bản đồ thời tiết';
    };

    const readCache = () => {
        try {
            const raw = sessionStorage.getItem(CACHE_KEY);
            if (!raw) return null;
            const cached = JSON.parse(raw);
            return (Date.now() - cached.at < CACHE_TTL) ? cached.data : null;
        } catch {
            return null;
        }
    };

    const writeCache = (data) => {
        try {
            sessionStorage.setItem(CACHE_KEY, JSON.stringify({ at: Date.now(), data }));
        } catch { /* sessionStorage bị chặn: bỏ qua, chỉ mất phần đệm */ }
    };

    const loadWeather = async () => {
        const cached = readCache();
        if (cached) {
            render(cached);
            return;
        }
        try {
            const res = await fetch(API, { signal: AbortSignal.timeout(8000) });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const json = await res.json();
            if (!json.current) throw new Error('Thiếu dữ liệu current');
            render(json.current);
            writeCache(json.current);
        } catch {
            renderOffline();
        }
    };

    loadWeather();
    setInterval(loadWeather, REFRESH);

    /* ---------- Menu: Lịch thời tiết · Bản đồ thời tiết ---------- */

    const menuOpen = () => menuEl !== null && !menuEl.hidden;

    const setMenu = (open) => {
        if (!menuEl || !weatherEl) return;
        menuEl.hidden = !open;
        weatherEl.setAttribute('aria-expanded', open ? 'true' : 'false');
        weatherEl.classList.toggle('is-open', open);
    };

    if (weatherEl && menuEl) {
        weatherEl.addEventListener('click', (event) => {
            event.preventDefault();
            setMenu(!menuOpen());
        });

        // Bấm ra ngoài thì đóng; dùng capture để chạy trước handler của trang.
        document.addEventListener('click', (event) => {
            if (menuOpen() && wrapEl && !wrapEl.contains(event.target)) {
                setMenu(false);
            }
        }, true);

        menuEl.addEventListener('click', () => setMenu(false));
    }

    /* ---------- Hộp thoại "Lịch thời tiết": dự báo 7 ngày ---------- */

    const wx = {
        box: document.querySelector('[data-js="wx-modal"]'),
        sub: document.querySelector('[data-js="wx-modal-sub"]'),
        body: document.querySelector('[data-js="wx-modal-body"]'),
    };

    const DAILY_API = 'https://api.open-meteo.com/v1/forecast'
        + `?latitude=${CITY.lat}&longitude=${CITY.lon}`
        + '&daily=weather_code,temperature_2m_max,temperature_2m_min,'
        + 'precipitation_probability_max,precipitation_sum'
        + '&hourly=weather_code,temperature_2m,precipitation_probability,precipitation'
        + '&forecast_days=7&timezone=Asia%2FBangkok';

    // Giu ket qua de chuyen qua lai giua "7 ngay" va "theo gio" ma khong goi lai API.
    let forecast = null;

    const wxOpen = () => wx.box !== null && !wx.box.hidden;

    const setWx = (open) => {
        if (!wx.box) return;
        wx.box.hidden = !open;
    };

    // Dựng bằng createElement/textContent — dữ liệu từ API ngoài, không nhét vào innerHTML.
    const cell = (tag, text, className) => {
        const node = document.createElement(tag);
        node.textContent = text;
        if (className) node.className = className;
        return node;
    };

    // Mot the ngay / the gio: dung <button> de ban phim chay san, khong can bat Enter tay.
    const card = (className) => {
        const node = document.createElement('button');
        node.type = 'button';
        node.className = className;
        return node;
    };

    const renderCalendar = (daily) => {
        if (!wx.body) return;
        wx.body.textContent = '';

        const strip = document.createElement('div');
        strip.className = 'wx-strip';

        const today = new Date().toISOString().slice(0, 10);

        daily.time.forEach((iso, i) => {
            const [y, m, d] = iso.split('-').map(Number);
            const date = new Date(y, m - 1, d);
            const { icon, label } = describe(Number(daily.weather_code[i]));
            const lo = Math.round(Number(daily.temperature_2m_min[i]));
            const hi = Math.round(Number(daily.temperature_2m_max[i]));
            const pop = Math.round(Number(daily.precipitation_probability_max[i] ?? 0));
            const mm = Number(daily.precipitation_sum[i] ?? 0);
            const isToday = iso === today;

            const node = card(`wx-card${isToday ? ' is-today' : ''}`);
            node.dataset.date = iso;
            node.title = `${label} · bấm để xem theo giờ`;

            node.appendChild(cell('span', isToday ? 'Hôm nay' : WEEKDAYS[date.getDay()], 'wx-c-dow'));
            node.appendChild(cell('span', `${pad(d)}/${pad(m)}`, 'wx-c-date'));
            node.appendChild(cell('span', icon, 'wx-c-icon'));
            node.appendChild(cell('span', label, 'wx-c-desc'));

            const temps = cell('span', '', 'wx-c-temp');
            temps.appendChild(cell('strong', `${hi}°`, 'wx-c-hi'));
            temps.appendChild(cell('span', `${lo}°`, 'wx-c-lo'));
            node.appendChild(temps);

            node.appendChild(cell('span', `💧 ${pop}%`, pop >= 60 ? 'wx-c-pop is-high' : 'wx-c-pop'));
            node.appendChild(cell('span', mm > 0 ? `${mm.toFixed(1)} mm` : '—', 'wx-c-mm'));

            strip.appendChild(node);
        });

        wx.body.appendChild(strip);
        if (wx.sub) wx.sub.textContent = `${CITY.name} · dự báo 7 ngày · bấm một ngày để xem theo giờ`;
    };

    const dayTitle = (iso) => {
        const [y, m, d] = iso.split('-').map(Number);
        const today = new Date().toISOString().slice(0, 10);
        const dow = iso === today ? 'Hôm nay' : WEEKDAYS[new Date(y, m - 1, d).getDay()];
        return `${dow}, ${pad(d)}/${pad(m)}/${y}`;
    };

    const renderHourly = (iso) => {
        if (!wx.body || !forecast || !forecast.hourly) return;
        const H = forecast.hourly;

        // Chuoi gio cua API dang "2026-08-23T14:00" -> loc theo tien to ngay.
        const idx = [];
        H.time.forEach((t, i) => { if (t.slice(0, 10) === iso) idx.push(i); });
        if (idx.length === 0) {
            showMessage('Không có dữ liệu theo giờ cho ngày này.');
            return;
        }

        wx.body.textContent = '';

        const back = document.createElement('button');
        back.type = 'button';
        back.className = 'btn-c wx-back';
        back.textContent = '‹ Quay lại 7 ngày';
        back.addEventListener('click', (event) => {
            event.preventDefault();
            showCalendar();
        });
        wx.body.appendChild(back);

        const strip = document.createElement('div');
        strip.className = 'wx-strip is-hours';

        const nowHour = new Date().getHours();
        const isToday = iso === new Date().toISOString().slice(0, 10);
        let nowNode = null;

        idx.forEach((i) => {
            const hour = Number(H.time[i].slice(11, 13));
            const { icon, label } = describe(Number(H.weather_code[i]));
            const temp = Math.round(Number(H.temperature_2m[i]));
            const pop = Math.round(Number(H.precipitation_probability[i] ?? 0));
            const mm = Number(H.precipitation[i] ?? 0);
            const isNow = isToday && hour === nowHour;

            const node = document.createElement('div');
            node.className = `wx-card is-hour${isNow ? ' is-today' : ''}`;
            node.title = `${pad(hour)}:00 · ${label}`;
            if (isNow) nowNode = node;

            node.appendChild(cell('span', `${pad(hour)}:00`, 'wx-c-dow'));
            node.appendChild(cell('span', icon, 'wx-c-icon'));
            node.appendChild(cell('span', `${temp}°`, 'wx-c-temp'));
            node.appendChild(cell('span', `💧 ${pop}%`, pop >= 60 ? 'wx-c-pop is-high' : 'wx-c-pop'));
            node.appendChild(cell('span', mm > 0 ? `${mm.toFixed(1)} mm` : '—', 'wx-c-mm'));

            strip.appendChild(node);
        });

        wx.body.appendChild(strip);
        if (wx.sub) wx.sub.textContent = `${CITY.name} · ${dayTitle(iso)} · theo giờ`;

        // Xem ngay hom nay: keo dai bang gio ve dung gio hien tai.
        if (nowNode) {
            strip.scrollLeft = Math.max(0, nowNode.offsetLeft - strip.clientWidth / 2 + nowNode.offsetWidth / 2);
        }
    };

    const showCalendar = () => {
        if (!forecast) return;
        if (wx.sub) wx.sub.textContent = `${CITY.name} · dự báo 7 ngày`;
        renderCalendar(forecast.daily);
    };

    const showMessage = (text) => {
        if (!wx.body) return;
        wx.body.textContent = '';
        wx.body.appendChild(cell('p', text, 'note'));
    };

    const loadCalendar = async () => {
        if (wx.sub) wx.sub.textContent = `${CITY.name} · dự báo 7 ngày`;

        // Đã có sẵn từ lần mở trước thì vẽ luôn, không gọi lại API.
        if (forecast) {
            renderCalendar(forecast.daily);
            return;
        }

        showMessage('Đang lấy dự báo…');
        try {
            const res = await fetch(DAILY_API, { signal: AbortSignal.timeout(8000) });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const json = await res.json();
            if (!json.daily || !Array.isArray(json.daily.time)) throw new Error('Thiếu dữ liệu daily');
            forecast = json;
            renderCalendar(json.daily);
        } catch {
            showMessage('Không lấy được dự báo. Máy có thể đang bị chặn ra Internet — thử lại sau.');
        }
    };

    if (calBtn && wx.box) {
        calBtn.addEventListener('click', (event) => {
            event.preventDefault();
            setWx(true);
            loadCalendar();
        });

        document.querySelectorAll('[data-js="wx-modal-close"], [data-js="wx-modal-ok"]')
            .forEach((btn) => btn.addEventListener('click', (event) => {
                event.preventDefault();
                setWx(false);
            }));

        wx.box.addEventListener('click', (event) => {
            if (event.target === wx.box) setWx(false);
        });

        // Uy quyen: bang duoc ve lai moi lan chuyen view nen khong gan truc tiep vao tung dong.
        wx.body.addEventListener('click', (event) => {
            const day = event.target.closest('.wx-card[data-date]');
            if (day) renderHourly(day.dataset.date);
        });

    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (wxOpen()) {
            // Dang xem theo gio thi Esc quay ve lich 7 ngay truoc, lan nua moi dong.
            if (wx.body && wx.body.querySelector('.wx-back')) showCalendar();
            else setWx(false);
        } else if (menuOpen()) {
            setMenu(false);
        }
    });
})();
