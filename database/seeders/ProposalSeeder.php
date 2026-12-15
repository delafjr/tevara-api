<?php

namespace Database\Seeders;

use App\Models\MaintenanceTicket;
use App\Models\Module;
use App\Models\Payment;
use App\Models\ProjectMaintenance;
use App\Models\ProjectRole;
use App\Models\ProjectTeam;
use App\Models\Proposal;
use App\Models\ProposalCategory;
use App\Models\ProposalStatus;
use App\Models\Task;
use App\Models\UatItem;
use App\Models\UatResult;
use App\Models\User;
use App\Models\WarrantyExtensionRequest;
use Illuminate\Database\Seeder;

class ProposalSeeder extends Seeder
{
    public function run(): void
    {
        // ── Helpers ──────────────────────────────────────────
        $status = fn (string $name) => ProposalStatus::where('name', $name)->first()->id;
        $cat = fn (string $name) => ProposalCategory::where('name', $name)->first()->id;
        $projRole = fn (string $name) => ProjectRole::where('name', $name)->first()->id;

        $pic = fn (string $email) => User::whereHas('clientPic')->where('email', $email)->first();
        $dosen = fn (string $email) => User::where('email', $email)->first();
        $mhs = fn (string $email) => User::where('email', $email)->first();

        // ── Referensi user ────────────────────────────────────
        $picBudi = $pic('budi.santoso@majubersamasentosa.co.id');
        $picDewi = $pic('dewi.rahayu@teknologinusantara.id');
        $picAgus = $pic('agus.widodo@diskominfo.semarangkota.go.id');
        $picSusanto = $pic('susanto.nugroho@polines.ac.id');
        $picRetno = $pic('retno.wulandari@polines.ac.id');
        $picHendra = $pic('hendra.kusuma@digitalsolusi.id');

        $pengurus = User::where('email', 'tevara.trk2026@gmail.com')->first();
        $pengurusWiktasari = $dosen('wiktasari@polines.ac.id');
        $pengurusKuwat = $dosen('kuwatsantoso@polines.ac.id');

        // PM (Liliek Triyono TIDAK menjadi PM)
        $dEri = $dosen('erielilavindi@polines.ac.id');       // PM proyek 1 & WICARA
        $dAfandi = $dosen('afandi@polines.ac.id');              // PM proyek 2 (pengganti Liliek Triyono)
        $dAngga = $dosen('anggawahyuwibowo@polines.ac.id');    // PM proyek 3
        $dSuko = $dosen('sukotyaspernanda@polines.ac.id');    // PM ArthaWarga

        // Anggota tim proyek 1 & lainnya
        $mDela = $mhs('dela.43325207@mhs.polines.ac.id');
        $mAang = $mhs('aang.43325201@mhs.polines.ac.id');
        $mAlvian = $mhs('alvian.43325202@mhs.polines.ac.id');
        $mAmanda = $mhs('amanda.43325203@mhs.polines.ac.id');
        $mBagas = $mhs('bagas.43325205@mhs.polines.ac.id');
        $mEvan = $mhs('evan.43325208@mhs.polines.ac.id');
        $mIrgi = $mhs('irgi.43325210@mhs.polines.ac.id');
        $mHadziq = $mhs('hadziq.43325209@mhs.polines.ac.id');
        $mBaruna = $mhs('baruna.43325214@mhs.polines.ac.id');

        // Tim proyek lain
        $mJatmiko = $mhs('miko.43325211@mhs.polines.ac.id');
        $mLaksa = $mhs('aksa.43325212@mhs.polines.ac.id');
        $mMilad = $mhs('arin.43325213@mhs.polines.ac.id');
        $mNazifa = $mhs('citra.43325217@mhs.polines.ac.id');
        $mRizky = $mhs('rizky.43325220@mhs.polines.ac.id');
        $mSatria = $mhs('nito.43325221@mhs.polines.ac.id');
        $mAhmad = $mhs('ahmad.43325101@mhs.polines.ac.id');
        $mAlifandi = $mhs('alifandi.43325102@mhs.polines.ac.id');
        $mAnisa = $mhs('anisa.43325103@mhs.polines.ac.id');
        $mArinda = $mhs('arinda.43325104@mhs.polines.ac.id');

        // Cloudinary sample URLs
        $proofImg1 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795668863/tevara/pembayaran/f1bijfvzi9scpcv9levx.png';
        $proofImg2 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795655281/tevara/pembayaran/gcdpdnmjmal4j2oimf2u.jpg';
        $proofImg3 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795756229/tevara/pembayaran/rhojunojvbu177zexsuo.jpg';
        $ticketImg1 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795835861/tevara/maintenance/aqzuwxhq2giqlsarvys0.png';
        $ticketRes1 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795835998/tevara/maintenance/pnhzr4sjvk8wveufhbwr.png';
        $ticketImg2 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795837774/tevara/maintenance/iwymki6syynkhz3avh2f.png';
        $ticketRes2 = 'https://res.cloudinary.com/z8mfpzc0/image/upload/v1795837839/tevara/maintenance/griguiqbpmdotiqh1h7n.png';
        $bastDocUrl = 'https://res.cloudinary.com/z8mfpzc0/raw/upload/v1795936464/bast/generate-bast/BAST-TEFA-2026-001.pdf';
        $apiDocUrl = 'https://res.cloudinary.com/z8mfpzc0/raw/upload/v1795934225/bast/dokumentasi-api/ameazdpn9xbmblwtdd9u.docx';
        $manualDocUrl = 'https://res.cloudinary.com/z8mfpzc0/raw/upload/v1795934227/bast/panduan-penggunaan/eafvzbthrdsxy324u83q.docx';

        // ════════════════════════════════════════════════════════
        // PROPOSAL 1 — COMPLETED
        // Sistem Informasi Manajemen Teaching Factory
        // PM: Eri Eli Lavindi | Klien: PT. Maju Bersama Sentosa
        // ════════════════════════════════════════════════════════
        $p1 = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2025-001'],
            [
                'client_id' => $picBudi->id,
                'title' => 'Sistem Informasi Manajemen Teaching Factory',
                'background' => 'PT. Maju Bersama Sentosa membutuhkan sistem digital untuk mengelola alur pengajuan proyek kolaborasi dengan institusi pendidikan. Selama ini proses dilakukan secara manual menggunakan spreadsheet sehingga sulit dipantau dan rawan kehilangan data. Sistem ini diharapkan mampu meningkatkan efisiensi koordinasi antara perusahaan dan tim pengembang dari Teaching Factory Polines.',
                'target_audience' => 'Staf IT perusahaan, manajemen pengurus TeFa, dan mahasiswa pengembang',
                'category_id' => $cat('Web'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2025-12-31',
                'estimated_budget' => 45000000.00,
                'reviewer_id' => $pengurus->id,
                'complexity_level' => 'HIGH',
                'risk_analysis' => 'Risiko utama adalah keterbatasan waktu mahasiswa di luar jam kuliah. Mitigasi: jadwal sprint mingguan yang fleksibel dan monitoring progress real-time.',
                'estimated_cost' => 42000000.00,
                'review_notes' => 'Proyek sesuai kompetensi D3 TI. Tim diwajibkan melakukan demo setiap 2 minggu.',
                'reviewed_at' => '2025-03-15 10:00:00',
                'spk_number' => 'SPK/TEFA/2025/001',
                'scope_of_work' => 'Pengembangan sistem web manajemen proyek TeFa mencakup modul proposal, manajemen tim, task tracking, UAT, BAST, dan pembayaran. Stack: Laravel + Vue.js.',
                'total_amount' => 42000000.00,
                'payment_terms_description' => 'Termin 1: 40% (Rp 16.800.000) setelah SPK ditandatangani. Termin 2: 60% (Rp 25.200.000) setelah BAST disetujui.',
                'contract_file_url' => 'contracts/SPK-TEFA-2025-001.pdf',
                'is_signed' => true,
                'signed_at' => '2025-03-20 09:00:00',
                'project_code' => 'PRJ-2025/001',
                'pm_id' => $dEri->id,
                'start_date' => '2025-03-25',
                'target_completion_date' => '2025-12-15',
                'actual_completion_date' => '2025-12-10',
                'bast_number' => 'BAST/TEFA/2025/001',
                'repository_url' => 'https://github.com/polines-tefa/sim-tefa-2025',
                'documentation_url' => 'https://docs.sim-tefa.polines.ac.id',
                'user_manual_url' => 'https://docs.sim-tefa.polines.ac.id/manual',
                'handover_notes' => 'Seluruh source code, dokumentasi API, dan user manual telah diserahkan. Termasuk akses server staging dan credentials database.',
                'handover_date' => '2025-12-10',
                'client_signoff_name' => 'Budi Santoso',
                'client_approved' => true,
                'bast_approved_at' => '2025-12-12 14:00:00',
                'has_warranty' => true,
                'warranty_months' => 3,
                'maintenance_months' => 6,
                'warranty_start_date' => '2025-12-10',
                'warranty_end_date' => '2026-03-10',
                'status_id' => $status('Completed'),
                'overall_progress' => 100.00,
            ]
        );

        // Tim P1
        $teamP1 = [
            [$mDela->id,   $projRole('Fullstack'), '2025-03-25'],
            [$mAang->id,   $projRole('Backend'),   '2025-03-25'],
            [$mAlvian->id, $projRole('Frontend'),  '2025-03-25'],
            [$mAmanda->id, $projRole('UI/UX'),     '2025-03-25'],
            [$mBagas->id,  $projRole('Backend'),   '2025-03-25'],
            [$mEvan->id,   $projRole('Frontend'),  '2025-03-25'],
            [$mIrgi->id,   $projRole('QA Tester'), '2025-03-25'],
            [$mHadziq->id, $projRole('UI/UX'),     '2025-03-25'],
        ];

        $teamMapP1 = [];
        foreach ($teamP1 as [$userId, $roleId, $joinedAt]) {
            $member = ProjectTeam::firstOrCreate(
                ['proposal_id' => $p1->id, 'user_id' => $userId],
                ['role_id' => $roleId, 'joined_at' => $joinedAt]
            );
            $teamMapP1[$userId] = $member->id;
        }

        // Tasks P1 — semua DONE
        $tasksP1 = [
            ['title' => 'Setup project Laravel & Vue.js',      'user' => $mDela,   'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'Project scaffolding selesai, environment development sudah bisa dijalankan.'],
            ['title' => 'Desain database ERD schema',          'user' => $mAang,   'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'ERD lengkap 15 tabel sudah diverifikasi PM.'],
            ['title' => 'UI/UX wireframe dashboard klien',     'user' => $mAmanda, 'priority' => 'MEDIUM', 'pct' => 100, 'achieved' => 'Wireframe 12 halaman sudah di-approve klien.'],
            ['title' => 'Implementasi auth & role management', 'user' => $mBagas,  'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'Spatie permission terintegrasi, 5 role berjalan normal.'],
            ['title' => 'Modul pengajuan proposal (F-01)',     'user' => $mAlvian, 'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'Form pengajuan proposal klien selesai dengan validasi lengkap.'],
            ['title' => 'Modul review kelayakan (F-02)',       'user' => $mAang,   'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'Endpoint review kelayakan dan notifikasi ke klien sudah berfungsi.'],
            ['title' => 'Modul kontrak SPK (F-03)',            'user' => $mDela,   'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'Generate SPK PDF dan upload file kontrak berfungsi.'],
            ['title' => 'Kanban board task & progress report', 'user' => $mEvan,   'priority' => 'HIGH',   'pct' => 100, 'achieved' => 'Kanban 4 kolom dengan drag-drop dan form progress report selesai.'],
            ['title' => 'Modul UAT digital (F-06)',            'user' => $mAlvian, 'priority' => 'MEDIUM', 'pct' => 100, 'achieved' => 'Form UAT dinamis dengan sign-off klien sudah berfungsi.'],
            ['title' => 'Generate invoice PDF (F-08)',         'user' => $mBagas,  'priority' => 'MEDIUM', 'pct' => 100, 'achieved' => 'DomPDF terintegrasi, invoice tergenerate dengan benar.'],
            ['title' => 'Testing end-to-end semua alur',       'user' => $mIrgi,   'priority' => 'HIGH',   'pct' => 100, 'achieved' => '87 test case dijalankan, 84 passed, 3 minor bug diperbaiki.'],
            ['title' => 'Dokumentasi API Postman',             'user' => $mHadziq, 'priority' => 'LOW',    'pct' => 100, 'achieved' => 'Postman collection 45 endpoint sudah diexport.'],
        ];

        foreach ($tasksP1 as $t) {
            Task::firstOrCreate(
                ['proposal_id' => $p1->id, 'title' => $t['title']],
                [
                    'project_team_id' => $teamMapP1[$t['user']->id] ?? null,
                    'priority' => $t['priority'],
                    'due_date' => '2025-11-30',
                    'status' => 'DONE',
                    'achieved_summary' => $t['achieved'],
                    'progress_percentage' => $t['pct'],
                    'pm_status' => 'APPROVED',
                    'pm_notes' => 'Pekerjaan sesuai spesifikasi.',
                    'pm_reviewed_at' => '2025-12-01 10:00:00',
                ]
            );
        }

        // UAT P1
        $uat1 = UatResult::firstOrCreate(
            ['proposal_id' => $p1->id, 'session_date' => '2025-12-05'],
            [
                'submitted_by' => $picBudi->id,
                'project_team_id' => $teamMapP1[$mDela->id],
                'overall_result' => 'PASSED',
                'review_status' => 'APPROVED',
                'client_notes' => 'Semua fitur berjalan sesuai kebutuhan. Tampilan responsif di mobile.',
                'client_signoff_name' => 'Budi Santoso',
                'signed_off_at' => '2025-12-05 15:30:00',
            ]
        );
        $uatItemsP1 = [
            ['feature' => 'Login multi-role',        'feedback' => 'Semua role bisa login dengan benar.'],
            ['feature' => 'Pengajuan proposal',      'feedback' => 'Form mudah digunakan.'],
            ['feature' => 'Review kelayakan',        'feedback' => 'Notifikasi email diterima.'],
            ['feature' => 'Kanban task board',       'feedback' => 'Drag-drop responsif.'],
            ['feature' => 'Upload bukti pembayaran', 'feedback' => 'Upload berhasil, preview tampil.'],
            ['feature' => 'Generate invoice PDF',    'feedback' => 'Format invoice profesional.'],
            ['feature' => 'Dashboard jurusan',       'feedback' => 'Data rekap akurat.'],
        ];
        foreach ($uatItemsP1 as $item) {
            UatItem::firstOrCreate(
                ['uat_result_id' => $uat1->id, 'feature_name' => $item['feature']],
                ['result' => 'PASSED', 'test_scenario' => 'Uji fungsional standar', 'client_feedback' => $item['feedback']]
            );
        }

        // Maintenances P1 (warranty + maintenance extension)
        ProjectMaintenance::firstOrCreate(
            ['proposal_id' => $p1->id, 'type' => 'warranty'],
            [
                'duration_months' => 3,
                'start_date' => '2025-12-10',
                'end_date' => '2026-03-10',
                'status' => 'active',
                'notes' => 'Garansi cacat produk bawaan BAST',
            ]
        );
        ProjectMaintenance::firstOrCreate(
            ['proposal_id' => $p1->id, 'type' => 'maintenance'],
            [
                'duration_months' => 6,
                'start_date' => '2026-11-27',
                'end_date' => '2027-05-27',
                'status' => 'active',
                'notes' => 'Perpanjangan maintenance 6 bulan lunas (Invoice: INV/2026/000011)',
            ]
        );

        // Payments P1 — 2 termin project + 1 termin maintenance (semua VERIFIED)
        Payment::firstOrCreate(
            ['proposal_id' => $p1->id, 'term_sequence' => 1, 'payment_type' => 'project'],
            [
                'amount' => 16800000.00,
                'payment_date' => '2025-03-22',
                'payment_method' => 'BANK_TRANSFER',
                'transfer_reference' => 'TRF20250322001',
                'proof_url' => $proofImg1,
                'verified_by' => $pengurus->id,
                'verified_at' => '2025-03-23 09:00:00',
                'verification_notes' => 'Termin 1 (DP 40%) terverifikasi.',
                'status' => 'VERIFIED',
                'invoice_number' => 'INV/2026/000001',
            ]
        );
        Payment::firstOrCreate(
            ['proposal_id' => $p1->id, 'term_sequence' => 2, 'payment_type' => 'project'],
            [
                'amount' => 25200000.00,
                'payment_date' => '2025-12-13',
                'payment_method' => 'BANK_TRANSFER',
                'transfer_reference' => 'TRF20251213001',
                'proof_url' => $proofImg1,
                'verified_by' => $pengurus->id,
                'verified_at' => '2025-12-14 10:00:00',
                'verification_notes' => 'Termin 2 (pelunasan 60%) terverifikasi.',
                'status' => 'VERIFIED',
                'invoice_number' => 'INV/2026/000002',
            ]
        );
        $p1MaintPayment = Payment::firstOrCreate(
            ['proposal_id' => $p1->id, 'term_sequence' => 3, 'payment_type' => 'maintenance'],
            [
                'description' => 'Perpanjangan Layanan Maintenance 6 Bulan',
                'amount' => 3000000.00,
                'due_date' => '2026-11-28',
                'payment_date' => '2026-11-27',
                'payment_method' => 'OTHER',
                'proof_url' => $proofImg3,
                'verified_by' => $pengurusKuwat->id,
                'verified_at' => '2026-11-27 05:11:19',
                'verification_notes' => 'Perpanjangan maintenance terverifikasi.',
                'status' => 'VERIFIED',
                'invoice_number' => 'INV/2026/000011',
            ]
        );

        WarrantyExtensionRequest::firstOrCreate(
            ['proposal_id' => $p1->id, 'type' => 'maintenance', 'months' => 6],
            [
                'requested_by' => $picBudi->id,
                'reviewed_by' => $pengurusKuwat->id,
                'price' => 3000000.00,
                'payment_deadline' => '2026-11-28 04:26:53',
                'payment_id' => $p1MaintPayment->id,
                'notes' => 'Perlu maintenance untuk memastikan jika kedepannya ada security issue.',
                'status' => 'approved',
                'reviewer_notes' => 'Disetujui sesuai tarif layanan maintenance.',
                'reviewed_at' => '2026-11-27 04:26:53',
            ]
        );

        MaintenanceTicket::firstOrCreate(
            ['proposal_id' => $p1->id, 'title' => 'Gagal reset password'],
            [
                'reported_by' => $picBudi->id,
                'description' => 'Saat klik button reset password, password nya tidak berubah.',
                'image_url' => $ticketImg1,
                'status' => 'resolved',
                'priority' => 'medium',
                'resolution_notes' => 'Bug sudah terselesaikan, reset password sudah dapat digunakan.',
                'resolution_image_url' => $ticketRes1,
                'resolved_at' => '2026-11-28 03:19:58',
            ]
        );
        MaintenanceTicket::firstOrCreate(
            ['proposal_id' => $p1->id, 'title' => 'Gagal login with Google'],
            [
                'reported_by' => $picBudi->id,
                'description' => 'Tidak dapat login dengan akun Google.',
                'image_url' => $ticketImg2,
                'status' => 'resolved',
                'priority' => 'medium',
                'resolution_notes' => 'Login dengan Google sudah dapat digunakan.',
                'resolution_image_url' => $ticketRes2,
                'resolved_at' => '2026-11-28 03:50:38',
            ]
        );

        $p1->statusHistories()->firstOrCreate(
            ['proposal_id' => $p1->id, 'status_id' => $status('Completed')],
            ['note' => 'Status diubah ke Completed (Testing & UAT Passed All)', 'changed_by' => $pengurus->id]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 2 — ACTIVE (sedang berjalan)
        // Aplikasi Monitoring IoT Pertanian
        // PM: Afandi Nur Aziz Thohari (BUKAN Liliek Triyono) | Klien: CV. Teknologi Nusantara
        // ════════════════════════════════════════════════════════
        $p2 = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-001'],
            [
                'client_id' => $picDewi->id,
                'title' => 'Aplikasi Monitoring IoT Pertanian Berbasis Web',
                'background' => 'CV. Teknologi Nusantara mengembangkan solusi pertanian cerdas dan membutuhkan dashboard web untuk memantau sensor suhu, kelembaban, dan pH tanah secara real-time dari perangkat IoT yang sudah terpasang di lahan pertanian mitra. Data sensor saat ini hanya tersimpan di local storage perangkat tanpa visualisasi yang memadai.',
                'target_audience' => 'Petani mitra dan teknisi lapangan CV. Teknologi Nusantara',
                'category_id' => $cat('IoT'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2026-10-01',
                'estimated_budget' => 28000000.00,
                'reviewer_id' => $pengurus->id,
                'complexity_level' => 'MEDIUM',
                'risk_analysis' => 'Ketergantungan pada hardware IoT yang belum sepenuhnya stabil. Mitigasi: mock data untuk development, integrasi hardware di fase akhir.',
                'estimated_cost' => 26000000.00,
                'review_notes' => 'Layak dikerjakan. Pastikan koordinasi dengan vendor hardware IoT dari awal.',
                'reviewed_at' => '2026-02-10 10:00:00',
                'spk_number' => 'SPK/TEFA/2026/001',
                'scope_of_work' => 'Dashboard web real-time monitoring sensor IoT, manajemen perangkat, alert threshold, dan laporan historis. Stack: Laravel + React.',
                'total_amount' => 26000000.00,
                'payment_terms_description' => 'Termin 1: 30% (Rp 7.800.000) setelah SPK. Termin 2: 70% (Rp 18.200.000) setelah BAST.',
                'contract_file_url' => 'contracts/SPK-TEFA-2026-001.pdf',
                'is_signed' => true,
                'signed_at' => '2026-02-18 09:00:00',
                'project_code' => 'PRJ-2026/001',
                'pm_id' => $dAfandi->id,
                'start_date' => '2026-02-20',
                'target_completion_date' => '2026-09-30',
                'status_id' => $status('Active'),
                'overall_progress' => 46.43,
            ]
        );

        // Tim P2
        $teamP2members = [
            [$mJatmiko->id, $projRole('Fullstack'), '2026-02-20'],
            [$mLaksa->id,   $projRole('Backend'),   '2026-02-20'],
            [$mMilad->id,   $projRole('Frontend'),  '2026-02-20'],
            [$mNazifa->id,  $projRole('UI/UX'),     '2026-02-20'],
            [$mRizky->id,   $projRole('QA Tester'), '2026-02-20'],
            [$mDela->id,    $projRole('Backend'),   '2026-11-01'],
        ];
        $teamMapP2 = [];
        foreach ($teamP2members as [$uid, $rid, $jat]) {
            $m = ProjectTeam::firstOrCreate(
                ['proposal_id' => $p2->id, 'user_id' => $uid],
                ['role_id' => $rid, 'joined_at' => $jat]
            );
            $teamMapP2[$uid] = $m->id;
        }

        // Tasks P2 — mix status
        $tasksP2 = [
            ['title' => 'Setup project & konfigurasi CI/CD',    'user' => $mJatmiko, 'priority' => 'HIGH',   'status' => 'DONE',        'pct' => 100, 'pm_status' => 'APPROVED',          'achieved' => 'Repository setup, pipeline CI/CD aktif di GitHub Actions.'],
            ['title' => 'Desain UI/UX dashboard monitoring',    'user' => $mNazifa,  'priority' => 'HIGH',   'status' => 'DONE',        'pct' => 100, 'pm_status' => 'APPROVED',          'achieved' => 'Figma mockup 8 halaman sudah di-approve PM.'],
            ['title' => 'API integrasi sensor data (MQTT)',     'user' => $mLaksa,   'priority' => 'HIGH',   'status' => 'IN_PROGRESS', 'pct' => 70,  'pm_status' => 'NEEDS_IMPROVEMENT', 'achieved' => 'MQTT subscriber berjalan, parsing data masih perlu diperbaiki untuk multi-sensor.', 'blocker' => 'Dokumentasi protokol dari vendor IoT belum lengkap.'],
            ['title' => 'Komponen chart real-time (WebSocket)', 'user' => $mMilad,   'priority' => 'HIGH',   'status' => 'IN_PROGRESS', 'pct' => 55,  'pm_status' => 'PENDING',           'achieved' => 'WebSocket connection berhasil, chart update setiap 5 detik.', 'blocker' => 'Perlu optimasi untuk data burst dari banyak sensor sekaligus.'],
            ['title' => 'Sistem alert threshold otomatis',      'user' => $mJatmiko, 'priority' => 'MEDIUM', 'status' => 'TODO',        'pct' => 0,   'pm_status' => 'PENDING',           'achieved' => null],
            ['title' => 'Modul laporan dan export Excel',       'user' => $mMilad,   'priority' => 'MEDIUM', 'status' => 'TODO',        'pct' => 0,   'pm_status' => 'PENDING',           'achieved' => null],
            ['title' => 'Testing integrasi hardware IoT',       'user' => $mRizky,   'priority' => 'HIGH',   'status' => 'TODO',        'pct' => 0,   'pm_status' => 'PENDING',           'achieved' => null],
        ];
        foreach ($tasksP2 as $t) {
            Task::firstOrCreate(
                ['proposal_id' => $p2->id, 'title' => $t['title']],
                [
                    'project_team_id' => $teamMapP2[$t['user']->id] ?? null,
                    'priority' => $t['priority'],
                    'due_date' => '2026-09-15',
                    'status' => $t['status'],
                    'achieved_summary' => $t['achieved'] ?? null,
                    'blockers_summary' => $t['blocker'] ?? null,
                    'progress_percentage' => $t['pct'],
                    'pm_status' => $t['pm_status'],
                    'pm_notes' => $t['pm_status'] === 'NEEDS_IMPROVEMENT' ? 'Perlu perbaikan sebelum lanjut ke task berikutnya.' : null,
                    'pm_reviewed_at' => in_array($t['pm_status'], ['APPROVED', 'NEEDS_IMPROVEMENT']) ? '2026-08-01 10:00:00' : null,
                ]
            );
        }

        // Payment P2 — termin 1 VERIFIED
        Payment::firstOrCreate(
            ['proposal_id' => $p2->id, 'term_sequence' => 1, 'payment_type' => 'project'],
            [
                'amount' => 7800000.00,
                'payment_date' => '2026-02-19',
                'payment_method' => 'BANK_TRANSFER',
                'transfer_reference' => 'TRF20260219001',
                'proof_url' => $proofImg1,
                'verified_by' => $pengurus->id,
                'verified_at' => '2026-02-20 08:00:00',
                'verification_notes' => 'DP 30% terverifikasi.',
                'status' => 'VERIFIED',
                'invoice_number' => 'INV/2026/000003',
            ]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 3 — HANDOVER (UAT sudah PASSED & APPROVED)
        // Website Portal Berita Kota Semarang
        // PM: Angga Wahyu Wibowo | Klien: Diskominfo Semarang
        // ════════════════════════════════════════════════════════
        $p3 = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-002'],
            [
                'client_id' => $picAgus->id,
                'title' => 'Website Portal Berita dan Informasi Kota Semarang',
                'background' => 'Dinas Komunikasi dan Informatika Kota Semarang ingin memperbarui portal berita kota yang sudah usang. Portal baru diharapkan memiliki CMS yang mudah digunakan oleh staff redaksi tanpa kemampuan teknis, mendukung SEO, dan memiliki fitur komentar termoderasi.',
                'target_audience' => 'Warga Kota Semarang dan staf redaksi Diskominfo',
                'category_id' => $cat('Web'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2026-08-01',
                'estimated_budget' => 35000000.00,
                'reviewer_id' => $pengurus->id,
                'complexity_level' => 'MEDIUM',
                'risk_analysis' => 'Perlu koordinasi ketat dengan tim redaksi untuk alur publish konten. Risiko perubahan requirement di tengah jalan.',
                'estimated_cost' => 32000000.00,
                'review_notes' => 'Disetujui. Wajib ada fitur multi-level approval konten.',
                'reviewed_at' => '2026-01-20 10:00:00',
                'spk_number' => 'SPK/TEFA/2026/002',
                'scope_of_work' => 'Portal berita dengan CMS, kategori artikel, galeri foto, komentar termoderasi, dan halaman profil Kota Semarang. Stack: Laravel + Inertia.js.',
                'total_amount' => 32000000.00,
                'payment_terms_description' => 'Termin 1: 35% (Rp 11.200.000) saat kontrak. Termin 2: 65% (Rp 20.800.000) saat BAST.',
                'contract_file_url' => 'contracts/SPK-TEFA-2026-002.pdf',
                'is_signed' => true,
                'signed_at' => '2026-01-25 09:00:00',
                'project_code' => 'PRJ-2026/002',
                'pm_id' => $dAngga->id,
                'start_date' => '2026-01-27',
                'target_completion_date' => '2026-07-31',
                'status_id' => $status('Handover'),
                'overall_progress' => 100.00,
            ]
        );

        // Tim P3
        $teamP3members = [
            [$mSatria->id,   $projRole('Fullstack'), '2026-01-27'],
            [$mAhmad->id,    $projRole('Backend'),   '2026-01-27'],
            [$mAlifandi->id, $projRole('Frontend'),  '2026-01-27'],
            [$mAnisa->id,    $projRole('UI/UX'),     '2026-01-27'],
            [$mArinda->id,   $projRole('QA Tester'), '2026-01-27'],
        ];
        $teamMapP3 = [];
        foreach ($teamP3members as [$uid, $rid, $jat]) {
            $m = ProjectTeam::firstOrCreate(
                ['proposal_id' => $p3->id, 'user_id' => $uid],
                ['role_id' => $rid, 'joined_at' => $jat]
            );
            $teamMapP3[$uid] = $m->id;
        }

        // Tasks P3 — semua DONE
        $tasksP3 = [
            ['title' => 'Setup Laravel + Inertia.js + Vue 3', 'user' => $mSatria,   'pct' => 100],
            ['title' => 'Desain wireframe portal publik',     'user' => $mAnisa,    'pct' => 100],
            ['title' => 'Modul CMS artikel multi-approval',  'user' => $mAhmad,    'pct' => 100],
            ['title' => 'Frontend halaman publik responsif', 'user' => $mAlifandi, 'pct' => 100],
            ['title' => 'Sistem komentar + moderasi',        'user' => $mSatria,   'pct' => 100],
            ['title' => 'SEO meta tags dan sitemap',         'user' => $mAlifandi, 'pct' => 100],
            ['title' => 'Testing fungsional & bug fixing',   'user' => $mArinda,   'pct' => 100],
        ];
        foreach ($tasksP3 as $t) {
            Task::firstOrCreate(
                ['proposal_id' => $p3->id, 'title' => $t['title']],
                [
                    'project_team_id' => $teamMapP3[$t['user']->id] ?? null,
                    'priority' => 'HIGH',
                    'due_date' => '2026-07-15',
                    'status' => 'DONE',
                    'achieved_summary' => 'Task diselesaikan sesuai spesifikasi.',
                    'progress_percentage' => $t['pct'],
                    'pm_status' => 'APPROVED',
                    'pm_reviewed_at' => '2026-07-20 10:00:00',
                ]
            );
        }

        // UAT P3 — PASSED & APPROVED
        $uat3 = UatResult::firstOrCreate(
            ['proposal_id' => $p3->id, 'session_date' => '2026-11-18'],
            [
                'submitted_by' => $picAgus->id,
                'overall_result' => 'PASSED',
                'review_status' => 'APPROVED',
                'client_notes' => 'Seluruh fitur portal berita telah diuji dan sesuai dengan kebutuhan redaksi.',
                'client_signoff_name' => 'Agus Widodo',
                'signed_off_at' => '2026-11-18 14:00:00',
            ]
        );
        foreach (['CMS Artikel & Berita', 'Portal Publik', 'Moderasi Komentar'] as $feat) {
            UatItem::firstOrCreate(
                ['uat_result_id' => $uat3->id, 'feature_name' => $feat],
                ['result' => 'PASSED', 'test_scenario' => 'Uji fungsional portal berita', 'client_feedback' => 'Berjalan dengan baik.']
            );
        }

        // Payment P3 — termin 1 VERIFIED
        Payment::firstOrCreate(
            ['proposal_id' => $p3->id, 'term_sequence' => 1, 'payment_type' => 'project'],
            [
                'amount' => 11200000.00,
                'payment_date' => '2026-01-26',
                'payment_method' => 'BANK_TRANSFER',
                'transfer_reference' => 'TRF20260126001',
                'proof_url' => $proofImg1,
                'verified_by' => $pengurus->id,
                'verified_at' => '2026-01-27 08:00:00',
                'verification_notes' => 'Termin 1 terverifikasi.',
                'status' => 'VERIFIED',
                'invoice_number' => 'INV/2026/000004',
            ]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 4 — UNDER REVIEW
        // Sistem ERP Sederhana untuk UMKM
        // Klien: Unit Bisnis Polines | PM: belum assign
        // ════════════════════════════════════════════════════════
        Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-003'],
            [
                'client_id' => $picSusanto->id,
                'title' => 'Sistem ERP Sederhana untuk UMKM Binaan Polines',
                'background' => 'Unit Bisnis Polines mengelola puluhan UMKM binaan yang membutuhkan pencatatan keuangan, stok barang, dan laporan sederhana. Saat ini masih menggunakan Excel yang tidak terhubung satu sama lain. Dibutuhkan sistem ERP ringan berbasis web yang bisa diakses dari HP.',
                'target_audience' => 'Pemilik UMKM binaan Polines dan staf Unit Bisnis',
                'category_id' => $cat('Web'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2027-03-01',
                'estimated_budget' => 38000000.00,
                'reviewer_id' => $pengurus->id,
                'complexity_level' => 'HIGH',
                'risk_analysis' => 'Kompleksitas tinggi karena mencakup banyak modul (keuangan, stok, UMKM profiling). Perlu pemecahan modul yang jelas.',
                'estimated_cost' => null,
                'review_notes' => 'Dalam proses evaluasi. Perlu klarifikasi jumlah UMKM yang akan diakomodasi dan batas kompleksitas modul.',
                'reviewed_at' => null,
                'status_id' => $status('Under Review'),
            ]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 5 — REVISION REQUIRED
        // Aplikasi Mobile Company Profile
        // Klien: PT. Digital Solusi Indonesia
        // ════════════════════════════════════════════════════════
        $p5 = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-004'],
            [
                'client_id' => $picHendra->id,
                'title' => 'Aplikasi Mobile Company Profile PT. Digital Solusi Indonesia',
                'background' => 'PT. Digital Solusi Indonesia ingin memperluas jangkauan pemasaran melalui aplikasi mobile company profile yang menampilkan portofolio, layanan, kontak, dan blog perusahaan. Aplikasi diharapkan tersedia di Android dan iOS.',
                'target_audience' => 'Calon klien dan mitra bisnis PT. Digital Solusi Indonesia',
                'category_id' => $cat('Mobile'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2026-12-01',
                'estimated_budget' => 22000000.00,
                'reviewer_id' => $pengurus->id,
                'review_notes' => 'Mohon lengkapi detail fitur interaktif dan target platform prioritas.',
                'reviewed_at' => '2026-10-25 10:00:00',
                'status_id' => $status('Revision Required'),
            ]
        );
        $p5->statusHistories()->firstOrCreate(
            ['proposal_id' => $p5->id, 'status_id' => $status('Revision Required')],
            ['note' => 'Mohon lengkapi detail fitur interaktif dan target platform prioritas.', 'changed_by' => $pengurus->id]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 6 — REJECTED
        // Klien: Unit Bisnis Polines (PIC: Retno)
        // ════════════════════════════════════════════════════════
        Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2025-002'],
            [
                'client_id' => $picRetno->id,
                'title' => 'Platform E-Learning Interaktif Polines',
                'background' => 'Dibutuhkan platform e-learning lengkap dengan fitur video streaming, kuis interaktif, sertifikat digital, dan integrasi payment gateway untuk kursus berbayar.',
                'target_audience' => 'Mahasiswa dan masyarakat umum',
                'category_id' => $cat('Web'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2025-08-01',
                'estimated_budget' => 150000000.00,
                'reviewer_id' => $pengurus->id,
                'complexity_level' => 'HIGH',
                'risk_analysis' => 'Scope terlalu besar untuk tim mahasiswa D3. Video streaming dan payment gateway membutuhkan infrastruktur yang jauh melampaui kapasitas TeFa.',
                'estimated_cost' => null,
                'review_notes' => 'Ditolak. Scope melebihi kapasitas tim TeFa. Disarankan untuk memecah menjadi beberapa proyek terpisah atau bekerjasama dengan vendor eksternal.',
                'reviewed_at' => '2025-06-15 14:00:00',
                'status_id' => $status('Rejected'),
            ]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 7 — REVISION REQUIRED (Butuh Revisi)
        // Sistem Manajemen Inventaris & Logistik Gudang Terpadu
        // Klien: PT. Maju Bersama Sentosa (PIC: Budi Santoso)
        // ════════════════════════════════════════════════════════
        $pRev = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-005'],
            [
                'client_id' => $picBudi->id,
                'title' => 'Sistem Manajemen Inventaris & Logistik Gudang Terpadu',
                'background' => 'PT. Maju Bersama Sentosa membutuhkan sistem manajemen pergudangan otomatis untuk melacak pergerakan inventaris barang keluar dan masuk secara real-time. Sistem saat ini masih manual menggunakan pencatatan buku dan spreadsheet sehingga sering terjadi selisih stok fisik dan keterlambatan laporan ke manajemen.',
                'target_audience' => 'Staff gudang, staf purchasing, operator logistik, dan manajemen inventaris',
                'category_id' => $cat('Web'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2027-04-30',
                'estimated_budget' => 55000000.00,
                'reviewer_id' => $pengurus->id,
                'complexity_level' => 'MEDIUM',
                'risk_analysis' => 'Integrasi barcode scanner fisik dan audit opname stok berkala memerlukan optimasi query database.',
                'estimated_cost' => 38000000.00,
                'review_notes' => 'Estimasi anggaran diajukan (Rp 55.000.000) melebihi standar biaya proyek sejenis di TeFa. Mohon sesuaikan harga/anggaran menjadi maksimal Rp 38.000.000 – Rp 40.000.000. Selain itu, mohon lengkapi deskripsi fitur pada modul audit stok opname.',
                'reviewed_at' => '2026-10-26 14:00:00',
                'status_id' => $status('Revision Required'),
            ]
        );
        $pRev->statusHistories()->updateOrCreate(
            ['proposal_id' => $pRev->id, 'status_id' => $status('Revision Required')],
            [
                'note' => 'Estimasi anggaran diajukan (Rp 55.000.000) melebihi standar biaya proyek sejenis di TeFa. Mohon sesuaikan harga/anggaran menjadi maksimal Rp 38.000.000 – Rp 40.000.000. Selain itu, mohon lengkapi deskripsi fitur pada modul audit stok opname.',
                'changed_by' => $pengurus->id,
            ]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 8 — COMPLETED (WICARA)
        // PM: Eri Eli Lavindi | Klien: PT. Maju Bersama Sentosa
        // ════════════════════════════════════════════════════════
        $pWicara = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-372'],
            [
                'client_id' => $picBudi->id,
                'title' => 'WICARA: Voice-Activated Intelligent Community Alert and Response Assistant berbasis IoT LoRa dan Edge AI untuk Mitigasi Tanggap Darurat Bencana',
                'background' => 'WICARA adalah platform IoT dan Edge AI untuk mitigasi bencana banjir dan longsor di permukiman rawan. Menggunakan LoRa E220-400T22D pada ESP32-S3, sistem ini beroperasi tanpa dependensi internet seluler. Saat anomali terdeteksi, node master otomatis memicu Text-to-Speech peringatan suara lokal dan menyebarkan notifikasi real-time ke warga serta dasbor kelurahan. Arsitekturnya berfokus pada ketahanan jaringan blank spot, efisiensi daya, dan otomatisasi keputusan berbasis data spasial.',
                'target_audience' => "Warga / Masyarakat Kawasan Rawan Bencana: Pengguna akhir yang menerima peringatan dini suara otomatis dan notifikasi darurat langsung di perangkat mobile atau melalui unit pengeras suara komunal.\n\nPetugas Siaga / Pengurus Kelurahan (Administrator): Memantau status telemetri sensor secara real-time, mengelola peta risiko wilayah, dan melakukan validasi laporan darurat.\n\nTim Relawan / Search and Rescue (SAR): Memanfaatkan data klaster spasial untuk menentukan titik evakuasi cepat dan jalur distribusi bantuan yang aman.",
                'category_id' => $cat('IoT'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2027-02-01',
                'estimated_budget' => 10000000.00,
                'reviewer_id' => $pengurus->id,
                'review_notes' => 'target pengguna diperjelas',
                'reviewed_at' => '2026-11-04 02:23:23',
                'spk_number' => 'SPK/TEFA/2026/009',
                'scope_of_work' => 'WICARA adalah platform IoT dan Edge AI untuk mitigasi bencana banjir dan longsor di permukiman rawan. Menggunakan LoRa E220-400T22D pada ESP32-S3, sistem ini beroperasi tanpa dependensi internet seluler.',
                'total_amount' => 10000000.00,
                'payment_terms_description' => 'Termin pembayaran telah disepakati sesuai SPK.',
                'contract_file_url' => 'contracts/HbziU6bF2EwTNHws6q1MhvLELS7tihEmZ07Nkf26.docx',
                'is_signed' => false,
                'project_code' => 'PRJ-2026/003',
                'pm_id' => $dEri->id,
                'start_date' => '2026-11-04',
                'target_completion_date' => '2027-02-01',
                'bast_number' => 'BAST/TEFA/2026/001',
                'bast_document_url' => $bastDocUrl,
                'repository_url' => 'https://github.com/delafjr/tevara',
                'app_url' => 'https://github.com/delafjr/tevara',
                'documentation_url' => $apiDocUrl,
                'user_manual_file_url' => $manualDocUrl,
                'handover_deliverables' => [
                    ['name' => 'Alat IoT Kelurahan', 'type' => 'physical', 'unit' => 'unit', 'notes' => '', 'quantity' => 1, 'condition' => 'good'],
                    ['name' => 'Alat IoT telemetry', 'type' => 'physical', 'unit' => 'unit', 'notes' => '', 'quantity' => 5, 'condition' => 'good'],
                    ['name' => 'website', 'type' => 'digital', 'unit' => 'unit', 'notes' => '', 'quantity' => 1, 'condition' => 'good'],
                ],
                'handover_date' => '2026-11-29',
                'client_signoff_name' => 'Budi Santoso',
                'client_approved' => true,
                'bast_approved_at' => '2026-11-29 06:52:32',
                'has_warranty' => true,
                'warranty_months' => 3,
                'maintenance_months' => 0,
                'warranty_start_date' => '2026-11-30',
                'warranty_end_date' => '2027-02-28',
                'status_id' => $status('Completed'),
                'overall_progress' => 100.00,
            ]
        );

        Module::firstOrCreate(
            ['proposal_id' => $pWicara->id, 'title' => 'Laporan Export PDF'],
            [
                'description' => 'laporan bencana dapat di export dalam format PDF',
                'estimated_cost' => 500000.00,
                'status' => 'pending',
            ]
        );

        $teamWicara = [
            [$mDela->id,   $projRole('Fullstack'), '2026-11-04'],
            [$mBaruna->id, $projRole('Frontend'),  '2026-11-04'],
        ];
        $teamMapWicara = [];
        foreach ($teamWicara as [$uid, $rid, $jat]) {
            $m = ProjectTeam::firstOrCreate(
                ['proposal_id' => $pWicara->id, 'user_id' => $uid],
                ['role_id' => $rid, 'joined_at' => $jat]
            );
            $teamMapWicara[$uid] = $m->id;
        }

        // UAT WICARA (3 sesi: 2 PARTIAL lalu 1 PASSED/APPROVED)
        $uatW1 = UatResult::firstOrCreate(
            ['proposal_id' => $pWicara->id, 'session_date' => '2026-11-28', 'overall_result' => 'PARTIAL', 'client_notes' => 'Sesi UAT 1: ditemukan bug pada TTS.'],
            [
                'submitted_by' => $picBudi->id,
                'reviewed_by' => $pengurusKuwat->id,
                'reviewed_at' => '2026-11-28 08:00:00',
                'review_status' => 'READY_FOR_RETEST',
                'client_signoff_name' => 'Budi Santoso',
                'signed_off_at' => '2026-11-28 07:30:00',
            ]
        );
        $uatItemBug = UatItem::firstOrCreate(
            ['uat_result_id' => $uatW1->id, 'feature_name' => 'Modul Pemrosesan Suara & Sintesis Edge AI (Text-to-Speech)'],
            ['result' => 'BUG_FOUND', 'bug_severity' => 'MINOR', 'bug_description' => 'Audio TTS kadang terpotong di kalimat panjang.', 'test_scenario' => 'Uji TTS darurat']
        );
        foreach ([
            'Manajemen Barang',
            'Modul Dasbor Spasial & Manajemen Risiko (Web-GIS)',
            'Modul Automasi Eskalasi & Notifikasi Multi-Kanal (n8n / Backend Cron)',
            'Modul Autentikasi & Manajemen Pengguna Berbasis Peran (RBAC)',
        ] as $feat) {
            UatItem::firstOrCreate(
                ['uat_result_id' => $uatW1->id, 'feature_name' => $feat],
                ['result' => 'PASSED', 'test_scenario' => 'Uji fungsional']
            );
        }

        $uatW2 = UatResult::firstOrCreate(
            ['proposal_id' => $pWicara->id, 'session_date' => '2026-11-28', 'overall_result' => 'PARTIAL', 'client_notes' => 'Sesi UAT 2: Web-GIS perlu perbaikan filter klaster.'],
            [
                'submitted_by' => $picBudi->id,
                'reviewed_by' => $pengurusKuwat->id,
                'reviewed_at' => '2026-11-28 11:00:00',
                'review_status' => 'READY_FOR_RETEST',
                'client_signoff_name' => 'Budi Santoso',
                'signed_off_at' => '2026-11-28 10:30:00',
            ]
        );
        $uatItemFail = UatItem::firstOrCreate(
            ['uat_result_id' => $uatW2->id, 'feature_name' => 'Modul Dasbor Spasial & Manajemen Risiko (Web-GIS)'],
            ['result' => 'FAILED', 'bug_severity' => 'MAJOR', 'bug_description' => 'Filter klaster spasial belum sinkron dengan status sensor.', 'test_scenario' => 'Uji peta Web-GIS']
        );
        foreach ([
            'Manajemen Barang',
            'Modul Pemrosesan Suara & Sintesis Edge AI (Text-to-Speech)',
            'Modul Automasi Eskalasi & Notifikasi Multi-Kanal (n8n / Backend Cron)',
            'Modul Autentikasi & Manajemen Pengguna Berbasis Peran (RBAC)',
        ] as $feat) {
            UatItem::firstOrCreate(
                ['uat_result_id' => $uatW2->id, 'feature_name' => $feat],
                ['result' => 'PASSED', 'test_scenario' => 'Uji fungsional']
            );
        }

        $uatW3 = UatResult::firstOrCreate(
            ['proposal_id' => $pWicara->id, 'session_date' => '2026-11-28', 'overall_result' => 'PASSED'],
            [
                'submitted_by' => $picBudi->id,
                'reviewed_by' => $pengurusKuwat->id,
                'reviewed_at' => '2026-11-28 15:00:00',
                'review_status' => 'APPROVED',
                'client_notes' => 'Seluruh fitur WICARA berjalan normal dan siap diserahterimakan.',
                'client_signoff_name' => 'Budi Santoso',
                'signed_off_at' => '2026-11-28 14:30:00',
            ]
        );
        foreach ([
            'Manajemen Barang',
            'Modul Pemrosesan Suara & Sintesis Edge AI (Text-to-Speech)',
            'Modul Dasbor Spasial & Manajemen Risiko (Web-GIS)',
            'Modul Automasi Eskalasi & Notifikasi Multi-Kanal (n8n / Backend Cron)',
            'Modul Autentikasi & Manajemen Pengguna Berbasis Peran (RBAC)',
        ] as $feat) {
            UatItem::firstOrCreate(
                ['uat_result_id' => $uatW3->id, 'feature_name' => $feat],
                ['result' => 'PASSED', 'test_scenario' => 'Uji fungsional akhir']
            );
        }

        $tasksWicara = [
            ['title' => 'design pcb', 'user' => $mBaruna, 'uat_item_id' => null],
            ['title' => 'buat program esp32', 'user' => $mDela, 'uat_item_id' => null],
            ['title' => 'Integrasi Komunikasi Sensor LoRa & Kalibrasi Water Level', 'user' => $mDela, 'uat_item_id' => null],
            ['title' => 'Implementasi Engine Edge Text-to-Speech (TTS) Peringatan Dini', 'user' => $mDela, 'uat_item_id' => null],
            ['title' => 'Pengembangan Dasbor Web-GIS Pemantauan Spasial Node', 'user' => $mBaruna, 'uat_item_id' => null],
            ['title' => 'Otomasi Notifikasi Darurat Bot Telegram & Webhook n8n', 'user' => $mDela, 'uat_item_id' => null],
            ['title' => 'Implementasi RBAC & Audit Log Aktivitas Pengguna', 'user' => $mBaruna, 'uat_item_id' => null],
            ['title' => 'Tindak lanjut UAT: Modul Pemrosesan Suara & Sintesis Edge AI (Text-to-Speech)', 'user' => $mBaruna, 'uat_item_id' => $uatItemBug->id],
            ['title' => 'Tindak lanjut UAT: Modul Dasbor Spasial & Manajemen Risiko (Web-GIS)', 'user' => $mDela, 'uat_item_id' => $uatItemFail->id],
        ];
        foreach ($tasksWicara as $t) {
            Task::firstOrCreate(
                ['proposal_id' => $pWicara->id, 'title' => $t['title']],
                [
                    'project_team_id' => $teamMapWicara[$t['user']->id] ?? null,
                    'uat_item_id' => $t['uat_item_id'],
                    'priority' => 'HIGH',
                    'due_date' => '2026-11-28',
                    'status' => 'DONE',
                    'achieved_summary' => 'Diselesaikan dan diverifikasi oleh PM.',
                    'progress_percentage' => 100,
                    'pm_status' => 'APPROVED',
                    'pm_reviewed_at' => '2026-11-28 12:00:00',
                ]
            );
        }

        ProjectMaintenance::firstOrCreate(
            ['proposal_id' => $pWicara->id, 'type' => 'warranty'],
            [
                'duration_months' => 3,
                'start_date' => '2026-11-30',
                'end_date' => '2027-02-28',
                'status' => 'active',
                'notes' => 'Garansi cacat produk bawaan BAST aktif',
            ]
        );

        foreach ([
            [4, 3000000.00, 'Termin 4', 'INV/2026/000006'],
            [10, 4000000.00, 'Termin 10', 'INV/2026/000007'],
            [16, 3000000.00, 'Termin 16', 'INV/2026/000008'],
        ] as [$seq, $amt, $note, $inv]) {
            Payment::firstOrCreate(
                ['proposal_id' => $pWicara->id, 'term_sequence' => $seq, 'payment_type' => 'project'],
                [
                    'amount' => $amt,
                    'verification_notes' => $note,
                    'status' => 'PENDING',
                    'invoice_number' => $inv,
                ]
            );
        }

        $pWicara->statusHistories()->firstOrCreate(
            ['proposal_id' => $pWicara->id, 'status_id' => $status('Submitted')],
            ['note' => 'Proposal diajukan', 'changed_by' => $picBudi->id]
        );
        $pWicara->statusHistories()->firstOrCreate(
            ['proposal_id' => $pWicara->id, 'status_id' => $status('Active')],
            ['note' => 'Proposal disetujui & SPK/Kontrak diterbitkan', 'changed_by' => $pengurus->id]
        );
        $pWicara->statusHistories()->firstOrCreate(
            ['proposal_id' => $pWicara->id, 'status_id' => $status('Completed')],
            ['note' => 'BAST disetujui klien: BAST/TEFA/2026/001', 'changed_by' => $picBudi->id]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 9 — ACTIVE (ArthaWarga)
        // PM: Suko Tyas Pernanda | Klien: PT. Maju Bersama Sentosa
        // ════════════════════════════════════════════════════════
        $pArtha = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-420'],
            [
                'client_id' => $picBudi->id,
                'title' => 'ArthaWarga: Aplikasi Pengelolaan Keuangan & Iuran Warga RT Berbasis Mobile',
                'background' => 'ArthaWarga adalah aplikasi mobile yang dirancang untuk mendigitalisasi pencatatan keuangan dan pembayaran iuran rutin (seperti iuran kas RT, kebersihan, dan keamanan) di lingkungan Rukun Tetangga. Aplikasi ini menghadirkan transparansi finansial melalui laporan keuangan yang dapat diakses warga secara real-time, mempermudah pengurus RT dalam melakukan rekonsiliasi dana, serta menyediakan fitur pengingat pembayaran otomatis (payment reminder) guna meminimalisir keterlambatan iuran warga.',
                'target_audience' => "Warga / Kepala Keluarga: Melakukan pembayaran iuran secara digital, melihat riwayat transaksi, serta memantau laporan transparansi kas RT.\nPengurus RT (Bendahara & Ketua RT): Mencatat pemasukan/pengeluaran, memverifikasi status pembayaran warga, dan menghasilkan laporan keuangan berkala.",
                'category_id' => $cat('Mobile'),
                'delivery_type' => 'source_code',
                'desired_deadline' => '2027-02-02',
                'estimated_budget' => 5000000.00,
                'reviewer_id' => $pengurusKuwat->id,
                'review_notes' => 'harganya kurang',
                'reviewed_at' => '2026-11-08 14:38:14',
                'spk_number' => 'SPK/TEFA/2026/016',
                'scope_of_work' => 'ArthaWarga adalah aplikasi mobile yang dirancang untuk mendigitalisasi pencatatan keuangan dan pembayaran iuran rutin di lingkungan Rukun Tetangga.',
                'total_amount' => 5000000.00,
                'payment_terms_description' => 'Termin pembayaran telah disepakati sesuai SPK.',
                'contract_file_url' => 'contracts/SPK-TEFA-2026-016.docx',
                'is_signed' => false,
                'project_code' => 'PRJ-2026/004',
                'pm_id' => $dSuko->id,
                'start_date' => '2026-11-17',
                'target_completion_date' => '2027-02-02',
                'documentation_url' => 'handover-documents/c31bG5Ij96QRdts7yInlCmKEQsqcs8Z80C779fWM.pdf',
                'client_signoff_name' => 'Budi Santoso',
                'client_approved' => false,
                'has_warranty' => false,
                'warranty_months' => null,
                'maintenance_months' => 0,
                'status_id' => $status('Active'),
                'overall_progress' => 0.00,
            ]
        );

        foreach ([
            [$mDela->id, $projRole('Fullstack'), '2026-11-17'],
            [$mAang->id, $projRole('Frontend'),  '2026-11-17'],
        ] as [$uid, $rid, $jat]) {
            ProjectTeam::firstOrCreate(
                ['proposal_id' => $pArtha->id, 'user_id' => $uid],
                ['role_id' => $rid, 'joined_at' => $jat]
            );
        }

        Payment::firstOrCreate(
            ['proposal_id' => $pArtha->id, 'term_sequence' => 1, 'payment_type' => 'project'],
            [
                'amount' => 1500000.00,
                'payment_date' => '2026-11-26',
                'payment_method' => 'BANK_TRANSFER',
                'proof_url' => $proofImg2,
                'verified_by' => $pengurusWiktasari->id,
                'verified_at' => '2026-11-26 01:09:54',
                'verification_notes' => 'Bukti transfer telah dikonfirmasi valid dan dana masuk ke rekening Giro Politeknik.',
                'status' => 'VERIFIED',
            ]
        );
        Payment::firstOrCreate(
            ['proposal_id' => $pArtha->id, 'term_sequence' => 2, 'payment_type' => 'project'],
            [
                'amount' => 2000000.00,
                'payment_date' => '2026-12-17',
                'verification_notes' => 'Termin 2 - Progress Sprint Utama (40%)',
                'status' => 'PENDING',
            ]
        );
        Payment::firstOrCreate(
            ['proposal_id' => $pArtha->id, 'term_sequence' => 3, 'payment_type' => 'project'],
            [
                'amount' => 1500000.00,
                'payment_date' => '2027-02-02',
                'verification_notes' => 'Termin 3 - Pelunasan & BAST (30%)',
                'status' => 'PENDING',
            ]
        );

        $pArtha->statusHistories()->firstOrCreate(
            ['proposal_id' => $pArtha->id, 'status_id' => $status('Submitted')],
            ['note' => 'Proposal diajukan', 'changed_by' => $picBudi->id]
        );
        $pArtha->statusHistories()->firstOrCreate(
            ['proposal_id' => $pArtha->id, 'status_id' => $status('Active')],
            ['note' => 'Proposal disetujui & SPK/Kontrak diterbitkan', 'changed_by' => $pengurusKuwat->id]
        );

        // ════════════════════════════════════════════════════════
        // PROPOSAL 10 — SUBMITTED (KostTrack)
        // Klien: PT. Maju Bersama Sentosa
        // ════════════════════════════════════════════════════════
        $pKost = Proposal::firstOrCreate(
            ['proposal_code' => 'PRSL-2026-798'],
            [
                'client_id' => $picBudi->id,
                'title' => 'KostTrack: Aplikasi Manajemen Operasional, Tagihan, dan Komplain Penghuni Indekos',
                'background' => 'KostTrack adalah platform manajemen indekos berbasis web yang menjembatani komunikasi dan administrasi antara pemilik kos dengan anak kos. Aplikasi ini mengotomatiskan pembuatan tagihan sewa bulanan, pencatatan pembayaran dengan bukti transfer, serta menyediakan sistem tiket laporan kerusakan fasilitas (seperti AC mati, keran bocor, atau Wi-Fi bermasalah) agar penanganannya terpantau jelas tanpa tenggelam di grup WhatsApp.',
                'target_audience' => "Penghuni Kos (Anak Kos): Melihat status tagihan sewa, mengunggah bukti pembayaran, serta mengajukan dan memantau progres komplain fasilitas kamar.\n\nPemilik / Pengelola Kos: Memantau okupansi kamar yang kosong/terisi, memverifikasi pembayaran sewa bulanan, dan menindaklanjuti tiket kerusakan fasilitas.",
                'category_id' => $cat('Web'),
                'delivery_type' => 'tefa_managed',
                'desired_deadline' => '2027-02-19',
                'estimated_budget' => 4500000.00,
                'has_warranty' => true,
                'warranty_months' => 12,
                'maintenance_months' => 0,
                'status_id' => $status('Submitted'),
                'overall_progress' => 0.00,
            ]
        );

        ProjectMaintenance::firstOrCreate(
            ['proposal_id' => $pKost->id, 'type' => 'warranty'],
            [
                'duration_months' => 12,
                'status' => 'pending',
                'notes' => 'Garansi cacat produk bawaan BAST',
            ]
        );

        $pKost->statusHistories()->firstOrCreate(
            ['proposal_id' => $pKost->id, 'status_id' => $status('Submitted')],
            ['note' => 'Proposal diajukan', 'changed_by' => $picBudi->id]
        );
    }
}
