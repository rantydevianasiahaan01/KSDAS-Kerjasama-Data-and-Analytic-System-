<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleADashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function props(string $userId, string $name, string $role, bool $isAdmin): array
    {
        $today = CarbonImmutable::today();
        $expiresSoon = $today->addDays(30);
        $documents = $this->documentsFor($userId, $isAdmin);

        $active = (clone $documents)
            ->where('status_validasi', 'valid')
            ->whereDate('tgl_mulai', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('tgl_berakhir')->orWhereDate('tgl_berakhir', '>=', $today);
            });

        $expired = (clone $documents)
            ->where('status_validasi', 'valid')
            ->whereDate('tgl_berakhir', '<', $today);

        $expiring = (clone $documents)
            ->where('status_validasi', 'valid')
            ->whereBetween('tgl_berakhir', [$today->toDateString(), $expiresSoon->toDateString()]);

        $stats = [
            'activeAgreements' => (clone $active)->count(),
            'expiredAgreements' => (clone $expired)->count(),
            'activePics' => (clone $active)->whereNotNull('dibuat_oleh')->distinct('dibuat_oleh')->count('dibuat_oleh'),
            'expiringAgreements' => (clone $expiring)->count(),
        ];

        if (! $isAdmin) {
            $stats['amiAchievement'] = 0;
        }

        $reminders = (clone $documents)
            ->join('mitra', 'mitra.mitra_id', '=', 'naskah.mitra_id')
            ->leftJoin('users', 'users.id', '=', 'naskah.dibuat_oleh')
            ->where('naskah.status_validasi', 'valid')
            ->whereNotNull('naskah.tgl_berakhir')
            ->whereDate('naskah.tgl_berakhir', '<=', $expiresSoon)
            ->orderBy('naskah.tgl_berakhir')
            ->limit(5)
            ->get([
                'naskah.naskah_id as id',
                'naskah.judul',
                'naskah.jenis',
                'naskah.tgl_berakhir',
                'users.email as pic_email',
            ])
            ->map(fn ($item) => [
                'id' => $item->id,
                'title' => trim($item->jenis.' '.$item->judul),
                'endDate' => $item->tgl_berakhir,
                'picName' => $item->pic_email ? explode('@', $item->pic_email)[0] : null,
            ])
            ->all();

        $map = $this->partnerMap();

        return [
            'layout' => [
                'user' => [
                    'id' => $userId,
                    'name' => $name,
                    'role' => $role,
                ],
                'notifications' => $this->notificationsFor($userId),
            ],
            'stats' => $stats,
            'reminders' => $reminders,
            'remindersUpdatedAt' => now()->toIso8601String(),
            'documentFlow' => (clone $documents)
                ->whereNotNull('jenis')
                ->select('jenis')
                ->distinct()
                ->orderBy('jenis')
                ->pluck('jenis')
                ->map(fn ($type) => ['code' => $type, 'name' => $type])
                ->all(),
            'partnerRegions' => [],
            'partnerMap' => $map,
        ];
    }

    /**
     * @return array{tileUrl: string, attribution: string, markers: array<int, array<string, mixed>>}
     */
    public function partnerMap(): array
    {
        $today = now()->toDateString();

        $markers = DB::table('mitra')
            ->where('aktif', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select(['mitra_id', 'nama', 'alamat', 'negara', 'latitude', 'longitude'])
            ->selectSub(
                DB::table('naskah')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('naskah.mitra_id', 'mitra.mitra_id')
                    ->where('status_validasi', 'valid')
                    ->whereDate('tgl_mulai', '<=', $today)
                    ->where(function ($query) use ($today) {
                        $query->whereNull('tgl_berakhir')->orWhereDate('tgl_berakhir', '>=', $today);
                    }),
                'active_agreements',
            )
            ->orderBy('nama')
            ->get()
            ->map(fn ($mitra) => [
                'id' => $mitra->mitra_id,
                'name' => $mitra->nama,
                'address' => $mitra->alamat,
                'country' => $mitra->negara,
                'latitude' => (float) $mitra->latitude,
                'longitude' => (float) $mitra->longitude,
                'activeAgreements' => (int) $mitra->active_agreements,
            ])
            ->all();

        return [
            'tileUrl' => (string) config('sdi.osm_tile_url'),
            'attribution' => (string) config('sdi.osm_attribution'),
            'markers' => $markers,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function auditEntries(): array
    {
        $entityColumn = Schema::hasColumn('audit_logs', 'entity_name')
            ? 'audit_logs.entity_name'
            : 'audit_logs.entity_affected';

        return DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->orderByDesc('audit_logs.created_at')
            ->limit(100)
            ->get([
                'audit_logs.id',
                'audit_logs.created_at',
                'audit_logs.ip_address',
                'audit_logs.action',
                DB::raw("{$entityColumn} as entity_name"),
                'audit_logs.entity_id',
                'users.email',
                'roles.name as role_name',
            ])
            ->map(fn ($entry) => [
                'id' => $entry->id,
                'occurredAt' => $entry->created_at,
                'ipAddress' => $entry->ip_address ?? '-',
                'actor' => [
                    'name' => $entry->email ? explode('@', $entry->email)[0] : 'Pengguna',
                    'role' => $entry->role_name ?? 'Tidak diketahui',
                ],
                'event' => $entry->action,
                'resource' => trim(implode(' ', array_filter([$entry->entity_name, $entry->entity_id]))),
                'integrity' => 'valid',
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function notificationsFor(string $userId): array
    {
        return DB::table('notifications')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get(['id', 'title', 'message', 'type', 'is_read', 'created_at'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'actor' => ['id' => $userId, 'name' => 'Sistem'],
                'action' => $item->type === 'agreement_expiring'
                    ? 'memberi pengingat untuk'
                    : $item->type,
                'target' => $item->title,
                'excerpt' => $item->message,
                'createdAt' => $item->created_at,
                'read' => (bool) $item->is_read,
                'persisted' => true,
            ])
            ->all();
    }

    private function documentsFor(string $userId, bool $isAdmin)
    {
        $query = DB::table('naskah');
        if (! $isAdmin) {
            $query->where('dibuat_oleh', $userId);
        }

        return $query;
    }
}
