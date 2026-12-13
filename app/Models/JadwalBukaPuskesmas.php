<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalBukaPuskesmas extends Model
{
    use HasFactory;

    /**
     * Pilihan kategori jadwal operasional puskesmas.
     *
     * @var array<string, string>
     */
    public const KATEGORI_OPTIONS = [
        'loket' => 'Jadwal Pendaftaran',
        'ugd'   => 'UGD & Persalinan (PONED)',
    ];

    /**
     * Daftar hari dalam seminggu dengan urutan kanonis.
     *
     * @var array<string, string>
     */
    public const DAYS = [
        'senin'  => 'Senin',
        'selasa' => 'Selasa',
        'rabu'   => 'Rabu',
        'kamis'  => 'Kamis',
        'jumat'  => 'Jumat',
        'sabtu'  => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    /**
     * Label singkat hari untuk tampilan chip admin.
     *
     * @var array<string, string>
     */
    public const SHORT_DAYS = [
        'senin'  => 'Sen',
        'selasa' => 'Sel',
        'rabu'   => 'Rab',
        'kamis'  => 'Kam',
        'jumat'  => 'Jum',
        'sabtu'  => 'Sab',
        'minggu' => 'Min',
    ];

    protected $table = 'jadwal_buka_puskesmas';

    protected $fillable = [
        'kategori',
        'hari',
        'jam_buka',
        'jam_tutup',
        'is_24_jam',
        'keterangan',
        'urutan',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hari'      => 'array',
            'is_24_jam' => 'boolean',
            'urutan'    => 'integer',
        ];
    }

    /**
     * Scope jadwal terurut berdasarkan urutan tampilan lalu ID.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('urutan', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Normalisasi dan urutkan pilihan hari sesuai urutan Senin s/d Minggu.
     *
     * @param array<int, string> $selectedDays
     * @return array<int, string>
     */
    public static function normalizeHari(array $selectedDays): array
    {
        $validKeys = array_keys(self::DAYS);
        $selectedSet = array_flip($selectedDays);

        return array_values(array_filter($validKeys, fn (string $day): bool => isset($selectedSet[$day])));
    }

    /**
     * Ambil nama kategori yang mudah dibaca.
     */
    public function kategoriLabel(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori] ?? $this->kategori;
    }

    /**
     * Format daftar hari terpilih menjadi teks ringkas Bahasa Indonesia.
     */
    public function formatHariLabel(): string
    {
        $normalized = self::normalizeHari(is_array($this->hari) ? $this->hari : []);

        if (empty($normalized)) {
            return '-';
        }

        if (count($normalized) === count(self::DAYS)) {
            return 'Setiap Hari';
        }

        $keyOrder = array_keys(self::DAYS);
        $indexByKey = array_flip($keyOrder);
        $indices = array_map(fn (string $key): int => $indexByKey[$key], $normalized);

        $runs = [];
        $currentRun = [$indices[0]];

        for ($i = 1; $i < count($indices); $i++) {
            if ($indices[$i] === $indices[$i - 1] + 1) {
                $currentRun[] = $indices[$i];
            } else {
                $runs[] = $currentRun;
                $currentRun = [$indices[$i]];
            }
        }
        $runs[] = $currentRun;

        $parts = [];

        foreach ($runs as $run) {
            if (count($run) >= 3) {
                $startName = self::DAYS[$keyOrder[$run[0]]];
                $endName = self::DAYS[$keyOrder[$run[count($run) - 1]]];
                $parts[] = "{$startName} – {$endName}";
            } else {
                foreach ($run as $idx) {
                    $parts[] = self::DAYS[$keyOrder[$idx]];
                }
            }
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        $last = array_pop($parts);

        return implode(', ', $parts) . ' & ' . $last;
    }

    /**
     * Format rentang jam buka dan tutup untuk ditampilkan ke pengguna.
     */
    public function formatJamLabel(): string
    {
        if ($this->is_24_jam) {
            return '24 Jam Non-Stop';
        }

        $buka = substr((string) $this->jam_buka, 0, 5);
        $tutup = substr((string) $this->jam_tutup, 0, 5);

        if ($buka === '' || $tutup === '') {
            return '-';
        }

        return "{$buka} – {$tutup} WIB";
    }
}
