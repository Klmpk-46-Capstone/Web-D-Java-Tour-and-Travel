<script>
    (function () {
        // Pemilih jam analog satu dial: jam (cincin luar) + menit (cincin dalam) + AM/PM.
        const pad = (n) => String(n).padStart(2, '0');

        document.querySelectorAll('[data-time-picker]').forEach((box) => {
            const hidden = box.querySelector('input[type="hidden"]');
            const label = box.querySelector('[data-tp-label]');
            const modal = box.querySelector('[data-tp-modal]');
            const dial = box.querySelector('[data-tp-dial]');
            const dispH = box.querySelector('[data-tp-disp-h]');
            const dispM = box.querySelector('[data-tp-disp-m]');
            const err = box.querySelector('[data-tp-error]');
            const hint = box.querySelector('[data-tp-hint]');
            const step = box.querySelector('[data-tp-step]');
            let h12 = null, min = null, ap = 'AM', mode = 'h';

            // Bangun dial: percent-based agar responsif.
            const mk = (txt, value, kind, r, deg, size) => {
                const rad = (deg - 90) * Math.PI / 180;
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = txt;
                b.dataset.kind = kind;
                b.dataset.value = value;
                b.style.left = (50 + r * Math.cos(rad)) + '%';
                b.style.top = (50 + r * Math.sin(rad)) + '%';
                b.style.width = b.style.height = size + '%';
                b.className = 'absolute z-10 grid -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full font-bold text-slate-700 transition cursor-pointer hover:bg-teal-100 ' + (kind === 'h' ? 'text-sm' : 'text-[11px]');
                dial.appendChild(b);
                return b;
            };
            const hands = ['h', 'm'].map((k) => {
                const el = document.createElement('span');
                el.className = 'absolute left-1/2 top-1/2 h-0.5 origin-left rounded-full transition-transform ' + (k === 'h' ? 'bg-teal-600' : 'bg-teal-300');
                el.style.width = '0';
                dial.appendChild(el);
                return el;
            });
            const dot = document.createElement('span');
            dot.className = 'absolute left-1/2 top-1/2 h-2 w-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-teal-700';
            dial.appendChild(dot);
            const hourBtns = [12, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11].map((n, i) => mk(n, String(n), 'h', 41, i * 30, 14));
            const minBtns = Array.from({ length: 12 }, (_, i) => mk(pad(i * 5), pad(i * 5), 'm', 22, i * 30, 12));

            const paint = () => {
                dispH.textContent = h12 === null ? '00' : pad(h12);
                dispM.textContent = min === null ? '00' : min;
                dispH.classList.toggle('text-slate-300', h12 === null);
                dispM.classList.toggle('text-slate-300', min === null);
                box.querySelectorAll('[data-tp-seg]').forEach((b) => {
                    const on = b.dataset.tpSeg === mode;
                    b.classList.toggle('bg-teal-50', on); b.classList.toggle('text-teal-700', on);
                    b.classList.toggle('ring-2', on); b.classList.toggle('ring-teal-600/30', on);
                });
                box.querySelectorAll('[data-tp-ap]').forEach((b) => {
                    const on = b.dataset.tpAp === ap;
                    b.classList.toggle('bg-teal-700', on); b.classList.toggle('text-white', on);
                    b.classList.toggle('bg-slate-100', !on); b.classList.toggle('text-slate-500', !on);
                });
                [hourBtns, minBtns].flat().forEach((b) => {
                    const sel = b.dataset.kind === 'h' ? String(h12) === b.dataset.value : min === b.dataset.value;
                    const active = b.dataset.kind === mode;
                    b.classList.toggle('bg-teal-700', sel); b.classList.toggle('text-white', sel); b.classList.toggle('hover:bg-teal-700', sel);
                    b.classList.toggle('opacity-40', !active && !sel);
                });
                const setHand = (el, btns, kind, r) => {
                    const target = btns.find((b) => (kind === 'h' ? String(h12) === b.dataset.value : min === b.dataset.value));
                    if (!target) { el.style.width = '0'; return; }
                    const idx = btns.indexOf(target);
                    el.style.width = (dial.clientWidth * (r - 7) / 100) + 'px';
                    el.style.transform = `rotate(${idx * 30 - 90}deg)`;
                };
                setHand(hands[0], hourBtns, 'h', 41);
                setHand(hands[1], minBtns, 'm', 22);
                step.textContent = mode === 'h' ? 'Pilih jam (lingkar luar)' : 'Pilih menit (lingkar dalam)';
            };

            dial.addEventListener('click', (e) => {
                const b = e.target.closest('button[data-kind]');
                if (!b) return;
                err.classList.add('hidden');
                if (b.dataset.kind === 'h') { h12 = +b.dataset.value; mode = 'm'; } else { min = b.dataset.value; }
                paint();
            });
            box.querySelectorAll('[data-tp-seg]').forEach((b) => b.addEventListener('click', () => { mode = b.dataset.tpSeg; paint(); }));
            box.querySelectorAll('[data-tp-ap]').forEach((b) => b.addEventListener('click', () => { ap = b.dataset.tpAp; paint(); }));

            const open = () => {
                const m = /^(\d{2}):(\d{2})/.exec(hidden.value);
                if (m) { const h = +m[1]; ap = h >= 12 ? 'PM' : 'AM'; h12 = h % 12 === 0 ? 12 : h % 12; min = pad(Math.round(+m[2] / 5) % 12 * 5); } else { h12 = null; min = null; ap = 'AM'; }
                mode = 'h'; err.classList.add('hidden');
                modal.classList.remove('hidden'); modal.classList.add('flex');
                paint();
            };
            const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };
            const apply = () => {
                if (h12 === null || min === null) { err.classList.remove('hidden'); return; }
                hidden.value = `${pad((h12 % 12) + (ap === 'PM' ? 12 : 0))}:${min}`;
                label.textContent = hidden.value;
                label.classList.remove('text-slate-400'); label.classList.add('text-slate-800');
                hint.textContent = 'Klik untuk mengubah jam.';
                hint.classList.remove('text-rose-600'); hint.classList.add('text-slate-400');
                close();
            };

            box.querySelector('[data-tp-open]').addEventListener('click', open);
            box.querySelector('[data-tp-cancel]').addEventListener('click', close);
            box.querySelector('[data-tp-apply]').addEventListener('click', apply);
            modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

            // Wajib diisi: blokir submit bila jam belum dipilih.
            box.closest('form')?.addEventListener('submit', (e) => {
                if (hidden.value === '') {
                    e.preventDefault();
                    hint.textContent = 'Jam keberangkatan wajib dipilih.';
                    hint.classList.remove('text-slate-400'); hint.classList.add('text-rose-600');
                    open();
                }
            });
        });

        // Durasi paket -> tanggal kembali otomatis.
        const fPkg = document.getElementById('f_package');
        const fDep = document.getElementById('f_dep');
        const fRet = document.getElementById('f_ret');
        const editHint = document.getElementById('edit_duration_hint');

        function syncEditTripDates() {
            if (!fPkg || !fDep || !fRet) return;
            const opt = fPkg.options[fPkg.selectedIndex];
            if (!opt) return;
            const days = parseInt(opt.dataset.days, 10) || 1;
            const durationLabel = opt.dataset.duration || (days + ' Hari');
            if (fDep.value) {
                const depDate = new Date(fDep.value + 'T00:00:00');
                if (!isNaN(depDate.getTime())) {
                    const retDate = new Date(depDate);
                    retDate.setDate(retDate.getDate() + (days - 1));
                    const mm = String(retDate.getMonth() + 1).padStart(2, '0');
                    const dd = String(retDate.getDate()).padStart(2, '0');
                    fRet.value = `${retDate.getFullYear()}-${mm}-${dd}`;
                    if (editHint) editHint.textContent = `✓ Terikat Durasi Paket: ${durationLabel} (Rentang ${days} Hari: ${fDep.value} s/d ${fRet.value})`;
                }
            } else if (editHint) {
                editHint.textContent = `Durasi paket terpilih: ${durationLabel} (${days} Hari)`;
            }
        }
        if (fPkg && fDep) {
            fPkg.addEventListener('change', syncEditTripDates);
            fDep.addEventListener('change', syncEditTripDates);
            syncEditTripDates();
        }

        // Tampilkan hanya plat milik tipe armada yang dipilih.
        function bindVehicleUnitFilter(vehicleIdInput, unitIdInput) {
            const vehicleEl = document.getElementById(vehicleIdInput);
            const unitEl = document.getElementById(unitIdInput);
            if (!vehicleEl || !unitEl) return;
            function sync() {
                const vehicleId = vehicleEl.value;
                let selectedWasHidden = false;
                Array.from(unitEl.options).forEach((option, index) => {
                    if (index === 0) return;
                    const matches = !vehicleId || option.dataset.vehicleId === vehicleId;
                    option.hidden = !matches;
                    option.disabled = !matches;
                    if (!matches && option.selected) selectedWasHidden = true;
                });
                if (selectedWasHidden) unitEl.value = '';
            }
            vehicleEl.addEventListener('change', sync);
            sync();
        }
        bindVehicleUnitFilter('f_vehicle', 'f_vehicle_unit');
        bindVehicleUnitFilter('p_vehicle', 'p_vehicle_unit');
        bindVehicleUnitFilter('q_vehicle', 'q_vehicle_unit');

        const pVehicleEl = document.getElementById('p_vehicle');
        const pUnitEl = document.getElementById('p_vehicle_unit');
        if (pVehicleEl && pUnitEl) {
            pVehicleEl.addEventListener('change', () => {
                if (!pVehicleEl.value) pUnitEl.value = '';
            });
            pUnitEl.addEventListener('change', () => {
                const opt = pUnitEl.options[pUnitEl.selectedIndex];
                if (opt && opt.value && opt.dataset.vehicleId && !pVehicleEl.value) {
                    pVehicleEl.value = opt.dataset.vehicleId;
                    pVehicleEl.dispatchEvent(new Event('change'));
                    pUnitEl.value = opt.value;
                }
            });
        }

        // Sinkronisasi batas minimum tanggal kembali Private Trip terhadap tanggal berangkat & hari ini (WIB).
        const pDep = document.getElementById('p_dep');
        const pRet = document.getElementById('p_ret');
        if (pDep && pRet) {
            const syncPrivateDateBounds = () => {
                const todayWib = pDep.dataset.today || '';
                const minReturn = (pDep.value && (!todayWib || pDep.value > todayWib)) ? pDep.value : todayWib;
                if (minReturn) {
                    pRet.min = minReturn;
                    if (pRet.value && pRet.value < minReturn) {
                        pRet.value = minReturn;
                    }
                }
            };
            pDep.addEventListener('change', syncPrivateDateBounds);
            syncPrivateDateBounds();
        }

        // Modal tambah trip.
        const quickModal = document.getElementById('modalQuickTrip');
        document.querySelectorAll('[data-quick-close]').forEach((b) => b.addEventListener('click', () => quickModal.classList.add('hidden')));
        quickModal?.addEventListener('click', (e) => { if (e.target === quickModal) quickModal.classList.add('hidden'); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') quickModal?.classList.add('hidden'); });
    })();
</script>
