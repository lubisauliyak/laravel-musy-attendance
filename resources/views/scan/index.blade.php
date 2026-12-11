<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Pertemuan - Musy</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold">Musy</h1>
            <p class="text-xs text-slate-600">{{ auth()->user()?->name }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="min-h-11 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Keluar
            </button>
        </form>
    </header>

    <main class="max-w-xl mx-auto p-4">
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold">Pilih Pertemuan</h2>
            <p class="mt-1 text-sm text-slate-600">
                Layar presensi siap digunakan setelah fitur pertemuan dan presensi aktif pada tahap berikutnya.
            </p>
        </div>
    </main>
</body>
</html>
