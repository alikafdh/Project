<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DesaBinaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DesaBinaanController extends Controller
{
    /**
     * Validasi payload tambah/ubah desa binaan.
     *
     * @return array<string, mixed>
     */
    private function validateDesaBinaan(Request $request): array
    {
        return $request->validate([
            'nama_desa'         => ['required', 'string', 'max:100'],
            'estimasi_penduduk' => ['required', 'integer', 'min:0'],
            'posyandu_aktif'    => ['required', 'integer', 'min:0', 'max:65535'],
            'posbindu_ptm'      => ['required', 'integer', 'min:0', 'max:65535'],
            'bidan_pembina'     => ['nullable', 'string', 'max:120'],
            'status'            => ['required', Rule::in(DesaBinaan::STATUS_OPTIONS)],
            'urutan'            => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
    }

    /**
     * Simpan data desa binaan baru pada wilayah kerja puskesmas.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDesaBinaan($request);

        if (! isset($validated['urutan'])) {
            $validated['urutan'] = ((int) DesaBinaan::max('urutan')) + 1;
        }

        $desa = DesaBinaan::create($validated);

        return redirect()->route('admin.profil.edit')
            ->with('success', "Data {$desa->nama_desa} berhasil ditambahkan ke daftar desa binaan.");
    }

    /**
     * Perbarui data desa binaan yang sudah ada.
     */
    public function update(Request $request, DesaBinaan $desaBinaan): RedirectResponse
    {
        $validated = $this->validateDesaBinaan($request);

        if (! isset($validated['urutan'])) {
            $validated['urutan'] = $desaBinaan->urutan;
        }

        $desaBinaan->update($validated);

        return redirect()->route('admin.profil.edit')
            ->with('success', "Data {$desaBinaan->nama_desa} berhasil diperbarui.");
    }

    /**
     * Hapus data desa binaan dari daftar wilayah kerja.
     */
    public function destroy(DesaBinaan $desaBinaan): RedirectResponse
    {
        $namaDesa = $desaBinaan->nama_desa;
        $desaBinaan->delete();

        return redirect()->route('admin.profil.edit')
            ->with('success', "Data {$namaDesa} berhasil dihapus dari daftar desa binaan.");
    }
}
