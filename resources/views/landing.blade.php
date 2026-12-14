@extends('layouts.public')

@section('title', 'Musy — Sistem Presensi & Notulensi Musyawarah')

@section('content')
<div class="min-h-screen flex flex-col">
    {{-- Navbar --}}
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                <span class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_2</span>
                </span>
                <span class="text-xl font-bold tracking-tight text-slate-900">Musy</span>
            </a>

            <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-8">
                <a href="#fitur" class="text-sm font-semibold text-slate-600 hover:text-emerald-700 transition-colors">
                    Fitur
                </a>
                <a href="#alur" class="text-sm font-semibold text-slate-600 hover:text-emerald-700 transition-colors">
                    Alur Kerja
                </a>
                <a href="#cakupan" class="text-sm font-semibold text-slate-600 hover:text-emerald-700 transition-colors">
                    Tentang
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-11 px-4 sm:px-5 py-2 rounded-lg bg-emerald-700 text-white hover:bg-emerald-800 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                    Masuk
                </a>

                <button
                    id="mobile-menu-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="mobile-nav-panel"
                    aria-label="Buka menu navigasi"
                    class="md:hidden inline-flex items-center justify-center w-11 h-11 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                >
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
                </button>
            </div>
        </div>

        <nav id="mobile-nav-panel" aria-label="Navigasi mobile" hidden class="md:hidden bg-white border-t border-slate-200 px-4 py-3 flex flex-col gap-1">
            <a href="#fitur" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-emerald-700">
                Fitur
            </a>
            <a href="#alur" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-emerald-700">
                Alur Kerja
            </a>
            <a href="#cakupan" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-emerald-700">
                Tentang
            </a>
        </nav>
    </header>

    <main class="flex-1">
        {{-- Hero Section --}}
        <section class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 flex flex-col items-start gap-5">
                    <span role="status" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">verified</span>
                        <span>Presensi &amp; Notulensi Musyawarah</span>
                    </span>

                    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 leading-tight text-balance">
                        Catat kehadiran dan notulensi musyawarah tanpa antre dan salah data.
                    </h1>

                    <p class="text-base text-slate-600 leading-relaxed max-w-prose text-pretty">
                        Dirancang untuk musyawarah berskala puluhan hingga ratusan peserta di tingkat daerah, desa, dan kelompok. Scan QR cepat, tetap aman saat sinyal putus, dan rekap langsung siap cetak.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1 w-full sm:w-auto">
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2.5 rounded-lg bg-emerald-700 text-white hover:bg-emerald-800 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 w-full sm:w-auto">
                            Masuk ke Sistem
                        </a>

                        <a href="#alur" class="inline-flex items-center justify-center min-h-11 px-5 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 w-full sm:w-auto">
                            Lihat Alur Kerja
                        </a>
                    </div>
                </div>

                {{-- Preview Mockup UI Nyata --}}
                <div class="lg:col-span-6 flex flex-col gap-4">
                    <article class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-sm flex flex-col gap-5" aria-label="Pratinjau Daftar Hadir Live Musy">
                        <header class="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
                            <div class="flex flex-col gap-0.5">
                                <span class="text-xs font-medium text-slate-500">Daftar Hadir Live</span>
                                <h2 class="text-base font-semibold text-slate-900">Musyawarah Daerah Rutin</h2>
                                <p class="text-xs font-medium text-slate-600 tabular-nums">Daerah Selatan 1 · Aula Masjid Agung · 19:30 WIB</p>
                            </div>
                            <span role="status" class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-medium">
                                Published
                            </span>
                        </header>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 flex flex-col gap-1">
                                <span class="text-xs font-medium text-slate-500">Total</span>
                                <span class="text-2xl font-bold text-slate-900 tabular-nums">120</span>
                            </div>

                            <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3 flex flex-col gap-1">
                                <span class="text-xs font-medium text-emerald-800">Hadir</span>
                                <span class="text-2xl font-bold text-emerald-700 tabular-nums">98</span>
                            </div>

                            <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 flex flex-col gap-1">
                                <span class="text-xs font-medium text-amber-800">Izin</span>
                                <span class="text-2xl font-bold text-amber-800 tabular-nums">12</span>
                            </div>

                            <div class="bg-slate-100 border border-slate-200 rounded-lg p-3 flex flex-col gap-1">
                                <span class="text-xs font-medium text-slate-700">Belum tercatat</span>
                                <span class="text-2xl font-bold text-slate-700 tabular-nums">10</span>
                            </div>
                        </div>

                        <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-4 flex items-start gap-3">
                            <span class="w-9 h-9 rounded-lg bg-white border border-emerald-200 flex items-center justify-center text-emerald-700 shrink-0">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
                            </span>
                            <div class="flex-1 min-w-0 flex flex-col gap-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-semibold text-emerald-900">Scan QR Berhasil</span>
                                    <span class="text-xs font-medium text-emerald-800 tabular-nums">19:24 WIB</span>
                                </div>
                                <p class="text-sm text-slate-900">
                                    <span class="font-semibold">H. Abdullah</span> — Pengurus Daerah · Daerah Selatan 1
                                </p>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        {{-- Fitur Utama --}}
        <section id="fitur" class="py-14 sm:py-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col gap-8">
                <div class="flex flex-col gap-2 max-w-2xl">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Fitur Utama</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Dirancang agar pencatatan kehadiran dan pengelolaan arsip rapat berjalan tertib di lapangan.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                    <article class="h-full bg-white border border-slate-200 rounded-xl p-6 flex flex-col gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_scanner</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Scan QR &amp; Pencarian Manual</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Catat kehadiran lewat kamera HP atau cari nama peserta berdasarkan grup dan dapukan. Mendukung catatan utusan jika peserta berhalangan dan diwakilkan.
                        </p>
                    </article>

                    <article class="h-full bg-white border border-slate-200 rounded-xl p-6 flex flex-col gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cloud_off</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Tetap Jalan Saat Sinyal Putus</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Petugas bisa mengunduh daftar peserta sebelum acara dimulai. Data scan tetap tersimpan aman di perangkat dan otomatis disinkronkan saat koneksi kembali stabil.
                        </p>
                    </article>

                    <article class="h-full bg-white border border-slate-200 rounded-xl p-6 flex flex-col gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">fact_check</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Daftar Hadir Live &amp; Siap Cetak</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Pantau jumlah Hadir, Izin, dan Belum Tercatat secara langsung selama musyawarah berlangsung, lengkap dengan filter grup, dapukan, dan mode cetak bersih.
                        </p>
                    </article>

                    <article class="h-full bg-white border border-slate-200 rounded-xl p-6 flex flex-col gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">calendar_month</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Kalender Grup &amp; Arsip Notulensi</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Setiap grup memiliki tautan kalender bulanan tersendiri. Jadwal dapat dibuka umum, sementara notulensi dan file lampiran dapat dikunci dengan password grup.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        {{-- Alur Kerja --}}
        <section id="alur" class="py-14 sm:py-16 bg-white border-y border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col gap-8">
                <div class="flex flex-col gap-2 max-w-2xl">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Alur dari persiapan sampai rekap</h2>
                </div>

                <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch">
                    <li class="h-full bg-slate-50 border border-slate-200 rounded-xl p-5 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold tabular-nums shrink-0">1</span>
                            <span class="text-xs font-medium text-slate-500">Persiapan</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Buat Pertemuan &amp; Tentukan Peserta</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Admin mengatur jadwal, grup peserta, dan menerbitkan pertemuan agar siap dipindai.
                        </p>
                    </li>

                    <li class="h-full bg-slate-50 border border-slate-200 rounded-xl p-5 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold tabular-nums shrink-0">2</span>
                            <span class="text-xs font-medium text-slate-500">Registrasi</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Scan QR di Pintu Masuk</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Petugas membuka layar scanner dari HP/tablet, memindai kartu QR peserta, atau mencatat izin dan utusan.
                        </p>
                    </li>

                    <li class="h-full bg-slate-50 border border-slate-200 rounded-xl p-5 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold tabular-nums shrink-0">3</span>
                            <span class="text-xs font-medium text-slate-500">Pemantauan</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900 text-balance">Pantau Kehadiran Secara Live</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Pimpinan rapat dan panitia memantau persentase kehadiran serta komposisi dapukan langsung dari layar monitor.
                        </p>
                    </li>

                    <li class="h-full bg-slate-50 border border-slate-200 rounded-xl p-5 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold tabular-nums shrink-0">4</span>
                            <span class="text-xs font-medium text-slate-500">Arsip</span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">Tutup Rapat &amp; Bagikan Notulensi</h3>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Setelah selesai, status peserta yang belum hadir otomatis tercatat, notulensi diisi, dan arsipnya tampil di kalender grup.
                        </p>
                    </li>
                </ol>
            </div>
        </section>

        {{-- Cakupan & CTA Penutup --}}
        <section id="cakupan" class="py-14 sm:py-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <article class="bg-white border border-slate-200 rounded-xl p-6 sm:p-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="flex flex-col gap-2 max-w-2xl">
                        <h2 class="text-2xl font-bold tracking-tight text-slate-900 text-balance">
                            Terstruktur untuk tingkat daerah, desa, hingga kelompok.
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed text-pretty">
                            Hak akses setiap pengurus dan petugas presensi dibatasi sesuai lingkup grupnya masing-masing agar data tetap tertib.
                        </p>
                    </div>
                    <footer class="shrink-0">
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2.5 rounded-lg bg-emerald-700 text-white hover:bg-emerald-800 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 w-full sm:w-auto">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                            <span>Masuk Sebagai Admin / Petugas</span>
                        </a>
                    </footer>
                </article>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="bg-white border-t border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <p class="text-sm text-slate-600">
                Musy — Sistem Presensi &amp; Notulensi Musyawarah
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <span class="text-sm text-slate-500">
                    Akses internal pengurus dan petugas presensi.
                </span>
                <a href="{{ route('login') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition-colors">
                    Masuk
                </a>
            </div>
        </div>
    </footer>
</div>

<script>
    (function () {
        var toggle = document.getElementById('mobile-menu-toggle');
        var panel = document.getElementById('mobile-nav-panel');
        if (!toggle || !panel) return;
        toggle.addEventListener('click', function () {
            var isHidden = panel.hasAttribute('hidden');
            if (isHidden) {
                panel.removeAttribute('hidden');
                toggle.setAttribute('aria-expanded', 'true');
            } else {
                panel.setAttribute('hidden', '');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
        var links = panel.querySelectorAll('a');
        for (var i = 0; i < links.length; i++) {
            links[i].addEventListener('click', function () {
                panel.setAttribute('hidden', '');
                toggle.setAttribute('aria-expanded', 'false');
            });
        }
    })();
</script>
@endsection
