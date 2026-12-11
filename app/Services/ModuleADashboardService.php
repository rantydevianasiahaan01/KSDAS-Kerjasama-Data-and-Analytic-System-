<?php

namespace App\Services;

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

            $expiring = (clone $documents)
                ->whereIn('status', self::NASKAH_TERBIT)
                ->whereBetween('tgl_berakhir', [$today->toDateString(), $expiresSoon->toDateString()]);

            $activeAgreements = (clone $active)->count();
            $expiredAgreements = (clone $expired)->count();
            $activePics = (clone $active)->whereNotNull('dibuat_oleh')->distinct('dibuat_oleh')->count('dibuat_oleh');
            $expiringAgreements = (clone $expiring)->count();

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
            'expiringAgreements' => $expiringAgreements,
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
            'totalActivities' => Schema::hasTable('kegiatan')
                ? DB::table('kegiatan')->where('aktif', true)->count()
                : 0,
        ];

        if (! $isAdmin) {
            $stats['amiAchievement'] = $spmi['amiAchievement'];
        }

        $reminders = $this->upcomingReminders($documents, $expiresSoon);
        if ($reminders === [] && Schema::hasTable('documents')) {
            $reminders = DB::table('documents')
                ->whereBetween('end_date', [$today->toDateString(), $expiresSoon->toDateString()])
                ->orderBy('end_date')
                ->limit(8)
                ->get(['id', 'title', 'type', 'partner_name', 'end_date'])
                ->map(fn ($d) => [
                    'id' => $d->id,
                    'title' => "{$d->type} — {$d->title}",
                    'partner' => $d->partner_name,
                    'expiresAt' => $d->end_date,
                    'daysLeft' => $today->diffInDays(CarbonImmutable::parse($d->end_date), false),
                ])
                ->all();
        }

        $pendingComments = [];
        if ($isAdmin && Schema::hasTable('document_comments') && Schema::hasTable('documents')) {
            $pendingComments = DB::table('document_comments')
                ->join('documents', 'documents.id', '=', 'document_comments.document_id')
                ->leftJoin('users', 'users.id', '=', 'document_comments.user_id')
                ->whereRaw('UPPER(document_comments.status) = ?', ['BELUM'])
                ->orderByDesc('document_comments.created_at')
                ->limit(10)
                ->get([
                    'document_comments.id',
                    'document_comments.message',
                    'document_comments.created_at',
                    'documents.id as document_id',
                    'documents.title as document_title',
                    'documents.type as document_type',
                    'users.name as author_name',
                ])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'documentId' => $c->document_id,
                    'documentTitle' => $c->document_title,
                    'documentType' => $c->document_type,
                    'authorName' => $c->author_name ?? 'Pengguna',
                    'message' => $c->message,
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
     * @return array{tileUrl: string, attribution: string, markers: array<int, array<string, mixed>>}
     */
    public function partnerMap(): array
    {
        if (! Schema::hasTable('mitra')) {
            return [
                'tileUrl' => (string) config('sdi.osm_tile_url'),
                'attribution' => (string) config('sdi.osm_attribution'),
                'markers' => [],
            ];
        }

        $today = now()->toDateString();
        $hasNaskah = Schema::hasTable('naskah');
        $hasProvinsi = Schema::hasTable('provinsi') && Schema::hasColumn('mitra', 'provinsi_kode');

        $query = DB::table('mitra')
            ->where('mitra.aktif', true);

        if ($hasProvinsi) {
            $query->leftJoin('provinsi', 'provinsi.kode', '=', 'mitra.provinsi_kode')
                ->where(function ($q) {
                    $q->where(function ($coords) {
                        $coords->whereNotNull('mitra.latitude')->whereNotNull('mitra.longitude');
                    })->orWhere(function ($provCoords) {
                        $provCoords->whereNotNull('provinsi.latitude')->whereNotNull('provinsi.longitude');
                    });
                })
                ->select([
                    'mitra.id as mitra_id',
                    'mitra.nama',
                    'mitra.alamat',
                    'mitra.negara',
                    DB::raw('COALESCE(mitra.latitude, provinsi.latitude) as resolved_latitude'),
                    DB::raw('COALESCE(mitra.longitude, provinsi.longitude) as resolved_longitude'),
                    'provinsi.nama as provinsi_nama',
                ]);
        } else {
            $query->whereNotNull('mitra.latitude')
                ->whereNotNull('mitra.longitude')
                ->select([
                    'mitra.id as mitra_id',
                    'mitra.nama',
                    'mitra.alamat',
                    'mitra.negara',
                    'mitra.latitude as resolved_latitude',
                    'mitra.longitude as resolved_longitude',
                    DB::raw('NULL as provinsi_nama'),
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

        $markers = $query
            ->orderBy('mitra.nama')
            ->get()
            ->map(function ($mitra) {
                $country = trim((string) ($mitra->negara ?? ''));
                $isDomestic = $country === '' || strcasecmp($country, 'Indonesia') === 0;
                $address = $mitra->alamat ?: ($mitra->provinsi_nama ? 'Provinsi ' . $mitra->provinsi_nama : null);

                return [
                    'id' => $mitra->mitra_id,
                    'name' => $mitra->nama,
                    'address' => $address,
                    'country' => $country ?: 'Indonesia',
                    'scope' => $isDomestic ? 'indonesia' : 'international',
                    'latitude' => (float) $mitra->resolved_latitude,
                    'longitude' => (float) $mitra->resolved_longitude,
                    'activeAgreements' => (int) $mitra->active_agreements,
                ];
            })
            ->all();

        if (Schema::hasTable('provinces') && Schema::hasTable('partnerships')) {
            $activeByProvince = DB::table('partnerships')
                ->where('is_active', true)
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC')
                ->get(['province_id', 'institution_name', 'expiry_date', 'expiry_note'])
                ->groupBy('province_id');

            $provinceMarkers = DB::table('provinces')
                ->whereIn('id', $activeByProvince->keys())
                ->orderBy('name')
                ->get(['id', 'name', 'latitude', 'longitude'])
                ->map(function ($prov) use ($activeByProvince) {
                    $list = ($activeByProvince->get($prov->id) ?? collect())->map(function ($p) {
                        $label = $p->expiry_date
                            ? \Carbon\CarbonImmutable::parse($p->expiry_date)->format('Y')
                            : ($p->expiry_note ?: '-');

                        return [
                            'institution' => $p->institution_name,
                            'expiry_label' => $label,
                        ];
                    })->values()->all();

                    return [
                        'id' => 'prov-' . $prov->id,
                        'name' => $prov->name,
                        'address' => 'Provinsi ' . $prov->name,
                        'country' => $prov->name,
                        'scope' => 'indonesia',
                        'latitude' => (float) $prov->latitude,
                        'longitude' => (float) $prov->longitude,
                        'activeAgreements' => count($list),
                        'partnerships' => $list,
                    ];
                })
                ->all();

            if ($markers === []) {
                $markers = $provinceMarkers;
            }
        }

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
    private function notificationsFor(string $userId): array
    {
        if (! Schema::hasTable('notifications') || ! Str::isUuid($userId)) {
            return [];
        }

        // comment_id: dipakai lonceng untuk notifikasi komentar ketidaksesuaian Modul C (US-5.4).
        $columns = ['id', 'title', 'message', 'type', 'is_read', 'created_at'];
        if (Schema::hasColumn('notifications', 'comment_id')) {
            $columns[] = 'comment_id';
        }

        return DB::table('notifications')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get($columns)
            ->map(fn ($item) => [
                'id' => $item->id,
                'type' => $item->type,
                'commentId' => $item->comment_id ?? null,
                'actor' => ['id' => $userId, 'name' => 'Sistem'],
                'action' => match ($item->type) {
                    'agreement_expiring', 'REMINDER_H30' => 'memberi pengingat untuk',
                    'NEW_COMMENT' => 'mengomentari',
                    'REPLY_COMMENT' => 'menanggapi komentar pada',
                    // Modul C (US-5.4). ASUMSI teks: belum ada di desain.
                    'KOMENTAR_BARU', 'KOMENTAR_DIBACA', 'KOMENTAR_DITINDAKLANJUTI' => 'memberi tahu:',
                    default => $item->type,
                },
                'target' => $item->title,
                'excerpt' => $item->message,
                'createdAt' => $item->created_at,
                'read' => (bool) $item->is_read,
                'persisted' => true,
            ])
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
        if (! Schema::hasTable('berkas')) {
            return 0;
        }

        $query = DB::table('berkas')->where('status_unggah', 'sukses');
        if (! $isAdmin) {
            // ASUMSI A3 (lihat documentsFor): berkas milik pengguna belum bisa dicocokkan.
            return 0;
        }

        return $query->count();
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
            ? DB::table('academic_years')->where('is_current', true)->first()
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

        $resultsQuery = DB::table('ami_results');
        if ($currentYear) {
            $resultsQuery->where('academic_year_id', $currentYear->id);
        }

        $hasResultsRows = (clone $resultsQuery)->exists();
        $standardsMet = $hasResultsRows
            ? (int) (clone $resultsQuery)->where('value', '>', 0)->distinct('indicator_id')->count('indicator_id')
            : 0;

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
