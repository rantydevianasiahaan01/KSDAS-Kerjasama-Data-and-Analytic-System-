<?php

namespace App\Http\Controllers;

use App\Models\HakAksesModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HakAksesController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150',
            'peran' => 'required|string|in:admin,pejabat,dekan,kaprodi,pegawai',
            'scope' => 'nullable|string|max:100',
            'akses' => 'required|string|in:admin,user',
            'jabatan' => 'required|string|max:150',
            'cakupan' => 'required|string|max:150',
        ]);

        $aksesString = $validated['akses'] === 'admin' ? 'Kerjasama.Admin' : '';
        $identifier = trim($validated['email']);

        $existing = HakAksesModel::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
            ->orWhereRaw('LOWER(username) = ?', [strtolower($identifier)])
            ->orWhereRaw('LOWER(nim) = ?', [strtolower($identifier)])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Pengguna sudah terdaftar pada daftar hak akses.',
            ], 422);
        }

        $record = HakAksesModel::create([
            'id' => Str::uuid()->toString(),
            'user_id' => null,
            'nim' => null,
            'username' => $identifier,
            'name' => trim($validated['name']),
            'email' => $identifier,
            'akses' => $aksesString,
            'peran' => $validated['peran'],
            'scope' => $validated['scope'] ?? null,
            'jabatan' => trim($validated['jabatan']),
            'cakupan' => trim($validated['cakupan']),
            'status' => 'active',
            'is_master_admin' => false,
        ]);

        return response()->json(['account' => $record->toFrontendArray()], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $record = HakAksesModel::findOrFail($id);

        if ($record->is_master_admin) {
            return response()->json([
                'message' => 'Role akun Master Admin tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150',
            'peran' => 'required|string|in:admin,pejabat,dekan,kaprodi,pegawai',
            'scope' => 'nullable|string|max:100',
            'akses' => 'required|string|in:admin,user',
            'jabatan' => 'required|string|max:150',
            'cakupan' => 'required|string|max:150',
        ]);

        $record->update([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'akses' => $validated['akses'] === 'admin' ? 'Kerjasama.Admin' : '',
            'peran' => $validated['peran'],
            'scope' => $validated['scope'] ?? null,
            'jabatan' => trim($validated['jabatan']),
            'cakupan' => trim($validated['cakupan']),
        ]);

        return response()->json(['account' => $record->fresh()->toFrontendArray()]);
    }

    public function toggleStatus(Request $request, string $id): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $record = HakAksesModel::findOrFail($id);

        if ($record->is_master_admin) {
            return response()->json([
                'message' => 'Status akun Master Admin tidak dapat dinonaktifkan.',
            ], 422);
        }

        $next = ($record->status ?? 'active') === 'active' ? 'inactive' : 'active';
        $record->update(['status' => $next]);

        return response()->json(['account' => $record->fresh()->toFrontendArray()]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $record = HakAksesModel::findOrFail($id);

        if ($record->is_master_admin) {
            return response()->json([
                'message' => 'Akun Master Admin tidak dapat dihapus.',
            ], 422);
        }

        $record->delete();

        return response()->json(['deleted' => true]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $auth = $request->attributes->get('auth');
        $record = $this->resolveCurrentMasterAdmin($auth);

        if (! $record) {
            return response()->json([
                'message' => 'Hanya akun Master Admin yang dapat mengubah password lokal.',
            ], 403);
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if (! $record->verifyPassword($validated['current_password'])) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
            ], 422);
        }

        $record->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return response()->json([
            'message' => 'Password Master Admin berhasil diperbarui.',
        ]);
    }

    private function resolveCurrentMasterAdmin(?object $auth): ?HakAksesModel
    {
        if (! $auth) {
            return null;
        }

        if (! empty($auth->hak_akses_id)) {
            return HakAksesModel::where('id', $auth->hak_akses_id)
                ->where('is_master_admin', true)
                ->first();
        }

        $nim = ! empty($auth->nim) ? strtolower(trim((string) $auth->nim)) : null;
        $username = ! empty($auth->username) ? strtolower(trim((string) $auth->username)) : null;

        return HakAksesModel::query()
            ->where('is_master_admin', true)
            ->where(function ($q) use ($auth, $nim, $username) {
                if (! empty($auth->id)) {
                    $q->where('user_id', $auth->id);
                }
                if ($nim) {
                    $q->orWhereRaw('LOWER(nim) = ?', [$nim]);
                }
                if ($username) {
                    $q->orWhereRaw('LOWER(username) = ?', [$username]);
                }
            })
            ->first();
    }

    private function authorizeMasterAdmin(Request $request): void
    {
        $auth = $request->attributes->get('auth');
        $allowed = (bool) ($auth->is_master_admin ?? false) || (bool) ($auth->is_demo ?? false);

        abort_unless($allowed, 403, 'Hanya Master Admin yang dapat mengubah hak akses.');
    }
}
