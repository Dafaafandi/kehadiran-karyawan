@extends('layouts.app')

@section('title', 'Riwayat & Rekap Absensi')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Riwayat &amp; Rekap Absensi</h1>
        <p class="mt-1 text-sm text-slate-500">Pantau catatan kehadiran karyawan outsourcing dan saring berdasarkan tanggal atau site penempatan.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('attendance.export', request()->query()) }}"
           class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl border border-emerald-600 bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Export CSV
        </a>
        <a href="{{ route('attendance.index') }}"
           class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Kembali ke Absensi
        </a>
    </div>
</div>

<!-- Filter Form Card -->
<section aria-label="Filter Riwayat Absensi" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
    <form action="{{ route('attendance.history') }}" method="GET" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="date_from" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Dari Tanggal</label>
                <input type="date"
                       name="date_from"
                       id="date_from"
                       value="{{ $filters['date_from'] }}"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div>
                <label for="date_to" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Sampai Tanggal</label>
                <input type="date"
                       name="date_to"
                       id="date_to"
                       value="{{ $filters['date_to'] }}"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div>
                <label for="site_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Site Penempatan</label>
                <select name="site_id"
                        id="site_id"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Site</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) $filters['site_id'] === (string) $site->id)>
                            {{ $site->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                <select name="status"
                        id="status"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>Semua Status</option>
                    <option value="complete" @selected(($filters['status'] ?? '') === 'complete')>Hadir Lengkap</option>
                    <option value="incomplete" @selected(($filters['status'] ?? '') === 'incomplete')>Belum Pulang</option>
                </select>
            </div>

            <div>
                <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Cari Karyawan</label>
                <input type="text"
                       name="search"
                       id="search"
                       value="{{ $filters['search'] }}"
                       placeholder="Nama / ID Karyawan"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
            <!-- Quick Date Presets -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-semibold text-slate-500">Cepat:</span>
                <a href="{{ route('attendance.history', array_filter(['date_from' => $todayDate, 'date_to' => $todayDate, 'site_id' => $filters['site_id'], 'status' => $filters['status'] !== 'all' ? $filters['status'] : null])) }}"
                   class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 font-medium text-slate-700 hover:bg-slate-100">
                    Hari Ini
                </a>
                <a href="{{ route('attendance.history', array_filter(['date_from' => $sevenDaysAgoDate, 'date_to' => $todayDate, 'site_id' => $filters['site_id'], 'status' => $filters['status'] !== 'all' ? $filters['status'] : null])) }}"
                   class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 font-medium text-slate-700 hover:bg-slate-100">
                    7 Hari Terakhir
                </a>
                <a href="{{ route('attendance.history', array_filter(['date_from' => $monthStartDate, 'date_to' => $todayDate, 'site_id' => $filters['site_id'], 'status' => $filters['status'] !== 'all' ? $filters['status'] : null])) }}"
                   class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 font-medium text-slate-700 hover:bg-slate-100">
                    Bulan Ini
                </a>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('attendance.history') }}"
                   class="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
                <button type="submit"
                        class="inline-flex min-h-[40px] items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 cursor-pointer">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Terapkan Filter
                </button>
            </div>
        </div>
    </form>
</section>

<!-- Recap Summary Metrics -->
<section aria-label="Ringkasan Rekap Absensi" class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Total Catatan Absensi</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $recap['total_records'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Sesuai filter aktif</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Hadir Lengkap</p>
        <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $recap['complete_count'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Masuk &amp; pulang tercatat</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Belum Absen Pulang</p>
        <p class="mt-1 text-2xl font-bold text-amber-600">{{ $recap['incomplete_count'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Baru tercatat masuk</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Total Akumulasi Jam Kerja</p>
        <p class="mt-1 text-2xl font-bold text-indigo-600">{{ $recap['total_duration_label'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Dari catatan lengkap</p>
    </div>
</section>

<!-- Rekap per Site Strip -->
@if ($recap['per_site']->isNotEmpty())
    <section aria-label="Rekap Per Site" class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($recap['per_site'] as $siteRecap)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="inline-flex rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-[11px] font-bold text-indigo-700">
                            {{ $siteRecap['site_code'] }}
                        </span>
                        <h3 class="mt-1 text-sm font-bold text-slate-900">{{ $siteRecap['site_name'] }}</h3>
                    </div>
                    <span class="text-xs font-semibold text-slate-500">{{ $siteRecap['unique_employees'] }} karyawan</span>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-center text-xs">
                    <div>
                        <p class="text-slate-500">Total</p>
                        <p class="font-bold text-slate-900">{{ $siteRecap['total_records'] }}</p>
                    </div>
                    <div>
                        <p class="text-slate-500">Lengkap</p>
                        <p class="font-bold text-emerald-600">{{ $siteRecap['complete_records'] }}</p>
                    </div>
                    <div>
                        <p class="text-slate-500">Belum Pulang</p>
                        <p class="font-bold text-amber-600">{{ $siteRecap['incomplete_records'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </section>
@endif

<!-- Detailed History Table / Cards -->
<section class="mb-6 rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <div class="border-b border-slate-200 px-5 py-4 sm:px-6 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">Riwayat Absensi Harian</h2>
            <p class="text-xs text-slate-500">Menampilkan nama karyawan, site penempatan, tanggal, jam masuk, dan jam pulang.</p>
        </div>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
            {{ $attendances->total() }} data ditemukan
        </span>
    </div>

    @if ($attendances->isEmpty())
        <div class="p-10 text-center">
            <p class="text-sm font-semibold text-slate-700">Tidak ada data absensi untuk filter yang dipilih.</p>
            <p class="mt-1 text-xs text-slate-500">Coba ubah rentang tanggal atau pilih "Semua Site".</p>
        </div>
    @else
        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-4 py-3.5">Nama Karyawan</th>
                        <th class="px-4 py-3.5">Site Penempatan</th>
                        <th class="px-4 py-3.5">Jam Masuk</th>
                        <th class="px-4 py-3.5">Jam Pulang</th>
                        <th class="px-4 py-3.5">Durasi</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($attendances as $item)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $item->formatted_date }}</div>
                                <div class="text-xs text-slate-500">{{ $item->day_name }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $item->employee?->full_name ?? '-' }}</div>
                                <div class="text-xs text-slate-500">
                                    <span class="font-mono font-semibold text-slate-700">{{ $item->employee?->employee_code ?? '-' }}</span>
                                    @if ($item->notes)
                                        · <span class="italic text-slate-500">{{ $item->notes }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ $item->site?->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 tabular-nums font-semibold text-emerald-700">
                                {{ $item->check_in_at?->format('H:i:s') ?? '—' }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums font-semibold text-indigo-700">
                                {{ $item->check_out_at?->format('H:i:s') ?? '—' }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums text-xs font-semibold text-slate-700">
                                {{ $item->duration_label }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($item->check_in_at && $item->check_out_at)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Hadir Lengkap
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        Belum Pulang
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List -->
        <div class="divide-y divide-slate-100 md:hidden">
            @foreach ($attendances as $item)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-slate-500">{{ $item->day_name }}, {{ $item->formatted_date }}</p>
                            <p class="text-sm font-bold text-slate-900">{{ $item->employee?->full_name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">
                                <span class="font-mono font-semibold text-indigo-700">{{ $item->employee?->employee_code ?? '-' }}</span>
                                · {{ $item->site?->name ?? '-' }}
                            </p>
                        </div>
                        @if ($item->check_in_at && $item->check_out_at)
                            <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                Lengkap
                            </span>
                        @else
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                                Belum Pulang
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-2 rounded-xl bg-slate-50 px-3 py-2 text-xs tabular-nums">
                        <div>
                            <span class="block text-[11px] text-slate-500">Jam Masuk</span>
                            <span class="font-bold text-emerald-700">{{ $item->check_in_at?->format('H:i:s') ?? '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-500">Jam Pulang</span>
                            <span class="font-bold text-indigo-700">{{ $item->check_out_at?->format('H:i:s') ?? '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-500">Durasi</span>
                            <span class="font-bold text-slate-800">{{ $item->duration_label }}</span>
                        </div>
                    </div>

                    @if ($item->notes)
                        <p class="text-xs italic text-slate-500">Catatan: {{ $item->notes }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($attendances->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $attendances->links() }}
            </div>
        @endif
    @endif
</section>

<!-- Rekap Per Karyawan -->
@if ($recap['per_employee']->isNotEmpty())
    <section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900">Rekapitulasi Per Karyawan</h2>
            <p class="text-xs text-slate-500">Ringkasan jumlah kehadiran dan total jam kerja per karyawan berdasarkan filter aktif.</p>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">ID Karyawan</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Site</th>
                        <th class="px-4 py-3 text-center">Total Hadir</th>
                        <th class="px-4 py-3 text-center">Lengkap</th>
                        <th class="px-4 py-3 text-center">Belum Pulang</th>
                        <th class="px-5 py-3 text-right">Akumulasi Jam</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($recap['per_employee'] as $empRecap)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono text-xs font-bold text-indigo-700">{{ $empRecap['employee_code'] }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $empRecap['full_name'] }}</div>
                                <div class="text-xs text-slate-500">{{ $empRecap['position'] }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $empRecap['site_name'] }}</td>
                            <td class="px-4 py-3 text-center font-bold text-slate-900">{{ $empRecap['total_days'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-emerald-600">{{ $empRecap['complete_days'] }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-amber-600">{{ $empRecap['incomplete_days'] }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-slate-800">{{ $empRecap['total_duration_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-slate-100 md:hidden">
            @foreach ($recap['per_employee'] as $empRecap)
                <div class="p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-bold text-indigo-700">{{ $empRecap['employee_code'] }}</span>
                            <p class="text-sm font-bold text-slate-900">{{ $empRecap['full_name'] }}</p>
                            <p class="text-xs text-slate-500">{{ $empRecap['site_name'] }}</p>
                        </div>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-800 tabular-nums">
                            {{ $empRecap['total_duration_label'] }}
                        </span>
                    </div>
                    <div class="flex gap-4 text-xs">
                        <span>Hadir: <strong class="text-slate-900">{{ $empRecap['total_days'] }}</strong></span>
                        <span>Lengkap: <strong class="text-emerald-600">{{ $empRecap['complete_days'] }}</strong></span>
                        <span>Belum Pulang: <strong class="text-amber-600">{{ $empRecap['incomplete_days'] }}</strong></span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
