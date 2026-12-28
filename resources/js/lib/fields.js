// 선택 상자·날짜·월·시간 입력의 펼침 창 (고객 포털·관리자). 값은 원래 입력칸이 그대로 가지므로 폼 전송·검증·x-model 은 손대지 않아도 됨
import { cycle } from './focus';
import { markDirty } from './forms';

const DATES = 'input[type="date"], input[type="datetime-local"], input[type="time"], input[type="month"]';
const WEEK = ['일', '월', '화', '수', '목', '금', '토'];
const PREV = 'M10 3 5 8l5 5';
const NEXT = 'm6 3 5 5-5 5';

/** 지금 열린 창 { field, panel, close, key? } */
let opened = null;

const pad = (n) => String(n).padStart(2, '0');
const iso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const move = (date, days) => new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);

/** 터치 기기는 휴대폰 기본 입력기가 더 편해서 그대로 둠 */
const custom = (field) => HTMLElement.prototype.showPopover && !matchMedia('(pointer: coarse)').matches && !field.matches(':disabled, [readonly], [multiple]');

function el(tag, className, text, attributes = {}) {
    const node = document.createElement(tag);
    node.className = className;
    if (text !== undefined) node.textContent = text;
    if (tag === 'button') node.type = 'button';
    for (const [name, value] of Object.entries(attributes)) node.setAttribute(name, value);
    return node;
}

function arrowButton(path, label, run) {
    const button = el('button', 'fp-cal__move', undefined, { 'aria-label': label });
    button.innerHTML = `<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="${path}"/></svg>`;
    button.addEventListener('click', run);
    return button;
}

/** 값을 넣고 직접 입력한 것과 같은 이벤트를 보냄 */
function commit(field, value) {
    if (field.value === value) return;
    field.value = value;
    if (field.form?.hasAttribute('data-guard')) markDirty(field.form);
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
}

function place() {
    if (!opened) return;
    const { field, panel } = opened;
    const box = field.getBoundingClientRect();
    if (!field.isConnected || box.bottom < 0 || box.top > innerHeight) return opened.close();
    const below = innerHeight - box.bottom - 16;
    const up = below < panel.offsetHeight && box.top > below;
    panel.style.left = `${Math.max(8, Math.min(box.left, document.documentElement.clientWidth - panel.offsetWidth - 8))}px`;
    panel.style.top = `${Math.max(8, up ? box.top - panel.offsetHeight - 6 : Math.min(box.bottom + 6, innerHeight - panel.offsetHeight - 8))}px`;
}

function show(field, panel, extra = {}) {
    opened?.close();
    panel.popover = 'manual';
    document.body.append(panel);
    panel.showPopover();
    const close = (focus = false) => {
        opened = null;
        panel.remove();
        field.removeAttribute('aria-expanded');
        field.removeAttribute('aria-activedescendant');
        if (focus) field.focus({ preventScroll: true });
    };
    field.setAttribute('aria-expanded', 'true');
    // 창을 눌러도 바깥 누름으로 처리되어 뒤의 모달이 닫히지 않게 함
    for (const type of ['click', 'mousedown', 'pointerdown']) panel.addEventListener(type, (event) => event.stopPropagation());
    opened = { field, panel, close, ...extra };
    place();
}

function openSelect(select) {
    const panel = el('div', 'fp fp-list', undefined, { role: 'listbox', id: 'field-panel' });
    panel.style.minWidth = `${select.offsetWidth}px`;
    const options = [...select.options].filter((option) => !option.hidden);
    let active = Math.max(0, options.indexOf(select.selectedOptions[0]));
    let typed = '';
    let timer = 0;

    const rows = options.map((option, i) => {
        const row = el('div', 'fp-option', option.label.trim(), { role: 'option', id: `field-option-${i}`, 'aria-selected': option.selected });
        if (option.disabled) row.setAttribute('aria-disabled', 'true');
        row.addEventListener('mousemove', () => active !== i && focusRow(i, false));
        row.addEventListener('click', () => pick(i));
        return row;
    });
    const focusRow = (i, scroll = true) => {
        rows[active]?.classList.remove('is-active');
        active = i;
        rows[i]?.classList.add('is-active');
        select.setAttribute('aria-activedescendant', `field-option-${i}`);
        if (scroll) rows[i]?.scrollIntoView({ block: 'nearest' });
    };
    const pick = (i) => {
        if (!options[i] || options[i].disabled) return;
        opened.close(true);
        commit(select, options[i].value);
    };
    const step = (from, by) => {
        let i = from;
        while (options[i]?.disabled) i += by;
        if (options[i]) focusRow(i);
    };
    const key = (event) => {
        const last = options.length - 1;
        if (event.key === 'ArrowDown') step(Math.min(last, active + 1), 1);
        else if (event.key === 'ArrowUp') step(Math.max(0, active - 1), -1);
        else if (event.key === 'Home') step(0, 1);
        else if (event.key === 'End') step(last, -1);
        else if (event.key === 'Enter' || (event.key === ' ' && !typed)) pick(active);
        else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey) {
            clearTimeout(timer);
            timer = setTimeout(() => (typed = ''), 600);
            typed += event.key.toLowerCase();
            const found = options.findIndex((option) => !option.disabled && option.label.trim().toLowerCase().startsWith(typed));
            if (found >= 0) focusRow(found);
        } else return false;
        return true;
    };

    panel.append(...rows);
    panel.addEventListener('mousedown', (event) => event.preventDefault());
    select.focus({ preventScroll: true });
    show(select, panel, { key });
    focusRow(active);
}

function openMonth(input, byKeyboard) {
    const now = iso(new Date()).slice(0, 7);
    const blocked = (value) => Boolean((input.min && value < input.min) || (input.max && value > input.max));
    let [year, month] = (input.value || now).split('-').map(Number);
    const panel = el('div', 'fp fp-date', undefined, { role: 'dialog', id: 'field-panel', 'aria-label': '월 선택' });
    const body = el('div', 'fp-month');
    const pick = (value) => {
        opened.close(true);
        commit(input, value);
    };

    const draw = (focus = '') => {
        const arrow = (path, label, by, edge) => {
            const button = arrowButton(path, label, () => {
                year += by;
                draw(label);
            });
            button.disabled = blocked(`${year + by}-${edge}`);
            return button;
        };
        const head = el('div', 'fp-cal__head');
        head.append(arrow(PREV, '이전 해', -1, '12'), el('p', 'fp-cal__title', year, { 'aria-live': 'polite' }), arrow(NEXT, '다음 해', 1, '01'));
        const grid = el('div', 'fp-month__grid');
        for (let i = 1; i <= 12; i++) {
            const value = `${year}-${pad(i)}`;
            const button = el('button', 'fp-day', `${i}월`, { 'aria-label': `${year}년 ${i}월`, 'aria-pressed': value === input.value, tabindex: i === month ? 0 : -1 });
            button.classList.toggle('is-today', value === now);
            button.disabled = blocked(value);
            button.addEventListener('click', () => pick(value));
            grid.append(button);
        }
        grid.addEventListener('keydown', (event) => {
            const by = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -3, ArrowDown: 3, PageUp: -12, PageDown: 12 }[event.key];
            if (!by) return;
            event.preventDefault();
            const next = new Date(year, month - 1 + by, 1);
            if (blocked(iso(next).slice(0, 7))) return;
            [year, month] = [next.getFullYear(), next.getMonth() + 1];
            draw('grid');
        });
        body.replaceChildren(head, grid);
        // 해를 옮겨 고를 수 없는 달에 멈추면 Tab 으로 들어갈 칸이 없어지므로 고를 수 있는 첫 달로 옮김
        if (!grid.querySelector('[tabindex="0"]:enabled')) grid.querySelector('button:enabled')?.setAttribute('tabindex', 0);
        if (!focus) return;
        const target = focus === 'grid' ? null : head.querySelector(`[aria-label="${focus}"]:enabled`);
        (target ?? grid.querySelector('[tabindex="0"]:enabled'))?.focus();
    };

    const foot = el('div', 'fp-date__foot');
    const today = el('button', 'fp-text', '이번 달');
    today.disabled = blocked(now);
    today.addEventListener('click', () => pick(now));
    foot.append(today);
    panel.append(body, foot);
    draw();
    show(input, panel);
    if (byKeyboard) body.querySelector('.fp-day[tabindex="0"]:enabled')?.focus();
}

function openDate(input, byKeyboard) {
    // 월 입력을 지원하지 않는 브라우저는 input.type 이 text 라서 속성으로 구분
    if (input.getAttribute('type') === 'month') return openMonth(input, byKeyboard);
    const hasDay = input.type !== 'time';
    const hasTime = input.type !== 'date';
    const now = new Date();
    const [first, second] = input.value.split('T');
    let day = hasDay ? first : '';
    let time = ((hasDay ? second : first) ?? '').slice(0, 5);
    let cursor = day ? new Date(`${day}T00:00`) : now;
    const [min, max] = [input.min.slice(0, 10), input.max.slice(0, 10)];
    const panel = el('div', 'fp fp-date', undefined, { role: 'dialog', id: 'field-panel', 'aria-label': hasDay ? '날짜 선택' : '시간 선택' });
    const body = el('div', 'fp-date__body');

    const write = () => {
        if (hasTime && !time) time = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
        if (hasDay && !day) day = iso(cursor);
        commit(input, [hasDay && day, hasTime && time].filter(Boolean).join('T'));
    };

    const calendar = el('div', 'fp-cal');
    const drawCalendar = (focus = false) => {
        const [year, month] = [cursor.getFullYear(), cursor.getMonth()];
        const head = el('div', 'fp-cal__head');
        const arrow = (path, label, by) => arrowButton(path, label, () => {
            cursor = new Date(year, month + by, 1);
            drawCalendar();
            calendar.querySelector(`[aria-label="${label}"]`).focus();
        });
        head.append(arrow(PREV, '이전 달', -1), el('p', 'fp-cal__title', `${year}.${pad(month + 1)}`, { 'aria-live': 'polite' }), arrow(NEXT, '다음 달', 1));

        const grid = el('div', 'fp-cal__grid');
        grid.append(...WEEK.map((name) => el('span', 'fp-cal__week', name)));
        const start = move(new Date(year, month, 1), -new Date(year, month, 1).getDay());
        for (let i = 0; i < 42; i++) {
            const date = move(start, i);
            const value = iso(date);
            const button = el('button', 'fp-day', date.getDate(), { 'aria-label': `${date.getFullYear()}년 ${date.getMonth() + 1}월 ${date.getDate()}일`, 'aria-pressed': value === day, tabindex: value === iso(cursor) ? 0 : -1 });
            button.classList.toggle('is-other', date.getMonth() !== month);
            button.classList.toggle('is-today', value === iso(now));
            button.disabled = Boolean((min && value < min) || (max && value > max));
            button.addEventListener('click', () => {
                day = value;
                cursor = date;
                write();
                if (hasTime) {
                    drawCalendar(true);
                    drawTime();
                } else opened.close(true);
            });
            grid.append(button);
        }
        grid.addEventListener('keydown', (event) => {
            const days = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
            const months = { PageUp: -1, PageDown: 1 }[event.key];
            if (!days && !months) return;
            event.preventDefault();
            // 31일에서 다음 달로 갈 때 한 달을 건너뛰지 않도록 그 달의 마지막 날에 맞춤
            cursor = days ? move(cursor, days) : new Date(year, month + months, Math.min(cursor.getDate(), new Date(year, month + months + 1, 0).getDate()));
            drawCalendar(true);
        });
        calendar.replaceChildren(head, grid);
        if (focus) grid.querySelector('[tabindex="0"]').focus();
    };

    const clock = el('div', 'fp-time');
    const drawTime = (focus = '') => {
        const [hour, minute] = time.split(':');
        const minutes = Array.from({ length: 12 }, (_, i) => pad(i * 5));
        if (minute && !minutes.includes(minute)) minutes.push(minute);
        const column = (label, values, current, pick) => {
            const list = el('div', 'fp-time__list', undefined, { role: 'group', 'aria-label': label });
            const focusable = values.includes(current) ? current : values[0];
            list.append(...values.map((value) => {
                const button = el('button', 'fp-time__item', value, { 'aria-label': `${value}${label}`, 'aria-pressed': value === current, tabindex: value === focusable ? 0 : -1 });
                button.addEventListener('click', () => {
                    pick(value);
                    write();
                    drawTime(label);
                    if (hasDay) drawCalendar();
                });
                return button;
            }));
            list.addEventListener('keydown', (event) => {
                const next = { ArrowUp: event.target.previousElementSibling, ArrowDown: event.target.nextElementSibling }[event.key];
                if (!next) return;
                event.preventDefault();
                next.focus();
            });
            const box = el('div', 'fp-time__col');
            box.append(el('span', 'fp-cal__week', label), list);
            return box;
        };
        const scrolls = [...clock.querySelectorAll('.fp-time__list')].map((list) => list.scrollTop);
        clock.replaceChildren(
            column('시', Array.from({ length: 24 }, (_, i) => pad(i)), hour, (value) => (time = `${value}:${minute ?? '00'}`)),
            column('분', minutes.sort(), minute, (value) => (time = `${hour || pad(now.getHours())}:${value}`)),
        );
        clock.querySelectorAll('.fp-time__list').forEach((list, i) => {
            const current = list.querySelector('[aria-pressed="true"]');
            list.scrollTop = scrolls[i] ?? (current ? current.offsetTop - list.offsetTop - 72 : 0);
            if (focus === list.getAttribute('aria-label')) current?.focus({ preventScroll: true });
        });
    };

    const foot = el('div', 'fp-date__foot');
    const action = (text, className, run) => {
        const button = el('button', className, text);
        button.addEventListener('click', run);
        foot.append(button);
        return button;
    };
    if (!input.required) {
        action('지우기', 'fp-text', () => {
            opened.close(true);
            commit(input, '');
        });
    }
    const today = action(hasTime ? '지금' : '오늘', 'fp-text', () => {
        day = iso(now);
        time = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
        write();
        opened.close(true);
    });
    today.disabled = hasDay && Boolean((min && iso(now) < min) || (max && iso(now) > max));
    if (hasTime) action('완료', 'fp-done', () => opened.close(true));

    if (hasDay) body.append(calendar);
    if (hasTime) body.append(clock);
    panel.append(body, foot);
    if (hasDay) drawCalendar();
    show(input, panel);
    if (hasTime) drawTime();
    place();
    if (byKeyboard) panel.querySelector('.fp-day[tabindex="0"], .fp-time__item[tabindex="0"]').focus();
}

/** 진입점에서 한 번 호출. 나중에 그려지는 입력칸에도 적용되도록 문서에서 이벤트를 받음 */
export function startFields() {
    document.addEventListener('mousedown', (event) => {
        const select = event.target.closest?.('select');
        const same = opened && opened.field === event.target.closest?.('select, input');
        if (opened && !same && !opened.panel.contains(event.target)) opened.close();
        if (!select || event.button !== 0 || select.size > 1 || !custom(select)) return;
        event.preventDefault();
        same ? opened.close() : openSelect(select);
    }, true);

    document.addEventListener('click', (event) => {
        const input = event.target.closest?.(DATES);
        if (!input || !custom(input)) return;
        event.preventDefault();
        if (opened?.field !== input) openDate(input, false);
    }, true);

    document.addEventListener('keydown', (event) => {
        const field = event.target;
        const inside = opened && (field === opened.field || opened.panel.contains(field));
        if (inside && event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            return opened.close(true);
        }
        // 날짜·월 창: Tab 으로 입력칸에서 창 안으로 들어가고 그 안에서 돌다가 Esc 로 나옴
        if (inside && !opened.key && event.key === 'Tab') {
            if (field !== opened.field) return cycle(opened.panel, event);
            if (event.shiftKey) return opened.close();
            event.preventDefault();
            return opened.panel.querySelector('.fp-day[tabindex="0"]:enabled, .fp-time__item[tabindex="0"], button:enabled')?.focus();
        }
        if (opened?.key && field === opened.field) {
            if (event.key === 'Tab') return opened.close();
            if (opened.key(event)) {
                event.preventDefault();
                event.stopPropagation();
            }
            return;
        }
        if (!field.matches?.(`select, ${DATES}`) || !custom(field) || (field.matches('select') && field.size > 1)) return;
        const drop = event.key === 'F4' || (event.altKey && event.key === 'ArrowDown');
        if (field.matches('select') ? drop || event.key === ' ' || event.key === 'Enter' : drop || event.key === ' ') {
            event.preventDefault();
            field.matches('select') ? openSelect(field) : openDate(field, true);
        } else if (field.matches('input[type="month"]') && event.key !== 'Tab' && !event.ctrlKey && !event.metaKey) {
            // 직접 타이핑하면 '0002년' 같은 중간 값으로 화면이 넘어가므로 창에서만 고르게 함
            event.preventDefault();
            if (event.key === 'Enter' || event.key === 'ArrowDown') openDate(field, true);
        }
    }, true);

    document.addEventListener('focusin', (event) => {
        if (opened && event.target !== opened.field && !opened.panel.contains(event.target)) opened.close();
    });
    // 날짜를 직접 타이핑하면 창은 옛 날짜를 보여 주므로 닫음
    document.addEventListener('input', (event) => event.isTrusted && opened?.field === event.target && opened.close());
    window.addEventListener('scroll', (event) => !opened?.panel.contains(event.target) && place(), { capture: true, passive: true });
    window.addEventListener('resize', place);
    window.addEventListener('pagehide', () => opened?.close());
}
