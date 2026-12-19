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
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@400,0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
    @php
        $daysInMonth = $monthStart->daysInMonth;
        $startDayOfWeek = $monthStart->dayOfWeekIso; // 1 (Mon) .. 7 (Sun)
        $eventsByDate = collect($events)->groupBy('date');
    @endphp

    <div
        x-data="{
            selectedEvent: null,
            selectedDate: null,
            selectedDateLabel: '',
            showPasswordModal: {{ (!$isUnlocked && $hasPassword && session('calendar_error')) ? 'true' : 'false' }},
            showDaerah: true,
            showDesa: true,
            events: @js($events),
            isEventVisible(level) {
                if (level === 'daerah') return this.showDaerah;
                if (level === 'desa') return this.showDesa;
                return true;
            },
            selectDate(dateStr, dateLabel) {
                if (this.selectedDate === dateStr) {
                    this.selectedDate = null;
                    return;
                }
                this.selectedDate = dateStr;
                this.selectedDateLabel = dateLabel;
            },
            get selectedDateEvents() {
                if (!this.selectedDate) return [];
                return this.events.filter((ev) => ev.date === this.selectedDate && this.isEventVisible(ev.group_level));
            },
            openEvent(ev) { this.selectedEvent = ev; },
            closeEvent() { this.selectedEvent = null; }
        }"
        class="mx-auto max-w-6xl px-4 sm:px-6 py-6"
    >
        {{-- Header & Toolbar --}}
        <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                @if ($isAuthorized)
                    <a
                        href="{{ url('/admin') }}"
                        aria-label="Kembali ke Admin"
                        title="Kembali ke Admin"
                        class="min-h-11 min-w-11 shrink-0 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                    </a>
                @endif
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
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                @if (!$isUnlocked && $hasPassword)
                    <button
                        type="button"
                        @click="showPasswordModal = true"
                        title="Masukkan Password Preview"
                        aria-label="Masukkan Password Preview"
                        class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg bg-emerald-700 px-3 py-2 text-white shadow-sm hover:bg-emerald-800 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>
                    </button>
                @endif

                <div class="inline-flex w-full sm:w-auto items-center justify-between rounded-lg border border-slate-200 bg-white shadow-sm">
                    <a
                        href="{{ route('calendar.show', ['group' => $group, 'year' => $prevMonth->year, 'month' => $prevMonth->month]) }}"
                        aria-label="Bulan sebelumnya"
                        title="Bulan sebelumnya"
                        class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-l-lg"
                    ><span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_left</span></a>
                    <span class="flex-1 sm:flex-none border-x border-slate-200 px-4 py-2 text-center text-xs font-semibold text-slate-900 tabular-nums">{{ $monthStart->translatedFormat('F Y') }}</span>
                    <a
                        href="{{ route('calendar.show', ['group' => $group, 'year' => $nextMonth->year, 'month' => $nextMonth->month]) }}"
                        aria-label="Bulan berikutnya"
                        title="Bulan berikutnya"
                        class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 py-2 text-slate-700 hover:bg-slate-50 rounded-r-lg"
                    ><span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span></a>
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

        {{-- Filter Tingkat (Multi-Select On/Off) & Penanda --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex flex-wrap items-center gap-2" aria-label="Filter tingkat musyawarah">
                <span class="font-medium text-slate-500">Tampilkan:</span>
                <button
                    type="button"
                    @click="showDaerah = !showDaerah"
                    :class="showDaerah ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-white text-slate-400 border-slate-200'"
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 font-semibold transition-colors"
                >
                    <span class="h-2 w-2 rounded-full" :class="showDaerah ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                    <span>Daerah</span>
                </button>
                <button
                    type="button"
                    @click="showDesa = !showDesa"
                    :class="showDesa ? 'bg-sky-50 text-sky-800 border-sky-300' : 'bg-white text-slate-400 border-slate-200'"
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 font-semibold transition-colors"
                >
                    <span class="h-2 w-2 rounded-full" :class="showDesa ? 'bg-sky-500' : 'bg-slate-300'"></span>
                    <span>Desa</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                @if ($isAuthorized)
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-4 rounded border border-dashed border-slate-400 bg-slate-50"></span> Draft</span>
                @endif
                @if ($group->parent_id !== null)
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Agenda Induk</span>
                @endif
            </div>
        </div>

        {{-- Desktop Month Grid + Dynamic Right Side Panel --}}
        <div class="hidden md:flex md:items-start md:gap-5">
            <div class="flex-1 min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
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
                            $dateLabelFull = $monthStart->day($day)->translatedFormat('d M Y');
                            $dayEvents = $eventsByDate->get($dateStr, collect());
                            $isToday = $dateStr === now('Asia/Jakarta')->format('Y-m-d');
                        @endphp
                        <div
                            @if ($dayEvents->isNotEmpty())
                                @click="selectDate('{{ $dateStr }}', '{{ $dateLabelFull }}')"
                            @endif
                            :class="selectedDate === '{{ $dateStr }}' ? 'ring-2 ring-inset ring-emerald-500/60 bg-emerald-50/30' : ''"
                            class="min-h-28 p-2 transition-colors {{ $isToday ? 'bg-emerald-50/40' : 'bg-white' }} {{ $dayEvents->isNotEmpty() ? 'cursor-pointer hover:bg-slate-50/80' : '' }}"
                        >
                            <div class="mb-1 flex items-center justify-between">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums {{ $isToday ? 'bg-emerald-700 text-white' : 'text-slate-700' }}">
                                    {{ $day }}
                                </span>
                            </div>
                            <div class="space-y-1">
                                @foreach ($dayEvents as $ev)
                                    @php
                                        $levelClass = match ($ev['group_level']) {
                                            'daerah' => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                            'desa' => 'bg-sky-50 text-sky-900 border-sky-200',
                                            default => 'bg-slate-100 text-slate-800 border-slate-200',
                                        };
                                        $draftClass = $ev['status'] === 'draft' ? 'border-dashed opacity-85' : '';
                                        $tooltip = "{$ev['title']} · {$ev['group_name']} ({$ev['group_level_label']}) · {$ev['time_label']} WIB · {$ev['status_label']}";
                                    @endphp
                                    <button
                                        type="button"
                                        x-show="isEventVisible('{{ $ev['group_level'] }}')"
                                        @click.stop="selectDate('{{ $dateStr }}', '{{ $dateLabelFull }}')"
                                        title="{{ $tooltip }}"
                                        class="block w-full rounded-md border px-1.5 py-1 text-left text-[11px] hover:opacity-85 transition-opacity {{ $levelClass }} {{ $draftClass }}"
                                    >
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-semibold tabular-nums truncate">{{ $ev['start_time_label'] }} · {{ $ev['group_name'] }}</span>
                                            @if ($ev['status'] === 'draft')
                                                <span class="shrink-0 rounded bg-slate-200/80 px-1 text-[9px] font-semibold text-slate-700">Draft</span>
                                            @endif
                                        </div>
                                        <div class="truncate font-medium">{{ $ev['title'] }}</div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            {{-- Dynamic Right Side Detail Panel --}}
            <aside
                x-show="selectedDate !== null"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-x-4"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-4"
                class="w-96 shrink-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sticky top-4 max-h-[85vh] overflow-y-auto"
                aria-label="Detail jadwal tanggal terpilih"
            >
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-200">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900" x-text="selectedDateLabel"></h2>
                        <p class="text-xs text-slate-500" x-text="selectedDateEvents.length + ' kegiatan'"></p>
                    </div>
                    <button
                        type="button"
                        @click="selectedDate = null"
                        class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup panel detail"
                        title="Tutup"
                    ><span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span></button>
                </div>

                <div class="mt-4 space-y-4">
                    <template x-if="selectedDateEvents.length === 0">
                        <p class="text-xs text-slate-500">Tidak ada kegiatan sesuai filter tingkat yang aktif.</p>
                    </template>

                    <template x-for="ev in selectedDateEvents" :key="ev.uid">
                        <div class="rounded-lg border border-slate-200 p-3.5 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="ev.group_level === 'daerah' ? 'bg-emerald-100 text-emerald-800' : (ev.group_level === 'desa' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-700')"
                                    x-text="ev.group_level_label"
                                ></span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700" x-text="ev.is_parent ? 'Agenda Induk' : ev.status_label"></span>
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-slate-900" x-text="ev.title"></h3>
                                <p class="text-xs text-slate-500" x-text="ev.group_name"></p>
                            </div>

                            <div class="space-y-1 text-xs text-slate-600">
                                <div><span class="font-medium text-slate-700">Waktu:</span> <span class="tabular-nums" x-text="ev.time_label + ' WIB'"></span></div>
                                <div><span class="font-medium text-slate-700">Lokasi:</span> <span x-text="ev.location"></span></div>
                            </div>

                            <template x-if="!ev.is_parent && ev.can_view_details && ev.attendance_summary">
                                <div class="grid grid-cols-3 gap-1.5 rounded-lg bg-slate-50 p-2 text-center text-[11px] tabular-nums">
                                    <div>
                                        <div class="font-bold text-emerald-700" x-text="ev.attendance_summary.hadir"></div>
                                        <div class="text-slate-500">{{ \App\Enums\AttendanceStatus::Present->label() }}</div>
                                    </div>
                                    <div>
                                        <div class="font-bold text-amber-700" x-text="ev.attendance_summary.izin"></div>
                                        <div class="text-slate-500">{{ \App\Enums\AttendanceStatus::Excused->label() }}</div>
                                    </div>
                                    <div>
                                        <div
                                            class="font-bold"
                                            :class="ev.status === 'closed' ? 'text-red-700' : 'text-slate-700'"
                                            x-text="ev.status === 'closed' ? ev.attendance_summary.tidak_hadir : ev.attendance_summary.total"
                                        ></div>
                                        <div class="text-slate-500" x-text="ev.status === 'closed' ? '{{ \App\Enums\AttendanceStatus::labelFor(null) }}' : 'Target Hadir'"></div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!ev.is_parent">
                                <div class="pt-2 border-t border-slate-100 space-y-2">
                                    <template x-if="ev.can_view_details">
                                        <div class="space-y-2">
                                            <div>
                                                <div class="text-[11px] font-semibold text-slate-500 uppercase">Notulensi</div>
                                                <p class="mt-0.5 whitespace-pre-line text-xs text-slate-700" x-text="ev.minutes || 'Belum ada notulensi.'"></p>
                                            </div>
                                            <template x-if="ev.attachments && ev.attachments.length > 0">
                                                <div>
                                                    <div class="text-[11px] font-semibold text-slate-500 uppercase" x-text="'Lampiran (' + ev.attachments.length + ')'"></div>
                                                    <ul class="mt-1 space-y-1">
                                                        <template x-for="att in ev.attachments" :key="att.url">
                                                            <li>
                                                                <a :href="att.url" class="flex items-center justify-between rounded border border-slate-200 px-2 py-1.5 text-xs hover:bg-slate-50">
                                                                    <span class="truncate font-medium text-emerald-700" x-text="att.name"></span>
                                                                    <span class="ml-2 shrink-0 text-[11px] text-slate-500 tabular-nums" x-text="att.size"></span>
                                                                </a>
                                                            </li>
                                                        </template>
                                                    </ul>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="!ev.can_view_details && (ev.has_minutes || ev.attachments_count > 0)">
                                        <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-2.5 text-center space-y-1.5">
                                            <p class="text-[11px] text-slate-600 blur-[2px] select-none">Ringkasan kehadiran, notulensi &amp; lampiran terkunci.</p>
                                            @if ($hasPassword)
                                                <button type="button" @click="showPasswordModal = true" class="text-xs font-semibold text-emerald-700 hover:underline">
                                                    Buka dengan Password
                                                </button>
                                            @endif
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="ev.admin_url">
                                <a :href="ev.admin_url" class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                    Buka Detail di Admin
                                </a>
                            </template>
                        </div>
                    </template>
                </div>
            </aside>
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
                            <button type="button" @click="closeEvent()" aria-label="Tutup" title="Tutup" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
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
                        <button type="button" @click="showPasswordModal = false" aria-label="Tutup" title="Tutup" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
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
