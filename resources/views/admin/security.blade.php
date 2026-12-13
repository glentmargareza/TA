<x-admin-layout title="Manajemen Keamanan | Admin Jeep Wukirsari">

    <!-- Header Banner -->
    <x-admin.header title="Manajemen Keamanan & Pemeliharaan" subtitle="Kelola backup database MySQL, audit kerentanan dependensi, status security headers, dan laporan pemindaian OWASP ZAP.">
        <x-slot:actions>
            <a href="{{ route('home') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl border border-slate-200 hover:bg-slate-50 active:scale-95 text-slate-700 text-xs font-bold transition-all shadow-2xs">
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
            $backupCount = count($backups);
            $latestBackup = $backups[0] ?? null;

            $auditCounts = $auditReport['summary']['counts'] ?? null;
            $auditTotal = is_array($auditCounts) ? (int) ($auditCounts['total'] ?? 0) : null;
            $auditStatus = $auditReport['summary']['status'] ?? 'not_run';

            $auditCardValue = match (true) {
                $auditReport === null => 'Belum Audit',
                $auditStatus === 'error' => 'Gagal',
                default => (string) $auditTotal,
            };
            $auditCardUnit = ($auditReport !== null && $auditStatus !== 'error') ? 'Kerentanan' : null;
            $auditCardVariant = match (true) {
                $auditReport === null => 'amber',
                $auditStatus === 'error' || $auditStatus === 'partial_error' => 'rose',
                $auditTotal > 0 => 'rose',
                default => 'emerald',
            };
            $auditCardSubtext = $auditReport
                ? 'Terakhir: ' . ($auditReport['checked_at_formatted'] ?? '-')
                : 'Klik Jalankan Audit di tab Audit Dependensi';

            $headersActiveCount = (int) ($headersReport['active_count'] ?? 0);
            $headersTotalChecked = (int) ($headersReport['total_checked'] ?? 6);
            $headersHasError = !empty($headersReport['http_error']);
        @endphp

        <!-- RINGKASAN STATUS KEAMANAN -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            <x-stat-card
                label="Backup Database"
                :value="$backupCount"
                unit="File SQL"
                :subtext="$latestBackup ? 'Terakhir: ' . $latestBackup['created_at_formatted'] : 'Belum ada file backup'"
                icon="shield-check"
                variant="emerald" />

            <x-stat-card
                label="Audit Dependensi"
                :value="$auditCardValue"
                :unit="$auditCardUnit"
                :subtext="$auditCardSubtext"
                icon="chart-bar"
                :variant="$auditCardVariant" />

            <x-stat-card
                label="Security Headers"
                :value="$headersHasError ? 'Gagal' : ($headersActiveCount . '/' . $headersTotalChecked)"
                :unit="$headersHasError ? null : 'Aktif'"
                :subtext="$headersHasError ? 'Kendala pemeriksaan HTTP' : (($headersReport['registered_in_kernel'] ?? false) ? 'Middleware aktif di bootstrap/app.php' : 'Middleware belum terdaftar')"
                icon="check"
                :variant="$headersHasError ? 'rose' : ($headersActiveCount > 0 ? 'sky' : 'amber')" />

            <x-stat-card
                label="Security Scan (ZAP)"
                value="Belum Scan"
                subtext="Laporan OWASP ZAP (Tahap 5)"
                icon="eye"
                variant="slate" />
        </div>

        <!-- NAVIGASI TAB MANAJEMEN KEAMANAN -->
        <div class="relative">
            <div data-scroll="tabs" class="bg-white p-1 sm:p-1.5 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-1 overflow-x-auto no-scrollbar scroll-smooth pr-6">
            <button type="button" onclick="switchSecurityTab('backup')" id="tab-btn-backup"
                    class="security-tab-btn inline-flex items-center gap-1.5 sm:gap-2 px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl text-xs font-bold transition-all shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="shield-check" class="w-4 h-4 shrink-0" />
                <span>Backup Database</span>
            </button>

            <button type="button" onclick="switchSecurityTab('audit')" id="tab-btn-audit"
                    class="security-tab-btn inline-flex items-center gap-1.5 sm:gap-2 px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl text-xs font-bold transition-all shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="chart-bar" class="w-4 h-4 shrink-0" />
                <span>Audit Dependensi</span>
            </button>

            <button type="button" onclick="switchSecurityTab('headers')" id="tab-btn-headers"
                    class="security-tab-btn inline-flex items-center gap-1.5 sm:gap-2 px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl text-xs font-bold transition-all shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="check" class="w-4 h-4 shrink-0" />
                <span>Security Headers</span>
            </button>

            <button type="button" onclick="switchSecurityTab('scan')" id="tab-btn-scan"
                    class="security-tab-btn inline-flex items-center gap-1.5 sm:gap-2 px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl text-xs font-bold transition-all shrink-0 cursor-pointer whitespace-nowrap active:scale-95">
                <x-icon name="eye" class="w-4 h-4 shrink-0" />
                <span>Security Scan</span>
            </button>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white via-white/80 to-transparent rounded-r-2xl md:hidden"></div>
        </div>

        <!-- TAB 1: BACKUP DATABASE -->
        <div id="tab-content-backup" class="security-tab-content space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 text-emerald-800 flex items-center justify-center font-bold shrink-0">
                            <x-icon name="shield-check" class="w-5 h-5 text-emerald-800" />
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900 font-display">Backup Database MySQL</h3>
                            <p class="text-[11px] sm:text-xs text-slate-500">Salinan penuh database (.sql) dibuat menggunakan <code class="font-mono text-slate-700">mysqldump</code> dan disimpan di folder privat.</p>
                        </div>
                    </div>

                    <form action="{{ route('admin.security.backup.create') }}" method="POST"
                          data-confirm-title="Buat Backup Database Sekarang"
                          data-confirm-message="Proses ini akan membuat file salinan SQL seluruh tabel database <strong class='text-slate-800 font-bold'>{{ $dbSummary['database'] }}</strong> ke penyimpanan privat tanpa mengubah data asli."
                          data-confirm-type="success"
                          data-confirm-text="Ya, Buat Backup"
                          data-confirm-cancel="Batal">
                        @csrf
                        <button type="submit"
                                @if(!$dbSummary['is_supported'] || !$dbSummary['mysqldump_path']) disabled @endif
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-700 via-[#183c21] to-[#102b17] hover:from-emerald-600 hover:to-[#183c21] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-xs transition-all cursor-pointer active:scale-95">
                            <x-icon name="plus" class="w-4 h-4 shrink-0" />
                            <span>Buat Backup Sekarang</span>
                        </button>
                    </form>
                </div>

                <!-- Informasi Lingkungan Backup (Tanpa Kredensial Rahasia) -->
                <div class="p-4 sm:p-6 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50/30 text-xs">
                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Driver & Koneksi</span>
                        <span class="font-bold text-slate-800 mt-0.5 block uppercase">
                            {{ $dbSummary['driver'] }}
                            @if($dbSummary['is_supported'])
                                <span class="text-emerald-600 font-semibold normal-case">(Didukung)</span>
                            @else
                                <span class="text-rose-600 font-semibold normal-case">(Tidak Didukung)</span>
                            @endif
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Target Database</span>
                        <span class="font-bold text-slate-800 mt-0.5 block font-mono truncate">{{ $dbSummary['database'] }}</span>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Status mysqldump</span>
                        @if($dbSummary['mysqldump_path'])
                            <span class="font-bold text-emerald-700 mt-0.5 block">Terdeteksi</span>
                        @else
                            <span class="font-bold text-rose-600 mt-0.5 block">Tidak Ditemukan</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Lokasi Penyimpanan Privat</span>
                        <span class="font-bold text-slate-800 mt-0.5 block font-mono truncate">{{ $dbSummary['storage_path_display'] }}</span>
                    </div>
                </div>

                <!-- Tabel Riwayat Backup -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[640px]">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] sm:text-[11px] border-b border-slate-200 select-none">
                            <tr>
                                <th class="py-3 px-4 sm:px-6">Nama File Backup</th>
                                <th class="py-3 px-4">Tanggal Dibuat</th>
                                <th class="py-3 px-4">Ukuran</th>
                                <th class="py-3 px-4">Lokasi Penyimpanan</th>
                                <th class="py-3 px-4 sm:px-6 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($backups as $backup)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-mono font-bold text-slate-900">
                                    {{ $backup['filename'] }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ $backup['created_at_formatted'] }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-semibold">
                                        {{ $backup['size_human'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-slate-500">
                                    {{ $backup['storage_location'] }}
                                </td>
                                <td class="py-3.5 px-4 sm:px-6 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <a href="{{ route('admin.security.backup.download', $backup['filename']) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-[11px] transition-all">
                                            <span>Unduh SQL</span>
                                        </a>

                                        <form action="{{ route('admin.security.backup.delete', $backup['filename']) }}" method="POST" class="inline"
                                              data-confirm-title="Hapus File Backup"
                                              data-confirm-message="Apakah Anda yakin ingin menghapus file backup <strong class='text-slate-800 font-mono'>{{ $backup['filename'] }}</strong> dari server? Database asli tidak akan terpengaruh."
                                              data-confirm-type="danger"
                                              data-confirm-text="Ya, Hapus File"
                                              data-confirm-cancel="Batal">
                                            @csrf
                                            @method('DELETE')
                                            <x-action-button type="delete" as="submit" title="Hapus Backup" />
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-10 px-4 text-center">
                                    <p class="text-sm font-bold text-slate-700">Belum Ada Riwayat Backup</p>
                                    <p class="text-xs text-slate-400 mt-1">Klik tombol <strong>Buat Backup Sekarang</strong> di atas untuk membuat salinan database pertama ke penyimpanan privat.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: AUDIT DEPENDENSI -->
        <div id="tab-content-audit" class="security-tab-content hidden space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-50 text-amber-800 flex items-center justify-center font-bold shrink-0">
                            <x-icon name="chart-bar" class="w-5 h-5 text-amber-700" />
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900 font-display">Audit Dependensi (Composer & NPM)</h3>
                            <p class="text-[11px] sm:text-xs text-slate-500">Menjalankan <code class="font-mono text-slate-700">composer audit</code> dan <code class="font-mono text-slate-700">npm.cmd audit</code> langsung tanpa memperbarui dependensi.</p>
                        </div>
                    </div>

                    <form action="{{ route('admin.security.audit.run') }}" method="POST"
                          onsubmit="const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.querySelector('span').textContent = 'Mengaudit...';">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-700 via-[#183c21] to-[#102b17] hover:from-emerald-600 hover:to-[#183c21] disabled:opacity-60 disabled:cursor-wait text-white text-xs font-bold shadow-xs transition-all cursor-pointer active:scale-95">
                            <x-icon name="chart-bar" class="w-4 h-4 shrink-0" />
                            <span>Jalankan Audit Ulang</span>
                        </button>
                    </form>
                </div>

                @if($auditReport === null)
                    <div class="p-6 sm:p-8 text-center space-y-2">
                        <p class="text-sm font-bold text-slate-800">Audit Dependensi Belum Pernah Dijalankan</p>
                        <p class="text-xs text-slate-500 max-w-xl mx-auto">
                            Klik tombol <strong>Jalankan Audit Ulang</strong> di atas untuk menjalankan pemeriksaan riil menggunakan <code class="font-mono">composer audit --format=json</code> dan <code class="font-mono">npm.cmd audit --json</code>. Hasil snapshot akan disimpan di <code class="font-mono">storage/app/private/security/audit_report.json</code>.
                        </p>
                    </div>
                @else
                    <!-- Metadata Audit -->
                    <div class="p-4 sm:p-6 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50/30 text-xs">
                        <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                            <span class="text-[11px] font-semibold text-slate-400 block">Terakhir Diperiksa</span>
                            <span class="font-bold text-slate-800 mt-0.5 block">{{ $auditReport['checked_at_formatted'] ?? '-' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                            <span class="text-[11px] font-semibold text-slate-400 block">Status Keseluruhan</span>
                            @if($auditStatus === 'clean')
                                <span class="font-bold text-emerald-700 mt-0.5 block">Aman (0 Kerentanan)</span>
                            @elseif($auditStatus === 'vulnerable')
                                <span class="font-bold text-rose-600 mt-0.5 block">Ditemukan {{ $auditTotal }} Kerentanan</span>
                            @elseif($auditStatus === 'partial_error')
                                <span class="font-bold text-amber-700 mt-0.5 block">Sebagian Tool Error</span>
                            @else
                                <span class="font-bold text-rose-600 mt-0.5 block">Gagal Menjalankan Audit</span>
                            @endif
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                            <span class="text-[11px] font-semibold text-slate-400 block">Snapshot Laporan Privat</span>
                            <span class="font-bold text-slate-800 mt-0.5 block font-mono truncate">{{ $auditReport['storage_location'] ?? 'storage/app/private/security/audit_report.json' }}</span>
                        </div>
                    </div>

                    <!-- Ringkasan Jumlah Kerentanan per Severity -->
                    @if(is_array($auditCounts))
                    <div class="p-4 sm:p-6 border-b border-slate-100 space-y-3">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Ringkasan Kerentanan Berdasarkan Tingkat Risiko</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 text-center">
                            <div class="p-3 rounded-xl border {{ $auditCounts['critical'] > 0 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-50 border-slate-200/80 text-slate-700' }}">
                                <span class="text-[11px] font-bold block">Critical</span>
                                <span class="text-xl font-black font-display block mt-0.5">{{ $auditCounts['critical'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['high'] > 0 ? 'bg-orange-50 border-orange-200 text-orange-800' : 'bg-slate-50 border-slate-200/80 text-slate-700' }}">
                                <span class="text-[11px] font-bold block">High</span>
                                <span class="text-xl font-black font-display block mt-0.5">{{ $auditCounts['high'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['moderate'] > 0 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200/80 text-slate-700' }}">
                                <span class="text-[11px] font-bold block">Moderate / Medium</span>
                                <span class="text-xl font-black font-display block mt-0.5">{{ $auditCounts['moderate'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['low'] > 0 ? 'bg-sky-50 border-sky-200 text-sky-800' : 'bg-slate-50 border-slate-200/80 text-slate-700' }}">
                                <span class="text-[11px] font-bold block">Low</span>
                                <span class="text-xl font-black font-display block mt-0.5">{{ $auditCounts['low'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['informational'] > 0 ? 'bg-indigo-50 border-indigo-200 text-indigo-800' : 'bg-slate-50 border-slate-200/80 text-slate-700' }}">
                                <span class="text-[11px] font-bold block">Informational</span>
                                <span class="text-xl font-black font-display block mt-0.5">{{ $auditCounts['informational'] }}</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ $auditCounts['total'] > 0 ? 'bg-rose-100 border-rose-300 text-rose-900' : 'bg-emerald-50 border-emerald-200 text-emerald-800' }}">
                                <span class="text-[11px] font-bold block">Total</span>
                                <span class="text-xl font-black font-display block mt-0.5">{{ $auditCounts['total'] }}</span>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Status Per Tool (Composer & NPM) -->
                    <div class="p-4 sm:p-6 border-b border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        @foreach(['composer' => 'Composer Audit (PHP)', 'npm' => 'NPM Audit (JavaScript)'] as $toolKey => $toolTitle)
                            @php
                                $toolData = $auditReport[$toolKey] ?? null;
                                $tStatus = $toolData['status'] ?? 'error';
                                $tCounts = $toolData['counts'] ?? null;
                            @endphp
                            <div class="p-4 rounded-2xl border {{ $tStatus === 'error' ? 'bg-rose-50/70 border-rose-200' : ($tStatus === 'vulnerable' ? 'bg-amber-50/60 border-amber-200' : 'bg-emerald-50/50 border-emerald-200') }} space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-900 text-sm font-display">{{ $toolTitle }}</span>
                                    @if($tStatus === 'clean')
                                        <x-badge status="ACTIVE" label="Aman (0)" :dot="true" />
                                    @elseif($tStatus === 'vulnerable')
                                        <x-badge status="CANCELLED" :label="($tCounts['total'] ?? 0) . ' Kerentanan'" :dot="true" />
                                    @else
                                        <x-badge status="MAINTENANCE" label="Error Tool" :dot="true" />
                                    @endif
                                </div>
                                <p class="text-[11px] font-mono text-slate-500">{{ $toolData['command'] ?? '-' }}</p>

                                @if($tStatus === 'error')
                                    <div class="p-2.5 rounded-xl bg-white border border-rose-200 text-rose-800 text-[11px] font-mono break-words">
                                        {{ $toolData['error'] ?? 'Audit gagal dijalankan.' }}
                                    </div>
                                @elseif(is_array($tCounts))
                                    <div class="flex flex-wrap gap-2 text-[11px] text-slate-700 pt-1">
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
                    <div class="overflow-x-auto">
                        @php $auditPackages = $auditReport['packages'] ?? []; @endphp
                        <table class="w-full text-left text-xs min-w-[640px]">
                            <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] sm:text-[11px] border-b border-slate-200 select-none">
                                <tr>
                                    <th class="py-3 px-4 sm:px-6">Ekosistem</th>
                                    <th class="py-3 px-4">Nama Paket</th>
                                    <th class="py-3 px-4">Severity</th>
                                    <th class="py-3 px-4">Kerentanan / Advisory</th>
                                    <th class="py-3 px-4 sm:px-6">Versi / CVE</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($auditPackages as $pkg)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3 px-4 sm:px-6 font-bold text-slate-800 whitespace-nowrap">{{ $pkg['ecosystem'] ?? '-' }}</td>
                                    <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $pkg['package'] ?? '-' }}</td>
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
                                        <span class="font-semibold text-slate-800 block">{{ $pkg['title'] ?? '-' }}</span>
                                        @if(!empty($pkg['link']))
                                            <a href="{{ $pkg['link'] }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-emerald-700 hover:underline font-mono break-all">
                                                {{ $pkg['link'] }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 sm:px-6 font-mono text-[11px] text-slate-600">
                                        <span class="block">{{ $pkg['affected_versions'] ?? '-' }}</span>
                                        @if(!empty($pkg['cve']) && $pkg['cve'] !== '-')
                                            <span class="text-slate-400 block">{{ $pkg['cve'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="py-8 px-4 text-center">
                                        @if($auditStatus === 'error')
                                            <p class="text-xs font-bold text-rose-700">Data paket tidak tersedia karena perintah audit gagal dijalankan.</p>
                                        @else
                                            <p class="text-sm font-bold text-emerald-800">Tidak Ada Paket Terdampak Kerentanan (0 Kerentanan)</p>
                                            <p class="text-xs text-slate-500 mt-1">Berdasarkan hasil langsung dari <code class="font-mono">composer audit</code> dan <code class="font-mono">npm.cmd audit</code> pada pemeriksaan terakhir.</p>
                                        @endif
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- TAB 3: SECURITY HEADERS -->
        <div id="tab-content-headers" class="security-tab-content hidden space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-sky-50 text-sky-800 flex items-center justify-center font-bold shrink-0">
                            <x-icon name="check" class="w-5 h-5 text-sky-700" />
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900 font-display">Status Konfigurasi Security Headers</h3>
                            <p class="text-[11px] sm:text-xs text-slate-500">Pemeriksaan <em>read-only</em> terhadap middleware <code class="font-mono text-slate-700">SecurityHeaders.php</code>, pendaftaran <code class="font-mono text-slate-700">bootstrap/app.php</code>, dan respons HTTP aplikasi.</p>
                        </div>
                    </div>

                    <form action="{{ route('admin.security.headers.check') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-700 via-[#183c21] to-[#102b17] hover:from-emerald-600 hover:to-[#183c21] text-white text-xs font-bold shadow-xs transition-all cursor-pointer active:scale-95">
                            <x-icon name="check" class="w-4 h-4 shrink-0" />
                            <span>Periksa Ulang Headers</span>
                        </button>
                    </form>
                </div>

                <!-- Status Middleware & Pemeriksaan HTTP -->
                <div class="p-4 sm:p-6 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50/30 text-xs">
                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Middleware SecurityHeaders.php</span>
                        @if(($headersReport['middleware_file_exists'] ?? false) && ($headersReport['middleware_class_exists'] ?? false))
                            <span class="font-bold text-emerald-700 mt-0.5 block">Tersedia & Terdefinisi</span>
                        @else
                            <span class="font-bold text-rose-600 mt-0.5 block">Tidak Ditemukan</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Registrasi bootstrap/app.php</span>
                        @if(($headersReport['registered_in_bootstrap'] ?? false) && ($headersReport['registered_in_kernel'] ?? false))
                            <span class="font-bold text-emerald-700 mt-0.5 block">Terdaftar Aktif di Kernel</span>
                        @else
                            <span class="font-bold text-rose-600 mt-0.5 block">Belum Terdaftar</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Respons HTTP Aplikasi</span>
                        @if(!empty($headersReport['http_status']))
                            <span class="font-bold text-slate-800 mt-0.5 block font-mono">{{ $headersReport['inspected_endpoint'] }} (HTTP {{ $headersReport['http_status'] }})</span>
                        @else
                            <span class="font-bold text-rose-600 mt-0.5 block">Gagal Memeriksa</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200/80">
                        <span class="text-[11px] font-semibold text-slate-400 block">Waktu Pemeriksaan</span>
                        <span class="font-bold text-slate-800 mt-0.5 block">{{ $headersReport['checked_at_formatted'] ?? '-' }}</span>
                    </div>
                </div>

                @if(!empty($headersReport['http_error']))
                    <div class="p-4 sm:p-6 border-b border-slate-100">
                        <x-alert type="danger" :message="'Gagal membaca respons HTTP aplikasi: ' . $headersReport['http_error']" :dismissible="false" />
                    </div>
                @endif

                <!-- Tabel Header HTTP Aktual -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[640px]">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] sm:text-[11px] border-b border-slate-200 select-none">
                            <tr>
                                <th class="py-3 px-4 sm:px-6">Nama Header</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Nilai Aktual pada Respons HTTP</th>
                                <th class="py-3 px-4 sm:px-6">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach(($headersReport['headers'] ?? []) as $header)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 sm:px-6 font-mono font-bold text-slate-900 whitespace-nowrap">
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
                                <td class="py-3.5 px-4 font-mono text-[11px]">
                                    @if($header['is_active'])
                                        <code class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-900 border border-emerald-200/70 break-all">{{ $header['value'] }}</code>
                                    @else
                                        <span class="text-slate-400 italic">Tidak terpasang pada respons HTTP</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 sm:px-6 text-slate-600">
                                    {{ $header['description'] }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: SECURITY SCAN (OWASP ZAP) -->
        <div id="tab-content-scan" class="security-tab-content hidden space-y-4 sm:space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold shrink-0">
                            <x-icon name="eye" class="w-5 h-5 text-slate-700" />
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900 font-display">Security Scan (OWASP ZAP)</h3>
                            <p class="text-[11px] sm:text-xs text-slate-500">Penyimpanan dan ringkasan laporan pengujian kerentanan aplikasi menggunakan OWASP ZAP.</p>
                        </div>
                    </div>
                    <x-badge status="INACTIVE" label="Belum Scan" :dot="true" />
                </div>
                <div class="p-5 sm:p-6 text-xs sm:text-sm text-slate-600 space-y-2">
                    <p class="font-semibold text-slate-800">Belum ada pemindaian OWASP ZAP yang dilakukan.</p>
                    <p class="text-xs text-slate-500">Fitur unggah, parsing temuan, dan riwayat laporan OWASP ZAP di <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono">storage/app/private/</code> akan ditambahkan pada Tahap 5.</p>
                </div>
            </div>
        </div>

    </main>

    <script>
        function switchSecurityTab(tabName) {
            document.querySelectorAll('.security-tab-content').forEach(el => el.classList.add('hidden'));

            const target = document.getElementById('tab-content-' + tabName);
            if (target) {
                target.classList.remove('hidden');
            }

            document.querySelectorAll('.security-tab-btn').forEach(btn => {
                btn.classList.remove('bg-emerald-800', 'text-white', 'shadow-xs', 'font-black');
                btn.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100', 'font-semibold');
            });

            const activeBtn = document.getElementById('tab-btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100', 'font-semibold');
                activeBtn.classList.add('bg-emerald-800', 'text-white', 'shadow-xs', 'font-black');
            }

            localStorage.setItem('active_security_tab', tabName);
            if (window.history.replaceState) {
                window.history.replaceState(null, null, '#' + tabName);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            let initialTab = 'backup';
            const hash = window.location.hash.replace('#', '');
            const validTabs = ['backup', 'audit', 'headers', 'scan'];

            if (validTabs.includes(hash)) {
                initialTab = hash;
            } else {
                const savedTab = localStorage.getItem('active_security_tab');
                if (savedTab && validTabs.includes(savedTab)) {
                    initialTab = savedTab;
                }
            }
            switchSecurityTab(initialTab);
        });
    </script>
</x-admin-layout>
