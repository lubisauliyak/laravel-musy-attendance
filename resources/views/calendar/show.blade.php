<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Kalender Musyawarah — {{ $group->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased">
    @php
        $daysInMonth = $monthStart->daysInMonth;
        $startDayOfWeek = $monthStart->dayOfWeekIso; // 1 (Mon) .. 7 (Sun)
        $eventsByDate = collect($events)->groupBy('date');
    @endphp

    <div
        x-data="{
            selectedEvent: null,
            showPasswordModal: {{ (!$isUnlocked && $hasPassword && session('calendar_error')) ? 'true' : 'false' }},
            levelFilter: 'all',
            openEvent(ev) { this.selectedEvent = ev; },
            closeEvent() { this.selectedEvent = null; }
        }"
        class="mx-auto max-w-6xl px-4 sm:px-6 py-6"
    >
        {{-- Header & Toolbar --}}
        <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">Kalender Musyawarah</h1>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">{{ $group->name }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-600">
                    @if ($isAuthorized)
                        Mode Admin (akses penuh grup &amp; turunan)
                    @elseif ($isUnlocked)
                        Mode Preview Lengkap (notulensi &amp; lampiran terbuka)
                    @else
                        Mode Preview Dasar (jadwal musyawarah)
                    @endif
                </p>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                @if (!$isUnlocked && $hasPassword)
                    <button
                        type="button"
                        @click="showPasswordModal = true"
                        class="min-h-11 w-full sm:w-auto rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition-colors"
                    >
                        Masukkan Password Preview
                    </button>
                @endif

                <div class="inline-flex w-full sm:w-auto items-center justify-between rounded-lg border border-slate-200 bg-white shadow-sm">
                    <a
                        href="{{ route('calendar.show', ['group' => $group, 'year' => $prevMonth->year, 'month' => $prevMonth->month]) }}"
                        aria-label="Bulan sebelumnya"
                        class="min-h-11 inline-flex items-center justify-center px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 rounded-l-lg"
                    >&larr;</a>
                    <span class="flex-1 sm:flex-none border-x border-slate-200 px-4 py-2 text-center text-xs font-semibold text-slate-900 tabular-nums">{{ $monthStart->translatedFormat('F Y') }}</span>
                    <a
                        href="{{ route('calendar.show', ['group' => $group, 'year' => $nextMonth->year, 'month' => $nextMonth->month]) }}"
                        aria-label="Bulan berikutnya"
                        class="min-h-11 inline-flex items-center justify-center px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 rounded-r-lg"
                    >&rarr;</a>
                </div>
            </div>
        </header>

        {{-- Banner Notifikasi --}}
        @if (session('calendar_success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('calendar_success') }}
            </div>
        @endif

        @if (session('calendar_error'))
            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ session('calendar_error') }}
            </div>
        @endif

        {{-- Legenda Status --}}
        <div class="mb-4 flex flex-wrap items-center gap-4 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Published</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Closed</span>
            @if ($isAuthorized)
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-400"></span> Draft</span>
            @endif
            @if ($group->parent_id !== null)
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Agenda Induk</span>
            @endif
        </div>

        {{-- Filter Tingkat Grup --}}
        <div class="mb-3 flex flex-wrap items-center gap-1.5" aria-label="Filter tingkat grup">
            <span class="text-xs font-medium text-slate-500 mr-1">Tingkat:</span>
            <button type="button" @click="levelFilter = 'all'" :class="levelFilter === 'all' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'" class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors">Semua</button>
            <button type="button" @click="levelFilter = 'daerah'" :class="levelFilter === 'daerah' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'" class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors">Daerah</button>
            <button type="button" @click="levelFilter = 'desa'" :class="levelFilter === 'desa' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'" class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors">Desa</button>
            <button type="button" @click="levelFilter = 'kelompok'" :class="levelFilter === 'kelompok' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'" class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors">Kelompok</button>
        </div>

        {{-- Desktop Month Grid --}}
        <div class="hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm md:block">
            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-100 text-center text-xs font-semibold text-slate-600">
                <div class="py-2.5">Sen</div>
                <div class="py-2.5">Sel</div>
                <div class="py-2.5">Rab</div>
                <div class="py-2.5">Kam</div>
                <div class="py-2.5">Jum</div>
                <div class="py-2.5">Sab</div>
                <div class="py-2.5">Min</div>
            </div>
            <div class="grid grid-cols-7 divide-x divide-y divide-slate-200">
                @for ($i = 1; $i < $startDayOfWeek; $i++)
                    <div class="min-h-28 bg-slate-50/70 p-2"></div>
                @endfor

                @for ($day = 1; $day <= $daysInMonth; $day++)
                    @php
                        $dateStr = $monthStart->day($day)->format('Y-m-d');
                        $dayEvents = $eventsByDate->get($dateStr, collect());
                        $isToday = $dateStr === now('Asia/Jakarta')->format('Y-m-d');
                    @endphp
                    <div class="min-h-28 p-2 {{ $isToday ? 'bg-emerald-50/40' : 'bg-white' }}">
                        <div class="mb-1 flex items-center justify-between">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums {{ $isToday ? 'bg-emerald-700 text-white' : 'text-slate-700' }}">
                                {{ $day }}
                            </span>
                        </div>
                        <div class="space-y-1">
                            @foreach ($dayEvents as $ev)
                                @php
                                    $pillClass = match (true) {
                                        $ev['is_parent'] => 'bg-sky-50 text-sky-800 border-sky-200',
                                        $ev['status'] === 'published' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        $ev['status'] === 'closed' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <button
                                    type="button"
                                    x-show="levelFilter === 'all' || levelFilter === '{{ $ev['group_level'] }}'"
                                    @click='openEvent(@json($ev))'
                                    class="block w-full truncate rounded-md border px-1.5 py-1 text-left text-[11px] font-medium hover:opacity-85 transition-opacity {{ $pillClass }}"
                                >
                                    <span class="font-semibold tabular-nums">{{ $ev['time_label'] }}</span>
                                    <span class="opacity-75">[{{ $ev['group_level_label'] }}]</span>
                                    {{ $ev['title'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        {{-- Mobile Agenda List --}}
        <div class="space-y-3 md:hidden">
            @forelse ($events as $ev)
                @php
                    $mobileBadgeClass = match (true) {
                        $ev['is_parent'] => 'bg-sky-100 text-sky-800',
                        $ev['status'] === 'published' => 'bg-emerald-100 text-emerald-800',
                        $ev['status'] === 'closed' => 'bg-amber-100 text-amber-800',
                        default => 'bg-slate-100 text-slate-700',
                    };
                @endphp
                <button
                    type="button"
                    @click='openEvent(@json($ev))'
                    class="block w-full rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm hover:border-emerald-300 transition-colors"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-500 tabular-nums">{{ $ev['date_label'] }} &bull; {{ $ev['time_label'] }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $mobileBadgeClass }}">
                            {{ $ev['is_parent'] ? 'Agenda Induk' : $ev['status_label'] }}
                        </span>
                    </div>
                    <div class="mt-1.5 text-base font-semibold text-slate-900">{{ $ev['title'] }}</div>
                    <div class="mt-0.5 text-xs text-slate-600">[{{ $ev['group_level_label'] }}] {{ $ev['group_name'] }} &bull; {{ $ev['location'] }}</div>
                </button>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
                    Belum ada jadwal musyawarah pada bulan ini.
                </div>
            @endforelse
        </div>

        {{-- Event Detail Drawer / Modal --}}
        <div
            x-show="selectedEvent !== null"
            x-cloak
            class="fixed inset-0 z-40 flex items-end justify-center bg-slate-900/50 p-0 sm:p-4 sm:items-center"
            @keydown.escape.window="closeEvent()"
        >
            <div @click.outside="closeEvent()" class="w-full max-w-lg rounded-t-2xl sm:rounded-2xl bg-white p-6 shadow-xl max-h-[90vh] overflow-y-auto">
                <template x-if="selectedEvent">
                    <div>
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800" x-text="selectedEvent.is_parent ? 'Agenda Induk (Referensi)' : selectedEvent.status_label"></span>
                                <h2 class="mt-2 text-lg font-bold text-slate-900" x-text="selectedEvent.title"></h2>
                                <p class="text-xs text-slate-500" x-text="selectedEvent.group_name"></p>
                            </div>
                            <button type="button" @click="closeEvent()" aria-label="Tutup" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">&times;</button>
                        </div>

                        <div class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm text-slate-700">
                            <div><span class="font-medium text-slate-500">Waktu:</span> <span class="tabular-nums" x-text="selectedEvent.date_label + ' (' + selectedEvent.time_label + ')'"></span></div>
                            <div><span class="font-medium text-slate-500">Lokasi:</span> <span x-text="selectedEvent.location"></span></div>
                        </div>

                        <template x-if="!selectedEvent.is_parent">
                            <div class="mt-4 border-t border-slate-200 pt-4">
                                <template x-if="selectedEvent.can_view_details">
                                    <div class="space-y-4">
                                        <div>
                                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Notulensi</h3>
                                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700" x-text="selectedEvent.minutes || 'Belum ada notulensi.'"></p>
                                        </div>

                                        <div>
                                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Lampiran (<span x-text="selectedEvent.attachments.length"></span>)</h3>
                                            <template x-if="selectedEvent.attachments.length === 0">
                                                <p class="mt-1 text-xs text-slate-400">Tidak ada lampiran.</p>
                                            </template>
                                            <ul class="mt-2 space-y-1.5">
                                                <template x-for="att in selectedEvent.attachments" :key="att.url">
                                                    <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                                        <span class="truncate font-medium text-slate-800" x-text="att.name + ' (' + att.size + ')'"></span>
                                                        <a :href="att.url" target="_blank" class="ml-3 shrink-0 font-semibold text-emerald-700 hover:underline">Unduh</a>
                                                    </li>
                                                </template>
                                            </ul>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!selectedEvent.can_view_details && (selectedEvent.has_minutes || selectedEvent.attachments_count > 0)">
                                    <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <div class="pointer-events-none select-none blur-sm">
                                            <p class="text-xs font-semibold text-slate-500">Notulensi &amp; Lampiran</p>
                                            <p class="mt-1 text-sm text-slate-600">Ringkasan hasil musyawarah dan dokumen lampiran tersedia untuk grup ini.</p>
                                        </div>
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs text-slate-600">Notulensi / lampiran terkunci.</span>
                                            @if ($hasPassword)
                                                <button
                                                    type="button"
                                                    @click="closeEvent(); showPasswordModal = true"
                                                    class="min-h-11 rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800"
                                                >
                                                    Buka dengan Password
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="mt-6 flex flex-wrap justify-end gap-2">
                            <template x-if="selectedEvent.admin_url">
                                <a :href="selectedEvent.admin_url" class="min-h-11 inline-flex items-center rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                    Buka Detail di Admin
                                </a>
                            </template>
                            <button type="button" @click="closeEvent()" class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Dismissible Password Modal --}}
        @if (!$isUnlocked && $hasPassword)
            <div
                x-show="showPasswordModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
                @keydown.escape.window="showPasswordModal = false"
            >
                <div @click.outside="showPasswordModal = false" class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">Buka Preview Lengkap</h3>
                        <button type="button" @click="showPasswordModal = false" aria-label="Tutup" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">&times;</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Masukkan password grup untuk melihat notulensi dan mengunduh lampiran, atau tutup untuk tetap melihat preview dasar.</p>

                    <form method="POST" action="{{ route('calendar.unlock', ['group' => $group]) }}" class="mt-4 space-y-3">
                        @csrf
                        <input
                            type="password"
                            name="password"
                            required
                            placeholder="Password preview..."
                            class="min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="showPasswordModal = false" class="min-h-11 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Tutup (Preview Dasar)
                            </button>
                            <button type="submit" class="min-h-11 rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                Buka
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</body>
</html>
