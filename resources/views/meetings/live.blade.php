@php
    $backUrl = auth()->user()?->isAdmin()
        ? \App\Filament\Resources\Meetings\MeetingResource::getUrl('view', ['record' => $meeting])
        : route('scan.index');
    $hasActiveFilter = request()->filled('group_id') || request()->filled('position_name') || request()->filled('q');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Hadir Live - {{ $meeting->title }}</title>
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
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased print:bg-white">
    <main class="max-w-5xl mx-auto px-4 py-5 flex flex-col gap-5 print:p-0 print:gap-4">
        {{-- 1. Header Pertemuan --}}
        <header class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4 print:border-0 print:shadow-none print:p-0">
            <div class="flex items-start gap-3 min-w-0">
                <a
                    href="{{ $backUrl }}"
                    aria-label="Kembali"
                    title="Kembali"
                    class="inline-flex items-center justify-center min-h-11 min-w-11 shrink-0 rounded-lg border border-slate-300 bg-white p-2 text-slate-700 hover:bg-slate-50 transition-colors print:hidden"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                </a>
                <div class="flex flex-col gap-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $meeting->title }}</h1>
                    <span
                        role="status"
                        class="inline-flex items-center rounded-full px-3 py-0.5 text-xs font-medium print:border print:border-slate-400 print:bg-white print:text-slate-900 {{ $isClosed ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}"
                    >
                        Status: {{ $meeting->status->label() }}
                    </span>
                </div>

                <p class="text-sm text-slate-600 tabular-nums">
                    {{ $meeting->group?->name }}
                    @if ($meeting->location)
                        · {{ $meeting->location }}
                    @endif
                    · {{ $meeting->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                </p>

                <p class="text-xs text-slate-500 print:hidden">
                    Memperbarui otomatis setiap 75 detik
                </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 print:hidden shrink-0">
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 min-h-11 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                    <span>Cetak</span>
                </button>
            </div>
        </header>

        {{-- 2. Ringkasan H / I / Belum tercatat atau Tidak hadir --}}
        <section aria-label="Ringkasan kehadiran" class="grid grid-cols-2 lg:grid-cols-4 gap-4 print:grid-cols-4 print:gap-3">
            <article class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col gap-1 print:border-slate-300 print:p-3">
                <span class="text-xs font-medium text-slate-600">Total Peserta</span>
                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 tabular-nums print:text-2xl">{{ $summary['total'] }}</span>
            </article>

            <article class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5 flex flex-col gap-1 print:bg-white print:border-slate-300 print:p-3">
                <span class="text-xs font-medium text-emerald-800 print:text-slate-600">Hadir</span>
                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-emerald-700 tabular-nums print:text-slate-900 print:text-2xl">{{ $summary['present'] }}</span>
            </article>

            <article class="rounded-xl border border-amber-200 bg-amber-50 p-4 sm:p-5 flex flex-col gap-1 print:bg-white print:border-slate-300 print:p-3">
                <span class="text-xs font-medium text-amber-800 print:text-slate-600">Izin</span>
                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-amber-800 tabular-nums print:text-slate-900 print:text-2xl">{{ $summary['excused'] }}</span>
            </article>

            <article class="rounded-xl border border-slate-200 bg-slate-100 p-4 sm:p-5 flex flex-col gap-1 print:bg-white print:border-slate-300 print:p-3">
                <span class="text-xs font-medium text-slate-700 print:text-slate-600">{{ $isClosed ? 'Tidak hadir' : 'Belum tercatat' }}</span>
                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-800 tabular-nums print:text-slate-900 print:text-2xl">{{ $summary['unrecorded'] }}</span>
            </article>
        </section>

        {{-- 3. Bar Filter --}}
        <form
            method="GET"
            action="{{ route('meetings.live', $meeting) }}"
            class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center print:hidden"
        >
            <div class="lg:col-span-3">
                <select
                    name="group_id"
                    aria-label="Filter grup"
                    class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                >
                    <option value="">Semua Grup</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}" @selected(request('group_id') == $g->id)>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <select
                    name="position_name"
                    aria-label="Filter dapukan"
                    class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                >
                    <option value="">Semua Dapukan</option>
                    @foreach ($positions as $pos)
                        <option value="{{ $pos }}" @selected(request('position_name') === $pos)>{{ $pos }}</option>
                    @endforeach
                </select>
            </div>

            <div class="{{ $hasActiveFilter ? 'lg:col-span-3' : 'lg:col-span-4' }}">
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    aria-label="Cari nama peserta"
                    placeholder="Cari nama peserta..."
                    class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-500 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                >
            </div>

            <div class="{{ $hasActiveFilter ? 'lg:col-span-3 flex items-center gap-2' : 'lg:col-span-2' }}">
                <button
                    type="submit"
                    class="min-h-11 w-full inline-flex items-center justify-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors"
                >
                    Terapkan Filter
                </button>

                @if ($hasActiveFilter)
                    <a
                        href="{{ route('meetings.live', $meeting) }}"
                        class="min-h-11 shrink-0 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- 4. Tabel Daftar Hadir --}}
        <section aria-label="Tabel daftar hadir peserta" class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden print:border-slate-300 print:shadow-none">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100 text-xs font-semibold text-slate-600 print:bg-white">
                            <th scope="col" class="px-4 py-3 w-14">No</th>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Dapukan</th>
                            <th scope="col" class="px-4 py-3">Grup</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Catatan Utusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($participants as $index => $participant)
                            <tr class="hover:bg-slate-50/70 print:hover:bg-white">
                                <td class="px-4 py-3.5 text-slate-500 tabular-nums">{{ $index + 1 }}</td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $participant->name }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $participant->position_name }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $participant->group_name }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($participant->status === 'present')
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800 print:bg-transparent print:border print:border-slate-400 print:text-slate-900">
                                            Hadir
                                        </span>
                                    @elseif ($participant->status === 'excused')
                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 print:bg-transparent print:border print:border-slate-400 print:text-slate-900">
                                            Izin
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-700 print:bg-transparent print:border-slate-300 print:text-slate-700">
                                            {{ $isClosed ? 'Tidak hadir' : 'Belum tercatat' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $participant->delegate_name !== null ? "{$participant->delegate_name} ({$participant->delegate_position_name})" : ($participant->represented_by ?? '-') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Tidak ada peserta yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        setInterval(() => {
            if (document.visibilityState === 'visible' && navigator.onLine) {
                window.location.reload();
            }
        }, 75000);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && navigator.onLine) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
