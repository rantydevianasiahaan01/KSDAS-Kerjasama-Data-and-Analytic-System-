<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Services\GuideService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GuideController extends Controller
{
    public function store(Request $request, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string',
            'status' => 'nullable|string|in:Active,Archived',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->createGuide($validated, $auth->id ?? null, $request->ip()),
        ], 201);
    }

    public function update(Request $request, int $id, GuideService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'guides' => $service->updateGuide($id, $validated, $auth->id ?? null, $request->ip()),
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
            'file' => 'required|file|max:10240',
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

    public function downloadAttachment(int $attachmentId)
    {
        $att = DB::table('guide_attachments')->where('id', $attachmentId)->first();
        abort_unless($att, 404, 'Lampiran tidak ditemukan.');
        abort_unless($att->file_url && Storage::disk('local')->exists($att->file_url), 404, 'Berkas lampiran tidak ditemukan di server.');

        return Storage::disk('local')->download($att->file_url, $att->file_name);
    }

    private function authorizeAdmin(Request $request): void
    {
        $auth = $request->attributes->get('auth');
        abort_unless(ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []), 403, 'Hanya Admin yang dapat mengelola panduan.');
    }
}
