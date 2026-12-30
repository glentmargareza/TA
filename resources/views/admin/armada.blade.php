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
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-5">
            <x-stat-card label="Jumlah Kendaraan" :value="$totalJeepsCount" unit="Unit" subtext="Total Armada Paguyuban" icon="car" />
            <x-stat-card label="Driver Aktif" :value="$activeDriversCount" unit="Driver" subtext="Siap ditugaskan" icon="user" variant="emerald" />
            <x-stat-card class="col-span-2 sm:col-span-1" label="Driver Nonaktif" :value="$inactiveDriversCount" unit="Driver" subtext="Nonaktif / Libur" icon="users" variant="amber" />
        </div>

        <!-- PANEL: MONITORING DRIVER PAGUYUBAN (1 LAPIS KARTU, 2 TAB MOBILE / 2 KOLOM DESKTOP) -->
        <section class="bg-white rounded-2xl border border-wukirsari-border shadow-xs overflow-hidden">
            <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-wukirsari-cream/50">
                <h2 class="text-base font-bold text-merapiText-primary font-display tabular-nums">Status &amp; Kesiapan Driver ({{ $totalDriversCount }} Driver)</h2>
                <p class="text-xs text-merapiText-secondary mt-0.5">Daftar driver siap bertugas dan driver yang sedang libur atau tidak aktif.</p>
            </div>

            <!-- Tab Mobile & Tablet (< 1024px) -->
            <div role="tablist" aria-label="Filter status driver" class="flex lg:hidden border-b border-wukirsari-border bg-wukirsari-cream/30">
                <button type="button"
                        role="tab"
                        id="tab-drivers-active"
                        aria-selected="true"
                        aria-controls="panel-drivers-active"
                        tabindex="0"
                        data-driver-tab="active"
                        class="flex-1 min-h-11 px-3 py-2.5 text-xs font-bold border-b-2 border-emerald-700 text-emerald-800 bg-white inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap">
                    <span>Aktif</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold tabular-nums">{{ $activeDriversCount }}</span>
                </button>
                <button type="button"
                        role="tab"
                        id="tab-drivers-inactive"
                        aria-selected="false"
                        aria-controls="panel-drivers-inactive"
                        tabindex="-1"
                        data-driver-tab="inactive"
                        class="flex-1 min-h-11 px-3 py-2.5 text-xs font-bold border-b-2 border-transparent text-merapiText-secondary hover:text-merapiText-primary inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap">
                    <span>Tidak Aktif</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold tabular-nums">{{ $inactiveDriversCount }}</span>
                </button>
            </div>

            <div class="lg:grid lg:grid-cols-2 lg:divide-x lg:divide-wukirsari-border">
                <!-- KOLOM / TAB 1: DRIVER AKTIF -->
                <div id="panel-drivers-active" data-driver-panel="active" role="region" aria-labelledby="tab-drivers-active" class="min-w-0 lg:block">
                    <div class="hidden lg:flex items-center justify-between px-6 py-3 bg-wukirsari-cream/30 border-b border-wukirsari-border">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            <h3 class="text-sm font-bold text-merapiText-primary font-display">Driver Aktif</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold tabular-nums">{{ $activeDriversCount }}</span>
                    </div>

                    <div class="divide-y divide-wukirsari-border/70 tabular-nums">
                        @forelse($activeDrivers as $index => $d)
                        <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3 hover:bg-wukirsari-cream/40 transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ $index + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <span class="font-bold text-merapiText-primary text-sm block capitalize truncate">
                                        {{ $d->full_name }}
                                    </span>
                                    <span class="text-xs text-merapiText-muted block font-display tabular-nums tracking-wide truncate">
                                        #DRV-{{ str_pad($d->id, 2, '0', STR_PAD_LEFT) }}@if($d->license_number) &bull; {{ $d->license_number }}@endif
                                    </span>
                                </div>
                            </div>
                            <x-admin.action-group class="shrink-0">
                                <form action="{{ route('admin.drivers.status', $d->id) }}" method="POST" class="inline-flex"
                                      data-confirm-title="Nonaktifkan Driver"
                                      data-confirm-message="Ubah status driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> menjadi <strong class='text-amber-700 font-bold'>TIDAK AKTIF</strong>? Driver sementara tidak akan dialokasikan ke booking."
                                      data-confirm-type="warning"
                                      data-confirm-text="Ya, Nonaktifkan"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    <x-action-button type="edit" icon="pause" as="submit" title="Nonaktifkan {{ $d->full_name }}" aria-label="Nonaktifkan {{ $d->full_name }}" />
                                </form>
                                <form action="{{ route('admin.drivers.destroy', $d->id) }}" method="POST" class="inline-flex"
                                      data-confirm-title="Hapus Driver"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus data driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> secara permanen dari sistem?"
                                      data-confirm-type="danger"
                                      data-confirm-text="Ya, Hapus Driver"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    @method('DELETE')
                                    <x-action-button type="delete" as="submit" title="Hapus {{ $d->full_name }}" aria-label="Hapus driver {{ $d->full_name }}" />
                                </form>
                            </x-admin.action-group>
                        </div>
                        @empty
                        <x-empty-state
                            title="Belum ada driver aktif"
                            description="Aktifkan driver dari tab Tidak Aktif atau tambahkan kendaraan baru."
                            icon="user" />
                        @endforelse
                    </div>
                </div>

                <!-- KOLOM / TAB 2: DRIVER TIDAK AKTIF -->
                <div id="panel-drivers-inactive" data-driver-panel="inactive" role="region" aria-labelledby="tab-drivers-inactive" class="hidden lg:block min-w-0">
                    <div class="hidden lg:flex items-center justify-between px-6 py-3 bg-wukirsari-cream/30 border-b border-wukirsari-border">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-600" aria-hidden="true"></span>
                            <h3 class="text-sm font-bold text-merapiText-primary font-display">Driver Tidak Aktif</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold tabular-nums">{{ $inactiveDriversCount }}</span>
                    </div>

                    <div class="divide-y divide-wukirsari-border/70 tabular-nums">
                        @forelse($inactiveDrivers as $index => $d)
                        <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3 hover:bg-wukirsari-cream/40 transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-6 h-6 rounded-full bg-amber-100 text-amber-800 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ $index + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <span class="font-bold text-merapiText-primary text-sm block capitalize truncate">
                                        {{ $d->full_name }}
                                    </span>
                                    <span class="text-xs text-merapiText-muted block font-display tabular-nums tracking-wide truncate">
                                        #DRV-{{ str_pad($d->id, 2, '0', STR_PAD_LEFT) }}@if($d->license_number) &bull; {{ $d->license_number }}@endif
                                    </span>
                                </div>
                            </div>
                            <x-admin.action-group class="shrink-0">
                                <form action="{{ route('admin.drivers.status', $d->id) }}" method="POST" class="inline-flex"
                                      data-confirm-title="Aktifkan Kembali Driver"
                                      data-confirm-message="Aktifkan kembali driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> untuk jadwal rotasi penugasan armada?"
                                      data-confirm-type="success"
                                      data-confirm-text="Ya, Aktifkan"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    <x-action-button type="toggle" icon="check" as="submit" title="Aktifkan {{ $d->full_name }}" aria-label="Aktifkan {{ $d->full_name }}" />
                                </form>
                                <form action="{{ route('admin.drivers.destroy', $d->id) }}" method="POST" class="inline-flex"
                                      data-confirm-title="Hapus Driver"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus data driver <strong class='text-merapiText-primary font-bold'>{{ $d->full_name }}</strong> secara permanen dari sistem?"
                                      data-confirm-type="danger"
                                      data-confirm-text="Ya, Hapus Driver"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    @method('DELETE')
                                    <x-action-button type="delete" as="submit" title="Hapus {{ $d->full_name }}" aria-label="Hapus driver {{ $d->full_name }}" />
                                </form>
                            </x-admin.action-group>
                        </div>
                        @empty
                        <x-empty-state
                            title="Semua driver aktif"
                            description="Tidak ada driver yang sedang libur atau nonaktif saat ini."
                            icon="check" />
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- MODAL: TAMBAH KENDARAAN / ARMADA JEEP BARU -->
    @php
        $nextJeepNo = $totalJeepsCount + 1;
    @endphp
    <div id="modalAddJeep" role="dialog" aria-modal="true" aria-label="Tambah Unit Armada Jeep" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4 hidden transition-opacity duration-200 select-none">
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
                    <button type="button" onclick="closeAddJeepModal()" class="btn-icon rounded-full hover:bg-slate-200 text-merapiText-muted hover:text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors shrink-0" aria-label="Tutup Modal">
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
                        <input type="text" name="plate_number" id="jeep_plate_number" value="{{ $nextJeepNo }}" oninput="syncJeepName()" placeholder="Contoh: {{ $nextJeepNo }}" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-display tabular-nums tracking-wide font-bold tracking-wider focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Otomatis urut mulai dari nomor 1.</span>
                    </div>

                    <!-- 2. Nama Driver Baru (Ketik Manual) -->
                    <div>
                        <label for="jeep_driver_name" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Nama Lengkap Driver Baru <span class="text-rose-700">*</span>
                        </label>
                        <input type="text" name="driver_name" id="jeep_driver_name" required oninput="syncJeepName()" placeholder="Contoh: Budi Santoso" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-semibold focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Nama driver yang diketik akan otomatis ditambahkan ke daftar driver paguyuban.</span>
                    </div>

                    <!-- 3. Nomor Telepon / WhatsApp Driver -->
                    <div>
                        <label for="jeep_driver_phone" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Nomor Telepon / WhatsApp Driver <span class="text-merapiText-muted font-normal">(Opsional)</span>
                        </label>
                        <input type="tel" inputmode="tel" autocomplete="tel" name="driver_phone" id="jeep_driver_phone" placeholder="Contoh: 081228677843" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <!-- 4. Format Nama / Identitas Kendaraan -->
                    <div>
                        <label for="jeep_model_name" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Format Nama / Identitas Armada
                        </label>
                        <input type="text" name="model_name" id="jeep_model_name" value="Jeep #{{ $nextJeepNo }}" required placeholder="Contoh: Jeep #{{ $nextJeepNo }} (Nama Driver)" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-wukirsari-cream text-xs text-merapiText-primary font-bold focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Otomatis terformat menjadi Jeep #{{ $nextJeepNo }} (Nama Driver).</span>
                    </div>

                    <!-- 5. Status Awal -->
                    <div>
                        <label for="jeep_status" class="block font-bold text-merapiText-primary mb-1.5 text-xs">
                            Status Awal Operasional <span class="text-rose-700">*</span>
                        </label>
                        <select name="status" id="jeep_status" required class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-xs text-merapiText-primary font-semibold focus:ring-2 focus:ring-emerald-500 cursor-pointer">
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

            // Tab Mobile Driver Aktif / Tidak Aktif (dengan ARIA keyboard & sessionStorage)
            (function () {
                const STORAGE_KEY = 'wukirsari.armadaDriverTab';
                const tabs = [...document.querySelectorAll('[data-driver-tab]')];
                const panels = [...document.querySelectorAll('[data-driver-panel]')];
                if (!tabs.length || !panels.length) return;

                const activeTabCls = ['border-emerald-700', 'text-emerald-800', 'bg-white'];
                const idleTabCls = ['border-transparent', 'text-merapiText-secondary', 'hover:text-merapiText-primary'];

                function selectTab(key, focusTab = false) {
                    const targetKey = key === 'inactive' ? 'inactive' : 'active';
                    tabs.forEach(tab => {
                        const isSelected = tab.getAttribute('data-driver-tab') === targetKey;
                        tab.setAttribute('aria-selected', String(isSelected));
                        tab.setAttribute('tabindex', isSelected ? '0' : '-1');
                        tab.classList.remove(...(isSelected ? idleTabCls : activeTabCls));
                        tab.classList.add(...(isSelected ? activeTabCls : idleTabCls));
                        if (isSelected && focusTab) tab.focus();
                    });
                    panels.forEach(panel => {
                        const isSelected = panel.getAttribute('data-driver-panel') === targetKey;
                        panel.classList.toggle('hidden', !isSelected);
                    });
                    try {
                        sessionStorage.setItem(STORAGE_KEY, targetKey);
                    } catch (e) {}
                }

                tabs.forEach((tab, idx) => {
                    tab.addEventListener('click', () => selectTab(tab.getAttribute('data-driver-tab')));
                    tab.addEventListener('keydown', e => {
                        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                            e.preventDefault();
                            const nextIdx = (idx + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
                            selectTab(tabs[nextIdx].getAttribute('data-driver-tab'), true);
                        } else if (e.key === 'Home') {
                            e.preventDefault();
                            selectTab(tabs[0].getAttribute('data-driver-tab'), true);
                        } else if (e.key === 'End') {
                            e.preventDefault();
                            selectTab(tabs[tabs.length - 1].getAttribute('data-driver-tab'), true);
                        }
                    });
                });

                try {
                    const saved = sessionStorage.getItem(STORAGE_KEY);
                    if (saved === 'inactive') selectTab('inactive');
                } catch (e) {}
            })();
        </script>
    </x-slot:scripts>

</x-admin-layout>
