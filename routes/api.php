<?php

use App\Http\Controllers\Api\MaintenanceTicketController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProposalContractController;
use App\Http\Controllers\Api\ProposalHandoverController;
use App\Http\Controllers\Api\ProposalController;
use App\Http\Controllers\Api\ProposalReviewController;
use App\Http\Controllers\Api\ProposalTeamController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\UatController;
use App\Http\Controllers\Api\WarrantyExtensionController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\User\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ── Public (guest) ─────────────────────────────────
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login',    [AuthController::class, 'login'])->name('login');
        Route::post('google',   [AuthController::class, 'google'])->name('google');
    });

    Route::get('categories', [MasterDataController::class, 'categories'])->name('categories.index');

    // ── Protected ──────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('auth')->name('auth.')->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me',     [AuthController::class, 'me'])->name('me');
            Route::put('password', [AuthController::class, 'updatePassword'])->name('password');
        });

        // ── Notifikasi in-app ──────────────────────────
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
            Route::patch('read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
            Route::patch('{id}/read', [NotificationController::class, 'markAsRead'])->name('read')->whereNumber('id');
        });

        // Data user + perusahaan (khusus klien & jurusan). Harus sebelum apiResource agar tidak tertangkap /users/{id}
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::get('users/company', [UserController::class, 'company'])->name('users.company');
        });

        // Registrasi perusahaan & PIC khusus role pengurus_tefa
        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::post('users/company', [UserController::class, 'registerCompany'])->name('users.company.register');
            Route::post('users/pic', [UserController::class, 'registerPic'])->name('users.pic.register');
            Route::get('companies', [UserController::class, 'listCompanies'])->name('companies.list');
        });

        Route::apiResource('users', UserController::class);

        // ── Master Data ────────────────────────────────
        Route::prefix('master')->name('master.')->group(function () {
            Route::get('project-roles', [MasterDataController::class, 'projectRoles'])->name('project-roles');
            Route::get('proposal-categories', [MasterDataController::class, 'proposalCategories'])->name('proposal-categories');
            Route::get('proposal-statuses', [MasterDataController::class, 'proposalStatuses'])->name('proposal-statuses');
            Route::get('task-categories', [MasterDataController::class, 'taskCategories'])->name('task-categories');
        });

        // ── Mahasiswa only ─────────────────────────────
        Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'mahasiswa'])->name('dashboard');
        });

        // ── Dosen only ─────────────────────────────────
        Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'dosen'])->name('dashboard');
        });

        // ── Klien only ─────────────────────────────────
        Route::middleware('role:klien')->prefix('klien')->name('klien.')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'klien'])->name('dashboard');
        });

        // ── Pengurus TeFa only ─────────────────────────
        Route::middleware('role:pengurus_tefa')->prefix('tefa')->name('tefa.')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'tefa'])->name('dashboard');
        });

        // ── Jurusan only ───────────────────────────────
        Route::middleware('role:jurusan')->prefix('jurusan')->name('jurusan.')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'jurusan'])->name('dashboard');
        });

        // ── F-07: BAST preparation and client approval ──
        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::get('proposals/handover', [ProposalHandoverController::class, 'indexForPengurus']);
            Route::post('proposals/{id}/handover/prepare', [ProposalHandoverController::class, 'prepare'])->whereNumber('id');
        });

        Route::middleware('role:klien|jurusan')->group(function () {
            Route::get('proposals/{id}/handover', [ProposalHandoverController::class, 'show'])->whereNumber('id');
            Route::patch('proposals/{id}/handover/approve', [ProposalHandoverController::class, 'approve'])->whereNumber('id');
        });

        Route::middleware('role:klien|jurusan|pengurus_tefa')->group(function () {
            Route::get('proposals/{id}/handover/documentation', [ProposalHandoverController::class, 'downloadDocumentation'])->whereNumber('id');
            Route::get('proposals/{id}/handover/user-manual', [ProposalHandoverController::class, 'downloadUserManual'])->whereNumber('id');
            Route::get('proposals/{id}/handover/bast', [ProposalHandoverController::class, 'downloadBast'])->whereNumber('id');
        });

        // ── F-01: Proposal ─────────────────────────────
        // /proposals/mine HARUS didaftarkan sebelum /proposals/{id}
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::get('proposals/mine', [ProposalController::class, 'mine']);
            Route::post('proposals', [ProposalController::class, 'store']);
            Route::match(['put', 'patch', 'post'], 'proposals/{id}', [ProposalController::class, 'update'])->whereNumber('id');
        });

        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::get('proposals', [ProposalController::class, 'index']);
            Route::get('proposals/pending', [ProposalController::class, 'pending']);
            Route::get('proposals/{id}/pending', [ProposalController::class, 'pendingDetail'])->whereNumber('id');
        });

        Route::middleware('role:klien|pengurus_tefa|dosen|jurusan')->group(function () {
            Route::get('proposals/{id}', [ProposalController::class, 'show'])->whereNumber('id');
        });

        // ── F-02: Review (khusus Pengurus TeFa) ────────
        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::match(['patch', 'post'], 'proposals/{id}/review', [ProposalReviewController::class, 'review'])->whereNumber('id');
            Route::patch('proposals/{id}/status', [ProposalReviewController::class, 'updateStatus'])->whereNumber('id');
        });

        // ── F-03: SPK / Kontrak (khusus Pengurus TeFa) ──
        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::match(['patch', 'post'], 'proposals/{id}/contract', [ProposalContractController::class, 'updateContract'])->whereNumber('id');
            Route::match(['patch', 'post'], 'proposals/{id}/contract/sign', [ProposalContractController::class, 'sign'])->whereNumber('id');
            Route::patch('proposals/{id}/contract/pm', [ProposalContractController::class, 'assignPm'])->whereNumber('id');
        });

        // Unduh berkas SPK/kontrak (pengurus, PM proyek, atau klien/jurusan/PIC pemilik proposal)
        Route::middleware('role:pengurus_tefa|dosen|klien|jurusan')->group(function () {
            Route::get('proposals/{id}/contract/file', [ProposalContractController::class, 'download'])->whereNumber('id');
        });

        // ── F-04: Penugasan Tim ─────────────────────────
        Route::middleware('role:pengurus_tefa|dosen|mahasiswa')->group(function () {
            Route::get('proposals/{id}/team', [ProposalTeamController::class, 'index'])->whereNumber('id');
        });

        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::post('proposals/{id}/team', [ProposalTeamController::class, 'store'])->whereNumber('id');
            Route::put('proposals/{id}/team/{memberId}', [ProposalTeamController::class, 'update'])->whereNumber('id')->whereNumber('memberId');
            Route::delete('proposals/{id}/team/{memberId}', [ProposalTeamController::class, 'destroy'])->whereNumber('id')->whereNumber('memberId');
        });

        // ── F-XX: Post-Handover Module Addition Requests ──
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::post('proposals/{id}/modules', [ModuleController::class, 'store'])->whereNumber('id');
        });

        Route::middleware('role:pengurus_tefa|klien|jurusan')->group(function () {
            Route::get('proposals/{id}/modules', [ModuleController::class, 'index'])->whereNumber('id');
            Route::patch('proposals/{id}/modules/{moduleId}/review', [ModuleController::class, 'review'])->whereNumber('id')->whereNumber('moduleId');
        });

        // ── F-05: Tasks & Progress Report ───────────────
        Route::middleware('role:pengurus_tefa|dosen|mahasiswa')->group(function () {
            Route::get('proposals/{id}/tasks', [TaskController::class, 'index'])->whereNumber('id');
            Route::get('proposals/{id}/tasks/summary', [TaskController::class, 'summary'])->whereNumber('id');
            Route::get('proposals/{id}/tasks/{taskId}', [TaskController::class, 'show'])->whereNumber('id')->whereNumber('taskId');
        });

        Route::middleware('role:dosen|pengurus_tefa')->group(function () {
            Route::post('proposals/{id}/tasks', [TaskController::class, 'store'])->whereNumber('id');
            Route::put('proposals/{id}/tasks/{taskId}', [TaskController::class, 'update'])->whereNumber('id')->whereNumber('taskId');
            Route::patch('proposals/{id}/tasks/{taskId}', [TaskController::class, 'update'])->whereNumber('id')->whereNumber('taskId');
            Route::delete('proposals/{id}/tasks/{taskId}', [TaskController::class, 'destroy'])->whereNumber('id')->whereNumber('taskId');
        });

        Route::middleware('role:mahasiswa')->group(function () {
            Route::match(['patch', 'post'], 'proposals/{id}/tasks/{taskId}/progress', [TaskController::class, 'updateProgress'])
                ->whereNumber('id')
                ->whereNumber('taskId');
        });

        Route::middleware('role:dosen')->group(function () {
            Route::get('proposals/{id}/tasks/overview', [TaskController::class, 'overview'])->whereNumber('id');
        });
        Route::middleware('role:dosen|pengurus_tefa')->patch('proposals/{id}/tasks/{taskId}/review', [TaskController::class, 'review'])
            ->whereNumber('id')
            ->whereNumber('taskId');

        // ── F-06: UAT ──────────────────────────────────
        // GET: klien, jurusan, dosen, pengurus_tefa dapat melihat UAT
        Route::middleware('role:klien|jurusan|dosen|pengurus_tefa')->group(function () {
            Route::get('proposals/uats', [UatController::class, 'index']);
            Route::get('proposals/{id}/uat', [UatController::class, 'show'])->whereNumber('id');
        });

        // Klien/Jurusan mengisi hasil UAT; pengurus memeriksa dan menambahkan tindak lanjut.
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::post('proposals/{id}/uat', [UatController::class, 'store'])->whereNumber('id');
            Route::put('proposals/{id}/uat', [UatController::class, 'update'])->whereNumber('id');
        });

        Route::middleware('role:dosen|pengurus_tefa')->patch('proposals/{id}/uat/{uatId}/review', [UatController::class, 'review'])
            ->whereNumber('id')
            ->whereNumber('uatId');

        Route::middleware('role:dosen|pengurus_tefa')->group(function () {
            Route::patch('proposals/{id}/status/testing', [UatController::class, 'setTesting'])->whereNumber('id');
        });

        // PATCH signoff: klien & jurusan
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::patch('proposals/{id}/uat/signoff', [UatController::class, 'signoff'])->whereNumber('id');
        });

        // ── F-08: Maintenance Tickets ───────────────────
        Route::middleware('role:klien|jurusan|pengurus_tefa')->group(function () {
            Route::get('proposals/{id}/maintenance-tickets', [MaintenanceTicketController::class, 'index'])->whereNumber('id');
            Route::post('proposals/{id}/maintenance-tickets', [MaintenanceTicketController::class, 'store'])->whereNumber('id');
            Route::get('proposals/{id}/maintenance-tickets/{ticketId}', [MaintenanceTicketController::class, 'show'])->whereNumber('id')->whereNumber('ticketId');
        });

        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::patch('proposals/{id}/maintenance-tickets/{ticketId}', [MaintenanceTicketController::class, 'update'])->whereNumber('id')->whereNumber('ticketId');
            Route::delete('proposals/{id}/maintenance-tickets/{ticketId}', [MaintenanceTicketController::class, 'destroy'])->whereNumber('id')->whereNumber('ticketId');
            // Daftar semua proposal pasca-handover untuk halaman maintenance pengurus tefa
            Route::get('maintenance/proposals', [WarrantyExtensionController::class, 'listProposals']);
        });

        // ── F-08b: Warranty / Maintenance Extension Requests ──
        Route::middleware('role:klien|jurusan|pengurus_tefa')->group(function () {
            Route::get('proposals/{id}/warranty-extensions', [WarrantyExtensionController::class, 'index'])->whereNumber('id');
            Route::post('proposals/{id}/warranty-extensions', [WarrantyExtensionController::class, 'store'])->whereNumber('id');
        });
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::patch('proposals/{id}/warranty-extensions/{reqId}/respond', [WarrantyExtensionController::class, 'respond'])->whereNumber('id')->whereNumber('reqId');
        });
        Route::middleware('role:pengurus_tefa')->group(function () {
            Route::patch('proposals/{id}/warranty-extensions/{reqId}/review', [WarrantyExtensionController::class, 'review'])->whereNumber('id')->whereNumber('reqId');
        });

        // ── F-09: Pembayaran ────────────────────────────
        // GET payments/pending HARUS didaftarkan sebelum route dengan {paymentId}
        Route::middleware('role:dosen|pengurus_tefa')->group(function () {
            Route::get('payments', [PaymentController::class, 'index']);
            Route::get('payments/pending', [PaymentController::class, 'pending']);
            Route::post('proposals/{id}/payments', [PaymentController::class, 'store'])->whereNumber('id');
            Route::patch('proposals/{id}/payments/{paymentId}/verify', [PaymentController::class, 'verify'])
                ->whereNumber('id')->whereNumber('paymentId');
        });

        // PATCH upload bukti & download invoice: klien & jurusan
        Route::middleware('role:klien|jurusan')->group(function () {
            Route::get('payments/{paymentId}/invoice', [PaymentController::class, 'downloadInvoice'])
                ->whereNumber('paymentId');
            Route::patch('proposals/{id}/payments/{paymentId}/proof', [PaymentController::class, 'uploadProof'])
                ->whereNumber('id')->whereNumber('paymentId');
        });
    });
});
