/**
 * Trang "Bảng công theo tháng" — 100% tương tác bằng JavaScript, không tải lại trang.
 *
 * Phím tắt:
 *   ← →   đổi kỳ
 *   ↑ ↓   chọn dòng (Home/End, PgUp/PgDn)
 *   T     về kỳ hiện tại
 *   F     hiện / ẩn khối bộ lọc
 *   C     hiện / ẩn chú thích
 *   /     nhảy vào ô tìm kiếm
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-js="grid"]');
    if (!root) {
        return;
    }

    const API  = root.dataset.api;
    const PAGE   = root.dataset.page;
    const EXPORT = root.dataset.export;

    const pick = (name) => root.querySelector(`[data-js="${name}"]`);

    const el = {
        form:       pick('filter'),
        month:      pick('month'),
        q:          pick('q'),
        prev:       pick('prev'),
        next:       pick('next'),
        today:      pick('today'),
        sub:        pick('page-sub'),
        spinner:    pick('spinner'),
        result:     pick('result'),
        dept:       pick('dept'),
        sort:       pick('sort'),
        dir:        pick('dir'),
        reset:      pick('reset'),
        resetCount: pick('reset-count'),
        filters:    pick('filters'),
        toggle:     pick('filter-toggle'),
        count:      pick('filter-count'),
        exportA:    pick('export'),
    };

    let state = { month: root.dataset.month };
    let inFlight = null;
    let searchTimer = 0;

    const isTyping = (node) =>
        node instanceof HTMLElement &&
        (node.tagName === 'INPUT' || node.tagName === 'TEXTAREA' || node.tagName === 'SELECT' || node.isContentEditable);

    const buildQuery = (month, keyword, dept, sort) => {
        const params = new URLSearchParams();
        params.set('month', month);
        params.set('q', keyword);
        if (dept) {
            params.set('dept', dept);
        }
        if (sort && sort.by) {
            params.set('sort', sort.by);
            params.set('dir', sort.dir || 'asc');
        }
        return params.toString();
    };

    /** Cộng/trừ tháng trên chuỗi yyyy-mm, không đụng tới Date để khỏi lệch múi giờ. */
    const shiftMonth = (iso, delta) => {
        const [y, m] = iso.split('-').map(Number);
        const total = y * 12 + (m - 1) + delta;
        const year = Math.floor(total / 12);
        const month = (total % 12) + 1;
        return `${year}-${String(month).padStart(2, '0')}`;
    };

    const setLoading = (on) => {
        el.spinner.hidden = !on;
        el.result.classList.toggle('is-loading', on);
    };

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

    /**
     * Ẩn/hiện chú thích. Nhớ lựa chọn ở localStorage vì bảng được dựng lại sau mỗi
     * lần đổi kỳ — không nhớ thì chú thích sẽ hiện lại mỗi lần nạp.
     */
    const LEGEND_KEY = 'hh.grid.legend-hidden';

    const legendHidden = () => {
        try {
            return localStorage.getItem(LEGEND_KEY) === '1';
        } catch (err) {
            return false;
        }
    };

    const setLegendHidden = (hidden) => {
        const legend = root.querySelector('[data-js="legend"]');
        if (legend) {
            legend.hidden = hidden;
        }
        const toggle = root.querySelector('[data-js="legend-toggle"]');
        if (toggle) {
            toggle.classList.toggle('is-on', !hidden);
        }
        try {
            localStorage.setItem(LEGEND_KEY, hidden ? '1' : '0');
        } catch (err) {
            /* trình duyệt chặn lưu — vẫn chạy được, chỉ là không nhớ */
        }
    };

    /**
     * Gán toạ độ `left` cho 4 cột dính bên trái.
     *
     * Phải đo bề rộng thật chứ không tính trước bằng CSS: bảng dùng
     * table-layout:fixed + width:100%, trình duyệt phân phối lại phần dư nên bề rộng
     * hiển thị không đúng bằng giá trị clamp() đã khai báo.
     */
    const applyStickyOffsets = () => {
        const table = root.querySelector('.grid-table');
        if (!table) {
            return;
        }

        const headCells = table.querySelectorAll('thead tr:first-child .grid-info');
        if (headCells.length === 0) {
            return;
        }

        const offsets = [];
        let acc = 0;
        headCells.forEach((cell) => {
            offsets.push(acc);
            acc += cell.getBoundingClientRect().width;
        });

        const place = (cells) => {
            cells.forEach((cell, i) => {
                if (offsets[i] !== undefined) {
                    cell.style.left = `${offsets[i]}px`;
                }
            });
        };

        place(Array.from(headCells));
        table.querySelectorAll('tbody tr').forEach((tr) => {
            place(Array.from(tr.querySelectorAll('.grid-info')));
        });
    };

    // ---------- Chọn dòng bằng bàn phím ----------

    let selected = -1;

    const rowsNow = () => Array.from(root.querySelectorAll('.grid-table tbody tr'));

    const selectRow = (index) => {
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

    const moveRow = (delta) =>
        selectRow(selected < 0 ? (delta > 0 ? 0 : rowsNow().length - 1) : selected + delta);

    const clearRow = () => {
        rowsNow().forEach((tr) => tr.classList.remove('is-selected'));
        selected = -1;
    };

    // ---------- Hộp thoại chi tiết một ngày ----------

    const DAILY_API  = root.dataset.dailyApi;
    const DAILY_PAGE = root.dataset.dailyPage;

    // Hộp thoại nằm NGOÀI [data-js="grid"] (sát cuối trang, để nổi trên mọi thứ),
    // nên phải tìm từ document chứ không dùng pick() vốn chỉ tìm trong root.
    const pickDoc = (name) => document.querySelector(`[data-js="${name}"]`);

    const modal = {
        box:   pickDoc('modal'),
        title: pickDoc('modal-title'),
        sub:   pickDoc('modal-sub'),
        body:  pickDoc('modal-body'),
        link:  pickDoc('modal-daily'),
    };

    const hasModal = modal.box !== null;

    let modalRequest = null;   // AbortController của lần nạp đang chạy
    let lastFocused = null;    // ô đã bấm, để trả lại focus khi đóng

    const modalOpen = () => hasModal && !modal.box.hidden;

    const closeModal = () => {
        if (!hasModal) {
            return;
        }
        if (modalRequest) {
            modalRequest.abort();
            modalRequest = null;
        }
        modal.box.hidden = true;
        if (lastFocused && document.contains(lastFocused)) {
            lastFocused.focus();
        }
        lastFocused = null;
    };

    const modalNote = (kind, text) => {
        const note = document.createElement('div');
        note.className = `note is-${kind}`;
        note.textContent = text;
        return note;
    };

    /** Bảng các lượt quẹt trong ngày — cùng cột và cùng màu ca với trang Chấm công theo ngày. */
    const makePunchTable = (rows) => {
        const wrap = document.createElement('div');
        wrap.className = 'table-wrap';

        const table = document.createElement('table');
        table.className = 'data';

        const thead = document.createElement('thead');
        const head = document.createElement('tr');
        [['#', 'num'], ['Giờ', 'c'], ['Loại ca', ''], ['Sensor', 'c'], ['User ID', 'c']]
            .forEach(([label, cls]) => {
                const cell = document.createElement('th');
                if (cls) {
                    cell.className = cls;
                }
                cell.textContent = label;
                head.append(cell);
            });
        thead.append(head);

        const tbody = document.createElement('tbody');
        rows.forEach((row, i) => {
            const tr = document.createElement('tr');

            const num = document.createElement('td');
            num.className = 'num';
            num.textContent = String(i + 1);

            const time = document.createElement('td');
            time.className = `time mono${row.shiftLabel !== '' ? ' is-shift' : ''}`;
            time.style.setProperty('--shift', row.shiftBg);
            time.textContent = row.time;

            const shift = document.createElement('td');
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
            shift.append(pill);

            const sensor = document.createElement('td');
            sensor.className = 'c mono';
            sensor.textContent = row.sensor;

            const userId = document.createElement('td');
            userId.className = 'c mono';
            userId.textContent = String(row.userId);

            tr.append(num, time, shift, sensor, userId);
            tbody.append(tr);
        });

        table.append(thead, tbody);
        wrap.append(table);
        return wrap;
    };

    /** Khoảng cách giữa hai lượt liên tiếp, phút -> "1h05". */
    const gapLabel = (from, to) => {
        const toMinutes = (hms) => {
            const [h, m] = hms.split(':').map(Number);
            return h * 60 + m;
        };
        const diff = toMinutes(to) - toMinutes(from);
        if (diff <= 0) {
            return '';
        }
        const h = Math.floor(diff / 60);
        const m = diff % 60;
        return h > 0 ? `${h}h${String(m).padStart(2, '0')}` : `${m} phút`;
    };

    const openModal = async (cell) => {
        if (!hasModal) {
            return;
        }

        const { ssn, name, date } = cell.dataset;
        lastFocused = cell;

        const [y, m, d] = date.split('-');
        modal.title.textContent = `${ssn} · ${name}`;
        modal.sub.textContent = `Ngày ${d}/${m}/${y} — đang tải…`;
        modal.link.href = `${DAILY_PAGE}?date=${date}&q=${encodeURIComponent(ssn)}`;
        modal.body.replaceChildren();
        modal.box.hidden = false;
        pickDoc('modal-close').focus();

        if (modalRequest) {
            modalRequest.abort();
        }
        modalRequest = new AbortController();

        try {
            // Dùng lại đúng endpoint của trang Chấm công theo ngày để hai nơi
            // không bao giờ lệch nhau về cách phân loại ca.
            const response = await fetch(`${DAILY_API}?date=${date}&q=${encodeURIComponent(ssn)}`, {
                signal: modalRequest.signal,
                headers: { Accept: 'application/json' },
            });
            if (window.handleUnauthorized?.(response)) {
                return;
            }

            if (!response.ok) {
                throw new Error(`Máy chủ trả về mã ${response.status}`);
            }

            const data = await response.json();

            // Từ khoá tìm theo LIKE nên có thể dính người khác — lọc lại đúng SSN.
            const rows = data.rows.filter((row) => row.ssn === ssn);

            if (data.error) {
                modal.sub.textContent = `Ngày ${d}/${m}/${y}`;
                modal.body.replaceChildren(modalNote('error', data.error));
                return;
            }

            if (rows.length === 0) {
                modal.sub.textContent = `Ngày ${d}/${m}/${y}`;
                modal.body.replaceChildren(modalNote('warn', 'Không có lượt chấm công nào trong ngày này.'));
                return;
            }

            const first = rows[0].time;
            const last = rows[rows.length - 1].time;
            const span = gapLabel(first, last);
            modal.sub.textContent = `Ngày ${d}/${m}/${y} · ${rows.length} lượt · từ ${first} đến ${last}`
                + (span !== '' ? ` · có mặt ${span}` : '');

            modal.body.replaceChildren(makePunchTable(rows));
        } catch (err) {
            if (err.name === 'AbortError') {
                return;
            }
            modal.sub.textContent = `Ngày ${d}/${m}/${y}`;
            modal.body.replaceChildren(modalNote('error', `Không tải được chi tiết: ${err.message}`));
        } finally {
            modalRequest = null;
        }
    };

    // ---------- Dựng lại bảng bằng DOM ----------

    const th = (text, className, opts = {}) => {
        const node = document.createElement('th');
        if (className) {
            node.className = className;
        }
        if (opts.rowSpan) {
            node.rowSpan = opts.rowSpan;
        }
        if (opts.colSpan) {
            node.colSpan = opts.colSpan;
        }
        if (opts.title) {
            node.title = opts.title;
        }
        if (opts.sortKey) {
            node.dataset.sort = opts.sortKey;
        }
        node.textContent = text;
        if (opts.caret) {
            const caret = document.createElement('span');
            caret.className = 'sort-caret';
            caret.textContent = opts.caret;
            node.append(caret);
        }
        return node;
    };

    const td = (text, className, title) => {
        const node = document.createElement('td');
        if (className) {
            node.className = className;
        }
        if (title) {
            node.title = title;
        }
        node.textContent = text;
        return node;
    };

    /** [nhãn, khoá dòng, khoá sắp xếp, tooltip, class] — khớp với views/grid.php */
    const SUMMARY = [
        ['Công', 'daysPresent', 'daysPresent', 'Số ngày có ít nhất một lượt quẹt thẻ', ''],
        ['Giờ', 'hoursLabel', 'minutesTotal', 'Tổng thời gian có mặt = lượt cuối trừ lượt đầu của mỗi ngày', ''],
        ['T7/CN', 'daysWeekend', '', 'Số ngày cuối tuần có đi làm', ''],
        ['TC', 'daysOt', 'daysOt', 'Số ngày có lượt rơi vào khung Tăng ca', ''],
        ['Thiếu', 'daysPartial', 'daysPartial', 'Số ngày chỉ có 1 lượt quẹt', 'is-warn'],
    ];

    const INFO = [
        ['SSN', 'ssn', 'grid-ssn'],
        ['Họ tên', 'name', 'grid-name'],
        ['Bộ phận', 'dept', 'grid-dept'],
    ];

    const caretFor = (sort, key) => (sort.by === key ? (sort.dir === 'desc' ? '↓' : '↑') : '');

    const makeHead = (data) => {
        const thead = document.createElement('thead');

        const top = document.createElement('tr');
        top.className = 'grid-head-top';
        top.append(th('#', 'grid-info grid-stt', { rowSpan: 2 }));

        INFO.forEach(([label, key, cls]) => {
            const sorted = data.sort.by === key;
            top.append(th(label, `grid-info ${cls} is-sortable${sorted ? ' is-sorted' : ''}`, {
                rowSpan: 2, sortKey: key, caret: caretFor(data.sort, key),
            }));
        });

        top.append(th(`LỊCH ${data.monthLabel.toUpperCase()}`, 'grid-head-calendar', {
            colSpan: data.days.length,
        }));

        SUMMARY.forEach(([label, , sortKey, tip, cls]) => {
            const sortable = sortKey !== '';
            const sorted = sortable && data.sort.by === sortKey;
            top.append(th(label, `grid-sum-head ${cls}${sortable ? ' is-sortable' : ''}${sorted ? ' is-sorted' : ''}`, {
                rowSpan: 2, title: tip, sortKey: sortable ? sortKey : '', caret: sorted ? caretFor(data.sort, sortKey) : '',
            }));
        });

        const daysRow = document.createElement('tr');
        daysRow.className = 'grid-head-days';
        data.days.forEach((day) => {
            const cell = document.createElement('th');
            cell.className = `grid-day${day.isWeekend ? ' is-weekend' : ''}`;
            const num = document.createElement('span');
            num.className = 'grid-daynum';
            num.textContent = String(day.day);
            const dow = document.createElement('span');
            dow.className = 'grid-dow';
            dow.textContent = day.dow;
            cell.append(num, dow);
            daysRow.append(cell);
        });

        thead.append(top, daysRow);
        return thead;
    };

    const makeTable = (data) => {
        const wrap = document.createElement('div');
        wrap.className = 'table-wrap grid-scroll';

        const table = document.createElement('table');
        table.className = 'data grid-table';
        table.append(makeHead(data));

        const monthNum = data.month.slice(5, 7);
        const tbody = document.createElement('tbody');

        data.rows.forEach((row) => {
            const tr = document.createElement('tr');
            tr.append(td(String(row.index), 'grid-info grid-stt'));
            tr.append(td(row.ssn, 'grid-info grid-ssn mono'));
            tr.append(td(row.name, 'grid-info grid-name', row.name));
            tr.append(td(row.dept || '—', 'grid-info grid-dept'));

            data.days.forEach((day) => {
                const cell = row.cells[day.date];
                const clickable = cell.punches > 0;
                const node = td(
                    cell.sym,
                    `grid-cell is-${cell.state}${clickable ? ' is-clickable' : ''}`,
                    `${day.day}/${monthNum} (${day.dow}) · ${cell.title}${clickable ? ' — bấm để xem từng lượt' : ''}`,
                );
                if (clickable) {
                    node.tabIndex = 0;
                    node.setAttribute('role', 'button');
                    node.dataset.ssn = row.ssn;
                    node.dataset.name = row.name;
                    node.dataset.date = day.date;
                }
                tr.append(node);
            });

            SUMMARY.forEach(([, key, , , cls]) => {
                const value = row[key];
                tr.append(td(value === 0 ? '—' : String(value), `grid-sum ${cls}`));
            });

            tbody.append(tr);
        });

        table.append(tbody);
        wrap.append(table);
        return wrap;
    };

    const makeNote = (kind, text) => {
        const note = document.createElement('div');
        note.className = `note is-${kind}`;
        note.textContent = text;
        return note;
    };

    const makeLegend = (data) => {
        const box = document.createElement('div');
        box.className = 'grid-legend';
        box.dataset.js = 'legend';
        box.hidden = legendHidden();

        const title = document.createElement('span');
        title.className = 'grid-legend-title';
        title.textContent = 'Chú thích:';
        box.append(title);

        const item = (sym, state, text) => {
            const wrap = document.createElement('span');
            wrap.className = 'grid-legend-item';
            const key = document.createElement('b');
            key.className = `grid-key is-${state}`;
            key.textContent = sym;
            wrap.append(key, document.createTextNode(' ' + text));
            return wrap;
        };

        data.legend.forEach((entry) => box.append(item(entry.sym, entry.state, entry.text)));
        box.append(item('TC+', 'ot', 'tăng ca vào cuối tuần'));

        return box;
    };

    const syncControls = (data) => {
        state = { month: data.month };

        el.month.value = data.month;
        if (document.activeElement !== el.q) {
            el.q.value = data.keyword;
        }

        // Danh sách bộ phận đổi theo kỳ, dựng lại nhưng giữ lựa chọn nếu còn hợp lệ.
        el.dept.replaceChildren();
        const any = document.createElement('option');
        any.value = '';
        any.textContent = 'Tất cả';
        el.dept.append(any);
        data.deptOptions.forEach((name) => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            el.dept.append(option);
        });
        el.dept.value = data.filters.dept;
        if (el.dept.value !== data.filters.dept) {
            el.dept.value = '';
        }

        el.sort.value = data.sort.by;
        el.dir.value = data.sort.dir;

        el.reset.hidden = data.activeFilters === 0;
        el.resetCount.textContent = String(data.activeFilters);
        el.count.hidden = data.activeFilters === 0;
        el.count.textContent = String(data.activeFilters);
        el.toggle.classList.toggle('is-on', data.activeFilters > 0);

        // Link xuất Excel phải bám theo đúng bộ lọc / sắp xếp đang xem
        if (el.exportA) {
            el.exportA.href = `${EXPORT}?${buildQuery(data.month, data.keyword, data.filters.dept, data.sort)}`;
        }

        el.prev.href  = `${PAGE}?month=${data.prevMonth}&q=${encodeURIComponent(data.keyword)}`;
        el.next.href  = `${PAGE}?month=${data.nextMonth}&q=${encodeURIComponent(data.keyword)}`;
        el.today.href = `${PAGE}?q=${encodeURIComponent(data.keyword)}`;

        if (data.activeFilters > 0 || !data.sortIsDefault) {
            setFiltersOpen(true);
        }
    };

    const render = (data) => {
        syncControls(data);
        selected = -1; // bảng dựng lại, lựa chọn cũ không còn ý nghĩa

        el.sub.textContent = `${data.monthLabel} · ${data.people} người · ${data.totalPunches} lượt quẹt`;
        document.title = `Bảng công ${data.monthLabel} · HoaiHoaiHR`;

        el.result.replaceChildren();
        if (data.error) {
            el.result.append(makeNote('error', data.error));
        }

        if (data.rows.length === 0) {
            const suffix = data.keyword !== '' ? ` với từ khoá “${data.keyword}”` : '';
            el.result.append(makeNote('warn', `Không có dữ liệu chấm công cho ${data.monthLabel}${suffix}.`));
            return;
        }

        el.result.append(makeTable(data), makeLegend(data));
        applyStickyOffsets();
    };

    // ---------- Nạp dữ liệu ----------

    const load = async (month, push = true) => {
        if (inFlight) {
            inFlight.abort();
        }
        inFlight = new AbortController();
        setLoading(true);

        const keyword = el.q.value.trim();
        const query = buildQuery(month, keyword, el.dept.value, { by: el.sort.value, dir: el.dir.value });

        try {
            const response = await fetch(`${API}?${query}`, {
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
                history.pushState({ month: data.month }, '',
                    `${PAGE}?${buildQuery(data.month, data.keyword, data.filters.dept, data.sort)}`);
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

    const goToMonth = (month) => {
        if (month !== '') {
            state.month = month;
            el.month.value = month;
        }
        return load(month);
    };

    const stepMonth = (delta) => goToMonth(shiftMonth(state.month, delta));

    // ---------- Sự kiện ----------

    el.form.addEventListener('submit', (event) => {
        event.preventDefault();
        load(el.month.value);
    });

    el.month.addEventListener('change', () => goToMonth(el.month.value));

    el.q.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => load(el.month.value), 400);
    });

    [el.dept, el.sort, el.dir].forEach((node) => {
        node.addEventListener('change', () => load(el.month.value));
    });

    el.reset.addEventListener('click', (event) => {
        event.preventDefault();
        el.dept.value = '';
        load(el.month.value);
    });

    const navButton = (node, getMonth) => {
        node.addEventListener('click', (event) => {
            event.preventDefault();
            goToMonth(getMonth());
        });
    };
    navButton(el.prev, () => shiftMonth(state.month, -1));
    navButton(el.next, () => shiftMonth(state.month, 1));
    navButton(el.today, () => '');

    el.toggle.addEventListener('click', (event) => {
        event.preventDefault();
        toggleFilters(true);
    });

    // Ẩn / hiện chú thích
    const legendToggle = root.querySelector('[data-js="legend-toggle"]');
    if (legendToggle) {
        legendToggle.addEventListener('click', (event) => {
            event.preventDefault();
            setLegendHidden(!legendHidden());
        });
    }

    // Khôi phục lựa chọn đã lưu cho lần render đầu tiên (do PHP dựng)
    setLegendHidden(legendHidden());

    // Bảng lần đầu do PHP dựng, và bề rộng cột đổi theo cỡ cửa sổ (clamp/vw)
    // nên phải đo lại mỗi khi resize hoặc khi sidebar thu gọn.
    applyStickyOffsets();

    let resizeTimer = 0;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(applyStickyOffsets, 120);
    });

    const navToggle = document.querySelector('[data-js="nav-toggle"]');
    if (navToggle) {
        // Sidebar có transition 0.18s, đợi chạy xong rồi mới đo.
        navToggle.addEventListener('click', () => window.setTimeout(applyStickyOffsets, 220));
    }

    // Bấm vào bảng: chọn dòng, và nếu ô có dữ liệu thì mở chi tiết luôn
    el.result.addEventListener('click', (event) => {
        const tr = event.target.closest('.grid-table tbody tr');
        if (tr) {
            selectRow(rowsNow().indexOf(tr));
        }

        const cell = event.target.closest('.grid-cell.is-clickable');
        if (cell) {
            openModal(cell);
        }
    });

    // Bàn phím: Enter / Space trên ô đang focus cũng mở được
    el.result.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        const cell = event.target.closest('.grid-cell.is-clickable');
        if (cell) {
            event.preventDefault();
            openModal(cell);
        }
    });

    // Đóng hộp thoại: nút ✕, nút Đóng, hoặc bấm ra nền tối
    [pickDoc('modal-close'), pickDoc('modal-ok')].forEach((node) => {
        if (node) {
            node.addEventListener('click', (event) => {
                event.preventDefault();
                closeModal();
            });
        }
    });

    if (hasModal) {
        modal.box.addEventListener('click', (event) => {
            if (event.target === modal.box) {
                closeModal();
            }
        });
    }

    // Bấm tiêu đề cột để sắp xếp; bấm lại cùng cột thì đảo chiều
    el.result.addEventListener('click', (event) => {
        const head = event.target.closest('th[data-sort]');
        if (!head) {
            return;
        }
        const key = head.dataset.sort;
        el.dir.value = el.sort.value === key && el.dir.value === 'asc' ? 'desc' : 'asc';
        el.sort.value = key;
        load(el.month.value);
    });

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(location.search);
        el.dept.value = params.get('dept') || '';
        el.sort.value = params.get('sort') || 'ssn';
        el.dir.value = params.get('dir') || 'asc';
        el.q.value = params.get('q') || '';
        load(params.get('month') || '', false);
    });

    document.addEventListener('keydown', (event) => {
        // Hộp thoại đang mở: chỉ nhận Esc, không để phím tắt của lưới chạy nền.
        if (modalOpen()) {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal();
            }
            return;
        }

        if (isTyping(event.target)) {
            if (event.key === 'Escape') {
                event.target.blur();
            }
            return;
        }
        if (event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }

        switch (event.key) {
            case 'ArrowLeft':
                event.preventDefault();
                stepMonth(-1);
                break;

            case 'ArrowRight':
                event.preventDefault();
                stepMonth(1);
                break;

            case 'ArrowUp':
                event.preventDefault();
                moveRow(-1);
                break;

            case 'ArrowDown':
                event.preventDefault();
                moveRow(1);
                break;

            case 'PageUp':
                event.preventDefault();
                moveRow(-10);
                break;

            case 'PageDown':
                event.preventDefault();
                moveRow(10);
                break;

            case 'Home':
                event.preventDefault();
                selectRow(0);
                break;

            case 'End':
                event.preventDefault();
                selectRow(rowsNow().length - 1);
                break;

            case 'Escape':
                clearRow();
                break;

            case 't':
            case 'T':
                event.preventDefault();
                goToMonth('');
                break;

            case 'f':
            case 'F':
                event.preventDefault();
                toggleFilters(false);
                break;

            case 'c':
            case 'C':
                event.preventDefault();
                setLegendHidden(!legendHidden());
                break;

            case '/':
                event.preventDefault();
                el.q.focus();
                el.q.select();
                break;

            default:
                break;
        }
    });

    history.replaceState({ month: state.month }, '', location.href);
})();
