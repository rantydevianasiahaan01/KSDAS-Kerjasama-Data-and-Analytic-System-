<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Services\GuideService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Panduan & SOP: kelola panduan (admin) dan unduh lampiran (semua yang login).
 * Tambah/ubah dikirim sebagai multipart agar lampiran PDF tersimpan bersama isinya
 * (ubah memakai POST + _method=PUT karena PHP tidak membaca berkas pada PUT).
 */
class GuideController extends Controller
{
    private const MAX_FILE_KB = 10240;

    public function store(Request $request, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validated($request, ['status' => 'nullable|string|in:Active,Archived']);

        return response()->json([
            'status' => 'success',
            'guides' => $service->createGuide($validated, $request->file('file'), $this->actorId($request), $request->ip()),
        ], 201);
    }

    public function update(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $validated = $this->validated($request, [
            'remove_attachments' => 'nullable|array',
            'remove_attachments.*' => 'integer',
        ]);

        return response()->json([
            'status' => 'success',
            'guides' => $service->updateGuide(
                $id,
                $validated,
                $request->file('file'),
                array_map('intval', $validated['remove_attachments'] ?? []),
                $this->actorId($request),
                $request->ip(),
            ),
        ]);
    }

    public function toggleStatus(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate(['status' => 'nullable|string|in:Active,Archived']);

        return response()->json([
            'status' => 'success',
            'guides' => $service->toggleStatus($id, $validated['status'] ?? null, $this->actorId($request), $request->ip()),
        ]);
    }

    public function destroy(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'status' => 'success',
            'guides' => $service->deleteGuide($id, $this->actorId($request), $request->ip()),
        ]);
    }

    /** User hanya dapat mengunduh lampiran panduan yang tampil di halamannya (aktif, bukan Admin Biro). */
    public function downloadAttachment(Request $request, int $attachmentId, GuideService $service)
    {
        $attachment = $service->findAttachment($attachmentId, $this->isAdmin($request));
        abort_unless($attachment !== null, 404, 'Lampiran tidak ditemukan.');
        abort_unless($attachment->file_url && Storage::disk('local')->exists($attachment->file_url), 404, 'Berkas lampiran tidak ditemukan di server.');

        return Storage::disk('local')->download($attachment->file_url, $attachment->file_name);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $extra): array
    {
        return $request->validate([
            'title' => 'required|string|max:200',
            'audience' => ['required', 'string', Rule::in(GuideService::AUDIENCES)],
            'summary' => 'required|string|max:255',
            'content' => 'required|string|max:20000',
            'file' => 'nullable|file|mimes:pdf|max:'.self::MAX_FILE_KB,
            ...$extra,
        ], [
            'title.required' => 'Judul panduan wajib diisi.',
            'title.max' => 'Judul panduan maksimal 200 karakter.',
            'audience.required' => 'Pilih sasaran pengguna.',
            'audience.in' => 'Sasaran pengguna tidak dikenal.',
            'summary.required' => 'Ringkasan singkat wajib diisi.',
            'summary.max' => 'Ringkasan singkat maksimal 255 karakter.',
            'content.required' => 'Langkah-langkah panduan wajib diisi.',
            'content.max' => 'Langkah-langkah panduan maksimal 20.000 karakter.',
            'file.mimes' => 'Lampiran harus berupa berkas PDF.',
            'file.max' => 'Ukuran lampiran maksimal 10 MB.',
            'file.uploaded' => 'Lampiran gagal diunggah. Ukurannya mungkin melebihi batas server.',
        ]);
    }

    private function actorId(Request $request): ?string
    {
        return $request->attributes->get('auth')->id ?? null;
    }

    private function isAdmin(Request $request): bool
    {
        $auth = $request->attributes->get('auth');

        return ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($this->isAdmin($request), 403, 'Hanya Admin yang dapat mengelola panduan.');
    }
}
