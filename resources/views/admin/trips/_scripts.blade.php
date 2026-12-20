<script>
    (function () {
        // Pemilih jam analog: dial jam (atas) + dial menit (bawah) + AM/PM.
        const pad = (n) => String(n).padStart(2, '0');
        function buildDial(el, items, onPick) {
            const R = 74, C = 96;
            el.innerHTML = '<span data-hand class="absolute left-1/2 top-1/2 h-0.5 origin-left bg-blue-600 transition-transform" style="width:0"></span>'
                + '<span class="absolute left-1/2 top-1/2 h-2 w-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-blue-600"></span>';
            const hand = el.querySelector('[data-hand]');
            const nodes = items.map(({ label, value }, i) => {
                const ang = (i * 30 - 90) * Math.PI / 180;
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = label;
                b.dataset.value = value;
                b.className = 'absolute grid h-9 w-9 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full text-sm font-bold text-slate-700 transition cursor-pointer';
                b.style.left = (C + R * Math.cos(ang)) + 'px';
                b.style.top = (C + R * Math.sin(ang)) + 'px';
                b.addEventListener('click', () => onPick(value));
                el.appendChild(b);
                return { b, value, deg: i * 30 - 90 };
            });
            return (value) => nodes.forEach((n) => {
                const on = n.value === value;
                n.b.classList.toggle('bg-blue-600', on);
                n.b.classList.toggle('text-white', on);
                n.b.classList.toggle('z-10', on);
                if (on) { hand.style.width = (R - 14) + 'px'; hand.style.transform = `rotate(${n.deg}deg)`; }
            });
        }

        document.querySelectorAll('[data-time-picker]').forEach((box) => {
            const hidden = box.querySelector('input[type="hidden"]');
            const label = box.querySelector('[data-tp-label]');
            const modal = box.querySelector('[data-tp-modal]');
            const dispH = box.querySelector('[data-tp-disp-h]');
            const dispM = box.querySelector('[data-tp-disp-m]');
            const err = box.querySelector('[data-tp-error]');
            const hint = box.querySelector('[data-tp-hint]');
            let h12 = null, min = null, ap = 'AM';

            const setFromValue = () => {
                const m = /^(\d{2}):(\d{2})/.exec(hidden.value);
                if (m) { const h = +m[1]; ap = h >= 12 ? 'PM' : 'AM'; h12 = h % 12 === 0 ? 12 : h % 12; min = pad(+m[2]); } else { h12 = null; min = null; ap = 'AM'; }
            };
            const paint = () => {
                dispH.textContent = h12 === null ? '00' : pad(h12);
                dispM.textContent = min === null ? '00' : min;
                [dispH, dispM].forEach((d, i) => d.classList.toggle('text-slate-300', (i === 0 ? h12 : min) === null));
                paintH(h12 === null ? null : String(h12));
                paintM(min);
                box.querySelectorAll('[data-tp-ap]').forEach((b) => {
                    const on = b.dataset.tpAp === ap;
                    b.classList.toggle('bg-blue-600', on); b.classList.toggle('text-white', on);
                    b.classList.toggle('bg-slate-100', !on); b.classList.toggle('text-slate-600', !on);
                });
            };
            const paintH = buildDial(box.querySelector('[data-tp-dial="h"]'),
                [12, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11].map((n) => ({ label: n, value: String(n) })),
                (v) => { h12 = +v; err.classList.add('hidden'); paint(); });
            const paintM = buildDial(box.querySelector('[data-tp-dial="m"]'),
                Array.from({ length: 12 }, (_, i) => ({ label: pad(i * 5), value: pad(i * 5) })),
                (v) => { min = v; err.classList.add('hidden'); paint(); });

            const open = () => { setFromValue(); paint(); err.classList.add('hidden'); modal.classList.remove('hidden'); };
            const close = () => modal.classList.add('hidden');
            const apply = () => {
                if (h12 === null || min === null) { err.classList.remove('hidden'); return; }
                const h24 = (h12 % 12) + (ap === 'PM' ? 12 : 0);
                hidden.value = `${pad(h24)}:${min}`;
                label.textContent = hidden.value;
                label.classList.remove('text-slate-400'); label.classList.add('text-slate-800');
                hint.classList.remove('text-rose-600'); hint.classList.add('text-slate-400');
                close();
            };

            box.querySelector('[data-tp-open]').addEventListener('click', open);
            box.querySelector('[data-tp-cancel]').addEventListener('click', close);
            box.querySelector('[data-tp-apply]').addEventListener('click', apply);
            box.querySelectorAll('[data-tp-ap]').forEach((b) => b.addEventListener('click', () => { ap = b.dataset.tpAp; paint(); }));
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

        // Modal tambah trip.
        const quickModal = document.getElementById('modalQuickTrip');
        document.querySelectorAll('[data-quick-close]').forEach((b) => b.addEventListener('click', () => quickModal.classList.add('hidden')));
        quickModal?.addEventListener('click', (e) => { if (e.target === quickModal) quickModal.classList.add('hidden'); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') quickModal?.classList.add('hidden'); });
    })();
</script>
