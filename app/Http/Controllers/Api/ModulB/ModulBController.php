<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Models\ModulB\Naskah;
use App\Services\DocumentModuleAService;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ModulBController extends Controller
{
    protected function success(
        mixed $data = null,
        string $message = 'Berhasil',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => (object) $meta,
        ], $status);
    }

    protected function paginated(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        string $message = 'Berhasil'
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceClass::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    protected function error(
        string $message,
        int $status = 422,
        array $errors = []
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
            'data' => null,
            'meta' => (object) [],
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * Normalisasi parameter per_page:
     * - Jika kosong atau bukan bilangan bulat (mis. per_page=abc, BUG-007), kembalikan nilai bawaan ($default).
     * - Jika bilangan bulat, batasi pada rentang 1..$max (menjaga TC-CARI-10..12 tetap sesuai).
     */
    protected function resolvePerPage(Request $request, int $default = 15, int $max = 100): int
    {
        $raw = $request->query('per_page');
        if ($raw === null || $raw === '' || (! is_string($raw) && ! is_int($raw))) {
            return $default;
        }

        $str = trim((string) $raw);
        if (preg_match('/^-?\d+$/', $str) !== 1) {
            return $default;
        }

        return max(1, min($max, (int) $str));
    }

    /**
     * Escape karakter wildcard SQL LIKE/ILIKE (%, _, \) agar dicari sebagai karakter literal (BUG-006).
     */
    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /** Respons 403 bila pengguna login tidak boleh mengunduh berkas naskah ini, selain itu null. */
    protected function tolakUnduhan(Request $request, Naskah $naskah): ?JsonResponse
    {
        $auth = $request->attributes->get('auth');
        $doc = (object) ['id' => $naskah->id, 'type' => $naskah->jenis, 'status' => $naskah->status];

        if (app(DocumentModuleAService::class)->canDownload($doc, 'pdf', $auth)) {
            return null;
        }

        return $this->error('Anda tidak memiliki hak untuk melihat atau mengunduh berkas naskah ini.', 403);
    }
}
