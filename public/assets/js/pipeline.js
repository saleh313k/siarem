/* Sales pipeline: drag & drop + "move to" menu. Every move is validated and saved on the server. */
(function () {
    'use strict';
    const board = document.getElementById('pipelineBoard');
    if (!board) return;
    const canMove = board.dataset.canMove === '1';
    const url = board.dataset.moveUrl;
    const { toEn, toFa, csrf, toast } = window.CRM;

    const modalEl = document.getElementById('outcomeModal');
    const modal = new bootstrap.Modal(modalEl);
    const lossBox = document.getElementById('plLossBox');
    let dragging = null; let pending = null;

    const zones = () => Array.from(board.querySelectorAll('.pipeline-dropzone'));
    const zoneOf = (stageId) => board.querySelector('.pipeline-dropzone[data-stage-id="' + stageId + '"]');

    function refreshZone(z) {
        const n = z.querySelectorAll('.pipeline-card').length;
        let empty = z.querySelector('.pipeline-empty');
        if (n === 0 && !empty) { empty = document.createElement('div'); empty.className = 'pipeline-empty text-muted small text-center'; empty.textContent = 'سرنخی وجود ندارد'; z.appendChild(empty); }
        if (n > 0 && empty) empty.remove();
    }
    function bump(z, delta) {
        const badge = z.closest('.pipeline-col').querySelector('[data-count]');
        const cur = parseInt(toEn(badge.textContent).replace(/[^\d]/g, ''), 10) || 0;
        badge.textContent = toFa(Math.max(0, cur + delta));
    }

    async function perform(card, zone, extra) {
        const fromZone = card.closest('.pipeline-dropzone');
        let res; let data;
        try {
            res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf() },
                body: JSON.stringify(Object.assign({ lead_id: card.dataset.leadId, stage_id: zone.dataset.stageId }, extra || {})),
            });
            data = await res.json();
        } catch (e) { toast('ارتباط با سرور برقرار نشد.', 'danger'); return; }

        if (!res.ok || !data.ok) {
            if (data && data.requires_outcome) { askOutcome(card, zone); return; }
            toast((data && data.message) || 'انتقال انجام نشد.', 'danger');
            return;
        }
        if (!data.changed) { toast(data.message, 'secondary'); return; }

        const tmp = document.createElement('div'); tmp.innerHTML = data.html.trim();
        const fresh = tmp.firstElementChild; fresh.classList.add('just-moved');
        const target = zoneOf(data.stage_id) || zone;
        card.remove(); target.prepend(fresh);
        if (fromZone !== target) { bump(fromZone, -1); bump(target, +1); }
        refreshZone(fromZone); refreshZone(target);
        toast(data.message, data.status === 'lost' ? 'danger' : 'success');
    }

    function askOutcome(card, zone) {
        pending = { card, zone };
        document.getElementById('outcomeLeadName').textContent = card.dataset.name || '';
        document.getElementById('pl_won').checked = true;
        document.getElementById('pl_reason').value = ''; lossBox.hidden = true;
        modal.show();
    }

    function requestMove(card, zone) {
        if (!canMove || !card || !zone) return;
        const same = zone.dataset.stageId === card.dataset.stageId;
        if (zone.dataset.final === '1') { askOutcome(card, zone); return; }   // won / lost must be chosen
        if (same) return;
        perform(card, zone, {});
    }

    /* drag & drop (event delegation so cards inserted later work too) */
    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest && e.target.closest('.pipeline-card'); if (!card || !canMove) return;
        dragging = card; card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', card.dataset.leadId);
    });
    board.addEventListener('dragend', () => { if (dragging) dragging.classList.remove('dragging'); dragging = null; zones().forEach((z) => z.classList.remove('drag-over')); });
    board.addEventListener('dragover', (e) => { const z = e.target.closest('.pipeline-dropzone'); if (!z || !dragging) return; e.preventDefault(); z.classList.add('drag-over'); });
    board.addEventListener('dragleave', (e) => { const z = e.target.closest('.pipeline-dropzone'); if (z && !z.contains(e.relatedTarget)) z.classList.remove('drag-over'); });
    board.addEventListener('drop', (e) => {
        const z = e.target.closest('.pipeline-dropzone'); if (!z || !dragging) return;
        e.preventDefault(); z.classList.remove('drag-over');
        requestMove(dragging, z);
    });

    /* "move to…" dropdown (works on touch devices too) */
    board.addEventListener('click', (e) => {
        const item = e.target.closest('[data-move-to]'); if (!item) return;
        const card = item.closest('.pipeline-card');
        requestMove(card, zoneOf(item.dataset.moveTo));
    });

    /* won / lost dialog */
    document.querySelectorAll('input[name="pl_outcome"]').forEach((r) => r.addEventListener('change', () => { lossBox.hidden = !document.getElementById('pl_lost').checked; }));
    document.getElementById('outcomeConfirm').addEventListener('click', () => {
        if (!pending) return;
        const outcome = document.getElementById('pl_lost').checked ? 'lost' : 'won';
        const extra = { outcome, loss_reason: outcome === 'lost' ? document.getElementById('pl_reason').value : '' };
        const p = pending; pending = null; modal.hide();
        perform(p.card, p.zone, extra);
    });
})();
