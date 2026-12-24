<x-admin-layout title="Notifikasi & Aktivitas Operasional | Admin Jeep Wukirsari">

    <!-- Header Bersih & Sejajar dengan Container Daftar -->
    <x-admin.header
        title="Notifikasi & Aktivitas"
        subtitle="Pemberitahuan transaksi pembayaran, alokasi armada, dan mutasi driver secara real-time."
        maxWidth="max-w-[960px]">
        <x-slot:actions>
            @if($unreadNotificationsCount > 0)
            <form id="markAllReadForm" action="{{ route('admin.notifications.markAllRead') }}" method="POST">
                @csrf
                <button type="submit" class="btn-sm inline-flex items-center gap-2 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white shadow-2xs transition-all cursor-pointer active:scale-95">
                    <x-icon name="check" class="w-4 h-4 shrink-0" />
                    <span>Tandai Semua Dibaca (<span id="markAllReadCount" class="tabular-nums">{{ $unreadNotificationsCount }}</span>)</span>
                </button>
            </form>
            @endif
        </x-slot:actions>
    </x-admin.header>

    <main class="px-4 sm:px-8 py-4 sm:py-6 flex-1 w-full">
        <div class="max-w-[960px] mx-auto w-full space-y-4 sm:space-y-5">

            @php
                \Carbon\Carbon::setLocale('id');
                $totalAll = $totalActivities ?? ($activities->total() ?? 0);
                $counts = $typeCounts ?? [];
                $currentType = $type ?? 'ALL';

                $filterTabs = [
                    ['key' => 'ALL',               'label' => 'Semua',             'count' => $totalAll],
                    ['key' => 'PAYMENT_SUCCESS',   'label' => 'Pembayaran',        'count' => $counts['PAYMENT_SUCCESS'] ?? 0],
                    ['key' => 'AUTO_ASSIGN',       'label' => 'Penugasan Armada',  'count' => $counts['AUTO_ASSIGN'] ?? 0],
                    ['key' => 'NOTIFICATION_WA',   'label' => 'WhatsApp Tiket',    'count' => $counts['NOTIFICATION_WA'] ?? 0],
                    ['key' => 'ADMIN_ACTION',      'label' => 'Aktivitas Admin',   'count' => $counts['ADMIN_ACTION'] ?? 0],
                    ['key' => 'BOOKING_NEW',       'label' => 'Pesanan Baru',      'count' => $counts['BOOKING_NEW'] ?? 0],
                    ['key' => 'BOOKING_CANCELLED', 'label' => 'Pembatalan',        'count' => $counts['BOOKING_CANCELLED'] ?? 0],
                    ['key' => 'SCHEDULE_FULL',     'label' => 'Jadwal Penuh',      'count' => $counts['SCHEDULE_FULL'] ?? 0],
                ];

                $typeStyles = [
                    'PAYMENT_SUCCESS'   => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'label' => 'Pembayaran',          'icon' => 'cash'],
                    'BOOKING_PAYMENT'   => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'label' => 'Pembayaran Transfer', 'icon' => 'cash'],
                    'BOOKING_CASH'      => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'label' => 'Pembayaran Tunai',    'icon' => 'cash'],
                    'AUTO_ASSIGN'       => ['bg' => 'bg-sky-50 text-sky-700 border-sky-200',          'label' => 'Penugasan Armada',    'icon' => 'car'],
                    'NOTIFICATION_WA'   => ['bg' => 'bg-teal-50 text-teal-700 border-teal-200',          'label' => 'WhatsApp',            'icon' => 'whatsapp'],
                    'ADMIN_ACTION'      => ['bg' => 'bg-amber-50 text-amber-700 border-amber-200',       'label' => 'Aktivitas Admin',     'icon' => 'user'],
                    'EXPENSE'           => ['bg' => 'bg-amber-50 text-amber-700 border-amber-200',       'label' => 'Aktivitas Admin',     'icon' => 'user'],
                    'BOOKING_NEW'       => ['bg' => 'bg-wukirsari-sage text-wukirsari-primary border-wukirsari-border', 'label' => 'Pesanan Baru', 'icon' => 'calendar'],
                    'BOOKING_CANCELLED' => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200',          'label' => 'Pembatalan',          'icon' => 'trash'],
                    'SCHEDULE_FULL'     => ['bg' => 'bg-orange-50 text-orange-700 border-orange-200',    'label' => 'Jadwal Penuh',        'icon' => 'clock'],
                ];

                $emptyMessages = [
                    'PAYMENT_SUCCESS'   => ['title' => 'Belum Ada Notifikasi Pembayaran',      'desc' => 'Riwayat pembayaran masuk, transfer bank, maupun pembayaran tunai loket akan muncul di sini.'],
                    'AUTO_ASSIGN'       => ['title' => 'Belum Ada Penugasan Armada',           'desc' => 'Aktivitas alokasi otomatis driver dan unit Jeep ke pesanan wisatawan akan muncul di sini.'],
                    'NOTIFICATION_WA'   => ['title' => 'Belum Ada Notifikasi WhatsApp',        'desc' => 'Log pengiriman e-tiket dan konfirmasi WhatsApp ke wisatawan akan tampil di sini.'],
                    'ADMIN_ACTION'      => ['title' => 'Belum Ada Aktivitas Admin',            'desc' => 'Catatan perubahan data armada, driver, pelunasan loket, dan pengeluaran akan tampil di sini.'],
                    'BOOKING_NEW'       => ['title' => 'Belum Ada Pesanan Baru',               'desc' => 'Notifikasi pemesanan paket Jeep baru dari wisatawan akan muncul di sini.'],
                    'BOOKING_CANCELLED' => ['title' => 'Tidak Ada Pembatalan Pesanan',         'desc' => 'Belum ada riwayat pembatalan pesanan maupun pelepasan kuota armada.'],
                    'SCHEDULE_FULL'     => ['title' => 'Belum Ada Peringatan Jadwal Penuh',    'desc' => 'Peringatan saat kuota Jeep pada sesi tertentu mencapai batas maksimal akan muncul di sini.'],
                ];
            @endphp

            <!-- FILTER KATEGORI (SCROLL HORIZONTAL DENGAN FADE & PANAH NAVIGASI) -->
            <div class="relative rounded-2xl bg-slate-200/75 p-1">
                <nav id="notificationTabsNav"
                     data-scroll="tabs"
                     role="tablist"
                     aria-label="Filter kategori notifikasi"
                     class="flex items-center gap-1 overflow-x-auto no-scrollbar scroll-smooth pr-8 sm:pr-10">
                    @foreach($filterTabs as $tab)
                        @php
                            $isActive = $currentType === $tab['key'];
                            $isEmptyTab = !$isActive && $tab['count'] === 0;
                        @endphp
                        <a href="{{ route('admin.notifications', ['type' => $tab['key']]) }}"
                           role="tab"
                           aria-selected="{{ $isActive ? 'true' : 'false' }}"
                           @if($isActive) data-active-tab="true" aria-current="page" @endif
                           @if($isEmptyTab) aria-disabled="true" @endif
                           class="min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-2 px-3 rounded-xl text-xs font-semibold transition-all shrink-0 whitespace-nowrap {{ $isActive ? 'bg-white text-merapiText-primary shadow-2xs' : ($isEmptyTab ? 'opacity-65 text-merapiText-primary hover:opacity-90 hover:bg-white/40' : 'text-merapiText-primary hover:text-merapiText-primary hover:bg-white/60') }}">
                            <span>{{ $tab['label'] }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-xs font-bold tabular-nums leading-none {{ $isActive ? 'bg-wukirsari-primary text-white' : ($isEmptyTab ? 'bg-slate-300/70 text-merapiText-primary' : 'bg-slate-300/80 text-merapiText-primary') }}">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </nav>

                <!-- Fade + Panah Kiri -->
                <div id="tabScrollLeftWrap" class="hidden pointer-events-none absolute inset-y-1 left-1 w-10 rounded-l-xl bg-gradient-to-r from-slate-200 via-slate-200/85 to-transparent flex items-center justify-start pl-0.5">
                    <button type="button"
                            id="tabScrollLeftBtn"
                            aria-label="Geser tab ke kiri"
                            class="pointer-events-auto btn-icon rounded-lg bg-white/95 hover:bg-white text-merapiText-primary border border-wukirsari-border/80 shadow-2xs inline-flex items-center justify-center transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 -translate-x-px shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                </div>

                <!-- Fade + Panah Kanan -->
                <div id="tabScrollRightWrap" class="hidden pointer-events-none absolute inset-y-1 right-1 w-12 rounded-r-xl bg-gradient-to-l from-slate-200 via-slate-200/85 to-transparent flex items-center justify-end pr-0.5">
                    <button type="button"
                            id="tabScrollRightBtn"
                            aria-label="Geser tab ke kanan"
                            class="pointer-events-auto btn-icon rounded-lg bg-white/95 hover:bg-white text-merapiText-primary border border-wukirsari-border/80 shadow-2xs inline-flex items-center justify-center transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 translate-x-px shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- DAFTAR NOTIFIKASI -->
            <div id="notificationListContainer" class="bg-white rounded-2xl border border-wukirsari-border/90 shadow-2xs overflow-hidden transition-opacity duration-150">

                @php
                    $groupedActivities = $activities->getCollection()->groupBy(function ($item) {
                        return $item->created_at->format('Y-m-d');
                    });
                @endphp

                @forelse($groupedActivities as $dateString => $itemsOnDate)
                    @php
                        $carbonDate = \Carbon\Carbon::parse($dateString);
                        if ($carbonDate->isToday()) {
                            $labelDate = 'Hari Ini (' . $carbonDate->isoFormat('D MMMM Y') . ')';
                        } elseif ($carbonDate->isYesterday()) {
                            $labelDate = 'Kemarin (' . $carbonDate->isoFormat('D MMMM Y') . ')';
                        } else {
                            $labelDate = $carbonDate->isoFormat('dddd, D MMMM Y');
                        }
                    @endphp

                    <!-- Header Grup Tanggal -->
                    <div class="px-4 sm:px-6 py-2.5 bg-wukirsari-cream border-b border-t first:border-t-0 border-wukirsari-border/75 flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-merapiText-primary">{{ $labelDate }}</span>
                        <span class="text-xs font-medium text-merapiText-secondary tabular-nums">{{ count($itemsOnDate) }} aktivitas</span>
                    </div>

                    <div class="divide-y divide-wukirsari-border/75">
                        @foreach($itemsOnDate as $act)
                            @php
                                $style = $typeStyles[$act->type] ?? [
                                    'bg'    => 'bg-wukirsari-sage text-merapiText-primary border-wukirsari-border',
                                    'label' => 'Aktivitas Sistem',
                                    'icon'  => 'cog',
                                ];

                                $cleanTitle = \App\Models\ActivityLog::cleanTitle($act->title ?? '');
                                if ($cleanTitle === '') {
                                    $cleanTitle = $style['label'];
                                }

                                $rawMessage = (string) ($act->message ?? '');
                                preg_match('/#(WKR-[A-Z0-9\-]+)/i', $rawMessage, $codeMatch);
                                $bookingCode = $codeMatch[1] ?? ($act->metadata['booking_code'] ?? null);
                                $targetUrl = $act->link ?: ($bookingCode ? route('admin.bookings', ['search' => $bookingCode]) : null);

                                $escapedMessage = e($rawMessage);
                                // 1. Hanya kode booking (#WKR-xxxx) yang dijadikan chip link ke detail booking
                                $formattedMessage = preg_replace_callback('/#(WKR-[A-Z0-9\-]+)/i', function ($m) {
                                    $url = e(route('admin.bookings', ['search' => $m[1]]));
                                    return '<a href="' . $url . '" onclick="event.stopPropagation()" class="relative z-10 inline-flex items-center whitespace-nowrap px-1.5 py-0.5 rounded-lg bg-wukirsari-sage hover:bg-wukirsari-sage text-merapiText-primary hover:text-wukirsari-primary font-semibold text-xs tabular-nums border border-wukirsari-border/90 transition-colors">#' . e($m[1]) . '</a>';
                                }, $escapedMessage);

                                // 2. Nomor unit (#24, #17, dll.) cukup bold biasa tanpa chip
                                $formattedMessage = preg_replace('/#(\d+)\b/', '<strong class="font-semibold text-merapiText-primary tabular-nums">#$1</strong>', $formattedMessage);

                                // 3. Nominal Rp dibuat bold + tabular-nums
                                $formattedMessage = preg_replace('/Rp\s?[\d.,]+/', '<strong class="font-bold text-merapiText-primary money">$0</strong>', $formattedMessage);
                            @endphp

                            <div class="notification-row group relative px-4 py-3.5 sm:px-6 sm:py-4 flex items-start gap-3 sm:gap-4 transition-colors cursor-pointer {{ !$act->is_read ? 'bg-wukirsari-sage/55 hover:bg-wukirsari-sage/85' : 'bg-white hover:bg-wukirsari-cream/80' }}"
                                 data-id="{{ $act->id }}"
                                 data-read="{{ $act->is_read ? '1' : '0' }}"
                                 data-mark-url="{{ route('admin.notifications.markRead', $act->id) }}"
                                 data-href="{{ $targetUrl ?? '' }}"
                                 onclick="handleNotificationRowClick(event, this)"
                                 role="button"
                                 tabindex="0"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();handleNotificationRowClick(event,this);}">

                                <!-- Ikon Kategori -->
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl {{ $style['bg'] }} border flex items-center justify-center shrink-0 mt-0.5"
                                     title="{{ $style['label'] }}"
                                     aria-label="{{ $style['label'] }}">
                                    <x-icon :name="$style['icon']" class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" />
                                </div>

                                <!-- Konten Utama -->
                                <div class="flex-1 min-w-0">
                                    <!-- Baris Judul, Status Baca, Timestamp & Aksi Sejajar Vertikal -->
                                    <div class="flex items-start justify-between gap-2 sm:gap-3">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0 pt-0.5">
                                            @if(!$act->is_read)
                                                <span class="unread-dot w-2 h-2 rounded-full bg-wukirsari-primary" aria-label="Belum dibaca"></span>
                                            @endif

                                            <h2 class="notification-title text-sm leading-snug {{ !$act->is_read ? 'font-bold text-merapiText-primary' : 'font-semibold text-merapiText-primary' }}">
                                                {{ $cleanTitle }}
                                            </h2>

                                            <span class="text-xs text-merapiText-secondary tabular-nums whitespace-nowrap">
                                                {{ $act->created_at->format('H:i') }} WIB &middot; {{ \App\Models\ActivityLog::relativeTime($act->created_at) }}
                                            </span>
                                        </div>

                                        <!-- Aksi Per Item: tampil saat hover di desktop pada semua item, ikon kecil tetap terlihat di mobile -->
                                        <div class="shrink-0">
                                            @if(!$act->is_read)
                                                <button type="button"
                                                        onclick="markSingleNotificationRead(event, {{ $act->id }})"
                                                        title="Tandai dibaca"
                                                        aria-label="Tandai notifikasi ini sudah dibaca"
                                                        class="mark-read-btn inline-flex items-center justify-center gap-1.5 w-10 h-10 sm:w-auto sm:h-auto sm:px-2.5 sm:py-1 rounded-lg text-xs font-semibold text-wukirsari-primary bg-white/95 hover:bg-wukirsari-primary hover:text-white border border-wukirsari-border shadow-2xs opacity-100 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 transition-all cursor-pointer">
                                                    <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                                    <span class="hidden sm:inline">Tandai dibaca</span>
                                                </button>
                                            @else
                                                <span class="read-badge inline-flex items-center justify-center gap-1 w-7 h-7 sm:w-auto sm:h-auto sm:px-2 sm:py-1 rounded-lg text-xs font-medium text-merapiText-secondary bg-wukirsari-cream border border-wukirsari-border/80 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity"
                                                      title="Sudah dibaca"
                                                      aria-label="Sudah dibaca">
                                                    <x-icon name="check" class="w-3.5 h-3.5 shrink-0 text-merapiText-secondary" />
                                                    <span class="hidden sm:inline">Dibaca</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Deskripsi (lebar baris maksimal 70ch agar nyaman dibaca) -->
                                    @if($rawMessage !== '')
                                        <p class="text-[13px] text-merapiText-secondary leading-relaxed font-normal max-w-[70ch] mt-1">
                                            {!! $formattedMessage !!}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                @empty
                    @php
                        $emptyInfo = $emptyMessages[$currentType] ?? [
                            'title' => 'Tidak Ada Notifikasi pada Kategori Ini',
                            'desc'  => 'Belum ada riwayat aktivitas terbaru yang sesuai dengan filter yang dipilih.',
                        ];
                    @endphp
                    <x-empty-state
                        :title="$emptyInfo['title']"
                        :description="$emptyInfo['desc']"
                        icon="bell">
                        @if($currentType !== 'ALL')
                        <x-slot:action>
                            <a href="{{ route('admin.notifications', ['type' => 'ALL']) }}"
                               data-ajax-filter="true"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover text-white text-xs font-semibold shadow-2xs transition-colors">
                                <span>Lihat Semua Aktivitas</span>
                            </a>
                        </x-slot:action>
                        @endif
                    </x-empty-state>
                @endforelse

                @if($activities->hasPages())
                <div id="notificationPagination" class="p-4 border-t border-wukirsari-border flex justify-center bg-wukirsari-cream/50">
                    {{ $activities->links() }}
                </div>
                @endif
            </div>

        </div>
    </main>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabsNav = document.getElementById('notificationTabsNav');
            const leftWrap = document.getElementById('tabScrollLeftWrap');
            const rightWrap = document.getElementById('tabScrollRightWrap');
            const leftBtn = document.getElementById('tabScrollLeftBtn');
            const rightBtn = document.getElementById('tabScrollRightBtn');

            function updateTabScrollIndicators() {
                if (!tabsNav) return;
                const maxScroll = tabsNav.scrollWidth - tabsNav.clientWidth;
                if (maxScroll <= 4) {
                    leftWrap?.classList.add('hidden');
                    rightWrap?.classList.add('hidden');
                    return;
                }
                leftWrap?.classList.toggle('hidden', tabsNav.scrollLeft <= 4);
                rightWrap?.classList.toggle('hidden', tabsNav.scrollLeft >= maxScroll - 4);
            }

            const activeTab = document.querySelector('[data-active-tab="true"]');
            if (activeTab) {
                activeTab.scrollIntoView({ behavior: 'instant', block: 'nearest', inline: 'center' });
            }

            updateTabScrollIndicators();
            tabsNav?.addEventListener('scroll', updateTabScrollIndicators, { passive: true });
            window.addEventListener('resize', updateTabScrollIndicators, { passive: true });

            leftBtn?.addEventListener('click', function () {
                tabsNav?.scrollBy({ left: -180, behavior: 'smooth' });
            });
            rightBtn?.addEventListener('click', function () {
                tabsNav?.scrollBy({ left: 180, behavior: 'smooth' });
            });

            // Filtering & pagination tanpa reload halaman (progressive enhancement)
            let activeAbortController = null;

            async function loadNotificationsWithoutReload(url, pushHistory = true) {
                const listContainer = document.getElementById('notificationListContainer');
                if (!listContainer) {
                    window.location.href = url;
                    return;
                }

                if (activeAbortController) {
                    activeAbortController.abort();
                }
                activeAbortController = new AbortController();

                listContainer.classList.add('opacity-60', 'pointer-events-none');

                try {
                    const response = await fetch(url, {
                        signal: activeAbortController.signal,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html'
                        }
                    });

                    if (!response.ok) {
                        window.location.href = url;
                        return;
                    }

                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const nextTabsNav = doc.getElementById('notificationTabsNav');
                    const nextListContainer = doc.getElementById('notificationListContainer');

                    if (!nextTabsNav || !nextListContainer) {
                        window.location.href = url;
                        return;
                    }

                    if (tabsNav) {
                        const prevScrollLeft = tabsNav.scrollLeft;
                        tabsNav.innerHTML = nextTabsNav.innerHTML;
                        tabsNav.scrollLeft = prevScrollLeft;

                        const newActiveTab = tabsNav.querySelector('[data-active-tab="true"]');
                        if (newActiveTab) {
                            newActiveTab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                        }
                        updateTabScrollIndicators();
                    }

                    listContainer.innerHTML = nextListContainer.innerHTML;

                    if (pushHistory) {
                        window.history.pushState({ url: url }, '', url);
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        window.location.href = url;
                    }
                } finally {
                    listContainer.classList.remove('opacity-60', 'pointer-events-none');
                }
            }

            document.addEventListener('click', function (event) {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

                const tabLink = event.target.closest('#notificationTabsNav a');
                const paginationLink = event.target.closest('#notificationPagination a');
                const emptyActionLink = event.target.closest('#notificationListContainer [data-ajax-filter="true"]');
                const link = tabLink || paginationLink || emptyActionLink;

                if (!link || !link.href) return;

                event.preventDefault();
                loadNotificationsWithoutReload(link.href, true);
            });

            window.addEventListener('popstate', function () {
                loadNotificationsWithoutReload(window.location.href, false);
            });
        });

        function updateRowAsRead(row, unreadCount) {
            if (!row || row.dataset.read === '1') return;
            row.dataset.read = '1';
            row.classList.remove('bg-wukirsari-sage/55', 'hover:bg-wukirsari-sage/85');
            row.classList.add('bg-white', 'hover:bg-wukirsari-cream/80');

            const dot = row.querySelector('.unread-dot');
            if (dot) dot.remove();

            const title = row.querySelector('.notification-title');
            if (title) {
                title.classList.remove('font-bold', 'text-merapiText-primary');
                title.classList.add('font-semibold', 'text-merapiText-primary');
            }

            const btn = row.querySelector('.mark-read-btn');
            if (btn && btn.parentElement) {
                btn.parentElement.innerHTML = `
                    <span class="read-badge inline-flex items-center justify-center gap-1 w-7 h-7 sm:w-auto sm:h-auto sm:px-2 sm:py-1 rounded-lg text-xs font-medium text-merapiText-secondary bg-wukirsari-cream border border-wukirsari-border/80 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity" title="Sudah dibaca" aria-label="Sudah dibaca">
                        <svg class="w-3.5 h-3.5 shrink-0 text-merapiText-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span class="hidden sm:inline">Dibaca</span>
                    </span>
                `;
            }

            if (typeof unreadCount === 'number') {
                const countEl = document.getElementById('markAllReadCount');
                const formEl = document.getElementById('markAllReadForm');
                if (unreadCount <= 0 && formEl) {
                    formEl.remove();
                } else if (countEl) {
                    countEl.textContent = unreadCount;
                }
            }
        }

        function sendMarkReadRequest(url, keepalive = false) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            return fetch(url, {
                method: 'POST',
                keepalive: keepalive,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(res => res.ok ? res.json() : null).catch(() => null);
        }

        function markSingleNotificationRead(event, id) {
            event.stopPropagation();
            const row = document.querySelector(`.notification-row[data-id="${id}"]`);
            if (!row) return;
            const markUrl = row.dataset.markUrl;
            sendMarkReadRequest(markUrl).then(data => {
                updateRowAsRead(row, data?.unread_count);
            });
        }

        function handleNotificationRowClick(event, row) {
            if (event.target.closest('a, button')) return;

            const isUnread = row.dataset.read !== '1';
            const markUrl = row.dataset.markUrl;
            const href = row.dataset.href;

            if (href) {
                if (isUnread && markUrl) {
                    sendMarkReadRequest(markUrl, true);
                }
                window.location.href = href;
                return;
            }

            if (isUnread && markUrl) {
                sendMarkReadRequest(markUrl).then(data => {
                    updateRowAsRead(row, data?.unread_count);
                });
            }
        }
    </script>
    @endpush

</x-admin-layout>
