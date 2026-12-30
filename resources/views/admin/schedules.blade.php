<x-admin-layout title="Kelola Jadwal Sesi | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Kelola Jadwal & Sesi Keberangkatan" subtitle="Atur jam operasional trip dan ketersediaan waktu pemesanan tiket wisatawan.">
        <x-slot:actions>
            <button type="button" onclick="openCreateScheduleModal()" class="btn-sm inline-flex items-center gap-1.5 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs hover:shadow transition-all cursor-pointer active:scale-95">
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Sesi Baru</span>
            </button>
        </x-slot:actions>
    </x-admin.header>

    <main class="p-4 sm:p-8 space-y-5 sm:space-y-6 flex-1">

        <!-- 3 Kartu Ringkasan Statistik Jadwal Sesi -->
        @php
            $totalSlots = $slots->count();
            $activeSlots = $slots->where('is_active', true)->count();
            $inactiveSlots = $slots->where('is_active', false)->count();
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-5">
            <x-stat-card label="Total Sesi" :value="$totalSlots" unit="Sesi" subtext="Slot Terdaftar" icon="clock" />
            <x-stat-card label="Sesi Aktif" :value="$activeSlots" unit="Sesi" subtext="Buka Pemesanan" icon="check" iconWrapper="bg-emerald-100 text-emerald-800" />
            <x-stat-card class="col-span-2 sm:col-span-1" label="Sesi Tutup" :value="$inactiveSlots" unit="Sesi" subtext="Nonaktif / Libur" icon="x-mark" iconWrapper="bg-amber-100 text-amber-800" />
        </div>

        <!-- PANEL: PEMAKAIAN ARMADA PER SESI (DIPINDAH DARI ARMADA, LIPAT DEFAULT DI HP) -->
        <details id="quotaDetails" class="group bg-white rounded-2xl border border-wukirsari-border shadow-xs overflow-hidden">
            <summary class="min-h-11 p-4 sm:p-5 flex items-center justify-between gap-3 bg-wukirsari-cream/50 list-none [&::-webkit-details-marker]:hidden">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Pemakaian Armada per Sesi</h2>
                    <p class="text-xs text-merapiText-secondary mt-0.5 truncate" id="quotaSub">Cek kuota terpesan & sisa unit jeep per tanggal (WIB).</p>
                </div>
                <x-icon name="chevron-down" class="w-4 h-4 text-merapiText-secondary transition-transform group-open:rotate-180 shrink-0" />
            </summary>

            <div class="border-t border-wukirsari-border">
                <div class="p-4 sm:px-5 sm:py-3.5 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="button" id="quotaPrev" class="btn-icon rounded-xl bg-white border border-wukirsari-border hover:bg-wukirsari-sage inline-flex items-center justify-center text-merapiText-primary shrink-0" aria-label="Tanggal Sebelumnya">
                            <svg aria-hidden="true" class="w-4 h-4 -translate-x-px shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <input type="date" id="quotaDate" aria-label="Tanggal Kuota Armada" value="{{ now('Asia/Jakarta')->toDateString() }}" class="flex-1 min-w-0 sm:w-44 min-h-11 sm:min-h-[36px] px-3 py-1.5 rounded-xl border border-wukirsari-border bg-white text-xs font-bold text-merapiText-primary tabular-nums focus:ring-2 focus:ring-emerald-600">
                        <button type="button" id="quotaNext" class="btn-icon rounded-xl bg-white border border-wukirsari-border hover:bg-wukirsari-sage inline-flex items-center justify-center text-merapiText-primary shrink-0" aria-label="Tanggal Berikutnya">
                            <svg aria-hidden="true" class="w-4 h-4 translate-x-px shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="button" id="quotaToday" class="btn-sm flex-1 sm:flex-none px-3.5 rounded-xl bg-white border border-wukirsari-border hover:bg-wukirsari-sage text-merapiText-primary inline-flex items-center justify-center whitespace-nowrap">Hari Ini</button>
                        <a id="quotaBookingsLink" href="{{ route('admin.bookings', ['trip_date' => now('Asia/Jakarta')->toDateString()]) }}" class="btn-sm flex-1 sm:flex-none px-3.5 rounded-xl bg-emerald-50 border border-emerald-300 hover:bg-emerald-100 text-emerald-800 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <span>Lihat Booking</span>
                        </a>
                    </div>
                </div>

                <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 tabular-nums" id="quotaGrid" aria-live="polite">
                    <div class="col-span-full text-xs text-merapiText-secondary">Memuat data kuota...</div>
                </div>
            </div>
        </details>

        <!-- TABEL DAFTAR SESI JADWAL -->
        <div class="lg:bg-white lg:rounded-3xl lg:border lg:border-wukirsari-border/80 lg:shadow-xs lg:overflow-hidden">
            <div class="p-4 sm:p-6 bg-white rounded-2xl border border-wukirsari-border/80 shadow-2xs mb-3 lg:mb-0 lg:rounded-none lg:border-0 lg:border-b lg:border-wukirsari-border lg:shadow-none flex flex-col sm:flex-row sm:items-center justify-between gap-3 lg:bg-gradient-to-r lg:from-slate-50 lg:to-white">
                <div>
                    <h2 class="text-base font-bold text-merapiText-primary font-display">Daftar Slot Waktu Keberangkatan</h2>
                    <p class="text-xs text-merapiText-secondary mt-0.5">Wisatawan hanya dapat memilih sesi yang berstatus aktif saat melakukan pemesanan tiket.</p>
                </div>
            </div>

            <x-admin.table table-class="w-full text-left text-xs text-merapiText-primary min-w-[640px]">
                <x-slot:mobile>
                    @forelse($slots as $slot)
                        @php
                            $startTimeFormatted = date('H:i', strtotime($slot->start_time));
                            $endTimeFormatted = date('H:i', strtotime($slot->end_time));
                        @endphp
                        <div class="p-4 space-y-3 rounded-2xl border shadow-2xs {{ !$slot->is_active ? 'bg-wukirsari-cream/70 border-wukirsari-border/90' : 'bg-white border-wukirsari-border' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-bold text-sm text-merapiText-primary min-w-0 leading-snug">{{ $slot->slot_label }}</div>
                                <form action="{{ route('admin.schedules.toggle', $slot->id) }}" method="POST" class="shrink-0"
                                      data-confirm-title="{{ $slot->is_active ? 'Tutup Sesi Jadwal' : 'Buka Sesi Jadwal' }}"
                                      data-confirm-message="Ubah status operasional sesi keberangkatan <strong class='text-merapiText-primary font-bold'>{{ $slot->slot_label }}</strong> menjadi <strong class='{{ $slot->is_active ? 'text-amber-700' : 'text-emerald-700' }} font-bold'>{{ $slot->is_active ? 'TUTUP (LIBUR)' : 'BUKA (AKTIF)' }}</strong>?"
                                      data-confirm-type="{{ $slot->is_active ? 'warning' : 'success' }}"
                                      data-confirm-text="{{ $slot->is_active ? 'Ya, Tutup Sesi' : 'Ya, Buka Sesi' }}"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    <button type="submit" class="min-h-11 lg:min-h-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-bold transition-all cursor-pointer shadow-2xs {{ $slot->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-wukirsari-sage text-merapiText-secondary border border-wukirsari-border' }}">
                                        {{ $slot->is_active ? 'Aktif' : 'Tutup' }}
                                    </button>
                                </form>
                            </div>
                            <div class="text-lg font-bold text-merapiText-primary font-display tabular-nums leading-tight">{{ $startTimeFormatted }} &ndash; {{ $endTimeFormatted }} WIB</div>
                            <div class="pt-3 border-t border-wukirsari-border/70 flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-merapiText-secondary tabular-nums">{{ $slot->bookings_count ?? 0 }} Tiket Reservasi</span>
                                <x-admin.action-group class="shrink-0">
                                    <x-action-button
                                        type="edit"
                                        title="Edit Sesi Jadwal"
                                        data-id="{{ $slot->id }}"
                                        data-label="{{ $slot->slot_label }}"
                                        data-start="{{ $startTimeFormatted }}"
                                        data-end="{{ $endTimeFormatted }}"
                                        data-max="{{ $slot->max_jeeps }}"
                                        data-updated-at="{{ $slot->updated_at?->toISOString() }}"
                                        onclick="handleEditScheduleClick(this)" />
                                    <form action="{{ route('admin.schedules.destroy', $slot->id) }}" method="POST" class="inline-flex"
                                          data-confirm-title="Hapus Sesi Jadwal"
                                          data-confirm-message="Apakah Anda yakin ingin menghapus sesi jadwal <strong class='text-merapiText-primary font-bold'>{{ $slot->slot_label }}</strong>? Tindakan ini akan menghapus slot waktu keberangkatan."
                                          data-confirm-type="danger"
                                          data-confirm-text="Ya, Hapus Sesi"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        @method('DELETE')
                                        <x-action-button type="delete" as="submit" title="Hapus Sesi" />
                                    </form>
                                </x-admin.action-group>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 px-4 text-center text-xs text-merapiText-muted bg-white rounded-2xl border border-wukirsari-border shadow-2xs">Belum ada sesi keberangkatan dibuat.</div>
                    @endforelse
                </x-slot:mobile>

                <x-slot:head>
                    <tr>
                        <th class="py-3 px-4 min-w-[220px]">Nama Sesi</th>
                        <th class="py-3 px-4 min-w-[180px] whitespace-nowrap">Rentang Waktu (WIB)</th>
                        <th class="py-3 px-4 text-right min-w-[130px] whitespace-nowrap">Total Reservasi</th>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </x-slot:head>
                        @forelse($slots as $slot)
                            @php
                                $startTimeFormatted = date('H:i', strtotime($slot->start_time));
                                $endTimeFormatted = date('H:i', strtotime($slot->end_time));
                            @endphp
                            <tr class="hover:bg-wukirsari-cream/70 transition-colors {{ !$slot->is_active ? 'bg-wukirsari-cream/50 opacity-75' : '' }}">
                                <!-- Nama Sesi -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-0.5">
                                        <span class="font-bold text-merapiText-primary text-sm block leading-tight">{{ $slot->slot_label }}</span>
                                        <span class="text-xs text-merapiText-muted font-medium block font-display tabular-nums tracking-wide">ID Sesi: #{{ $slot->id }}</span>
                                    </div>
                                </td>

                                <!-- Rentang Waktu -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-wukirsari-sage text-merapiText-primary font-bold text-xs font-display tabular-nums tracking-wide">
                                        <x-icon name="clock" class="w-3.5 h-3.5 text-merapiText-muted" />
                                        <span>{{ $startTimeFormatted }} &ndash; {{ $endTimeFormatted }} WIB</span>
                                    </span>
                                </td>

                                <!-- Total Reservasi -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200/80 shadow-2xs tabular-nums">
                                        <span>{{ $slot->bookings_count ?? 0 }} Tiket</span>
                                    </span>
                                </td>

                                <!-- Status Operasional -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <form action="{{ route('admin.schedules.toggle', $slot->id) }}" method="POST" class="inline-block"
                                          data-confirm-title="{{ $slot->is_active ? 'Tutup Sesi Jadwal' : 'Buka Sesi Jadwal' }}"
                                          data-confirm-message="Ubah status operasional sesi keberangkatan <strong class='text-merapiText-primary font-bold'>{{ $slot->slot_label }}</strong> menjadi <strong class='{{ $slot->is_active ? 'text-amber-700' : 'text-emerald-700' }} font-bold'>{{ $slot->is_active ? 'TUTUP (LIBUR)' : 'BUKA (AKTIF)' }}</strong>?"
                                          data-confirm-type="{{ $slot->is_active ? 'warning' : 'success' }}"
                                          data-confirm-text="{{ $slot->is_active ? 'Ya, Tutup Sesi' : 'Ya, Buka Sesi' }}"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        <button type="submit" title="Klik untuk mengubah status buka/tutup sesi" class="min-h-10 sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-colors cursor-pointer shadow-2xs {{ $slot->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' : 'bg-wukirsari-sage text-merapiText-secondary border border-wukirsari-border hover:bg-slate-200' }}">
                                            <span>{{ $slot->is_active ? 'Aktif' : 'Tutup' }}</span>
                                        </button>
                                    </form>
                                </td>

                                <!-- Aksi (Edit & Hapus) -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <x-admin.action-group>
                                        <x-action-button 
                                            type="edit"
                                            title="Edit Sesi Jadwal"
                                            data-id="{{ $slot->id }}"
                                            data-label="{{ $slot->slot_label }}"
                                            data-start="{{ $startTimeFormatted }}"
                                            data-end="{{ $endTimeFormatted }}"
                                            data-max="{{ $slot->max_jeeps }}"
                                            onclick="handleEditScheduleClick(this)" />
                                        
                                        <!-- Tombol Hapus dengan Konfirmasi Modal Kustom -->
                                        <form action="{{ route('admin.schedules.destroy', $slot->id) }}" method="POST" class="inline-flex"
                                              data-confirm-title="Hapus Sesi Jadwal"
                                              data-confirm-message="Apakah Anda yakin ingin menghapus sesi jadwal <strong class='text-merapiText-primary font-bold'>{{ $slot->slot_label }}</strong>? Tindakan ini akan menghapus slot waktu keberangkatan."
                                              data-confirm-type="danger"
                                              data-confirm-text="Ya, Hapus Sesi"
                                              data-confirm-cancel="Batal">
                                            @csrf
                                            @method('DELETE')
                                            <x-action-button type="delete" as="submit" title="Hapus Sesi" />
                                        </form>
                                    </x-admin.action-group>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty-state 
                                        title="Belum ada sesi keberangkatan" 
                                        description="Klik tombol Tambah Sesi Baru di atas untuk menambahkan slot waktu operasional pangkalan." 
                                        icon="clock" />
                                </td>
                            </tr>
                        @endforelse
            </x-admin.table>
        </div>
    </main>

    <!-- MODAL: Tambah Sesi Baru -->
    <div id="modalCreateSchedule" role="dialog" aria-modal="true" aria-label="Tambah Sesi Jadwal Baru" onclick="if(event.target === this) closeCreateScheduleModal()" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200 select-none">
        <div id="modalCreateScheduleCard" data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full shadow-2xl border border-wukirsari-border transform transition-all duration-200 scale-95 opacity-0 overflow-hidden flex flex-col">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-wukirsari-cream/80 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shadow-xs shrink-0">
                        <x-icon name="clock" class="w-5 h-5 text-emerald-700" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-extrabold text-merapiText-primary text-base font-display truncate">Tambah Sesi Baru</h2>
                        <p class="text-xs text-merapiText-secondary truncate">Tentukan jam dan batas armada per sesi</p>
                    </div>
                </div>
                <button type="button" onclick="closeCreateScheduleModal()" class="btn-icon rounded-full hover:bg-slate-200 text-merapiText-muted hover:text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors shrink-0" aria-label="Tutup Modal">
                    <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                </button>
            </div>

            <form action="{{ route('admin.schedules.store') }}" method="POST" class="flex flex-col flex-1 min-h-0">
                @csrf
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                    <div>
                        <label for="create_slot_label" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Label Sesi <span class="text-rose-700">*</span></label>
                        <input type="text" id="create_slot_label" name="slot_label" required placeholder="Contoh: Sesi 1 Pagi (Sunrise)" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="create_start_time" class="block text-xs font-bold text-merapiText-primary mb-1.5">Jam Mulai <span class="text-rose-700">*</span></label>
                            <input type="time" id="create_start_time" name="start_time" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="create_end_time" class="block text-xs font-bold text-merapiText-primary mb-1.5">Jam Selesai <span class="text-rose-700">*</span></label>
                            <input type="time" id="create_end_time" name="end_time" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label for="create_max_jeeps" class="block text-xs font-bold text-merapiText-primary mb-1.5">Maksimal Armada Jeep / Sesi <span class="text-rose-700">*</span></label>
                        <input type="number" id="create_max_jeeps" name="max_jeeps" required min="1" max="50" value="10" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold focus:ring-2 focus:ring-emerald-500">
                        <span class="text-xs text-merapiText-muted mt-1 block">Batas kuota armada jeep yang dapat diberangkatkan bersamaan pada sesi ini.</span>
                    </div>
                </div>

                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 border-t border-wukirsari-border bg-wukirsari-cream/50 shrink-0">
                    <button type="button" onclick="closeCreateScheduleModal()" class="min-h-11 sm:min-h-[38px] px-4 py-2 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary text-xs font-bold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-11 sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-xs hover:shadow cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan Sesi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Edit Sesi Jadwal -->
    <div id="modalEditSchedule" role="dialog" aria-modal="true" aria-label="Edit Sesi Jadwal" onclick="if(event.target === this) closeEditScheduleModal()" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200 select-none">
        <div id="modalEditScheduleCard" data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full shadow-2xl border border-wukirsari-border transform transition-all duration-200 scale-95 opacity-0 overflow-hidden flex flex-col">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-wukirsari-cream/80 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shadow-xs shrink-0">
                        <x-icon name="pencil" class="w-5 h-5 text-emerald-700" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-extrabold text-merapiText-primary text-base font-display truncate">Edit Sesi Jadwal</h2>
                        <p class="text-xs text-merapiText-secondary truncate">Perbarui jam keberangkatan atau batas kuota</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditScheduleModal()" class="btn-icon rounded-full hover:bg-slate-200 text-merapiText-muted hover:text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors shrink-0" aria-label="Tutup Modal">
                    <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                </button>
            </div>

            <form id="editScheduleForm" action="" method="POST" class="flex flex-col flex-1 min-h-0">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_schedule_expected_updated_at" name="expected_updated_at" value="">
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                    <div>
                        <label for="edit_slot_label" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Label Sesi <span class="text-rose-700">*</span></label>
                        <input type="text" id="edit_slot_label" name="slot_label" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="edit_start_time" class="block text-xs font-bold text-merapiText-primary mb-1.5">Jam Mulai <span class="text-rose-700">*</span></label>
                            <input type="time" id="edit_start_time" name="start_time" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="edit_end_time" class="block text-xs font-bold text-merapiText-primary mb-1.5">Jam Selesai <span class="text-rose-700">*</span></label>
                            <input type="time" id="edit_end_time" name="end_time" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label for="edit_max_jeeps" class="block text-xs font-bold text-merapiText-primary mb-1.5">Maksimal Armada Jeep / Sesi <span class="text-rose-700">*</span></label>
                        <input type="number" id="edit_max_jeeps" name="max_jeeps" required min="1" max="50" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 border-t border-wukirsari-border bg-wukirsari-cream/50 shrink-0">
                    <button type="button" onclick="closeEditScheduleModal()" class="min-h-11 sm:min-h-[38px] px-4 py-2 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary text-xs font-bold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-11 sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-xs hover:shadow cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <x-slot:scripts>
        <script>
            function openCreateScheduleModal() {
                const modal = document.getElementById('modalCreateSchedule');
                const card = document.getElementById('modalCreateScheduleCard');
                if (!modal) return;
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    card.classList.remove('scale-95', 'opacity-0');
                    card.classList.add('scale-100', 'opacity-100');
                });
            }

            function closeCreateScheduleModal() {
                const modal = document.getElementById('modalCreateSchedule');
                const card = document.getElementById('modalCreateScheduleCard');
                if (!modal) return;
                card.classList.remove('scale-100', 'opacity-100');
                card.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 150);
            }

            function openEditScheduleModal(id, label, startTime, endTime, maxJeeps, updatedAt) {
                const form = document.getElementById('editScheduleForm');
                const modal = document.getElementById('modalEditSchedule');
                const card = document.getElementById('modalEditScheduleCard');
                if (!modal || !form) return;

                form.action = '/admin/jadwal/' + id;
                document.getElementById('edit_slot_label').value = label || '';
                document.getElementById('edit_start_time').value = startTime || '';
                document.getElementById('edit_end_time').value = endTime || '';
                document.getElementById('edit_max_jeeps').value = maxJeeps || '';
                const verInput = document.getElementById('edit_schedule_expected_updated_at');
                if (verInput) verInput.value = updatedAt || '';

                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    card.classList.remove('scale-95', 'opacity-0');
                    card.classList.add('scale-100', 'opacity-100');
                });
            }

            function handleEditScheduleClick(btn) {
                const id = btn.getAttribute('data-id');
                const label = btn.getAttribute('data-label');
                const startTime = btn.getAttribute('data-start');
                const endTime = btn.getAttribute('data-end');
                const maxJeeps = btn.getAttribute('data-max');
                const updatedAt = btn.getAttribute('data-updated-at') || '';

                openEditScheduleModal(id, label, startTime, endTime, maxJeeps, updatedAt);
            }

            function closeEditScheduleModal() {
                const modal = document.getElementById('modalEditSchedule');
                const card = document.getElementById('modalEditScheduleCard');
                if (!modal) return;
                card.classList.remove('scale-100', 'opacity-100');
                card.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 150);
            }

            // Auto-refresh jadwal & kuota setiap 120 detik saat tab aktif (kecuali sedang melihat tanggal lain)
            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    const modalCreate = document.getElementById('modalCreateSchedule');
                    const modalEdit = document.getElementById('modalEditSchedule');
                    const quotaDateEl = document.getElementById('quotaDate');
                    const isViewingOtherDate = quotaDateEl && quotaDateEl.value && quotaDateEl.value !== @json(now('Asia/Jakarta')->toDateString());
                    const isModalOpen = (modalCreate && !modalCreate.classList.contains('hidden')) ||
                                        (modalEdit && !modalEdit.classList.contains('hidden'));
                    if (!isModalOpen && !isViewingOtherDate) {
                        window.location.reload();
                    }
                }
            }, 120000);

            // Panel Pemakaian Armada per Sesi (endpoint admin, bebas rate-limit publik)
            (function () {
                const URL_AVAIL = @json(route('admin.slot-availability'));
                const URL_BOOKINGS = @json(route('admin.bookings'));
                const TODAY_WIB = @json(now('Asia/Jakarta')->toDateString());
                const details = document.getElementById('quotaDetails');
                const dateEl = document.getElementById('quotaDate');
                const grid = document.getElementById('quotaGrid');
                const sub = document.getElementById('quotaSub');
                const bookingsLink = document.getElementById('quotaBookingsLink');

                if (!details || !dateEl || !grid) return;

                if (window.matchMedia('(min-width: 1024px)').matches) {
                    details.open = true;
                }

                const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                const addDays = (ymd, delta) => {
                    const [y, m, d] = ymd.split('-').map(Number);
                    const dt = new Date(Date.UTC(y, m - 1, d + delta));
                    return dt.toISOString().slice(0, 10);
                };
                const fmtDate = ymd => {
                    const [y, m, d] = ymd.split('-').map(Number);
                    return new Date(y, m - 1, d).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                };
                const updateBookingsLink = date => {
                    if (bookingsLink) {
                        bookingsLink.href = `${URL_BOOKINGS}?trip_date=${encodeURIComponent(date)}`;
                    }
                };
                const renderError = msg => {
                    grid.innerHTML = '';
                    const box = document.createElement('div');
                    box.setAttribute('role', 'alert');
                    box.className = 'col-span-full p-4 rounded-xl border border-rose-200 bg-rose-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5';
                    const text = document.createElement('span');
                    text.className = 'text-xs font-semibold text-rose-800';
                    text.textContent = msg;
                    const retry = document.createElement('button');
                    retry.type = 'button';
                    retry.className = 'btn-sm px-3.5 rounded-xl bg-white border border-rose-300 text-rose-800 hover:bg-rose-100 whitespace-nowrap shrink-0';
                    retry.textContent = 'Muat Ulang';
                    retry.addEventListener('click', load);
                    box.append(text, retry);
                    grid.appendChild(box);
                };

                dateEl.value = TODAY_WIB;
                updateBookingsLink(TODAY_WIB);

                let hasLoaded = false;

                async function load() {
                    const date = dateEl.value;
                    if (!date) return;
                    updateBookingsLink(date);
                    grid.setAttribute('aria-busy', 'true');

                    try {
                        const res = await fetch(`${URL_AVAIL}?date=${encodeURIComponent(date)}`, {
                            headers: { 'Accept': 'application/json' },
                            cache: 'no-store'
                        });

                        if (date !== dateEl.value) return;

                        if (!res.ok) {
                            const msg = res.status === 419
                                ? 'Sesi login berakhir (419). Muat ulang halaman lalu coba lagi.'
                                : (res.status === 401 || res.status === 403)
                                    ? 'Akses ditolak. Pastikan Anda masih masuk sebagai Admin aktif.'
                                    : res.status === 429
                                        ? 'Terlalu banyak permintaan (429). Tunggu sebentar lalu coba lagi.'
                                        : `Gagal memuat kuota sesi (HTTP ${res.status}).`;
                            renderError(msg);
                            return;
                        }

                        const data = await res.json().catch(() => null);
                        if (date !== dateEl.value) return;
                        if (!data || !Array.isArray(data.slots)) {
                            renderError('Respons data kuota tidak valid. Silakan muat ulang.');
                            return;
                        }

                        hasLoaded = true;
                        const nowTime = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit' });
                        if (sub) sub.textContent = `Jadwal ${fmtDate(date)}, diperbarui ${nowTime} WIB`;

                        grid.innerHTML = data.slots.map(s => {
                            const max = Number(s.max_jeeps ?? 0);
                            const booked = Number(s.booked_jeeps ?? 0);
                            const sisa = Math.max(typeof s.remaining === 'number' ? s.remaining : max - booked, 0);
                            const pct = max > 0 ? Math.min(Math.round(booked / max * 100), 100) : 0;
                            const full = sisa <= 0;
                            const passed = Boolean(s.passed);
                            const bar = passed ? 'bg-slate-400' : (full ? 'bg-rose-600' : (booked > 0 ? 'bg-amber-500' : 'bg-emerald-600'));
                            const box = passed
                                ? 'border-wukirsari-border bg-wukirsari-cream'
                                : (full ? 'border-rose-300 bg-rose-50' : (booked > 0 ? 'border-amber-300 bg-amber-50' : 'border-wukirsari-border bg-white'));
                            const badgeHtml = passed
                                ? '<span class="text-xs font-semibold text-merapiText-secondary whitespace-nowrap">Lewat</span>'
                                : (full ? '<span class="text-xs font-bold text-rose-800 whitespace-nowrap">PENUH</span>' : '');
                            return `
                            <div class="p-3.5 rounded-xl border ${box} space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-xs sm:text-sm text-merapiText-primary min-w-0 truncate">${esc(s.label)}</span>
                                    ${badgeHtml}
                                </div>
                                <div class="h-1.5 rounded-full bg-wukirsari-sage overflow-hidden">
                                    <div class="h-full ${bar} transition-all" style="width:${pct}%"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-center">
                                    <div><span class="block text-base font-extrabold text-merapiText-primary">${max}</span><span class="text-xs text-merapiText-secondary">Kuota</span></div>
                                    <div><span class="block text-base font-extrabold text-amber-800">${booked}</span><span class="text-xs text-merapiText-secondary">Dipesan</span></div>
                                    <div><span class="block text-base font-extrabold ${passed ? 'text-merapiText-secondary' : (full ? 'text-rose-800' : 'text-emerald-800')}">${sisa}</span><span class="text-xs text-merapiText-secondary">Sisa</span></div>
                                </div>
                            </div>`;
                        }).join('') || '<div class="col-span-full text-xs text-merapiText-secondary">Belum ada sesi aktif pada tanggal ini.</div>';
                    } catch (e) {
                        if (date !== dateEl.value) return;
                        renderError('Gagal memuat data kuota sesi. Periksa koneksi internet lalu tekan Muat Ulang.');
                    } finally {
                        grid.removeAttribute('aria-busy');
                    }
                }

                const shift = n => {
                    dateEl.value = addDays(dateEl.value || TODAY_WIB, n);
                    load();
                };
                document.getElementById('quotaPrev')?.addEventListener('click', () => shift(-1));
                document.getElementById('quotaNext')?.addEventListener('click', () => shift(1));
                document.getElementById('quotaToday')?.addEventListener('click', () => { dateEl.value = TODAY_WIB; load(); });
                dateEl.addEventListener('change', load);
                details.addEventListener('toggle', () => {
                    if (details.open && !hasLoaded) load();
                });

                if (details.open) load();
                setInterval(() => {
                    if (document.visibilityState === 'visible' && details.open) load();
                }, 60000);
            })();

            // Close on ESC
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeCreateScheduleModal();
                    closeEditScheduleModal();
                }
            });

            // Close on backdrop click
            ['modalCreateSchedule', 'modalEditSchedule'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('click', function(e) {
                        if (e.target === el) {
                            if (id === 'modalCreateSchedule') closeCreateScheduleModal();
                            if (id === 'modalEditSchedule') closeEditScheduleModal();
                        }
                    });
                }
            });
        </script>
    </x-slot:scripts>

</x-admin-layout>
