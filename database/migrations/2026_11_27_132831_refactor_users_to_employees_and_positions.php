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
        Schema::create('positions', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedTinyInteger('level')->default(1);
            $table->boolean('is_hr')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('employee_code')->unique()->nullable();
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->boolean('is_flexible_location')->default(false);
            $table->date('join_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_work_location', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('work_location_id')->constrained('work_locations')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'work_location_id']);
        });

        Schema::dropIfExists('user_work_location');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropConstrainedForeignId('division_id');
            $table->dropColumn(['is_flexible_location', 'position_title']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('division_id')->nullable()->after('password')->constrained('divisions')->nullOnDelete();
            $table->boolean('is_flexible_location')->default(false)->after('division_id');
            $table->foreignId('supervisor_id')->nullable()->after('is_flexible_location')->constrained('users')->nullOnDelete();
            $table->string('position_title')->nullable()->after('supervisor_id');
        });

        Schema::create('user_work_location', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('work_location_id')->constrained('work_locations')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'work_location_id']);
        });

        Schema::dropIfExists('employee_work_location');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
    }
};
