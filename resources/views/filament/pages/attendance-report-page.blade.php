<x-filament-panels::page>
    @php
        $report = $this->reportData;
        $summary = $report['summary'];
        $trends = $report['trends'];
        $participants = $report['participants'];
    @endphp

    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tahun</label>
            <select wire:model.live="year" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                @foreach ($this->yearOptions as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Grup</label>
            <select wire:model.live="groupId" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Grup</option>
                @foreach ($this->groupOptions as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Jenis Musyawarah</label>
            <select wire:model.live="meetingTypeId" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Jenis</option>
                @foreach ($this->meetingTypeOptions as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tingkat</label>
            <select wire:model.live="level" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Tingkat</option>
                @foreach ($this->levelOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
        <x-filament::section>
            <div class="text-xs text-gray-500 dark:text-gray-400">Pertemuan Closed</div>
            <div class="mt-1 text-2xl font-bold">{{ $summary['total_meetings'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-500 dark:text-gray-400">Hadir</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['hadir'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-500 dark:text-gray-400">Izin</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['izin'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-500 dark:text-gray-400">Tidak Hadir</div>
            <div class="mt-1 text-2xl font-bold text-rose-600">{{ $summary['tidak_hadir'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-500 dark:text-gray-400">% Kehadiran</div>
            <div class="mt-1 text-2xl font-bold text-primary-600">{{ $summary['percentage'] }}%</div>
        </x-filament::section>
    </div>

    <x-filament::section heading="Tren Antar Pertemuan">
        @if ($trends === [])
            <p class="text-sm text-gray-500">Belum ada pertemuan berstatus Closed pada filter ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="py-2 pr-4 font-semibold">Tanggal</th>
                            <th class="py-2 pr-4 font-semibold">Judul Pertemuan</th>
                            <th class="py-2 pr-4 text-right font-semibold">Target</th>
                            <th class="py-2 pr-4 text-right font-semibold">Hadir</th>
                            <th class="py-2 pr-4 text-right font-semibold">Izin</th>
                            <th class="py-2 pr-4 text-right font-semibold">Tidak Hadir</th>
                            <th class="py-2 text-right font-semibold">% Hadir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($trends as $trend)
                            <tr>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $trend['starts_at'] }}</td>
                                <td class="py-2 pr-4 font-medium">{{ $trend['title'] }}</td>
                                <td class="py-2 pr-4 text-right">{{ $trend['total'] }}</td>
                                <td class="py-2 pr-4 text-right text-emerald-600">{{ $trend['hadir'] }}</td>
                                <td class="py-2 pr-4 text-right text-amber-600">{{ $trend['izin'] }}</td>
                                <td class="py-2 pr-4 text-right text-rose-600">{{ $trend['tidak_hadir'] }}</td>
                                <td class="py-2 text-right font-semibold">{{ $trend['percentage'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Rekap Per Peserta">
        @if ($participants === [])
            <p class="text-sm text-gray-500">Belum ada data kehadiran peserta pada filter ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="py-2 pr-4 font-semibold">Kode</th>
                            <th class="py-2 pr-4 font-semibold">Nama</th>
                            <th class="py-2 pr-4 font-semibold">Dapukan</th>
                            <th class="py-2 pr-4 font-semibold">Grup</th>
                            <th class="py-2 pr-4 text-right font-semibold">Total</th>
                            <th class="py-2 pr-4 text-right font-semibold">Hadir</th>
                            <th class="py-2 pr-4 text-right font-semibold">Izin</th>
                            <th class="py-2 pr-4 text-right font-semibold">TH</th>
                            <th class="py-2 text-right font-semibold">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($participants as $row)
                            <tr>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $row['member_code'] }}</td>
                                <td class="py-2 pr-4 font-medium">{{ $row['name'] }}</td>
                                <td class="py-2 pr-4">{{ $row['position_name'] }}</td>
                                <td class="py-2 pr-4">{{ $row['group_name'] }}</td>
                                <td class="py-2 pr-4 text-right">{{ $row['total'] }}</td>
                                <td class="py-2 pr-4 text-right text-emerald-600">{{ $row['hadir'] }}</td>
                                <td class="py-2 pr-4 text-right text-amber-600">{{ $row['izin'] }}</td>
                                <td class="py-2 pr-4 text-right text-rose-600">{{ $row['tidak_hadir'] }}</td>
                                <td class="py-2 text-right font-semibold">{{ $row['percentage'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
