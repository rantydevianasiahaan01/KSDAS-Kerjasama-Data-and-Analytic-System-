<?php

namespace App\Livewire\Ksdas\Admin;

use App\Livewire\ReactPageLivewire;
use App\Models\HakAksesModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HakAksesLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'admin/hak-akses';
    }

    protected function reactProps(): array
    {
        $auth = request()->attributes->get('auth');
        $pdmUsers = [];
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'term_start')) {
            $pdmUsers = DB::table('users')
                ->get(['id', 'term_start', 'term_end', 'status', 'cis_active', 'faculty_id', 'study_program_id'])
                ->keyBy('id')
                ->all();
        }

        $accounts = HakAksesModel::query()
            ->where(function ($q): void {
                $q->whereNull('status')->orWhere('status', '<>', 'Limited');
            })
            ->orderByDesc('is_master_admin')
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (HakAksesModel $record) use ($pdmUsers) {
                $arr = $record->toFrontendArray();
                $u = $pdmUsers[$record->id] ?? null;
                if ($u) {
                    $arr['termStart'] = $u->term_start;
                    $arr['termEnd'] = $u->term_end;
                    $arr['enrollStatus'] = $u->status;
                    $arr['cisActive'] = (bool) $u->cis_active;
                    $arr['facultyId'] = $u->faculty_id;
                    $arr['studyProgramId'] = $u->study_program_id;
                }

                return $arr;
            })
            ->values()
            ->all();

        return [
            'accounts' => $accounts,
            'directory' => [],
            'directorySearchUrl' => route('admin.hak-akses.sdi-users', [], false),
            'canManageRoles' => (bool) ($auth->is_master_admin ?? false) || (bool) ($auth->is_demo ?? false),
            'isMasterAdmin' => (bool) ($auth->is_master_admin ?? false),
        ];
    }
}