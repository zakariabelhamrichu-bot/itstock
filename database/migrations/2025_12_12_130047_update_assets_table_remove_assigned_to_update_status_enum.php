<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as SchemaFacade;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First update existing 'deployed' status to 'in_stock' since 'deployed' is no longer in enum
        DB::statement("UPDATE assets SET status = 'in_stock' WHERE status = 'deployed'");

        DB::statement("ALTER TABLE assets DROP FOREIGN KEY IF EXISTS assets_assigned_to_foreign");
        DB::statement("ALTER TABLE assets DROP COLUMN IF EXISTS assigned_to");
        DB::statement("ALTER TABLE assets DROP COLUMN IF EXISTS is_approved_by_it");

        Schema::table('assets', function (Blueprint $table) {
            $table->enum('status', ['pending_approval', 'in_stock', 'in_repair'])->default('pending_approval')->change();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->constrained('users');
            $table->boolean('is_approved_by_it')->default(false);
            $table->enum('status', ['pending_approval', 'in_stock', 'deployed'])->default('pending_approval')->change();
            $table->dropSoftDeletes();
        });
    }
};
