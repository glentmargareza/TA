<x-admin-layout title="Manajemen Keamanan | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Manajemen Keamanan & Pemeliharaan" subtitle="Kelola backup dan pemulihan database, audit keamanan dependensi, dan status header keamanan aplikasi.">
        <x-slot:actions>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl border border-slate-200 hover:bg-slate-50 active:scale-95 text-slate-700 text-xs font-bold transition-colors shadow-2xs">
                <x-icon name="home" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-emerald-700 shrink-0" />
                <span>Lihat Beranda</span>
            </a>
        </x-slot:actions>
    </x-admin.header>

    <main class="p-3.5 sm:p-6 md:p-8 space-y-4 sm:space-y-6 flex-1 max-w-6xl w-full mx-auto">

        @if(session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif

        @if(session('error'))
            <x-alert type="danger" :message="session('error')" />
        @endif

        @if($errors->any())
            <x-alert type="danger" :message="$errors->first()" />
        @endif

        @php
            $backupCount = $backupCount ?? ($backups instanceof \Illuminate\Pagination\AbstractPaginator ? $backups->total() : count($backups));
            $latestBackup = $latestBackup ?? ($backups instanceof \Illuminate\Pagination\AbstractPaginator ? $backups->first() : ($backups[0] ?? null));

            $auditCounts = $auditReport['summary']['counts'] ?? null;
            $auditTotal = is_array($auditCounts) ? (int) ($auditCounts['total'] ?? 0) : null;
            $auditStatus = $auditReport['summary']['status'] ?? 'not_run';

            $classifyAuditToolError = static function (?string $rawError): string {
                $err = strtolower((string) $rawError);
                if (
                    str_contains($err, 'not recognized')
                    || str_contains($err, 'not found')
                    || str_contains($err, 'tidak ditemukan')
                    || str_contains($err, 'native stack trace')
                    || str_contains($err, 'assertion failed')
                    || str_contains($err, 'csprng')
                    || str_contains($err, 'node.exe')
                    || str_contains($err, 'no such file')
                    || str_contains($err, 'cannot run')
                ) {
                    return 'unavailable';
                }

                if (str_contains($err, 'timeout') || str_contains($err, 'timed out')) {
                    return 'timeout';
                }

                return 'failed';
            };

            $auditToolErrors = [];
            if ($auditReport !== null) {
                foreach (['composer', 'npm'] as $tKey) {
                    if (($auditReport[$tKey]['status'] ?? null) === 'error') {
                        $auditToolErrors[] = $classifyAuditToolError($auditReport[$tKey]['error'] ?? '');
                    }
                }
            }

            $auditUiState = match (true) {
                $auditReport === null => 'not_run',
                $auditStatus === 'clean' => 'clean',
                $auditStatus === 'vulnerable' || ($auditTotal !== null && $auditTotal > 0) => 'vulnerable',
                $auditToolErrors !== [] && collect($auditToolErrors)->every(fn ($c) => $c === 'unavailable') => 'unavailable',
                default => 'failed',
            };

            $auditCardValue = match ($auditUiState) {
                'not_run' => 'Belum Audit',
                'clean' => 'Aman',
                'vulnerable' => 'Ada temuan',
                'unavailable' => 'Belum tersedia',
                'failed' => 'Gagal dijalankan',
            };
            $auditCardUnit = match ($auditUiState) {
                'clean' => '0 Kerentanan',
                'vulnerable' => $auditTotal . ' Kerentanan',
                default => null,
            };
            $auditCardVariant = match ($auditUiState) {
                'not_run' => 'slate',
                'clean' => 'emerald',
                'vulnerable' => 'rose',
                'unavailable' => 'slate',
                'failed' => 'amber',
            };
            $auditCardSubtext = match ($auditUiState) {
                'not_run' => 'Klik Jalankan Audit di tab Audit Dependensi',
                'unavailable' => 'Perintah audit belum tersedia di server ini.',
                'failed' => 'Pemeriksaan melebihi batas waktu atau mengalami kendala.',
                default => 'Terakhir: ' . ($auditReport['checked_at_formatted'] ?? '-'),
            };

            $headersActiveCount = (int) ($headersReport['active_count'] ?? 0);
            $headersTotalChecked = (int) ($headersReport['total_checked'] ?? 6);
            $headersInactiveItems = collect($headersReport['headers'] ?? [])->filter(fn ($h) => empty($h['is_active']))->values();
            $headersInactiveCount = $headersInactiveItems->count();
            $headersHasError = !empty($headersReport['http_error']);
            $headersCardSubtext = match (true) {
                $headersHasError => 'Kendala pemeriksaan HTTP',
                $headersInactiveCount > 0 => $headersInactiveCount . ' belum aktif',
                default => ($headersReport['registered_in_kernel'] ?? false) ? 'Semua header aktif' : 'Middleware belum terdaftar',
            };
        @endphp

        <!-- RINGKASAN STATUS KEAMANAN -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-5">
            <x-stat-card
                label="Backup Database"
                :value="$backupCount"
                unit="File SQL"
                :subtext="$latestBackup ? 'Terakhir: ' . $latestBackup['created_at_formatted'] : 'Belum ada file backup'"
                icon="database"
                variant="emerald" />

            <x-stat-card
                label="Audit Dependensi"
                :value="$auditCardValue"
                :unit="$auditCardUnit"
                :subtext="$auditCardSubtext"
                icon="clipboard-check"
                :variant="$auditCardVariant" />

            <x-stat-card
                label="Security Headers"
                :value="$headersHasError ? 'Gagal' : ($headersActiveCount . '/' . $headersTotalChecked)"
                :unit="$headersHasError ? null : 'Aktif'"
                :subtext="$headersCardSubtext"
                icon="shield-check"
                :variant="$headersHasError ? 'rose' : ($headersActiveCount > 0 ? 'sky' : 'amber')" />
        </div>

        <!-- NAVIGASI TAB MANAJEMEN KEAMANAN -->
        <div class="relative">
            <div role="tablist" aria-label="Kategori keamanan" data-scroll="tabs" class="bg-white p-1.5 rounded-2xl border border-wukirsari-border shadow-2xs flex items-center gap-1 overflow-x-auto no-scrollbar scroll-smooth pr-6">
            <button type="button" role="tab" aria-selected="true" aria-controls="tab-content-backup" onclick="switchSecurityTab('backup')" id="tab-btn-backup"
                    class="security-tab-btn min-h-[44px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="database" class="w-4 h-4 shrink-0" />
                <span>Backup Database</span>
            </button>

            <button type="button" role="tab" aria-selected="false" aria-controls="tab-content-audit" onclick="switchSecurityTab('audit')" id="tab-btn-audit"
                    class="security-tab-btn min-h-[44px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="clipboard-check" class="w-4 h-4 shrink-0" />
                <span>Audit Dependensi</span>
            </button>

            <button type="button" role="tab" aria-selected="false" aria-controls="tab-content-headers" onclick="switchSecurityTab('headers')" id="tab-btn-headers"
                    class="security-tab-btn min-h-[44px] inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 rounded-xl text-xs font-bold transition-colors shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="shield-check" class="w-4 h-4 shrink-0" />
                <span>Security Headers</span>
            </button>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent rounded-r-2xl md:hidden"></div>
        </div>

        <!-- TAB 1: BACKUP DATABASE -->
        <div id="tab-content-backup" role="tabpanel" aria-labelledby="tab-btn-backup" class="security-tab-content space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-wukirsari-cream/50">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="database" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Backup Database MySQL</h2>
                            <p class="text-xs text-merapiText-secondary">Salinan database (.sql) disimpan di folder privat server dan tidak dapat diakses publik.</p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
                        <button type="button"
                                id="btnOpenUploadBackup"
                                onclick="openUploadBackupModal(this)"
                                class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage text-wukirsari-primary transition-colors cursor-pointer active:scale-95">
                            <x-icon name="upload" class="w-4 h-4 shrink-0" />
                            <span>Unggah Backup (.sql)</span>
                        </button>

                        <form id="createBackupForm" action="{{ route('admin.security.backup.create') }}" method="POST" class="w-full sm:w-auto">
                            @csrf
                            <button type="submit"
                                    id="btnCreateBackup"
                                    @if(!$dbSummary['is_supported'] || !$dbSummary['mysqldump_path']) disabled @endif
                                    class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover disabled:opacity-50 disabled:cursor-not-allowed text-white shadow-xs transition-colors cursor-pointer active:scale-95">
                                <x-icon name="plus" class="w-4 h-4 shrink-0" />
                                <span id="btnCreateBackupLabel">Buat Backup</span>
                            </button>
                        </form>
                    </div>
                </div>

                @if(!$dbSummary['is_supported'])
                    <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                        Tombol Buat Backup dinonaktifkan karena koneksi database saat ini ({{ strtoupper($dbSummary['driver']) }}) belum didukung.
                    </div>
                @elseif(!$dbSummary['mysqldump_path'])
                    <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                        Tombol Buat Backup dinonaktifkan karena perintah mysqldump belum terdeteksi di server.
                    </div>
                @elseif(empty($dbSummary['mysql_path']))
                    <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                        Tombol Restore dinonaktifkan karena perintah mysql belum terdeteksi di server. Unduh dan hapus backup tetap bisa dilakukan.
                    </div>
                @endif

                <!-- Informasi Lingkungan Backup (Tanpa Kredensial Rahasia) -->
                <div class="p-4 sm:p-6 border-b border-wukirsari-border grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 bg-wukirsari-cream/30 text-xs">
                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Driver & Koneksi</span>
                        <span class="font-bold text-merapiText-primary mt-0.5 block uppercase">
                            {{ $dbSummary['driver'] }}
                            @if($dbSummary['is_supported'])
                                <span class="text-emerald-700 font-semibold normal-case">(Didukung)</span>
                            @else
                                <span class="text-rose-700 font-semibold normal-case">(Tidak Didukung)</span>
                            @endif
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Target Database</span>
                        <span class="font-bold text-merapiText-primary mt-0.5 block font-display truncate">{{ $dbSummary['database'] }}</span>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Status mysqldump</span>
                        @if($dbSummary['mysqldump_path'])
                            <span class="font-bold text-emerald-700 mt-0.5 block">Terdeteksi</span>
                        @else
                            <span class="font-bold text-rose-700 mt-0.5 block">Tidak Ditemukan</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Status mysql (restore)</span>
                        @if(!empty($dbSummary['mysql_path']))
                            <span class="font-bold text-emerald-700 mt-0.5 block">Terdeteksi</span>
                        @else
                            <span class="font-bold text-rose-700 mt-0.5 block">Tidak Ditemukan</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Lokasi Penyimpanan Privat</span>
                        <span class="font-bold text-merapiText-primary mt-0.5 block font-display truncate">{{ $dbSummary['storage_path_display'] }}</span>
                    </div>
                </div>

                <!-- Tabel Riwayat Backup (Desktop Tabel + Mobile Kartu) -->
                <x-admin.table class="!rounded-none !border-0 !shadow-none" tableClass="w-full text-left text-xs tabular-nums" emptyText="Belum Ada Riwayat Backup">
                    <x-slot:mobile>
                        @forelse($backups as $backup)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 space-y-1">
                                    <div class="font-display font-bold text-sm text-merapiText-primary break-all">{{ $backup['filename'] }}</div>
                                    @if(!empty($backup['is_uploaded']) || str_starts_with($backup['filename'], 'upload_'))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 border border-sky-200 font-semibold text-xs whitespace-nowrap">Diunggah</span>
                                    @endif
                                </div>
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-xs shrink-0 whitespace-nowrap">
                                    {{ $backup['size_human'] }}
                                </span>
                            </div>
                            <div class="flex items-baseline justify-between gap-2 text-xs text-merapiText-secondary">
                                <span class="text-merapiText-muted shrink-0">Tanggal Dibuat:</span>
                                <span class="text-merapiText-primary font-medium text-right">{{ $backup['created_at_formatted'] }}</span>
                            </div>
                            <div class="flex items-center justify-end pt-1">
                                <x-admin.action-group>
                                    <x-action-button type="download" as="a" :href="route('admin.security.backup.download', $backup['filename'])" title="Simpan ke perangkat" />
                                    <x-action-button type="restore"
                                        data-filename="{{ $backup['filename'] }}"
                                        data-action="{{ route('admin.security.backup.restore', $backup['filename']) }}"
                                        onclick="openRestoreBackupModal(this)"
                                        :disabled="empty($dbSummary['mysql_path'])"
                                        class="disabled:opacity-40 disabled:cursor-not-allowed"
                                        :title="empty($dbSummary['mysql_path']) ? 'Restore tidak tersedia: mysql tidak ditemukan' : 'Restore database'" />
                                    <x-action-button type="delete"
                                        data-filename="{{ $backup['filename'] }}"
                                        data-action="{{ route('admin.security.backup.delete', $backup['filename']) }}"
                                        onclick="openDeleteBackupModal(this)"
                                        title="Hapus file backup" />
                                </x-admin.action-group>
                            </div>
                        </div>
                        @empty
                        <x-empty-state title="Belum Ada Riwayat Backup" description="Klik tombol Buat Backup di atas untuk membuat salinan database pertama ke penyimpanan privat." icon="database" />
                        @endforelse
                    </x-slot:mobile>

                    <x-slot:head>
                        <tr>
                            <th class="py-3 px-4 sm:px-6">Nama File</th>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal Dibuat</th>
                            <th class="py-3 px-4 whitespace-nowrap">Ukuran</th>
                            <th class="py-3 px-4 sm:px-6 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </x-slot:head>

                    @forelse($backups as $backup)
                    <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                        <td class="py-3.5 px-4 sm:px-6 font-display font-bold text-merapiText-primary break-all">
                            <div class="flex flex-wrap items-center gap-2">
                                <span>{{ $backup['filename'] }}</span>
                                @if(!empty($backup['is_uploaded']) || str_starts_with($backup['filename'], 'upload_'))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 border border-sky-200 font-semibold text-xs whitespace-nowrap">Diunggah</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-merapiText-secondary whitespace-nowrap">
                            {{ $backup['created_at_formatted'] }}
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                                {{ $backup['size_human'] }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">
                            <x-admin.action-group>
                                <x-action-button type="download" as="a" :href="route('admin.security.backup.download', $backup['filename'])" title="Simpan ke perangkat" />
                                <x-action-button type="restore"
                                    data-filename="{{ $backup['filename'] }}"
                                    data-action="{{ route('admin.security.backup.restore', $backup['filename']) }}"
                                    onclick="openRestoreBackupModal(this)"
                                    :disabled="empty($dbSummary['mysql_path'])"
                                    class="disabled:opacity-40 disabled:cursor-not-allowed"
                                    :title="empty($dbSummary['mysql_path']) ? 'Restore tidak tersedia: mysql tidak ditemukan' : 'Restore database'" />
                                <x-action-button type="delete"
                                    data-filename="{{ $backup['filename'] }}"
                                    data-action="{{ route('admin.security.backup.delete', $backup['filename']) }}"
                                    onclick="openDeleteBackupModal(this)"
                                    title="Hapus file backup" />
                            </x-admin.action-group>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state title="Belum Ada Riwayat Backup" description="Klik tombol Buat Backup di atas untuk membuat salinan database pertama ke penyimpanan privat." icon="database" />
                        </td>
                    </tr>
                    @endforelse

                    @if($backups instanceof \Illuminate\Pagination\AbstractPaginator && $backups->hasPages())
                    <x-slot:footer>
                        {{ $backups->links() }}
                    </x-slot:footer>
                    @endif
                </x-admin.table>
            </div>
        </div>

        <!-- TAB 2: AUDIT DEPENDENSI -->
        <div id="tab-content-audit" role="tabpanel" aria-labelledby="tab-btn-audit" class="security-tab-content hidden space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-wukirsari-cream/50">
                    @php
                        $auditIconClass = match ($auditUiState) {
                            'clean' => 'text-emerald-800',
                            'vulnerable' => 'text-rose-700',
                            'failed' => 'text-amber-800',
                            default => 'text-merapiText-primary',
                        };
                        $auditActionLabel = $auditReport === null ? 'Jalankan Audit' : 'Jalankan Audit Ulang';
                    @endphp
                    <div class="flex items-start gap-2.5">
                        <x-icon name="clipboard-check" class="w-5 h-5 shrink-0 mt-0.5 {{ $auditIconClass }}" />
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Audit Dependensi (Composer & NPM)</h2>
                            <p class="text-xs text-merapiText-secondary">Memeriksa celah keamanan paket PHP dan JavaScript yang terpasang tanpa mengubah versi paket.</p>
                        </div>
                    </div>

                    <form id="auditRunForm" action="{{ route('admin.security.audit.run') }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                id="btnRunAudit"
                                data-loading-text="Mengaudit..."
                                class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover disabled:opacity-60 disabled:cursor-wait text-white shadow-xs transition-colors cursor-pointer active:scale-95">
                            <x-icon name="chart-bar" class="w-4 h-4 shrink-0" />
                            <span id="btnRunAuditLabel">{{ $auditActionLabel }}</span>
                        </button>
                    </form>
                </div>

                @if($auditReport === null)
                    <div class="p-6 sm:p-8 text-center space-y-2">
                        <p class="text-sm font-bold text-merapiText-primary">Audit Dependensi Belum Pernah Dijalankan</p>
                        <p class="text-xs text-merapiText-secondary max-w-xl mx-auto leading-relaxed">
                            Klik tombol <strong>Jalankan Audit</strong> di atas untuk memeriksa paket aplikasi dan menyimpan ringkasan hasilnya ke folder privat server.
                        </p>
                    </div>
                @else
                    @if(!empty($auditReport['has_error']) && !empty($auditReport['any_success']))
                        <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-amber-50/60 text-xs text-amber-900 font-medium">
                            Hasil audit belum lengkap: salah satu pemeriksaan gagal dijalankan. Periksa status tiap pemeriksaan di bawah ini.
                        </div>
                    @endif
                    <!-- Metadata Audit -->
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border grid grid-cols-1 sm:grid-cols-3 gap-3 bg-wukirsari-cream/30 text-xs">
                        <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                            <span class="text-xs font-semibold text-merapiText-muted block">Terakhir Diperiksa</span>
                            <span class="font-bold text-merapiText-primary mt-0.5 block">{{ $auditReport['checked_at_formatted'] ?? '-' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                            <span class="text-xs font-semibold text-merapiText-muted block">Status Keseluruhan</span>
                            @if($auditUiState === 'clean')
                                <span class="font-bold text-emerald-700 mt-0.5 block">Aman (0 Kerentanan)</span>
                            @elseif($auditUiState === 'vulnerable')
                                <span class="font-bold text-rose-700 mt-0.5 block">Ada temuan ({{ $auditTotal }} Kerentanan){{ !empty($auditReport['has_error']) ? ' - sebagian gagal' : '' }}</span>
                            @elseif($auditUiState === 'unavailable')
                                <span class="font-bold text-merapiText-secondary mt-0.5 block">Belum tersedia: Perintah audit belum tersedia di server ini.</span>
                            @else
                                <span class="font-bold text-amber-700 mt-0.5 block">Gagal dijalankan: Pemeriksaan melebihi batas waktu atau mengalami kendala.</span>
                            @endif
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                            <span class="text-xs font-semibold text-merapiText-muted block">Snapshot Laporan Privat</span>
                            <span class="font-bold text-merapiText-primary mt-0.5 block font-display truncate">{{ $auditReport['storage_location'] ?? 'storage/app/private/security/audit_report.json' }}</span>
                        </div>
                    </div>

                    <!-- Ringkasan Jumlah Kerentanan per Severity -->
                    @if(is_array($auditCounts))
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border space-y-3">
                        <h3 class="text-xs font-bold text-merapiText-secondary">Ringkasan kerentanan berdasarkan tingkat risiko</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 text-center">
                            <div class="p-3 rounded-xl border {{ $auditCounts['critical'] > 0 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-wukirsari-cream border-wukirsari-border text-merapiText-primary' }}">
                                <span class="text-xs font-bold block">Critical</span>
                                <span class="text-xl font-bold font-display block mt-0.5">{{ $auditCounts['critical'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['high'] > 0 ? 'bg-orange-50 border-orange-200 text-orange-800' : 'bg-wukirsari-cream border-wukirsari-border text-merapiText-primary' }}">
                                <span class="text-xs font-bold block">High</span>
                                <span class="text-xl font-bold font-display block mt-0.5">{{ $auditCounts['high'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['moderate'] > 0 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-wukirsari-cream border-wukirsari-border text-merapiText-primary' }}">
                                <span class="text-xs font-bold block">Moderate / Medium</span>
                                <span class="text-xl font-bold font-display block mt-0.5">{{ $auditCounts['moderate'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['low'] > 0 ? 'bg-sky-50 border-sky-200 text-sky-800' : 'bg-wukirsari-cream border-wukirsari-border text-merapiText-primary' }}">
                                <span class="text-xs font-bold block">Low</span>
                                <span class="text-xl font-bold font-display block mt-0.5">{{ $auditCounts['low'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['informational'] > 0 ? 'bg-slate-100 border-slate-300 text-slate-800' : 'bg-wukirsari-cream border-wukirsari-border text-merapiText-primary' }}">
                                <span class="text-xs font-bold block">Informational</span>
                                <span class="text-xl font-bold font-display block mt-0.5">{{ $auditCounts['informational'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['total'] > 0 ? 'bg-rose-100 border-rose-300 text-rose-900' : 'bg-emerald-50 border-emerald-200 text-emerald-800' }}">
                                <span class="text-xs font-bold block">Total</span>
                                <span class="text-xl font-bold font-display block mt-0.5">{{ $auditCounts['total'] }}</span>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Status Per Tool (Composer & NPM) -->
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        @foreach(['composer' => 'Composer Audit (PHP)', 'npm' => 'NPM Audit (JavaScript)'] as $toolKey => $toolTitle)
                            @php
                                $toolData = $auditReport[$toolKey] ?? null;
                                $tStatus = $toolData['status'] ?? 'error';
                                $tCounts = $toolData['counts'] ?? null;
                                $tErrorKind = $tStatus === 'error' ? $classifyAuditToolError($toolData['error'] ?? '') : null;
                                $tCardStyle = match (true) {
                                    $tStatus === 'clean' => 'bg-emerald-50/50 border-emerald-200',
                                    $tStatus === 'vulnerable' => 'bg-rose-50/70 border-rose-200',
                                    $tErrorKind === 'unavailable' => 'bg-wukirsari-cream border-wukirsari-border',
                                    default => 'bg-amber-50/60 border-amber-200',
                                };
                            @endphp
                            <div class="p-4 rounded-2xl border {{ $tCardStyle }} space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-merapiText-primary text-sm font-display">{{ $toolTitle }}</span>
                                    @if($tStatus === 'clean')
                                        <x-badge status="ACTIVE" label="Aman (0)" :dot="true" />
                                    @elseif($tStatus === 'vulnerable')
                                        <x-badge status="CANCELLED" :label="'Ada temuan (' . ($tCounts['total'] ?? 0) . ')'" :dot="true" />
                                    @elseif($tErrorKind === 'unavailable')
                                        <x-badge status="INACTIVE" label="Belum tersedia" :dot="true" />
                                    @else
                                        <x-badge status="PENDING" label="Gagal dijalankan" :dot="true" />
                                    @endif
                                </div>
                                <p class="text-xs font-display text-merapiText-secondary">{{ $toolData['command'] ?? '-' }}</p>

                                @if($tStatus === 'error')
                                    @php
                                        $friendlyAuditErr = match ($tErrorKind) {
                                            'unavailable' => 'Perintah audit belum tersedia di server ini.',
                                            'timeout' => 'Pemeriksaan audit melebihi batas waktu.',
                                            default => 'Pemeriksaan audit gagal dijalankan.',
                                        };
                                        $errBoxClass = $tErrorKind === 'unavailable'
                                            ? 'bg-white border border-wukirsari-border text-merapiText-secondary'
                                            : 'bg-white border border-amber-200 text-amber-800';
                                    @endphp
                                    <div class="p-2.5 rounded-xl {{ $errBoxClass }} text-xs font-medium leading-relaxed">
                                        {{ $friendlyAuditErr }}
                                    </div>
                                @elseif(is_array($tCounts))
                                    <div class="flex flex-wrap gap-2 text-xs text-merapiText-primary pt-1">
                                        <span>Critical: <strong>{{ $tCounts['critical'] }}</strong></span> &bull;
                                        <span>High: <strong>{{ $tCounts['high'] }}</strong></span> &bull;
                                        <span>Moderate: <strong>{{ $tCounts['moderate'] }}</strong></span> &bull;
                                        <span>Low: <strong>{{ $tCounts['low'] }}</strong></span> &bull;
                                        <span>Info: <strong>{{ $tCounts['informational'] }}</strong></span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Daftar Paket Terdampak -->
                    @php $auditPackages = $auditReport['packages'] ?? []; @endphp
                    <x-admin.table class="!rounded-none !border-0 !shadow-none" :horizontal-scroll="true" table-class="w-full text-left text-xs min-w-[640px] tabular-nums">
                        <x-slot:head>
                            <tr>
                                <th class="py-3 px-4">Ekosistem</th>
                                <th class="py-3 px-4">Nama Paket</th>
                                <th class="py-3 px-4">Severity</th>
                                <th class="py-3 px-4">Kerentanan / Advisory</th>
                                <th class="py-3 px-4">Versi / CVE</th>
                            </tr>
                        </x-slot:head>
                        @forelse($auditPackages as $pkg)
                        <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                            <td class="py-3 px-4 font-bold text-merapiText-primary whitespace-nowrap">{{ $pkg['ecosystem'] ?? '-' }}</td>
                            <td class="py-3 px-4 font-display font-bold text-merapiText-primary">{{ $pkg['package'] ?? '-' }}</td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php
                                    $sev = $pkg['severity'] ?? 'informational';
                                    $sevBadge = match ($sev) {
                                        'critical', 'high' => 'CANCELLED',
                                        'moderate' => 'PENDING',
                                        'low' => 'DP_PAID',
                                        default => 'INACTIVE',
                                    };
                                @endphp
                                <x-badge :status="$sevBadge" :label="ucfirst($sev)" :dot="true" />
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-merapiText-primary block">{{ $pkg['title'] ?? '-' }}</span>
                                @if(!empty($pkg['link']) && preg_match('/^https?:\/\//i', (string) $pkg['link']))
                                    <a href="{{ $pkg['link'] }}" target="_blank" rel="noopener noreferrer" class="text-xs text-emerald-700 hover:underline font-display break-all">
                                        {{ $pkg['link'] }}
                                    </a>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-display text-xs text-merapiText-secondary">
                                <span class="block">{{ $pkg['affected_versions'] ?? '-' }}</span>
                                @if(!empty($pkg['cve']) && $pkg['cve'] !== '-')
                                    <span class="text-merapiText-muted block">{{ $pkg['cve'] }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 px-4 text-center">
                                @if($auditUiState === 'unavailable')
                                    <p class="text-xs font-bold text-merapiText-secondary">Data paket belum tersedia karena perintah audit belum tersedia di server ini.</p>
                                @elseif($auditUiState === 'failed')
                                    <p class="text-xs font-bold text-amber-700">Data paket belum tersedia karena pemeriksaan audit gagal dijalankan.</p>
                                @elseif($auditUiState === 'vulnerable')
                                    <p class="text-xs font-bold text-rose-700">Terdeteksi {{ $auditTotal }} temuan, namun rincian daftar paket tidak tersedia pada snapshot ini.</p>
                                @else
                                    <p class="text-sm font-bold text-emerald-800">Tidak ada paket terdampak kerentanan (0 kerentanan)</p>
                                    <p class="text-xs text-merapiText-secondary mt-1">Berdasarkan hasil pemeriksaan Composer dan NPM terakhir.</p>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </x-admin.table>
                @endif
            </div>
        </div>

        <!-- TAB 3: SECURITY HEADERS -->
        <div id="tab-content-headers" role="tabpanel" aria-labelledby="tab-btn-headers" class="security-tab-content hidden space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-wukirsari-cream/50">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="shield-check" class="w-5 h-5 text-sky-700 shrink-0 mt-0.5" />
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Status Konfigurasi Security Headers</h2>
                            <p class="text-xs text-merapiText-secondary">Pemeriksaan <em>read-only</em> terhadap header keamanan yang dikirim pada respons aplikasi.</p>
                        </div>
                    </div>

                    <form id="checkHeadersForm" action="{{ route('admin.security.headers.check') }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                id="btnCheckHeaders"
                                class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover disabled:opacity-60 disabled:cursor-wait text-white shadow-xs transition-colors cursor-pointer active:scale-95">
                            <x-icon name="check" class="w-4 h-4 shrink-0" />
                            <span id="btnCheckHeadersLabel">Periksa Ulang Headers</span>
                        </button>
                    </form>
                </div>

                <!-- Status Middleware & Pemeriksaan HTTP -->
                <div class="p-4 sm:p-6 border-b border-wukirsari-border grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-wukirsari-cream/30 text-xs">
                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Middleware SecurityHeaders.php</span>
                        @if(($headersReport['middleware_file_exists'] ?? false) && ($headersReport['middleware_class_exists'] ?? false))
                            <span class="font-bold text-emerald-700 mt-0.5 block">Tersedia & Terdefinisi</span>
                        @else
                            <span class="font-bold text-rose-700 mt-0.5 block">Tidak Ditemukan</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Registrasi bootstrap/app.php</span>
                        @if(($headersReport['registered_in_bootstrap'] ?? false) && ($headersReport['registered_in_kernel'] ?? false))
                            <span class="font-bold text-emerald-700 mt-0.5 block">Terdaftar Aktif di Kernel</span>
                        @else
                            <span class="font-bold text-rose-700 mt-0.5 block">Belum Terdaftar</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Respons HTTP Aplikasi</span>
                        @if(!empty($headersReport['http_status']))
                            <span class="font-bold text-merapiText-primary mt-0.5 block font-display">{{ $headersReport['inspected_endpoint'] }} (HTTP {{ $headersReport['http_status'] }})</span>
                        @else
                            <span class="font-bold text-rose-700 mt-0.5 block">Gagal Memeriksa</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                        <span class="text-xs font-semibold text-merapiText-muted block">Waktu Pemeriksaan</span>
                        <span class="font-bold text-merapiText-primary mt-0.5 block">{{ $headersReport['checked_at_formatted'] ?? '-' }}</span>
                    </div>
                </div>

                @if(!empty($headersReport['http_error']))
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border">
                        <x-alert type="danger" :message="'Gagal membaca respons HTTP aplikasi: ' . $headersReport['http_error']" :dismissible="false" />
                    </div>
                @elseif($headersInactiveItems->isNotEmpty())
                    <div class="p-4 sm:p-6 border-b border-wukirsari-border bg-amber-50/50 space-y-2.5">
                        <div class="flex items-center gap-2 text-amber-900 font-bold text-xs sm:text-sm">
                            <x-icon name="info" class="w-4 h-4 text-amber-700 shrink-0" />
                            <span>{{ $headersInactiveItems->count() }} Header Belum Aktif</span>
                        </div>
                        <ul class="space-y-1.5 text-xs text-merapiText-secondary">
                            @foreach($headersInactiveItems as $inactiveHeader)
                            <li class="flex flex-col sm:flex-row sm:items-baseline gap-0.5 sm:gap-2">
                                <span class="font-display font-bold text-merapiText-primary shrink-0">{{ $inactiveHeader['name'] }}:</span>
                                <span>{{ $inactiveHeader['description'] }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Tabel Header HTTP Aktual -->
                <x-admin.table class="!rounded-none !border-0 !shadow-none" :horizontal-scroll="true" table-class="w-full text-left text-xs min-w-[640px] tabular-nums">
                    <x-slot:head>
                        <tr>
                            <th class="py-3 px-4">Nama Header</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Nilai Aktual pada Respons HTTP</th>
                            <th class="py-3 px-4">Keterangan</th>
                        </tr>
                    </x-slot:head>
                    @foreach(($headersReport['headers'] ?? []) as $header)
                    <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                        <td class="py-3.5 px-4 font-display font-bold text-merapiText-primary whitespace-nowrap">
                            {{ $header['name'] }}
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($header['is_active'])
                                <x-badge status="ACTIVE" :label="$header['status_label']" :dot="true" />
                            @elseif(($header['status_label'] ?? '') === 'Gagal Diperiksa')
                                <x-badge status="CANCELLED" label="Gagal Diperiksa" :dot="true" />
                            @else
                                <x-badge status="INACTIVE" :label="$header['status_label']" :dot="true" />
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-display text-xs">
                            @if($header['is_active'])
                                <code class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-900 border border-emerald-200/70 break-all">{{ $header['value'] }}</code>
                            @elseif(!empty($header['report_only_value']))
                                <div class="space-y-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 border border-sky-200 font-semibold text-xs">Mode pantau (Report-Only)</span>
                                    <code class="block px-2 py-1 rounded-lg bg-wukirsari-cream text-merapiText-secondary border border-wukirsari-border break-all">{{ $header['report_only_value'] }}</code>
                                </div>
                            @else
                                <span class="text-merapiText-muted italic">Tidak terpasang pada respons HTTP</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-merapiText-secondary">
                            {{ $header['description'] }}
                            @if(!empty($header['report_only_value']))
                                <span class="block mt-1 text-sky-800 font-medium">Saat ini berjalan sebagai Report-Only (mencatat pelanggaran tanpa memblokir).</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </x-admin.table>
            </div>
        </div>

    </main>

    <!-- MODAL KONFIRMASI RESTORE DATABASE -->
    <div id="modalRestoreBackup" role="dialog" aria-modal="true" aria-labelledby="restoreModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-center justify-center p-4 hidden transition-opacity duration-200">
        <div class="relative bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl border border-wukirsari-border space-y-4">
            <button type="button" onclick="closeRestoreBackupModal()" class="btn-icon absolute top-4 right-4 rounded-full text-merapiText-muted hover:text-merapiText-secondary hover:bg-wukirsari-sage flex items-center justify-center transition-colors cursor-pointer" title="Tutup" aria-label="Tutup modal restore">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>

            <div class="flex items-start gap-2.5 pr-8">
                <x-icon name="restore" class="w-5 h-5 text-rose-700 shrink-0 mt-0.5" />
                <div>
                    <h2 id="restoreModalTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Restore Database</h2>
                    <p id="restoreModalFilename" class="text-xs font-display font-bold text-merapiText-secondary break-all">-</p>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold leading-relaxed">
                Semua data saat ini akan diganti dengan isi backup ini dan tidak dapat dibatalkan.
            </div>

            <p class="text-xs text-merapiText-secondary leading-relaxed">
                Sebelum memulihkan, sistem akan membuat backup pengaman otomatis (<span class="font-display font-semibold">pre-restore_{...}.sql</span>) di folder privat. Setelah restore selesai, Anda akan keluar otomatis dan perlu masuk kembali.
            </p>

            <form id="restoreBackupForm" action="" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="restoreConfirmInput" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                        Ketik kata <span class="text-rose-700 font-bold">RESTORE</span> untuk mengaktifkan tombol
                    </label>
                    <input id="restoreConfirmInput" name="confirmation" type="text" autocomplete="off" placeholder="Ketik RESTORE"
                           class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:ring-2 focus:ring-rose-500">
                </div>

                <div>
                    <label for="restoreAdminPassword" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                        Kata Sandi Admin
                    </label>
                    <div class="relative">
                        <input id="restoreAdminPassword" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi admin"
                               class="w-full min-h-11 pl-3.5 pr-11 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:ring-2 focus:ring-rose-500">
                        <button type="button" onclick="togglePasswordVisibility(this, 'restoreAdminPassword')" class="btn-icon w-10 h-10 absolute inset-y-0 right-1 my-auto rounded-full flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" aria-label="Tampilkan kata sandi">
                            <span class="icon-eye flex items-center"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span class="icon-eye-slash hidden flex items-center"><x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" /></span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="button" onclick="closeRestoreBackupModal()" class="btn-sm flex-1 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnRestoreSubmit" disabled
                            class="btn-sm flex-1 px-4 rounded-xl bg-rose-700 hover:bg-rose-800 disabled:opacity-50 disabled:cursor-not-allowed text-white transition-colors cursor-pointer">
                        Restore Database
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS FILE BACKUP -->
    <div id="modalDeleteBackup" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-center justify-center p-4 hidden transition-opacity duration-200">
        <div class="relative bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl border border-wukirsari-border space-y-4">
            <button type="button" onclick="closeDeleteBackupModal()" class="btn-icon absolute top-4 right-4 rounded-full text-merapiText-muted hover:text-merapiText-secondary hover:bg-wukirsari-sage flex items-center justify-center transition-colors cursor-pointer" title="Tutup" aria-label="Tutup modal hapus">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>

            <div class="pr-8">
                <h2 id="deleteModalTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Hapus File Backup</h2>
                <p id="deleteModalFilename" class="text-xs font-display font-bold text-merapiText-secondary break-all">-</p>
            </div>

            <p class="text-xs text-merapiText-secondary leading-relaxed">
                Masukkan kata sandi admin untuk menghapus file backup ini dari penyimpanan server. Database asli tidak akan terpengaruh.
            </p>

            <form id="deleteBackupForm" action="" method="POST" class="space-y-4">
                @csrf
                @method('DELETE')
                <div>
                    <label for="deleteAdminPassword" class="block text-xs font-bold text-merapiText-primary mb-1.5">Kata Sandi Admin</label>
                    <div class="relative">
                        <input id="deleteAdminPassword" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi admin"
                               class="w-full min-h-11 pl-3.5 pr-11 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:ring-2 focus:ring-rose-500">
                        <button type="button" onclick="togglePasswordVisibility(this, 'deleteAdminPassword')" class="btn-icon w-10 h-10 absolute inset-y-0 right-1 my-auto rounded-full flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" aria-label="Tampilkan kata sandi">
                            <span class="icon-eye flex items-center"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span class="icon-eye-slash hidden flex items-center"><x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" /></span>
                        </button>
                    </div>
                </div>
                <div class="flex items-center gap-3 pt-1">
                    <button type="button" onclick="closeDeleteBackupModal()" class="btn-sm flex-1 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors cursor-pointer">Batal</button>
                    <button type="submit" id="btnDeleteBackupSubmit" class="btn-sm flex-1 px-4 rounded-xl bg-rose-700 hover:bg-rose-800 disabled:opacity-50 disabled:cursor-not-allowed text-white transition-colors cursor-pointer">Ya, Hapus File</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL UNGGAH FILE BACKUP (.sql) -->
    <div id="modalUploadBackup" role="dialog" aria-modal="true" aria-labelledby="uploadModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-center justify-center p-4 hidden transition-opacity duration-200">
        <div class="relative bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl border border-wukirsari-border space-y-4">
            <button type="button" onclick="closeUploadBackupModal()" class="btn-icon absolute top-4 right-4 rounded-full text-merapiText-muted hover:text-merapiText-secondary hover:bg-wukirsari-sage flex items-center justify-center transition-colors cursor-pointer" title="Tutup" aria-label="Tutup modal unggah">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>

            <div class="flex items-start gap-2.5 pr-8">
                <x-icon name="upload" class="w-5 h-5 text-wukirsari-primary shrink-0 mt-0.5" />
                <div>
                    <h2 id="uploadModalTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Unggah File Backup (.sql)</h2>
                    <p class="text-xs text-merapiText-secondary">Simpan arsip SQL ke folder privat tanpa memulihkan otomatis</p>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm font-medium leading-relaxed">
                Hanya unggah file backup yang dibuat dari sistem ini. File dari sumber lain dapat merusak atau mengubah data.
            </div>

            <form id="uploadBackupForm" action="{{ route('admin.security.backup.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="uploadBackupFile" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                        Pilih File Backup (.sql)
                    </label>
                    <input id="uploadBackupFile" name="backup_file" type="file" accept=".sql" required
                           class="w-full min-h-11 px-3 py-2 rounded-xl border border-[#5C6B5F] bg-white text-xs sm:text-sm text-merapiText-primary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-[#5C6B5F] file:text-xs file:font-semibold file:bg-wukirsari-sage file:text-merapiText-primary hover:file:bg-wukirsari-cream cursor-pointer">
                    <p class="text-xs text-merapiText-secondary mt-1.5">
                        Batas ukuran maksimum: <strong class="text-merapiText-primary">{{ $maxUploadSizeHuman ?? '2 MB' }}</strong> (sesuai batas server PHP).
                    </p>
                </div>

                <div>
                    <label for="uploadAdminPassword" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                        Kata Sandi Admin (Konfirmasi)
                    </label>
                    <div class="relative">
                        <input id="uploadAdminPassword" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi admin Anda"
                               class="w-full min-h-11 pl-3.5 pr-11 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary focus:ring-2 focus:ring-wukirsari-primary">
                        <button type="button" onclick="togglePasswordVisibility(this, 'uploadAdminPassword')" class="btn-icon w-10 h-10 absolute inset-y-0 right-1 my-auto rounded-full flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" aria-label="Tampilkan kata sandi">
                            <span class="icon-eye flex items-center"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span class="icon-eye-slash hidden flex items-center"><x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" /></span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="button" onclick="closeUploadBackupModal()" class="btn-sm flex-1 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnUploadSubmit"
                            class="btn-sm flex-1 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover disabled:opacity-60 disabled:cursor-wait text-white transition-colors cursor-pointer">
                        Unggah Backup
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let lastSecurityModalTrigger = null;

        function resetPasswordToggle(inputId) {
            const input = document.getElementById(inputId);
            if (!input) return;
            input.type = 'password';
            const btn = input.parentElement ? input.parentElement.querySelector('button[aria-label*="kata sandi"]') : null;
            if (!btn) return;
            const eye = btn.querySelector('.icon-eye');
            const eyeSlash = btn.querySelector('.icon-eye-slash');
            if (eye && eyeSlash) {
                eye.classList.remove('hidden');
                eyeSlash.classList.add('hidden');
            }
            btn.setAttribute('aria-label', 'Tampilkan kata sandi');
        }

        function restoreModalTriggerFocus() {
            if (lastSecurityModalTrigger && typeof lastSecurityModalTrigger.focus === 'function') {
                lastSecurityModalTrigger.focus();
            }
            lastSecurityModalTrigger = null;
        }

        function openUploadBackupModal(triggerBtn) {
            const modal = document.getElementById('modalUploadBackup');
            const form = document.getElementById('uploadBackupForm');
            const fileInput = document.getElementById('uploadBackupFile');
            const submitBtn = document.getElementById('btnUploadSubmit');
            if (!modal || !form) return;

            lastSecurityModalTrigger = triggerBtn || document.activeElement;
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }

            form.reset();
            resetPasswordToggle('uploadAdminPassword');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Unggah Backup';
            }
            modal.classList.remove('hidden');
            if (fileInput) setTimeout(() => fileInput.focus(), 50);
        }

        function closeUploadBackupModal() {
            const modal = document.getElementById('modalUploadBackup');
            if (modal && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                restoreModalTriggerFocus();
            }
        }

        function togglePasswordVisibility(btn, inputId) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            const eye = btn.querySelector('.icon-eye');
            const eyeSlash = btn.querySelector('.icon-eye-slash');
            if (eye && eyeSlash) {
                eye.classList.toggle('hidden', show);
                eyeSlash.classList.toggle('hidden', !show);
            }
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }

        function openRestoreBackupModal(triggerBtn) {
            const modal = document.getElementById('modalRestoreBackup');
            const form = document.getElementById('restoreBackupForm');
            const fileLabel = document.getElementById('restoreModalFilename');
            const input = document.getElementById('restoreConfirmInput');
            const passInput = document.getElementById('restoreAdminPassword');
            const submitBtn = document.getElementById('btnRestoreSubmit');
            if (!modal || !form || !input || !submitBtn) return;

            lastSecurityModalTrigger = triggerBtn || document.activeElement;
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }

            form.action = triggerBtn.getAttribute('data-action') || '';
            if (fileLabel) fileLabel.textContent = triggerBtn.getAttribute('data-filename') || '';
            input.value = '';
            if (passInput) passInput.value = '';
            resetPasswordToggle('restoreAdminPassword');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Restore Database';
            modal.classList.remove('hidden');
            setTimeout(() => input.focus(), 50);
        }

        function closeRestoreBackupModal() {
            const modal = document.getElementById('modalRestoreBackup');
            if (modal && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                restoreModalTriggerFocus();
            }
        }

        function openDeleteBackupModal(triggerBtn) {
            const modal = document.getElementById('modalDeleteBackup');
            const form = document.getElementById('deleteBackupForm');
            const fileLabel = document.getElementById('deleteModalFilename');
            const passInput = document.getElementById('deleteAdminPassword');
            const submitBtn = document.getElementById('btnDeleteBackupSubmit');
            if (!modal || !form || !passInput || !submitBtn) return;

            lastSecurityModalTrigger = triggerBtn || document.activeElement;
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }

            form.action = triggerBtn.getAttribute('data-action') || '';
            if (fileLabel) fileLabel.textContent = triggerBtn.getAttribute('data-filename') || '';
            passInput.value = '';
            resetPasswordToggle('deleteAdminPassword');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Ya, Hapus File';
            modal.classList.remove('hidden');
            setTimeout(() => passInput.focus(), 50);
        }

        function closeDeleteBackupModal() {
            const modal = document.getElementById('modalDeleteBackup');
            if (modal && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                restoreModalTriggerFocus();
            }
        }

        function switchSecurityTab(tabName) {
            document.querySelectorAll('.security-tab-content').forEach(el => el.classList.add('hidden'));

            const target = document.getElementById('tab-content-' + tabName);
            if (target) {
                target.classList.remove('hidden');
            }

            document.querySelectorAll('.security-tab-btn').forEach(btn => {
                btn.classList.remove('bg-wukirsari-primary', 'text-white', 'shadow-xs', 'font-bold');
                btn.classList.add('text-merapiText-secondary', 'hover:text-merapiText-primary', 'hover:bg-wukirsari-sage', 'font-semibold');
                btn.setAttribute('aria-selected', 'false');
                btn.setAttribute('tabindex', '-1');
            });

            const activeBtn = document.getElementById('tab-btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('text-merapiText-secondary', 'hover:text-merapiText-primary', 'hover:bg-wukirsari-sage', 'font-semibold');
                activeBtn.classList.add('bg-wukirsari-primary', 'text-white', 'shadow-xs', 'font-bold');
                activeBtn.setAttribute('aria-selected', 'true');
                activeBtn.setAttribute('tabindex', '0');
                if (typeof activeBtn.scrollIntoView === 'function') {
                    activeBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }
            }

            if (window.history.replaceState && window.location.hash !== '#' + tabName) {
                window.history.replaceState(null, null, '#' + tabName);
            }
        }

        function syncSecurityTabFromHash() {
            const hash = window.location.hash.replace('#', '');
            const validTabs = ['backup', 'audit', 'headers'];
            switchSecurityTab(validTabs.includes(hash) ? hash : 'backup');
        }
        window.addEventListener('hashchange', syncSecurityTabFromHash);

        document.addEventListener('DOMContentLoaded', function() {
            syncSecurityTabFromHash();

            const tablist = document.querySelector('[role="tablist"]');
            if (tablist) {
                const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
                tablist.addEventListener('keydown', function(e) {
                    const currentIdx = tabs.indexOf(document.activeElement);
                    if (currentIdx === -1) return;
                    let nextIdx = null;
                    if (e.key === 'ArrowRight') nextIdx = (currentIdx + 1) % tabs.length;
                    else if (e.key === 'ArrowLeft') nextIdx = (currentIdx - 1 + tabs.length) % tabs.length;
                    else if (e.key === 'Home') nextIdx = 0;
                    else if (e.key === 'End') nextIdx = tabs.length - 1;
                    if (nextIdx !== null) {
                        e.preventDefault();
                        const nextTab = tabs[nextIdx];
                        const name = nextTab.id.replace('tab-btn-', '');
                        switchSecurityTab(name);
                        nextTab.focus();
                    }
                });
            }

            const createForm = document.getElementById('createBackupForm');
            const createBtn = document.getElementById('btnCreateBackup');
            const createLabel = document.getElementById('btnCreateBackupLabel');
            if (createForm && createBtn && createLabel) {
                createForm.addEventListener('submit', function() {
                    createBtn.disabled = true;
                    createLabel.textContent = 'Membuat backup...';
                });
            }

            const auditForm = document.getElementById('auditRunForm');
            const auditBtn = document.getElementById('btnRunAudit');
            const auditLabel = document.getElementById('btnRunAuditLabel');
            if (auditForm && auditBtn && auditLabel) {
                auditForm.addEventListener('submit', function() {
                    auditBtn.disabled = true;
                    auditLabel.textContent = auditBtn.getAttribute('data-loading-text') || 'Mengaudit...';
                });
            }

            const headersForm = document.getElementById('checkHeadersForm');
            const headersBtn = document.getElementById('btnCheckHeaders');
            const headersLabel = document.getElementById('btnCheckHeadersLabel');
            if (headersForm && headersBtn && headersLabel) {
                headersForm.addEventListener('submit', function() {
                    headersBtn.disabled = true;
                    headersLabel.textContent = 'Memeriksa...';
                });
            }

            const restoreModal = document.getElementById('modalRestoreBackup');
            const restoreInput = document.getElementById('restoreConfirmInput');
            const restorePass = document.getElementById('restoreAdminPassword');
            const restoreBtn = document.getElementById('btnRestoreSubmit');
            const restoreForm = document.getElementById('restoreBackupForm');

            const syncRestoreBtn = function() {
                if (!restoreBtn) return;
                const okText = restoreInput && restoreInput.value.trim() === 'RESTORE';
                const okPass = restorePass && restorePass.value.length > 0;
                restoreBtn.disabled = !(okText && okPass);
            };

            if (restoreInput) restoreInput.addEventListener('input', syncRestoreBtn);
            if (restorePass) restorePass.addEventListener('input', syncRestoreBtn);
            if (restoreForm && restoreBtn) {
                restoreForm.addEventListener('submit', function(e) {
                    if (!restoreInput || restoreInput.value.trim() !== 'RESTORE' || !restorePass || !restorePass.value) {
                        e.preventDefault();
                        return;
                    }
                    restoreBtn.disabled = true;
                    restoreBtn.textContent = 'Memulihkan database...';
                });
            }
            const deleteModal = document.getElementById('modalDeleteBackup');
            const deleteForm = document.getElementById('deleteBackupForm');
            const deleteBtn = document.getElementById('btnDeleteBackupSubmit');
            if (deleteForm && deleteBtn) {
                deleteForm.addEventListener('submit', function() {
                    deleteBtn.disabled = true;
                    deleteBtn.textContent = 'Menghapus...';
                });
            }
            if (deleteModal) {
                deleteModal.addEventListener('click', function(e) {
                    if (e.target === deleteModal) closeDeleteBackupModal();
                });
            }
            if (restoreModal) {
                restoreModal.addEventListener('click', function(e) {
                    if (e.target === restoreModal) closeRestoreBackupModal();
                });
            }

            const uploadModal = document.getElementById('modalUploadBackup');
            const uploadForm = document.getElementById('uploadBackupForm');
            const uploadSubmitBtn = document.getElementById('btnUploadSubmit');
            if (uploadForm && uploadSubmitBtn) {
                uploadForm.addEventListener('submit', function() {
                    uploadSubmitBtn.disabled = true;
                    uploadSubmitBtn.textContent = 'Mengunggah...';
                });
            }
            if (uploadModal) {
                uploadModal.addEventListener('click', function(e) {
                    if (e.target === uploadModal) closeUploadBackupModal();
                });
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (restoreModal && !restoreModal.classList.contains('hidden')) {
                        closeRestoreBackupModal();
                    }
                    if (deleteModal && !deleteModal.classList.contains('hidden')) {
                        closeDeleteBackupModal();
                    }
                    if (uploadModal && !uploadModal.classList.contains('hidden')) {
                        closeUploadBackupModal();
                    }
                }
            });
        });
    </script>
</x-admin-layout>
