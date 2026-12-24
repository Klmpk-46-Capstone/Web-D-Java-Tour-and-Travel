                @if ($selectedPrivateBooking)
                    @php
                        $pb = $selectedPrivateBooking;
                        $pStatus = $pb->private_schedule_status ?: \App\Models\Booking::PRIVATE_SCHEDULE_PENDING;
                        $isScheduleApproved = $pb->isPrivateScheduleApproved();
                        $effectiveStatus = $isScheduleApproved
                            ? \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED
                            : old('private_schedule_status', $pStatus);
                        $todayWib = now('Asia/Jakarta')->toDateString();
                        $selectedDepValue = old('private_departure_date', $pb->private_departure_date?->format('Y-m-d'));
                        $selectedRetValue = old('private_return_date', ($pb->private_return_date ?? $pb->private_departure_date)?->format('Y-m-d'));
                        $returnMinDate = ($selectedDepValue && $selectedDepValue > $todayWib) ? $selectedDepValue : $todayWib;
                        $waUrl = $pb->whatsappDiscussionUrl();
                    @endphp

                    <div class="flex items-start gap-3 rounded-2xl border border-teal-600/20 bg-teal-50/60 p-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-700 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-md bg-teal-700 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white">Private Trip</span>
                                    <span class="text-[10px] font-extrabold tracking-wider text-teal-800">{{ $pb->booking_code }}</span>
                                </div>
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ring-1 {{ $privateStatusTone[$pStatus] ?? $privateStatusTone[\App\Models\Booking::PRIVATE_SCHEDULE_PENDING] }}">
                                    {{ $pb->private_schedule_status_label }}
                                </span>
                            </div>
                            <h3 class="mt-1.5 text-sm font-extrabold leading-snug text-slate-900">{{ $pb->package->name ?? 'Private Trip' }}</h3>
                            <p class="mt-0.5 text-[11px] font-semibold text-slate-600">
                                Pemesan: {{ $pb->customer_name }} · {{ $pb->pax }} Peserta
                                @if ($pb->include_tour_guide)
                                    <span class="ml-1 inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-800">+ Tour Guide</span>
                                @else
                                    <span class="ml-1 inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600">Include Driver</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Ringkasan Info Customer & Komunikasi WhatsApp --}}
                    <div class="mt-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-2.5">
                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Kontak Customer</p>
                                <p class="mt-0.5 font-bold text-slate-800">{{ $pb->customer_phone ?: '-' }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $pb->customer_email }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Pembayaran &amp; Total</p>
                                <p class="mt-0.5 font-extrabold text-slate-900">{{ $pb->formatted_total_price }}</p>
                                <p class="text-[11px] font-semibold text-slate-500 uppercase">Status: {{ $pb->payment_status }}</p>
                            </div>
                        </div>

                        @if ($pb->pickup_location)
                            <div class="border-t border-slate-200/80 pt-2 text-[11px] text-slate-600">
                                <span class="font-bold text-slate-700">Penjemputan:</span> {{ $pb->pickup_location }}
                            </div>
                        @endif

                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                               class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-700">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.484.813 3.141 1.234 4.75 1.234 5.516 0 9.969-4.453 9.969-9.969s-4.453-9.969-9.969-9.969zm5.813 14.125c-.25.703-1.453 1.344-2 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.328-1.766-.656-3.094-1.344-5.109-4.469-5.266-4.672-.156-.203-1.25-1.672-1.25-3.188 0-1.516.797-2.266 1.078-2.578.281-.313.609-.391.813-.391.203 0 .406.016.578.016.188 0 .438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.344-.313.531-.156.188-.328.422-.469.563-.156.156-.313.328-.141.641.172.313.781 1.297 1.672 2.094 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.781-.906.984-1.219.203-.313.422-.266.703-.156.281.109 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg>
                                Diskusi Jadwal via WhatsApp ({{ $pb->customer_phone }})
                            </a>
                        @endif
                    </div>

                    <form action="{{ route('admin.trips.private.update', $pb) }}" method="POST" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="{{ $labelCls }}">Status Persetujuan Jadwal (ACC / Diskusi)</label>
                            <div class="grid grid-cols-1 gap-2">
                                <label class="flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer transition {{ $effectiveStatus === \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED ? 'border-emerald-500 bg-emerald-50/70' : 'border-slate-200 hover:bg-slate-50' }}">
                                    <input type="radio" name="private_schedule_status" value="{{ \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED }}"
                                           @checked($effectiveStatus === \App\Models\Booking::PRIVATE_SCHEDULE_APPROVED)
                                           class="mt-0.5 h-4 w-4 text-emerald-600 focus:ring-emerald-600">
                                    <div>
                                        <p class="text-xs font-extrabold text-slate-900">ACC (Jadwal Disetujui)</p>
                                        <p class="text-[11px] text-slate-500">Jadwal keberangkatan &amp; kepulangan customer disetujui dan siap dijalankan.</p>
                                    </div>
                                </label>

                                <label class="flex items-start gap-2.5 rounded-xl border p-3 transition {{ $isScheduleApproved ? 'border-slate-200 bg-slate-100/80 opacity-60 cursor-not-allowed select-none' : ($effectiveStatus === \App\Models\Booking::PRIVATE_SCHEDULE_PENDING ? 'border-amber-500 bg-amber-50/70 cursor-pointer' : 'border-slate-200 hover:bg-slate-50 cursor-pointer') }}">
                                    <input type="radio" name="private_schedule_status" value="{{ \App\Models\Booking::PRIVATE_SCHEDULE_PENDING }}"
                                           @checked(! $isScheduleApproved && $effectiveStatus === \App\Models\Booking::PRIVATE_SCHEDULE_PENDING)
                                           @disabled($isScheduleApproved)
                                           class="mt-0.5 h-4 w-4 text-amber-600 focus:ring-amber-600 disabled:cursor-not-allowed">
                                    <div>
                                        <p class="text-xs font-extrabold text-slate-900">Belum ACC / Perlu Diskusi Jadwal</p>
                                        <p class="text-[11px] text-slate-500">Bukan penolakan pesanan. Tandai jika waktu trip perlu didiskusikan atau dijadwalkan ulang bersama customer.</p>
                                    </div>
                                </label>
                            </div>
                            @if ($isScheduleApproved)
                                <p class="mt-1.5 text-[11px] font-semibold text-emerald-700">
                                    Jadwal sudah di-ACC dan terkunci permanen sehingga tidak dapat dikembalikan ke status Belum ACC.
                                </p>
                            @endif
                            @error('private_schedule_status')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="p_dep" class="{{ $labelCls }}">Tanggal Berangkat</label>
                                <input id="p_dep" type="date" name="private_departure_date"
                                       value="{{ $selectedDepValue }}"
                                       min="{{ $todayWib }}"
                                       data-today="{{ $todayWib }}"
                                       required class="{{ $inputCls }}">
                                @error('private_departure_date')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="p_ret" class="{{ $labelCls }}">Tanggal Kembali</label>
                                <input id="p_ret" type="date" name="private_return_date"
                                       value="{{ $selectedRetValue }}"
                                       min="{{ $returnMinDate }}"
                                       data-today="{{ $todayWib }}"
                                       required class="{{ $inputCls }}">
                                @error('private_return_date')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <p class="-mt-2 text-[10px] text-slate-400">
                            Sesuaikan tanggal keberangkatan &amp; kepulangan di atas apabila sudah ada kesepakatan waktu baru dengan customer sebelum klik ACC.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="p_vehicle" class="{{ $labelCls }}">Armada Terjadwal</label>
                                <select id="p_vehicle" name="vehicle_id" class="{{ $inputCls }}">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}" @selected((int) old('vehicle_id', $pb->vehicle_id) === $v->id)>{{ $v->name }} ({{ $v->seats }} kursi)</option>
                                    @endforeach
                                </select>
                                @error('vehicle_id')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="p_driver" class="{{ $labelCls }}">Driver / Tour Leader</label>
                                <input id="p_driver" type="text" name="driver_name" maxlength="120" placeholder="Nama driver" value="{{ old('driver_name', $pb->driver_name ?? '') }}" class="{{ $inputCls }}">
                                @error('driver_name')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="p_vehicle_unit" class="{{ $labelCls }}">Plat Unit <span class="font-normal text-slate-400">(opsional)</span></label>
                            <select id="p_vehicle_unit" name="vehicle_unit_id" class="{{ $inputCls }}">
                                <option value="">Otomatis pilih unit bebas</option>
                                @foreach ($vehicleUnits as $unit)
                                    <option
                                        value="{{ $unit->id }}"
                                        data-vehicle-id="{{ $unit->vehicle_id }}"
                                        @selected((int) old('vehicle_unit_id', $pb->vehicle_unit_id) === $unit->id)
                                    >{{ $unit->plate_number }} &middot; {{ $unit->vehicle?->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">
                                Kosongkan agar sistem memilih unit bebas secara otomatis. Pilih plat hanya jika ingin override.
                            </p>
                            @error('vehicle_unit_id')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">Catatan / Pesan Diskusi Jadwal untuk Customer</label>
                            <textarea name="private_schedule_notes" rows="3"
                                      placeholder="Tulis alasan penyesuaian waktu, usulan tanggal alternatif, atau konfirmasi kesiapan jadwal..."
                                      class="{{ $inputCls }}">{{ old('private_schedule_notes', $pb->private_schedule_notes) }}</textarea>
                        </div>

                        @if ($pb->private_schedule_reviewed_at)
                            <p class="text-[11px] text-slate-400">
                                Terakhir ditinjau oleh <span class="font-bold text-slate-600">{{ $pb->scheduleReviewer?->name ?? 'Admin' }}</span>
                                pada {{ $pb->private_schedule_reviewed_at->translatedFormat('d M Y, H:i') }} WIB.
                            </p>
                        @endif

                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Simpan Status &amp; Jadwal Private Trip
                        </button>
                    </form>
                @elseif ($selectedTrip)
                    @php
                        $t = $selectedTrip;
                        $tripCode = 'TRIP-' . $t->departure_date->format('Ymd') . '-' . str_pad($t->id, 2, '0', STR_PAD_LEFT);
                    @endphp

                    <div class="flex items-start gap-3 rounded-2xl border border-teal-600/15 bg-teal-50/60 p-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-700 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 22V4a1 1 0 011-1h14l-3 5 3 5H5"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-md bg-teal-700 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white">Sharing Trip</span>
                                    <span class="text-[10px] font-extrabold tracking-wider text-teal-700">{{ $tripCode }}</span>
                                </div>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1 {{ $statusTone[$t->status] ?? $statusTone['available'] }}">{{ $t->status_label }}</span>
                            </div>
                            <h3 class="mt-1 text-sm font-extrabold leading-snug text-slate-900">{{ $t->package->name ?? 'Trip Khusus' }}</h3>
                            <p class="text-[11px] text-slate-500">{{ $t->batch_name }}</p>
                        </div>
                    </div>

                    <form action="{{ route('admin.trips.update', $t) }}" method="POST" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="f_package" class="{{ $labelCls }}">Rute Ekspedisi (Paket)</label>
                            <select id="f_package" name="package_id" required class="{{ $inputCls }}">
                                @foreach ($packages as $p)
                                    <option value="{{ $p->id }}" data-days="{{ $p->durationInDays() }}" data-duration="{{ $p->duration }}" @selected((int) old('package_id', $t->package_id) === $p->id)>{{ $p->name }} ({{ $p->duration }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="f_batch" class="{{ $labelCls }}">Nama Batch</label>
                            <input id="f_batch" type="text" name="batch_name" required maxlength="150" value="{{ old('batch_name', $t->batch_name) }}" class="{{ $inputCls }}">
                        </div>

                        <div class="space-y-1">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="f_dep" class="{{ $labelCls }}">Tanggal Berangkat</label>
                                    <input id="f_dep" type="date" name="departure_date" required value="{{ old('departure_date', $t->departure_date->format('Y-m-d')) }}" class="{{ $inputCls }}">
                                </div>
                                <div>
                                    <label for="f_ret" class="{{ $labelCls }}">Tanggal Kembali (Otomatis)</label>
                                    <input id="f_ret" type="date" name="return_date" value="{{ old('return_date', $t->return_date?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                                </div>
                            </div>
                            <p id="edit_duration_hint" class="text-[11px] font-semibold text-teal-700 pt-0.5"></p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f_time_h" class="{{ $labelCls }}">Jam Berangkat</label>
                                @include('admin.trips._time-picker', ['id' => 'f_time', 'value' => old('departure_time', $t->departure_time)])
                            </div>
                            <div>
                                <label for="f_quota" class="{{ $labelCls }}">Kuota Kursi (Pax)</label>
                                <input id="f_quota" type="number" name="quota" required min="1" max="500" value="{{ old('quota', $t->quota) }}" class="{{ $inputCls }}">
                            </div>
                        </div>

                        <div>
                            <label for="f_meeting" class="{{ $labelCls }}">Titik Kumpul</label>
                            <input id="f_meeting" type="text" name="meeting_point" maxlength="200" placeholder="Cth: Terminal 1 Bandara Juanda (Gate 2B)" value="{{ old('meeting_point', $t->meeting_point) }}" class="{{ $inputCls }}">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="f_vehicle" class="{{ $labelCls }}">Armada Terjadwal</label>
                                <select id="f_vehicle" name="vehicle_id" class="{{ $inputCls }}">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}" @selected((int) old('vehicle_id', $t->vehicle_id) === $v->id)>{{ $v->name }} ({{ $v->seats }} kursi)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="f_driver" class="{{ $labelCls }}">Driver / Tour Leader</label>
                                <input id="f_driver" type="text" name="driver_name" maxlength="120" placeholder="Nama driver" value="{{ old('driver_name', $t->driver_name) }}" class="{{ $inputCls }}">
                            </div>
                        </div>

                        <div>
                            <label for="f_vehicle_unit" class="{{ $labelCls }}">Plat Unit <span class="font-normal text-slate-400">(opsional)</span></label>
                            <select id="f_vehicle_unit" name="vehicle_unit_id" class="{{ $inputCls }}">
                                <option value="">Otomatis pilih unit bebas</option>
                                @foreach ($vehicleUnits as $unit)
                                    <option
                                        value="{{ $unit->id }}"
                                        data-vehicle-id="{{ $unit->vehicle_id }}"
                                        @selected((int) old('vehicle_unit_id', $t->vehicle_unit_id) === $unit->id)
                                    >{{ $unit->plate_number }} &middot; {{ $unit->vehicle?->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">
                                Kosongkan agar sistem memilih unit bebas secara otomatis. Pilih plat hanya jika ingin override.
                            </p>
                            @error('vehicle_unit_id')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <span class="{{ $labelCls }} !mb-1">Harga Per Pax</span>
                                <span class="text-sm font-black text-slate-800">{{ $rp($selectedPrice) }}</span>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <span class="{{ $labelCls }} !mb-1">Total Nilai Paket</span>
                                <span class="text-sm font-black text-teal-800">{{ $rp($selectedTotal) }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $t->booked_seats }} pax terpesan</span>
                            </div>
                        </div>

                        <div>
                            <label for="f_status" class="{{ $labelCls }}">Status Operasional Trip</label>
                            <select id="f_status" name="status" class="{{ $inputCls }} font-bold">
                                @foreach ($statusLabels as $val => $label)
                                    <option value="{{ $val }}" @selected(old('status', $t->status) === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">Status Tersedia / Hampir Penuh / Penuh dihitung otomatis dari okupansi kursi.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Simpan Perubahan
                            </button>
                            <a href="{{ route('admin.manifest.index', ['trip_id' => $t->id]) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-teal-600/40 hover:text-teal-800">
                                Buka Manifes
                            </a>
                        </div>
                    </form>

                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <form action="{{ route('admin.trips.quick-add-batch') }}" method="POST">
                            @csrf
                            <input type="hidden" name="trip_id" value="{{ $t->id }}">
                            <button type="submit" class="text-[11px] font-extrabold text-teal-700 hover:text-teal-900 hover:underline cursor-pointer">+ Duplikat ke Pekan Depan</button>
                        </form>
                        <form action="{{ route('admin.trips.destroy', $t) }}" method="POST" onsubmit="return confirm('Hapus jadwal trip ini? Tindakan ini tidak dapat dibatalkan.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 transition cursor-pointer">Hapus Trip</button>
                        </form>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-xs text-slate-400">
                        Pilih trip pada kalender untuk melihat detail dan mengedit jadwalnya.
                    </div>
                @endif
