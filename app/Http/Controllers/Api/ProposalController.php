<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalStatus;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Proposal',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'proposal_code', type: 'string', example: 'PRO-2026-0001'),
        new OA\Property(property: 'title', type: 'string', example: 'Sistem Informasi Manajemen Proyek TeFa'),
        new OA\Property(property: 'background', type: 'string', example: 'Latar belakang proyek...'),
        new OA\Property(property: 'target_audience', type: 'string', nullable: true, example: 'Mahasiswa dan dosen'),
        new OA\Property(property: 'desired_deadline', type: 'string', format: 'date', nullable: true, example: '2026-12-31'),
        new OA\Property(property: 'estimated_budget', type: 'number', format: 'double', nullable: true, example: 15000000),
        new OA\Property(property: 'attachment_url', type: 'string', nullable: true),
        new OA\Property(property: 'complexity_level', type: 'string', enum: ['LOW', 'MEDIUM', 'HIGH'], nullable: true),
        new OA\Property(property: 'risk_analysis', type: 'string', nullable: true),
        new OA\Property(property: 'estimated_cost', type: 'number', format: 'double', nullable: true),
        new OA\Property(property: 'review_notes', type: 'string', nullable: true),
        new OA\Property(property: 'reviewed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'spk_number', type: 'string', nullable: true, example: 'SPK-2026-001'),
        new OA\Property(property: 'scope_of_work', type: 'string', nullable: true),
        new OA\Property(property: 'total_amount', type: 'number', format: 'double', nullable: true),
        new OA\Property(property: 'payment_terms_description', type: 'string', nullable: true),
        new OA\Property(property: 'contract_file_url', type: 'string', nullable: true),
        new OA\Property(property: 'is_signed', type: 'boolean', example: false),
        new OA\Property(property: 'signed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'project_code', type: 'string', nullable: true, example: 'PRJ-2026-0001'),
        new OA\Property(property: 'pm_id', type: 'integer', nullable: true),
        new OA\Property(property: 'start_date', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'target_completion_date', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'actual_completion_date', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'bast_number', type: 'string', nullable: true),
        new OA\Property(property: 'repository_url', type: 'string', nullable: true),
        new OA\Property(property: 'documentation_url', type: 'string', nullable: true),
        new OA\Property(property: 'user_manual_url', type: 'string', nullable: true),
        new OA\Property(property: 'user_manual_file_url', type: 'string', nullable: true),
        new OA\Property(property: 'handover_notes', type: 'string', nullable: true),
        new OA\Property(property: 'handover_date', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'client_signoff_name', type: 'string', nullable: true),
        new OA\Property(property: 'client_approved', type: 'boolean', example: false),
        new OA\Property(property: 'bast_approved_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'status_id', type: 'integer', example: 1),
        new OA\Property(property: 'status', ref: '#/components/schemas/ProposalStatus', nullable: true),
        new OA\Property(property: 'category', ref: '#/components/schemas/ProposalCategory', nullable: true),
        new OA\Property(property: 'client', ref: '#/components/schemas/User', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'ProposalStatus',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Submitted'),
    ]
)]
#[OA\Schema(
    schema: 'ProposalCategory',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Web Application'),
    ]
)]
#[OA\Schema(
    schema: 'ProposalListItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'proposal_code', type: 'string', example: 'PRSL-2026-001'),
        new OA\Property(property: 'project_code', type: 'string', nullable: true, example: 'PRJ-2026/001'),
        new OA\Property(property: 'client_name', type: 'string', example: 'PT. Maju Bersama Sentosa'),
        new OA\Property(property: 'title', type: 'string', example: 'Sistem Informasi Inventaris'),
        new OA\Property(property: 'background', type: 'string', example: 'Latar belakang proyek...'),
        new OA\Property(property: 'target_audience', type: 'string', nullable: true, example: 'Staff gudang dan admin inventory'),
        new OA\Property(property: 'category_name', type: 'string', nullable: true, example: 'Web'),
        new OA\Property(property: 'status', type: 'string', example: 'Submitted'),
        new OA\Property(property: 'desired_deadline', type: 'string', format: 'date', nullable: true, example: '2027-02-01'),
        new OA\Property(property: 'estimated_budget', type: 'string', nullable: true, example: '10000000.00'),
    ]
)]
#[OA\Schema(
    schema: 'ProposalPendingDetail',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 13),
        new OA\Property(property: 'proposal_code', type: 'string', example: 'PRSL-2026-490'),
        new OA\Property(property: 'title', type: 'string', example: 'Sistem Informasi Inventaris'),
        new OA\Property(property: 'background', type: 'string', example: 'Latar belakang proyek...'),
        new OA\Property(property: 'target_audience', type: 'string', nullable: true, example: 'Staff gudang dan admin inventory'),
        new OA\Property(property: 'category_name', type: 'string', nullable: true, example: 'Web'),
        new OA\Property(property: 'status', type: 'string', example: 'Submitted'),
        new OA\Property(property: 'desired_deadline', type: 'string', format: 'date', nullable: true, example: '2027-02-01'),
        new OA\Property(property: 'estimated_budget', type: 'string', nullable: true, example: '10000000.00'),
        new OA\Property(property: 'client_name', type: 'string', example: 'PT. Maju Bersama Sentosa'),
        new OA\Property(
            property: 'pic',
            type: 'object',
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Budi Santoso'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'budi.santoso@majubersamasentosa.co.id'),
                new OA\Property(property: 'no_hp', type: 'string', nullable: true, example: '6281234567890'),
            ]
        ),
        new OA\Property(
            property: 'modules',
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'integer', example: 1),
                    new OA\Property(property: 'title', type: 'string', example: 'Manajemen Barang'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'CRUD data barang'),
                ]
            )
        ),
    ]
)]
class ProposalController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    #[OA\Get(
        path: '/proposals',
        summary: 'List semua proposal (Pengurus TeFa)',
        description: 'Mengambil seluruh proposal. Gunakan `status_id` untuk memfilter status tertentu. Hanya dapat diakses oleh pengurus TeFa.',
        security: [['bearerAuth' => []]],
        tags: ['F-02: Review & Validasi'],
        parameters: [
            new OA\Parameter(
                name: 'status_id',
                in: 'query',
                required: false,
                description: 'Filter status tertentu (mis. 2 = Submitted, 5 = Approved).',
                schema: new OA\Schema(type: 'integer', example: 2)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Daftar proposal',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/ProposalListItem')
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (bukan pengurus_tefa)'),
        ]
    )]
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status_id' => ['nullable', 'integer', 'exists:proposal_statuses,id'],
        ]);

        $query = $this->proposalListQuery();

        if (isset($validated['status_id'])) {
            $query->where('status_id', $validated['status_id']);
        }

        return response()->json($this->toProposalList($query->latest()->get()));
    }

    #[OA\Get(
        path: '/proposals/pending',
        summary: 'List proposal pending review (Pengurus TeFa)',
        description: 'Mengambil proposal yang belum disetujui, yaitu status `Submitted` dan `Revision Required`. Hanya dapat diakses oleh pengurus TeFa.',
        security: [['bearerAuth' => []]],
        tags: ['F-02: Review & Validasi'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Daftar proposal pending',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/ProposalListItem')
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (bukan pengurus_tefa)'),
        ]
    )]
    public function pending()
    {
        $proposals = $this->proposalListQuery()
            ->whereIn(
                'status_id',
                ProposalStatus::whereIn('name', ['Submitted', 'Revision Required'])->pluck('id')
            )
            ->latest()
            ->get();

        return response()->json($this->toProposalList($proposals));
    }

    #[OA\Get(
        path: '/proposals/{id}/pending',
        summary: 'Detail proposal pending (Pengurus TeFa)',
        description: 'Mengambil detail proposal berstatus `Submitted` atau `Revision Required`, termasuk data PIC dan seluruh modul. Hanya dapat diakses oleh pengurus TeFa.',
        security: [['bearerAuth' => []]],
        tags: ['F-02: Review & Validasi'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID Proposal',
                schema: new OA\Schema(type: 'integer', example: 13)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Detail proposal pending',
                content: new OA\JsonContent(ref: '#/components/schemas/ProposalPendingDetail')
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (bukan pengurus_tefa)'),
            new OA\Response(response: 404, description: 'Proposal tidak ditemukan atau bukan status pending'),
        ]
    )]
    public function pendingDetail(int $id)
    {
        $proposal = Proposal::with([
            'status:id,name',
            'category:id,name',
            'reviewer:id,name',
            'client.clientPic.clientProfile.user',
            'client.clientProfile.user',
            'modules:id,proposal_id,title,description',
        ])->find($id);

        if (! $proposal || ! in_array($proposal->status?->name, ['Submitted', 'Under Review', 'Revision Required'], true)) {
            return response()->json(['message' => 'Proposal pending tidak ditemukan.'], 404);
        }

        return response()->json([
            'id'               => $proposal->id,
            'proposal_code'    => $proposal->proposal_code,
            'title'            => $proposal->title,
            'background'       => $proposal->background,
            'target_audience'  => $proposal->target_audience,
            'category_id'      => $proposal->category_id,
            'category_name'    => $proposal->category?->name,
            'delivery_type'    => $proposal->delivery_type,
            'has_warranty'     => (bool) $proposal->has_warranty,
            'warranty_months'  => $proposal->warranty_months,
            'status'           => $proposal->status?->name,
            'status_id'        => $proposal->status_id,
            'desired_deadline' => $proposal->desired_deadline?->toDateString(),
            'estimated_budget' => $proposal->estimated_budget,
            'client_name'      => $proposal->client_company_name,
            'review_notes'     => $proposal->review_notes,
            'reviewer'         => $proposal->reviewer ? [
                'id'   => $proposal->reviewer->id,
                'name' => $proposal->reviewer->name,
            ] : null,
            'pic'              => [
                'name'  => $proposal->client?->name,
                'email' => $proposal->client?->email,
                'no_hp' => $proposal->client?->phone_number,
            ],
            'modules'          => $proposal->modules->map(fn ($module) => [
                'id'          => $module->id,
                'title'       => $module->title,
                'description' => $module->description,
            ]),
        ]);
    }

    private function proposalListQuery()
    {
        return Proposal::with([
            'status:id,name',
            'category:id,name',
            'client.clientPic.clientProfile.user',
            'client.clientProfile.user',
        ]);
    }

    private function toProposalList($proposals)
    {
        return $proposals->map(fn (Proposal $proposal) => [
            'id'               => $proposal->id,
            'proposal_code'    => $proposal->proposal_code,
            'client_name'      => $proposal->client_company_name,
            'client_profile_id' => $proposal->client_profile_id ?? $proposal->client?->clientPic?->client_profile_id ?? $proposal->client?->clientProfile?->id,
            'client_company_email' => $proposal->client?->clientPic?->clientProfile?->user?->email
                ?? $proposal->client?->clientProfile?->user?->email,
            'title'            => $proposal->title,
            'background'       => $proposal->background,
            'target_audience'  => $proposal->target_audience,
            'category_name'    => $proposal->category?->name,
            'status'           => $proposal->status?->name,
            'desired_deadline' => $proposal->desired_deadline?->toDateString(),
            'estimated_budget' => $proposal->estimated_budget,
        ]);
    }

    #[OA\Get(
        path: '/proposals/mine',
        summary: 'List proposal milik klien yang login',
        description: 'Mengambil daftar proposal milik klien yang sedang login beserta kategori dan statusnya.',
        security: [['bearerAuth' => []]],
        tags: ['F-01: Pengajuan Proposal'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Daftar proposal klien',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'proposal_code', type: 'string', example: 'PRSL-2025-001'),
                            new OA\Property(property: 'title', type: 'string', example: 'Sistem Informasi Manajemen Teaching Factory'),
                            new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Web'),
                            new OA\Property(property: 'status', type: 'string', nullable: true, example: 'Completed'),
                            new OA\Property(property: 'start_date', type: 'string', format: 'date', nullable: true, example: '2025-03-25'),
                            new OA\Property(property: 'target_completion_date', type: 'string', format: 'date', nullable: true, example: '2025-12-15'),
                        ]
                    )
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (bukan klien)'),
        ]
    )]
    public function mine(Request $request)
    {
        $proposals = Proposal::with([
            'status:id,name',
            'category:id,name',
            'uatResults' => fn ($query) => $query
                ->select('id', 'proposal_id', 'session_date', 'overall_result', 'signed_off_at')
                ->orderByDesc('id'),
            'projectTeams.uatResults' => fn ($query) => $query
                ->select('id', 'project_team_id', 'session_date', 'overall_result', 'signed_off_at')
                ->orderByDesc('id'),
        ])
            ->where('client_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(function (Proposal $proposal) {
                $latestUat = $proposal->uatResults
                    ->concat($proposal->projectTeams->flatMap(fn ($team) => $team->uatResults))
                    ->sortByDesc(fn ($result) => $result->session_date->format('Ymd').str_pad((string) $result->id, 12, '0', STR_PAD_LEFT))
                    ->first();
                $bastEligible = $latestUat?->overall_result === 'PASSED'
                    && $latestUat?->signed_off_at !== null
                    && ! $proposal->client_approved;
                $statusName = strtolower($proposal->status?->name ?? '');
                $taskCount = $proposal->tasks->count();
                $progress = $taskCount > 0
                    ? (int) round($proposal->tasks->avg('progress_percentage') ?? 0)
                    : (in_array($statusName, ['completed', 'handover'], true) ? 100 : 0);

                return [
                'id'                     => $proposal->id,
                'proposal_code'          => $proposal->proposal_code,
                'project_code'           => $proposal->project_code,
                'delivery_type'          => $proposal->delivery_type,
                'has_warranty'           => (bool) $proposal->has_warranty,
                'warranty_months'        => $proposal->warranty_months,
                'spk_number'             => $proposal->spk_number,
                'contract_file_url'      => $proposal->contract_file_url,
                'delivery_type'          => $proposal->delivery_type,
                'bast_number'            => $proposal->bast_number,
                'bast_document_url'      => $proposal->bast_document_url,
                'handover_date'          => $proposal->handover_date?->toDateString(),
                'repository_url'         => $proposal->repository_url,
                'app_url'                => $proposal->app_url,
                'access_email'           => $proposal->access_email,
                'access_password'        => $proposal->access_password,
                'documentation_url'      => $proposal->documentation_url,
                'user_manual_url'        => $proposal->user_manual_url,
                'user_manual_file_url'   => $proposal->user_manual_file_url,
                'handover_notes'          => $proposal->handover_notes,
                'handover_deliverables'   => $proposal->handover_deliverables ?? [],
                'client_signoff_name'     => $proposal->client_signoff_name,
                'bast_approved_at'        => $proposal->bast_approved_at?->toDateTimeString(),
                'maintenance'             => [
                    'maintenance_warranty_months' => $proposal->warranty_months,
                    'maintenance_months'          => (int) ($proposal->maintenance_months ?? 0),
                    'maintenance_start_date'      => $proposal->warranty_start_date?->toDateString(),
                    'maintenance_end_date'        => $proposal->warranty_end_date?->toDateString(),
                ],
                'warranty'               => [
                    'has_warranty'        => (bool) $proposal->has_warranty,
                    'warranty_months'     => $proposal->warranty_months,
                    'warranty_start_date' => $proposal->warranty_start_date?->toDateString(),
                    'warranty_end_date'   => $proposal->warranty_end_date?->toDateString(),
                ],
                'project_maintenances'   => $proposal->projectMaintenances->map(fn ($pm) => [
                    'id'              => $pm->id,
                    'type'            => $pm->type,
                    'duration_months' => $pm->duration_months,
                    'start_date'      => $pm->start_date?->toDateString(),
                    'end_date'        => $pm->end_date?->toDateString(),
                    'status'          => $pm->status,
                    'notes'           => $pm->notes,
                ]),
                'warranty_start_date'    => $proposal->warranty_start_date?->toDateString(),
                'warranty_end_date'      => $proposal->warranty_end_date?->toDateString(),
                'title'                  => $proposal->title,
                'category'               => $proposal->category?->name,
                'status'                 => $proposal->status?->name,
                'status_id'              => $proposal->status_id,
                'review_notes'           => $proposal->review_notes,
                'estimated_budget'       => $proposal->estimated_budget,
                'desired_deadline'       => $proposal->desired_deadline?->toDateString(),
                'start_date'             => $proposal->start_date?->toDateString(),
                'target_completion_date' => $proposal->target_completion_date?->toDateString(),
                'overall_progress'       => $progress,
                'pm'                     => $proposal->pm ? [
                    'id'         => $proposal->pm->id,
                    'name'       => $proposal->pm->name,
                    'nidn'       => $proposal->pm->lecturerProfile?->nidn,
                    'department' => $proposal->pm->lecturerProfile?->department,
                ] : null,
                'modules'                => $proposal->modules->map(fn ($module) => [
                    'id'          => $module->id,
                    'title'       => $module->title,
                    'description' => $module->description,
                ])->values(),
                'team_members'           => $proposal->projectTeams->map(fn ($team) => [
                    'id'           => $team->user?->id,
                    'name'         => $team->user?->name,
                    'nim'          => $team->user?->studentProfile?->nim,
                    'study_program'=> $team->user?->studentProfile?->study_program,
                    'role'         => $team->role?->name,
                ])->values(),
                'latest_uat_result'      => $latestUat?->overall_result,
                'uat_signed_off_at'      => $latestUat?->signed_off_at?->toIso8601String(),
                'bast_eligible'          => $bastEligible,
                'bast_prepared'          => filled($proposal->bast_number) && $bastEligible,
                'client_approved'        => $proposal->client_approved,
                ];
            });

        return response()->json($proposals);
    }

    #[OA\Post(
        path: '/proposals',
        summary: 'Ajukan proposal baru',
        description: 'Membuat proposal baru sekaligus modulnya dalam satu request. `client_id` harus user dengan role klien (PIC perusahaan) atau jurusan. `proposal_code` (PRSL-{tahun}-{3 digit}) dan status `Submitted` di-generate otomatis oleh server.',
        security: [['bearerAuth' => []]],
        tags: ['F-01: Pengajuan Proposal'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    required: ['client_id', 'title', 'background', 'category_id', 'desired_deadline'],
                    properties: [
                        new OA\Property(property: 'client_id', type: 'integer', description: 'User ID dengan role klien (PIC) atau jurusan', example: 6),
                        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Sistem Informasi Inventaris'),
                        new OA\Property(property: 'background', type: 'string', description: 'Minimal 100 karakter', example: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam.'),
                        new OA\Property(property: 'target_audience', type: 'string', nullable: true, description: 'Target pengguna/sasaran pengguna sistem', example: 'Staff gudang dan admin inventory'),
                        new OA\Property(property: 'category_id', type: 'integer', description: 'ID kategori, harus ada di tabel proposal_categories', example: 1),
                        new OA\Property(property: 'delivery_type', type: 'string', enum: ['tefa_managed', 'source_code'], default: 'source_code', description: 'tefa_managed = TeFa tetap hosting; source_code = kode diserahkan ke klien'),
                        new OA\Property(property: 'desired_deadline', type: 'string', format: 'date', description: 'Minimal H+30 dari hari ini', example: '2027-02-01'),
                        new OA\Property(property: 'estimated_budget', type: 'number', format: 'float', nullable: true, example: 10000000),
                        new OA\Property(
                            property: 'modules',
                            type: 'array',
                            nullable: true,
                            description: 'Daftar modul yang diajukan sekaligus',
                            items: new OA\Items(
                                type: 'object',
                                required: ['title'],
                                properties: [
                                    new OA\Property(property: 'title', type: 'string', example: 'Manajemen Barang'),
                                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'CRUD data barang'),
                                ]
                            )
                        ),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Proposal berhasil dibuat',
                content: new OA\JsonContent(ref: '#/components/schemas/Proposal')
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (role tidak diizinkan)'),
            new OA\Response(response: 422, description: 'Validasi gagal'),
        ]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id'             => ['required', 'integer', 'exists:users,id'],
            'title'                 => ['required', 'string', 'max:255'],
            'background'            => ['required', 'string', 'max:500'],
            'target_audience'       => ['nullable', 'string'],
            'category_id'           => ['required', 'integer', 'exists:proposal_categories,id'],
            'delivery_type'         => ['nullable', 'in:tefa_managed,source_code'],
            'has_warranty'          => ['nullable', 'boolean'],
            'warranty_months'       => ['nullable', 'integer', 'min:1', 'max:36', 'required_if:has_warranty,true,1'],
            'maintenance_months'    => ['nullable', 'integer', 'min:0', 'max:36'],
            'desired_deadline'      => ['required', 'date', 'after_or_equal:' . now()->addDays(30)->toDateString()],
            'estimated_budget'      => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'modules'               => ['nullable', 'array'],
            'modules.*.title'       => ['required', 'string', 'max:255'],
            'modules.*.description' => ['nullable', 'string'],
        ]);

        $client = User::find($validated['client_id']);

        if (! $client->hasRole('klien') && ! $client->hasRole('jurusan')) {
            throw ValidationException::withMessages([
                'client_id' => ['client_id harus user dengan role klien (PIC) atau jurusan.'],
            ]);
        }

        if (isset($validated['has_warranty'])) {
            $validated['has_warranty'] = (bool) $validated['has_warranty'];
            if (! $validated['has_warranty']) {
                $validated['warranty_months'] = null;
            }
        } else {
            $validated['has_warranty'] = true;
            $validated['warranty_months'] = 3;
        }

        if ($validated['has_warranty'] && empty($validated['warranty_months'])) {
            $validated['warranty_months'] = 3;
        }

        if (empty($validated['delivery_type'])) {
            $validated['delivery_type'] = 'source_code';
        }

        $validated['maintenance_months'] = (int) ($validated['maintenance_months'] ?? 0);

        $modules = $validated['modules'] ?? [];
        unset($validated['modules']);

        $proposal = DB::transaction(function () use ($validated, $modules) {
            $proposal = Proposal::create($validated);

            if (! empty($modules)) {
                $proposal->modules()->createMany($modules);
            }

            if ($proposal->has_warranty && $proposal->warranty_months > 0) {
                $proposal->projectMaintenances()->create([
                    'type'            => 'warranty',
                    'duration_months' => $proposal->warranty_months,
                    'status'          => 'pending',
                    'notes'           => 'Garansi cacat produk bawaan BAST',
                ]);
            }

            if ($proposal->maintenance_months > 0) {
                $proposal->projectMaintenances()->create([
                    'type'            => 'maintenance',
                    'duration_months' => $proposal->maintenance_months,
                    'status'          => 'pending',
                    'notes'           => 'Layanan pemeliharaan sistem berkala',
                ]);
            }

            return $proposal;
        });

        $proposal->load('client');

        $this->notifications->notifyRole('pengurus_tefa', 'proposal.submitted', [
            'client' => $proposal->client_company_name,
            'code'   => $proposal->proposal_code,
            'title'  => $proposal->title,
        ], $proposal->id);

        return response()->json($proposal->load(['status', 'category', 'modules']), 201);
    }

    #[OA\Get(
        path: '/proposals/{id}',
        summary: 'Detail proposal',
        description: 'Mengambil detail lengkap proposal beserta relasi (status, category, client, reviewer, PM, team, dll). Klien hanya bisa lihat proposalnya sendiri. Dosen hanya bisa lihat proposal yang dia jadi PM-nya. Field risk_analysis disembunyikan untuk klien.',
        security: [['bearerAuth' => []]],
        tags: ['F-01: Pengajuan Proposal'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID Proposal',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Detail proposal',
                content: new OA\JsonContent(ref: '#/components/schemas/Proposal')
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (tidak punya akses ke proposal ini)'),
            new OA\Response(response: 404, description: 'Proposal tidak ditemukan'),
        ]
    )]
    public function show(Request $request, $id)
    {
        $proposal = Proposal::with([
            'status', 'category',
            'client.clientPic.clientProfile.user',
            'client.clientProfile.user',
            'reviewer', 'pm.lecturerProfile',
            'projectTeams.user.studentProfile', 'projectTeams.role',
            'modules', 'statusHistories.changedBy',
            'payments' => fn ($query) => $query->orderBy('term_sequence'),
            'projectMaintenances',
        ])->findOrFail($id);

        $user = $request->user();

        if ($user->hasRole('pengurus_tefa')) {
            // Pengurus TeFa berhak melihat seluruh proposal & projek
        } elseif ($user->hasAnyRole(['klien', 'jurusan'])) {
            $allowed = $proposal->client_id === $user->id;
            if (! $allowed && $user->hasRole('klien')) {
                $clientProfile = $user->clientProfile ?? $user->clientPic?->clientProfile;
                if ($clientProfile) {
                    $allowed = $clientProfile->pics()->pluck('user_id')->push($clientProfile->user_id)->contains($proposal->client_id);
                }
            }
            if (! $allowed) {
                abort(403, 'Unauthorized access to this proposal.');
            }
        } elseif ($user->hasRole('dosen')) {
            if ($proposal->pm_id !== $user->id && $proposal->reviewer_id !== $user->id) {
                abort(403, 'Unauthorized access to this proposal.');
            }
        }

        if ($user->hasAnyRole(['klien', 'jurusan'])) {
            $proposal->makeHidden(['risk_analysis']);
        }

        // Overall progress: sinkron rata-rata progres task, atau 100% saat proyek selesai/handover jika belum ada task.
        $statusName   = strtolower($proposal->status?->name ?? '');
        $isCompleted  = in_array($statusName, ['completed', 'handover'], true);
        $taskProgress = $proposal->tasks()->pluck('progress_percentage');
        $overallProgress = $taskProgress->count() > 0
            ? (int) round((float) $taskProgress->avg())
            : ($isCompleted ? 100 : 0);

        return response()->json(array_merge($proposal->toArray(), [
            'overall_progress' => $overallProgress,
        ]));
    }

    #[OA\Put(
        path: '/proposals/{id}',
        summary: 'Update / kirim revisi proposal (Klien)',
        description: 'Memperbarui data proposal yang diminta revisi oleh pengurus TEFA. Hanya bisa dilakukan jika proposal berstatus Revision Required (4) atau Draft (1). Setelah diupdate, status otomatis kembali menjadi Submitted (2) agar dicek kembali oleh pengurus TEFA.',
        security: [['bearerAuth' => []]],
        tags: ['F-01: Pengajuan Proposal'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID Proposal',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    required: ['title', 'background', 'category_id', 'desired_deadline'],
                    properties: [
                        new OA\Property(property: 'title', type: 'string', maxLength: 255),
                        new OA\Property(property: 'background', type: 'string', maxLength: 500),
                        new OA\Property(property: 'target_audience', type: 'string', nullable: true),
                        new OA\Property(property: 'category_id', type: 'integer'),
                        new OA\Property(property: 'desired_deadline', type: 'string', format: 'date'),
                        new OA\Property(property: 'estimated_budget', type: 'number', format: 'float', nullable: true),
                        new OA\Property(
                            property: 'modules',
                            type: 'array',
                            nullable: true,
                            items: new OA\Items(
                                type: 'object',
                                required: ['title'],
                                properties: [
                                    new OA\Property(property: 'title', type: 'string'),
                                    new OA\Property(property: 'description', type: 'string', nullable: true),
                                ]
                            )
                        ),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Revisi proposal berhasil disimpan dan disubmit ke pengurus TEFA'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Proposal tidak dalam status revisi / validasi gagal'),
        ]
    )]
    #[OA\Patch(
        path: '/proposals/{id}',
        summary: 'Update / kirim revisi proposal (Klien)',
        description: 'Memperbarui data proposal berstatus Draft atau Revision Required. Setelah diperbarui, status kembali menjadi Submitted. Metode PATCH menjalankan validasi dan proses yang sama dengan PUT.',
        security: [['bearerAuth' => []]],
        tags: ['F-01: Pengajuan Proposal'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'ID Proposal', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'background', 'category_id', 'desired_deadline'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255),
                    new OA\Property(property: 'background', type: 'string', maxLength: 500),
                    new OA\Property(property: 'target_audience', type: 'string', nullable: true),
                    new OA\Property(property: 'category_id', type: 'integer'),
                    new OA\Property(property: 'desired_deadline', type: 'string', format: 'date'),
                    new OA\Property(property: 'estimated_budget', type: 'number', format: 'float', nullable: true),
                    new OA\Property(
                        property: 'modules',
                        type: 'array',
                        nullable: true,
                        items: new OA\Items(
                            type: 'object',
                            required: ['title'],
                            properties: [
                                new OA\Property(property: 'title', type: 'string', maxLength: 255),
                                new OA\Property(property: 'description', type: 'string', nullable: true),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Revisi proposal berhasil disimpan dan disubmit ke pengurus TEFA'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Proposal tidak dalam status revisi / validasi gagal'),
        ]
    )]
    #[OA\Post(
        path: '/proposals/{id}',
        summary: 'Update / kirim revisi proposal (Klien)',
        description: 'Kompatibilitas untuk pengiriman form revisi. Menjalankan validasi dan proses yang sama dengan PUT pada endpoint ini.',
        security: [['bearerAuth' => []]],
        tags: ['F-01: Pengajuan Proposal'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'ID Proposal', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'background', 'category_id', 'desired_deadline'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255),
                    new OA\Property(property: 'background', type: 'string', maxLength: 500),
                    new OA\Property(property: 'target_audience', type: 'string', nullable: true),
                    new OA\Property(property: 'category_id', type: 'integer'),
                    new OA\Property(property: 'desired_deadline', type: 'string', format: 'date'),
                    new OA\Property(property: 'estimated_budget', type: 'number', format: 'float', nullable: true),
                    new OA\Property(
                        property: 'modules',
                        type: 'array',
                        nullable: true,
                        items: new OA\Items(
                            type: 'object',
                            required: ['title'],
                            properties: [
                                new OA\Property(property: 'title', type: 'string', maxLength: 255),
                                new OA\Property(property: 'description', type: 'string', nullable: true),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Revisi proposal berhasil disimpan dan disubmit ke pengurus TEFA'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Proposal tidak dalam status revisi / validasi gagal'),
        ]
    )]
    public function update(Request $request, $id)
    {
        $proposal = Proposal::with('modules')->findOrFail($id);
        $user = $request->user();

        if ($user->hasRole('klien') || $user->hasRole('jurusan')) {
            $allowed = $proposal->client_id === $user->id;
            if (! $allowed && $user->hasRole('klien')) {
                $clientProfile = $user->clientProfile ?? $user->clientPic?->clientProfile;
                if ($clientProfile) {
                    $allowed = $clientProfile->pics()->pluck('user_id')->push($clientProfile->user_id)->contains($proposal->client_id);
                }
            }
            if (! $allowed) {
                return response()->json(['message' => 'Unauthorized access to this proposal.'], 403);
            }
        }

        if (! in_array($proposal->status_id, [1, 4], true)) {
            return response()->json([
                'message' => 'Proposal hanya dapat diubah saat berstatus Draft atau Revision Required.',
            ], 422);
        }

        $validated = $request->validate([
            'title'                 => ['required', 'string', 'max:255'],
            'background'            => ['required', 'string', 'max:500'],
            'target_audience'       => ['nullable', 'string'],
            'category_id'           => ['required', 'integer', 'exists:proposal_categories,id'],
            'delivery_type'         => ['nullable', 'in:tefa_managed,source_code'],
            'has_warranty'          => ['nullable', 'boolean'],
            'warranty_months'       => ['nullable', 'integer', 'min:1', 'required_if:has_warranty,true,1'],
            'desired_deadline'      => ['required', 'date'],
            'estimated_budget'      => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'modules'               => ['nullable', 'array'],
            'modules.*.title'       => ['required', 'string', 'max:255'],
            'modules.*.description' => ['nullable', 'string'],
        ]);

        if (isset($validated['has_warranty'])) {
            $validated['has_warranty'] = (bool) $validated['has_warranty'];
            if (! $validated['has_warranty']) {
                $validated['warranty_months'] = null;
            }
        } else {
            $validated['has_warranty'] = true;
            $validated['warranty_months'] = 3;
        }

        if ($validated['has_warranty'] && empty($validated['warranty_months'])) {
            $validated['warranty_months'] = 3;
        }

        $modules = $validated['modules'] ?? [];
        unset($validated['modules']);

        $wasRevision = (int) $proposal->status_id === 4;
        $newStatusId = 2; // Submitted kembali ke pengurus TEFA

        $proposal = DB::transaction(function () use ($proposal, $validated, $modules, $newStatusId, $user) {
            $proposal->update(array_merge($validated, [
                'status_id' => $newStatusId,
            ]));

            if (! empty($modules)) {
                $proposal->modules()->delete();
                $proposal->modules()->createMany($modules);
            }

            $proposal->statusHistories()->create([
                'status_id'  => $newStatusId,
                'note'       => 'Revisi proposal diajukan kembali oleh klien.',
                'changed_by' => $user->id,
            ]);

            return $proposal;
        });

        $proposal->load(['client.clientPic.clientProfile.user', 'client.clientProfile.user']);

        $notificationType = $wasRevision ? 'proposal.revision_submitted' : 'proposal.submitted';

        $this->notifications->notifyRole('pengurus_tefa', $notificationType, [
            'client' => $proposal->client_company_name,
            'code'   => $proposal->proposal_code,
            'title'  => $proposal->title,
        ], $proposal->id);

        return response()->json([
            'message' => 'Revisi proposal berhasil disimpan dan diserahkan kembali ke pengurus TEFA.',
            'data'    => $proposal->load(['status', 'category', 'modules']),
        ]);
    }
}
