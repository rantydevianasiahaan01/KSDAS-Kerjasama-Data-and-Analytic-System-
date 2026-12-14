<?php

namespace App\Services\ModulB;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit B10 / US-2.9: daftar penandatangan pihak IT Del dari struktur organisasi Modul A
 * (signatory_history -> org_positions -> org_units). Hanya dibaca; Modul B menyimpan label
 * "Nama — Jabatan" sebagai teks di naskah.penandatangan_itdel agar riwayat tetap benar walau pejabat berganti.
 */
class ReferensiPenandatanganService
{
    /** Jabatan yang boleh menandatangani atas nama Rektor (opsi turunan "a.n. Rektor"). */
    private const AWALAN_ATAS_NAMA_REKTOR = 'Wakil Rektor';

    /**
     * Pejabat yang menjabat pada $tanggal (Y-m-d), urut tingkat organisasi lalu jabatan.
     *
     * @return array<int, array{id: int, nama: string, jabatan: string, unit: ?string, tingkat: int, atas_nama: ?string, label: string}>
     */
    public function daftar(string $tanggal): array
    {
        if (! Schema::hasTable('signatory_history') || ! Schema::hasTable('org_positions')) {
            return [];
        }

        $baris = DB::table('signatory_history as s')
            ->join('org_positions as p', 'p.id', '=', 's.position_id')
            ->leftJoin('org_units as u', 'u.id', '=', 'p.unit_id')
            ->whereDate('s.start_date', '<=', $tanggal)
            ->where(fn ($q) => $q->whereNull('s.end_date')->orWhereDate('s.end_date', '>=', $tanggal))
            ->orderByRaw('COALESCE(u.level, 99)')
            ->orderBy('p.id')
            ->orderBy('s.start_date')
            ->get(['s.id', 's.officer_name', 'p.name as jabatan', 'u.name as unit', 'u.level']);

        $hasil = [];
        foreach ($baris as $row) {
            $nama = trim((string) $row->officer_name);
            $jabatan = trim((string) $row->jabatan);
            $item = [
                'id' => (int) $row->id,
                'nama' => $nama,
                'jabatan' => $jabatan,
                'unit' => $row->unit,
                'tingkat' => (int) ($row->level ?? 99),
                'atas_nama' => null,
                'label' => "{$nama} — {$jabatan}",
            ];
            $hasil[] = $item;

            if (str_starts_with($jabatan, self::AWALAN_ATAS_NAMA_REKTOR)) {
                $hasil[] = array_merge($item, [
                    'atas_nama' => 'Rektor',
                    'label' => "{$nama} — {$jabatan} a.n. Rektor",
                ]);
            }
        }

        return $hasil;
    }
}
