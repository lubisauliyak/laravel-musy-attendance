@extends('layouts.public')

@section('title', 'Kalender Tidak Tersedia - '.$group->name)

@section('content')
<div class="min-h-screen flex items-center justify-center bg-slate-50 px-4 py-12">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600 border border-amber-200">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">lock</span>
        </div>

        <h1 class="text-xl font-bold text-slate-900">
            Preview Kalender Dinonaktifkan
        </h1>

        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
            Preview kalender publik untuk grup <span class="font-semibold text-slate-800">{{ $group->name }}</span> sedang tidak dibuka untuk umum.
            Silakan hubungi admin grup atau masuk ke sistem jika Anda pengelola.
        </p>

        <div class="mt-6 flex items-center justify-center gap-3">
            <a
                href="{{ route('login') }}"
                class="inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2.5 rounded-lg bg-emerald-700 text-white hover:bg-emerald-800 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                <span>Masuk ke Sistem</span>
            </a>
        </div>
    </div>
</div>
@endsection
