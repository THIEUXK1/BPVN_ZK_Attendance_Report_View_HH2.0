/**
 * Trang "Chấm công theo ngày" — 100% tương tác bằng JavaScript, không tải lại trang.
 *
 * Phím tắt:
 *   ← →            đổi ngày
 *   ↑ ↓            chọn dòng
 *   Home / End     dòng đầu / dòng cuối
 *   PgUp / PgDn    nhảy 10 dòng
 *   T              về hôm nay
 *   F              hiện / ẩn khối bộ lọc
 *   /              nhảy vào ô tìm kiếm
 *   Esc            bỏ chọn dòng / rời ô nhập
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-js="daily"]');
    if (!root) {
        return;
    }

    const API    = root.dataset.api;
    const PAGE   = root.dataset.page;
    const EXPORT = root.dataset.export;

    const pick = (name) => root.querySelector(`[data-js="${name}"]`);

    const el = {
        form:       pick('filter'),
        date:       pick('date'),
        q:          pick('q'),
        prev:       pick('prev'),
        next:       pick('next'),
        today:      pick('today'),
        exportA:    pick('export'),
        sub:        pick('page-sub'),
        spinner:    pick('spinner'),
        result:     pick('result'),
        dept:       pick('dept'),
        shift:      pick('shift'),
        sensor:     pick('sensor'),
        timeFrom:   pick('timeFrom'),
        timeTo:     pick('timeTo'),
        reset:      pick('reset'),
        resetCount: pick('reset-count'),
        filters:    pick('filters'),
        toggle:     pick('filter-toggle'),
        count:      pick('filter-count'),
        sort:       pick('sort'),
        dir:        pick('dir'),
    };

    /** Tên các bộ lọc, dùng chung cho đọc DOM, dựng query và xoá lọc. */
    const FILTER_KEYS = ['dept', 'shift', 'sensor', 'timeFrom', 'timeTo'];

    const readFilters = () => Object.fromEntries(FILTER_KEYS.map((key) => [key, el[key].value]));

    const readSort = () => ({ by: el.sort.value, dir: el.dir.value });

    /** Trạng thái hiện tại của trang, đồng bộ với dữ liệu server trả về. */
    let state = {
        date:     root.dataset.date,
        prevDate: root.dataset.prev,
        nextDate: root.dataset.next,
        keyword:  root.dataset.q,
    };

    let selected = -1;      // chỉ số dòng đang chọn, -1 = chưa chọn
    let inFlight = null;    // AbortController của request đang chạy
    let searchTimer = 0;

    const isTyping = (node) =>
        node instanceof HTMLElement &&
        (node.tagName === 'INPUT' || node.tagName === 'TEXTAREA' || node.tagName === 'SELECT' || node.isContentEditable);

    const buildQuery = (date, keyword, filters, sort) => {
        const params = new URLSearchParams();
        params.set('date', date);
        params.set('q', keyword);
        FILTER_KEYS.forEach((key) => {
            const value = (filters || {})[key] || '';
            if (value !== '') {
                params.set(key, value);
            }
        });
        // Sắp xếp luôn nằm trong URL để F5 / bookmark / Back giữ nguyên thứ tự.
        if (sort && sort.by) {
            params.set('sort', sort.by);
            params.set('dir', sort.dir || 'asc');
        }
        return params.toString();
    };

    /**
     * Cộng/trừ ngày ngay tại client, tính theo giờ địa phương.
     * Không dùng toISOString() vì nó quy về UTC và sẽ lệch mất một ngày ở múi giờ +07.
     */
    const shiftDate = (iso, days) => {
        const [y, m, d] = iso.split('-').map(Number);
        const dt = new Date(y, m - 1, d + days);
        const pad = (n) => String(n).padStart(2, '0');
        return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}`;
    };

    const setLoading = (on) => {
        el.spinner.hidden = !on;
        el.result.classList.toggle('is-loading', on);
    };

    // ---------- Dựng lại phần kết quả bằng DOM (không dùng innerHTML với dữ liệu server) ----------

    const makeStat = (label, value, color, isKey) => {
        const box = document.createElement('div');
        box.className = isKey ? 'stat is-key' : 'stat';
        if (color) {
            const dot = document.createElement('span');
            dot.className = 'dot';
            dot.style.background = color;
            box.append(dot);
        }
        const l = document.createElement('span');
        l.className = 'stat-label';
        l.textContent = label;
        const v = document.createElement('span');
        v.className = 'stat-value';
        v.textContent = String(value);
        box.append(l, v);
        return box;
    };

    const makeStats = (data) => {
        const wrap = document.createElement('div');
        wrap.className = 'stats';

        const hits = makeStat('Lượt', data.total, null, true);
        if (data.activeFilters > 0) {
            const of = document.createElement('small');
            of.textContent = ` / ${data.dayTotal}`;
            hits.querySelector('.stat-value').append(of);
        }
        wrap.append(hits);
        wrap.append(makeStat('Người', data.people, null, true));
        data.legend.forEach((shift) => {
            const stat = makeStat(shift.label, shift.count, shift.css, false);
            stat.title = shift.label;
            wrap.append(stat);
        });
        return wrap;
    };

    const makeNote = (kind, text) => {
        const note = document.createElement('div');
        note.className = `note is-${kind}`;
        note.textContent = text;
        return note;
    };

    const cell = (className, text) => {
        const td = document.createElement('td');
        if (className) {
            td.className = className;
        }
        td.textContent = text;
        return td;
    };

    const makePill = (row) => {
        const td = document.createElement('td');
        const pill = document.createElement('span');
        if (row.shiftLabel === '') {
            pill.className = 'pill is-empty';
            pill.textContent = '—';
        } else {
            pill.className = 'pill';
            const dot = document.createElement('span');
            dot.className = 'dot';
            dot.style.background = row.shiftBg;
            pill.append(dot, document.createTextNode(row.shiftLabel));
        }
        td.append(pill);
        return td;
    };

    /** [nhãn, khoá sắp xếp (null = không sắp xếp được), class] — khớp với views/daily.php */
    const COLUMNS = [
        ['#', null, 'num'],
        ['SSN', 'ssn', ''],
        ['Họ tên', 'name', ''],
        ['Bộ phận', 'dept', ''],
        ['Giờ', 'time', 'c'],
        ['Loại ca', 'shiftLabel', ''],
        ['Sensor', 'sensor', 'c'],
        ['User ID', 'userId', 'c'],
    ];

    const makeTable = (rows, sort) => {
        const wrap = document.createElement('div');
        wrap.className = 'table-wrap';

        const table = document.createElement('table');
        table.className = 'data';

        const thead = document.createElement('thead');
        const headRow = document.createElement('tr');
        COLUMNS.forEach(([label, sortKey, className]) => {
            const th = document.createElement('th');
            const sorted = sortKey !== null && sort.by === sortKey;
            const classes = [className, sortKey !== null ? 'is-sortable' : '', sorted ? 'is-sorted' : '']
                .filter(Boolean)
                .join(' ');

            if (classes !== '') {
                th.className = classes;
            }
            if (sortKey !== null) {
                th.dataset.sort = sortKey;
                th.title = `Bấm để sắp xếp theo ${label}`;
            }
            th.textContent = label;

            if (sorted) {
                const caret = document.createElement('span');
                caret.className = 'sort-caret';
                caret.textContent = sort.dir === 'desc' ? '↓' : '↑';
                th.append(caret);
            }
            headRow.append(th);
        });
        thead.append(headRow);

        const tbody = document.createElement('tbody');
        rows.forEach((row) => {
            const tr = document.createElement('tr');

            const time = cell('time mono', row.time);
            if (row.shiftLabel !== '') {
                time.classList.add('is-shift');
            }
            time.style.setProperty('--shift', row.shiftBg);

            tr.append(
                cell('num', String(row.index)),
                cell('ssn mono', row.ssn),
                cell('', row.name),
                cell('', row.dept),
                time,
                makePill(row),
                cell('c mono', row.sensor),
                cell('c mono', String(row.userId)),
            );
            tbody.append(tr);
        });

        table.append(thead, tbody);
        wrap.append(table);
        return wrap;
    };

    /**
     * Đổ lại danh sách lựa chọn cho một dropdown. Danh sách bộ phận / sensor
     * thay đổi theo từng ngày, nên phải dựng lại sau mỗi lần nạp dữ liệu.
     * Giữ nguyên lựa chọn hiện tại nếu nó vẫn còn trong danh sách mới.
     */
    const fillSelect = (select, values, current, allLabel) => {
        select.replaceChildren();

        const any = document.createElement('option');
        any.value = '';
        any.textContent = allLabel;
        select.append(any);

        values.forEach((item) => {
            const option = document.createElement('option');
            option.value = typeof item === 'string' ? item : item.value;
            option.textContent = typeof item === 'string' ? item : item.label;
            select.append(option);
        });

        select.value = current;
        if (select.value !== current) {
            select.value = ''; // giá trị cũ không còn hợp lệ cho ngày này
        }
    };

    /**
     * Mở / đóng khối bộ lọc. Chỉ tự mở, không bao giờ tự đóng —
     * người dùng đang thao tác trong đó thì không nên bị đóng bất ngờ.
     */
    const setFiltersOpen = (open) => {
        el.filters.hidden = !open;
        el.toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        el.toggle.classList.toggle('is-open', open);
    };

    const filtersOpen = () => !el.filters.hidden;

    /**
     * Bật/tắt khối lọc.
     *
     * $focusFirst chỉ bật khi bấm chuột. Mở bằng phím F mà nhảy focus vào ô select
     * thì lần bấm F sau bị hàm bắt phím bỏ qua (đang ở trong ô nhập) — hoá ra không
     * đóng lại được.
     */
    const toggleFilters = (focusFirst) => {
        const open = !filtersOpen();
        setFiltersOpen(open);
        if (open && focusFirst) {
            el.dept.focus();
        }
    };

    /** Đồng bộ các ô lọc với dữ liệu server vừa trả về. */
    const syncFilterControls = (data) => {
        fillSelect(el.dept, data.deptOptions, data.filters.dept, 'Tất cả');
        fillSelect(el.sensor, data.sensorOptions, data.filters.sensor, 'Tất cả');
        fillSelect(el.shift, data.shiftOptions, data.filters.shift, 'Tất cả');

        el.timeFrom.value = data.filters.timeFrom;
        el.timeTo.value = data.filters.timeTo;

        el.sort.value = data.sort.by;
        el.dir.value = data.sort.dir;

        el.reset.hidden = data.activeFilters === 0;
        el.resetCount.textContent = String(data.activeFilters);

        el.count.hidden = data.activeFilters === 0;
        el.count.textContent = String(data.activeFilters);
        el.toggle.classList.toggle('is-on', data.activeFilters > 0);

        // Vào bằng URL/Back đã có sẵn bộ lọc hoặc sắp xếp khác mặc định thì mở
        // khối lọc ra, để người dùng thấy vì sao bảng khác thường.
        if (data.activeFilters > 0 || !data.sortIsDefault) {
            setFiltersOpen(true);
        }
    };

    const render = (data) => {
        state = {
            date: data.date,
            prevDate: data.prevDate,
            nextDate: data.nextDate,
            keyword: data.keyword,
        };
        selected = -1;

        el.date.value = data.date;
        if (document.activeElement !== el.q) {
            el.q.value = data.keyword;
        }

        syncFilterControls(data);

        el.sub.textContent = data.dateLabel + (data.keyword !== '' ? ` · lọc “${data.keyword}”` : '');
        document.title = `Chấm công ngày ${data.dateLabel} · HoaiHoaiHR`;

        el.prev.href    = `${PAGE}?date=${data.prevDate}&q=${encodeURIComponent(data.keyword)}`;
        el.next.href    = `${PAGE}?date=${data.nextDate}&q=${encodeURIComponent(data.keyword)}`;
        el.today.href   = `${PAGE}?q=${encodeURIComponent(data.keyword)}`;
        el.exportA.href = `${EXPORT}?fromDate=${data.date}&toDate=${data.date}`;

        el.result.replaceChildren();
        if (data.error) {
            el.result.append(makeNote('error', data.error));
        }
        el.result.append(makeStats(data));

        if (data.rows.length === 0) {
            let suffix = data.keyword !== '' ? ` với từ khoá “${data.keyword}”` : '';
            if (data.activeFilters > 0) {
                suffix += `${suffix === '' ? ' với' : ' và'} bộ lọc đang chọn`;
            }
            el.result.append(makeNote('warn', `Không có dữ liệu chấm công cho ngày ${data.dateLabel}${suffix}.`));
        } else {
            el.result.append(makeTable(data.rows, data.sort));
        }
    };

    // ---------- Nạp dữ liệu ----------

    const load = async (date, keyword, push = true) => {
        if (inFlight) {
            inFlight.abort();
        }
        inFlight = new AbortController();
        setLoading(true);

        try {
            const response = await fetch(`${API}?${buildQuery(date, keyword, readFilters(), readSort())}`, {
                signal: inFlight.signal,
                headers: { Accept: 'application/json' },
            });
            if (window.handleUnauthorized?.(response)) {
                return;
            }

            if (!response.ok) {
                throw new Error(`Máy chủ trả về mã ${response.status}`);
            }

            const data = await response.json();
            render(data);

            if (push) {
                history.pushState({ date: data.date, q: data.keyword }, '',
                    `${PAGE}?${buildQuery(data.date, data.keyword, data.filters, data.sort)}`);
            }
        } catch (err) {
            if (err.name === 'AbortError') {
                return;
            }
            el.result.replaceChildren(makeNote('error', `Không tải được dữ liệu: ${err.message}`));
        } finally {
            setLoading(false);
            inFlight = null;
        }
    };

    /**
     * Đổi ngày. Cập nhật state.date ngay lập tức để giữ phím ←/→ liên tục
     * vẫn nhảy đúng số ngày, kể cả khi request trước đó bị huỷ.
     */
    const goToDate = (date) => {
        if (date !== '') {
            state.date = date;
            el.date.value = date;
        }
        return load(date, el.q.value.trim());
    };

    const stepDay = (days) => goToDate(shiftDate(state.date, days));

    // ---------- Chọn dòng bằng bàn phím ----------

    const rowsNow = () => Array.from(el.result.querySelectorAll('tbody tr'));

    const select = (index) => {
        const rows = rowsNow();
        if (rows.length === 0) {
            return;
        }
        const next = Math.min(Math.max(index, 0), rows.length - 1);
        rows.forEach((tr, i) => tr.classList.toggle('is-selected', i === next));
        // hhRevealRow tính thêm chiều cao thead dính (lib/table-scroll.js)
        if (window.hhRevealRow) {
            window.hhRevealRow(rows[next]);
        } else {
            rows[next].scrollIntoView({ block: 'nearest' });
        }
        selected = next;
    };

    const move = (delta) => select(selected < 0 ? (delta > 0 ? 0 : rowsNow().length - 1) : selected + delta);

    const clearSelection = () => {
        rowsNow().forEach((tr) => tr.classList.remove('is-selected'));
        selected = -1;
    };

    // ---------- Sự kiện ----------

    // Form lọc: chặn submit mặc định, nạp bằng fetch
    el.form.addEventListener('submit', (event) => {
        event.preventDefault();
        load(el.date.value, el.q.value.trim());
    });

    // Đổi ngày trực tiếp trên ô date
    el.date.addEventListener('change', () => goToDate(el.date.value));

    // Gõ vào ô tìm kiếm: chờ 300ms rồi mới gọi server
    el.q.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => load(el.date.value, el.q.value.trim()), 300);
    });

    // Nút bật/tắt khối bộ lọc
    el.toggle.addEventListener('click', (event) => {
        event.preventDefault();
        toggleFilters(true);
    });

    // Đổi bất kỳ ô lọc nào: nạp lại ngay, không cần bấm "Xem"
    FILTER_KEYS.forEach((key) => {
        el[key].addEventListener('change', () => load(el.date.value, el.q.value.trim()));
    });

    // Đổi cột / thứ tự sắp xếp
    [el.sort, el.dir].forEach((node) => {
        node.addEventListener('change', () => load(el.date.value, el.q.value.trim()));
    });

    // Bấm tiêu đề cột để sắp xếp; bấm lại cùng cột thì đảo chiều
    el.result.addEventListener('click', (event) => {
        const th = event.target.closest('th[data-sort]');
        if (!th) {
            return;
        }
        const key = th.dataset.sort;
        el.dir.value = el.sort.value === key && el.dir.value === 'asc' ? 'desc' : 'asc';
        el.sort.value = key;
        load(el.date.value, el.q.value.trim());
    });

    // Xoá toàn bộ bộ lọc (giữ nguyên ngày và từ khoá tìm kiếm)
    el.reset.addEventListener('click', (event) => {
        event.preventDefault();
        FILTER_KEYS.forEach((key) => {
            el[key].value = '';
        });
        load(el.date.value, el.q.value.trim());
    });

    // Các nút điều hướng: chặn tải lại trang
    const navButton = (node, getDate) => {
        node.addEventListener('click', (event) => {
            event.preventDefault();
            goToDate(getDate());
        });
    };
    navButton(el.prev, () => shiftDate(state.date, -1));
    navButton(el.next, () => shiftDate(state.date, 1));
    navButton(el.today, () => '');

    // Bấm chuột vào một dòng cũng chọn dòng đó
    el.result.addEventListener('click', (event) => {
        const tr = event.target.closest('tbody tr');
        if (tr) {
            select(rowsNow().indexOf(tr));
        }
    });

    // Nút Back/Forward của trình duyệt
    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(location.search);
        FILTER_KEYS.forEach((key) => {
            el[key].value = params.get(key) || '';
        });
        el.sort.value = params.get('sort') || 'time';
        el.dir.value = params.get('dir') || 'asc';
        load(params.get('date') || '', params.get('q') || '', false);
    });

    // ---------- Bàn phím ----------

    document.addEventListener('keydown', (event) => {
        // Đang gõ trong ô nhập: chỉ nhận Escape để thoát ra
        if (isTyping(event.target)) {
            if (event.key === 'Escape') {
                event.target.blur();
            }
            return;
        }

        // Không cướp phím tắt của trình duyệt
        if (event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }

        switch (event.key) {
            case 'ArrowLeft':
                event.preventDefault();
                stepDay(-1);
                break;

            case 'ArrowRight':
                event.preventDefault();
                stepDay(1);
                break;

            case 'ArrowUp':
                event.preventDefault();
                move(-1);
                break;

            case 'ArrowDown':
                event.preventDefault();
                move(1);
                break;

            case 'PageUp':
                event.preventDefault();
                move(-10);
                break;

            case 'PageDown':
                event.preventDefault();
                move(10);
                break;

            case 'Home':
                event.preventDefault();
                select(0);
                break;

            case 'End':
                event.preventDefault();
                select(rowsNow().length - 1);
                break;

            case 'Escape':
                clearSelection();
                break;

            case '/':
                event.preventDefault();
                el.q.focus();
                el.q.select();
                break;

            case 't':
            case 'T':
                event.preventDefault();
                goToDate('');
                break;

            case 'f':
            case 'F':
                event.preventDefault();
                toggleFilters(false);
                break;

            default:
                break;
        }
    });

    // Ghi trạng thái ban đầu để Back/Forward hoạt động đúng ngay từ lần đầu
    history.replaceState({ date: state.date, q: state.keyword }, '', location.href);
})();
