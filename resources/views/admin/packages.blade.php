<x-admin-layout title="Kelola Paket Wisata | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Kelola Paket Wisata Jeep" subtitle="Atur paket tour Merapi, tarif per armada jeep, rute destinasi, dan ketersediaan paket pemesanan.">
        <x-slot:actions>
            <button type="button" onclick="openCreatePackageModal()" class="btn-sm inline-flex items-center gap-1.5 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-xs hover:shadow transition-all cursor-pointer active:scale-95">
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Paket Baru</span>
            </button>
        </x-slot:actions>
    </x-admin.header>

    <main class="p-4 sm:p-8 space-y-5 sm:space-y-6 flex-1">

        <!-- Ringkasan Statistik Paket -->
        @php
            $totalPackages = $packages->count();
            $activePackages = $packages->where('is_active', true)->count();
            $inactivePackages = $packages->where('is_active', false)->count();
            $avgPrice = $packages->avg('price_per_jeep') ?: 0;
        @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-5">
            <x-stat-card label="Total Paket Wisata" :value="$totalPackages" unit="Rute" subtext="Paket Terdaftar" />
            <x-stat-card label="Paket Aktif (Tampil)" :value="$activePackages" unit="Paket" subtext="Tampil di Beranda" iconWrapper="bg-emerald-100 text-emerald-800" />
            <x-stat-card label="Non-Aktif / Draft" :value="$inactivePackages" unit="Paket" subtext="Draft / Disembunyikan" iconWrapper="bg-amber-100 text-amber-800" />
            <x-stat-card label="Rata-rata Tarif / Jeep" :value="'Rp ' . number_format($avgPrice, 0, ',', '.')" subtext="Tarif Rata-rata" />
        </div>

            <!-- TABEL DAFTAR PAKET WISATA -->
            <div class="lg:bg-white lg:rounded-3xl lg:border lg:border-wukirsari-border/80 lg:shadow-xs lg:overflow-hidden">
                <div class="p-4 sm:p-6 bg-white rounded-2xl border border-wukirsari-border/80 shadow-2xs mb-3 lg:mb-0 lg:rounded-none lg:border-0 lg:border-b lg:border-wukirsari-border lg:shadow-none flex flex-col sm:flex-row sm:items-center justify-between gap-3 lg:bg-gradient-to-r lg:from-slate-50 lg:to-white">
                    <div class="flex items-center gap-3">
                        
                        <div>
                            <h2 class="text-base font-extrabold text-merapiText-primary font-display tracking-tight">Daftar Paket Tour</h2>
                            <p class="text-xs text-merapiText-secondary mt-0.5">Paket berstatus aktif otomatis dapat dipilih oleh wisatawan pada form reservasi online.</p>
                        </div>
                    </div>
                    
                </div>

            <x-admin.table table-class="w-full text-left text-xs text-merapiText-primary min-w-[680px]">
                <x-slot:mobile>
                    @forelse($packages as $pkg)
                        @php
                            $pkgRoutes = is_array($pkg->routes_list) ? $pkg->routes_list : [];
                            $pkgRoutesRawText = implode(', ', $pkgRoutes);
                        @endphp
                        <div class="p-4 space-y-3 rounded-2xl border shadow-2xs {{ !$pkg->is_active ? 'bg-wukirsari-cream/70 border-wukirsari-border/90' : 'bg-white border-wukirsari-border' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-bold text-sm text-merapiText-primary font-display min-w-0 leading-snug">{{ $pkg->name }}</div>
                                <form action="{{ route('admin.packages.toggle', $pkg->id) }}" method="POST" class="shrink-0"
                                      data-confirm-title="{{ $pkg->is_active ? 'Nonaktifkan Paket' : 'Aktifkan Paket' }}"
                                      data-confirm-message="Ubah status paket wisata <strong class='text-merapiText-primary font-bold'>{{ $pkg->name }}</strong> menjadi <strong class='{{ $pkg->is_active ? 'text-amber-700' : 'text-emerald-700' }} font-bold'>{{ $pkg->is_active ? 'DRAFT (NONAKTIF)' : 'AKTIF' }}</strong>?"
                                      data-confirm-type="{{ $pkg->is_active ? 'warning' : 'success' }}"
                                      data-confirm-text="{{ $pkg->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                                      data-confirm-cancel="Batal">
                                    @csrf
                                    <button type="submit" class="min-h-11 lg:min-h-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-bold transition-all cursor-pointer shadow-2xs {{ $pkg->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-wukirsari-sage text-merapiText-secondary border border-wukirsari-border' }}">
                                        {{ $pkg->is_active ? 'Aktif' : 'Draft' }}
                                    </button>
                                </form>
                            </div>
                            <div class="text-lg font-bold text-merapiText-primary font-display money leading-tight">Rp {{ number_format($pkg->price_per_jeep, 0, ',', '.') }}<span class="text-xs font-medium text-merapiText-muted"> / Jeep</span></div>
                            <div class="pt-3 border-t border-wukirsari-border/70 flex items-center justify-between gap-2">
                                <div class="text-xs text-merapiText-muted min-w-0 leading-snug">
                                    {{ $pkg->duration_text ?: ($pkg->duration_minutes . ' Menit') }}@if(count($pkgRoutes)) &middot; {{ count($pkgRoutes) }} Destinasi @endif
                                </div>
                                <x-admin.action-group class="shrink-0">
                                    <x-action-button type="photo" as="a" href="{{ route('packages.show', $pkg->slug) }}" target="_blank" title="Buka Detail & Kelola Foto Paket" />
                                    <x-action-button
                                        type="edit"
                                        title="Edit Paket Wisata"
                                        data-id="{{ $pkg->id }}"
                                        data-name="{{ $pkg->name }}"
                                        data-slug="{{ $pkg->slug }}"
                                        data-price="{{ $pkg->price_per_jeep }}"
                                        data-duration="{{ $pkg->duration_minutes }}"
                                        data-duration-text="{{ $pkg->duration_text }}"
                                        data-category-badge="{{ $pkg->category_badge }}"
                                        data-cover-image="{{ $pkg->cover_image }}"
                                        data-description="{{ $pkg->description }}"
                                        data-routes="{{ $pkgRoutesRawText }}"
                                        data-updated-at="{{ $pkg->updated_at?->toISOString() }}"
                                        onclick="handleEditPackageClick(this)" />
                                    <form action="{{ route('admin.packages.destroy', $pkg->id) }}" method="POST" class="inline-flex"
                                          data-confirm-title="Hapus Paket Wisata"
                                          data-confirm-message="Apakah Anda yakin ingin menghapus paket <strong class='text-merapiText-primary font-bold'>{{ $pkg->name }}</strong>? Paket tidak akan dapat dipesan lagi oleh wisatawan."
                                          data-confirm-type="danger"
                                          data-confirm-text="Ya, Hapus Paket"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        @method('DELETE')
                                        <x-action-button type="delete" as="submit" title="Hapus Paket" />
                                    </form>
                                </x-admin.action-group>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 px-4 text-center text-xs text-merapiText-muted bg-white rounded-2xl border border-wukirsari-border shadow-2xs">Belum ada paket wisata terdaftar.</div>
                    @endforelse
                </x-slot:mobile>

                <x-slot:head>
                    <tr>
                        <th class="py-3 px-4 min-w-[190px]">Paket Wisata</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Tarif / Jeep</th>
                        <th class="py-3 px-4 whitespace-nowrap">Durasi &amp; Destinasi</th>
                        <th class="py-3 px-4 min-w-[200px]">Rute Kunjungan</th>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </x-slot:head>
                            @forelse($packages as $pkg)
                                @php
                                    $routes = is_array($pkg->routes_list) ? $pkg->routes_list : [];
                                    $routesRawText = implode(', ', $routes);
                                @endphp
                                <tr class="hover:bg-wukirsari-cream/70 transition-colors {{ !$pkg->is_active ? 'bg-wukirsari-cream/50 opacity-75' : '' }}">
                                    <!-- Paket Wisata & Gambar -->
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-3.5">
                                            <div class="relative shrink-0">
                                                <img src="{{ $pkg->cover_image ?: asset('img/beranda.webp') }}" alt="{{ $pkg->name }}" class="w-16 h-14 rounded-2xl object-cover border border-wukirsari-border/90 shadow-2xs">
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="font-extrabold text-merapiText-primary text-sm font-display leading-tight">{{ $pkg->name }}</span>
                                                    @if($pkg->category_badge)
                                                        @php
                                                            $badgeLower = strtolower($pkg->category_badge);
                                                            $badgeStyle = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                                                            if (str_contains($badgeLower, 'populer')) $badgeStyle = 'bg-amber-50 text-amber-800 border-amber-200';
                                                            elseif (str_contains($badgeLower, 'medium') || str_contains($badgeLower, 'rute')) $badgeStyle = 'bg-sky-50 text-sky-800 border-sky-200';
                                                            elseif (str_contains($badgeLower, 'lengkap') || str_contains($badgeLower, 'long')) $badgeStyle = 'bg-wukirsari-sage text-wukirsari-primary border-wukirsari-border';
                                                            elseif (str_contains($badgeLower, 'sunrise')) $badgeStyle = 'bg-rose-50 text-rose-800 border-rose-200';
                                                        @endphp
                                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeStyle }} shrink-0">
                                                            {{ $pkg->category_badge }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Tarif per Jeep -->
                                    <td class="py-4 px-4 text-right whitespace-nowrap">
                                        <span class="font-extrabold text-base text-emerald-800 font-display tracking-tight money">
                                            Rp {{ number_format($pkg->price_per_jeep, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <!-- Durasi & Destinasi -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="space-y-1">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-wukirsari-sage text-merapiText-primary font-bold text-xs">
                                                <span>{{ $pkg->effective_duration_text }}</span>
                                            </span>
                                            <span class="text-xs text-merapiText-secondary font-semibold flex items-center gap-1">
                                                <span>{{ $pkg->destinations_count }} Titik Destinasi</span>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Rute Kunjungan -->
                                    <td class="py-4 px-4">
                                        <div class="flex flex-wrap gap-1.5 max-w-md">
                                            @forelse($routes as $r)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-wukirsari-cream hover:bg-emerald-50 text-merapiText-primary hover:text-emerald-900 rounded-lg text-xs font-semibold border border-wukirsari-border/80 transition-colors">
                                                    <span>{{ $r }}</span>
                                                </span>
                                            @empty
                                                <span class="text-merapiText-muted italic text-xs">Belum ada rute rincian</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <!-- Status Toggle -->
                                    <td class="py-4 px-4 text-center whitespace-nowrap">
                                        <form action="{{ route('admin.packages.toggle', $pkg->id) }}" method="POST" class="inline-block"
                                              data-confirm-title="{{ $pkg->is_active ? 'Nonaktifkan Paket' : 'Aktifkan Paket' }}"
                                              data-confirm-message="Ubah status paket wisata <strong class='text-merapiText-primary font-bold'>{{ $pkg->name }}</strong> menjadi <strong class='{{ $pkg->is_active ? 'text-amber-700' : 'text-emerald-700' }} font-bold'>{{ $pkg->is_active ? 'DRAFT (NONAKTIF)' : 'AKTIF' }}</strong>?"
                                              data-confirm-type="{{ $pkg->is_active ? 'warning' : 'success' }}"
                                              data-confirm-text="{{ $pkg->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                                              data-confirm-cancel="Batal">
                                            @csrf
                                            <button type="submit" title="Klik untuk mengubah status aktif / draft" class="min-h-10 sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-colors cursor-pointer shadow-2xs {{ $pkg->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' : 'bg-wukirsari-sage text-merapiText-secondary border border-wukirsari-border hover:bg-slate-200' }}">
                                                <span>{{ $pkg->is_active ? 'Aktif' : 'Draft' }}</span>
                                            </button>
                                        </form>
                                    </td>

                                    <!-- Aksi (Foto, Edit & Hapus) -->
                                    <td class="py-4 px-4 text-right whitespace-nowrap">
                                        <x-admin.action-group>
                                            <x-action-button 
                                                type="photo" 
                                                as="a" 
                                                href="{{ route('packages.show', $pkg->slug) }}" 
                                                target="_blank" 
                                                title="Buka Detail & Kelola Foto Paket" />

                                            <x-action-button 
                                                type="edit"
                                                title="Edit Paket Wisata"
                                                data-id="{{ $pkg->id }}"
                                                data-name="{{ $pkg->name }}"
                                                data-slug="{{ $pkg->slug }}"
                                                data-price="{{ $pkg->price_per_jeep }}"
                                                data-duration="{{ $pkg->duration_minutes }}"
                                                data-duration-text="{{ $pkg->duration_text }}"
                                                data-category-badge="{{ $pkg->category_badge }}"
                                                data-cover-image="{{ $pkg->cover_image }}"
                                                data-description="{{ $pkg->description }}"
                                                data-routes="{{ $routesRawText }}"
                                                onclick="handleEditPackageClick(this)" />

                                            <form action="{{ route('admin.packages.destroy', $pkg->id) }}" method="POST" class="inline-flex"
                                                  data-confirm-title="Hapus Paket Wisata"
                                                  data-confirm-message="Apakah Anda yakin ingin menghapus paket <strong class='text-merapiText-primary font-bold'>{{ $pkg->name }}</strong>? Paket tidak akan dapat dipesan lagi oleh wisatawan."
                                                  data-confirm-type="danger"
                                                  data-confirm-text="Ya, Hapus Paket"
                                                  data-confirm-cancel="Batal">
                                                @csrf
                                                @method('DELETE')
                                                <x-action-button type="delete" as="submit" title="Hapus Paket" />
                                            </form>
                                        </x-admin.action-group>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-empty-state
                                            title="Belum ada paket wisata terdaftar"
                                            description="Klik tombol Tambah Paket Baru di atas untuk menambahkan rute pertama."
                                            icon="car" />
                                    </td>
                                </tr>
                            @endforelse
            </x-admin.table>
        </main>
    </div>

    <!-- MODAL: Tambah Paket Baru -->
    <div id="modalCreatePackage" role="dialog" aria-modal="true" aria-labelledby="modalCreatePkgTitle" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200 select-none">
        <div id="modalCreatePackageCard" data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl max-w-2xl w-full shadow-2xl border border-wukirsari-border transform transition-all duration-200 scale-95 opacity-0 flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-white shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shadow-xs shrink-0">
                        <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h2 id="modalCreatePkgTitle" class="font-extrabold text-merapiText-primary text-base font-display truncate">Tambah Paket Wisata Baru</h2>
                        <p class="text-xs text-merapiText-secondary truncate">Lengkapi informasi tarif, durasi, dan rute destinasi Jeep</p>
                    </div>
                </div>
                <button type="button" onclick="closeCreatePackageModal()" class="btn-icon rounded-full hover:bg-wukirsari-sage text-merapiText-muted hover:text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors shrink-0" aria-label="Tutup Modal">
                    <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                </button>
            </div>

            <form action="{{ route('admin.packages.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
                @csrf
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="create_pkg_name" class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Paket <span class="text-rose-700">*</span></label>
                        <input type="text" id="create_pkg_name" name="name" required placeholder="Contoh: Short Trip (Rute A)" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label for="create_pkg_badge" class="block text-xs font-bold text-merapiText-primary mb-1.5">Badge Kategori</label>
                        <input type="text" id="create_pkg_badge" name="category_badge" placeholder="Contoh: Paling Populer / Jalur Terlengkap" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="create_pkg_price" class="block text-xs font-bold text-merapiText-primary mb-1.5">Tarif per Jeep (Rp) <span class="text-rose-700">*</span></label>
                        <input type="number" id="create_pkg_price" name="price_per_jeep" required min="10000" step="5000" placeholder="Contoh: 450000" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold text-emerald-800 tabular-nums focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label for="create_pkg_duration_min" class="block text-xs font-bold text-merapiText-primary mb-1.5">Durasi (Menit) <span class="text-rose-700">*</span></label>
                        <input type="number" id="create_pkg_duration_min" name="duration_minutes" required min="15" step="15" placeholder="Contoh: 120" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold tabular-nums focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label for="create_pkg_duration_text" class="block text-xs font-bold text-merapiText-primary mb-1.5">Label Durasi Teks</label>
                        <input type="text" id="create_pkg_duration_text" name="duration_text" placeholder="Contoh: 1.5 - 2 Jam" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold tabular-nums focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Foto Sampul Paket Wisata</label>
                    <div class="p-3 bg-wukirsari-cream/80 rounded-2xl border border-wukirsari-border space-y-3">
                        <div class="flex items-center gap-3.5">
                            <div class="relative w-24 h-20 rounded-lg overflow-hidden bg-slate-200 border border-wukirsari-border/80 shrink-0 shadow-inner flex items-center justify-center">
                                <img id="create_cover_preview" alt="Preview Sampul" class="w-full h-full object-cover hidden">
                                <div id="create_cover_empty" class="flex flex-col items-center justify-center text-merapiText-muted p-2 text-center">
                                    <svg class="w-6 h-6 mb-1 text-merapiText-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span class="text-xs font-semibold leading-tight">Default Jeep</span>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <label for="create_cover_file_input" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-semibold cursor-pointer transition shadow-2xs hover:shadow">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span>Pilih Foto dari Device</span>
                                    </label>
                                    <input type="file" id="create_cover_file_input" name="cover_image_file" accept="image/png, image/jpeg, image/jpg, image/webp" class="hidden" onchange="previewCreateCover(this)">
                                    <button type="button" id="create_reset_file_btn" onclick="resetCreateCoverFile()" class="hidden px-2.5 py-1.5 text-xs text-rose-700 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium transition cursor-pointer">
                                        Batal File
                                    </button>
                                </div>
                                <p id="create_file_name_display" class="text-xs text-merapiText-secondary truncate">Format: JPG, PNG, WEBP (Maks. 5 MB)</p>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-wukirsari-border/70">
                            <label for="create_cover_image" class="block text-xs font-semibold text-merapiText-secondary mb-1">Atau gunakan URL Gambar online (Opsional)</label>
                            <input type="url" id="create_cover_image" name="cover_image" placeholder="https://example.com/foto-paket.jpg" oninput="previewCreateCoverUrl(this.value)" class="w-full px-3 py-2 text-xs rounded-xl border border-wukirsari-border bg-white focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="create_pkg_routes" class="block text-xs font-bold text-merapiText-primary mb-1.5">Destinasi Rute Kunjungan (Pisahkan dengan koma)</label>
                    <textarea id="create_pkg_routes" name="routes_raw" rows="3" placeholder="Contoh: Susur Kali Gendol, Museum Kampung Hilang, Lorong Oksigen, Gerbang Tol Sukario, Manuver Air" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>

                <div>
                    <label for="create_pkg_description" class="block text-xs font-bold text-merapiText-primary mb-1.5">Deskripsi Lengkap Paket <span class="text-rose-700">*</span></label>
                    <textarea id="create_pkg_description" name="description" rows="3" required placeholder="Jelaskan daya tarik, keunggulan paket, dan pengalaman yang didapatkan wisatawan..." class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>
                </div>

                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 border-t border-wukirsari-border bg-wukirsari-cream/50 shrink-0">
                    <button type="button" onclick="closeCreatePackageModal()" class="min-h-11 sm:min-h-[38px] px-4 py-2 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary text-xs font-bold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-11 sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-xs hover:shadow cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan Paket Wisata</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Edit Paket Wisata -->
    <div id="modalEditPackage" role="dialog" aria-modal="true" aria-labelledby="modalEditPkgTitle" class="fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200 select-none">
        <div id="modalEditPackageCard" data-modal-card class="bg-white rounded-t-3xl sm:rounded-3xl max-w-2xl w-full shadow-2xl border border-wukirsari-border transform transition-all duration-200 scale-95 opacity-0 flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-center justify-between gap-3 bg-white shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shadow-xs shrink-0">
                        <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h2 id="modalEditPkgTitle" class="font-extrabold text-merapiText-primary text-base font-display truncate">Edit Informasi Paket</h2>
                        <p class="text-xs text-merapiText-secondary truncate">Perbarui rincian tarif, durasi, atau daftar destinasi paket</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditPackageModal()" class="btn-icon rounded-full hover:bg-wukirsari-sage text-merapiText-muted hover:text-merapiText-primary inline-flex items-center justify-center cursor-pointer transition-colors shrink-0" aria-label="Tutup Modal">
                    <x-icon name="x-mark" class="w-4 h-4 shrink-0" />
                </button>
            </div>

            <form id="editPackageForm" action="" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_package_expected_updated_at" name="expected_updated_at" value="">
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Nama Paket <span class="text-rose-700">*</span></label>
                        <input type="text" id="edit_name" name="name" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Badge Kategori</label>
                        <input type="text" id="edit_category_badge" name="category_badge" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Tarif per Jeep (Rp) <span class="text-rose-700">*</span></label>
                        <input type="number" id="edit_price_per_jeep" name="price_per_jeep" required min="10000" step="5000" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-bold text-emerald-800 tabular-nums focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Durasi (Menit) <span class="text-rose-700">*</span></label>
                        <input type="number" id="edit_duration_minutes" name="duration_minutes" required min="15" step="15" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold tabular-nums focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Label Durasi Teks</label>
                        <input type="text" id="edit_duration_text" name="duration_text" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold tabular-nums focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Foto Sampul Paket Wisata</label>
                    <div class="p-3 bg-wukirsari-cream/80 rounded-2xl border border-wukirsari-border space-y-3">
                        <div class="flex items-center gap-3.5">
                            <div class="relative w-24 h-20 rounded-lg overflow-hidden bg-slate-200 border border-wukirsari-border/80 shrink-0 shadow-inner flex items-center justify-center">
                                <img id="edit_cover_preview" alt="Preview Sampul" class="w-full h-full object-cover hidden">
                                <div id="edit_cover_empty" class="absolute inset-0 flex flex-col items-center justify-center bg-wukirsari-sage text-merapiText-muted p-2 text-center hidden">
                                    <svg class="w-6 h-6 mb-1 text-merapiText-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span class="text-xs font-semibold leading-tight">Default Jeep</span>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <label for="edit_cover_file_input" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-semibold cursor-pointer transition shadow-2xs hover:shadow">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span>Pilih Foto dari Device</span>
                                    </label>
                                    <input type="file" id="edit_cover_file_input" name="cover_image_file" accept="image/png, image/jpeg, image/jpg, image/webp" class="hidden" onchange="previewEditCover(this)">
                                    <button type="button" id="edit_reset_file_btn" onclick="resetEditCoverFile()" class="hidden px-2.5 py-1.5 text-xs text-rose-700 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium transition cursor-pointer">
                                        Batal File
                                    </button>
                                </div>
                                <p id="edit_file_name_display" class="text-xs text-merapiText-secondary truncate">Format: JPG, PNG, WEBP (Maks. 5 MB)</p>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-wukirsari-border/70">
                            <label for="edit_cover_image" class="block text-xs font-semibold text-merapiText-secondary mb-1">Atau gunakan URL Gambar online (Opsional)</label>
                            <input type="url" id="edit_cover_image" name="cover_image" placeholder="https://example.com/foto-paket.jpg" oninput="previewEditCoverUrl(this.value)" class="w-full px-3 py-2 text-xs rounded-xl border border-wukirsari-border bg-white focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <!-- Callout Kelola 4 Galeri di Detail Paket -->
                        <div class="mt-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200/90 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2 text-xs text-emerald-950">
                                <svg class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Kelola <strong>Foto Cover & 4 Foto Galeri</strong> lebih mudah langsung di halaman detail paket.</span>
                            </div>
                            <a id="edit_view_package_detail_link" href="#" target="_blank" rel="noopener noreferrer" class="shrink-0 px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition-all inline-flex items-center gap-1 shadow-2xs">
                                <span>Buka Halaman Detail</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Destinasi Rute Kunjungan (Pisahkan dengan koma)</label>
                    <textarea id="edit_routes_raw" name="routes_raw" rows="3" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white font-semibold focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-merapiText-primary mb-1.5">Deskripsi Lengkap Paket <span class="text-rose-700">*</span></label>
                    <textarea id="edit_description" name="description" rows="3" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-wukirsari-border bg-white focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>
                </div>

                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 border-t border-wukirsari-border bg-wukirsari-cream/50 shrink-0">
                    <button type="button" onclick="closeEditPackageModal()" class="min-h-11 sm:min-h-[38px] px-4 py-2 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary text-xs font-bold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="min-h-11 sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-xs hover:shadow cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let originalEditCover = '';

        function previewCreateCover(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const previewImg = document.getElementById('create_cover_preview');
                const emptyBox = document.getElementById('create_cover_empty');
                const resetBtn = document.getElementById('create_reset_file_btn');
                const fileNameDisplay = document.getElementById('create_file_name_display');

                previewImg.src = URL.createObjectURL(file);
                previewImg.classList.remove('hidden');
                if (emptyBox) emptyBox.classList.add('hidden');
                if (resetBtn) resetBtn.classList.remove('hidden');
                if (fileNameDisplay) fileNameDisplay.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
            }
        }

        function resetCreateCoverFile() {
            const fileInput = document.getElementById('create_cover_file_input');
            if (fileInput) fileInput.value = '';
            const resetBtn = document.getElementById('create_reset_file_btn');
            if (resetBtn) resetBtn.classList.add('hidden');
            const fileNameDisplay = document.getElementById('create_file_name_display');
            if (fileNameDisplay) fileNameDisplay.textContent = 'Format: JPG, PNG, WEBP (Maks. 5 MB)';

            const urlInput = document.getElementById('create_cover_image');
            previewCreateCoverUrl(urlInput ? urlInput.value : '');
        }

        function previewCreateCoverUrl(url) {
            const fileInput = document.getElementById('create_cover_file_input');
            if (fileInput && fileInput.files && fileInput.files.length > 0) return;

            const previewImg = document.getElementById('create_cover_preview');
            const emptyBox = document.getElementById('create_cover_empty');
            if (url && url.trim().length > 5) {
                previewImg.src = url.trim();
                previewImg.classList.remove('hidden');
                if (emptyBox) emptyBox.classList.add('hidden');
            } else {
                previewImg.classList.add('hidden');
                if (emptyBox) emptyBox.classList.remove('hidden');
            }
        }

        function previewEditCover(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const previewImg = document.getElementById('edit_cover_preview');
                const emptyBox = document.getElementById('edit_cover_empty');
                const resetBtn = document.getElementById('edit_reset_file_btn');
                const fileNameDisplay = document.getElementById('edit_file_name_display');

                previewImg.src = URL.createObjectURL(file);
                previewImg.classList.remove('hidden');
                if (emptyBox) emptyBox.classList.add('hidden');
                if (resetBtn) resetBtn.classList.remove('hidden');
                if (fileNameDisplay) fileNameDisplay.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
            }
        }

        function resetEditCoverFile() {
            const fileInput = document.getElementById('edit_cover_file_input');
            if (fileInput) fileInput.value = '';
            const resetBtn = document.getElementById('edit_reset_file_btn');
            if (resetBtn) resetBtn.classList.add('hidden');
            const fileNameDisplay = document.getElementById('edit_file_name_display');
            if (fileNameDisplay) fileNameDisplay.textContent = 'Format: JPG, PNG, WEBP (Maks. 5 MB)';

            const urlInput = document.getElementById('edit_cover_image');
            previewEditCoverUrl(urlInput ? urlInput.value : '');
        }

        function previewEditCoverUrl(url) {
            const fileInput = document.getElementById('edit_cover_file_input');
            if (fileInput && fileInput.files && fileInput.files.length > 0) return;

            const previewImg = document.getElementById('edit_cover_preview');
            const emptyBox = document.getElementById('edit_cover_empty');
            const targetSrc = (url && url.trim().length > 5) ? url.trim() : originalEditCover;

            if (targetSrc) {
                previewImg.src = targetSrc;
                previewImg.classList.remove('hidden');
                if (emptyBox) emptyBox.classList.add('hidden');
            } else {
                previewImg.classList.add('hidden');
                if (emptyBox) emptyBox.classList.remove('hidden');
            }
        }

        function openCreatePackageModal() {
            const modal = document.getElementById('modalCreatePackage');
            const card = document.getElementById('modalCreatePackageCard');
            if (!modal) return;

            resetCreateCoverFile();
            const createUrlInput = document.getElementById('create_cover_image');
            if (createUrlInput) createUrlInput.value = '';
            const previewImg = document.getElementById('create_cover_preview');
            const emptyBox = document.getElementById('create_cover_empty');
            if (previewImg) previewImg.classList.add('hidden');
            if (emptyBox) emptyBox.classList.remove('hidden');

            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            });
        }

        function closeCreatePackageModal() {
            const modal = document.getElementById('modalCreatePackage');
            const card = document.getElementById('modalCreatePackageCard');
            if (!modal) return;
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        function openEditPackageModal(id, name, price, duration, durationText, badge, cover, description, routes, slug, updatedAt) {
            const form = document.getElementById('editPackageForm');
            const modal = document.getElementById('modalEditPackage');
            const card = document.getElementById('modalEditPackageCard');
            if (!modal || !form) return;

            form.action = '/admin/paket/' + id;
            const verInput = document.getElementById('edit_package_expected_updated_at');
            if (verInput) verInput.value = updatedAt || '';
            document.getElementById('edit_name').value = name || '';
            document.getElementById('edit_price_per_jeep').value = price || '';
            document.getElementById('edit_duration_minutes').value = duration || '';
            document.getElementById('edit_duration_text').value = durationText || '';
            document.getElementById('edit_category_badge').value = badge || '';
            document.getElementById('edit_cover_image').value = cover || '';
            document.getElementById('edit_description').value = description || '';
            document.getElementById('edit_routes_raw').value = routes || '';

            const detailLink = document.getElementById('edit_view_package_detail_link');
            if (detailLink) {
                detailLink.href = "{{ url('/packages') }}/" + (slug || id);
            }

            // Reset file upload state
            originalEditCover = cover || '';
            const fileInput = document.getElementById('edit_cover_file_input');
            if (fileInput) fileInput.value = '';
            const resetBtn = document.getElementById('edit_reset_file_btn');
            if (resetBtn) resetBtn.classList.add('hidden');
            const fileNameDisplay = document.getElementById('edit_file_name_display');
            if (fileNameDisplay) fileNameDisplay.textContent = 'Format: JPG, PNG, WEBP (Maks. 5 MB)';

            const previewImg = document.getElementById('edit_cover_preview');
            const emptyBox = document.getElementById('edit_cover_empty');
            if (cover) {
                if (previewImg) {
                    previewImg.src = cover;
                    previewImg.classList.remove('hidden');
                }
                if (emptyBox) emptyBox.classList.add('hidden');
            } else {
                if (previewImg) previewImg.classList.add('hidden');
                if (emptyBox) emptyBox.classList.remove('hidden');
            }

            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            });
        }

        function handleEditPackageClick(btn) {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const slug = btn.getAttribute('data-slug');
            const price = btn.getAttribute('data-price');
            const duration = btn.getAttribute('data-duration');
            const durationText = btn.getAttribute('data-duration-text');
            const badge = btn.getAttribute('data-category-badge');
            const cover = btn.getAttribute('data-cover-image');
            const description = btn.getAttribute('data-description');
            const routes = btn.getAttribute('data-routes');
            const updatedAt = btn.getAttribute('data-updated-at') || '';

            openEditPackageModal(id, name, price, duration, durationText, badge, cover, description, routes, slug, updatedAt);
        }

        function closeEditPackageModal() {
            const modal = document.getElementById('modalEditPackage');
            const card = document.getElementById('modalEditPackageCard');
            if (!modal) return;
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        // Close on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreatePackageModal();
                closeEditPackageModal();
            }
        });

        // Close on backdrop click
        ['modalCreatePackage', 'modalEditPackage'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('click', function(e) {
                    if (e.target === el) {
                        if (id === 'modalCreatePackage') closeCreatePackageModal();
                        if (id === 'modalEditPackage') closeEditPackageModal();
                    }
                });
            }
        });
    </script>
</x-admin-layout>
