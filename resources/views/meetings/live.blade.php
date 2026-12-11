<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Hadir Live - {{ $meeting->title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 print:bg-white">
    <main class="max-w-5xl mx-auto p-4 space-y-4 print:p-0">
        {{-- Header --}}
        <header class="rounded-lg border border-slate-200 bg-white p-4 flex flex-wrap items-start justify-between gap-3 print:border-0 print:p-0">
            <div>
                <h1 class="text-[15px] font-bold text-slate-900">{{ $meeting->title }}</h1>
                <p class="text-[13px] text-slate-600">
                    {{ $meeting->group?->name }}
                    @if ($meeting->location)
                        · {{ $meeting->location }}
                    @endif
                    · {{ $meeting->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                </p>
                <span class="mt-1 inline-block rounded border border-slate-300 px-2 py-0.5 text-[10px] font-medium text-slate-700">
                    Status: {{ $meeting->status->label() }}
                </span>
            </div>

            <div class="flex items-center gap-2 print:hidden">
                <button
                    type="button"
                    onclick="window.print()"
                    class="min-h-11 rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                >
                    Cetak
                </button>
                <a
                    href="{{ auth()->user()?->isAdmin() ? url('/admin') : route('scan.index') }}"
                    class="min-h-11 inline-flex items-center rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Kembali
                </a>
            </div>
        </header>

        {{-- Ringkasan H / I / Belum tercatat atau Tidak hadir --}}
        <section class="grid grid-cols-2 sm:grid-cols-4 gap-3 print:grid-cols-4">
            <div class="rounded-lg border border-slate-200 bg-white p-3 print:border-slate-300">
                <p class="text-[10px] text-slate-600">Total Peserta</p>
                <p class="text-[15px] font-bold text-slate-900">{{ $summary['total'] }}</p>
            </div>
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 print:bg-white print:border-slate-300">
                <p class="text-[10px] text-emerald-800 print:text-slate-600">Hadir</p>
                <p class="text-[15px] font-bold text-emerald-900 print:text-slate-900">{{ $summary['present'] }}</p>
            </div>
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 print:bg-white print:border-slate-300">
                <p class="text-[10px] text-amber-800 print:text-slate-600">Izin</p>
                <p class="text-[15px] font-bold text-amber-900 print:text-slate-900">{{ $summary['excused'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3 print:border-slate-300">
                <p class="text-[10px] text-slate-600">{{ $isClosed ? 'Tidak hadir' : 'Belum tercatat' }}</p>
                <p class="text-[15px] font-bold text-slate-900">{{ $summary['unrecorded'] }}</p>
            </div>
        </section>

        {{-- Filter --}}
        <form method="GET" action="{{ route('meetings.live', $meeting) }}" class="rounded-lg border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-4 gap-2 print:hidden">
            <select name="group_id" class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Grup</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected(request('group_id') == $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>

            <select name="position_name" class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Dapukan</option>
                @foreach ($positions as $pos)
                    <option value="{{ $pos }}" @selected(request('position_name') === $pos)>{{ $pos }}</option>
                @endforeach
            </select>

            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama peserta..."
                class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-sm"
            >

            <button
                type="submit"
                class="min-h-11 rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
            >
                Terapkan Filter
            </button>
        </form>

        {{-- Tabel Daftar Hadir --}}
        <section class="rounded-lg border border-slate-200 bg-white overflow-x-auto print:border-slate-300">
            <table class="w-full text-left text-[13px] border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[10px] uppercase text-slate-600 print:bg-white">
                        <th class="px-3 py-2">No</th>
                        <th class="px-3 py-2">Nama</th>
                        <th class="px-3 py-2">Dapukan</th>
                        <th class="px-3 py-2">Grup</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Catatan Utusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($participants as $index => $participant)
                        <tr>
                            <td class="px-3 py-2 text-slate-500">{{ $index + 1 }}</td>
                            <td class="px-3 py-2 font-medium text-slate-900">{{ $participant->name }}</td>
                            <td class="px-3 py-2 text-slate-700">{{ $participant->position_name }}</td>
                            <td class="px-3 py-2 text-slate-700">{{ $participant->group_name }}</td>
                            <td class="px-3 py-2">
                                @if ($participant->status === 'present')
                                    <span class="inline-block rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800 print:bg-transparent print:border print:border-slate-400 print:text-slate-900">
                                        Hadir
                                    </span>
                                @elseif ($participant->status === 'excused')
                                    <span class="inline-block rounded bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800 print:bg-transparent print:border print:border-slate-400 print:text-slate-900">
                                        Izin
                                    </span>
                                @else
                                    <span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 print:bg-transparent print:border print:border-slate-300 print:text-slate-700">
                                        {{ $isClosed ? 'Tidak hadir' : 'Belum tercatat' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-slate-600">{{ $participant->represented_by ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-slate-500">
                                Tidak ada peserta yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
