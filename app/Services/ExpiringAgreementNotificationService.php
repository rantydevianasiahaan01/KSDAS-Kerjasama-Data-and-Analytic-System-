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
        $today = now()->toDateString();
        $targetH30Date = now()->addDays(self::EXPIRY_WINDOW_DAYS)->toDateString();
        $created = 0;

        // 1. NEW_PDM: documents + reminder_logs (H30) -> notifications (REMINDER_H30) for Admin users
        if (Schema::hasTable('documents') && Schema::hasTable('reminder_logs') && Schema::hasTable('notifications')) {
            $docs = DB::table('documents')
                ->whereDate('end_date', $targetH30Date)
                ->get(['id', 'title', 'type', 'partner_name', 'end_date']);

            $adminIds = $this->resolveAdminUserIds();

            foreach ($docs as $doc) {
                $insertedLog = DB::table('reminder_logs')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'document_id' => $doc->id,
                    'reminder_type' => 'H30',
                    'remind_for_date' => $doc->end_date,
                    'status' => 'Sent',
                    'created_at' => now(),
                ]);

                if ($insertedLog > 0) {
                    foreach ($adminIds as $adminId) {
                        $created += DB::table('notifications')->insertOrIgnore([
                            'id' => (string) Str::uuid(),
                            'user_id' => $adminId,
                            'document_id' => $doc->id,
                            'comment_id' => null,
                            'type' => 'REMINDER_H30',
                            'title' => "Pengingat H-30 ({$doc->type})",
                            'message' => "{$doc->type} \"{$doc->title}\" dengan {$doc->partner_name} berakhir pada {$doc->end_date}.",
                            'is_read' => false,
                            'notification_key' => "h30:{$adminId}:{$doc->id}:{$doc->end_date}",
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        }

        // 2. Naskah Modul B (status = 'Aktif', tgl_berakhir <= H+30, penerima = pengguna.user_id UUID).
        if (
            Schema::hasTable('naskah')
            && Schema::hasTable('notifications')
            && Schema::hasColumns('naskah', ['id', 'status', 'tgl_berakhir', 'dibuat_oleh'])
            && Schema::hasTable('pengguna')
            && Schema::hasColumn('pengguna', 'user_id')
        ) {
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
                ->chunkById(100, function ($agreements) use (&$created): void {
                    foreach ($agreements as $agreement) {
                        $recipientId = (string) $agreement->recipient_uuid;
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
                }, 'naskah.id', 'naskah_id');
        }

        // 3. Legacy naskah table support (naskah versi ERD lama: status_validasi + dibuat_oleh UUID users).
        if (Schema::hasTable('naskah') && Schema::hasColumns('naskah', ['naskah_id', 'status_validasi'])) {
            DB::table('naskah')
                ->where('status_validasi', 'valid')
                ->whereDate('tgl_mulai', '<=', $today)
                ->whereBetween('tgl_berakhir', [$today, $targetH30Date])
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
        }

        return $created;
    }

    /**
     * @return array<int, string>
     */
    private function resolveAdminUserIds(): array
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles')) {
            return [];
        }

        $adminRoleId = DB::table('roles')->where('name', 'Admin')->value('id');
        if (! $adminRoleId) {
            return [];
        }

        return DB::table('users')
            ->where('role_id', $adminRoleId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }
}
