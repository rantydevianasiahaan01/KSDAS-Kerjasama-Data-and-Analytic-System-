<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpiringAgreementNotificationService
{
    private const EXPIRY_WINDOW_DAYS = 30;

    public function createUpcomingAgreementNotifications(): int
    {
        $today = now()->toDateString();
        $lastReminderDate = now()->addDays(self::EXPIRY_WINDOW_DAYS)->toDateString();
        $created = 0;

        DB::table('naskah')
            ->where('status_validasi', 'valid')
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereBetween('tgl_berakhir', [$today, $lastReminderDate])
            ->whereNotNull('dibuat_oleh')
            ->select(['naskah_id', 'jenis', 'judul', 'tgl_berakhir', 'dibuat_oleh'])
            ->orderBy('naskah_id')
            ->chunkById(100, function ($agreements) use (&$created): void {
                foreach ($agreements as $agreement) {
                    $recipientId = (string) $agreement->dibuat_oleh;
                    $endDate = (string) $agreement->tgl_berakhir;
                    $notificationKey = implode(':', [
                        'agreement-expiring',
                        $recipientId,
                        $agreement->naskah_id,
                        $endDate,
                    ]);

                    $created += DB::table('notifications')->insertOrIgnore([
                        'id' => (string) Str::uuid(),
                        'user_id' => $recipientId,
                        'type' => 'agreement_expiring',
                        'title' => 'Perjanjian akan segera berakhir',
                        'message' => trim($agreement->jenis.' '.$agreement->judul).' berakhir pada '.$endDate.'.',
                        'is_read' => false,
                        'notification_key' => $notificationKey,
                        'created_at' => now(),
                    ]);
                }
            }, 'naskah_id');

        return $created;
    }
}
