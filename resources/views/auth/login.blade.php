<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Musy</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4">
    <main class="w-full max-w-sm bg-white rounded-lg border border-slate-200 p-6 shadow-xs">
        <h1 class="text-[15px] font-semibold text-slate-900">Masuk ke Musy</h1>
        <p class="mt-1 text-[13px] text-slate-600">Presensi dan notulensi musyawarah</p>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-200 bg-red-50 p-3 text-[13px] text-red-700" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-[13px] font-medium text-slate-700">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2.5 text-[15px] focus:border-slate-900 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-[13px] font-medium text-slate-700">Kata sandi</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2.5 text-[15px] focus:border-slate-900 focus:outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-[13px] text-slate-700">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300">
                <span>Ingat saya</span>
            </label>

            <button
                type="submit"
                class="w-full min-h-11 rounded-md bg-slate-900 px-4 py-2.5 text-[15px] font-medium text-white hover:bg-slate-800 focus:outline-none"
            >
                Masuk
            </button>
        </form>

        @if (config('app.demo_mode'))
            <div class="mt-4 border-t border-slate-200 pt-4 space-y-2">
                <p class="text-[12px] font-medium text-slate-500 text-center">Mode Demo</p>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        onclick="document.getElementById('email').value='admin@daerah-contoh.test';document.getElementById('password').value='GantiPasswordIni!';"
                        class="min-h-10 rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-100"
                    >
                        Akun Admin
                    </button>
                    <button
                        type="button"
                        onclick="document.getElementById('email').value='scanner@daerah-contoh.test';document.getElementById('password').value='GantiPasswordIni!';"
                        class="min-h-10 rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-100"
                    >
                        Akun Scanner
                    </button>
                </div>
            </div>
        @endif
    </main>
</body>
</html>
