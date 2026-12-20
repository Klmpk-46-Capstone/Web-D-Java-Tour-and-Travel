<script>
    (function () {
        // Pemilih jam: gabungkan jam & menit ke input hidden.
        document.querySelectorAll('[data-time-picker]').forEach((box) => {
            const h = box.querySelector('[data-tp="h"]');
            const m = box.querySelector('[data-tp="m"]');
            const hidden = box.querySelector('input[type="hidden"]');
            const sync = () => {
                hidden.value = (h.value !== '' && m.value !== '') ? `${h.value}:${m.value}` : '';
                [h, m].forEach((el) => el.classList.toggle('text-slate-400', el.value === ''));
            };
            h.addEventListener('change', () => { if (m.value === '') m.value = '00'; sync(); });
            m.addEventListener('change', () => { if (h.value === '') h.value = '00'; sync(); });
            sync();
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
