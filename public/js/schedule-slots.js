/*
 * Slot picker for the mechanic's schedule forms.
 *  - open 24 hours: any start time from 12:00 AM to 11:30 PM, in 30-minute steps
 *  - a job may run past midnight (the end time then says "(next day)"), up to 12 hours long
 *  - times that clash with another job of the mechanic are DISABLED, and so is a whole day off
 *  - tells the mechanic when the chosen window touches graveyard hours (night surcharge reminder)
 * The server checks everything again when the form is saved.
 *
 * <form data-schedule-form data-availability="URL" data-exclude="12" data-from="09:00" data-to="10:00" data-graveyard="[[1320,1440],[0,300]]">
 *     <input name="scheduled_date"> <select name="scheduled_from"> <select name="scheduled_to"> <button data-save> <div data-busy> <div data-night>
 * Batch mode:  data-mode="batch" data-count="3"  with  <select name="duration">  instead of scheduled_to.
 */
(function () {
    const STEP = 30, MAX_LEN = 12 * 60, DAY = 24 * 60;

    const pad = (n) => String(n).padStart(2, '0');
    const norm = (m) => ((m % DAY) + DAY) % DAY;
    const val = (m) => pad(Math.floor(norm(m) / 60)) + ':' + pad(norm(m) % 60);
    const label = (m) => {
        const n = norm(m);
        let h = Math.floor(n / 60);
        const ap = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return h + ':' + pad(n % 60) + ' ' + ap + (m >= DAY ? ' (next day)' : '');
    };
    const toMin = (t) => { const p = String(t).split(':').map(Number); return p[0] * 60 + (p[1] || 0); };
    const overlap = (a1, a2, b1, b2) => a1 < b2 && a2 > b1;
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function init(form) {
        const batch = form.dataset.mode === 'batch';
        const count = parseInt(form.dataset.count || '1', 10);
        const dateEl = form.querySelector('[name=scheduled_date]');
        const fromEl = form.querySelector('[name=scheduled_from]');
        const toEl = form.querySelector('[name=scheduled_to]');
        const durEl = form.querySelector('[name=duration]');
        const busyBox = form.querySelector('[data-busy]');
        const nightBox = form.querySelector('[data-night]');
        const saveBtn = form.querySelector('[data-save]');

        let graveyard = [];
        try { graveyard = JSON.parse(form.dataset.graveyard || '[]'); } catch (e) { graveyard = []; }

        let busy = [];
        let dayOff = false;
        let nowMin = null;
        let pendingFrom = form.dataset.from || '';
        let pendingTo = form.dataset.to || '';

        const needed = () => (batch ? (parseInt(durEl.value, 10) || 60) * count : STEP);

        const touchesGraveyard = (s, e) => [0, DAY].some((shift) =>
            graveyard.some((g) => s < g[1] + shift && e > g[0] + shift));

        function updateNight() {
            if (!nightBox) return;
            nightBox.textContent = '';
            if (dayOff || !fromEl.value) return;

            const s = toMin(fromEl.value);
            let e;
            if (batch) e = s + needed();
            else if (toEl && toEl.value) { const t = toMin(toEl.value); e = t > s ? t : t + DAY; }
            else e = s + STEP;

            if (touchesGraveyard(s, e)) nightBox.textContent = '🌙 Graveyard hours - you can add a night surcharge in the Fee box.';
        }

        function validate() {
            const ok = !dayOff && dateEl.value && fromEl.value && (!toEl || toEl.value);
            if (saveBtn) saveBtn.disabled = !ok;
            updateNight();
        }

        function rebuildTo(keep) {
            if (!toEl) return validate();

            const wanted = keep !== undefined ? keep : toEl.value;
            toEl.innerHTML = '';

            if (dayOff || !fromEl.value) {
                toEl.add(new Option(dayOff ? 'Day off' : 'Choose the start first', ''));
                toEl.disabled = true;
                return validate();
            }

            toEl.disabled = false;
            toEl.add(new Option('End time…', ''));
            const from = toMin(fromEl.value);

            for (let m = from + STEP; m <= from + MAX_LEN; m += STEP) {
                const o = new Option(label(m), val(m));
                if (busy.some((b) => overlap(from, m, b.s, b.e))) {
                    o.disabled = true;
                    o.text += ' – not available';
                }
                toEl.add(o);
            }

            const usable = (v) => [...toEl.options].some((o) => o.value === v && !o.disabled);
            if (wanted && usable(wanted)) toEl.value = wanted;
            else if (usable(val(from + 60))) toEl.value = val(from + 60);   // sensible default: 1 hour
            else toEl.value = '';

            validate();
        }

        function rebuildFrom(keep) {
            const wanted = keep !== undefined ? keep : fromEl.value;
            fromEl.innerHTML = '';

            if (!dateEl.value || dayOff) {
                fromEl.add(new Option(dayOff ? 'Day off - pick another day' : 'Pick a day first', ''));
                fromEl.disabled = true;
                return rebuildTo();
            }

            fromEl.disabled = false;
            fromEl.add(new Option(batch ? 'First job starts at…' : 'Start time…', ''));
            const need = needed();

            for (let m = 0; m <= DAY - STEP; m += STEP) {
                const o = new Option(label(m), val(m));
                let why = '';
                if (busy.some((b) => overlap(m, m + need, b.s, b.e))) why = batch ? ' – clashes with a job' : ' – not available';
                else if (nowMin !== null && m <= nowMin) why = ' – already passed';
                else if (batch && m + need > DAY) why = ' – too late for the whole batch';
                if (why) { o.disabled = true; o.text += why; }
                fromEl.add(o);
            }

            const ok = [...fromEl.options].some((o) => o.value === wanted && !o.disabled);
            fromEl.value = wanted && ok ? wanted : '';

            const to = pendingTo;
            pendingTo = undefined;
            rebuildTo(fromEl.value ? to : undefined);
        }

        async function loadBusy() {
            busy = [];
            nowMin = null;
            dayOff = false;

            if (!dateEl.value) {
                if (busyBox) busyBox.textContent = '';
                return rebuildFrom();
            }

            try {
                const url = form.dataset.availability + '?date=' + encodeURIComponent(dateEl.value)
                    + '&exclude=' + encodeURIComponent(form.dataset.exclude || '');
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                const data = await res.json();

                busy = data.busy.map((b) => ({ s: b.s, e: b.e, label: b.label }));
                nowMin = data.now_minutes;
                dayOff = !!data.day_off;

                if (busyBox) {
                    if (dayOff) {
                        busyBox.innerHTML = '🚫 <strong>This day is marked as your day off</strong>' + (data.day_off_reason ? ' (' + esc(data.day_off_reason) + ')' : '')
                            + ' - pick another day, or remove the day off first.';
                    } else {
                        const today = busy.filter((b) => b.e > 0 && b.s < DAY);
                        busyBox.innerHTML = today.length
                            ? 'Already booked: ' + today.map((b) => '<strong>' + esc(label(Math.max(b.s, 0)) + ' – ' + label(b.e)) + '</strong> (' + esc(b.label) + ')').join('; ')
                            : 'No other appointments this day.';
                    }
                }
            } catch (e) {
                if (busyBox) busyBox.textContent = 'Could not check your other appointments - the server will still refuse clashes.';
            }

            const from = pendingFrom;
            pendingFrom = '';
            rebuildFrom(from || undefined);
        }

        dateEl.addEventListener('change', loadBusy);
        fromEl.addEventListener('change', () => rebuildTo());
        if (toEl) toEl.addEventListener('change', validate);
        if (durEl) durEl.addEventListener('change', () => rebuildFrom(fromEl.value));

        if (dateEl.value) loadBusy(); else rebuildFrom();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-schedule-form]').forEach(init);
    });
})();
