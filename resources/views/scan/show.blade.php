<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meeting->title }} - Presensi Musy</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/scan.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    @if (! $isPublished)
        <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-[15px] font-semibold">{{ $meeting->title }}</h1>
                <p class="text-[13px] text-slate-600">{{ $meeting->group?->name }}</p>
            </div>
            <a href="{{ route('scan.index') }}" class="min-h-11 inline-flex items-center rounded-md border border-slate-300 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
        </header>
        <main class="max-w-xl mx-auto p-4">
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-[13px] text-amber-800">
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
                <h2 class="text-[15px] font-bold">Sinyal terputus</h2>
                <p class="mt-2 text-[13px] text-slate-300 max-w-xs">
                    Koneksi ke server terputus. Kamera dan input manual dikunci sementara sampai sinyal pulih.
                </p>
                <button
                    type="button"
                    @click="checkPing()"
                    class="mt-6 min-h-11 rounded-md bg-white px-6 py-3 text-[15px] font-semibold text-slate-900"
                >
                    Coba lagi
                </button>
            </div>

            {{-- Header --}}
            <header class="bg-white border-b border-slate-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-[15px] font-semibold">{{ $meeting->title }}</h1>
                    <div class="mt-0.5 flex items-center gap-2 text-[10px]">
                        <span
                            class="inline-flex items-center gap-1 rounded px-2 py-0.5 font-medium"
                            :class="online ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                            x-text="online ? 'Online' : 'Offline'"
                        ></span>
                        <span class="text-[13px] text-slate-600">{{ $meeting->group?->name }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="loadParticipants()"
                        class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Segarkan Data
                    </button>
                    <a
                        href="{{ route('scan.index') }}"
                        class="min-h-11 inline-flex items-center rounded-md border border-slate-300 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Kembali
                    </a>
                </div>
            </header>

            <main class="max-w-xl w-full mx-auto p-4 space-y-4">
                {{-- Banner Hasil Scan / Peringatan --}}
                <template x-if="banner">
                    <div
                        class="rounded-lg border p-4"
                        :class="{
                            'border-emerald-300 bg-emerald-50 text-emerald-900': banner.type === 'success',
                            'border-amber-300 bg-amber-50 text-amber-900': banner.type === 'info',
                            'border-red-300 bg-red-50 text-red-900': banner.type === 'error',
                        }"
                    >
                        <p class="text-[15px] font-bold" x-text="banner.message"></p>
                        <template x-if="banner.participant">
                            <p class="mt-1 text-[13px]">
                                <span x-text="banner.participant.position_name"></span> ·
                                <span x-text="banner.participant.group_name"></span>
                            </p>
                        </template>
                        <template x-if="failedRequest">
                            <button
                                type="button"
                                @click="retryFailed()"
                                class="mt-3 min-h-11 rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white"
                            >
                                Ulangi Kirim
                            </button>
                        </template>
                    </div>
                </template>

                {{-- Konfirmasi 1 Ketuk Izin -> Hadir --}}
                <template x-if="confirmUpgrade">
                    <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 space-y-3">
                        <p class="text-sm font-semibold text-amber-900">
                            <span x-text="confirmUpgrade.participant.name"></span> saat ini berstatus <strong>Izin</strong>. Ubah menjadi <strong>Hadir</strong>?
                        </p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="confirmUpgradeToPresent()"
                                class="min-h-11 flex-1 rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white"
                            >
                                Ya, Ubah ke Hadir
                            </button>
                            <button
                                type="button"
                                @click="confirmUpgrade = null"
                                class="min-h-11 rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700"
                            >
                                Batal
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Kamera QR --}}
                <section class="rounded-lg border border-slate-200 bg-white p-4">
                    <h2 class="text-[13px] font-semibold text-slate-700 mb-2">Scan QR Peserta</h2>
                    <div id="qr-reader" class="w-full overflow-hidden rounded-md bg-slate-900"></div>
                    <p x-show="cameraError" x-text="cameraError" class="mt-2 text-[13px] text-red-700"></p>
                </section>

                {{-- Pencarian Manual --}}
                <section class="rounded-lg border border-slate-200 bg-white p-4 space-y-3">
                    <h2 class="text-[13px] font-semibold text-slate-700">Pencarian Manual</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select x-model="filterGroupId" class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-[13px]">
                            <option value="">Semua Grup</option>
                            <template x-for="g in groups" :key="g.id">
                                <option :value="g.id" x-text="g.name"></option>
                            </template>
                        </select>

                        <select x-model="filterPosition" class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-[13px]">
                            <option value="">Semua Dapukan</option>
                            <template x-for="pos in positions" :key="pos">
                                <option :value="pos" x-text="pos"></option>
                            </template>
                        </select>
                    </div>

                    <input
                        type="text"
                        x-model="searchQuery"
                        placeholder="Cari nama atau kode peserta (opsional)"
                        class="min-h-11 w-full rounded-md border border-slate-300 px-3 py-2 text-[15px]"
                    >

                    <input
                        type="text"
                        x-model="representedBy"
                        placeholder="Catatan utusan (opsional, misal: diwakili Bpk. X)"
                        class="min-h-11 w-full rounded-md border border-slate-300 px-3 py-2 text-[15px]"
                    >

                    <div class="divide-y divide-slate-200 max-h-96 overflow-y-auto">
                        <template x-for="p in filteredParticipants" :key="p.id">
                            <div class="py-3 flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-medium text-[15px] text-slate-900" x-text="p.name"></p>
                                    <p class="text-[13px] text-slate-600">
                                        <span x-text="p.position_name"></span> · <span x-text="p.group_name"></span>
                                    </p>
                                    <span
                                        x-show="p.status"
                                        class="mt-1 inline-block rounded px-2 py-0.5 text-[10px] font-medium"
                                        :class="p.status === 'present' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                        x-text="p.status === 'present' ? 'Hadir' : 'Izin'"
                                    ></span>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        :disabled="!online || submitting"
                                        @click="recordManual(p, 'present')"
                                        class="min-h-11 rounded-md bg-emerald-700 px-3 py-2 text-sm font-medium text-white disabled:opacity-50"
                                    >
                                        Hadir
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="!online || submitting"
                                        @click="recordManual(p, 'excused')"
                                        class="min-h-11 rounded-md bg-amber-600 px-3 py-2 text-sm font-medium text-white disabled:opacity-50"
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
    </script>
</body>
</html>
