<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            if (! Schema::hasColumn('modules', 'estimated_cost')) {
                $table->decimal('estimated_cost', 15, 2)->default(0)->after('description');
            }
            if (! Schema::hasColumn('modules', 'status')) {
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->after('estimated_cost');
            }
            if (! Schema::hasColumn('modules', 'payment_id')) {
                $table->foreignId('payment_id')->nullable()->after('status')->constrained('payments')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            //
        });
    }
};
