@extends('layouts.app')

@section('title', 'Absensi Harian Karyawan OS')

@section('content')
@php
    $activeEmployeeId = old('employee_id') ?? session('selected_employee_id');
@endphp

<!-- Top Summary Strip -->
<section aria-label="Ringkasan Kehadiran Hari Ini" class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Total Karyawan Aktif</p>
        <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $stats['total_employees'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Tersebar di {{ $stats['total_sites'] }} site aktif</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Sudah Absen Masuk</p>
        <p class="mt-1 text-2xl font-bold tracking-tight text-emerald-600">{{ $stats['checked_in'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Belum masuk: {{ $stats['not_checked_in'] }} orang</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Sedang Bertugas</p>
        <p class="mt-1 text-2xl font-bold tracking-tight text-indigo-600">{{ $stats['on_duty'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Sudah masuk, belum pulang</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Sudah Absen Pulang</p>
        <p class="mt-1 text-2xl font-bold tracking-tight text-slate-700">{{ $stats['checked_out'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Shift hari ini selesai</p>
    </div>
</section>

<!-- Main Two-Column Grid -->
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
    <!-- Left Column: Attendance Form -->
    <section id="form-absensi-card" class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
        <!-- Live Server Clock Banner -->
        <div class="mb-5 rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 p-4 text-white shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    Waktu Tercatat Otomatis
                </span>
                <span class="text-[11px] font-medium text-slate-300">WIB (UTC+7)</span>
            </div>
            <div data-live-clock-full class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                {{ $now->format('H:i:s') }} WIB
            </div>
            <div data-live-date class="mt-0.5 text-xs sm:text-sm text-slate-300">
                {{ $now->locale('id')->translatedFormat('l, d F Y') }}
            </div>
        </div>

        <h1 class="text-lg font-bold text-slate-900">Catat Kehadiran Karyawan</h1>
        <p class="mt-1 text-sm text-slate-500">Pilih karyawan dari daftar sesuai penempatan site, lalu tekan tombol absen masuk atau pulang.</p>

        <form action="{{ route('attendance.store') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            @if ($selectedSiteId)
                <input type="hidden" name="filter_site_id" value="{{ $selectedSiteId }}">
            @endif

            <!-- Quick Site Filter for Dropdown -->
            <div>
                <label for="form_site_filter" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Filter Daftar Berdasarkan Site
                </label>
                <select id="form_site_filter"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Lokasi Penempatan ({{ $employees->count() }} karyawan)</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) $selectedSiteId === (string) $site->id)>
                            {{ $site->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Employee Dropdown -->
            <div>
                <label for="employee_id" class="block text-sm font-semibold text-slate-800">
                    Pilih Karyawan <span class="text-rose-500">*</span>
                </label>
                <select name="employee_id"
                        id="employee_id"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm font-medium text-slate-900 shadow-2xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">— Pilih Karyawan OS —</option>
                    @foreach ($employees as $employee)
                        @php
                            $att = $todayAttendances->get($employee->id);
                            $shortStatus = $att
                                ? ($att->check_out_at ? 'Sudah Pulang' : 'Sudah Masuk')
                                : 'Belum Absen';
                        @endphp
                        <option value="{{ $employee->id }}"
                                data-site-id="{{ $employee->site_id }}"
                                @selected((string) $activeEmployeeId === (string) $employee->id)>
                            {{ $employee->employee_code }} — {{ $employee->full_name }} ({{ $employee->site?->code ?? '-' }}) · {{ $shortStatus }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Live Selected Employee Preview Panel -->
            <div id="employee-preview-card" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p id="preview-name" class="text-sm font-bold text-slate-900">-</p>
                        <p id="preview-meta" class="text-xs text-slate-600">-</p>
                    </div>
                    <span id="preview-badge" class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold">
                        -
                    </span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200/80 pt-3 text-xs">
                    <div>
                        <span class="text-slate-500">Site Penempatan:</span>
                        <p id="preview-site" class="font-semibold text-slate-800">-</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Catatan Waktu Hari Ini:</span>
                        <p id="preview-times" class="font-semibold text-slate-800 tabular-nums">-</p>
                    </div>
                </div>
            </div>

            <!-- Optional Notes -->
            <div>
                <label for="notes" class="block text-sm font-semibold text-slate-800">
                    Catatan <span class="text-xs font-normal text-slate-400">(opsional)</span>
                </label>
                <input type="text"
                       name="notes"
                       id="notes"
                       value="{{ old('notes') }}"
                       maxlength="255"
                       placeholder="Contoh: Shift pagi, piket lobi, atau lembur"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-1 gap-3 pt-1 sm:grid-cols-2">
                <button type="submit"
                        name="action"
                        value="check_in"
                        class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 active:scale-[0.99] cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    Absen Masuk
                </button>

                <button type="submit"
                        name="action"
                        value="check_out"
                        class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:scale-[0.99] cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Absen Pulang
                </button>
            </div>
        </form>

        <!-- Validation Policy Info -->
        <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 text-xs text-slate-600">
            <p class="font-semibold text-slate-800">Ketentuan Validasi Otomatis:</p>
            <ul class="mt-1.5 list-disc space-y-1 pl-4">
                <li>Setiap karyawan hanya dapat melakukan <strong>1x absen masuk</strong> dan <strong>1x absen pulang</strong> pada hari yang sama.</li>
                <li>Absen pulang tidak dapat diproses sebelum absen masuk tercatat.</li>
            </ul>
        </div>
    </section>

    <!-- Right Column: Today's Attendance Board -->
    <section class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="border-b border-slate-200 p-5 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Daftar Kehadiran Hari Ini</h2>
                    <p class="text-sm text-slate-500">
                        {{ $now->locale('id')->translatedFormat('l, d F Y') }}
                    </p>
                </div>
                <a href="{{ route('attendance.history') }}"
                   class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Lihat Riwayat Lengkap
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <!-- Site Filter Pills -->
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('attendance.index') }}"
                   class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ !$selectedSiteId ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Semua Site ({{ $employees->count() }})
                </a>
                @foreach ($sites as $site)
                    <a href="{{ route('attendance.index', ['site_id' => $site->id]) }}"
                       class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ (string) $selectedSiteId === (string) $site->id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $site->name }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($boardEmployees->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">
                Belum ada karyawan aktif pada site yang dipilih.
            </div>
        @else
            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Karyawan</th>
                            <th class="px-4 py-3.5">Site</th>
                            <th class="px-4 py-3.5">Masuk</th>
                            <th class="px-4 py-3.5">Pulang</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($boardEmployees as $employee)
                            @php
                                $att = $todayAttendances->get($employee->id);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $employee->full_name }}</div>
                                    <div class="text-xs text-slate-500">
                                        <span class="font-mono font-semibold text-slate-700">{{ $employee->employee_code }}</span>
                                        · {{ $employee->position ?? 'Staff OS' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600">
                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-1 font-medium text-slate-700">
                                        {{ $employee->site?->name ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 tabular-nums font-medium text-slate-800">
                                    {{ $att?->check_in_at?->format('H:i:s') ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5 tabular-nums font-medium text-slate-800">
                                    {{ $att?->check_out_at?->format('H:i:s') ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($att && $att->check_out_at)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                            Hadir Lengkap
                                        </span>
                                    @elseif ($att && $att->check_in_at)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                            Sedang Bertugas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                            Belum Masuk
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button type="button"
                                            onclick="selectEmployeeInForm({{ $employee->id }})"
                                            class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-700 transition cursor-pointer">
                                        Pilih
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($boardEmployees as $employee)
                    @php
                        $att = $todayAttendances->get($employee->id);
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md">
                                        {{ $employee->employee_code }}
                                    </span>
                                    <span class="text-sm font-bold text-slate-900">{{ $employee->full_name }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $employee->position ?? 'Staff OS' }} · {{ $employee->site?->name ?? '-' }}
                                </p>
                            </div>
                            @if ($att && $att->check_out_at)
                                <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    Lengkap
                                </span>
                            @elseif ($att && $att->check_in_at)
                                <span class="shrink-0 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                                    Bertugas
                                </span>
                            @else
                                <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                                    Belum Masuk
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-xs">
                            <div class="flex gap-4 tabular-nums">
                                <div>
                                    <span class="text-slate-500">Masuk:</span>
                                    <span class="font-semibold text-slate-900">{{ $att?->check_in_at?->format('H:i:s') ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500">Pulang:</span>
                                    <span class="font-semibold text-slate-900">{{ $att?->check_out_at?->format('H:i:s') ?? '—' }}</span>
                                </div>
                            </div>
                            <button type="button"
                                    onclick="selectEmployeeInForm({{ $employee->id }})"
                                    class="rounded-lg bg-white border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 active:bg-indigo-50">
                                Pilih
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const employeeData = @json($employeePayloads);
        const siteFilter = document.getElementById('form_site_filter');
        const employeeSelect = document.getElementById('employee_id');
        const previewCard = document.getElementById('employee-preview-card');
        const previewName = document.getElementById('preview-name');
        const previewMeta = document.getElementById('preview-meta');
        const previewBadge = document.getElementById('preview-badge');
        const previewSite = document.getElementById('preview-site');
        const previewTimes = document.getElementById('preview-times');

        const allOptions = Array.from(employeeSelect.querySelectorAll('option[data-site-id]')).map(opt => ({
            value: opt.value,
            text: opt.textContent,
            siteId: opt.getAttribute('data-site-id')
        }));

        function filterEmployeeOptions(preferredValue) {
            const chosenSite = siteFilter.value;
            const currentVal = preferredValue !== undefined ? String(preferredValue) : employeeSelect.value;

            employeeSelect.innerHTML = '<option value="">— Pilih Karyawan OS —</option>';

            allOptions.forEach(item => {
                if (!chosenSite || item.siteId === chosenSite) {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.text;
                    option.setAttribute('data-site-id', item.siteId);
                    if (item.value === currentVal) {
                        option.selected = true;
                    }
                    employeeSelect.appendChild(option);
                }
            });

            renderPreview();
        }

        function renderPreview() {
            const id = employeeSelect.value;
            const info = employeeData[id];

            if (!info) {
                previewCard.classList.add('hidden');
                return;
            }

            previewCard.classList.remove('hidden');
            previewName.textContent = `${info.name} (${info.code})`;
            previewMeta.textContent = info.position;
            previewSite.textContent = info.site_name;

            if (info.status === 'checked_out') {
                previewBadge.textContent = 'Selesai (Sudah Pulang)';
                previewBadge.className = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold bg-emerald-100 text-emerald-800';
                previewTimes.textContent = `Masuk ${info.check_in} · Pulang ${info.check_out}`;
            } else if (info.status === 'checked_in') {
                previewBadge.textContent = 'Sedang Bertugas';
                previewBadge.className = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold bg-indigo-100 text-indigo-800';
                previewTimes.textContent = `Masuk ${info.check_in} · Belum Pulang`;
            } else {
                previewBadge.textContent = 'Belum Absen Masuk';
                previewBadge.className = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold bg-amber-100 text-amber-800';
                previewTimes.textContent = 'Belum ada catatan hari ini';
            }
        }

        window.selectEmployeeInForm = function (employeeId) {
            const info = employeeData[employeeId];
            if (!info) return;

            // Reset dropdown site filter if selected employee belongs to a different site filter
            if (siteFilter.value && String(siteFilter.value) !== String(info.site_id)) {
                siteFilter.value = '';
            }
            filterEmployeeOptions(employeeId);
            employeeSelect.focus();
            document.getElementById('form-absensi-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        siteFilter.addEventListener('change', function () {
            filterEmployeeOptions();
        });

        employeeSelect.addEventListener('change', renderPreview);

        filterEmployeeOptions(employeeSelect.value);
    })();
</script>
@endpush
