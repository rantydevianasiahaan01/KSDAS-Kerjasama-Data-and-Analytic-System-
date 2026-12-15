<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Services\AuditLogService;
use App\Services\DocumentModuleAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentModuleAController extends Controller
{
    public function download(Request $request, string $id, string $format, DocumentModuleAService $service, AuditLogService $audit)
    {
        $doc = $service->resolveNaskah($id);
        abort_unless($doc, 404, 'Dokumen tidak ditemukan.');

        $auth = $request->attributes->get('auth');
        if (! $service->canDownload($doc, $format, $auth)) {
            $audit->record(
                $auth->id ?? null,
                'DOWNLOAD_BLOCKED',
                'naskah',
                (string) $doc->id,
                null,
                ['format' => $format, 'type' => $doc->type, 'kode_dokumen' => $doc->kode_dokumen],
                $request->ip(),
            );

            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh dokumen ini.');
        }

        $audit->record(
            $auth->id ?? null,
            'DOWNLOAD',
            'naskah',
            (string) $doc->id,
            null,
            [
                'format' => $format,
                'type' => $doc->type,
                'jenis' => $doc->type,
                'kode_dokumen' => $doc->kode_dokumen,
                'title' => $doc->title,
                'judul' => $doc->title,
            ],
            $request->ip(),
        );

        $fileUrl = $format === 'excel' ? $doc->excel_file_url : $doc->pdf_file_url;
        if ($fileUrl && Storage::disk('local')->exists($fileUrl)) {
            $ext = $format === 'excel' ? 'xlsx' : 'pdf';

            return Storage::disk('local')->download($fileUrl, "{$doc->type}-{$doc->title}.{$ext}");
        }

        if ($format === 'excel') {
            $csv = "Judul,Jenis,Mitra,Tanggal Berakhir\n\"{$doc->title}\",\"{$doc->type}\",\"{$doc->partner_name}\",\"{$doc->end_date}\"\n";

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $doc->type . '-' . ($doc->kode_dokumen ?: $doc->id)) . '.csv"',
            ]);
        }

        $content = "KSDAS IT Del - {$doc->type}\nJudul: {$doc->title}\nMitra: {$doc->partner_name}\nBerakhir: {$doc->end_date}\n";

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $doc->type . '-' . ($doc->kode_dokumen ?: $doc->id)) . '.pdf"',
        ]);
    }

    public function storeComment(Request $request, string $id, DocumentModuleAService $service): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $auth = $request->attributes->get('auth');
        $created = $service->addComment($id, $validated['message'], $auth, $request->ip());

        return response()->json([
            'status' => 'success',
            'data' => $created,
            'documents' => $service->listDocuments(null, $auth),
        ], 201);
    }

    public function decideComment(Request $request, string $commentId, DocumentModuleAService $service): JsonResponse
    {
        $auth = $request->attributes->get('auth');
        abort_unless(ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []), 403, 'Hanya Admin yang dapat menindaklanjuti komentar.');

        $validated = $request->validate([
            'status' => 'required|string|in:ACCEPT,REJECT',
            'reply' => 'nullable|string|max:2000',
        ]);

        if (! $service->followUpComment($commentId, $validated['status'], $validated['reply'] ?? null, $auth, $request->ip())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Komentar ini sudah ditindaklanjuti.',
                'documents' => $service->listDocuments(null, $auth),
            ], 409);
        }

        return response()->json([
            'status' => 'success',
            'documents' => $service->listDocuments(null, $auth),
        ]);
    }
}
