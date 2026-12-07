<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    /**
     * Store a new placement site.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'name' => trim((string) $request->input('name')),
            'location' => trim((string) $request->input('location')),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:sites,code'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:255'],
        ], [
            'code.required' => 'Kode site wajib diisi.',
            'code.unique' => 'Kode site sudah terdaftar.',
            'name.required' => 'Nama site wajib diisi.',
            'location.required' => 'Alamat/lokasi site wajib diisi.',
        ]);

        $site = Site::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'location' => $validated['location'],
            'shift_start' => '08:00:00',
            'shift_end' => '17:00:00',
            'is_active' => true,
        ]);

        return redirect()
            ->route('employees.index')
            ->with('success', "Site penempatan {$site->name} ({$site->code}) berhasil ditambahkan.");
    }
}
