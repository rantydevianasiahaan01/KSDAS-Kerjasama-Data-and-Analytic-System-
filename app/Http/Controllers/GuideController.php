<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Services\GuideService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class GuideController extends Controller
{
    public function store(Request $request, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            ...$this->guideRules(),
            'status' => 'nullable|string|in:Active,Archived',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->createGuide($validated, $request->file('file'), $auth->id ?? null, $request->ip()),
        ], 201);
    }

    public function update(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            ...$this->guideRules(),
            'remove_attachment' => 'nullable|boolean',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->updateGuide(
                $id,
                $validated,
                $request->file('file'),
                $request->boolean('remove_attachment'),
                $auth->id ?? null,
                $request->ip(),
            ),
        ]);
    }
    public function toggleStatus(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->toggleStatus($id, $auth->id ?? null, $request->ip()),
        ]);
    }

    public function destroy(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->deleteGuide($id, $auth->id ?? null, $request->ip()),
        ]);
    }

    public function storeAttachment(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->addAttachment($id, $request->file('file'), $auth->id ?? null, $request->ip()),
        ], 201);
    }

    public function destroyAttachment(Request $request, int $attachmentId, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->deleteAttachment($attachmentId, $auth->id ?? null, $request->ip()),
        ]);
    }

    public function downloadAttachment(Request $request, int $attachmentId, GuideService $service)
    {
        $att = $service->findDownloadable($attachmentId, $this->isAdmin($request));
        abort_unless($att, 404, 'Lampiran tidak ditemukan.');
        abort_unless($att->file_url && Storage::disk('local')->exists($att->file_url), 404, 'Berkas lampiran tidak ditemukan di server.');

        return Storage::disk('local')->download($att->file_url, $att->file_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function guideRules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'audience' => ['required', Rule::in(GuideService::AUDIENCES)],
            'summary' => 'required|string|max:255',
            'content' => 'required|string',
            'file' => 'nullable|file|mimes:pdf|max:10240',
        ];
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
