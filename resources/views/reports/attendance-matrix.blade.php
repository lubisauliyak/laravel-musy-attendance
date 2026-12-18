<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Matriks Kehadiran Musyawarah - Musy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@400,0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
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
        @media print {
            @page {
                size: landscape;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased print:bg-white">
    <header class="bg-white border-b border-slate-200 print:border-slate-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <a
                    href="{{ $backUrl }}"
                    aria-label="{{ $backLabel }}"
                    title="{{ $backLabel }}"
                    class="min-h-10 min-w-10 shrink-0 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white p-2 text-slate-700 hover:bg-slate-50 transition-colors print:hidden"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                </a>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900">Matriks Kehadiran Musyawarah</h1>
                    <p class="text-sm text-slate-600 mt-0.5">
                        {{ $selectedGroup?->name ?? 'Semua Daerah' }}
                        @if ($selectedMeetingType)
                            · {{ $selectedMeetingType->name }}
                        @endif
                        · Tahun <span class="tabular-nums">{{ $year }}</span>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                @if ($selectedMeetingTypeId)
                    <a
                        href="{{ route('reports.attendance-matrix', array_merge(request()->query(), ['export' => 'xlsx'])) }}"
                        class="min-h-10 inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">table_view</span>
                        <span>Ekspor Excel</span>
                    </a>
                @endif
                <button
                    type="button"
                    onclick="window.print()"
                    class="min-h-10 inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                    <span>Cetak</span>
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-4">
        {{-- Bar Filter --}}
        <form method="GET" action="{{ route('reports.attendance-matrix') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3 print:hidden">
            @if ($isLocked)
                <input type="hidden" name="locked" value="1">
                <input type="hidden" name="meeting_type_id" value="{{ $selectedMeetingTypeId }}">
                @if ($selectedGroupId)
                    <input type="hidden" name="group_id" value="{{ $selectedGroupId }}">
                @endif
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $isLocked ? 'lg:grid-cols-3' : 'lg:grid-cols-5' }} gap-3">
                @if ($isSuperadmin && ! $isLocked)
                    <div>
                        <label for="group_id" class="block text-xs font-medium text-slate-600 mb-1">Daerah / Grup</label>
                        <select
                            id="group_id"
                            name="group_id"
                            onchange="this.form.submit()"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            @foreach ($daerahGroups as $g)
                                <option value="{{ $g->id }}" @selected((int) $selectedGroupId === (int) $g->id)>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if (! $isLocked)
                    <div>
                        <label for="meeting_type_id" class="block text-xs font-medium text-slate-600 mb-1">Jenis Musyawarah</label>
                        <select
                            id="meeting_type_id"
                            name="meeting_type_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            @forelse ($meetingTypes as $mt)
                                <option value="{{ $mt->id }}" @selected((int) $selectedMeetingTypeId === (int) $mt->id)>{{ $mt->name }}</option>
                            @empty
                                <option value="">Belum ada Jenis Musyawarah</option>
                            @endforelse
                        </select>
                    </div>
                @endif

                <div>
                    <label for="year" class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                    <select
                        id="year"
                        name="year"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    >
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) $year === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="snapshot_group_id" class="block text-xs font-medium text-slate-600 mb-1">Filter Grup Peserta</label>
                    <select
                        id="snapshot_group_id"
                        name="snapshot_group_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    >
                        <option value="">Semua Grup</option>
                        @foreach ($matrix['filters']['groups'] as $fg)
                            <option value="{{ $fg['id'] }}" @selected((int) $snapshotGroupId === (int) $fg['id'])>{{ $fg['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="position_name" class="block text-xs font-medium text-slate-600 mb-1">Filter Dapukan</label>
                    <select
                        id="position_name"
                        name="position_name"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    >
                        <option value="">Semua Dapukan</option>
                        @foreach ($matrix['filters']['positions'] as $pos)
                            <option value="{{ $pos }}" @selected($positionName === $pos)>{{ $pos }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex-1 min-w-56 max-w-md">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nama peserta..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="min-h-10 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
                    >
                        Terapkan Filter
                    </button>
                    <a
                        href="{{ route('reports.attendance-matrix', array_filter(['locked' => $isLocked ? 1 : null, 'group_id' => ($isSuperadmin || $isLocked) ? $selectedGroupId : null, 'meeting_type_id' => $selectedMeetingTypeId, 'year' => $year])) }}"
                        class="min-h-10 inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- Legenda Status Sel --}}
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex items-center justify-center rounded bg-emerald-100 px-1.5 py-0.5 font-semibold text-emerald-800">H</span>
                <span>Hadir (<span class="font-semibold">·U</span> = diwakilkan)</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex items-center justify-center rounded bg-amber-100 px-1.5 py-0.5 font-semibold text-amber-800">I</span>
                <span>Izin</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex items-center justify-center rounded bg-red-100 px-1.5 py-0.5 font-semibold text-red-800">TH</span>
                <span>Tidak Hadir</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex items-center justify-center rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-400">—</span>
                <span>Tidak masuk daftar pertemuan</span>
            </span>
        </div>

        {{-- Tabel Matriks --}}
        @if (empty($matrix['meetings']))
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">
                Belum ada pertemuan berstatus <strong>Closed</strong> untuk Jenis Musyawarah dan tahun yang dipilih.
            </div>
        @elseif (empty($matrix['rows']))
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">
                Tidak ada peserta yang sesuai dengan filter.
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden print:border-slate-300">
                <div class="overflow-x-auto max-h-[75vh] print:max-h-none print:overflow-visible">
                    <table class="min-w-full border-collapse text-xs sm:text-sm">
                        <thead class="bg-slate-100 text-slate-700 sticky top-0 z-20">
                            <tr class="border-b border-slate-200">
                                <th class="sticky left-0 z-30 bg-slate-100 px-3 py-2.5 text-left font-semibold w-10 tabular-nums border-r border-slate-200">No</th>
                                <th class="sticky left-10 z-30 bg-slate-100 px-3 py-2.5 text-left font-semibold min-w-44 border-r border-slate-200">Nama Peserta</th>
                                <th class="px-3 py-2.5 text-left font-semibold min-w-32 border-r border-slate-200">Dapukan</th>
                                @foreach ($matrix['meetings'] as $m)
                                    <th class="px-2.5 py-2.5 text-center font-semibold min-w-20 whitespace-nowrap tabular-nums border-r border-slate-200">
                                        <a
                                            href="{{ \App\Filament\Resources\Meetings\MeetingResource::getUrl('view', ['record' => $m['uid']]) }}"
                                            title="{{ $m['title'] }} ({{ $m['starts_at'] }})"
                                            class="hover:text-emerald-700 hover:underline"
                                        >
                                            {{ $m['label'] }}
                                        </a>
                                    </th>
                                @endforeach
                                <th class="px-2.5 py-2.5 text-center font-semibold text-emerald-800 tabular-nums border-r border-slate-200">H</th>
                                <th class="px-2.5 py-2.5 text-center font-semibold text-amber-800 tabular-nums border-r border-slate-200">I</th>
                                <th class="px-2.5 py-2.5 text-center font-semibold text-red-800 tabular-nums border-r border-slate-200">TH</th>
                                <th class="px-3 py-2.5 text-right font-semibold tabular-nums">% Hadir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($matrix['rows'] as $index => $row)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="sticky left-0 z-10 bg-white px-3 py-2 text-slate-500 tabular-nums border-r border-slate-200">{{ $index + 1 }}</td>
                                    <td class="sticky left-10 z-10 bg-white px-3 py-2 font-medium text-slate-900 border-r border-slate-200">
                                        <div class="truncate max-w-52">{{ $row['name'] }}</div>
                                        <div class="text-[11px] text-slate-500 truncate max-w-52">{{ $row['group_name'] }}</div>
                                    </td>
                                    <td class="px-3 py-2 text-slate-600 border-r border-slate-200">{{ $row['position_name'] }}</td>
                                    @foreach ($matrix['meetings'] as $m)
                                        @php
                                            $cell = $row['cells'][$m['id']];
                                        @endphp
                                        <td
                                            class="px-2 py-2 text-center tabular-nums border-r border-slate-200"
                                            @if ($cell['delegate_label']) title="Utusan: {{ $cell['delegate_label'] }}" @endif
                                        >
                                            @if ($cell['status'] === 'hadir')
                                                <span class="inline-flex items-center rounded bg-emerald-100 px-1.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                    <span>H</span>@if ($cell['is_represented'])<span class="ml-0.5 text-[10px] opacity-80">·U</span>@endif
                                                </span>
                                            @elseif ($cell['status'] === 'izin')
                                                <span class="inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800">I</span>
                                            @elseif ($cell['status'] === 'tidak_hadir')
                                                <span class="inline-flex items-center rounded bg-red-100 px-1.5 py-0.5 text-xs font-semibold text-red-800">TH</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-2.5 py-2 text-center font-semibold text-emerald-700 tabular-nums border-r border-slate-200">{{ $row['hadir'] }}</td>
                                    <td class="px-2.5 py-2 text-center font-semibold text-amber-700 tabular-nums border-r border-slate-200">{{ $row['izin'] }}</td>
                                    <td class="px-2.5 py-2 text-center font-semibold text-red-700 tabular-nums border-r border-slate-200">{{ $row['tidak_hadir'] }}</td>
                                    <td class="px-3 py-2 text-right font-bold text-slate-900 tabular-nums">{{ number_format($row['percentage'], 1) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-semibold text-slate-700">
                            <tr>
                                <td class="sticky left-0 z-10 bg-slate-50 px-3 py-2.5 border-r border-slate-200" colspan="2">Total per Pertemuan</td>
                                <td class="px-3 py-2.5 border-r border-slate-200 text-xs text-slate-500">H / I / TH</td>
                                @foreach ($matrix['meetings'] as $m)
                                    <td class="px-2 py-2.5 text-center tabular-nums border-r border-slate-200">
                                        <div class="text-[11px] leading-tight">
                                            <span class="text-emerald-700">{{ $m['hadir'] }}</span>/<span class="text-amber-700">{{ $m['izin'] }}</span>/<span class="text-red-700">{{ $m['tidak_hadir'] }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500">{{ number_format($m['percentage'], 0) }}%</div>
                                    </td>
                                @endforeach
                                @php
                                    $grandHadir = array_sum(array_column($matrix['rows'], 'hadir'));
                                    $grandIzin = array_sum(array_column($matrix['rows'], 'izin'));
                                    $grandTidakHadir = array_sum(array_column($matrix['rows'], 'tidak_hadir'));
                                    $grandTotal = array_sum(array_column($matrix['rows'], 'total'));
                                    $grandPct = \App\Services\AttendanceReportService::calculatePercentage($grandHadir, $grandTotal);
                                @endphp
                                <td class="px-2.5 py-2.5 text-center font-bold text-emerald-700 tabular-nums border-r border-slate-200">{{ $grandHadir }}</td>
                                <td class="px-2.5 py-2.5 text-center font-bold text-amber-700 tabular-nums border-r border-slate-200">{{ $grandIzin }}</td>
                                <td class="px-2.5 py-2.5 text-center font-bold text-red-700 tabular-nums border-r border-slate-200">{{ $grandTidakHadir }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-slate-900 tabular-nums">{{ number_format($grandPct, 1) }}%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </main>
</body>
</html>
