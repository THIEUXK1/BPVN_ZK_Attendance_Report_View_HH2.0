/**
 * Trang thong ke: doi ky va loc bo phan bang fetch, khong tai lai trang.
 * Server van tra HTML day du khi mo thang URL, nen F5 / Back / chia se link deu dung.
 */
const dash = document.querySelector('[data-js="dash"]');

if (dash) {
    const API = dash.dataset.endpoint;
    const PAGE = dash.dataset.page;

    const el = {
        monthLabel: dash.querySelector('[data-js="month-label"]'),
        month: dash.querySelector('[data-js="month"]'),
        prev: dash.querySelector('[data-js="prev-month"]'),
        next: dash.querySelector('[data-js="next-month"]'),
        dept: dash.querySelector('[data-js="dept"]'),
        gridLink: dash.querySelector('[data-js="grid-link"]'),
        error: dash.querySelector('[data-js="error"]'),
        loading: dash.querySelector('[data-js="loading"]'),
        empty: dash.querySelector('[data-js="empty"]'),
        kpis: dash.querySelector('[data-js="kpis"]'),
        chart: dash.querySelector('[data-js="chart"]'),
        chartMax: dash.querySelector('[data-js="chart-max"]'),
        shifts: dash.querySelector('[data-js="shifts"]'),
        depts: dash.querySelector('[data-js="depts"]'),
        topPeople: dash.querySelector('[data-js="top-people"]'),
        partial: dash.querySelector('[data-js="partial"]'),
        partialTotal: dash.querySelector('[data-js="partial-total"]'),
    };

    let inFlight = null;

    const show = (node, on) => node.classList.toggle('is-hidden', !on);

    const setLoading = (on) => {
        show(el.loading, on);
        dash.style.opacity = on ? '.6' : '1';
    };

    /** Tao the con — dung textContent nen du lieu tu server luon duoc escape. */
    const make = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    };

    const cell = (text, className) => {
        const td = make('td', className);
        td.textContent = text;
        return td;
    };

    const emptyRow = (colspan, text) => {
        const tr = document.createElement('tr');
        const td = make('td', 'is-empty', text);
        td.colSpan = colspan;
        tr.append(td);
        return tr;
    };

    const renderKpis = (kpis) => {
        el.kpis.replaceChildren(...kpis.map((kpi) => {
            const box = make('div', `kpi is-${kpi.key}`);
            box.title = kpi.hint;
            box.append(
                make('span', 'kpi-label', kpi.label),
                make('strong', 'kpi-value', kpi.value),
                make('span', 'kpi-hint', kpi.hint),
            );
            return box;
        }));
    };

    const renderChart = (chart) => {
        el.chartMax.textContent = String(chart.max);

        el.chart.replaceChildren(...chart.bars.map((bar) => {
            const col = make('button', 'chart-col');
            col.type = 'button';
            col.dataset.date = bar.date;
            col.classList.toggle('is-weekend', bar.isWeekend);
            col.classList.toggle('is-today', bar.isToday);
            col.title = `${bar.title} — bấm để xem danh sách`;

            const value = make('span', 'chart-value', bar.people > 0 ? String(bar.people) : '');
            const fill = make('span', 'chart-bar');
            fill.style.height = `${bar.heightPct}%`;

            col.append(value, fill, make('span', 'chart-day', String(bar.day)));
            return col;
        }));
    };

    const renderShifts = (shifts) => {
        el.shifts.replaceChildren(...shifts.map((shift) => {
            const row = make('li', 'bar-row');

            const label = make('span', 'bar-label');
            const dot = make('i', 'bar-dot');
            dot.style.background = shift.css;
            label.append(dot, document.createTextNode(shift.label));

            const track = make('span', 'bar-track');
            const fill = make('span', 'bar-fill');
            fill.style.width = `${shift.pct}%`;
            fill.style.background = shift.css;
            track.append(fill);

            row.append(label, track, make('span', 'bar-num', `${shift.count.toLocaleString('vi-VN')} · ${shift.pct}%`));
            return row;
        }));
    };

    const renderDepts = (depts) => {
        el.depts.replaceChildren(...depts.map((dept) => {
            const row = make('li', 'bar-row');

            const label = make('span', 'bar-label', dept.name);
            label.title = dept.name;

            const track = make('span', 'bar-track');
            const fill = make('span', 'bar-fill is-brand');
            fill.style.width = `${dept.pct}%`;
            track.append(fill);

            row.append(label, track, make('span', 'bar-num', `${dept.hoursLabel} · ${dept.people} người`));
            return row;
        }));
    };

    const renderTopPeople = (people) => {
        if (people.length === 0) {
            el.topPeople.replaceChildren(emptyRow(5, 'Không có dữ liệu'));
            return;
        }

        el.topPeople.replaceChildren(...people.map((person) => {
            const tr = document.createElement('tr');
            const name = cell(person.name);
            name.title = person.dept;

            tr.append(
                cell(person.ssn, 'is-mono'),
                name,
                cell(String(person.daysPresent), 'is-num'),
                cell(person.hoursLabel, 'is-num'),
                cell(String(person.daysOt), 'is-num'),
            );
            return tr;
        }));
    };

    const renderPartial = (partial) => {
        el.partialTotal.textContent = String(partial.total);

        if (partial.rows.length === 0) {
            el.partial.replaceChildren(emptyRow(4, 'Không có ngày nào thiếu lượt quẹt'));
            return;
        }

        el.partial.replaceChildren(...partial.rows.map((person) => {
            const tr = document.createElement('tr');
            const name = cell(person.name);
            name.title = person.dept;

            tr.append(
                cell(person.ssn, 'is-mono'),
                name,
                cell(String(person.daysPartial), 'is-num is-warn-text'),
                cell(String(person.daysPresent), 'is-num'),
            );
            return tr;
        }));
    };

    const renderDeptOptions = (options, selected) => {
        const current = el.dept.value;
        if (options.join('|') === [...el.dept.options].slice(1).map((o) => o.value).join('|')) {
            el.dept.value = selected;
            return;
        }

        el.dept.replaceChildren(
            new Option('Tất cả bộ phận', ''),
            ...options.map((name) => new Option(name, name)),
        );
        el.dept.value = options.includes(selected) ? selected : (options.includes(current) ? current : '');
    };

    const render = (data) => {
        el.monthLabel.textContent = data.monthLabel;
        el.month.value = data.month;
        el.gridLink.href = `${el.gridLink.href.split('?')[0]}?month=${encodeURIComponent(data.month)}`;

        renderDeptOptions(data.deptOptions, data.filters.dept);
        renderKpis(data.kpis);
        renderChart(data.chart);
        renderShifts(data.shifts);
        renderDepts(data.depts);
        renderTopPeople(data.topPeople);
        renderPartial(data.partial);

        el.error.textContent = data.error ?? '';
        show(el.error, Boolean(data.error));
        show(el.empty, !data.hasData && !data.error);

        document.title = `Thống kê ${data.monthLabel} · HoaiHoaiHR`;
    };

    const buildQuery = (month, dept) => {
        const params = new URLSearchParams({ month });
        if (dept) {
            params.set('dept', dept);
        }
        return params.toString();
    };

    const load = async (month, dept, push = true) => {
        if (inFlight) {
            inFlight.abort();
        }
        inFlight = new AbortController();
        setLoading(true);

        const query = buildQuery(month, dept);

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
                history.pushState({ month: data.month, dept: data.filters.dept }, '', `${PAGE}?${query}`);
            }
        } catch (err) {
            if (err.name === 'AbortError') {
                return;
            }
            el.error.textContent = `Không tải được số liệu: ${err.message}`;
            show(el.error, true);
        } finally {
            setLoading(false);
        }
    };

    const shiftMonth = (step) => {
        const [year, month] = el.month.value.split('-').map(Number);
        const next = new Date(year, month - 1 + step, 1);
        return `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}`;
    };

    el.prev.addEventListener('click', (event) => {
        event.preventDefault();
        load(shiftMonth(-1), el.dept.value);
    });

    el.next.addEventListener('click', (event) => {
        event.preventDefault();
        load(shiftMonth(1), el.dept.value);
    });

    el.month.addEventListener('change', () => {
        if (el.month.value) {
            load(el.month.value, el.dept.value);
        }
    });

    el.dept.addEventListener('change', () => load(el.month.value, el.dept.value));

    /* ---------- Hop thoai: danh sach nguoi di lam cua mot ngay ---------- */

    const modal = {
        box: document.querySelector('[data-js="modal"]'),
        title: document.querySelector('[data-js="modal-title"]'),
        sub: document.querySelector('[data-js="modal-sub"]'),
        body: document.querySelector('[data-js="modal-body"]'),
        link: document.querySelector('[data-js="modal-daily"]'),
        close: document.querySelector('[data-js="modal-close"]'),
        ok: document.querySelector('[data-js="modal-ok"]'),
    };

    const DAY_API = dash.dataset.dayEndpoint;
    const DAILY_PAGE = dash.dataset.dailyPage;

    let dayRequest = null;
    let lastFocused = null;

    const modalOpen = () => modal.box !== null && !modal.box.hidden;

    const closeModal = () => {
        if (!modal.box) {
            return;
        }
        if (dayRequest) {
            dayRequest.abort();
            dayRequest = null;
        }
        modal.box.hidden = true;
        lastFocused?.focus();
    };

    const modalNote = (kind, text) => make('div', `note is-${kind}`, text);

    /** Bang chi tiet: moi dong mot nguoi. */
    const dayTable = (rows) => {
        const table = make('table', 'table-c');

        const thead = document.createElement('thead');
        const headRow = document.createElement('tr');
        [
            ['SSN', ''],
            ['Họ tên', ''],
            ['Bộ phận', ''],
            ['Vào', 'is-num'],
            ['Ra', 'is-num'],
            ['Lượt', 'is-num'],
            ['Có mặt', 'is-num'],
        ].forEach(([text, className]) => {
            const th = make('th', className, text);
            headRow.append(th);
        });
        thead.append(headRow);

        const tbody = document.createElement('tbody');
        rows.forEach((person) => {
            const tr = document.createElement('tr');
            tr.title = person.title;

            const sym = make('span', `grid-key is-${person.state}`, person.sym);
            const name = make('td');
            name.append(document.createTextNode(person.name), document.createTextNode(' '), sym);

            tr.append(
                cell(person.ssn, 'is-mono'),
                name,
                cell(person.dept),
                cell(person.first, 'is-num'),
                cell(person.punches > 1 ? person.last : '—', 'is-num'),
                cell(String(person.punches), 'is-num'),
                cell(person.hoursLabel, 'is-num'),
            );
            tbody.append(tr);
        });

        table.append(thead, tbody);

        const wrap = make('div', 'table-wrap');
        wrap.append(table);
        return wrap;
    };

    /** Chu thich ky hieu, dung lai giao dien cua trang Bang cong. */
    const dayLegend = (legend) => {
        const box = make('div', 'grid-legend');
        box.append(make('span', 'grid-legend-title', 'Chú thích:'));

        legend.forEach((item) => {
            const row = make('span', 'grid-legend-item');
            row.append(
                make('b', `grid-key is-${item.state}`, item.sym),
                document.createTextNode(item.text),
            );
            box.append(row);
        });

        box.append(
            make('span', 'grid-legend-item',
                'Cột "Có mặt" tính từ lượt quẹt đầu đến lượt cuối trong ngày, không trừ giờ nghỉ.'),
        );

        return box;
    };

    const openDay = async (date) => {
        if (!modal.box) {
            return;
        }

        lastFocused = document.activeElement;
        modal.title.textContent = 'Người đi làm';
        modal.sub.textContent = 'Đang tải…';
        modal.body.replaceChildren();
        modal.link.href = `${DAILY_PAGE}?date=${encodeURIComponent(date)}`;
        modal.box.hidden = false;
        modal.close.focus();

        if (dayRequest) {
            dayRequest.abort();
        }
        dayRequest = new AbortController();

        const params = new URLSearchParams({ date });
        if (el.dept.value) {
            params.set('dept', el.dept.value);
        }

        try {
            const response = await fetch(`${DAY_API}?${params}`, {
                signal: dayRequest.signal,
                headers: { Accept: 'application/json' },
            });

            if (window.handleUnauthorized?.(response)) {
                return;
            }
            if (!response.ok) {
                throw new Error(`Máy chủ trả về mã ${response.status}`);
            }

            const data = await response.json();
            modal.title.textContent = data.dateLabel;

            if (data.error) {
                modal.sub.textContent = '';
                modal.body.replaceChildren(modalNote('error', data.error));
                return;
            }

            if (data.rows.length === 0) {
                modal.sub.textContent = data.dept ? `Bộ phận ${data.dept}` : '';
                modal.body.replaceChildren(modalNote('warn', 'Không có ai chấm công trong ngày này.'));
                return;
            }

            const parts = [`${data.total} người`, `${data.punches} lượt quẹt`];
            if (data.ot > 0) {
                parts.push(`${data.ot} có tăng ca`);
            }
            if (data.partial > 0) {
                parts.push(`${data.partial} chỉ 1 lượt`);
            }
            if (data.dept) {
                parts.push(`bộ phận ${data.dept}`);
            }

            modal.sub.textContent = parts.join(' · ');
            modal.body.replaceChildren(dayLegend(data.legend), dayTable(data.rows));
        } catch (err) {
            if (err.name === 'AbortError') {
                return;
            }
            modal.sub.textContent = '';
            modal.body.replaceChildren(modalNote('error', `Không tải được danh sách: ${err.message}`));
        } finally {
            dayRequest = null;
        }
    };

    // Uy quyen su kien: bieu do duoc dung lai sau moi lan doi ky
    el.chart.addEventListener('click', (event) => {
        const col = event.target.closest('.chart-col');
        if (col?.dataset.date) {
            event.preventDefault();
            openDay(col.dataset.date);
        }
    });

    if (modal.box) {
        [modal.close, modal.ok].forEach((node) => node?.addEventListener('click', (event) => {
            event.preventDefault();
            closeModal();
        }));

        // Bam ra nen mo cung dong lai
        modal.box.addEventListener('click', (event) => {
            if (event.target === modal.box) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modalOpen()) {
                event.preventDefault();
                closeModal();
            }
        });
    }

    /* ---------- Phim mui ten trai/phai: chuyen ky ---------- */

    /** Bo qua khi dang go trong o nhap lieu — de arrow van lam dung viec cua no. */
    const isTyping = (node) =>
        node instanceof HTMLElement
        && (node.isContentEditable || ['INPUT', 'SELECT', 'TEXTAREA'].includes(node.tagName));

    document.addEventListener('keydown', (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        if (modalOpen() || isTyping(event.target)) {
            return;
        }

        const step = event.key === 'ArrowLeft' ? -1 : (event.key === 'ArrowRight' ? 1 : 0);
        if (step === 0) {
            return;
        }

        event.preventDefault();

        // Nhay nut tuong ung de nguoi dung thay phim vua an an vao dau
        const button = step < 0 ? el.prev : el.next;
        button.classList.add('is-active');
        setTimeout(() => button.classList.remove('is-active'), 150);

        load(shiftMonth(step), el.dept.value);
    });

    // Nut Back / Forward: nap lai dung ky da xem, van khong tai lai trang
    window.addEventListener('popstate', (event) => {
        const state = event.state ?? {};
        const params = new URLSearchParams(location.search);
        load(state.month ?? params.get('month') ?? el.month.value,
             state.dept ?? params.get('dept') ?? '', false);
    });
}
