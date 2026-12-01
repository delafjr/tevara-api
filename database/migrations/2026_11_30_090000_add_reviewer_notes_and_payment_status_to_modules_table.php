<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            if (! Schema::hasColumn('modules', 'reviewer_notes')) {
                $table->text('reviewer_notes')->nullable()->after('payment_id');
            }
        });

        // Perluas nilai enum status agar alur pembayaran modul bisa berjalan:
        // pending -> waiting_payment -> approved / rejected
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE modules MODIFY status ENUM('pending', 'waiting_payment', 'approved', 'rejected') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE modules MODIFY status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('modules', function (Blueprint $table) {
            if (Schema::hasColumn('modules', 'reviewer_notes')) {
                $table->dropColumn('reviewer_notes');
            }
        });
    }
};
