<x-admin-layout :title="'Monitoring Armada Jeep (' . $totalJeepsCount . ' Unit) | Jeep Wukirsari'">

    <!-- Header Banner -->
    <x-admin.header title="Monitoring Armada Jeep & Driver" subtitle="Admin memantau kesiapan armada Jeep, ketersediaan pangkalan, serta status operasional driver Paguyuban.">
        <x-slot:actions>
            <button type="button" onclick="openAddJeepModal()" class="btn-sm inline-flex items-center gap-1.5 px-3.5 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-sm hover:shadow transition-all cursor-pointer active:scale-95">
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Kendaraan</span>
            </button>
        </x-slot:actions>
    </x-admin.header>

    <main class="p-4 sm:p-8 space-y-5 sm:space-y-7 flex-1">

        <!-- 3 KARTU RINGKASAN: JUMLAH KENDARAAN, DRIVER AKTIF, DRIVER NONAKTIF -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 md:gap-5">
            <x-stat-card label="Jumlah Kendaraan" :value="$totalJeepsCount" unit="Unit" subtext="Total Armada Paguyuban" icon="car" />
            <x-stat-card label="Driver Aktif" :value="$activeDriversCount" unit="Driver" subtext="Siap ditugaskan" icon="user" iconWrapper="bg-emerald-100 text-emerald-800" />
            <x-stat-card label="Driver Nonaktif" :value="$inactiveDriversCount" unit="Driver" subtext="Nonaktif / Libur" icon="users" iconWrapper="bg-amber-100 text-amber-800" />
        </div>

        <!-- PANEL: PEMAKAIAN ARMADA PER SESI (SINKRON DENGAN BOOKING) -->
        <div class="bg-white rounded-2xl border border-wukirsari-border/80 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-slate-50 to-white">
                <div>
                    <h2 class="text-base font-bold text-merapiText-primary font-display">Pemakaian Armada per Sesi</h2>
                    <p class="text-xs text-merapiText-secondary mt-0.5" id="quotaSub">Data langsung dari sistem booking. Berkurang otomatis saat ada pesanan.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="quotaPrev" class="w-10 h-10 sm:w-8 sm:h-8 rounded-xl bg-white border border-wukirsari-border hover:bg-wukirsari-sage inline-flex items-center justify-center cursor-pointer text-merapiText-primary" aria-label="Tanggal Sebelumnya">
                        <svg class="w-4 h-4 -translate-x-px shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <input type="date" id="quotaDate" aria-label="Tanggal Kuota Armada" class="px-3 py-1.5 rounded-xl border border-wukirsari-border text-xs font-bold text-merapiText-primary tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                    <button type="button" id="quotaNext" class="w-10 h-10 sm:w-8 sm:h-8 rounded-xl bg-white border border-wukirsari-border hover:bg-wukirsari-sage inline-flex items-center justify-center cursor-pointer text-merapiText-primary" aria-label="Tanggal Berikutnya">
                        <svg class="w-4 h-4 translate-x-px shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <button type="button" id="quotaToday" class="px-3 py-1.5 rounded-xl bg-white border border-wukirsari-border hover:bg-wukirsari-sage text-xs font-bold text-merapiText-primary cursor-pointer">Hari Ini</button>
                </div>
            </div>
            <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 tabular-nums" id="quotaGrid">
                <div class="col-span-full text-xs text-merapiText-muted">Memuat data kuota...</div>
            </div>
        </div>

        <!-- PANEL: MONITORING DRIVER PAGUYUBAN (1 BAGIAN DENGAN 2 KOLOM) -->
        <div class="bg-white rounded-2xl border border-wukirsari-border/80 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-slate-50 to-white">
                <div>
                    <h2 class="text-base font-bold text-merapiText-primary font-display tabular-nums">Status & Kesiapan Driver ({{ $totalDriversCount }} Driver)</h2>
                    <p class="text-xs text-merapiText-secondary mt-0.5">Daftar driver yang siap ditugaskan melayani wisatawan dan driver yang sedang libur/tidak aktif.</p>
                </div>
            </div>

            <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- KOLOM 1: DAFTAR DRIVER YANG AKTIF (SEBELAH KIRI) -->
                <div class="bg-[#F8FAF9] rounded-3xl border border-emerald-200/80 p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-emerald-200/70">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                <h3 class="text-sm font-extrabold text-merapiText-primary tracking-tight font-display">Daftar Driver yang Aktif</h3>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold font-display tabular-nums tracking-wide tabular-nums">{{ $activeDriversCount }}</span>
                            </div>
                        </div>

                        <div class="space-y-2 tabular-nums">
                            @forelse($activeDrivers as $index => $d)
                            <div class="flex items-center justify-between p-3 rounded bg-white border border-wukirsari-border/90 hover:border-emerald-300 hover:shadow-xs transition-all">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <span class="font-bold text-merapiText-primary text-xs sm:text-sm block capitalize truncate">
                                            {{ $d->full_name }}
                                        </span>
                                        <span class="text-xs text-merapiText-muted block font-display tabular-nums tracking-wide">
                                            ID: #DRV-{{ str_pad($d->id, 2, '0', STR_PAD_LEFT) }} @if($d->license_number) &bull; {{ $d->license_number }} @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form action="{{ route('admin.drivers.status', $d->id) }}" method="POST" class="inline"
                                          data-confirm-title="Nonaktifkan Driver"
                                          data-confirm-message="Ubah status driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> menjadi <strong class='text-amber-700 font-bold'>TIDAK AKTIF</strong>? Driver sementara tidak akan dialokasikan ke booking."
                                          data-confirm-type="warning"
                                          data-confirm-text="Ya, Nonaktifkan"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        <x-action-button type="edit" icon="pause" as="submit" title="Nonaktifkan driver" aria-label="Nonaktifkan driver" />
                                    </form>
                                    <div class="relative" data-driver-kebab>
                                        <button type="button" onclick="toggleDriverMenu(this)" aria-label="Menu aksi lainnya untuk {{ $d->full_name }}" aria-haspopup="menu" aria-expanded="false" class="w-10 h-10 sm:w-8 sm:h-8 rounded-xl border border-wukirsari-border bg-white text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-cream inline-flex items-center justify-center transition cursor-pointer">
                                            <x-icon name="dots-vertical" class="w-4 h-4 shrink-0" />
                                        </button>
                                        <div role="menu" class="hidden absolute right-0 mt-1.5 w-40 rounded-xl bg-white border border-wukirsari-border shadow-lg py-1 z-30">
                                            <form action="{{ route('admin.drivers.destroy', $d->id) }}" method="POST"
                                                  data-confirm-title="Hapus Driver"
                                                  data-confirm-message="Apakah Anda yakin ingin menghapus data driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> secara permanen dari sistem?"
                                                  data-confirm-type="danger"
                                                  data-confirm-text="Ya, Hapus Driver"
                                                  data-confirm-cancel="Batal">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" role="menuitem" class="w-full min-h-10 sm:min-h-0 px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50 inline-flex items-center gap-2 transition cursor-pointer">
                                                    <x-icon name="trash" class="w-3.5 h-3.5 shrink-0" />
                                                    <span>Hapus Driver</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <div class="p-6 text-center text-merapiText-muted text-xs italic">
                                Tidak ada driver aktif saat ini.
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- KOLOM 2: DAFTAR DRIVER YANG TIDAK AKTIF (SEBELAH KANAN) -->
                <div class="bg-wukirsari-cream rounded-3xl border border-wukirsari-border p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-wukirsari-border">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                <h3 class="text-sm font-extrabold text-merapiText-primary tracking-tight font-display">Daftar Driver yang Tidak Aktif</h3>
                                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-merapiText-primary text-xs font-bold font-display tabular-nums tracking-wide tabular-nums">{{ $inactiveDriversCount }}</span>
                            </div>
                        </div>

                        <div class="space-y-2 tabular-nums">
                            @forelse($inactiveDrivers as $index => $d)
                            <div class="flex items-center justify-between p-3 rounded bg-white border border-wukirsari-border/90 hover:border-wukirsari-border transition-all">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-6 h-6 rounded-full bg-wukirsari-sage text-merapiText-secondary font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <span class="font-bold text-merapiText-primary text-xs sm:text-sm block capitalize truncate">
                                            {{ $d->full_name }}
                                        </span>
                                        <span class="text-xs text-merapiText-muted block font-display tabular-nums tracking-wide">
                                            ID: #DRV-{{ str_pad($d->id, 2, '0', STR_PAD_LEFT) }} @if($d->license_number) &bull; {{ $d->license_number }} @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form action="{{ route('admin.drivers.status', $d->id) }}" method="POST" class="inline"
                                          data-confirm-title="Aktifkan Kembali Driver"
                                          data-confirm-message="Aktifkan kembali driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> untuk jadwal rotasi penugasan armada?"
                                          data-confirm-type="success"
                                          data-confirm-text="Ya, Aktifkan"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        <x-action-button type="toggle" icon="check" as="submit" title="Aktifkan driver" aria-label="Aktifkan driver" />
                                    </form>
                                    <div class="relative" data-driver-kebab>
                                        <button type="button" onclick="toggleDriverMenu(this)" aria-label="Menu aksi lainnya untuk {{ $d->full_name }}" aria-haspopup="menu" aria-expanded="false" class="w-10 h-10 sm:w-8 sm:h-8 rounded-xl border border-wukirsari-border bg-white text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-cream inline-flex items-center justify-center transition cursor-pointer">
                                            <x-icon name="dots-vertical" class="w-4 h-4 shrink-0" />
                                        </button>
                                        <div role="menu" class="hidden absolute right-0 mt-1.5 w-40 rounded-xl bg-white border border-wukirsari-border shadow-lg py-1 z-30">
                                            <form action="{{ route('admin.drivers.destroy', $d->id) }}" method="POST"
                                                  data-confirm-title="Hapus Driver"
                                                  data-confirm-message="Apakah Anda yakin ingin menghapus data driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> secara permanen dari sistem?"
                                                  data-confirm-type="danger"
                                                  data-confirm-text="Ya, Hapus Driver"
                                                  data-confirm-cancel="Batal">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" role="menuitem" class="w-full min-h-10 sm:min-h-0 px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50 inline-flex items-center gap-2 transition cursor-pointer">
                                                    <x-icon name="trash" class="w-3.5 h-3.5 shrink-0" />
                                                    <span>Hapus Driver</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <div class="p-6 text-center text-merapiText-muted text-xs italic">
                                Semua driver saat ini berstatus aktif.
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- MODAL: TAMBAH KENDARAAN / ARMADA JEEP BARU -->
    @php
        $nextJeepNo = $totalJeepsCount + 1;
    @endphp
    <div id="modalAddJeep" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden transition-opacity duration-200 select-none">
        <div id="modalAddJeepCard" class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-wukirsari-border transform transition-all duration-200 scale-95 opacity-0">
            <form action="{{ route('admin.jeeps.store') }}" method="POST">
                @csrf
                <!-- Modal Header -->
                <div class="p-5 sm:p-6 border-b border-wukirsari-border flex items-center justify-between bg-wukirsari-cream/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shadow-xs">
                            <x-icon name="car" class="w-5 h-5 text-emerald-700" />
                        </div>
                        <div>
                            <h2 class="font-extrabold text-merapiText-primary text-base font-display">Tambah Kendaraan Baru</h2>
                            <p class="text-xs text-merapiText-secondary">Nomor plat / unit diurutkan otomatis dari 1</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeAddJeepModal()" class="w-8 h-8 rounded-full hover:bg-slate-200 text-merapiText-muted hover:text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors shrink-0" aria-label="Tutup Modal">
                        <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                    </button>
                </div>

                <!-- Modal Body Form -->
                <div class="p-6 space-y-4 text-xs">
                    <!-- 1. Nomor Armada / Plat -->
                    <div>
                        <label for="jeep_plate_number" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Nomor Armada / Plat (Urut dari 1) <span class="text-rose-700">*</span>
                        </label>
                        <input type="text" name="plate_number" id="jeep_plate_number" value="{{ $nextJeepNo }}" oninput="syncJeepName()" placeholder="Contoh: {{ $nextJeepNo }}" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-display tabular-nums tracking-wide font-bold tracking-wider focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Otomatis urut mulai dari nomor 1.</span>
                    </div>

                    <!-- 2. Nama Driver Baru (Ketik Manual) -->
                    <div>
                        <label for="jeep_driver_name" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Nama Lengkap Driver Baru <span class="text-rose-700">*</span>
                        </label>
                        <input type="text" name="driver_name" id="jeep_driver_name" required oninput="syncJeepName()" placeholder="Contoh: Budi Santoso" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Nama driver yang diketik akan otomatis ditambahkan ke daftar driver paguyuban.</span>
                    </div>

                    <!-- 3. Nomor Telepon / WhatsApp Driver -->
                    <div>
                        <label for="jeep_driver_phone" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Nomor Telepon / WhatsApp Driver <span class="text-merapiText-muted font-normal">(Opsional)</span>
                        </label>
                        <input type="text" name="driver_phone" id="jeep_driver_phone" placeholder="Contoh: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <!-- 4. Format Nama / Identitas Kendaraan -->
                    <div>
                        <label for="jeep_model_name" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Format Nama / Identitas Armada
                        </label>
                        <input type="text" name="model_name" id="jeep_model_name" value="Jeep #{{ $nextJeepNo }}" required placeholder="Contoh: Jeep #{{ $nextJeepNo }} (Nama Driver)" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-wukirsari-cream text-xs text-merapiText-primary font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Otomatis terformat menjadi Jeep #{{ $nextJeepNo }} (Nama Driver).</span>
                    </div>

                    <!-- 5. Status Awal -->
                    <div>
                        <label for="jeep_status" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Status Awal Operasional <span class="text-rose-700">*</span>
                        </label>
                        <select name="status" id="jeep_status" required class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                            <option value="READY" selected>● TERSEDIA (Armada & Driver Langsung Siap Jalan)</option>
                            <option value="MAINTENANCE">● TIDAK TERSEDIA (Sedang Servis / Libur)</option>
                        </select>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-5 sm:p-6 border-t border-wukirsari-border bg-wukirsari-cream flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeAddJeepModal()" class="px-4 py-2.5 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary font-bold text-xs transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-xs hover:shadow transition-all cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan Kendaraan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SCRIPT MODAL ADD JEEP -->
    <x-slot:scripts>
        <script>
            function syncJeepName() {
                const numInput = document.getElementById('jeep_plate_number');
                const driverInput = document.getElementById('jeep_driver_name');
                const modelInput = document.getElementById('jeep_model_name');

                const num = numInput ? (numInput.value.trim() || '{{ $nextJeepNo }}') : '{{ $nextJeepNo }}';
                const driver = driverInput ? driverInput.value.trim() : '';

                if (driver) {
                    modelInput.value = 'Jeep #' + num + ' (' + driver + ')';
                } else {
                    modelInput.value = 'Jeep #' + num;
                }
            }

            function openAddJeepModal() {
                const modal = document.getElementById('modalAddJeep');
                const card = document.getElementById('modalAddJeepCard');
                if (!modal) return;
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    card.classList.remove('scale-95', 'opacity-0');
                    card.classList.add('scale-100', 'opacity-100');
                    document.getElementById('jeep_driver_name')?.focus();
                });
            }

            function closeAddJeepModal() {
                const modal = document.getElementById('modalAddJeep');
                const card = document.getElementById('modalAddJeepCard');
                if (!modal) return;
                card.classList.remove('scale-100', 'opacity-100');
                card.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 150);
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeAddJeepModal();
                }
            });

            const modalAddJeep = document.getElementById('modalAddJeep');
            if (modalAddJeep) {
                modalAddJeep.addEventListener('click', function(e) {
                    if (e.target === modalAddJeep) {
                        closeAddJeepModal();
                    }
                });
            }

            // Script Kuota Armada per Sesi
            (function () {
                const URL_AVAIL = "{{ route('booking.slot_availability') }}";
                const dateEl = document.getElementById('quotaDate');
                const grid   = document.getElementById('quotaGrid');
                const sub    = document.getElementById('quotaSub');

                if (!dateEl || !grid) return;

                const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
                const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                const fmt = s => {
                    const [y, m, d] = s.split('-').map(Number);
                    return new Date(y, m - 1, d).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                };

                dateEl.value = iso(new Date());

                async function load() {
                    const date = dateEl.value;
                    if (!date) return;
                    try {
                        const res = await fetch(`${URL_AVAIL}?trip_date=${encodeURIComponent(date)}&jeep_quantity=1`, { cache: 'no-store' });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (date !== dateEl.value || !Array.isArray(data.slots)) return;

                        if (sub) sub.textContent = 'Jadwal ' + fmt(date) + ' • diperbarui ' + new Date().toLocaleTimeString('id-ID');

                        grid.innerHTML = data.slots.map(s => {
                            const max    = Number(s.max_jeeps ?? 0);
                            const booked = Number(s.booked_jeeps ?? 0);
                            const sisa   = Math.max(typeof s.remaining === 'number' ? s.remaining : max - booked, 0);
                            const pct    = max > 0 ? Math.min(Math.round(booked / max * 100), 100) : 0;
                            const full   = sisa <= 0;
                            const bar    = full ? 'bg-rose-500' : (booked > 0 ? 'bg-amber-500' : 'bg-emerald-500');
                            const box    = full ? 'border-rose-200 bg-rose-50/50'
                                         : booked > 0 ? 'border-amber-300 bg-amber-50'
                                         : 'border-wukirsari-border bg-white';
                            return `
                            <div class="p-4 rounded-2xl border ${box} space-y-3 ${s.passed ? 'bg-wukirsari-cream' : ''}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-sm text-merapiText-primary">${esc(s.label)}</span>
                                    ${s.passed ? '<span class="text-xs font-bold text-merapiText-secondary">Sudah lewat</span>'
                                      : full ? '<span class="text-xs font-bold text-rose-700">PENUH</span>' : ''}
                                </div>
                                <div class="h-2 rounded-full bg-wukirsari-sage overflow-hidden">
                                    <div class="h-full ${bar} transition-all" style="width:${pct}%"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-center">
                                    <div><span class="block text-lg font-extrabold text-merapiText-primary">${max}</span><span class="text-xs text-merapiText-secondary">Kuota</span></div>
                                    <div><span class="block text-lg font-extrabold text-amber-700">${booked}</span><span class="text-xs text-merapiText-secondary">Dipesan</span></div>
                                    <div><span class="block text-lg font-extrabold ${full ? 'text-rose-700' : 'text-emerald-700'}">${sisa}</span><span class="text-xs text-merapiText-secondary">Sisa</span></div>
                                </div>
                            </div>`;
                        }).join('') || '<div class="col-span-full text-xs text-merapiText-muted">Tidak ada sesi.</div>';
                    } catch (e) { /* abaikan error jaringan */ }
                }

                const shift = n => {
                    const [y, m, d] = dateEl.value.split('-').map(Number);
                    dateEl.value = iso(new Date(y, m - 1, d + n));
                    load();
                };
                const prevBtn = document.getElementById('quotaPrev');
                const nextBtn = document.getElementById('quotaNext');
                const todayBtn = document.getElementById('quotaToday');
                if (prevBtn) prevBtn.onclick = () => shift(-1);
                if (nextBtn) nextBtn.onclick = () => shift(1);
                if (todayBtn) todayBtn.onclick = () => { dateEl.value = iso(new Date()); load(); };
                dateEl.addEventListener('change', load);

                load();
                setInterval(() => { if (document.visibilityState === 'visible') load(); }, 15000);
            })();

            function toggleDriverMenu(btn) {
                const wrap = btn.closest('[data-driver-kebab]');
                const menu = wrap?.querySelector('[role="menu"]');
                if (!menu) return;
                const willOpen = menu.classList.contains('hidden');
                document.querySelectorAll('[data-driver-kebab] [role="menu"]').forEach(m => m.classList.add('hidden'));
                document.querySelectorAll('[data-driver-kebab] button[aria-expanded]').forEach(b => b.setAttribute('aria-expanded', 'false'));
                if (willOpen) {
                    menu.classList.remove('hidden');
                    btn.setAttribute('aria-expanded', 'true');
                }
            }
            document.addEventListener('click', (e) => {
                if (!e.target.closest('[data-driver-kebab]')) {
                    document.querySelectorAll('[data-driver-kebab] [role="menu"]').forEach(m => m.classList.add('hidden'));
                    document.querySelectorAll('[data-driver-kebab] button[aria-expanded]').forEach(b => b.setAttribute('aria-expanded', 'false'));
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    document.querySelectorAll('[data-driver-kebab] [role="menu"]').forEach(m => m.classList.add('hidden'));
                    document.querySelectorAll('[data-driver-kebab] button[aria-expanded]').forEach(b => b.setAttribute('aria-expanded', 'false'));
                }
            });
        </script>
    </x-slot:scripts>

</x-admin-layout>
