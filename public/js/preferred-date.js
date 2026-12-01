/*
 * The client's "preferred date" calendar.
 * Shows a full calendar; the chosen mechanic's days off are greyed out and cannot be selected.
 * (Uses the flatpickr calendar from a CDN; if it cannot load, a plain date box is used and the server still blocks days off.)
 *
 * <div data-preferred data-url=".../mechanics/__ID__/days-off" data-mechanic="[name=mechanic_id]" | data-mechanic-id="5" data-graveyard="[[1320,1440],[0,300]]">
 *     <input name="preferred_date" class="d-none"> <div data-selected> <button data-clear> <div data-note>
 *     <input type="time" name="preferred_time"> <div data-night>
 */
(function () {
    const FP_CSS = 'https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css';
    const FP_JS = 'https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js';

    function loadFlatpickr() {
        return new Promise((resolve, reject) => {
            if (window.flatpickr) return resolve();
            const css = document.createElement('link');
            css.rel = 'stylesheet';
            css.href = FP_CSS;
            document.head.appendChild(css);
            const s = document.createElement('script');
            s.src = FP_JS;
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    async function init(box) {
        const input = box.querySelector('[name=preferred_date]');
        const timeEl = box.querySelector('[name=preferred_time]');
        const note = box.querySelector('[data-note]');
        const selected = box.querySelector('[data-selected]');
        const clearBtn = box.querySelector('[data-clear]');
        const night = box.querySelector('[data-night]');
        const mechSel = box.dataset.mechanic ? document.querySelector(box.dataset.mechanic) : null;
        const fixedId = box.dataset.mechanicId || '';

        let graveyard = [];
        try { graveyard = JSON.parse(box.dataset.graveyard || '[]'); } catch (e) { graveyard = []; }

        let disabled = [];
        let fp = null;

        const say = (t) => { if (note) note.textContent = t || ''; };
        const pretty = (iso) => new Date(iso + 'T00:00:00').toDateString();

        function showSelected() {
            if (selected) selected.textContent = input.value ? 'Selected: ' + pretty(input.value) : 'No date chosen - the mechanic will propose one.';
            if (clearBtn) clearBtn.style.display = input.value ? '' : 'none';
        }

        function clearDate() {
            if (fp) fp.clear();
            input.value = '';
            showSelected();
        }

        function applyDisabled(mechanicChanged) {
            if (fp) fp.set('disable', disabled);

            if (input.value && disabled.includes(input.value)) {
                clearDate();
                say("That day is the mechanic's day off, so the date was cleared. Please pick another day.");
            } else if (disabled.length) {
                say("Greyed-out days are this mechanic's days off.");
            } else {
                say(mechanicChanged ? '' : '');
            }
        }

        async function loadDisabled(mechanicChanged) {
            disabled = [];
            const id = mechSel ? mechSel.value : fixedId;

            if (id) {
                try {
                    const res = await fetch(box.dataset.url.replace('__ID__', id), { headers: { Accept: 'application/json' } });
                    disabled = (await res.json()).dates || [];
                } catch (e) { disabled = []; }
            }

            applyDisabled(mechanicChanged);
        }

        function updateNight() {
            if (!night || !timeEl) return;
            night.textContent = '';
            if (!timeEl.value) return;

            const parts = timeEl.value.split(':').map(Number);
            const m = parts[0] * 60 + (parts[1] || 0);
            if (graveyard.some((g) => m >= g[0] && m < g[1])) {
                night.textContent = '🌙 This is graveyard time - the mechanic may add a night surcharge.';
            }
        }

        if (timeEl) { timeEl.addEventListener('change', updateNight); updateNight(); }
        if (clearBtn) clearBtn.addEventListener('click', clearDate);

        try {
            await loadFlatpickr();
            fp = flatpickr(input, {
                inline: true,
                minDate: 'today',
                dateFormat: 'Y-m-d',
                defaultDate: input.value || null,
                disable: [],
                onChange: () => { showSelected(); },
            });
        } catch (e) {
            // calendar library not available - fall back to a normal date box
            input.type = 'date';
            input.classList.remove('d-none');
            input.min = new Date().toISOString().slice(0, 10);
            input.addEventListener('change', () => {
                showSelected();
                if (disabled.includes(input.value)) { clearDate(); say("That day is the mechanic's day off - please pick another day."); }
            });
            say('The calendar could not load, so a plain date box is shown. Days off are still checked when you save.');
        }

        showSelected();
        await loadDisabled(false);

        if (mechSel) mechSel.addEventListener('change', () => loadDisabled(true));
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-preferred]').forEach(init);
    });
})();
