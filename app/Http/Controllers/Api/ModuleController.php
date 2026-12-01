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
use OpenApi\Attributes as OA;

final class ModuleController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * GET /proposals/{id}/modules
     * List modules associated with a proposal.
     */
    #[OA\Get(
        path: '/proposals/{id}/modules',
        summary: 'Daftar modul tambahan proyek (Klien / Pengurus TeFa)',
        description: 'Mengambil daftar pengajuan modul tambahan pasca serah terima (BAST) untuk proposal tertentu.',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'ID Proposal', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Daftar modul tambahan proyek',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Daftar modul tambahan proyek.'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'proposal_id', type: 'integer', example: 1),
                                    new OA\Property(property: 'title', type: 'string', example: 'Integrasi Payment Gateway'),
                                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Penambahan fitur pembayaran otomatis via Midtrans.'),
                                    new OA\Property(property: 'estimated_cost', type: 'number', example: 2500000),
                                    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'waiting_payment', 'approved', 'rejected'], example: 'pending'),
                                    new OA\Property(property: 'payment_id', type: 'integer', nullable: true, example: null),
                                    new OA\Property(property: 'reviewer_notes', type: 'string', nullable: true, example: null),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Akses ditolak'),
            new OA\Response(response: 404, description: 'Proposal tidak ditemukan'),
        ]
    )]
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
    #[OA\Post(
        path: '/proposals/{id}/modules',
        summary: 'Ajukan modul tambahan baru (Hanya Klien)',
        description: 'Klien pemilik proyek yang sudah melalui serah terima (BAST disetujui) mengajukan permintaan modul tambahan baru untuk direview Pengurus TeFa.',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'ID Proposal', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'estimated_cost'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Integrasi Payment Gateway'),
                    new OA\Property(property: 'description', type: 'string', maxLength: 2000, nullable: true, example: 'Penambahan fitur pembayaran otomatis via Midtrans.'),
                    new OA\Property(property: 'estimated_cost', type: 'number', minimum: 0, example: 2500000),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Pengajuan modul tambahan berhasil dikirim',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Pengajuan modul tambahan berhasil dikirim ke Pengurus TeFa.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Akses ditolak (hanya klien pemilik proposal)'),
            new OA\Response(response: 404, description: 'Proposal tidak ditemukan'),
            new OA\Response(response: 422, description: 'Validasi gagal atau proyek belum melalui serah terima (BAST)'),
        ]
    )]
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
    #[OA\Patch(
        path: '/proposals/{id}/modules/{moduleId}/review',
        summary: 'Review pengajuan modul tambahan (Pengurus TeFa)',
        description: 'Pengurus TeFa menyetujui modul tambahan (otomatis menerbitkan termin pembayaran bertipe module dengan status waiting_payment) atau menolak pengajuan dengan alasan penolakan.',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'ID Proposal', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'moduleId', in: 'path', required: true, description: 'ID Modul', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['decision'],
                properties: [
                    new OA\Property(property: 'decision', type: 'string', enum: ['approved', 'rejected'], example: 'approved'),
                    new OA\Property(property: 'price', type: 'number', minimum: 0, nullable: true, example: 3000000, description: 'Harga final modul (opsional jika approved, default mengikuti estimated_cost)'),
                    new OA\Property(property: 'reviewer_notes', type: 'string', maxLength: 1000, nullable: true, example: 'Disetujui dengan estimasi pengerjaan 2 minggu.', description: 'Wajib diisi jika decision=rejected'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pengajuan modul berhasil direview',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Modul disetujui dan tagihan pembayaran telah diterbitkan.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Akses ditolak (hanya pengurus_tefa)'),
            new OA\Response(response: 404, description: 'Proposal atau modul tidak ditemukan'),
            new OA\Response(response: 422, description: 'Modul sudah diproses sebelumnya atau validasi gagal'),
        ]
    )]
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
