<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Services\OrgStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrgStructureController extends Controller
{
    public function updateUnit(Request $request, int $unitId, OrgStructureService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'officer_name' => 'nullable|string|max:150',
            'subtitle' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'data' => $service->updateUnitAndOfficer($unitId, $validated, $auth->id ?? null, $request->ip()),
        ]);
    }

    public function storeSignatory(Request $request, OrgStructureService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'position_id' => 'required|integer|exists:org_positions,id',
            'officer_name' => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'data' => $service->addSignatory($validated, $auth->id ?? null, $request->ip()),
        ], 201);
    }

    public function updateSignatory(Request $request, int $id, OrgStructureService $service): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'officer_name' => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $auth = $request->attributes->get('auth');

        return response()->json([
            'status' => 'success',
            'data' => $service->updateSignatory($id, $validated, $auth->id ?? null, $request->ip()),
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        $auth = $request->attributes->get('auth');
        abort_unless(ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []), 403, 'Hanya Admin yang dapat mengelola struktur organisasi.');
    }
}
