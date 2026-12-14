<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Pertemuan - Musy</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#047857">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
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
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased flex flex-col">
    {{-- Header --}}
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-2xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700 shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_scanner</span>
                </span>
                <div class="min-w-0 flex flex-col">
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">Musy</h1>
                    <p class="text-xs font-medium text-slate-600 truncate">{{ auth()->user()?->name }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-1.5 min-h-11 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </header>

    {{-- Daftar Pertemuan --}}
    <main class="flex-1 w-full max-w-2xl mx-auto px-4 py-5 flex flex-col gap-4">
        <h2 class="text-lg font-bold text-slate-900">Pilih Pertemuan</h2>

        <section aria-label="Daftar pertemuan aktif" class="flex flex-col gap-3">
            @forelse ($meetings as $meeting)
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5">
                    <div class="flex flex-col gap-1 min-w-0">
                        <h3 class="text-base font-semibold text-slate-900 text-balance">{{ $meeting->title }}</h3>
                        <p class="text-sm text-slate-600 tabular-nums">
                            {{ $meeting->group?->name }} · {{ $meeting->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB · {{ $meeting->meeting_participants_count }} peserta
                        </p>
                    </div>

                    <a
                        href="{{ route('scan.show', $meeting) }}"
                        class="w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-2 min-h-11 rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_scanner</span>
                        <span>Presensi</span>
                    </a>
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-600">
                    Belum ada pertemuan yang sedang dipublikasikan.
                </div>
            @endforelse
        </section>
    </main>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
    </script>
</body>
</html>
