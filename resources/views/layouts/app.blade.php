<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Absensi Karyawan OS') — {{ config('app.name', 'Absensi OS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    <!-- Top Header & Navigation -->
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <a href="{{ route('attendance.index') }}" class="flex items-center gap-3 min-w-0">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="truncate text-base font-bold tracking-tight text-slate-900">Absensi OS</span>
                            <span class="hidden sm:inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                Multi-Site
                            </span>
                        </div>
                        <p class="truncate text-xs text-slate-500">Sistem Kehadiran Karyawan Outsourcing</p>
                    </div>
                </a>

                <!-- Desktop Navigation -->
                <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-1.5">
                    <a href="{{ route('attendance.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('attendance.index') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Absensi Harian
                    </a>
                    <a href="{{ route('attendance.history') }}"
                       class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('attendance.history') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        Riwayat & Rekap
                    </a>
                    <a href="{{ route('employees.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('employees.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Data Karyawan
                    </a>
                </nav>

                <!-- Server Time Pill -->
                <div class="hidden sm:flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span data-live-clock-compact class="tabular-nums font-semibold">
                        {{ now(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') }} WIB
                    </span>
                </div>
            </div>

            <!-- Mobile Navigation Strip (1-tap access on smartphones) -->
            <nav aria-label="Navigasi Mobile" class="grid grid-cols-3 gap-1.5 pb-2.5 md:hidden">
                <a href="{{ route('attendance.index') }}"
                   class="flex items-center justify-center rounded-lg px-2 py-2 text-xs font-semibold transition {{ request()->routeIs('attendance.index') ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Absensi
                </a>
                <a href="{{ route('attendance.history') }}"
                   class="flex items-center justify-center rounded-lg px-2 py-2 text-xs font-semibold transition {{ request()->routeIs('attendance.history') ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Riwayat & Rekap
                </a>
                <a href="{{ route('employees.index') }}"
                   class="flex items-center justify-center rounded-lg px-2 py-2 text-xs font-semibold transition {{ request()->routeIs('employees.*') ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Karyawan
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="alert" class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 shadow-xs">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm font-medium leading-relaxed">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="shrink-0 rounded-lg p-1 text-emerald-700 hover:bg-emerald-100" aria-label="Tutup pesan">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="text-sm font-bold">Absensi Tidak Dapat Diproses</p>
                        <p class="mt-0.5 text-sm leading-relaxed">{{ session('error') }}</p>
                    </div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="shrink-0 rounded-lg p-1 text-rose-700 hover:bg-rose-100" aria-label="Tutup pesan">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <p class="text-sm font-bold">Periksa kembali input Anda:</p>
                        <ul class="mt-1 list-disc pl-5 text-sm space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} Sistem Absensi Karyawan Outsourcing (OS). Dibangun dengan Laravel.</p>
            <p>Zona Waktu Server: <span class="font-semibold text-slate-700">{{ config('app.timezone', 'Asia/Jakarta') }} (WIB)</span></p>
        </div>
    </footer>

    <script>
        (function () {
            function updateWibClocks() {
                const now = new Date();
                const timeStr = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).format(now).replace(/\./g, ':');

                const dateStr = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    weekday: 'long',
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                }).format(now);

                document.querySelectorAll('[data-live-clock-compact]').forEach(el => {
                    el.textContent = timeStr + ' WIB';
                });

                document.querySelectorAll('[data-live-clock-full]').forEach(el => {
                    el.textContent = timeStr + ' WIB';
                });

                document.querySelectorAll('[data-live-date]').forEach(el => {
                    el.textContent = dateStr;
                });
            }

            updateWibClocks();
            setInterval(updateWibClocks, 1000);
        })();
    </script>
    @stack('scripts')
</body>
</html>
