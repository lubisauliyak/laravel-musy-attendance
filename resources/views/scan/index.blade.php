<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Pertemuan - Musy</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
        <div>
            <h1 class="text-[15px] font-semibold">Musy</h1>
            <p class="text-[10px] text-slate-600">{{ auth()->user()?->name }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50"
            >
                Keluar
            </button>
        </form>
    </header>

    <main class="max-w-xl mx-auto p-4 space-y-3">
        <h2 class="text-[15px] font-semibold">Pilih Pertemuan</h2>

        @forelse ($meetings as $meeting)
            <div class="rounded-lg border border-slate-200 bg-white p-4 flex items-center justify-between gap-3">
                <div>
                    <p class="text-[15px] font-medium text-slate-900">{{ $meeting->title }}</p>
                    <p class="text-[13px] text-slate-600">
                        {{ $meeting->group?->name }} · {{ $meeting->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB · {{ $meeting->meeting_participants_count }} peserta
                    </p>
                </div>

                <a
                    href="{{ route('scan.show', $meeting) }}"
                    class="min-h-11 inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-[13px] font-medium text-white hover:bg-slate-800"
                >
                    Presensi
                </a>
            </div>
        @empty
            <div class="rounded-lg border border-slate-200 bg-white p-5 text-[13px] text-slate-600">
                Belum ada pertemuan yang sedang dipublikasikan.
            </div>
        @endforelse
    </main>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
    </script>
</body>
</html>
