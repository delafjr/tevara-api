<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Payment;
use App\Models\Proposal;
use App\Services\NotificationService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ModuleController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * GET /proposals/{id}/modules
     * List modules associated with a proposal.
     */
    public function index(Request $request, int $id): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        $this->authorizeAccess($proposal, $request);

        $modules = Module::where('proposal_id', $proposal->id)->latest()->get();

        return $this->ok('Daftar modul tambahan proyek.', $modules);
    }

    /**
     * POST /proposals/{id}/modules
     * Klien mengajukan tambahan module baru (setelah handover).
     */
    public function store(Request $request, int $id): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        abort_unless($request->user()->hasAnyRole(['klien', 'jurusan']), 403, 'Hanya klien atau jurusan yang dapat mengajukan modul tambahan.');
        abort_unless($proposal->client_id === $request->user()->id, 403, 'Akses ditolak.');
        abort_unless($proposal->client_approved, 422, 'Proyek belum melalui serah terima (BAST).');

        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:2000'],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $module = Module::create([
            'proposal_id'    => $proposal->id,
            'title'          => $validated['title'],
            'description'    => $validated['description'] ?? null,
            'estimated_cost' => $validated['estimated_cost'],
            'status'         => 'pending', // pending approval by Pengurus TeFa
        ]);

        $code = $proposal->project_code ?? $proposal->proposal_code;

        // Notifikasi ke semua Pengurus TeFa
        $this->notifications->notifyRole('pengurus_tefa', 'maintenance.module_requested', [
            'client' => $request->user()->name,
            'module' => $module->title,
            'cost'   => number_format((float) $module->estimated_cost, 0, ',', '.'),
            'code'   => $code,
        ], $proposal->id);

        return $this->created('Pengajuan modul tambahan berhasil dikirim ke Pengurus TeFa.', $module);
    }

    /**
     * PATCH /proposals/{id}/modules/{moduleId}/review
     * Pengurus TeFa menyetujui (menerbitkan tagihan) atau menolak modul tambahan.
     */
    public function review(Request $request, int $id, int $moduleId): JsonResponse
    {
        abort_unless($request->user()->hasRole('pengurus_tefa'), 403, 'Hanya Pengurus TeFa yang dapat mereview modul.');

        $proposal = Proposal::findOrFail($id);
        $module = Module::where('proposal_id', $proposal->id)->findOrFail($moduleId);

        abort_if($module->status !== 'pending', 422, 'Pengajuan modul ini sudah diproses sebelumnya.');

        $validated = $request->validate([
            'decision'       => ['required', 'in:approved,rejected'],
            'price'          => ['nullable', 'numeric', 'min:0'],
            'reviewer_notes' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ], [
            'reviewer_notes.required_if' => 'Alasan penolakan wajib diisi agar klien mengetahui penyebabnya.',
        ]);

        $code = $proposal->project_code ?? $proposal->proposal_code;

        if ($validated['decision'] === 'approved') {
            $price = (float) ($validated['price'] ?? $module->estimated_cost);
            $deadline = now()->addDays(7);

            $payment = DB::transaction(function () use ($proposal, $module, $price, $deadline) {
                $maxSeq = Payment::where('proposal_id', $proposal->id)->max('term_sequence') ?? 0;
                $nextSeq = $maxSeq + 1;

                $year = date('Y');
                $invoiceNumber = sprintf('INV/%s/%06d', $year, (int) (Payment::max('id') ?? 0) + 1);

                $payment = Payment::create([
                    'proposal_id'    => $proposal->id,
                    'term_sequence'  => $nextSeq,
                    'payment_type'   => 'module',
                    'description'    => "Pembayaran Modul Tambahan: {$module->title}",
                    'amount'         => $price,
                    'due_date'       => $deadline->toDateString(),
                    'invoice_number' => $invoiceNumber,
                    'status'         => 'PENDING',
                ]);

                $module->update([
                    'status'         => 'waiting_payment',
                    'estimated_cost' => $price,
                    'payment_id'     => $payment->id,
                    'reviewer_notes' => $validated['reviewer_notes'] ?? null,
                ]);

                return $payment;
            });

            $this->notifications->notifyClient($proposal, 'maintenance.module_approved', [
                'module'   => $module->title,
                'price'    => number_format($price, 0, ',', '.'),
                'deadline' => $deadline->translatedFormat('d M Y H:i'),
                'code'     => $code,
            ]);

            return $this->ok('Modul disetujui dan tagihan pembayaran telah diterbitkan.', [
                'module'  => $module->fresh(),
                'payment' => $payment,
            ]);
        }

        $module->update([
            'status'         => 'rejected',
            'reviewer_notes' => $validated['reviewer_notes'],
        ]);

        $this->notifications->notifyClient($proposal, 'maintenance.module_rejected', [
            'module' => $module->title,
            'reason' => $validated['reviewer_notes'],
            'code'   => $code,
        ]);

        return $this->ok('Pengajuan modul tambahan telah ditolak.', $module->fresh());
    }

    private function authorizeAccess(Proposal $proposal, Request $request): void
    {
        $user = $request->user();
        if ($user->hasAnyRole(['klien', 'jurusan']) && $proposal->client_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }
    }
}
