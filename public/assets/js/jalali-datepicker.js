/* Lightweight Jalali (Persian) date / date-time picker — vanilla JS, no dependencies.
   Inputs: <input data-jdate> (YYYY/MM/DD)  |  <input data-jdatetime> (YYYY/MM/DD HH:MM)
   Conversion = port of the "jalaali-js" algorithm (same one used by the PHP JalaliDateService).
   The server re-validates and converts everything to Gregorian before storing. */
(function () {
    'use strict';

    const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
    const div = (a, b) => Math.trunc(a / b);
    const mod = (a, b) => a - Math.trunc(a / b) * b;

    function jalCal(jy) {
        const bl = BREAKS.length; const gy = jy + 621;
        let leapJ = -14, jp = BREAKS[0], jump = 0, jm;
        for (let i = 1; i < bl; i++) {
            jm = BREAKS[i]; jump = jm - jp;
            if (jy < jm) break;
            leapJ += div(jump, 33) * 8 + div(mod(jump, 33), 4); jp = jm;
        }
        let n = jy - jp;
        leapJ += div(n, 33) * 8 + div(mod(n, 33) + 3, 4);
        if (mod(jump, 33) === 4 && jump - n === 4) leapJ++;
        const leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
        const march = 20 + leapJ - leapG;
        if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;
        let leap = mod(mod(n + 1, 33) - 1, 4); if (leap === -1) leap = 4;
        return { leap, gy, march };
    }
    const g2d = (gy, gm, gd) => div((gy + div(gm - 8, 6) + 100100) * 1461, 4) + div(153 * mod(gm + 9, 12) + 2, 5) + gd - 34840408
        - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;
    function d2g(jdn) {
        let j = 4 * jdn + 139361631; j += div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        const i = div(mod(j, 1461), 4) * 5 + 308;
        const gd = div(mod(i, 153), 5) + 1, gm = mod(div(i, 153), 12) + 1, gy = div(j, 1461) - 100100 + div(8 - gm, 6);
        return [gy, gm, gd];
    }
    function j2d(jy, jm, jd) { const r = jalCal(jy); return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1; }
    function d2j(jdn) {
        const gy = d2g(jdn)[0]; let jy = gy - 621; const r = jalCal(jy); const jdn1f = g2d(gy, 3, r.march);
        let k = jdn - jdn1f;
        if (k >= 0) { if (k <= 185) return [jy, 1 + div(k, 31), mod(k, 31) + 1]; k -= 186; } else { jy--; k += 179; if (r.leap === 1) k++; }
        return [jy, 7 + div(k, 30), mod(k, 30) + 1];
    }
    const monthLen = (y, m) => (m <= 6 ? 31 : m <= 11 ? 30 : (jalCal(y).leap === 0 ? 30 : 29));

    const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    const WD = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
    const FA = '۰۱۲۳۴۵۶۷۸۹';
    const fa = (s) => String(s).replace(/\d/g, (d) => FA[d]);
    const en = (s) => String(s).replace(/[۰-۹]/g, (d) => FA.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
    const pad = (n) => String(n).padStart(2, '0');

    function todayJ() { const d = new Date(); return d2j(g2d(d.getFullYear(), d.getMonth() + 1, d.getDate())); }
    function parse(v) {
        const m = en(v || '').trim().match(/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})(?:\s+(\d{1,2}):(\d{2}))?/);
        if (!m) return null;
        const y = +m[1], mo = +m[2], d = +m[3];
        if (mo < 1 || mo > 12 || d < 1 || d > monthLen(y, mo)) return null;
        return { y, m: mo, d, h: m[4] != null ? +m[4] : null, i: m[5] != null ? +m[5] : null };
    }

    let pop = null, input = null, withTime = false, view = { y: 0, m: 0 }, sel = null, tm = { h: 9, i: 0 };

    function commit(close) {
        if (!input) return;
        if (!sel) { input.value = ''; } else {
            input.value = fa(sel.y + '/' + pad(sel.m) + '/' + pad(sel.d) + (withTime ? ' ' + pad(tm.h) + ':' + pad(tm.i) : ''));
        }
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        if (close) closePop();
    }

    function render() {
        const [ty, tmn, td] = todayJ();
        const [gy, gm, gd] = d2g(j2d(view.y, view.m, 1));
        const first = (new Date(gy, gm - 1, gd).getDay() + 1) % 7; // Saturday = 0
        let html = '<div class="jdp-head">'
            + '<button type="button" class="jdp-nav" data-act="prev" aria-label="ماه قبل"><i class="bi bi-chevron-right"></i></button>'
            + '<select data-act="month" aria-label="ماه">' + MONTHS.map((n, i) => '<option value="' + (i + 1) + '"' + (i + 1 === view.m ? ' selected' : '') + '>' + n + '</option>').join('') + '</select>'
            + '<input class="jdp-year form-control form-control-sm" data-act="year" type="number" min="1" max="2999" value="' + view.y + '" aria-label="سال">'
            + '<button type="button" class="jdp-nav" data-act="next" aria-label="ماه بعد"><i class="bi bi-chevron-left"></i></button></div>';
        html += '<div class="jdp-grid">' + WD.map((w) => '<div class="jdp-wd">' + w + '</div>').join('');
        for (let i = 0; i < first; i++) html += '<span></span>';
        const len = monthLen(view.y, view.m);
        for (let d = 1; d <= len; d++) {
            const wd = (first + d - 1) % 7;
            const cls = 'jdp-day' + (wd === 6 ? ' fri' : '') + (view.y === ty && view.m === tmn && d === td ? ' today' : '')
                + (sel && sel.y === view.y && sel.m === view.m && sel.d === d ? ' sel' : '');
            html += '<button type="button" class="' + cls + '" data-day="' + d + '">' + fa(d) + '</button>';
        }
        html += '</div>';
        if (withTime) {
            html += '<div class="jdp-time"><span>ساعت</span><input type="number" min="0" max="23" data-act="hour" value="' + pad(tm.h) + '">'
                + '<span>:</span><input type="number" min="0" max="59" data-act="min" value="' + pad(tm.i) + '"></div>';
        }
        html += '<div class="jdp-foot"><button type="button" data-act="today">امروز</button><button type="button" data-act="clear">پاک کردن</button>'
            + (withTime ? '<button type="button" data-act="ok">تأیید</button>' : '') + '</div>';
        pop.innerHTML = html;
    }

    function place() {
        const r = input.getBoundingClientRect(); const w = pop.offsetWidth || 292;
        let left = window.scrollX + r.right - w;
        left = Math.max(window.scrollX + 8, Math.min(left, window.scrollX + document.documentElement.clientWidth - w - 8));
        let top = window.scrollY + r.bottom + 4;
        pop.style.left = left + 'px'; pop.style.top = top + 'px';
        const bottom = top + pop.offsetHeight - window.scrollY;
        if (bottom > window.innerHeight && r.top > pop.offsetHeight + 10) pop.style.top = (window.scrollY + r.top - pop.offsetHeight - 4) + 'px';
    }

    function openFor(el) {
        if (input === el && pop) return;
        closePop();
        input = el; withTime = el.hasAttribute('data-jdatetime');
        const p = parse(el.value); const t = todayJ();
        sel = p ? { y: p.y, m: p.m, d: p.d } : null;
        tm = { h: p && p.h != null ? p.h : 9, i: p && p.i != null ? p.i : 0 };
        view = { y: p ? p.y : t[0], m: p ? p.m : t[1] };
        pop = document.createElement('div'); pop.className = 'jdp'; pop.setAttribute('dir', 'rtl');
        document.body.appendChild(pop); render(); place();

        pop.addEventListener('mousedown', (e) => { if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'SELECT') e.preventDefault(); });
        pop.addEventListener('click', (e) => {
            const dayBtn = e.target.closest('[data-day]');
            if (dayBtn) {
                sel = { y: view.y, m: view.m, d: +dayBtn.dataset.day };
                commit(!withTime); if (withTime) render();
                return;
            }
            const act = e.target.closest('[data-act]'); if (!act) return;
            switch (act.dataset.act) {
                case 'prev': view.m--; if (view.m < 1) { view.m = 12; view.y--; } render(); break;
                case 'next': view.m++; if (view.m > 12) { view.m = 1; view.y++; } render(); break;
                case 'today': { const t2 = todayJ(); sel = { y: t2[0], m: t2[1], d: t2[2] }; view = { y: t2[0], m: t2[1] }; commit(!withTime); if (withTime) render(); break; }
                case 'clear': sel = null; commit(true); break;
                case 'ok': if (!sel) { const t3 = todayJ(); sel = { y: t3[0], m: t3[1], d: t3[2] }; } commit(true); break;
            }
        });
        pop.addEventListener('change', (e) => {
            const a = e.target.dataset.act;
            if (a === 'month') { view.m = +e.target.value; render(); }
            else if (a === 'year') { const y = parseInt(e.target.value, 10); if (y >= 1 && y <= 2999) { view.y = y; render(); } }
            else if (a === 'hour') { tm.h = Math.min(23, Math.max(0, parseInt(e.target.value, 10) || 0)); if (sel) commit(false); render(); }
            else if (a === 'min') { tm.i = Math.min(59, Math.max(0, parseInt(e.target.value, 10) || 0)); if (sel) commit(false); render(); }
        });
    }

    function closePop() { if (pop) { pop.remove(); pop = null; } input = null; }

    document.addEventListener('mousedown', (e) => { if (pop && !pop.contains(e.target) && e.target !== input) closePop(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' || e.key === 'Tab') closePop(); });
    window.addEventListener('resize', () => { if (pop) place(); });

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-jdate],[data-jdatetime]').forEach((el) => {
            el.setAttribute('autocomplete', 'off');
            el.addEventListener('focus', () => openFor(el));
            el.addEventListener('click', () => openFor(el));
        });
    });
})();
