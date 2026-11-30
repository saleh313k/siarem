/* Service CRM — shared UI behaviour (vanilla JS, no inline scripts: CSP friendly) */
(function () {
    'use strict';

    const FA = '۰۱۲۳۴۵۶۷۸۹';
    const toFa = (s) => String(s).replace(/\d/g, (d) => FA[d]);
    const toEn = (s) => String(s).replace(/[۰-۹]/g, (d) => FA.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
    const csrf = () => (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    /* ---- toast helper (also used by pipeline.js) ---- */
    window.CRM = {
        toFa, toEn, csrf,
        toast(message, type) {
            const box = document.getElementById('toastContainer');
            if (!box || !window.bootstrap) return;
            const el = document.createElement('div');
            el.className = 'toast align-items-center border-0 text-bg-' + (type || 'success');
            el.setAttribute('role', 'alert');
            el.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white ms-2 m-auto" data-bs-dismiss="toast" aria-label="بستن"></button></div>';
            el.querySelector('.toast-body').textContent = message;
            box.appendChild(el);
            const t = new bootstrap.Toast(el, { delay: 4500 });
            el.addEventListener('hidden.bs.toast', () => el.remove());
            t.show();
        },
    };

    document.addEventListener('DOMContentLoaded', () => {
        /* auto-dismiss flash alerts */
        document.querySelectorAll('.alert.auto-dismiss').forEach((a) => {
            setTimeout(() => { try { bootstrap.Alert.getOrCreateInstance(a).close(); } catch (e) { /* noop */ } }, 7000);
        });

        /* show / hide password */
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.querySelector(btn.dataset.togglePassword);
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.firstElementChild.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
            });
        });

        /* confirmation modal for <form data-confirm="..."> */
        const modalEl = document.getElementById('confirmModal');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            let pendingForm = null;
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
                e.preventDefault();
                pendingForm = form;
                document.getElementById('confirmModalText').textContent = form.dataset.confirm;
                modal.show();
            });
            document.getElementById('confirmModalOk').addEventListener('click', () => {
                if (!pendingForm) return;
                pendingForm.dataset.confirmed = '1';
                modal.hide();
                HTMLFormElement.prototype.submit.call(pendingForm);
            });
        }

        /* thousands separators in money inputs (digits normalised to Latin; server also normalises) */
        document.querySelectorAll('[data-money]').forEach((input) => {
            const fmt = () => {
                const digits = toEn(input.value).replace(/[^\d]/g, '');
                input.value = digits ? Number(digits).toLocaleString('en-US') : '';
            };
            input.addEventListener('input', fmt);
            fmt();
        });

        /* final pipeline stage => ask for won / lost (lead form + lead page) */
        const stageSel = document.getElementById('pipeline_stage_id');
        if (stageSel && stageSel.dataset.finalIds !== undefined) {
            const finals = stageSel.dataset.finalIds.split(',').filter(Boolean);
            const outcomeBox = document.getElementById('outcomeBox');
            const nextBox = document.getElementById('nextFollowBox');
            const lossBox = document.getElementById('lossBox');
            const syncStage = () => {
                const isFinal = finals.includes(stageSel.value);
                if (outcomeBox) outcomeBox.hidden = !isFinal;
                if (nextBox) nextBox.hidden = isFinal;
            };
            const syncOutcome = () => {
                const lost = document.getElementById('outcome_lost');
                if (lossBox) lossBox.hidden = !(lost && lost.checked);
            };
            stageSel.addEventListener('change', syncStage);
            document.querySelectorAll('input[name="outcome"]').forEach((r) => r.addEventListener('change', syncOutcome));
            syncStage(); syncOutcome();
        }

        /* modals whose form action / values come from the clicked button (data-action, data-fill) */
        document.querySelectorAll('.modal').forEach((m) => {
            const form = m.querySelector('form[data-dynamic]');
            if (!form) return;
            m.addEventListener('show.bs.modal', (ev) => {
                const btn = ev.relatedTarget;
                if (!btn) return;
                if (btn.dataset.action) form.action = btn.dataset.action;
                if (btn.dataset.fill) {
                    let data = {};
                    try { data = JSON.parse(btn.dataset.fill); } catch (e) { /* ignore */ }
                    Object.keys(data).forEach((k) => {
                        const f = form.elements[k];
                        if (f) f.value = data[k] == null ? '' : data[k];
                    });
                }
            });
        });
    });
})();
