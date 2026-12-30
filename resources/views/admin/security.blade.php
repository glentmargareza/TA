<x-admin-layout title="Backup Database | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Backup Database" subtitle="Buat, unggah, unduh, hapus, dan pulihkan salinan database dari penyimpanan privat server." />

    <main class="p-3.5 sm:p-6 md:p-8 space-y-4 sm:space-y-6 flex-1 w-full min-w-0">

        @php
            $backupCount = $backupCount ?? ($backups instanceof \Illuminate\Pagination\AbstractPaginator ? $backups->total() : count($backups));
            $latestBackup = $latestBackup ?? ($backups instanceof \Illuminate\Pagination\AbstractPaginator ? $backups->first() : ($backups[0] ?? null));
            $totalSizeHuman = $totalSizeHuman ?? '0 B';
            $maxUploadSizeBytes = $maxUploadSizeBytes ?? (2 * 1024 * 1024);
            $isSupported = !empty($dbSummary['is_supported']);
            $hasMysqldump = !empty($dbSummary['mysqldump_path']);
            $hasMysql = !empty($dbSummary['mysql_path']);
            $canBackupPdo = !empty($dbSummary['can_backup_via_pdo']);
            $canRestorePdo = !empty($dbSummary['can_restore_via_pdo']);
            $canCreateBackup = $isSupported && ($hasMysqldump || $canBackupPdo);
            $canRestoreBackup = $isSupported && ($hasMysql || $canRestorePdo);
            $needsServerAttention = !$canCreateBackup || !$canRestoreBackup;

            $latestTs = $latestBackup['timestamp'] ?? null;
            $latestCarbon = $latestTs ? \Carbon\Carbon::createFromTimestamp((int) $latestTs, 'Asia/Jakarta')->locale('id') : null;
            $latestAgeText = $latestCarbon ? $latestCarbon->diffForHumans() : null;
            $isBackupStale = $latestTs ? (time() - (int) $latestTs) > (7 * 86400) : false;

            $readinessValue = match (true) {
                $canCreateBackup && $canRestoreBackup => 'Siap',
                $canCreateBackup => 'Terbatas',
                default => 'Perlu Cek',
            };
            $readinessSubtext = match (true) {
                !$isSupported => 'Driver database belum didukung',
                !$canCreateBackup => 'mysqldump & PDO MySQL tidak tersedia',
                !$canRestoreBackup => 'Buat aktif, restore nonaktif',
                $canBackupPdo || $canRestorePdo => 'Siap (Mode PDO Fallback)',
                default => 'Buat & restore tersedia',
            };
            $readinessVariant = match (true) {
                $canCreateBackup && $canRestoreBackup => 'emerald',
                $canCreateBackup => 'amber',
                default => 'rose',
            };

            $resolveBackupSource = static function (array $b): array {
                $name = (string) ($b['filename'] ?? '');
                if (str_starts_with($name, 'pre-restore_')) {
                    return ['label' => 'Pengaman', 'classes' => 'bg-amber-50 text-amber-800 border-amber-200'];
                }
                if (!empty($b['is_uploaded']) || str_starts_with($name, 'upload_')) {
                    return ['label' => 'Diunggah', 'classes' => 'bg-sky-50 text-sky-800 border-sky-200'];
                }
                return ['label' => 'Manual', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-200'];
            };
        @endphp

        <!-- RINGKASAN STATUS BACKUP -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-5">
            <x-stat-card
                label="Backup Tersimpan"
                :value="$backupCount"
                unit="File SQL"
                :subtext="$backupCount > 0 ? 'Total ' . $totalSizeHuman : 'Belum ada file tersimpan'"
                icon="database"
                variant="emerald" />

            <x-stat-card
                label="Backup Terakhir"
                :value="$latestBackup ? $latestBackup['size_human'] : 'Belum Ada'"
                :subtext="$latestBackup ? ($isBackupStale ? $latestAgeText . ' (perlu backup baru)' : $latestAgeText) : 'Belum ada file backup'"
                icon="clock"
                :variant="$latestBackup ? ($isBackupStale ? 'amber' : 'sky') : 'slate'" />

            <div class="col-span-2 lg:col-span-1">
                <x-stat-card
                    label="Kesiapan Backup"
                    :value="$readinessValue"
                    :subtext="$readinessSubtext"
                    icon="shield-check"
                    :variant="$readinessVariant" />
            </div>
        </div>

        <!-- PANEL UTAMA BACKUP DATABASE -->
        <section aria-labelledby="backup-section-title" class="lg:bg-white lg:rounded-2xl lg:border lg:border-wukirsari-border lg:shadow-2xs lg:overflow-hidden">
            <div class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs overflow-hidden mb-3 lg:mb-0 lg:bg-transparent lg:rounded-none lg:border-0 lg:shadow-none">
                <div class="p-4 sm:p-6 border-b border-wukirsari-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-wukirsari-cream/50">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="database" class="w-5 h-5 text-emerald-800 shrink-0 mt-0.5" />
                        <div>
                            <h2 id="backup-section-title" class="text-sm sm:text-base font-bold text-merapiText-primary font-display">Daftar & Aksi Backup MySQL</h2>
                            <p class="text-xs text-merapiText-secondary">Salinan database (.sql) disimpan di folder privat server dan tidak dapat diakses publik.</p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 w-full sm:w-auto shrink-0">
                        <button type="button"
                                id="btnOpenUploadBackup"
                                onclick="openBackupModal('modalUploadBackup', this, 'uploadBackupFile')"
                                class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl border border-wukirsari-primary bg-white hover:bg-wukirsari-sage text-wukirsari-primary transition-colors cursor-pointer active:scale-95">
                            <x-icon name="upload" class="w-4 h-4 shrink-0" />
                            <span>Unggah (.sql)</span>
                        </button>

                        <form id="createBackupForm" action="{{ route('admin.security.backup.create') }}" method="POST" class="w-full sm:w-auto">
                            @csrf
                            <button type="submit"
                                    id="btnCreateBackup"
                                    @if(!$canCreateBackup) disabled @endif
                                    class="btn-md w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover disabled:opacity-50 disabled:cursor-not-allowed text-white shadow-xs transition-colors cursor-pointer active:scale-95">
                                <x-icon name="plus" class="w-4 h-4 shrink-0" />
                                <span id="btnCreateBackupLabel">Buat Backup</span>
                            </button>
                        </form>
                    </div>
                </div>

                @if(!$isSupported)
                    <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                        Tombol Buat Backup dinonaktifkan karena koneksi database saat ini ({{ strtoupper($dbSummary['driver']) }}) belum didukung.
                    </div>
                @elseif(!$canCreateBackup)
                    <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                        Tombol Buat Backup dinonaktifkan karena perintah mysqldump maupun ekstensi PDO MySQL belum terdeteksi di server.
                    </div>
                @elseif(!$canRestoreBackup)
                    <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                        Tombol Restore dinonaktifkan karena perintah mysql maupun ekstensi PDO MySQL belum terdeteksi di server. Unduh dan hapus backup tetap bisa dilakukan.
                    </div>
                @endif

                <!-- Info Lingkungan Server (Collapsible, otomatis terbuka jika perlu perhatian) -->
                <details class="group border-b border-wukirsari-border bg-wukirsari-cream/25 text-xs" @if($needsServerAttention) open @endif>
                    <summary class="px-4 sm:px-6 py-3 min-h-11 lg:min-h-0 flex items-center justify-between gap-2 cursor-pointer select-none font-semibold text-merapiText-secondary hover:text-merapiText-primary hover:bg-wukirsari-cream/60 transition-colors list-none">
                        <span class="inline-flex items-center gap-2 min-w-0">
                            <x-icon name="info" class="w-4 h-4 shrink-0 {{ $needsServerAttention ? 'text-amber-700' : 'text-merapiText-muted' }}" />
                            <span class="truncate">Info Lingkungan Server</span>
                            <span class="hidden sm:inline text-merapiText-muted font-normal">({{ strtoupper($dbSummary['driver']) }} &middot; {{ $dbSummary['storage_path_display'] }})</span>
                        </span>
                        <x-icon name="chevron-down" class="w-4 h-4 shrink-0 text-merapiText-muted transition-transform duration-150 group-open:rotate-180" />
                    </summary>
                    <dl class="px-4 sm:px-6 pb-4 pt-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-x-6 gap-y-2.5 text-xs">
                        <div>
                            <dt class="text-merapiText-muted font-medium">Driver & Koneksi</dt>
                            <dd class="font-bold text-merapiText-primary mt-0.5 uppercase">
                                {{ $dbSummary['driver'] }}
                                <span class="normal-case font-semibold {{ $isSupported ? 'text-emerald-700' : 'text-rose-700' }}">({{ $isSupported ? 'Didukung' : 'Tidak Didukung' }})</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-merapiText-muted font-medium">Target Database</dt>
                            <dd class="font-bold text-merapiText-primary mt-0.5 font-display break-words [overflow-wrap:anywhere]">{{ $dbSummary['database'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-merapiText-muted font-medium">Status mysqldump</dt>
                            <dd class="font-bold mt-0.5 {{ ($hasMysqldump || $canBackupPdo) ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $hasMysqldump ? 'Terdeteksi (CLI)' : ($canBackupPdo ? 'Mode PDO Fallback' : 'Tidak Ditemukan') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-merapiText-muted font-medium">Status mysql (restore)</dt>
                            <dd class="font-bold mt-0.5 {{ ($hasMysql || $canRestorePdo) ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $hasMysql ? 'Terdeteksi (CLI)' : ($canRestorePdo ? 'Mode PDO Fallback' : 'Tidak Ditemukan') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-merapiText-muted font-medium">Lokasi Penyimpanan Privat</dt>
                            <dd class="font-bold text-merapiText-primary mt-0.5 font-display break-words [overflow-wrap:anywhere]">{{ $dbSummary['storage_path_display'] }}</dd>
                        </div>
                    </dl>
                </details>
            </div>

            <!-- Tabel Riwayat Backup (Desktop Tabel + Mobile Kartu) -->
            <x-admin.table class="!rounded-none !border-0 !shadow-none" tableClass="w-full text-left text-xs min-w-[680px] tabular-nums" emptyText="Belum Ada Riwayat Backup">
                <x-slot:mobile>
                    @forelse($backups as $backup)
                    @php
                        $source = $resolveBackupSource($backup);
                        $rowAge = isset($backup['timestamp'])
                            ? \Carbon\Carbon::createFromTimestamp((int) $backup['timestamp'], 'Asia/Jakarta')->locale('id')->diffForHumans()
                            : null;
                    @endphp
                    <div class="p-4 space-y-3 bg-white rounded-2xl border border-wukirsari-border shadow-2xs">
                        <div class="space-y-2">
                            <div class="font-display font-bold text-sm text-merapiText-primary break-words [overflow-wrap:anywhere] leading-snug">{{ $backup['filename'] }}</div>
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border font-semibold text-xs whitespace-nowrap {{ $source['classes'] }}">
                                    {{ $source['label'] }}
                                </span>
                                <span class="text-xs font-bold text-merapiText-primary tabular-nums whitespace-nowrap">
                                    {{ $backup['size_human'] }}
                                </span>
                            </div>
                        </div>
                        <div class="text-xs text-merapiText-muted tabular-nums leading-snug">
                            {{ $backup['created_at_formatted'] }}@if($rowAge) &middot; {{ $rowAge }}@endif
                        </div>
                        <div class="pt-3 border-t border-wukirsari-border/70 flex items-center gap-2">
                            <a href="{{ route('admin.security.backup.download', $backup['filename']) }}"
                               class="btn-sm flex-1 min-w-0 inline-flex items-center justify-center gap-1.5 px-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 hover:bg-emerald-100 hover:border-emerald-400 transition-colors whitespace-nowrap">
                                <x-icon name="download" class="w-4 h-4 shrink-0" />
                                <span>Unduh</span>
                            </a>
                            <button type="button"
                                    data-filename="{{ $backup['filename'] }}"
                                    data-action="{{ route('admin.security.backup.restore', $backup['filename']) }}"
                                    onclick="openBackupModal('modalRestoreBackup', this, 'restoreConfirmInput')"
                                    @if(!$canRestoreBackup) disabled @endif
                                    title="{{ !$canRestoreBackup ? 'Restore tidak tersedia: mysql & PDO MySQL tidak ditemukan' : 'Restore database' }}"
                                    class="btn-sm flex-1 min-w-0 inline-flex items-center justify-center gap-1.5 px-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-800 hover:bg-amber-100 hover:border-amber-400 disabled:opacity-40 disabled:cursor-not-allowed transition-colors whitespace-nowrap cursor-pointer">
                                <x-icon name="restore" class="w-4 h-4 shrink-0" />
                                <span>Restore</span>
                            </button>
                            <x-action-button type="delete"
                                data-filename="{{ $backup['filename'] }}"
                                data-action="{{ route('admin.security.backup.delete', $backup['filename']) }}"
                                onclick="openBackupModal('modalDeleteBackup', this, 'deleteAdminPassword')"
                                title="Hapus file backup" />
                        </div>
                    </div>
                    @empty
                    <x-empty-state class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs" title="Belum Ada Riwayat Backup" description="Klik tombol Buat Backup di atas untuk membuat salinan database pertama ke penyimpanan privat." icon="database" />
                    @endforelse
                </x-slot:mobile>

                <x-slot:head>
                    <tr>
                        <th class="py-3 px-4 sm:px-6">Nama File</th>
                        <th class="py-3 px-4 whitespace-nowrap">Sumber</th>
                        <th class="py-3 px-4 whitespace-nowrap">Tanggal Dibuat</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Ukuran</th>
                        <th class="py-3 px-4 sm:px-6 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </x-slot:head>

                @forelse($backups as $backup)
                @php
                    $source = $resolveBackupSource($backup);
                    $rowAge = isset($backup['timestamp'])
                        ? \Carbon\Carbon::createFromTimestamp((int) $backup['timestamp'], 'Asia/Jakarta')->locale('id')->diffForHumans()
                        : null;
                @endphp
                <tr class="hover:bg-wukirsari-cream/70 transition-colors">
                    <td class="py-3.5 px-4 sm:px-6 font-display font-bold text-merapiText-primary break-words [overflow-wrap:anywhere]">
                        {{ $backup['filename'] }}
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border font-semibold text-xs whitespace-nowrap {{ $source['classes'] }}">
                            {{ $source['label'] }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="text-merapiText-primary font-medium block">{{ $backup['created_at_formatted'] }}</span>
                        @if($rowAge)
                            <span class="text-xs text-merapiText-muted">{{ $rowAge }}</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap font-bold text-merapiText-primary tabular-nums">
                        {{ $backup['size_human'] }}
                    </td>
                    <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">
                        <x-admin.action-group>
                            <x-action-button type="download" as="a" :href="route('admin.security.backup.download', $backup['filename'])" title="Simpan ke perangkat" />
                            <x-action-button type="restore"
                                data-filename="{{ $backup['filename'] }}"
                                data-action="{{ route('admin.security.backup.restore', $backup['filename']) }}"
                                onclick="openBackupModal('modalRestoreBackup', this, 'restoreConfirmInput')"
                                :disabled="!$canRestoreBackup"
                                class="disabled:opacity-40 disabled:cursor-not-allowed"
                                :title="!$canRestoreBackup ? 'Restore tidak tersedia: mysql & PDO MySQL tidak ditemukan' : 'Restore database'" />
                            <x-action-button type="delete"
                                data-filename="{{ $backup['filename'] }}"
                                data-action="{{ route('admin.security.backup.delete', $backup['filename']) }}"
                                onclick="openBackupModal('modalDeleteBackup', this, 'deleteAdminPassword')"
                                title="Hapus file backup" />
                        </x-admin.action-group>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">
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
        </section>

    </main>

    <!-- MODAL KONFIRMASI RESTORE DATABASE -->
    <div id="modalRestoreBackup" data-backup-modal role="dialog" aria-modal="true" aria-labelledby="restoreModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200">
        <div data-modal-card class="relative bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full shadow-2xl border border-wukirsari-border flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-start justify-between gap-3 bg-wukirsari-cream/80 shrink-0">
                <div class="flex items-start gap-2.5 min-w-0">
                    <x-icon name="restore" class="w-5 h-5 text-rose-700 shrink-0 mt-0.5" />
                    <div class="min-w-0">
                        <h2 id="restoreModalTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Restore Database</h2>
                        <p id="restoreModalFilename" class="text-xs font-display font-bold text-merapiText-secondary break-words [overflow-wrap:anywhere]">-</p>
                    </div>
                </div>
                <button type="button" data-modal-close onclick="closeBackupModal('modalRestoreBackup')" class="btn-icon rounded-full text-merapiText-muted hover:text-merapiText-secondary hover:bg-wukirsari-sage flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Tutup" aria-label="Tutup modal restore">
                    <x-icon name="x-mark" class="w-4 h-4" />
                </button>
            </div>

            <form id="restoreBackupForm" action="" method="POST" class="flex flex-col flex-1 min-h-0">
                @csrf
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold leading-relaxed">
                        Semua data saat ini akan diganti dengan isi backup ini dan tidak dapat dibatalkan.
                    </div>

                    <p class="text-xs text-merapiText-secondary leading-relaxed">
                        Sebelum memulihkan, sistem akan membuat backup pengaman otomatis (<span class="font-display font-semibold">pre-restore_{...}.sql</span>) di folder privat. Setelah restore selesai, Anda akan keluar otomatis dan perlu masuk kembali.
                    </p>

                    <div>
                        <label for="restoreConfirmInput" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                            Ketik kata <span class="text-rose-700 font-bold">RESTORE</span> untuk mengaktifkan tombol
                        </label>
                        <input id="restoreConfirmInput" name="confirmation" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Ketik RESTORE"
                               class="w-full min-h-11 px-3.5 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>

                    <div>
                        <label for="restoreAdminPassword" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                            Kata Sandi Admin
                        </label>
                        <div class="relative">
                            <input id="restoreAdminPassword" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi admin"
                                   class="w-full min-h-11 pl-3.5 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:outline-none focus:ring-2 focus:ring-rose-500">
                            <button type="button" onclick="togglePasswordVisibility(this, 'restoreAdminPassword')" class="btn-icon absolute inset-y-0 right-1 my-auto rounded-full flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" aria-label="Tampilkan kata sandi">
                                <span class="icon-eye flex items-center"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span class="icon-eye-slash hidden flex items-center"><x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" /></span>
                            </button>
                        </div>
                    </div>
                </div>

                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-wukirsari-border bg-wukirsari-cream/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 shrink-0">
                    <button type="button" onclick="closeBackupModal('modalRestoreBackup')" class="btn-sm flex-1 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors cursor-pointer">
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
    <div id="modalDeleteBackup" data-backup-modal role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200">
        <div data-modal-card class="relative bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full shadow-2xl border border-wukirsari-border flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-start justify-between gap-3 bg-wukirsari-cream/80 shrink-0">
                <div class="min-w-0">
                    <h2 id="deleteModalTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Hapus File Backup</h2>
                    <p id="deleteModalFilename" class="text-xs font-display font-bold text-merapiText-secondary break-words [overflow-wrap:anywhere]">-</p>
                </div>
                <button type="button" data-modal-close onclick="closeBackupModal('modalDeleteBackup')" class="btn-icon rounded-full text-merapiText-muted hover:text-merapiText-secondary hover:bg-wukirsari-sage flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Tutup" aria-label="Tutup modal hapus">
                    <x-icon name="x-mark" class="w-4 h-4" />
                </button>
            </div>

            <form id="deleteBackupForm" action="" method="POST" class="flex flex-col flex-1 min-h-0">
                @csrf
                @method('DELETE')
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                    <p class="text-xs text-merapiText-secondary leading-relaxed">
                        Masukkan kata sandi admin untuk menghapus file backup ini dari penyimpanan server. Database asli tidak akan terpengaruh.
                    </p>

                    <div>
                        <label for="deleteAdminPassword" class="block text-xs font-bold text-merapiText-primary mb-1.5">Kata Sandi Admin</label>
                        <div class="relative">
                            <input id="deleteAdminPassword" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi admin"
                                   class="w-full min-h-11 pl-3.5 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm font-semibold text-merapiText-primary focus:outline-none focus:ring-2 focus:ring-rose-500">
                            <button type="button" onclick="togglePasswordVisibility(this, 'deleteAdminPassword')" class="btn-icon absolute inset-y-0 right-1 my-auto rounded-full flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" aria-label="Tampilkan kata sandi">
                                <span class="icon-eye flex items-center"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span class="icon-eye-slash hidden flex items-center"><x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" /></span>
                            </button>
                        </div>
                    </div>
                </div>
                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-wukirsari-border bg-wukirsari-cream/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 shrink-0">
                    <button type="button" onclick="closeBackupModal('modalDeleteBackup')" class="btn-sm flex-1 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors cursor-pointer">Batal</button>
                    <button type="submit" id="btnDeleteBackupSubmit" class="btn-sm flex-1 px-4 rounded-xl bg-rose-700 hover:bg-rose-800 disabled:opacity-50 disabled:cursor-not-allowed text-white transition-colors cursor-pointer">Ya, Hapus File</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL UNGGAH FILE BACKUP (.sql) -->
    <div id="modalUploadBackup" data-backup-modal role="dialog" aria-modal="true" aria-labelledby="uploadModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity duration-200">
        <div data-modal-card class="relative bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full shadow-2xl border border-wukirsari-border flex flex-col overflow-hidden">
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-b border-wukirsari-border flex items-start justify-between gap-3 bg-wukirsari-cream/80 shrink-0">
                <div class="flex items-start gap-2.5 min-w-0">
                    <x-icon name="upload" class="w-5 h-5 text-wukirsari-primary shrink-0 mt-0.5" />
                    <div class="min-w-0">
                        <h2 id="uploadModalTitle" class="text-base sm:text-lg font-bold text-merapiText-primary font-display">Unggah File Backup (.sql)</h2>
                        <p class="text-xs text-merapiText-secondary">Simpan arsip SQL ke folder privat tanpa memulihkan otomatis</p>
                    </div>
                </div>
                <button type="button" data-modal-close onclick="closeBackupModal('modalUploadBackup')" class="btn-icon rounded-full text-merapiText-muted hover:text-merapiText-secondary hover:bg-wukirsari-sage flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Tutup" aria-label="Tutup modal unggah">
                    <x-icon name="x-mark" class="w-4 h-4" />
                </button>
            </div>

            <form id="uploadBackupForm" action="{{ route('admin.security.backup.upload') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0" data-max-bytes="{{ $maxUploadSizeBytes }}">
                @csrf
                <div data-modal-body class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm font-medium leading-relaxed">
                        Hanya unggah file backup yang dibuat dari sistem ini. File dari sumber lain dapat merusak atau mengubah data.
                    </div>

                    <div>
                        <label for="uploadBackupFile" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                            Pilih File Backup (.sql)
                        </label>
                        <input id="uploadBackupFile" name="backup_file" type="file" accept=".sql" required
                               class="w-full min-h-11 px-3 py-2 rounded-xl border border-wukirsari-border bg-white text-xs sm:text-sm text-merapiText-primary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-wukirsari-border file:text-xs file:font-semibold file:bg-wukirsari-sage file:text-merapiText-primary hover:file:bg-wukirsari-cream focus:outline-none focus:ring-2 focus:ring-wukirsari-primary cursor-pointer">
                        <p class="text-xs text-merapiText-secondary mt-1.5">
                            Batas ukuran maksimum: <strong class="text-merapiText-primary">{{ $maxUploadSizeHuman ?? '2 MB' }}</strong> (sesuai batas server PHP).
                        </p>
                        <p id="uploadFileError" role="alert" class="hidden text-xs font-semibold text-rose-700 mt-1.5"></p>
                    </div>

                    <div>
                        <label for="uploadAdminPassword" class="block text-xs font-bold text-merapiText-primary mb-1.5">
                            Kata Sandi Admin (Konfirmasi)
                        </label>
                        <div class="relative">
                            <input id="uploadAdminPassword" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi admin Anda"
                                   class="w-full min-h-11 pl-3.5 pr-12 py-2.5 rounded-xl border border-wukirsari-border bg-white text-sm text-merapiText-primary focus:outline-none focus:ring-2 focus:ring-wukirsari-primary">
                            <button type="button" onclick="togglePasswordVisibility(this, 'uploadAdminPassword')" class="btn-icon absolute inset-y-0 right-1 my-auto rounded-full flex items-center justify-center text-merapiText-muted hover:text-wukirsari-primary transition-colors cursor-pointer" aria-label="Tampilkan kata sandi">
                                <span class="icon-eye flex items-center"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span class="icon-eye-slash hidden flex items-center"><x-icon name="eye-slash" class="w-4 h-4 text-wukirsari-primary" /></span>
                            </button>
                        </div>
                    </div>
                </div>

                <div data-modal-footer class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-wukirsari-border bg-wukirsari-cream/50 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 shrink-0">
                    <button type="button" onclick="closeBackupModal('modalUploadBackup')" class="btn-sm flex-1 px-4 rounded-xl border border-wukirsari-border bg-white hover:bg-wukirsari-sage text-merapiText-primary transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnUploadSubmit"
                            class="btn-sm flex-1 px-4 rounded-xl bg-wukirsari-primary hover:bg-wukirsari-hover disabled:opacity-60 disabled:cursor-not-allowed text-white transition-colors cursor-pointer">
                        Unggah Backup
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let lastBackupModalTrigger = null;

        function resetPasswordToggle(inputId) {
            const input = document.getElementById(inputId);
            if (!input) return;
            input.type = 'password';
            const btn = input.parentElement ? input.parentElement.querySelector('button[aria-label*="kata sandi"]') : null;
            if (!btn) return;
            btn.querySelector('.icon-eye')?.classList.remove('hidden');
            btn.querySelector('.icon-eye-slash')?.classList.add('hidden');
            btn.setAttribute('aria-label', 'Tampilkan kata sandi');
        }

        function togglePasswordVisibility(btn, inputId) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('.icon-eye')?.classList.toggle('hidden', show);
            btn.querySelector('.icon-eye-slash')?.classList.toggle('hidden', !show);
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }

        function openBackupModal(modalId, triggerBtn, focusId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            lastBackupModalTrigger = triggerBtn || document.activeElement;
            if (modal.parentElement !== document.body) document.body.appendChild(modal);

            const form = modal.querySelector('form');
            if (form) form.reset();

            if (modalId === 'modalRestoreBackup' || modalId === 'modalDeleteBackup') {
                const isRestore = modalId === 'modalRestoreBackup';
                if (form) form.action = triggerBtn?.getAttribute('data-action') || '';
                const fileLabel = document.getElementById(isRestore ? 'restoreModalFilename' : 'deleteModalFilename');
                if (fileLabel) fileLabel.textContent = triggerBtn?.getAttribute('data-filename') || '';
                resetPasswordToggle(isRestore ? 'restoreAdminPassword' : 'deleteAdminPassword');
                const submitBtn = document.getElementById(isRestore ? 'btnRestoreSubmit' : 'btnDeleteBackupSubmit');
                if (submitBtn) {
                    submitBtn.disabled = isRestore;
                    submitBtn.textContent = isRestore ? 'Restore Database' : 'Ya, Hapus File';
                }
            } else if (modalId === 'modalUploadBackup') {
                resetPasswordToggle('uploadAdminPassword');
                const errEl = document.getElementById('uploadFileError');
                if (errEl) {
                    errEl.textContent = '';
                    errEl.classList.add('hidden');
                }
                const submitBtn = document.getElementById('btnUploadSubmit');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Unggah Backup';
                }
            }

            modal.classList.remove('hidden');
            const focusEl = focusId ? document.getElementById(focusId) : null;
            if (focusEl) setTimeout(() => focusEl.focus(), 50);
        }

        function closeBackupModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal || modal.classList.contains('hidden')) return;
            modal.classList.add('hidden');
            if (lastBackupModalTrigger && typeof lastBackupModalTrigger.focus === 'function') {
                lastBackupModalTrigger.focus();
            }
            lastBackupModalTrigger = null;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const createForm = document.getElementById('createBackupForm');
            const createBtn = document.getElementById('btnCreateBackup');
            const createLabel = document.getElementById('btnCreateBackupLabel');
            if (createForm && createBtn && createLabel) {
                createForm.addEventListener('submit', function() {
                    createBtn.disabled = true;
                    createLabel.textContent = 'Membuat backup...';
                });
            }

            const restoreInput = document.getElementById('restoreConfirmInput');
            const restorePass = document.getElementById('restoreAdminPassword');
            const restoreBtn = document.getElementById('btnRestoreSubmit');
            const restoreForm = document.getElementById('restoreBackupForm');
            const syncRestoreBtn = () => {
                if (!restoreBtn) return;
                restoreBtn.disabled = !(restoreInput?.value.trim() === 'RESTORE' && restorePass?.value.length > 0);
            };
            restoreInput?.addEventListener('input', syncRestoreBtn);
            restorePass?.addEventListener('input', syncRestoreBtn);
            restoreForm?.addEventListener('submit', function(e) {
                if (restoreInput?.value.trim() !== 'RESTORE' || !restorePass?.value) {
                    e.preventDefault();
                    return;
                }
                if (restoreBtn) {
                    restoreBtn.disabled = true;
                    restoreBtn.textContent = 'Memulihkan database...';
                }
            });

            const deleteForm = document.getElementById('deleteBackupForm');
            const deleteBtn = document.getElementById('btnDeleteBackupSubmit');
            deleteForm?.addEventListener('submit', function() {
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                    deleteBtn.textContent = 'Menghapus...';
                }
            });

            const uploadForm = document.getElementById('uploadBackupForm');
            const uploadFile = document.getElementById('uploadBackupFile');
            const uploadErr = document.getElementById('uploadFileError');
            const uploadBtn = document.getElementById('btnUploadSubmit');
            const maxBytes = parseInt(uploadForm?.dataset.maxBytes || '0', 10) || 0;
            const validateUploadFile = () => {
                const file = uploadFile?.files?.[0];
                let msg = '';
                if (file) {
                    if (!file.name.toLowerCase().endsWith('.sql')) {
                        msg = 'Format file harus berekstensi .sql.';
                    } else if (maxBytes > 0 && file.size > maxBytes) {
                        msg = 'Ukuran file melebihi batas maksimum server ({{ $maxUploadSizeHuman }}).';
                    }
                }
                if (uploadErr) {
                    uploadErr.textContent = msg;
                    uploadErr.classList.toggle('hidden', !msg);
                }
                if (uploadBtn) uploadBtn.disabled = Boolean(msg);
                return !msg;
            };
            uploadFile?.addEventListener('change', validateUploadFile);
            uploadForm?.addEventListener('submit', function(e) {
                if (!validateUploadFile()) {
                    e.preventDefault();
                    return;
                }
                if (uploadBtn) {
                    uploadBtn.disabled = true;
                    uploadBtn.textContent = 'Mengunggah...';
                }
            });

            document.querySelectorAll('[data-backup-modal]').forEach(function(modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) closeBackupModal(modal.id);
                });
            });
        });
    </script>
</x-admin-layout>
