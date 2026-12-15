<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $user = fn(string $email) => User::where('email', $email)->first();
        $prop = fn(string $code)  => Proposal::where('proposal_code', $code)->first();

        $pengurus  = $user('tevara.trk2026@gmail.com');
        $kuwat     = $user('kuwatsantoso@polines.ac.id');
        $picBudi   = $user('budi.santoso@majubersamasentosa.co.id');
        $picDewi   = $user('dewi.rahayu@teknologinusantara.id');
        $picAgus   = $user('agus.widodo@diskominfo.semarangkota.go.id');
        $picHendra = $user('hendra.kusuma@digitalsolusi.id');

        $dEri    = $user('erielilavindi@polines.ac.id');
        $dAfandi = $user('afandi@polines.ac.id');
        $dAngga  = $user('anggawahyuwibowo@polines.ac.id');
        $dSuko   = $user('sukotyaspernanda@polines.ac.id');

        $mDela    = $user('dela.43325207@mhs.polines.ac.id');
        $mJatmiko = $user('miko.43325211@mhs.polines.ac.id');
        $mLaksa   = $user('aksa.43325212@mhs.polines.ac.id');
        $mSatria  = $user('nito.43325221@mhs.polines.ac.id');

        $p1     = $prop('PRSL-2025-001');
        $p2     = $prop('PRSL-2026-001');
        $p3     = $prop('PRSL-2026-002');
        $p5     = $prop('PRSL-2026-004');
        $p7     = $prop('PRSL-2026-005');
        $pWicara = $prop('PRSL-2026-372');
        $pArtha  = $prop('PRSL-2026-420');
        $pKost   = $prop('PRSL-2026-798');

        $items = [
            // Pengurus TeFa
            [
                'user_id'     => $pengurus->id,
                'type'        => 'proposal.submitted',
                'title'       => 'Proposal Baru Masuk',
                'message'     => "Budi Santoso mengajukan proposal {$pKost->proposal_code} - {$pKost->title}.",
                'proposal_id' => $pKost->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $pengurus->id,
                'type'        => 'maintenance.module_requested',
                'title'       => 'Permintaan Penambahan Modul Baru',
                'message'     => "Budi Santoso mengajukan penambahan modul \"Laporan Export PDF\" pada proyek {$pWicara->proposal_code}.",
                'proposal_id' => $pWicara->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $pengurus->id,
                'type'        => 'handover.approved',
                'title'       => 'BAST Disetujui Klien',
                'message'     => "BAST proyek {$pWicara->proposal_code} - {$pWicara->title} telah disetujui oleh PIC Klien.",
                'proposal_id' => $pWicara->id,
                'read_at'     => '2026-11-29 07:00:00',
            ],
            [
                'user_id'     => $kuwat->id,
                'type'        => 'uat.signed_off',
                'title'       => 'Hasil UAT Disahkan Klien',
                'message'     => "Klien (Agus Widodo) telah menyetujui hasil UAT proyek {$p3->proposal_code} - {$p3->title}. Silakan siapkan dokumen BAST.",
                'proposal_id' => $p3->id,
                'read_at'     => null,
            ],

            // Klien
            [
                'user_id'     => $picBudi->id,
                'type'        => 'handover.document_generated',
                'title'       => 'BAST Siap Diunduh',
                'message'     => "BAST proyek {$pWicara->proposal_code} - {$pWicara->title} telah disetujui. PDF tersedia di halaman serah terima proyek.",
                'proposal_id' => $pWicara->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $picBudi->id,
                'type'        => 'proposal.revision_required',
                'title'       => 'Proposal Perlu Revisi',
                'message'     => "Proposal {$p7->proposal_code} - {$p7->title} perlu direvisi. Catatan: Mohon sesuaikan estimasi anggaran.",
                'proposal_id' => $p7->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $picBudi->id,
                'type'        => 'maintenance.ticket_resolved',
                'title'       => 'Laporan Error Selesai',
                'message'     => "Tiket \"Gagal reset password\" pada proyek {$p1->proposal_code} telah diselesaikan.",
                'proposal_id' => $p1->id,
                'read_at'     => '2026-11-28 04:00:00',
            ],
            [
                'user_id'     => $picDewi->id,
                'type'        => 'payment.verified',
                'title'       => 'Pembayaran Terverifikasi',
                'message'     => "Pembayaran Termin 1 (Rp 7.800.000) untuk proposal {$p2->proposal_code} telah diverifikasi.",
                'proposal_id' => $p2->id,
                'read_at'     => '2026-02-20 09:00:00',
            ],
            [
                'user_id'     => $picAgus->id,
                'type'        => 'uat.reviewed',
                'title'       => 'Pemeriksaan UAT Selesai',
                'message'     => "Hasil UAT proyek {$p3->proposal_code} - {$p3->title} disetujui.",
                'proposal_id' => $p3->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $picHendra->id,
                'type'        => 'proposal.revision_required',
                'title'       => 'Proposal Perlu Revisi',
                'message'     => "Proposal {$p5->proposal_code} - {$p5->title} perlu direvisi. Catatan: Mohon lengkapi detail fitur interaktif.",
                'proposal_id' => $p5->id,
                'read_at'     => null,
            ],

            // PM (Dosen)
            [
                'user_id'     => $dAfandi->id,
                'type'        => 'proposal.pm_assigned',
                'title'       => 'Anda Ditugaskan sebagai PM',
                'message'     => "Anda ditugaskan sebagai Project Manager untuk proposal {$p2->proposal_code} - {$p2->title}.",
                'proposal_id' => $p2->id,
                'read_at'     => '2026-02-20 08:30:00',
            ],
            [
                'user_id'     => $dAfandi->id,
                'type'        => 'task.progress_submitted',
                'title'       => 'Laporan Progres Baru',
                'message'     => 'Laksamana Agung Hadi Nugroho mengirim laporan progres task "API integrasi sensor data (MQTT)" (70%).',
                'proposal_id' => $p2->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $dAngga->id,
                'type'        => 'handover.ready_to_prepare',
                'title'       => 'Siapkan BAST Proyek',
                'message'     => "Klien (Agus Widodo) telah menyetujui hasil UAT proyek {$p3->proposal_code} - {$p3->title}. Mohon segera siapkan dokumen BAST.",
                'proposal_id' => $p3->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $dEri->id,
                'type'        => 'handover.approved',
                'title'       => 'BAST Disetujui Klien',
                'message'     => "BAST proyek {$pWicara->proposal_code} - {$pWicara->title} telah disetujui oleh PIC Klien.",
                'proposal_id' => $pWicara->id,
                'read_at'     => '2026-11-29 07:15:00',
            ],
            [
                'user_id'     => $dSuko->id,
                'type'        => 'proposal.pm_assigned',
                'title'       => 'Anda Ditugaskan sebagai PM',
                'message'     => "Anda ditugaskan sebagai Project Manager untuk proposal {$pArtha->proposal_code} - {$pArtha->title}.",
                'proposal_id' => $pArtha->id,
                'read_at'     => null,
            ],

            // Mahasiswa
            [
                'user_id'     => $mDela->id,
                'type'        => 'project.team_assigned',
                'title'       => 'Anda Ditambahkan ke Proyek',
                'message'     => "Anda ditambahkan ke tim proyek {$pArtha->proposal_code} - {$pArtha->title} sebagai Fullstack.",
                'proposal_id' => $pArtha->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $mJatmiko->id,
                'type'        => 'task.assigned',
                'title'       => 'Task Baru',
                'message'     => "Anda mendapat task \"Sistem alert threshold otomatis\" pada proyek {$p2->proposal_code}.",
                'proposal_id' => $p2->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $mLaksa->id,
                'type'        => 'task.reviewed',
                'title'       => 'Review Task',
                'message'     => 'Task "API integrasi sensor data (MQTT)" telah direview: NEEDS_IMPROVEMENT.',
                'proposal_id' => $p2->id,
                'read_at'     => null,
            ],
            [
                'user_id'     => $mSatria->id,
                'type'        => 'project.team_assigned',
                'title'       => 'Anda Ditambahkan ke Proyek',
                'message'     => "Anda ditambahkan ke tim proyek {$p3->proposal_code} - {$p3->title} sebagai Fullstack.",
                'proposal_id' => $p3->id,
                'read_at'     => '2026-01-27 10:00:00',
            ],
        ];

        foreach ($items as $item) {
            Notification::firstOrCreate(
                [
                    'user_id'     => $item['user_id'],
                    'type'        => $item['type'],
                    'proposal_id' => $item['proposal_id'],
                    'title'       => $item['title'],
                ],
                [
                    'message' => $item['message'],
                    'read_at' => $item['read_at'],
                ]
            );
        }
    }
}
