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
        Schema::table('employees', function (Blueprint $table): void {
            $table->renameColumn('supervisor_id', 'supervisor_id_1');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->foreignId('supervisor_id_2')->nullable()->after('supervisor_id_1')->constrained('employees')->nullOnDelete();
        });

        Schema::table('leave_approvals', function (Blueprint $table): void {
            $table->string('step_type')->nullable()->after('step_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leave_approvals', function (Blueprint $table): void {
            $table->dropColumn('step_type');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('supervisor_id_2');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->renameColumn('supervisor_id_1', 'supervisor_id');
        });
    }
};
