@php
    $currentYear = (int) now('Asia/Jakarta')->year;
    $closedCount = $meetingType->meetings()
        ->where('status', \App\Enums\MeetingStatus::Closed)
        ->whereYear('starts_at', $currentYear)
        ->count();
    $matrixUrl = route('reports.attendance-matrix', [
        'meeting_type_id' => $meetingType->getKey(),
        'year' => $currentYear,
        'locked' => 1,
    ]);
@endphp

<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
            Matriks Kehadiran Tahunan ({{ $currentYear }})
        </h3>
        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">
            Terdapat <span class="font-semibold">{{ $closedCount }}</span> musyawarah berstatus Closed pada tahun {{ $currentYear }} untuk {{ $meetingType->name }}.
        </p>
    </div>
    <a
        href="{{ $matrixUrl }}"
        class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition-colors shrink-0"
    >
        Buka Matriks Kehadiran
    </a>
</div>
