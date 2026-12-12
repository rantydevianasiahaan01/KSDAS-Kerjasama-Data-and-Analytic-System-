<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ExpiringAgreementNotificationService
{
    private const EXPIRY_WINDOW_DAYS = 30;

    public function createUpcomingAgreementNotifications(): int
    {
        if (
            ! Schema::hasTable('naskah')
            || ! Schema::hasTable('notifications')
            || ! Schema::hasTable('pengguna')
            || ! Schema::hasColumn('pengguna', 'user_id')
            || ! Schema::hasColumns('naskah', ['id', 'status', 'tgl_berakhir', 'dibuat_oleh'])
        ) {
            return 0;
        }

        $today = now()->toDateString();
        $targetH30Date = now()->addDays(self::EXPIRY_WINDOW_DAYS)->toDateString();
        $created = 0;
        $hasNaskahIdCol = Schema::hasColumn('notifications', 'naskah_id');

        DB::table('naskah')
            ->join('pengguna', 'pengguna.id', '=', 'naskah.dibuat_oleh')
            ->where('naskah.status', 'Aktif')
            ->whereDate('naskah.tgl_mulai', '<=', $today)
            ->whereBetween('naskah.tgl_berakhir', [$today, $targetH30Date])
            ->whereNotNull('pengguna.user_id')
            ->select([
                'naskah.id as naskah_id',
                'naskah.jenis',
                'naskah.judul',
                'naskah.tgl_berakhir',
                'pengguna.user_id as recipient_uuid',
            ])
            ->orderBy('naskah.id')
            ->chunkById(100, function ($agreements) use (&$created, $hasNaskahIdCol): void {
                foreach ($agreements as $agreement) {
                    $recipientId = (string) $agreement->recipient_uuid;
                    $endDate = (string) $agreement->tgl_berakhir;
                    $notificationKey = implode(':', [
                        'agreement-expiring',
                        $recipientId,
                        $agreement->naskah_id,
                        $endDate,
                    ]);

                    $row = [
                        'id' => (string) Str::uuid(),
                        'user_id' => $recipientId,
                        'type' => 'agreement_expiring',
                        'title' => 'Perjanjian akan segera berakhir',
                        'message' => trim($agreement->jenis.' '.$agreement->judul).' berakhir pada '.$endDate.'.',
                        'is_read' => false,
                        'notification_key' => $notificationKey,
                        'created_at' => now(),
                    ];
                    if ($hasNaskahIdCol) {
                        $row['naskah_id'] = (int) $agreement->naskah_id;
                    }

                    $created += DB::table('notifications')->insertOrIgnore($row);
                }
            }, 'naskah.id', 'naskah_id');

        return $created;
    }
}
