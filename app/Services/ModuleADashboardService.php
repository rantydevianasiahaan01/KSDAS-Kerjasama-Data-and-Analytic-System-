<?php

namespace App\Services;

use App\Models\CommentModel;
use App\Services\ModulC\AcademicYearService;
use App\Services\ModulC\AmiService;
use App\Services\ModulC\NaskahCommentService;
use App\Support\MitraWilayahResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ModuleADashboardService
{
    /**
     * Tabel naskah mengikuti rancangan Modul B (status Draft/Aktif/Nonaktif).
     * ASUMSI A2 (menunggu konfirmasi Modul A): "valid" = sudah terbit (Aktif/Nonaktif),
     * "menunggu" = Draft, "ditolak" tidak ada di Modul B (selalu 0).
     */
    private const NASKAH_TERBIT = ['Aktif', 'Nonaktif'];

    /** Jumlah notifikasi terbaru di lonceng (di luar komentar yang belum ditindaklanjuti). */
    private const NOTIFICATION_LIMIT = 20;

    private const CANONICAL_DOCUMENT_TYPES = [
        'MoU' => 'Memorandum of Understanding',
        'PKS' => 'Perjanjian Kerja Sama',
        'IA' => 'Implementation Agreement',
    ];

    private const INDONESIAN_SHORT_MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * @return array<string, mixed>
     */
    public function props(string $userId, string $name, string $role, bool $isAdmin): array
    {
        $today = CarbonImmutable::today();
        $expiresSoon = $today->addDays(30);
        $documents = $this->documentsFor($userId, $isAdmin);
        $spmi = $this->spmiSummary();

        $activeAgreements = 0;
        $expiredAgreements = 0;
        $activePics = 0;
        $expiringAgreements = 0;
        $totalDocuments = 0;
        $uploadedToday = 0;
        $uploadedThisMonth = 0;
        $pendingValidation = 0;
        $rejectedDocuments = 0;
        $validDocuments = 0;

        if ($documents !== null) {
            $active = (clone $documents)
                ->whereIn('status', self::NASKAH_TERBIT)
                ->whereDate('tgl_mulai', '<=', $today)
                ->where(function ($query) use ($today) {
                    $query->whereNull('tgl_berakhir')->orWhereDate('tgl_berakhir', '>=', $today);
                });

            $expired = (clone $documents)
                ->whereIn('status', self::NASKAH_TERBIT)
                ->whereDate('tgl_berakhir', '<', $today);

            $activeAgreements = (clone $active)->count();
            $expiredAgreements = (clone $expired)->count();
            $activePics = (clone $active)->whereNotNull('dibuat_oleh')->distinct('dibuat_oleh')->count('dibuat_oleh');
            if ($isAdmin) {
                $expiring = (clone $documents)
                    ->whereIn('status', self::NASKAH_TERBIT)
                    ->whereBetween('tgl_berakhir', [$today->toDateString(), $expiresSoon->toDateString()]);
                $expiringAgreements = (clone $expiring)->count();
            }

            $totalDocuments = (clone $documents)->count();
            $uploadedToday = (clone $documents)
                ->whereBetween('dibuat_pada', [
                    $today->startOfDay()->toDateTimeString(),
                    $today->endOfDay()->toDateTimeString(),
                ])
                ->count();
            $uploadedThisMonth = (clone $documents)
                ->where('dibuat_pada', '>=', $today->startOfMonth()->toDateTimeString())
                ->count();
            $pendingValidation = (clone $documents)->where('status', 'Draft')->count();
            $rejectedDocuments = 0; // Modul B tidak punya status ditolak.
            $validDocuments = (clone $documents)->whereIn('status', self::NASKAH_TERBIT)->count();
        }

        $stats = [
            'activeAgreements' => $activeAgreements,
            'expiredAgreements' => $expiredAgreements,
            'activePics' => $activePics,
            'totalDocuments' => $totalDocuments,
            'uploadedToday' => $uploadedToday,
            'uploadedThisMonth' => $uploadedThisMonth,
            'pendingValidation' => $pendingValidation,
            'rejectedDocuments' => $rejectedDocuments,
            'validDocuments' => $validDocuments,
            'totalFiles' => $this->countUploadedFiles($userId, $isAdmin),
            'totalPartners' => Schema::hasTable('mitra')
                ? DB::table('mitra')->where('aktif', true)->count()
                : 0,
            'totalActivities' => $this->countActivities(),
        ];

        if ($isAdmin) {
            $stats['expiringAgreements'] = $expiringAgreements;
        } else {
            $stats['amiAchievement'] = $spmi['amiAchievement'];
        }

        $reminders = $this->upcomingReminders($documents, $expiresSoon);

        $pendingComments = [];
        if ($isAdmin && Schema::hasTable('comments') && Schema::hasTable('naskah') && Schema::hasColumn('comments', 'naskah_id')) {
            $hasName = Schema::hasTable('users') && Schema::hasColumn('users', 'name');
            $hasKode = Schema::hasColumn('naskah', 'kode_dokumen');

            $pendingComments = DB::table('comments')
                ->join('naskah', 'naskah.id', '=', 'comments.naskah_id')
                ->leftJoin('users', 'users.id', '=', 'comments.user_id')
                ->whereIn('comments.status', ['MENUNGGU', 'DIBACA', 'BARU'])
                ->orderByDesc('comments.created_at')
                ->limit(10)
                ->get([
                    'comments.id',
                    'comments.content',
                    'comments.status',
                    'comments.created_at',
                    'naskah.id as naskah_id',
                    $hasKode ? 'naskah.kode_dokumen' : DB::raw('NULL as kode_dokumen'),
                    'naskah.judul as document_title',
                    'naskah.jenis as document_type',
                    $hasName ? 'users.name as author_name' : DB::raw('NULL as author_name'),
                    'users.email as author_email',
                ])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'documentId' => $c->kode_dokumen ?: (string) $c->naskah_id,
                    'naskahId' => (int) $c->naskah_id,
                    'documentTitle' => $c->document_title ?: ($c->kode_dokumen ?: "Naskah #{$c->naskah_id}"),
                    'documentType' => $c->document_type,
                    'authorName' => $c->author_name ?: ($c->author_email ? explode('@', $c->author_email)[0] : 'Pengguna'),
                    'message' => $c->content,
                    'status' => $c->status,
                    'createdAt' => $c->created_at,
                ])
                ->all();
        }
        $charts = $this->documentCharts($documents, $today, [
            'valid' => $validDocuments,
            'pending' => $pendingValidation,
            'rejected' => $rejectedDocuments,
        ]);

        $countsByCode = collect($charts['documentsByType'])
            ->mapWithKeys(fn (array $item) => [$item['code'] => $item['count']]);

        $documentFlow = [
            [
                'code' => 'MoU',
                'name' => self::CANONICAL_DOCUMENT_TYPES['MoU'],
                'count' => (int) ($countsByCode->get('MoU', 0)),
            ],
            [
                'code' => 'PKS',
                'name' => self::CANONICAL_DOCUMENT_TYPES['PKS'],
                'count' => (int) ($countsByCode->get('PKS', 0)),
            ],
            [
                'code' => 'IA',
                'name' => self::CANONICAL_DOCUMENT_TYPES['IA'],
                'count' => (int) ($countsByCode->get('IA', 0)),
            ],
        ];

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
            'charts' => $charts,
            'reminders' => $reminders,
            'remindersUpdatedAt' => now()->toIso8601String(),
            'documentFlow' => $documentFlow,
            'partnerRegions' => [],
            'partnerMap' => $map,
            'spmi' => $spmi,
            'pendingComments' => $pendingComments,
        ];
    }

    /**
     * @return array{tileUrl: string, attribution: string, markers: array<int, array<string, mixed>>, unmappedCount: int}
     */
    public function partnerMap(): array
    {
        if (! Schema::hasTable('mitra')) {
            return [
                'tileUrl' => (string) config('sdi.osm_tile_url'),
                'attribution' => (string) config('sdi.osm_attribution'),
                'markers' => [],
                'unmappedCount' => 0,
            ];
        }

        $today = now()->toDateString();
        $hasNaskah = Schema::hasTable('naskah');
        $hasProvinsi = Schema::hasTable('provinsi') && Schema::hasColumn('mitra', 'provinsi_kode');
        $hasLingkup = $hasProvinsi && Schema::hasColumn('provinsi', 'lingkup');

        $query = DB::table('mitra')
            ->where('mitra.aktif', true);

        if ($hasProvinsi) {
            $query->leftJoin('provinsi', 'provinsi.kode', '=', 'mitra.provinsi_kode')
                ->select([
                    'mitra.id as mitra_id',
                    'mitra.nama',
                    'mitra.alamat',
                    'mitra.negara',
                    'mitra.asal_mitra',
                    'mitra.provinsi_kode',
                    DB::raw('COALESCE(mitra.latitude, provinsi.latitude) as resolved_latitude'),
                    DB::raw('COALESCE(mitra.longitude, provinsi.longitude) as resolved_longitude'),
                    'provinsi.nama as provinsi_nama',
                    $hasLingkup ? 'provinsi.lingkup as provinsi_lingkup' : DB::raw('NULL as provinsi_lingkup'),
                ]);
        } else {
            $query->select([
                'mitra.id as mitra_id',
                'mitra.nama',
                'mitra.alamat',
                'mitra.negara',
                'mitra.asal_mitra',
                DB::raw('NULL as provinsi_kode'),
                'mitra.latitude as resolved_latitude',
                'mitra.longitude as resolved_longitude',
                DB::raw('NULL as provinsi_nama'),
                DB::raw('NULL as provinsi_lingkup'),
            ]);
        }

        if ($hasNaskah) {
            $query->selectSub(
                DB::table('naskah')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('naskah.mitra_id', 'mitra.id')
                    ->whereIn('status', self::NASKAH_TERBIT)
                    ->whereDate('tgl_mulai', '<=', $today)
                    ->where(function ($subQuery) use ($today) {
                        $subQuery->whereNull('tgl_berakhir')->orWhereDate('tgl_berakhir', '>=', $today);
                    }),
                'active_agreements',
            );
        } else {
            $query->selectRaw('0 as active_agreements');
        }

        $provincesCache = $hasProvinsi ? MitraWilayahResolver::loadProvinces() : [];
        $markers = [];
        $unmappedCount = 0;

        foreach ($query->orderBy('mitra.nama')->get() as $mitra) {
            $lat = $mitra->resolved_latitude;
            $lng = $mitra->resolved_longitude;
            $provNama = $mitra->provinsi_nama ?? null;
            $provLingkup = $mitra->provinsi_lingkup ?? null;

            // Fallback data lama: cocokkan teks alamat/negara ke tabel `provinsi` tanpa memalsukan pin.
            if (($lat === null || $lng === null) && $provincesCache !== []) {
                $matched = MitraWilayahResolver::resolve(
                    provinsiKode: $mitra->provinsi_kode ?? null,
                    alamat: $mitra->alamat ?? null,
                    negara: $mitra->negara ?? null,
                    asalMitra: $mitra->asal_mitra ?? null,
                    provinces: $provincesCache,
                );

                if ($matched !== null && isset($matched->latitude, $matched->longitude)) {
                    $lat = $matched->latitude;
                    $lng = $matched->longitude;
                    $provNama = $provNama ?: ($matched->nama ?? null);
                    $provLingkup = $provLingkup ?: ($matched->lingkup ?? null);
                }
            }

            if ($lat === null || $lng === null) {
                $unmappedCount++;
                continue;
            }

            $country = trim((string) ($mitra->negara ?? ''));
            $asal = trim((string) ($mitra->asal_mitra ?? ''));

            if ($provLingkup === 'internasional' || strcasecmp($asal, 'Internasional') === 0) {
                $isDomestic = false;
            } else {
                $isDomestic = $country === '' || strcasecmp($country, 'Indonesia') === 0;
            }

            $resolvedCountry = $isDomestic
                ? 'Indonesia'
                : ($country !== '' ? $country : ($provNama ?: 'Luar Negeri'));

            $address = $mitra->alamat ?: ($provNama
                ? ($isDomestic ? 'Provinsi ' . $provNama : $provNama)
                : null);

            $markers[] = [
                'id' => $mitra->mitra_id,
                'name' => $mitra->nama,
                'address' => $address,
                'country' => $resolvedCountry,
                'provinceName' => $isDomestic ? ($provNama ?: null) : null,
                'scope' => $isDomestic ? 'indonesia' : 'international',
                'lingkup' => $isDomestic ? 'nasional' : 'internasional',
                'lingkupLabel' => $isDomestic ? 'Nasional' : 'Internasional',
                'latitude' => (float) $lat,
                'longitude' => (float) $lng,
                'activeAgreements' => (int) $mitra->active_agreements,
            ];
        }

        return [
            'tileUrl' => (string) config('sdi.osm_tile_url'),
            'attribution' => (string) config('sdi.osm_attribution'),
            'markers' => $markers,
            'unmappedCount' => $unmappedCount,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function auditEntries(): array
    {
        if (! Schema::hasTable('audit_logs')) {
            return [];
        }

        $entityColumn = Schema::hasColumn('audit_logs', 'entity_name')
            ? 'audit_logs.entity_name'
            : 'audit_logs.entity_affected';

        $query = DB::table('audit_logs');
        $hasUsers = Schema::hasTable('users');
        $hasRoles = Schema::hasTable('roles');

        if ($hasUsers) {
            $query->leftJoin('users', 'users.id', '=', 'audit_logs.user_id');
            if ($hasRoles && Schema::hasColumn('users', 'role_id')) {
                $query->leftJoin('roles', 'roles.id', '=', 'users.role_id');
            }
        }

        $selects = [
            'audit_logs.id',
            'audit_logs.created_at',
            'audit_logs.ip_address',
            'audit_logs.action',
            DB::raw("{$entityColumn} as entity_name"),
            'audit_logs.entity_id',
        ];
        $selects[] = $hasUsers ? 'users.email' : DB::raw('NULL as email');
        $selects[] = ($hasUsers && $hasRoles && Schema::hasColumn('users', 'role_id'))
            ? 'roles.name as role_name'
            : DB::raw('NULL as role_name');

        return $query
            ->orderByDesc('audit_logs.created_at')
            ->limit(100)
            ->get($selects)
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
    public function notificationsForUser(string $userId): array
    {
        return $this->notificationsFor($userId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function notificationsFor(string $userId): array
    {
        if (! Schema::hasTable('notifications') || ! Str::isUuid($userId)) {
            return [];
        }

        // comment_id & naskah_id: dipakai lonceng untuk notifikasi komentar ketidaksesuaian Modul C (US-5.4).
        $columns = ['id', 'title', 'message', 'type', 'is_read', 'created_at'];
        $hasCommentId = Schema::hasColumn('notifications', 'comment_id');
        $hasNaskahId = Schema::hasColumn('notifications', 'naskah_id');
        if ($hasCommentId) {
            $columns[] = 'comment_id';
        }
        if ($hasNaskahId) {
            $columns[] = 'naskah_id';
        }

        // Audit N8: notifikasi "komentar baru" yang komentarnya belum ditindaklanjuti selalu dimuat, berapa pun umurnya,
        // agar admin tidak kehilangan tombol tindak lanjut; sisanya diisi notifikasi terbaru sampai NOTIFICATION_LIMIT.
        $pinned = collect();
        if ($hasCommentId && Schema::hasTable('comments')) {
            $pinned = DB::table('notifications')
                ->where('user_id', $userId)
                ->where('type', NaskahCommentService::NOTIFY_NEW)
                ->whereIn('comment_id', DB::table('comments')->select('id')->whereIn('status', CommentModel::OPEN_STATUSES))
                ->get($columns);
        }

        $latest = collect();
        $remaining = self::NOTIFICATION_LIMIT - $pinned->count();
        if ($remaining > 0) {
            $latest = DB::table('notifications')
                ->where('user_id', $userId)
                ->when($pinned->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $pinned->pluck('id')->all()))
                ->orderByDesc('created_at')
                ->limit($remaining)
                ->get($columns);
        }

        $rows = $pinned->concat($latest)
            ->sortByDesc('created_at')
            ->values();

        $commentsById = collect();
        if ($hasCommentId && Schema::hasTable('comments')) {
            $commentIds = $rows->pluck('comment_id')->filter()->unique()->values()->all();
            if ($commentIds !== []) {
                $commentCols = ['comments.id', 'comments.naskah_id', 'comments.user_id', 'comments.status'];
                if (Schema::hasColumn('comments', 'bagian_naskah')) {
                    $commentCols[] = 'comments.bagian_naskah';
                }
                if (Schema::hasColumn('comments', 'jenis_ketidaksesuaian')) {
                    $commentCols[] = 'comments.jenis_ketidaksesuaian';
                }
                if (Schema::hasColumn('comments', 'reply_message')) {
                    $commentCols[] = 'comments.reply_message';
                }
                if (Schema::hasColumn('comments', 'ditindaklanjuti_oleh')) {
                    $commentCols[] = 'comments.ditindaklanjuti_oleh';
                }
                $hasUsers = Schema::hasTable('users');
                $query = DB::table('comments')->whereIn('comments.id', $commentIds);
                if ($hasUsers) {
                    $query->leftJoin('users as reporter', 'reporter.id', '=', 'comments.user_id');
                    $commentCols[] = Schema::hasColumn('users', 'name') ? 'reporter.name as reporter_name' : DB::raw('NULL as reporter_name');
                    $commentCols[] = 'reporter.email as reporter_email';
                    if (Schema::hasColumn('comments', 'ditindaklanjuti_oleh')) {
                        $query->leftJoin('users as handler', 'handler.id', '=', 'comments.ditindaklanjuti_oleh');
                        $commentCols[] = Schema::hasColumn('users', 'name') ? 'handler.name as handler_name' : DB::raw('NULL as handler_name');
                    }
                }
                $commentsById = $query->get($commentCols)->keyBy('id');
            }
        }

        $naskahById = collect();
        if (Schema::hasTable('naskah')) {
            $naskahIds = $rows
                ->map(function ($row) use ($commentsById) {
                    $comment = ! empty($row->comment_id) ? $commentsById->get($row->comment_id) : null;

                    return $row->naskah_id ?? ($comment->naskah_id ?? null);
                })
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($naskahIds !== []) {
                $naskahById = DB::table('naskah')
                    ->whereIn('id', $naskahIds)
                    ->get(['id', 'jenis', 'judul', 'kode_dokumen'])
                    ->keyBy('id');
            }
        }

        return $rows
            ->map(function ($item) use ($userId, $commentsById, $naskahById) {
                $comment = ! empty($item->comment_id) ? $commentsById->get($item->comment_id) : null;
                $naskahId = $item->naskah_id ?? ($comment->naskah_id ?? null);
                $naskah = $naskahId !== null ? $naskahById->get((int) $naskahId) : null;
                $naskahJenis = $naskah ? strtolower((string) $naskah->jenis) : null;
                $validJenis = in_array($naskahJenis, ['mou', 'pks', 'ia'], true) ? $naskahJenis : null;

                $href = null;
                if ($validJenis !== null && $naskahId !== null) {
                    if (in_array($item->type, ['KOMENTAR_DITINDAKLANJUTI', 'KOMENTAR_DIBACA', 'REPLY_COMMENT'], true)) {
                        $query = ['naskah' => (int) $naskahId];
                        if (! empty($item->comment_id)) {
                            $query['komentar'] = (string) $item->comment_id;
                        }
                        $href = '/'.$validJenis.'?'.http_build_query($query).'#komentar-naskah';
                    } elseif (in_array($item->type, ['KOMENTAR_BARU', 'NEW_COMMENT'], true)) {
                        $href = '/admin/'.$validJenis.'/'.(int) $naskahId;
                    }
                }

                $actorName = 'Sistem';
                if (in_array($item->type, ['KOMENTAR_BARU', 'NEW_COMMENT'], true) && $comment) {
                    $actorName = trim((string) ($comment->reporter_name ?: $comment->reporter_email ?: 'Pengguna'));
                } elseif (in_array($item->type, ['KOMENTAR_DITINDAKLANJUTI', 'KOMENTAR_DIBACA', 'REPLY_COMMENT'], true)) {
                    $actorName = trim((string) ($comment->handler_name ?? '')) ?: 'Admin Kerja Sama';
                }

                return [
                    'id' => $item->id,
                    'type' => $item->type,
                    'commentId' => $item->comment_id ?? null,
                    'naskahId' => $naskahId !== null ? (int) $naskahId : null,
                    'naskahJenis' => $validJenis,
                    'naskahTitle' => $naskah ? ($naskah->judul ?: ($naskah->kode_dokumen ?: "Naskah #{$naskah->id}")) : null,
                    'bagian' => $comment->bagian_naskah ?? null,
                    'jenisKetidaksesuaian' => $comment->jenis_ketidaksesuaian ?? null,
                    'commentStatus' => $comment->status ?? null,
                    'replyMessage' => $comment->reply_message ?? null,
                    'href' => $href,
                    'actor' => ['id' => $userId, 'name' => $actorName],
                    'action' => match ($item->type) {
                        'agreement_expiring', 'REMINDER_H30' => 'memberi pengingat untuk',
                        'NEW_COMMENT' => 'mengomentari',
                        'REPLY_COMMENT' => 'menanggapi komentar pada',
                        'KOMENTAR_BARU' => 'melaporkan ketidaksesuaian:',
                        'KOMENTAR_DIBACA' => 'membaca komentar:',
                        'KOMENTAR_DITINDAKLANJUTI' => 'menindaklanjuti komentar:',
                        default => $item->type,
                    },
                    'target' => $item->title,
                    'excerpt' => $item->message,
                    'createdAt' => $item->created_at,
                    'read' => (bool) $item->is_read,
                    'persisted' => true,
                ];
            })
            ->all();
    }

    private function documentsFor(string $userId, bool $isAdmin): ?Builder
    {
        if (! Schema::hasTable('naskah')) {
            return null;
        }

        $query = DB::table('naskah');
        if (! $isAdmin) {
            if (Schema::hasTable('pengguna') && Schema::hasColumn('pengguna', 'user_id')) {
                $query->whereIn('naskah.dibuat_oleh', function ($sub) use ($userId) {
                    $sub->select('id')->from('pengguna')->where('user_id', $userId);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }

    private function countUploadedFiles(string $userId, bool $isAdmin): int
    {
        $docs = $this->documentsFor($userId, $isAdmin);
        if ($docs !== null && Schema::hasColumn('naskah', 'berkas_pdf_path')) {
            return (clone $docs)
                ->whereNotNull('berkas_pdf_path')
                ->where('berkas_pdf_path', '<>', '')
                ->count();
        }

        return 0;
    }

    private function countActivities(): int
    {
        return Schema::hasTable('benefits')
            ? DB::table('benefits')->count()
            : 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function upcomingReminders(?Builder $documents, CarbonImmutable $expiresSoon): array
    {
        if ($documents === null || ! Schema::hasTable('mitra')) {
            return [];
        }

        // PIC = pembuat naskah di tabel pengguna Modul B (ASUMSI A3).
        $hasPengguna = Schema::hasTable('pengguna');
        $query = (clone $documents)
            ->join('mitra', 'mitra.id', '=', 'naskah.mitra_id');

        if ($hasPengguna) {
            $query->leftJoin('pengguna', 'pengguna.id', '=', 'naskah.dibuat_oleh');
        }

        $selects = [
            'naskah.id',
            'naskah.judul',
            'naskah.jenis',
            'naskah.tgl_berakhir',
            $hasPengguna ? 'pengguna.nama as pic_name' : DB::raw('NULL as pic_name'),
        ];

        return $query
            ->whereIn('naskah.status', self::NASKAH_TERBIT)
            ->whereNotNull('naskah.tgl_berakhir')
            ->whereDate('naskah.tgl_berakhir', '<=', $expiresSoon)
            ->orderBy('naskah.tgl_berakhir')
            ->limit(5)
            ->get($selects)
            ->map(fn ($item) => [
                'id' => $item->id,
                'title' => trim($item->jenis.' '.$item->judul),
                'endDate' => $item->tgl_berakhir,
                'picName' => $item->pic_name ?: null,
            ])
            ->all();
    }

    /**
     * @param  array{valid: int, pending: int, rejected: int}  $validationSummary
     * @return array{
     *     dailyUploads: array<int, array{date: string, label: string, total: int, valid: int}>,
     *     documentsByType: array<int, array{code: string, label: string, count: int}>,
     *     monthlyDocuments: array<int, array{month: string, label: string, total: int, valid: int}>,
     *     validationSummary: array{valid: int, pending: int, rejected: int}
     * }
     */
    private function documentCharts(?Builder $documents, CarbonImmutable $today, array $validationSummary): array
    {
        $start14Days = $today->subDays(13)->startOfDay();
        $start6Months = $today->startOfMonth()->subMonths(5);

        $dailyBuckets = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $today->subDays($i);
            $key = $day->toDateString();
            $monthShort = self::INDONESIAN_SHORT_MONTHS[$day->month] ?? $day->format('M');
            $dailyBuckets[$key] = [
                'date' => $key,
                'label' => $day->format('d').' '.$monthShort,
                'total' => 0,
                'valid' => 0,
            ];
        }

        $monthlyBuckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $today->startOfMonth()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $monthShort = self::INDONESIAN_SHORT_MONTHS[$monthDate->month] ?? $monthDate->format('M');
            $monthlyBuckets[$key] = [
                'month' => $key,
                'label' => $monthShort.' '.$monthDate->format('Y'),
                'total' => 0,
                'valid' => 0,
            ];
        }

        $typeCounts = [];
        foreach (self::CANONICAL_DOCUMENT_TYPES as $code => $label) {
            $typeCounts[$code] = [
                'code' => $code,
                'label' => $label,
                'count' => 0,
            ];
        }

        $canonicalLookup = [];
        foreach (array_keys(self::CANONICAL_DOCUMENT_TYPES) as $code) {
            $canonicalLookup[strtolower($code)] = $code;
        }

        if ($documents !== null) {
            $rangeStart = $start6Months->lt($start14Days) ? $start6Months : $start14Days;
            $recentRows = (clone $documents)
                ->whereNotNull('dibuat_pada')
                ->where('dibuat_pada', '>=', $rangeStart->toDateTimeString())
                ->get(['dibuat_pada', 'status']);

            foreach ($recentRows as $row) {
                $timestamp = CarbonImmutable::parse($row->dibuat_pada);
                $dayKey = $timestamp->toDateString();
                $monthKey = $timestamp->format('Y-m');
                $isValid = in_array($row->status, self::NASKAH_TERBIT, true);

                if (isset($dailyBuckets[$dayKey])) {
                    $dailyBuckets[$dayKey]['total']++;
                    if ($isValid) {
                        $dailyBuckets[$dayKey]['valid']++;
                    }
                }

                if (isset($monthlyBuckets[$monthKey])) {
                    $monthlyBuckets[$monthKey]['total']++;
                    if ($isValid) {
                        $monthlyBuckets[$monthKey]['valid']++;
                    }
                }
            }

            $groupedTypes = (clone $documents)
                ->whereNotNull('jenis')
                ->selectRaw('jenis, COUNT(*) as total')
                ->groupBy('jenis')
                ->get();

            foreach ($groupedTypes as $row) {
                $rawCode = trim((string) $row->jenis);
                if ($rawCode === '') {
                    continue;
                }

                $canonical = $canonicalLookup[strtolower($rawCode)] ?? $rawCode;
                if (! isset($typeCounts[$canonical])) {
                    $typeCounts[$canonical] = [
                        'code' => $canonical,
                        'label' => $canonical,
                        'count' => 0,
                    ];
                }
                $typeCounts[$canonical]['count'] += (int) $row->total;
            }
        }

        return [
            'dailyUploads' => array_values($dailyBuckets),
            'documentsByType' => array_values($typeCounts),
            'monthlyDocuments' => array_values($monthlyBuckets),
            'validationSummary' => $validationSummary,
        ];
    }

    /**
     * Capaian AMI institusi pada tahun akademik berjalan (temuan C2): indikator yang memenuhi target
     * (is_tercapai) dibagi semua indikator. Nilai > 0 belum tentu tercapai, dan hasil per prodi tidak digabung.
     * Tahun berjalan ditentukan sama seperti halaman SPMI & AMI Modul C.
     *
     * @return array{
     *     amiAchievement: float,
     *     standardsMet: int,
     *     standardsTotal: int,
     *     openFindings: int,
     *     findingSeverity: string,
     *     nextEvaluationDate: string|null,
     *     detailHref: string
     * }
     */
    private function spmiSummary(): array
    {
        $hasIndicators = Schema::hasTable('ami_indicators');
        $hasResults = Schema::hasTable('ami_results');
        $hasAcademicYears = Schema::hasTable('academic_years');

        $currentYear = $hasAcademicYears
            ? DB::table('academic_years')->where('id', app(AcademicYearService::class)->currentId())->first()
            : null;

        if (! $hasIndicators || ! $hasResults) {
            return [
                'amiAchievement' => 0.0,
                'standardsMet' => 0,
                'standardsTotal' => 0,
                'openFindings' => 0,
                'findingSeverity' => 'Belum ada data',
                'nextEvaluationDate' => $currentYear->end_date ?? null,
                'detailHref' => '/admin/analisis',
            ];
        }

        $standardsTotal = (int) DB::table('ami_indicators')->count();

        $resultsQuery = DB::table('ami_results')
            ->where('lingkup_data', AmiService::INSTITUSI)
            ->where('academic_year_id', $currentYear?->id);

        $hasResultsRows = (clone $resultsQuery)->exists();
        $standardsMet = (clone $resultsQuery)->where('is_tercapai', true)->count();

        $amiAchievement = ($hasResultsRows && $standardsTotal > 0)
            ? round(($standardsMet / $standardsTotal) * 100, 1)
            : 0.0;

        $openFindings = ($hasResultsRows && $standardsTotal > 0)
            ? max(0, $standardsTotal - $standardsMet)
            : 0;

        $findingSeverity = ! $hasResultsRows
            ? 'Belum ada data'
            : ($openFindings > 0 ? 'Perlu Tindak Lanjut' : 'Terpenuhi');

        return [
            'amiAchievement' => $amiAchievement,
            'standardsMet' => $standardsMet,
            'standardsTotal' => $standardsTotal,
            'openFindings' => $openFindings,
            'findingSeverity' => $findingSeverity,
            'nextEvaluationDate' => $currentYear->end_date ?? null,
            'detailHref' => '/admin/analisis',
        ];
    }
}
