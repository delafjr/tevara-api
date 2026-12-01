<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceTicket;
use App\Models\Proposal;
use App\Services\CloudinaryService;
use App\Services\NotificationService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

final class MaintenanceTicketController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly CloudinaryService $cloudinary
    ) {}

    #[OA\Get(
        path: '/proposals/{id}/maintenance-tickets',
        summary: 'Daftar tiket maintenance sebuah proyek',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Daftar tiket maintenance')]
    )]
    public function index(Request $request, int|string $id): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        $this->authorizeAccess($proposal, $request);

        $tickets = MaintenanceTicket::where('proposal_id', $proposal->id)
            ->with([
                'reporter:id,name',
                'handler:id,name',
            ])
            ->latest()
            ->get();

        return $this->ok('Daftar tiket maintenance.', $tickets);
    }

    #[OA\Post(
        path: '/proposals/{id}/maintenance-tickets',
        summary: 'Buat tiket maintenance / laporan bug baru (Hanya Klien)',
        description: 'Hanya klien pemilik proyek yang dapat melaporkan bug / error maintenance. `reported_by` otomatis dari user login klien.',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['title'],
                    properties: [
                        new OA\Property(property: 'title', type: 'string', maxLength: 255),
                        new OA\Property(property: 'description', type: 'string', nullable: true),
                        new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high'], example: 'medium'),
                        new OA\Property(property: 'image', type: 'string', format: 'binary', nullable: true),
                    ]
                )
            )
        ),
        responses: [new OA\Response(response: 201, description: 'Tiket dibuat')]
    )]
    public function store(Request $request, int|string $id): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        $this->authorizeAccess($proposal, $request);

        // Hanya klien / jurusan yang dapat membuka tiket / melaporkan bug
        abort_unless($request->user()->hasAnyRole(['klien', 'jurusan']), 403, 'Hanya klien atau jurusan yang dapat membuat laporan error / tiket maintenance.');

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority'    => ['nullable', 'in:low,medium,high'],
            'image'       => ['nullable', 'image', 'max:10240'],
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $imageUrl = $this->cloudinary->upload($request->file('image'), CloudinaryService::FOLDER_MAINTENANCE, 'image');
        }

        // Proyek dapat menerima tiket jika garansi bawaan masih aktif ATAU memiliki layanan maintenance berbayar yang aktif
        $today = Carbon::today();
        $isWarrantyActive = $proposal->has_warranty && $proposal->warranty_end_date && $proposal->warranty_end_date->gte($today);
        $isMaintenanceActive = $proposal->projectMaintenances()
            ->where('type', 'maintenance')
            ->where('status', 'active')
            ->where('end_date', '>=', $today->toDateString())
            ->exists();

        abort_unless($isWarrantyActive || $isMaintenanceActive, 422, 'Proyek ini tidak memiliki garansi atau layanan maintenance aktif. Tiket maintenance tidak dapat dibuat.');

        $ticket = MaintenanceTicket::create([
            'proposal_id'  => $proposal->id,
            'reported_by'  => $request->user()->id,
            'title'        => $validated['title'],
            'description'  => $validated['description'] ?? null,
            'image_url'    => $imageUrl,
            'priority'     => $validated['priority'] ?? 'medium',
            'status'       => 'open',
        ]);

        $code = $proposal->project_code ?? $proposal->proposal_code;

        // Laporan dari klien → notif ke seluruh pengurus_tefa
        $this->notifications->notifyRole('pengurus_tefa', 'maintenance.ticket_created', [
            'client' => $request->user()->name,
            'ticket' => $ticket->title,
            'code'   => $code,
        ], $proposal->id);

        return $this->created('Tiket maintenance dibuat.', $ticket->load(['reporter:id,name', 'handler:id,name']));
    }

    #[OA\Get(
        path: '/proposals/{id}/maintenance-tickets/{ticketId}',
        summary: 'Detail tiket maintenance',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'ticketId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Detail tiket')]
    )]
    public function show(Request $request, int|string $id, int|string $ticketId): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        $this->authorizeAccess($proposal, $request);

        $ticket = MaintenanceTicket::where('proposal_id', $proposal->id)->findOrFail($ticketId);

        return $this->ok('Detail tiket.', $ticket->load(['reporter:id,name', 'handler:id,name']));
    }

    #[OA\Patch(
        path: '/proposals/{id}/maintenance-tickets/{ticketId}',
        summary: 'Update status/progress tiket (Pengurus TeFa)',
        description: 'Pengurus TeFa dapat mengubah status, menugaskan handler, dan mengisi resolution_notes. Status `resolved` otomatis mengisi `resolved_at`.',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'ticketId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['open', 'in_progress', 'resolved']),
                    new OA\Property(property: 'handled_by', type: 'integer', nullable: true, description: 'ID pengurus tefa yang handle'),
                    new OA\Property(property: 'resolution_notes', type: 'string', nullable: true),
                    new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high']),
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: 'Tiket diperbarui')]
    )]
    public function update(Request $request, int|string $id, int|string $ticketId): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        abort_unless($request->user()->hasRole('pengurus_tefa'), 403, 'Hanya pengurus TeFa yang dapat mengubah status tiket.');

        $ticket = MaintenanceTicket::where('proposal_id', $proposal->id)->findOrFail($ticketId);

        $validated = $request->validate([
            'status'           => ['nullable', 'in:open,in_progress,resolved'],
            'handled_by'       => ['nullable', 'integer', 'exists:users,id'],
            'resolution_notes' => ['nullable', 'string'],
            'priority'         => ['nullable', 'in:low,medium,high'],
            'resolution_image' => ['nullable', 'image', 'max:10240'],
        ]);

        $resolutionImageUrl = null;
        if ($request->hasFile('resolution_image')) {
            $resolutionImageUrl = $this->cloudinary->upload($request->file('resolution_image'), CloudinaryService::FOLDER_MAINTENANCE, 'resolution_image');
        }

        DB::transaction(function () use ($ticket, $validated, $resolutionImageUrl) {
            if (isset($validated['status'])) {
                $ticket->status = $validated['status'];
                if ($validated['status'] === 'resolved' && ! $ticket->resolved_at) {
                    $ticket->resolved_at = now();
                } elseif ($validated['status'] !== 'resolved') {
                    $ticket->resolved_at = null;
                }
            }
            if (array_key_exists('handled_by', $validated)) {
                $ticket->handled_by = $validated['handled_by'];
            }
            if (array_key_exists('resolution_notes', $validated)) {
                $ticket->resolution_notes = $validated['resolution_notes'];
            }
            if ($resolutionImageUrl !== null) {
                $ticket->resolution_image_url = $resolutionImageUrl;
            }
            if (isset($validated['priority'])) {
                $ticket->priority = $validated['priority'];
            }
            $ticket->save();
        });

        $code = $proposal->project_code ?? $proposal->proposal_code;

        if (isset($validated['status'])) {
            if ($validated['status'] === 'resolved') {
                // Notif ke klien bahwa tiket diselesaikan
                $this->notifications->notifyClient($proposal, 'maintenance.ticket_resolved', [
                    'ticket' => $ticket->title,
                    'code'   => $code,
                ]);
            } else {
                $this->notifications->notifyClient($proposal, 'maintenance.ticket_updated', [
                    'ticket' => $ticket->title,
                    'code'   => $code,
                    'status' => match ($validated['status']) {
                        'in_progress' => 'sedang dikerjakan',
                        'open'        => 'dibuka kembali',
                        default       => $validated['status'],
                    },
                ]);
            }
        }

        return $this->ok('Tiket diperbarui.', $ticket->fresh(['reporter:id,name', 'handler:id,name']));
    }

    #[OA\Delete(
        path: '/proposals/{id}/maintenance-tickets/{ticketId}',
        summary: 'Hapus tiket maintenance (Pengurus TeFa)',
        security: [['bearerAuth' => []]],
        tags: ['F-10: Maintenance & Modul Tambahan'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'ticketId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Tiket dihapus')]
    )]
    public function destroy(Request $request, int|string $id, int|string $ticketId): JsonResponse
    {
        $proposal = Proposal::findOrFail($id);
        abort_unless($request->user()->hasRole('pengurus_tefa'), 403, 'Hanya pengurus TeFa yang dapat menghapus tiket.');

        $ticket = MaintenanceTicket::where('proposal_id', $proposal->id)->findOrFail($ticketId);
        $ticket->delete();

        return $this->ok('Tiket dihapus.');
    }

    private function authorizeAccess(Proposal $proposal, Request $request): void
    {
        $user = $request->user();
        if ($user->hasAnyRole(['klien', 'jurusan']) && $proposal->client_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }
    }
}
