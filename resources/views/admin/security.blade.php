<x-admin-layout title="Backup Database | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Backup Database" subtitle="Buat, unggah, unduh, hapus, dan pulihkan salinan database dari penyimpanan privat server.">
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
            $isSupported = !empty($dbSummary['is_supported']);
            $hasMysqldump = !empty($dbSummary['mysqldump_path']);
            $hasMysql = !empty($dbSummary['mysql_path']);
            $canCreateBackup = $isSupported && $hasMysqldump;
            $readinessValue = match (true) {
                $canCreateBackup && $hasMysql => 'Siap',
                $canCreateBackup => 'Terbatas',
                default => 'Perlu Cek',
            };
            $readinessSubtext = match (true) {
                !$isSupported => 'Driver database belum didukung',
                !$hasMysqldump => 'mysqldump tidak ditemukan',
                !$hasMysql => 'Buat aktif, restore nonaktif',
                default => 'Buat & restore tersedia',
            };
            $readinessVariant = match (true) {
                $canCreateBackup && $hasMysql => 'emerald',
                $canCreateBackup => 'amber',
                default => 'rose',
            };
        @endphp

        <!-- RINGKASAN STATUS BACKUP -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-5">
            <x-stat-card
                label="Backup Tersimpan"
                :value="$backupCount"
                unit="File SQL"
                subtext="Tersimpan di folder privat server"
                icon="database"
                variant="emerald" />

            <x-stat-card
                label="Backup Terakhir"
                :value="$latestBackup ? $latestBackup['size_human'] : 'Belum Ada'"
                :subtext="$latestBackup ? $latestBackup['created_at_formatted'] : 'Belum ada file backup'"
                icon="clock"
                :variant="$latestBackup ? 'sky' : 'slate'" />

            <x-stat-card
                label="Kesiapan Backup"
                :value="$readinessValue"
                :subtext="$readinessSubtext"
                icon="shield-check"
                :variant="$readinessVariant" />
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
            @elseif(!$hasMysqldump)
                <div class="px-4 sm:px-6 py-3 border-b border-wukirsari-border bg-amber-50/70 text-xs text-amber-900 font-medium">
                    Tombol Buat Backup dinonaktifkan karena perintah mysqldump belum terdeteksi di server.
                </div>
            @elseif(!$hasMysql)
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
                        @if($isSupported)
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
                    @if($hasMysqldump)
                        <span class="font-bold text-emerald-700 mt-0.5 block">Terdeteksi</span>
                    @else
                        <span class="font-bold text-rose-700 mt-0.5 block">Tidak Ditemukan</span>
                    @endif
                </div>

                <div class="p-3 rounded-xl bg-white border border-wukirsari-border">
                    <span class="text-xs font-semibold text-merapiText-muted block">Status mysql (restore)</span>
                    @if($hasMysql)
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
            </div>

            <!-- Tabel Riwayat Backup (Desktop Tabel + Mobile Kartu) -->
            <x-admin.table class="!rounded-none !border-0 !shadow-none" tableClass="w-full text-left text-xs min-w-[640px] tabular-nums" emptyText="Belum Ada Riwayat Backup">
                <x-slot:mobile>
                    @forelse($backups as $backup)
                    <div class="p-4 space-y-3 bg-white rounded-2xl border border-wukirsari-border shadow-2xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div class="font-display font-bold text-sm text-merapiText-primary break-all leading-snug">{{ $backup['filename'] }}</div>
                                @if(!empty($backup['is_uploaded']) || str_starts_with($backup['filename'], 'upload_'))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 border border-sky-200 font-semibold text-xs whitespace-nowrap">Diunggah</span>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-xs shrink-0 whitespace-nowrap">
                                {{ $backup['size_human'] }}
                            </span>
                        </div>
                        <div class="pt-3 border-t border-wukirsari-border/70 flex items-center justify-between gap-2">
                            <span class="text-xs text-merapiText-muted tabular-nums min-w-0 truncate">{{ $backup['created_at_formatted'] }}</span>
                            <x-admin.action-group class="shrink-0">
                                <x-action-button type="download" as="a" :href="route('admin.security.backup.download', $backup['filename'])" title="Simpan ke perangkat" />
                                <x-action-button type="restore"
                                    data-filename="{{ $backup['filename'] }}"
                                    data-action="{{ route('admin.security.backup.restore', $backup['filename']) }}"
                                    onclick="openRestoreBackupModal(this)"
                                    :disabled="!$hasMysql"
                                    class="disabled:opacity-40 disabled:cursor-not-allowed"
                                    :title="!$hasMysql ? 'Restore tidak tersedia: mysql tidak ditemukan' : 'Restore database'" />
                                <x-action-button type="delete"
                                    data-filename="{{ $backup['filename'] }}"
                                    data-action="{{ route('admin.security.backup.delete', $backup['filename']) }}"
                                    onclick="openDeleteBackupModal(this)"
                                    title="Hapus file backup" />
                            </x-admin.action-group>
                        </div>
                    </div>
                    @empty
                    <x-empty-state class="bg-white rounded-2xl border border-wukirsari-border shadow-2xs" title="Belum Ada Riwayat Backup" description="Klik tombol Buat Backup di atas untuk membuat salinan database pertama ke penyimpanan privat." icon="database" />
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
                                :disabled="!$hasMysql"
                                class="disabled:opacity-40 disabled:cursor-not-allowed"
                                :title="!$hasMysql ? 'Restore tidak tersedia: mysql tidak ditemukan' : 'Restore database'" />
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
        </section>

    </main>

    <!-- MODAL KONFIRMASI RESTORE DATABASE -->
    <div id="modalRestoreBackup" role="dialog" aria-modal="true" aria-labelledby="restoreModalTitle" class="fixed inset-0 z-[9998] bg-slate-900/60 flex items-center justify-center p-4 hidden transition-opacity duration-200">
        <div class="relative bg-white rounded-3xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-6 shadow-2xl border border-wukirsari-border space-y-4">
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

            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold leading-relaxed">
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
        <div class="relative bg-white rounded-3xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-6 shadow-2xl border border-wukirsari-border space-y-4">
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
        <div class="relative bg-white rounded-3xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-6 shadow-2xl border border-wukirsari-border space-y-4">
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

            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm font-medium leading-relaxed">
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
        let lastBackupModalTrigger = null;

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
            if (lastBackupModalTrigger && typeof lastBackupModalTrigger.focus === 'function') {
                lastBackupModalTrigger.focus();
            }
            lastBackupModalTrigger = null;
        }

        function openUploadBackupModal(triggerBtn) {
            const modal = document.getElementById('modalUploadBackup');
            const form = document.getElementById('uploadBackupForm');
            const fileInput = document.getElementById('uploadBackupFile');
            const submitBtn = document.getElementById('btnUploadSubmit');
            if (!modal || !form) return;

            lastBackupModalTrigger = triggerBtn || document.activeElement;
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

            lastBackupModalTrigger = triggerBtn || document.activeElement;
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

            lastBackupModalTrigger = triggerBtn || document.activeElement;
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
