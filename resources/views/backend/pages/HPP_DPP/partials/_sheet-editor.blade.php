{{--
    Ek ta sheet er editor (HPP ba DPP). Page theke include hoy, ei file theke kichu include korbe na.
    Variable: $sheetKey ('hpp' / 'dpp'), $sheetType ('hpp' / 'dpp'), $sheetTitle
--}}
<div class="card shadow-sm mb-4 att-sheet" data-sheet="{{ $sheetKey }}" data-type="{{ $sheetType }}">
    <div class="card-body">
        <div class="att-sheet-head">
            <div>
                <h6 class="mb-0">Sheet: <strong>{{ $sheetTitle }}</strong></h6>
                <small class="text-muted">
                    @if ($sheetType === 'hpp')
                        HPP: weekday te X / D / N / NP (ba ghonta). Weekend holud o faka thake.
                    @else
                        DPP: ghonta likhun. Type: 1 = weekday, 2 = weekend (×1.1), 3 = holiday (×2). Rate fixed {{ $rules['defaultRate'] }} Kč/h (weekend {{ $rules['defaultRate'] * 1.1 }}, holiday {{ $rules['defaultRate'] * 2 }}).
                        <br>Column add korle hours auto bose: max {{ $rules['maxHours'] }} h, max {{ $rules['maxPay'] }} Kč,
                        ekdine ideally {{ $rules['maxPerDay'] }} jon. Limit par hole lal dekhabe.
                    @endif
                </small>
            </div>
            <div class="att-add">
                <select class="form-control form-control-sm att-user-select">
                    <option value="">-- User select --</option>
                    @foreach ($users as $u)
                        <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
                    @endforeach
                    <option value="__empty">(Faka column, naam nije likhbo)</option>
                </select>
                <button type="button" class="btn btn-sm btn-success att-add-btn"><i class="fa fa-plus"></i> Column</button>
                @if ($sheetType !== 'hpp')
                    <button type="button" class="btn btn-sm btn-outline-primary att-auto-all" title="Sob column er hours notun kore bosbe">
                        <i class="fa fa-magic"></i> Auto hours
                    </button>
                @endif
            </div>
        </div>

        <div class="att-table-wrap">
            <table class="att-table"></table>
        </div>
    </div>
</div>

@once
@push('styles')
<style>
    .att-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; justify-content: space-between; margin-bottom: 16px; }
    .att-sheet-head { display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
    .att-add { display: flex; gap: 6px; }
    .att-add select { min-width: 220px; }
    .att-table-wrap { overflow: auto; max-height: 75vh; border: 1px solid #333; }
    .att-table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 13px; color: #111; }
    .att-table th, .att-table td { border: 1px solid #555; padding: 0; text-align: center; vertical-align: middle; height: 26px; }
    .att-table thead th { position: sticky; top: 0; z-index: 3; background: #fff; box-shadow: inset 0 -1px 0 #333; font-weight: bold; padding: 3px; min-width: 120px; }
    .att-table thead th.att-fixed { min-width: 0; }
    .att-table td.att-date { font-weight: bold; padding: 0 8px; white-space: nowrap; min-width: 96px; }
    .att-table td.att-date small { color: #666; font-weight: normal; margin-left: 4px; }
    .att-table tr.is-weekend td.att-date, .att-table tr.is-weekend td.att-type-cell { background: #ffff00; }
    .att-table tr.is-hpp.is-weekend td { background: #ffff00; }
    .att-table tr.is-holiday td.att-date { color: #c00; }
    .att-table tfoot td { position: sticky; bottom: 0; background: #f7f7f7; font-weight: bold; height: 28px; }
    .att-in { width: 100%; height: 25px; border: 0; background: transparent; text-align: center; font-weight: bold; text-transform: uppercase; outline: none; }
    .att-in:focus { background: #fff8d6; box-shadow: inset 0 0 0 2px #f0ad4e; }
    .att-in:disabled { cursor: not-allowed; }
    .att-type { border: 0; background: transparent; font-family: Calibri, Arial, sans-serif; font-size: 14px; width: 48px; text-align-last: center; }
    .att-name { width: 100%; border: 1px solid #ddd; border-radius: 4px; font-weight: bold; text-align: center; font-size: 12px; padding: 2px 4px; }
    .att-rate-row { display: flex; gap: 4px; margin-top: 3px; align-items: center; }
    .att-rate { width: 100%; border: 1px solid #ddd; border-radius: 4px; font-size: 11px; text-align: center; padding: 1px 3px; }
    .att-remove { border: 0; background: #f8d7da; color: #a71d2a; border-radius: 4px; width: 22px; height: 22px; line-height: 1; flex-shrink: 0; }
    .att-empty { padding: 20px; color: #777; }
    .att-regen { border: 0; background: #dbeafe; color: #1d4ed8; border-radius: 4px; width: 22px; height: 22px; line-height: 1; flex-shrink: 0; }
    .att-table tfoot td.att-over { background: #fde2e2; color: #c00; }
    .att-table tr.is-crowded td.att-date { background: #ffd8a8; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const CFG = window.ATT_CONFIG;            // page theke: restaurant, month, days, users
    const usersById = {};
    CFG.users.forEach(u => usersById[String(u.id)] = u);

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const num = (v) => { const n = parseFloat(String(v ?? '').replace(',', '.')); return Number.isFinite(n) ? n : 0; };
    const RULES = Object.assign(
        { maxHours: 25, maxPay: 12000, minShift: 3, shift: [4, 5], days: 'open', closedDow: [], maxPerDay: 1 },
        CFG.rules || {}
    );
    const mult = (t) => (t === 3 ? 2 : (t === 2 ? 1.1 : 1));
    // Sob DPP employee er rate fixed (400 Kč/h); Users page er salary / rate dhora hoy na
    const rateOf = () => (RULES.defaultRate || 400);
    const store = {
        has(k) { try { return localStorage.getItem(k) !== null; } catch (e) { return false; } },
        get(k, def) { try { const v = localStorage.getItem(k); return v ? JSON.parse(v) : def; } catch (e) { return def; } },
        set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
        del(k) { try { localStorage.removeItem(k); } catch (e) {} },
    };

    function SheetEditor(el) {
        this.el = el;
        this.key = el.dataset.sheet;
        this.type = el.dataset.type;              // 'hpp' | 'dpp'
        this.table = el.querySelector('.att-table');

        // Column (naam / rate) sob mash e eki thake; value gulo prottek mash er alada
        this.kCols  = `att:${CFG.restaurant}:${this.key}:cols`;
        this.kVals  = `att:${CFG.restaurant}:${this.key}:${CFG.month}:vals`;
        this.kTypes = `att:${CFG.restaurant}:${this.key}:${CFG.month}:types`;

        const firstOpen = !store.has(this.kVals);   // ei mash ager kokhono khola hoyni

        this.columns = store.get(this.kCols, []);
        this.values  = store.get(this.kVals, {});
        this.types   = store.get(this.kTypes, {});

        // Notun mash: ager column (naam / rate) thake, value auto bose (HPP = X, DPP = auto hours)
        if (firstOpen && this.columns.length) {
            this.fillMonth();
        }

        this.bind();
        this.render();
    }

    SheetEditor.prototype.save = function () {
        store.set(this.kCols, this.columns);
        store.set(this.kVals, this.values);
        store.set(this.kTypes, this.types);
    };

    SheetEditor.prototype.dayType = function (day) {
        return parseInt(this.types[day.d] ?? day.type, 10);
    };

    SheetEditor.prototype.addColumn = function (userId) {
        const u = usersById[userId];
        const suffix = this.type === 'hpp' ? ' HPP' : ' DPP';
        const col = {
            uid: 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6),
            userId: u ? u.id : null,
            name: u ? (u.name.toUpperCase() + suffix) : '',
        };
        this.columns.push(col);
        this.fillColumn(col);
        this.save();
        this.render();
    };

    // HPP: weekday te X. DPP: rules onujayi auto hours.
    SheetEditor.prototype.fillColumn = function (col) {
        if (this.type === 'hpp') {
            const vals = {};
            CFG.days.forEach(d => { if (!d.weekend) vals[d.d] = 'X'; });
            this.values[col.uid] = vals;
        } else {
            this.values[col.uid] = this.autoHours(col);
        }
    };

    SheetEditor.prototype.fillMonth = function () {
        this.values = {};
        this.columns.forEach(c => this.fillColumn(c));
        this.save();
    };

    /**
     * DPP auto hours (PDF er pattern):
     *  - max RULES.maxHours ghonta ar max RULES.maxPay Kč (weekend ×1.1, holiday ×2)
     *  - shift RULES.shift[0]..[1] ghonta, sesh shift choto hote pare (min RULES.minShift)
     *  - Pizza Punk: shudhu weekend/holiday; Vintage (Andel): Sunday bondho
     *  - je din e onno DPP kom, sei din age; ar mash jure chhoriye (ek jaygay jot na bandhe)
     */
    SheetEditor.prototype.autoHours = function (col) {
        const rate = rateOf(col);
        const occ = {};
        this.columns.forEach(c => {
            if (c.uid === col.uid) return;
            const vals = this.values[c.uid] || {};
            Object.keys(vals).forEach(d => { if (num(vals[d]) > 0) occ[d] = (occ[d] || 0) + 1; });
        });

        let cands = CFG.days.filter(day => RULES.days === 'weekend'
            ? this.dayType(day) !== 1
            : !RULES.closedDow.includes(day.n));

        const vals = {}, chosen = [];
        let hours = 0, pay = 0;

        let guard = 0;   // kono bhul data te jeno loop atke na thake
        while (cands.length && hours < RULES.maxHours && guard++ < 200) {
            let best = null, bestScore = -Infinity;
            cands.forEach(day => {
                const o = occ[day.d] || 0;
                const gap = chosen.length ? Math.min(...chosen.map(x => Math.abs(x - day.d))) : 7;
                // holiday (×2) taratari salary limit e pouchay, tai kom priority -> hours prottek mash e kachakachi thake
                // ekjon er mash e ideally ekta-i holiday shift
                const holidaysTaken = chosen.filter(d => this.dayType(CFG.days[d - 1]) === 3).length;
                const holiday = this.dayType(day) === 3 ? (holidaysTaken ? 2000 : 35) : 0;
                const score = (o >= RULES.maxPerDay ? -1000 : 0) - o * 50 - holiday + Math.min(gap, 7) * 10 + Math.random() * 8;
                if (score > bestScore) { bestScore = score; best = day; }
            });
            if (!best) break;
            cands = cands.filter(x => x !== best);

            const m = mult(this.dayType(best));
            let h = RULES.shift[0] + Math.floor(Math.random() * (RULES.shift[1] - RULES.shift[0] + 1));
            h = Math.min(h, RULES.maxHours - hours);
            if (rate > 0) h = Math.min(h, Math.floor((RULES.maxPay - pay) / (rate * m) + 1e-9));
            if (h < RULES.minShift) continue;   // ei din e jayga nei, onno (sosta) din try

            vals[best.d] = h;
            hours += h;
            pay += h * rate * m;
            chosen.push(best.d);
        }
        return vals;
    };

    SheetEditor.prototype.render = function () {
        const isHpp = this.type === 'hpp';
        const cols = this.columns;

        if (!cols.length) {
            this.table.innerHTML = '<tbody><tr><td class="att-empty">Kono column nei. Upore user select kore "Column" e click korun.</td></tr></tbody>';
            return;
        }

        let h = '<thead><tr><th class="att-fixed">Datum</th>';
        if (!isHpp) h += '<th class="att-fixed">Typ</th>';
        cols.forEach(c => {
            h += `<th data-uid="${c.uid}">
                    <div class="att-rate-row">
                        <input class="att-name" data-uid="${c.uid}" value="${esc(c.name)}" placeholder="Naam">
                        <button type="button" class="att-remove" data-uid="${c.uid}" title="Column muche din">&times;</button>
                    </div>
                    ${isHpp ? '' : `<div class="att-rate-row"><small class="text-muted" style="flex:1">${rateOf()} Kč/h</small>
                        <button type="button" class="att-regen" data-uid="${c.uid}" title="Ei column er hours notun kore bosao">&#8635;</button></div>`}
                  </th>`;
        });
        h += '</tr></thead><tbody>';

        CFG.days.forEach(day => {
            const type = this.dayType(day);
            const cls = [isHpp ? 'is-hpp' : '', day.weekend ? 'is-weekend' : '', day.type === 3 ? 'is-holiday' : ''].join(' ');
            h += `<tr class="${cls}" data-d="${day.d}"><td class="att-date">${esc(day.label)}<small>${esc(day.dow)}</small></td>`;
            if (!isHpp) {
                h += `<td class="att-type-cell"><select class="att-type" data-d="${day.d}">
                        ${[1, 2, 3].map(t => `<option value="${t}" ${t === type ? 'selected' : ''}>${t}</option>`).join('')}
                      </select></td>`;
            }
            cols.forEach(c => {
                const v = (this.values[c.uid] || {})[day.d] ?? '';
                const disabled = isHpp && day.weekend ? 'disabled' : '';
                h += `<td><input class="att-in" data-uid="${c.uid}" data-d="${day.d}" value="${esc(v)}" maxlength="6" autocomplete="off" ${disabled}></td>`;
            });
            h += '</tr>';
        });
        h += '</tbody>';

        if (!isHpp) {
            h += `<tfoot><tr><td>Hodiny</td><td></td>${cols.map(c => `<td data-sum="${c.uid}"></td>`).join('')}</tr>
                  <tr><td>Kč</td><td></td>${cols.map(c => `<td data-pay="${c.uid}"></td>`).join('')}</tr></tfoot>`;
        }

        this.table.innerHTML = h;
        this.totals();
    };

    // Excel er motoi: weekday*rate + weekend*1.1*rate + holiday*2*rate
    SheetEditor.prototype.totals = function () {
        if (this.type === 'hpp') return;
        this.columns.forEach(c => {
            const vals = this.values[c.uid] || {};
            const rate = rateOf(c);
            let hours = 0, pay = 0;
            CFG.days.forEach(day => {
                const h = num(vals[day.d]);
                const t = this.dayType(day);
                hours += h;
                pay += h * rate * (t === 3 ? 2 : (t === 2 ? 1.1 : 1));
            });
            const s = this.table.querySelector(`[data-sum="${c.uid}"]`);
            const p = this.table.querySelector(`[data-pay="${c.uid}"]`);
            if (s) { s.textContent = Math.round(hours * 100) / 100; s.classList.toggle('att-over', hours > RULES.maxHours); }
            if (p) { p.textContent = Math.round(pay * 100) / 100; p.classList.toggle('att-over', pay > RULES.maxPay + 0.001); }
        });

        // Ekdine maxPerDay er beshi DPP hole date komola rong
        CFG.days.forEach(day => {
            const count = this.columns.filter(c => num((this.values[c.uid] || {})[day.d]) > 0).length;
            const tr = this.table.querySelector(`tr[data-d="${day.d}"]`);
            if (tr) tr.classList.toggle('is-crowded', count > RULES.maxPerDay);
        });
    };

    SheetEditor.prototype.bind = function () {
        const self = this;
        const addBtn = this.el.querySelector('.att-add-btn');
        const sel = this.el.querySelector('.att-user-select');

        addBtn.addEventListener('click', () => {
            if (!sel.value) { sel.focus(); return; }
            self.addColumn(sel.value === '__empty' ? null : sel.value);
            sel.value = '';
        });

        const autoAll = this.el.querySelector('.att-auto-all');
        if (autoAll) {
            autoAll.addEventListener('click', () => {
                if (!self.columns.length) return;
                if (!confirm('Sob column er ei maser hours notun kore bosbe (ager value muche jabe). Sure?')) return;
                self.fillMonth();
                self.render();
            });
        }

        this.table.addEventListener('input', (e) => {
            const t = e.target, uid = t.dataset.uid;
            const col = self.columns.find(c => c.uid === uid);

            if (t.classList.contains('att-name') && col) col.name = t.value;
            if (t.classList.contains('att-in')) {
                self.values[uid] = self.values[uid] || {};
                const v = t.value.trim().toUpperCase();
                if (v === '') delete self.values[uid][t.dataset.d]; else self.values[uid][t.dataset.d] = v;
            }
            self.save();
            self.totals();
        });

        this.table.addEventListener('change', (e) => {
            if (e.target.classList.contains('att-type')) {
                self.types[e.target.dataset.d] = parseInt(e.target.value, 10);
                self.save();
                self.totals();
            }
        });

        this.table.addEventListener('click', (e) => {
            const regen = e.target.closest('.att-regen');
            if (regen) {
                const col = self.columns.find(c => c.uid === regen.dataset.uid);
                if (!col) return;
                self.values[col.uid] = {};              // nijer ager value occupancy te na gune
                self.values[col.uid] = self.autoHours(col);
                self.save();
                self.render();
                return;
            }

            const btn = e.target.closest('.att-remove');
            if (!btn) return;
            const col = self.columns.find(c => c.uid === btn.dataset.uid);
            if (!confirm(`"${col ? col.name : ''}" column muche diben?`)) return;
            self.columns = self.columns.filter(c => c.uid !== btn.dataset.uid);
            delete self.values[btn.dataset.uid];
            self.save();
            self.render();
        });

        // Enter / ↓ ↑ = same column er porer / ager din
        this.table.addEventListener('keydown', (e) => {
            const t = e.target;
            if (!t.classList.contains('att-in') || !['Enter', 'ArrowDown', 'ArrowUp'].includes(e.key)) return;
            e.preventDefault();
            const list = Array.from(self.table.querySelectorAll(`.att-in[data-uid="${t.dataset.uid}"]:not(:disabled)`));
            const next = list[list.indexOf(t) + (e.key === 'ArrowUp' ? -1 : 1)];
            if (next) { next.focus(); next.select(); }
        });
    };

    SheetEditor.prototype.toJSON = function () {
        const types = {};
        CFG.days.forEach(d => types[d.d] = this.dayType(d));
        return {
            columns: this.columns.map(c => ({ name: c.name, values: this.values[c.uid] || {} })),
            types: types,
        };
    };

    SheetEditor.prototype.clearMonth = function () {
        this.values = {};
        this.types = {};
        store.set(this.kVals, {});   // faka save, jate reload e abar auto-fill na hoy
        store.del(this.kTypes);
        this.render();
    };

    function init() {
        const editors = {};
        document.querySelectorAll('.att-sheet').forEach(el => {
            try {
                editors[el.dataset.sheet] = new SheetEditor(el);
            } catch (err) {
                console.error('Sheet editor error', err);
                const box = el.querySelector('.att-table') || el;
                box.innerHTML = '<tbody><tr><td class="att-empty text-danger">Sheet load hoy nai: ' + esc(err && err.message ? err.message : String(err)) +
                    '<br><button type="button" class="btn btn-sm btn-outline-danger mt-2 att-reset-local">Ei sheet er saved data muche abar try korun</button></td></tr></tbody>';
                const reset = box.querySelector('.att-reset-local');
                if (reset) reset.addEventListener('click', () => {
                    Object.keys(localStorage).filter(k => k.startsWith(`att:${CFG.restaurant}:${el.dataset.sheet}:`)).forEach(k => localStorage.removeItem(k));
                    location.reload();
                });
            }
        });

        // Mash bodlale page reload (?month=YYYY-MM)
        const monthInput = document.getElementById('attMonth');
        if (monthInput) {
            monthInput.addEventListener('change', () => {
                if (monthInput.value) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('month', monthInput.value);
                    window.location.href = url.toString();
                }
            });
        }

        const form = document.getElementById('attDownloadForm');
        if (form) {
            form.addEventListener('submit', () => {
                const payload = {};
                Object.keys(editors).forEach(k => payload[k] = editors[k].toJSON());
                form.querySelector('[name="payload"]').value = JSON.stringify(payload);
            });
        }

        const clearBtn = document.getElementById('attClearMonth');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                if (confirm('Ei maser sob value (ghonta / X) muche jabe. Naam gulo thakbe. Sure?')) {
                    Object.values(editors).forEach(ed => ed.clearMonth());
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
@endpush
@endonce
