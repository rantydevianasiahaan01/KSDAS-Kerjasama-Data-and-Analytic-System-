<?php

namespace Tests\Unit\ModulC;

use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Tests\TestCase;

/**
 * UT-02 (QA Sprint 4, US-5.4): hak tombol ubah/hapus/tandai dibaca pada komentar,
 * dihitung tanpa database.
 */
class CommentPermissionTest extends TestCase
{
    private const OWNER = '11111111-1111-1111-1111-111111111111';

    private const OTHER = '22222222-2222-2222-2222-222222222222';

    private const ADMIN = '33333333-3333-3333-3333-333333333333';

    private function comment(string $status, string $updatedAt = '2026-11-26 10:00:00'): CommentModel
    {
        return (new CommentModel)->setRawAttributes([
            'id' => '44444444-4444-4444-4444-444444444444',
            'naskah_id' => 7,
            'user_id' => self::OWNER,
            'content' => 'Tanggal berakhir salah',
            'status' => $status,
            'created_at' => '2026-11-26 10:00:00',
            'updated_at' => $updatedAt,
        ]);
    }

    /** @return array<string, mixed> */
    private function entry(CommentModel $comment, ?string $viewer, bool $admin = false): array
    {
        // $authors = [] supaya tidak menyentuh database.
        return (new NaskahCommentService)->toEntry($comment, $viewer, $admin, []);
    }

    public function test_pemilik_boleh_mengubah_dan_menghapus_selama_status_baru(): void
    {
        $entry = $this->entry($this->comment(CommentModel::STATUS_MENUNGGU), self::OWNER);

        $this->assertTrue($entry['canEdit']);
        $this->assertTrue($entry['canDelete']);
        $this->assertFalse($entry['canMarkRead']);
    }

    public function test_pemilik_terkunci_setelah_ditindaklanjuti(): void
    {
        $entry = $this->entry($this->comment(CommentModel::STATUS_DITINDAKLANJUTI), self::OWNER);

        $this->assertFalse($entry['canEdit']);
        $this->assertFalse($entry['canDelete']);
    }

    public function test_pengguna_lain_dan_tamu_tidak_punya_hak_apa_pun(): void
    {
        foreach ([self::OTHER, null] as $viewer) {
            $entry = $this->entry($this->comment(CommentModel::STATUS_MENUNGGU), $viewer);

            $this->assertFalse($entry['canEdit']);
            $this->assertFalse($entry['canDelete']);
            $this->assertFalse($entry['canMarkRead']);
        }
    }

    public function test_admin_hanya_bisa_menandai_dibaca_dan_tidak_bisa_mengubah(): void
    {
        $baru = $this->entry($this->comment(CommentModel::STATUS_MENUNGGU), self::ADMIN, admin: true);
        $this->assertTrue($baru['canMarkRead']);
        $this->assertFalse($baru['canEdit']);
        $this->assertFalse($baru['canDelete']);

        $dibaca = $this->entry($this->comment(CommentModel::STATUS_DIBACA), self::ADMIN, admin: true);
        $this->assertFalse($dibaca['canMarkRead']);
    }

    public function test_admin_yang_juga_penulis_tetap_tidak_bisa_mengubah(): void
    {
        $entry = $this->entry($this->comment(CommentModel::STATUS_MENUNGGU), self::OWNER, admin: true);

        $this->assertFalse($entry['canEdit']);
        $this->assertFalse($entry['canDelete']);
    }

    public function test_penanda_disunting_mengikuti_waktu_perubahan(): void
    {
        $this->assertFalse($this->entry($this->comment(CommentModel::STATUS_MENUNGGU), self::OWNER)['isEdited']);
        $this->assertTrue($this->entry($this->comment(CommentModel::STATUS_MENUNGGU, '2026-11-26 10:05:00'), self::OWNER)['isEdited']);
    }
}
