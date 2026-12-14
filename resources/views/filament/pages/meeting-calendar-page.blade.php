<x-filament-panels::page>
    <x-filament::section heading="Pilih Grup untuk Membuka Kalender">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            @foreach ($this->groups as $group)
                <a
                    href="{{ route('calendar.show', ['group' => $group]) }}"
                    target="_blank"
                    class="flex items-center justify-between rounded-lg border border-gray-200 p-4 hover:border-primary-500 dark:border-gray-700"
                >
                    <div>
                        <div class="font-semibold">{{ $group->name }}</div>
                        <div class="text-xs text-gray-500">{{ $group->level->getLabel() }}</div>
                    </div>
                    <span class="text-xs font-medium text-primary-600">Buka &rarr;</span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>
