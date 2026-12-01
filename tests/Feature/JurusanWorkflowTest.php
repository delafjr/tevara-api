<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ProjectRole;
use App\Models\ProjectTeam;
use App\Models\Proposal;
use App\Models\ProposalCategory;
use App\Models\ProposalStatus;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JurusanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $jurusan;

    private User $otherJurusan;

    private User $pengurus;

    private User $dosen;

    private User $mahasiswa;

    private ProposalCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['klien', 'pengurus_tefa', 'dosen', 'mahasiswa', 'jurusan'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        foreach ([
            'Draft', 'Submitted', 'Under Review', 'Revision Required',
            'Approved', 'Rejected', 'Active', 'Testing', 'Handover', 'Completed',
        ] as $statusName) {
            ProposalStatus::firstOrCreate(['name' => $statusName]);
        }

        $this->category = ProposalCategory::firstOrCreate(['name' => 'Web']);
        ProjectRole::firstOrCreate(['name' => 'Developer']);

        $this->jurusan = User::factory()->create([
            'name' => 'Jurusan Teknik Elektro',
            'email' => 'jurusan.te@polines.ac.id',
        ]);
        $this->jurusan->assignRole('jurusan');

        $this->otherJurusan = User::factory()->create([
            'name' => 'Jurusan Teknik Mesin',
            'email' => 'jurusan.tm@polines.ac.id',
        ]);
        $this->otherJurusan->assignRole('jurusan');

        $this->pengurus = User::factory()->create(['name' => 'Pengurus TeFa']);
        $this->pengurus->assignRole('pengurus_tefa');

        $this->dosen = User::factory()->create(['name' => 'Dosen PM']);
        $this->dosen->assignRole('dosen');

        $this->mahasiswa = User::factory()->create(['name' => 'Mahasiswa Dev']);
        $this->mahasiswa->assignRole('mahasiswa');
    }

    public function test_jurusan_full_project_lifecycle_from_proposal_to_bast_and_post_handover(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->mock(CloudinaryService::class, function ($mock): void {
            $mock->makePartial();
            $mock->shouldReceive('uploadProofFile')->andReturn('https://res.cloudinary.test/proof.png');
            $mock->shouldReceive('upload')->andReturn('https://res.cloudinary.test/maintenance.png');
            $mock->shouldReceive('uploadRawFile')->andReturnUsing(function (UploadedFile $file, string $folder): string {
                $path = $file->store($folder, 'public');

                return is_string($path) ? $path : ($folder . '/file.pdf');
            });
            $mock->shouldReceive('uploadRawContent')->andReturnUsing(function (string $content, string $filename, string $folder): string {
                $path = trim($folder, '/') . '/' . $filename;
                Storage::disk('public')->put($path, $content);

                return $path;
            });
            $mock->shouldReceive('delete')->andReturnTrue();
            $mock->shouldReceive('getUrl')->andReturnUsing(fn (?string $path) => $path);
        });

        // 1. Jurusan mengajukan proposal
        Sanctum::actingAs($this->jurusan);
        $createResponse = $this->postJson('/api/v1/proposals', [
            'client_id' => $this->jurusan->id,
            'title' => 'Sistem Informasi Laboratorium Jurusan',
            'background' => 'Dibutuhkan sistem pengelolaan peminjaman alat laboratorium terpadu untuk Jurusan Teknik Elektro.',
            'target_audience' => 'Dosen, teknisi laboratorium, dan mahasiswa jurusan.',
            'category_id' => $this->category->id,
            'delivery_type' => 'tefa_managed',
            'has_warranty' => true,
            'warranty_months' => 3,
            'desired_deadline' => now()->addDays(45)->toDateString(),
            'estimated_budget' => 25000000,
            'modules' => [
                ['title' => 'Inventaris Alat', 'description' => 'Kelola daftar alat laboratorium'],
            ],
        ]);

        $createResponse->assertCreated();
        $proposalId = (int) $createResponse->json('id');
        $this->assertGreaterThan(0, $proposalId);

        // 2. Jurusan melihat daftar & detail miliknya (risk_analysis tersembunyi)
        $this->getJson('/api/v1/proposals/mine')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $proposalId);

        $this->getJson("/api/v1/proposals/{$proposalId}")
            ->assertOk()
            ->assertJsonPath('id', $proposalId)
            ->assertJsonPath('client_company_name', 'Jurusan Teknik Elektro')
            ->assertJsonMissingPath('risk_analysis');

        // 3. Pengurus meminta revisi -> Jurusan memperbarui proposal
        Sanctum::actingAs($this->pengurus);
        $this->patchJson("/api/v1/proposals/{$proposalId}/review", [
            'decision' => 'revision_required',
            'review_notes' => 'Lengkapi detail target pengguna.',
        ])->assertOk();

        Sanctum::actingAs($this->jurusan);
        $this->putJson("/api/v1/proposals/{$proposalId}", [
            'title' => 'Sistem Informasi Laboratorium Jurusan v2',
            'background' => 'Ringkasan diperbarui agar sesuai catatan revisi Pengurus TeFa.',
            'target_audience' => 'Teknisi lab, dosen, dan mahasiswa D3/D4.',
            'category_id' => $this->category->id,
            'delivery_type' => 'tefa_managed',
            'desired_deadline' => now()->addDays(50)->toDateString(),
            'estimated_budget' => 27500000,
        ])->assertOk();

        // 4. Pengurus menyetujui proposal, membuat SPK/kontrak, menugaskan PM & tim, dan menerbitkan termin pembayaran
        Sanctum::actingAs($this->pengurus);
        $this->patchJson("/api/v1/proposals/{$proposalId}/review", [
            'decision' => 'approved',
            'complexity_level' => 'MEDIUM',
            'risk_analysis' => 'Catatan risiko internal Pengurus TeFa',
            'estimated_cost' => 25000000,
            'review_notes' => 'Layak dikerjakan.',
        ])->assertOk();

        $this->post("/api/v1/proposals/{$proposalId}/contract", [
            'scope_of_work' => 'Pengembangan aplikasi inventaris lab dan modul peminjaman.',
            'total_amount' => 25000000,
            'payment_terms_description' => 'Termin 1: 100% DP.',
            'maintenance_warranty_months' => 3,
            'start_date' => now()->toDateString(),
            'target_completion_date' => now()->addDays(45)->toDateString(),
            'contract_file' => UploadedFile::fake()->create('spk-jurusan.pdf', 20, 'application/pdf'),
        ])->assertOk();

        $this->patchJson("/api/v1/proposals/{$proposalId}/contract/sign")->assertOk();
        $this->patchJson("/api/v1/proposals/{$proposalId}/contract/pm", [
            'pm_id' => $this->dosen->id,
        ])->assertOk();

        $devRole = ProjectRole::where('name', 'Developer')->firstOrFail();
        ProjectTeam::create([
            'proposal_id' => $proposalId,
            'user_id' => $this->mahasiswa->id,
            'role_id' => $devRole->id,
            'joined_at' => now()->toDateString(),
        ]);

        $paymentRes = $this->postJson("/api/v1/proposals/{$proposalId}/payments", [
            'term_sequence' => 1,
            'amount' => 25000000,
            'due_date' => now()->addDays(7)->toDateString(),
        ])->assertCreated();
        $paymentId = (int) $paymentRes->json('data.id');

        // 5. Jurusan mengunduh SPK, mengunduh invoice, dan mengunggah bukti pembayaran
        Storage::disk('local')->put('contracts/spk-jurusan.pdf', 'SPK-PDF-CONTENT');
        Proposal::where('id', $proposalId)->update(['contract_file_url' => 'contracts/spk-jurusan.pdf']);

        Sanctum::actingAs($this->jurusan);
        $this->getJson("/api/v1/proposals/{$proposalId}")
            ->assertOk()
            ->assertJsonMissingPath('risk_analysis');

        $this->get("/api/v1/proposals/{$proposalId}/contract/file")
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->get("/api/v1/payments/{$paymentId}/invoice")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->post("/api/v1/proposals/{$proposalId}/payments/{$paymentId}/proof", [
            '_method' => 'PATCH',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'BANK_TRANSFER',
            'transfer_reference' => 'TRX-JURUSAN-001',
            'proof' => UploadedFile::fake()->create('bukti.png', 20, 'image/png'),
        ])->assertOk();

        // 6. Status proyek masuk Testing -> Jurusan melihat UAT, submit UAT, pengurus approve, jurusan sign-off
        $testingStatus = ProposalStatus::where('name', 'Testing')->firstOrFail();
        Proposal::where('id', $proposalId)->update(['status_id' => $testingStatus->id]);

        $this->getJson('/api/v1/proposals/uats')->assertOk();

        $uatRes = $this->postJson("/api/v1/proposals/{$proposalId}/uat", [
            'client_notes' => 'Semua fitur sudah diuji oleh Jurusan.',
            'items' => [
                [
                    'feature_name' => 'Inventaris Alat',
                    'test_scenario' => 'Tambah & lihat alat laboratorium',
                    'result' => 'PASSED',
                ],
            ],
        ])->assertCreated();
        $uatId = (int) $uatRes->json('data.id');

        Sanctum::actingAs($this->pengurus);
        $this->patchJson("/api/v1/proposals/{$proposalId}/uat/{$uatId}/review", [
            'decision' => 'APPROVED',
            'review_notes' => 'Hasil UAT disetujui.',
        ])->assertOk();

        Sanctum::actingAs($this->jurusan);
        $this->getJson("/api/v1/proposals/{$proposalId}/uat")->assertOk();
        $this->patchJson("/api/v1/proposals/{$proposalId}/uat/signoff", [
            'client_signoff_name' => 'Ketua Jurusan Teknik Elektro',
        ])->assertOk();

        // 7. Pengurus menyiapkan BAST -> Jurusan melihat, menyetujui BAST, dan mengunduh BAST PDF serta dokumentasi/panduan
        Sanctum::actingAs($this->pengurus);
        $this->post("/api/v1/proposals/{$proposalId}/handover/prepare", [
            'app_url' => 'https://lab-elektro.tefa.polines.ac.id',
            'access_email' => 'admin.elektro@polines.ac.id',
            'access_password' => 'RahasiaLab123',
            'documentation_file' => UploadedFile::fake()->create('dokumentasi.pdf', 30, 'application/pdf'),
            'user_manual_file' => UploadedFile::fake()->create('panduan.pdf', 30, 'application/pdf'),
            'handover_notes' => 'Aplikasi dan panduan diserahkan ke Jurusan.',
            'handover_deliverables' => json_encode([
                [
                    'name' => 'Aplikasi Web Lab Jurusan',
                    'type' => 'digital',
                    'quantity' => 1,
                    'unit' => 'sistem',
                    'condition' => 'good',
                    'notes' => 'Berjalan normal di server TeFa.',
                ],
            ]),
            'maintenance_warranty_months' => 3,
            'maintenance_notes' => 'Garansi pemeliharaan 3 bulan.',
        ])->assertOk();

        Sanctum::actingAs($this->jurusan);
        $this->getJson("/api/v1/proposals/{$proposalId}/handover")
            ->assertOk()
            ->assertJsonPath('data.awaiting_client_approval', true)
            ->assertJsonPath('data.proposal.client_approved', false);

        $this->patchJson("/api/v1/proposals/{$proposalId}/handover/approve", [
            'client_signoff_name' => 'Ketua Jurusan Teknik Elektro',
            'client_approved' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.client_approved', true)
            ->assertJsonPath('data.status.name', 'Completed');

        $this->get("/api/v1/proposals/{$proposalId}/handover/bast")
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->get("/api/v1/proposals/{$proposalId}/handover/documentation")
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->get("/api/v1/proposals/{$proposalId}/handover/user-manual")
            ->assertOk()
            ->assertHeader('content-disposition');

        // 8. Pasca-BAST: Tiket Maintenance, Perpanjangan Maintenance, dan Pengajuan Modul Tambahan
        $this->postJson("/api/v1/proposals/{$proposalId}/maintenance-tickets", [
            'title' => 'Laporan bug cetak kartu',
            'description' => 'Margin halaman cetak sedikit bergeser.',
            'priority' => 'medium',
        ])->assertCreated();

        $this->getJson("/api/v1/proposals/{$proposalId}/maintenance-tickets")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $extRes = $this->postJson("/api/v1/proposals/{$proposalId}/warranty-extensions", [
            'type' => 'maintenance',
            'months' => 6,
            'notes' => 'Perpanjangan maintenance semester depan.',
        ])->assertCreated();
        $extId = (int) $extRes->json('data.id');

        Sanctum::actingAs($this->pengurus);
        $this->patchJson("/api/v1/proposals/{$proposalId}/warranty-extensions/{$extId}/review", [
            'decision' => 'approved',
            'price' => 3000000,
            'payment_deadline_hours' => 48,
            'reviewer_notes' => 'Biaya maintenance 6 bulan.',
        ])->assertOk();

        Sanctum::actingAs($this->jurusan);
        $this->patchJson("/api/v1/proposals/{$proposalId}/warranty-extensions/{$extId}/respond", [
            'response' => 'accept',
        ])->assertOk();

        $this->postJson("/api/v1/proposals/{$proposalId}/modules", [
            'title' => 'Modul Notifikasi WhatsApp',
            'description' => 'Kirim pengingat pengembalian alat.',
            'estimated_cost' => 1500000,
        ])->assertCreated();

        $this->getJson("/api/v1/proposals/{$proposalId}/modules")
            ->assertOk();
    }

    public function test_other_jurusan_cannot_access_proposal_contract_uat_or_bast_belonging_to_another_jurusan(): void
    {
        Sanctum::actingAs($this->jurusan);
        $createResponse = $this->postJson('/api/v1/proposals', [
            'client_id' => $this->jurusan->id,
            'title' => 'Proyek Rahasia Jurusan Elektro',
            'background' => 'Deskripsi proposal jurusan elektro.',
            'category_id' => $this->category->id,
            'desired_deadline' => now()->addDays(40)->toDateString(),
        ])->assertCreated();

        $proposalId = (int) $createResponse->json('id');

        Sanctum::actingAs($this->otherJurusan);
        $this->getJson("/api/v1/proposals/{$proposalId}")->assertForbidden();
        $this->putJson("/api/v1/proposals/{$proposalId}", [
            'title' => 'Ubah paksa',
            'background' => 'Tidak sah',
            'category_id' => $this->category->id,
            'desired_deadline' => now()->addDays(40)->toDateString(),
        ])->assertForbidden();
        $this->getJson("/api/v1/proposals/{$proposalId}/handover")->assertForbidden();
        $this->get("/api/v1/proposals/{$proposalId}/contract/file")->assertForbidden();
        $this->postJson("/api/v1/proposals/{$proposalId}/maintenance-tickets", [
            'title' => 'Ilegal',
        ])->assertForbidden();
    }
}
