@extends('layouts.app')

@section('title', 'Data Karyawan & Site Penempatan')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Karyawan &amp; Site Penempatan</h1>
        <p class="mt-1 text-sm text-slate-500">Daftar karyawan outsourcing (OS) beserta ID karyawan, nama lengkap, dan lokasi penempatan site.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button"
                onclick="document.getElementById('add-site-panel').classList.toggle('hidden')"
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
            + Tambah Site
        </button>
        <button type="button"
                onclick="document.getElementById('add-employee-panel').classList.toggle('hidden')"
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 cursor-pointer">
            + Tambah Karyawan
        </button>
    </div>
</div>

<!-- Sites Overview Cards -->
<section aria-label="Daftar Site Penempatan" class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
    @foreach ($sites as $site)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex rounded-md bg-indigo-50 px-2.5 py-0.5 font-mono text-xs font-bold text-indigo-700">
                        {{ $site->code }}
                    </span>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                        {{ $site->employees_count }} Karyawan Aktif
                    </span>
                </div>
                <h2 class="mt-2.5 text-base font-bold text-slate-900">{{ $site->name }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ $site->location }}</p>
            </div>
            <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span>Jam Shift: <strong class="text-slate-700">{{ substr((string) $site->shift_start, 0, 5) }} - {{ substr((string) $site->shift_end, 0, 5) }} WIB</strong></span>
                <a href="{{ route('employees.index', ['site_id' => $site->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-700">
                    Filter Site &rarr;
                </a>
            </div>
        </div>
    @endforeach
</section>

<!-- Collapsible Add Site Form -->
<section id="add-site-panel" class="{{ old('code') || old('location') ? '' : 'hidden' }} mb-6 rounded-2xl border border-indigo-200 bg-white p-5 shadow-xs">
    <div class="flex items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Tambah Lokasi Site Baru</h2>
            <p class="text-xs text-slate-500">Tambahkan lokasi penempatan baru untuk karyawan outsourcing.</p>
        </div>
        <button type="button" onclick="document.getElementById('add-site-panel').classList.add('hidden')" class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
            Tutup
        </button>
    </div>

    <form action="{{ route('sites.store') }}" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @csrf
        <div>
            <label for="site_code" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Kode Site</label>
            <input type="text" name="code" id="site_code" value="{{ old('code') }}" required placeholder="Contoh: SITE-BDG"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
        <div>
            <label for="site_name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Site</label>
            <input type="text" name="name" id="site_name" value="{{ old('name') }}" required placeholder="Contoh: Gedung Asia Afrika (Bandung)"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
        <div>
            <label for="site_location" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Alamat / Lokasi</label>
            <div class="mt-1.5 flex gap-2">
                <input type="text" name="location" id="site_location" value="{{ old('location') }}" required placeholder="Jl. Asia Afrika No. 10"
                       class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <button type="submit" class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Simpan
                </button>
            </div>
        </div>
    </form>
</section>

<!-- Collapsible Add Employee Form -->
<section id="add-employee-panel" class="{{ old('employee_code') || old('full_name') ? '' : 'hidden' }} mb-6 rounded-2xl border border-indigo-200 bg-white p-5 shadow-xs">
    <div class="flex items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Tambah Karyawan Outsourcing</h2>
            <p class="text-xs text-slate-500">Pastikan ID Karyawan unik untuk setiap personil.</p>
        </div>
        <button type="button" onclick="document.getElementById('add-employee-panel').classList.add('hidden')" class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
            Tutup
        </button>
    </div>

    <form action="{{ route('employees.store') }}" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @csrf
        <div>
            <label for="new_employee_code" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">ID Karyawan *</label>
            <input type="text" name="employee_code" id="new_employee_code" value="{{ old('employee_code') }}" required placeholder="Contoh: OS-009"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-mono uppercase focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
        <div>
            <label for="new_full_name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Lengkap *</label>
            <input type="text" name="full_name" id="new_full_name" value="{{ old('full_name') }}" required placeholder="Nama lengkap karyawan"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
        <div>
            <label for="new_position" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Jabatan / Posisi</label>
            <input type="text" name="position" id="new_position" value="{{ old('position') }}" placeholder="Contoh: Security / Cleaning"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
        <div>
            <label for="new_site_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Site Penempatan *</label>
            <div class="mt-1.5 flex gap-2">
                <select name="site_id" id="new_site_id" required
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">— Pilih Site —</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) old('site_id') === (string) $site->id)>
                            {{ $site->name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="shrink-0 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                    Simpan
                </button>
            </div>
        </div>
    </form>
</section>

<!-- Filter & Directory -->
<section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <div class="border-b border-slate-200 p-5">
        <form action="{{ route('employees.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row">
                <select name="site_id"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Lokasi Site</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) ($filters['site_id'] ?? '') === (string) $site->id)>
                            {{ $site->name }}
                        </option>
                    @endforeach
                </select>

                <input type="text"
                       name="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Cari ID karyawan, nama, atau jabatan..."
                       class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('employees.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Cari
                </button>
            </div>
        </form>
    </div>

    @if ($employees->isEmpty())
        <div class="p-8 text-center text-sm text-slate-500">
            Tidak ada karyawan yang sesuai dengan filter pencarian.
        </div>
    @else
        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">ID Karyawan</th>
                        <th class="px-4 py-3.5">Nama Lengkap</th>
                        <th class="px-4 py-3.5">Jabatan</th>
                        <th class="px-4 py-3.5">Lokasi Penempatan / Site</th>
                        <th class="px-4 py-3.5">Absensi Hari Ini</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($employees as $employee)
                        @php
                            $att = $todayAttendances->get($employee->id);
                            $editPayload = [
                                'id' => $employee->id,
                                'employee_code' => $employee->employee_code,
                                'full_name' => $employee->full_name,
                                'position' => $employee->position ?? '',
                                'site_id' => $employee->site_id,
                                'is_active' => $employee->is_active ? 1 : 0,
                                'update_url' => route('employees.update', $employee),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-indigo-700">
                                {{ $employee->employee_code }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">
                                {{ $employee->full_name }}
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">
                                {{ $employee->position ?? 'Staff OS' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ $employee->site?->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @if ($att && $att->check_out_at)
                                    <span class="font-semibold text-emerald-700">Masuk {{ $att->check_in_at->format('H:i') }} · Pulang {{ $att->check_out_at->format('H:i') }}</span>
                                @elseif ($att && $att->check_in_at)
                                    <span class="font-semibold text-indigo-700">Masuk {{ $att->check_in_at->format('H:i') }}</span>
                                @else
                                    <span class="text-slate-400">Belum absen</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($employee->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button"
                                        data-employee="{{ json_encode($editPayload) }}"
                                        onclick="openEditModalFromButton(this)"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View -->
        <div class="divide-y divide-slate-100 md:hidden">
            @foreach ($employees as $employee)
                @php
                    $att = $todayAttendances->get($employee->id);
                    $editPayload = [
                        'id' => $employee->id,
                        'employee_code' => $employee->employee_code,
                        'full_name' => $employee->full_name,
                        'position' => $employee->position ?? '',
                        'site_id' => $employee->site_id,
                        'is_active' => $employee->is_active ? 1 : 0,
                        'update_url' => route('employees.update', $employee),
                    ];
                @endphp
                <div class="p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-xs font-bold text-indigo-700">
                                    {{ $employee->employee_code }}
                                </span>
                                <span class="text-sm font-bold text-slate-900">{{ $employee->full_name }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $employee->position ?? 'Staff OS' }} · {{ $employee->site?->name ?? '-' }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $employee->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-1">
                        <span class="text-slate-600">
                            @if ($att && $att->check_out_at)
                                Hari ini: <strong class="text-emerald-700">{{ $att->check_in_at->format('H:i') }} - {{ $att->check_out_at->format('H:i') }}</strong>
                            @elseif ($att && $att->check_in_at)
                                Hari ini: <strong class="text-indigo-700">Masuk {{ $att->check_in_at->format('H:i') }}</strong>
                            @else
                                Belum absen hari ini
                            @endif
                        </span>
                        <button type="button"
                                data-employee="{{ json_encode($editPayload) }}"
                                onclick="openEditModalFromButton(this)"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                            Edit
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

<!-- Edit Employee Modal -->
<div id="edit-employee-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900">Edit Data Karyawan</h3>
            <button type="button" onclick="closeEditModal()" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="edit-employee-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_employee_code" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">ID Karyawan</label>
                <input type="text" name="employee_code" id="edit_employee_code" required
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label for="edit_full_name" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Lengkap</label>
                <input type="text" name="full_name" id="edit_full_name" required
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label for="edit_position" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Jabatan</label>
                <input type="text" name="position" id="edit_position"
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label for="edit_site_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Site Penempatan</label>
                <select name="site_id" id="edit_site_id" required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none">
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}">{{ $site->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="edit_is_active" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Status</label>
                <select name="is_active" id="edit_is_active"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const editModal = document.getElementById('edit-employee-modal');
    const editForm = document.getElementById('edit-employee-form');

    function openEditModalFromButton(button) {
        const emp = JSON.parse(button.getAttribute('data-employee'));
        openEditModal(emp);
    }

    function openEditModal(emp) {
        editForm.action = emp.update_url;
        document.getElementById('edit_employee_code').value = emp.employee_code;
        document.getElementById('edit_full_name').value = emp.full_name;
        document.getElementById('edit_position').value = emp.position || '';
        document.getElementById('edit_site_id').value = emp.site_id;
        document.getElementById('edit_is_active').value = emp.is_active;

        editModal.classList.remove('hidden');
        editModal.classList.add('flex');
    }

    function closeEditModal() {
        editModal.classList.add('hidden');
        editModal.classList.remove('flex');
    }

    editModal.addEventListener('click', function (e) {
        if (e.target === editModal) {
            closeEditModal();
        }
    });
</script>
@endpush
