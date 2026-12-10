<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuditLogService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Record an immutable audit log entry with chained SHA-256 integrity hash.
     *
     * @param  array<string, mixed>|null  $oldValue
     * @param  array<string, mixed>|null  $newValue
     */
    public function record(
        ?string $userId,
        string $action,
        string $entityAffected,
        string $entityId,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $ipAddress = null,
    ): string {
        if (! Schema::hasTable('audit_logs')) {
            return '';
        }

        return DB::transaction(function () use (
            $userId,
            $action,
            $entityAffected,
            $entityId,
            $oldValue,
            $newValue,
            $ipAddress,
        ): string {
            $id = (string) Str::uuid();
            $createdAt = now();
            $createdAtStr = $createdAt->toDateTimeString();

            $validUserId = null;
            if ($userId && Schema::hasTable('users')) {
                $validUserId = DB::table('users')->where('id', $userId)->value('id');
            }

            $hasSeq = Schema::hasColumn('audit_logs', 'seq');
            $hasHash = Schema::hasColumn('audit_logs', 'integrity_hash');

            $prevRow = DB::table('audit_logs')
                ->when($hasSeq, fn ($q) => $q->orderByDesc('seq'))
                ->orderByDesc('created_at')
                ->first();

            $seq = $prevRow && isset($prevRow->seq) ? ((int) $prevRow->seq + 1) : 1;
            $prevHash = ($prevRow && ! empty($prevRow->integrity_hash))
                ? (string) $prevRow->integrity_hash
                : self::GENESIS_HASH;

            $oldJson = $oldValue !== null ? json_encode($oldValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
            $newJson = $newValue !== null ? json_encode($newValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

            $integrityHash = $this->computeHash(
                $prevHash,
                $seq,
                $id,
                $createdAtStr,
                $validUserId,
                $action,
                $entityAffected,
                $entityId,
                $oldJson,
                $newJson,
                $ipAddress,
            );

            $row = [
                'id' => $id,
                'user_id' => $validUserId,
                'action' => mb_substr($action, 0, 50),
                'entity_id' => mb_substr($entityId, 0, 64),
                'ip_address' => $ipAddress ? mb_substr($ipAddress, 0, 45) : null,
                'created_at' => $createdAtStr,
            ];

            if ($hasSeq) {
                $row['seq'] = $seq;
            }
            if (Schema::hasColumn('audit_logs', 'entity_affected')) {
                $row['entity_affected'] = mb_substr($entityAffected, 0, 100);
            }
            if (Schema::hasColumn('audit_logs', 'entity_name')) {
                $row['entity_name'] = mb_substr($entityAffected, 0, 100);
            }
            if (Schema::hasColumn('audit_logs', 'old_value')) {
                $row['old_value'] = $oldJson;
            }
            if (Schema::hasColumn('audit_logs', 'new_value')) {
                $row['new_value'] = $newJson;
            }
            if ($hasHash) {
                $row['integrity_hash'] = $integrityHash;
            }

            DB::table('audit_logs')->insert($row);

            return $id;
        });
    }

    /**
     * Fetch audit log entries with server-verified SHA-256 chain status.
     *
     * @return array<int, array<string, mixed>>
     */
    public function entries(): array
    {
        if (! Schema::hasTable('audit_logs')) {
            return [];
        }

        $hasSeq = Schema::hasColumn('audit_logs', 'seq');
        $hasHash = Schema::hasColumn('audit_logs', 'integrity_hash');
        $hasUsers = Schema::hasTable('users');
        $hasRoles = Schema::hasTable('roles');

        $query = DB::table('audit_logs');
        if ($hasUsers) {
            $query->leftJoin('users', 'users.id', '=', 'audit_logs.user_id');
            if ($hasRoles && Schema::hasColumn('users', 'role_id')) {
                $query->leftJoin('roles', 'roles.id', '=', 'users.role_id');
            }
        }

        $selects = ['audit_logs.*'];
        if ($hasUsers) {
            $selects[] = Schema::hasColumn('users', 'name')
                ? 'users.name as actor_name'
                : 'users.email as actor_name';
        }
        if ($hasUsers && $hasRoles && Schema::hasColumn('users', 'role_id')) {
            $selects[] = 'roles.name as actor_role';
        }

        $rows = $query
            ->select($selects)
            ->when($hasSeq, fn ($q) => $q->orderBy('audit_logs.seq'))
            ->orderBy('audit_logs.created_at')
            ->get();

        // Verify chain from oldest to newest
        $prevHash = self::GENESIS_HASH;
        $verified = [];

        foreach ($rows as $row) {
            $hash = $hasHash ? (string) ($row->integrity_hash ?? '') : '';
            $seq = $hasSeq ? (int) ($row->seq ?? 0) : 0;
            $entityAffected = (string) ($row->entity_affected ?? $row->entity_name ?? '');
            $entityId = (string) ($row->entity_id ?? '');
            $oldRaw = $row->old_value ?? null;
            $newRaw = $row->new_value ?? null;
            $createdAtStr = (string) $row->created_at;

            $status = 'unsealed';
            if ($hash !== '') {
                $expected = $this->computeHash(
                    $prevHash,
                    $seq,
                    (string) $row->id,
                    $createdAtStr,
                    $row->user_id ? (string) $row->user_id : null,
                    (string) $row->action,
                    $entityAffected,
                    $entityId,
                    is_string($oldRaw) ? $oldRaw : ($oldRaw !== null ? json_encode($oldRaw) : null),
                    is_string($newRaw) ? $newRaw : ($newRaw !== null ? json_encode($newRaw) : null),
                    $row->ip_address ? (string) $row->ip_address : null,
                );
                $status = hash_equals($expected, $hash) ? 'valid' : 'invalid';
                $prevHash = $hash;
            }

            $actorName = $row->actor_name ?? ($row->user_id ? (string) $row->user_id : 'Sistem');
            $actorRole = $row->actor_role ?? ($row->user_id ? 'Pengguna' : 'Sistem');

            $verified[] = [
                'id' => (string) $row->id,
                'seq' => $seq,
                'occurredAt' => \Carbon\CarbonImmutable::parse($createdAtStr)->toIso8601String(),
                'actor' => [
                    'name' => (string) $actorName,
                    'role' => (string) $actorRole,
                ],
                'event' => (string) $row->action,
                'entityAffected' => $entityAffected,
                'entityId' => $entityId,
                'resource' => trim($entityAffected . ($entityId !== '' ? ' #' . $entityId : '')),
                'oldValue' => is_string($oldRaw) ? json_decode($oldRaw, true) : $oldRaw,
                'newValue' => is_string($newRaw) ? json_decode($newRaw, true) : $newRaw,
                'ipAddress' => $row->ip_address ? (string) $row->ip_address : 'Sistem',
                'hash' => $hash,
                'integrityStatus' => $status,
            ];
        }

        // Return newest first for UI
        return array_reverse($verified);
    }

    private function computeHash(
        string $prevHash,
        int $seq,
        string $id,
        string $createdAtStr,
        ?string $userId,
        string $action,
        string $entityAffected,
        string $entityId,
        ?string $oldJson,
        ?string $newJson,
        ?string $ipAddress,
    ): string {
        $payload = implode('|', [
            $prevHash,
            (string) $seq,
            $id,
            $createdAtStr,
            (string) ($userId ?? ''),
            $action,
            $entityAffected,
            $entityId,
            (string) ($oldJson ?? ''),
            (string) ($newJson ?? ''),
            (string) ($ipAddress ?? ''),
        ]);

        $key = (string) config('app.key', 'ksdas-audit-key');

        return hash_hmac('sha256', $payload, $key);
    }
}
