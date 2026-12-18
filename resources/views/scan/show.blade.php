@php
    $backUrl = auth()->user()?->isAdmin()
        ? \App\Filament\Resources\Meetings\MeetingResource::getUrl('view', ['record' => $meeting])
        : route('scan.index');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meeting->title }} - Presensi Musy</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#047857">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@400,0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/scan.js'])
    <style>
        .material-symbols-outlined {
            display: inline-block;
            width: 1em;
            height: 1em;
            line-height: 1 !important;
            box-sizing: content-box;
            overflow: hidden;
            white-space: nowrap;
            direction: ltr;
            vertical-align: middle;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased">
    @if (! $isPublished)
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-xl lg:max-w-5xl mx-auto px-4 py-3.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-lg font-bold text-slate-900 truncate">{{ $meeting->title }}</h1>
                    <p class="text-sm text-slate-600">{{ $meeting->group?->name }}</p>
                </div>
                <a
                    href="{{ $backUrl }}"
                    class="min-h-11 shrink-0 inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                    <span>Kembali</span>
                </a>
            </div>
        </header>
        <main class="max-w-xl mx-auto p-4">
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Pertemuan ini berstatus <strong>{{ $meeting->status->label() }}</strong>. Layar presensi terkunci.
            </div>
        </main>
    @else
        <div
            x-data="musyScanner({
                participantsUrl: '{{ route('api.meetings.participants', $meeting) }}',
                storeUrl: '{{ route('api.meetings.attendances', $meeting) }}',
                pingUrl: '{{ route('api.ping') }}',
                csrfToken: '{{ csrf_token() }}',
            })"
            x-init="init()"
            class="min-h-screen flex flex-col"
        >
            {{-- Overlay Sinyal Terputus --}}
            <div
                x-show="!online"
                x-cloak
                class="fixed inset-0 z-50 bg-slate-900/95 text-white flex flex-col items-center justify-center p-6 text-center"
            >
                <span class="w-12 h-12 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-amber-400 mb-3">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">wifi_off</span>
                </span>
                <h2 class="text-lg font-bold">Sinyal terputus</h2>
                <p class="mt-2 text-sm text-slate-300 max-w-xs">
                    Koneksi ke server terputus. Kamera dan input manual dikunci sementara sampai sinyal pulih.
                </p>
                <button
                    type="button"
                    @click="checkPing()"
                    class="mt-6 min-h-11 rounded-lg bg-white px-6 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100 transition-colors"
                >
                    Coba lagi
                </button>
            </div>

            {{-- Header Scanner Aktif --}}
            <header class="bg-white border-b border-slate-200">
                <div class="max-w-xl lg:max-w-5xl mx-auto px-4 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <a
                            href="{{ $backUrl }}"
                            aria-label="Kembali"
                            title="Kembali"
                            class="min-h-11 min-w-11 shrink-0 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white p-2 text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                        </a>
                        <div class="flex flex-col gap-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                role="status"
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="online ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                            >
                                <span
                                    class="w-2 h-2 rounded-full"
                                    :class="online ? 'bg-emerald-600' : 'bg-red-600'"
                                    aria-hidden="true"
                                ></span>
                                <span x-text="online ? 'Online' : 'Offline'"></span>
                            </span>

                            <span
                                x-show="pendingCount > 0"
                                x-cloak
                                role="status"
                                class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 tabular-nums"
                                x-text="'Menunggu sinkron (' + pendingCount + ')'"
                            ></span>
                        </div>

                        <h1 class="text-lg font-bold text-slate-900 truncate">{{ $meeting->title }}</h1>
                        <p class="text-sm text-slate-600">{{ $meeting->group?->name }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            x-show="pendingCount > 0"
                            x-cloak
                            @click="exportPendingJson()"
                            class="min-h-11 inline-flex items-center justify-center gap-1.5 rounded-lg border border-amber-500 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition-colors"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">file_download</span>
                            <span>Ekspor Cadangan JSON</span>
                        </button>

                        <button
                            type="button"
                            @click="downloadOfflineSnapshot()"
                            class="min-h-11 inline-flex items-center justify-center gap-1.5 rounded-lg border border-emerald-600 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition-colors"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">download</span>
                            <span>Unduh Data</span>
                        </button>

                        <button
                            type="button"
                            @click="loadParticipants()"
                            aria-label="Segarkan Data"
                            title="Segarkan Data"
                            class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white p-2 text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="flex-1 w-full max-w-xl lg:max-w-5xl mx-auto px-4 py-4 flex flex-col lg:grid lg:grid-cols-12 gap-4 lg:gap-6 lg:items-start">
                {{-- Banner Umpan Balik, Preview Grup, & Konfirmasi (Span penuh di desktop) --}}
                <div
                    x-show="banner || confirmUpgrade || nonTargetInfo || groupPreviewGroupId"
                    x-cloak
                    class="lg:col-span-12 flex flex-col gap-3"
                >
                    <template x-if="banner">
                        <div
                            role="status"
                            class="rounded-xl border p-4 flex items-start gap-3"
                            :class="{
                                'border-emerald-200 bg-emerald-50 text-emerald-900': banner.type === 'success',
                                'border-amber-200 bg-amber-50 text-amber-900': banner.type === 'info',
                                'border-red-200 bg-red-50 text-red-900': banner.type === 'error',
                            }"
                        >
                            <span class="w-8 h-8 rounded-lg bg-white border border-current/20 flex items-center justify-center shrink-0">
                                <span
                                    class="material-symbols-outlined text-[18px]"
                                    aria-hidden="true"
                                    x-text="banner.type === 'success' ? 'check_circle' : (banner.type === 'error' ? 'error' : 'info')"
                                ></span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold" x-text="banner.message"></p>
                                <template x-if="banner.participant">
                                    <p class="mt-0.5 text-sm opacity-90">
                                        <span x-text="banner.participant.position_name"></span> ·
                                        <span x-text="banner.participant.group_name"></span>
                                    </p>
                                </template>
                                <template x-if="banner.participant">
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            @click="delegatePickerOpen = !delegatePickerOpen"
                                            class="min-h-9 rounded-lg border border-emerald-600 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition-colors"
                                        >
                                            Catat Mewakili Peserta Lain
                                        </button>
                                    </div>
                                </template>
                                <template x-if="delegatePickerOpen && banner.participant">
                                    <div class="mt-3 rounded-lg border border-emerald-200 bg-white p-3 space-y-2">
                                        <input
                                            type="text"
                                            x-model="delegateSearch"
                                            placeholder="Cari peserta yang diwakili..."
                                            class="min-h-10 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                        >
                                        <div class="max-h-44 overflow-y-auto divide-y divide-slate-100">
                                            <template x-for="tp in delegateTargetOptions.slice(0, 15)" :key="tp.id">
                                                <button
                                                    type="button"
                                                    @click="recordDelegateForTarget(tp)"
                                                    class="w-full py-2 px-2 text-left hover:bg-emerald-50 rounded flex items-center justify-between gap-2 text-xs"
                                                >
                                                    <span class="font-semibold text-slate-900 truncate" x-text="tp.name"></span>
                                                    <span class="text-slate-500 shrink-0" x-text="tp.position_name"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="failedRequest">
                                    <button
                                        type="button"
                                        @click="retryFailed()"
                                        class="mt-3 min-h-11 rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 transition-colors"
                                    >
                                        Ulangi Kirim
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="nonTargetInfo">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 space-y-2">
                            <p class="font-semibold">
                                <span x-text="nonTargetInfo.name"></span> (<span x-text="nonTargetInfo.position_name"></span> · <span x-text="nonTargetInfo.group_name"></span>) bukan target pertemuan.
                            </p>
                            <p class="text-xs" x-show="groupPreviewStats.pending === 0">
                                Seluruh target grup ini sudah tercatat hadir/izin. Anda dapat mengabaikan scan ini.
                            </p>
                            <p class="text-xs" x-show="groupPreviewStats.pending > 0">
                                Pilih target di bawah untuk mencatat sebagai perwakilan, atau abaikan jika tidak mewakili.
                            </p>
                        </div>
                    </template>

                    <template x-if="groupPreviewGroupId && groupPreviewList.length > 0">
                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Status Grup: <span x-text="groupPreviewGroupName"></span>
                                </h3>
                                <div class="flex items-center gap-2 text-xs tabular-nums">
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-medium text-emerald-800" x-text="'Hadir ' + groupPreviewStats.present"></span>
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-medium text-amber-800" x-text="'Izin ' + groupPreviewStats.excused"></span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700" x-text="'Belum ' + groupPreviewStats.pending"></span>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto">
                                <template x-for="gp in groupPreviewList" :key="gp.id">
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate" x-text="gp.name"></p>
                                            <p class="text-slate-500 truncate" x-text="gp.position_name"></p>
                                        </div>
                                        <div class="shrink-0 flex items-center gap-1.5">
                                            <span
                                                x-show="gp.status"
                                                class="rounded-full px-2 py-0.5 font-medium"
                                                :class="gp.status === 'present' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                                x-text="gp.status === 'present' ? 'Hadir' : 'Izin'"
                                            ></span>
                                            <span x-show="!gp.status" class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-600">Belum</span>
                                            <button
                                                x-show="nonTargetInfo && !gp.status"
                                                type="button"
                                                @click="recordNonTargetDelegate(gp)"
                                                class="rounded bg-emerald-600 px-2 py-1 font-semibold text-white hover:bg-emerald-700"
                                            >
                                                Wakili
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="confirmUpgrade">
                        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-3">
                            <p class="text-sm font-semibold text-amber-900">
                                <span x-text="confirmUpgrade.participant.name"></span> saat ini berstatus <strong>Izin</strong>. Ubah menjadi <strong>Hadir</strong>?
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="confirmUpgradeToPresent()"
                                    class="min-h-11 flex-1 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors"
                                >
                                    Ya, Ubah ke Hadir
                                </button>
                                <button
                                    type="button"
                                    @click="confirmUpgrade = null"
                                    class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                                >
                                    Batal
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Kamera QR (Kiri & Sticky di Desktop) --}}
                <section class="lg:col-span-5 lg:sticky lg:top-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-col gap-3" aria-label="Scan QR Peserta">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">Scan QR Peserta</h2>
                        <span class="text-xs font-medium text-slate-500">Kamera</span>
                    </div>
                    <div id="qr-reader" class="w-full overflow-hidden rounded-lg bg-slate-900 min-h-60"></div>
                    <p x-show="cameraError" x-text="cameraError" class="text-sm text-red-700"></p>
                </section>

                {{-- Pencarian Manual (Kanan di Desktop) --}}
                <section class="lg:col-span-7 rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-col gap-3.5" aria-label="Pencarian Manual">
                    <h2 class="text-base font-semibold text-slate-900">Pencarian Manual</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <select
                            x-model="filterGroupId"
                            aria-label="Filter grup"
                            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            <option value="">Semua Grup</option>
                            <template x-for="g in groups" :key="g.id">
                                <option :value="g.id" x-text="g.name"></option>
                            </template>
                        </select>

                        <select
                            x-model="filterPosition"
                            aria-label="Filter dapukan"
                            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            <option value="">Semua Dapukan</option>
                            <template x-for="pos in positions" :key="pos">
                                <option :value="pos" x-text="pos"></option>
                            </template>
                        </select>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <input
                            type="text"
                            x-model="searchQuery"
                            aria-label="Cari nama atau kode peserta"
                            placeholder="Cari nama atau kode peserta (opsional)"
                            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 placeholder:text-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >

                        <select
                            x-model="representedParticipantId"
                            aria-label="Diwakili oleh peserta terdaftar"
                            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            <option value="">Diwakili oleh peserta terdaftar (opsional)</option>
                            <template x-for="dp in participants" :key="'del-' + dp.id">
                                <option :value="dp.id" x-text="dp.name + ' (' + dp.position_name + ')'"></option>
                            </template>
                        </select>

                        <input
                            type="text"
                            x-model="representedBy"
                            aria-label="Catatan utusan"
                            placeholder="Catatan utusan bebas (opsional, misal: diwakili Bpk. X)"
                            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 placeholder:text-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                    </div>

                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-200 max-h-96 lg:max-h-[32rem] overflow-y-auto bg-white">
                        <template x-for="p in filteredParticipants" :key="p.id">
                            <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center justify-between gap-2 sm:justify-start">
                                        <p class="font-semibold text-base text-slate-900 truncate" x-text="p.name"></p>
                                        <span
                                            x-show="p.status"
                                            class="shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            :class="p.status === 'present' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                            x-text="p.status === 'present' ? 'Hadir' : 'Izin'"
                                        ></span>
                                    </div>
                                    <p class="mt-0.5 text-sm text-slate-600">
                                        <span x-text="p.position_name"></span> · <span x-text="p.group_name"></span>
                                    </p>
                                </div>

                                <div class="grid grid-cols-2 sm:flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        :disabled="(!online && !hasOfflineSnapshot) || submitting"
                                        @click="recordManual(p, 'present')"
                                        class="min-h-11 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50 transition-colors"
                                    >
                                        Hadir
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="(!online && !hasOfflineSnapshot) || submitting"
                                        @click="recordManual(p, 'excused')"
                                        class="min-h-11 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 disabled:opacity-50 transition-colors"
                                    >
                                        Izin
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
            </main>
        </div>
    @endif

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        // Auto-refresh ringan tiap 75 detik & saat tab kembali aktif tanpa mengganggu kamera/antrean
        setInterval(() => {
            if (document.visibilityState === 'visible' && navigator.onLine) {
                window.dispatchEvent(new CustomEvent('musy:auto-refresh'));
            }
        }, 75000);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && navigator.onLine) {
                window.dispatchEvent(new CustomEvent('musy:auto-refresh'));
            }
        });

        window.exportPendingJson = async function () {
            if (!window.MusyOffline) return;
            const items = await window.MusyOffline.getQueue(@json($meeting->uid));
            const blob = new Blob([JSON.stringify(items, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'cadangan-presensi-' + @json($meeting->uid) + '.json';
            a.click();
            URL.revokeObjectURL(url);
        };
    </script>
</body>
</html>
