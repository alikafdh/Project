<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalBukaPuskesmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalBukaController extends Controller
{
    /**
     * Validasi dan normalisasi payload jadwal buka puskesmas.
     *
     * @return array<string, mixed>
     */
    private function validateJadwal(Request $request): array
    {
        $is24Jam = $request->boolean('is_24_jam');

        $tutupRules = [
            Rule::requiredIf(! $is24Jam),
            'nullable',
            'date_format:H:i',
        ];

        if (! $is24Jam) {
            $tutupRules[] = 'after:jam_buka';
        }

        $validated = $request->validate([
            'kategori'   => ['required', Rule::in(array_keys(JadwalBukaPuskesmas::KATEGORI_OPTIONS))],
            'hari'       => ['required', 'array', 'min:1'],
            'hari.*'     => ['required', Rule::in(array_keys(JadwalBukaPuskesmas::DAYS))],
            'jam_buka'   => [Rule::requiredIf(! $is24Jam), 'nullable', 'date_format:H:i'],
            'jam_tutup'  => $tutupRules,
            'keterangan' => ['nullable', 'string', 'max:150'],
            'urutan'     => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $validated['hari'] = JadwalBukaPuskesmas::normalizeHari($validated['hari']);
        $validated['is_24_jam'] = $is24Jam;

        if ($is24Jam) {
            $validated['jam_buka'] = null;
            $validated['jam_tutup'] = null;
        }

        return $validated;
    }

    /**
     * Tambah aturan jadwal buka puskesmas baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateJadwal($request);

        if (! isset($validated['urutan'])) {
            $validated['urutan'] = ((int) JadwalBukaPuskesmas::max('urutan')) + 1;
        }

        JadwalBukaPuskesmas::create($validated);

        return redirect()->route('admin.layanan.index')
            ->with('success', 'Jadwal buka puskesmas berhasil ditambahkan.');
    }

    /**
     * Perbarui aturan jadwal buka puskesmas yang sudah ada.
     */
    public function update(Request $request, JadwalBukaPuskesmas $jadwalBuka): RedirectResponse
    {
        $validated = $this->validateJadwal($request);

        if (! isset($validated['urutan'])) {
            $validated['urutan'] = $jadwalBuka->urutan;
        }

        $jadwalBuka->update($validated);

        return redirect()->route('admin.layanan.index')
            ->with('success', 'Jadwal buka puskesmas berhasil diperbarui.');
    }

    /**
     * Hapus aturan jadwal buka puskesmas.
     */
    public function destroy(JadwalBukaPuskesmas $jadwalBuka): RedirectResponse
    {
        $jadwalBuka->delete();

        return redirect()->route('admin.layanan.index')
            ->with('success', 'Jadwal buka puskesmas berhasil dihapus.');
    }
}
