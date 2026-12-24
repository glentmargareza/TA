<x-admin-layout title="Manajemen Ulasan Wisatawan | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Manajemen Ulasan & Testimoni Wisatawan" subtitle="Moderasi ulasan, verifikasi rating bintang, dan tanggapan pengalaman wisatawan Jeep Wukirsari." />

    <main class="p-4 sm:p-6 md:p-8 space-y-4 sm:space-y-6 flex-1">

        <!-- 3 KARTU STATISTIK ULASAN -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-5">
            <x-stat-card label="Total Ulasan Masuk" :value="$totalReviews" unit="Ulasan" subtext="Semua testimoni tersimpan" icon="users" />
            <x-stat-card label="Rata-Rata Penilaian" :value="number_format($avgRating, 1)" unit="/ 5.0" subtext="Indeks kepuasan wisatawan" icon="chart-bar" iconWrapper="bg-amber-100 text-amber-700" />
            <x-stat-card class="col-span-2 sm:col-span-1" label="Ulasan Bintang 5" :value="$fiveStarCount" unit="Ulasan" subtext="Rating sempurna bintang lima" icon="check" iconWrapper="bg-emerald-100 text-emerald-800" />
        </div>

        <!-- FILTER & PENCARIAN -->
        <x-admin.filter-card 
            :action="route('admin.reviews')" 
            :resetUrl="route('admin.reviews')"
            :grid="false"
            submitLabel="Cari"
            class="p-3.5 sm:p-4 mb-4 sm:mb-6">

            <!-- Filter Bintang (Radio Pills) -->
            <div class="relative w-full md:w-auto min-w-0">
                <div data-scroll="tabs" class="relative flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 pr-6 w-full md:w-auto text-xs no-scrollbar">
                <span class="text-xs font-bold text-merapiText-muted uppercase tracking-wider mr-1 shrink-0">Bintang:</span>
                
                <label class="relative cursor-pointer shrink-0">
                    <input type="radio" name="rating" value="" class="sr-only peer" {{ empty($rating) ? 'checked' : '' }}>
                    <span class="min-h-[44px] sm:min-h-[36px] px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center transition-all bg-wukirsari-sage text-merapiText-secondary hover:bg-slate-200 peer-checked:bg-wukirsari-primary peer-checked:text-white peer-checked:shadow-xs peer-checked:font-bold">
                        Semua
                    </span>
                </label>

                @for($s = 5; $s >= 1; $s--)
                <label class="relative cursor-pointer shrink-0">
                    <input type="radio" name="rating" value="{{ $s }}" class="sr-only peer" {{ (string)$rating === (string)$s ? 'checked' : '' }}>
                    <span class="min-h-[44px] sm:min-h-[36px] inline-flex items-center justify-center gap-1 px-3 rounded-xl text-xs font-semibold leading-none transition-all bg-wukirsari-sage text-merapiText-secondary hover:bg-slate-200 peer-checked:bg-wukirsari-primary peer-checked:text-white peer-checked:shadow-xs peer-checked:font-bold tabular-nums">
                        <x-icon name="star" class="w-3.5 h-3.5 text-amber-700 peer-checked:text-amber-300 shrink-0 -translate-y-[0.5px]" />
                        <span>{{ $s }}</span>
                    </span>
                </label>
                @endfor
                </div>
                <div class="pointer-events-none absolute inset-y-0 right-0 w-6 bg-gradient-to-l from-white via-white/80 to-transparent md:hidden"></div>
            </div>

            <!-- Input Search -->
            <div class="flex-1 min-w-0 sm:w-64 md:ml-auto">
                <input type="text" name="search" value="{{ $search }}" aria-label="Cari nama, kota, atau ulasan" placeholder="Cari nama, kota, ulasan..." class="w-full px-3.5 py-2 rounded-xl border border-wukirsari-border text-xs focus:ring-2 focus:ring-emerald-500 bg-wukirsari-cream shadow-2xs">
            </div>

        </x-admin.filter-card>

        <!-- TABEL DAFTAR ULASAN -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-wukirsari-border/80 shadow-xs overflow-hidden table-custom-container" data-table-container="true">
            <div class="p-4 sm:p-5 border-b border-wukirsari-border flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-merapiText-primary text-sm font-display">Daftar Seluruh Ulasan Masuk</h2>
                    <p class="text-xs text-merapiText-muted mt-0.5">Total ditampilkan: <span data-summary-badge="true">{{ $reviews->total() }}</span> ulasan wisatawan</p>
                </div>
            </div>

            <x-admin.table table-class="w-full text-left text-xs min-w-[680px]">
                <x-slot:mobile>
                    @forelse($reviews as $rev)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-bold text-sm text-merapiText-primary min-w-0">{{ $rev->user->name ?? 'Wisatawan' }}</div>
                            <span class="inline-flex items-center justify-center gap-1 text-amber-700 font-bold leading-none bg-amber-50 px-2.5 py-1 rounded-full border border-amber-200 text-xs tabular-nums shrink-0">
                                <x-icon name="star" class="w-3.5 h-3.5 text-amber-700 shrink-0" />
                                <span>{{ $rev->rating }}.0</span>
                            </span>
                        </div>
                        <div class="space-y-1 text-xs text-merapiText-secondary">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-merapiText-muted shrink-0">Paket:</span>
                                <span class="text-merapiText-primary font-medium text-right">{{ $rev->package->name ?? 'Tour Jeep Merapi' }}</span>
                            </div>
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-merapiText-muted shrink-0">Waktu:</span>
                                <span class="text-merapiText-primary tabular-nums">{{ $rev->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-merapiText-secondary italic pt-1 break-words">"{{ $rev->comment }}"</p>
                        </div>
                        <div class="flex items-center justify-end pt-1">
                            <x-admin.action-group>
                                <x-action-button type="edit" onclick="handleAdminEditReview(this)" data-id="{{ $rev->id }}" data-rating="{{ $rev->rating }}" data-city="{{ $rev->city }}" data-comment="{{ $rev->comment }}" title="Edit Ulasan" />
                                <form action="{{ route('reviews.destroy', $rev->id) }}" method="POST" class="inline-flex"
                                      data-confirm-title="Hapus Ulasan"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus ulasan dari <strong class='text-merapiText-primary font-bold'>{{ $rev->reviewer_name }}</strong> secara permanen?"
                                      data-confirm-type="danger" data-confirm-text="Ya, Hapus Ulasan" data-confirm-cancel="Batal">
                                    @csrf
                                    @method('DELETE')
                                    <x-action-button type="delete" as="submit" title="Hapus Ulasan" />
                                </form>
                            </x-admin.action-group>
                        </div>
                    </div>
                    @empty
                    <div class="py-10 px-4 text-center text-xs text-merapiText-muted">Tidak Ada Ulasan yang Sesuai.</div>
                    @endforelse
                </x-slot:mobile>

                <x-slot:head>
                    <tr>
                        <th class="py-3 px-4">Wisatawan</th>
                        <th class="py-3 px-4">Paket Wisata</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Rating</th>
                        <th class="py-3 px-4">Komentar / Pengalaman</th>
                        <th class="py-3 px-4 whitespace-nowrap">Waktu</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </x-slot:head>
                        @forelse($reviews as $rev)
                        <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 font-bold flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($rev->user->name ?? 'W', 0, 1)) }}
                                    </div>
                                    <div>
                                        <span class="font-bold text-merapiText-primary block">{{ $rev->user->name ?? 'Wisatawan' }}</span>
                                        <span class="text-xs text-merapiText-muted block">{{ $rev->city ?? 'Indonesia' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-merapiText-secondary font-medium">
                                {{ $rev->package->name ?? 'Tour Jeep Merapi' }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <span class="inline-flex items-center justify-center gap-1 text-amber-700 font-bold leading-none bg-amber-50 px-2.5 py-1 rounded-full border border-amber-200 text-xs tabular-nums">
                                    <x-icon name="star" class="w-3.5 h-3.5 text-amber-700 shrink-0 -translate-y-[0.5px]" />
                                    <span>{{ $rev->rating }}.0</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 max-w-sm text-merapiText-secondary italic">
                                "{{ $rev->comment }}"
                            </td>
                            <td class="py-3.5 px-4 text-merapiText-muted text-xs whitespace-nowrap">
                                <div>{{ $rev->created_at->diffForHumans() }}</div>
                                <div class="text-xs text-merapiText-muted">{{ $rev->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <x-admin.action-group>
                                    <!-- Tombol Edit Admin -->
                                    <x-action-button 
                                        type="edit"
                                        onclick="handleAdminEditReview(this)"
                                        data-id="{{ $rev->id }}"
                                        data-rating="{{ $rev->rating }}"
                                        data-city="{{ $rev->city }}"
                                        data-comment="{{ $rev->comment }}"
                                        title="Edit Ulasan" />

                                    <!-- Tombol Hapus Admin -->
                                    <form action="{{ route('reviews.destroy', $rev->id) }}" method="POST" class="inline-flex"
                                          data-confirm-title="Hapus Ulasan"
                                          data-confirm-message="Apakah Anda yakin ingin menghapus ulasan dari <strong class='text-merapiText-primary font-bold'>{{ $rev->reviewer_name }}</strong> secara permanen?"
                                          data-confirm-type="danger"
                                          data-confirm-text="Ya, Hapus Ulasan"
                                          data-confirm-cancel="Batal">
                                        @csrf
                                        @method('DELETE')
                                        <x-action-button type="delete" as="submit" title="Hapus Ulasan" />
                                    </form>
                                </x-admin.action-group>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state 
                                    title="Belum ada ulasan yang sesuai" 
                                    description="Coba sesuaikan kata kunci pencarian atau pilih filter bintang lainnya." 
                                    icon="search" />
                            </td>
                        </tr>
                        @endforelse

            @if($reviews->hasPages())
            <x-slot:footer>
                {{ $reviews->links() }}
            </x-slot:footer>
            @endif
        </x-admin.table>

    </main>

    <!-- MODAL EDIT ULASAN (ADMIN) -->
    <div id="adminEditReviewModal" role="dialog" aria-modal="true" aria-label="Edit Ulasan Wisatawan" onclick="if(event.target === this) closeAdminEditReviewModal()" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4 hidden select-none">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-wukirsari-border transform transition-all duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-wukirsari-border mb-4">
                <h2 class="font-bold text-merapiText-primary text-sm font-display">Edit Ulasan Wisatawan</h2>
                <button type="button" onclick="closeAdminEditReviewModal()" class="btn-icon rounded-lg hover:bg-wukirsari-sage text-merapiText-muted hover:text-merapiText-secondary flex items-center justify-center transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-icon name="x-mark" class="w-4 h-4" />
                </button>
            </div>

            <form id="adminEditReviewForm" action="" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-merapiText-primary mb-1">Rating Bintang *</label>
                    <select name="rating" id="adminEditRatingSelect" required class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border text-xs focus:ring-2 focus:ring-emerald-500">
                        <option value="5">5 Bintang - Sangat Puas</option>
                        <option value="4">4 Bintang - Puas</option>
                        <option value="3">3 Bintang - Cukup</option>
                        <option value="2">2 Bintang - Kurang</option>
                        <option value="1">1 Bintang - Kecewa</option>
                    </select>
                </div>

                <div>
                    <label for="adminEditCityInput" class="block text-xs font-semibold text-merapiText-primary mb-1">Kota Asal Wisatawan</label>
                    <input type="text" name="city" id="adminEditCityInput" placeholder="Contoh: Jakarta / Surabaya" class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border text-xs focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="adminEditCommentTextarea" class="block text-xs font-semibold text-merapiText-primary mb-1">Isi Ulasan / Komentar *</label>
                    <textarea name="comment" id="adminEditCommentTextarea" rows="4" required class="w-full px-3.5 py-2.5 rounded-xl border border-wukirsari-border text-xs focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeAdminEditReviewModal()" class="px-4 py-2 rounded-xl border border-wukirsari-border text-merapiText-secondary hover:bg-wukirsari-cream text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <x-slot:scripts>
        <script>
            function handleAdminEditReview(btn) {
                if (!btn) return;
                const id = btn.getAttribute('data-id');
                const rating = btn.getAttribute('data-rating') || '5';
                const city = btn.getAttribute('data-city') || '';
                const comment = btn.getAttribute('data-comment') || '';

                const modal = document.getElementById('adminEditReviewModal');
                const form = document.getElementById('adminEditReviewForm');
                const ratingSelect = document.getElementById('adminEditRatingSelect');
                const cityInput = document.getElementById('adminEditCityInput');
                const commentText = document.getElementById('adminEditCommentTextarea');

                if (!modal || !form) return;

                form.action = "{{ url('/reviews') }}/" + id;
                ratingSelect.value = rating;
                cityInput.value = city;
                commentText.value = comment;

                modal.classList.remove('hidden');
            }

            function closeAdminEditReviewModal() {
                const modal = document.getElementById('adminEditReviewModal');
                if (modal) modal.classList.add('hidden');
            }
        </script>
    </x-slot:scripts>

</x-admin-layout>
