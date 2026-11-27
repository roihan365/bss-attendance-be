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
        Schema::create('work_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->unsignedInteger('radius_meters')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_work_location', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('work_location_id')->constrained('work_locations')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'work_location_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_flexible_location')->default(false)->after('division_id');
            $table->foreignId('supervisor_id')->nullable()->after('is_flexible_location')->constrained('users')->nullOnDelete();
            $table->string('position_title')->nullable()->after('supervisor_id');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->foreignId('work_location_id')->nullable()->after('location_name')->constrained('work_locations')->nullOnDelete();
            $table->unsignedInteger('distance_meters')->nullable()->after('work_location_id');
            $table->boolean('is_out_of_range')->default(false)->after('distance_meters');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('work_location_id');
            $table->dropColumn(['distance_meters', 'is_out_of_range']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropColumn(['is_flexible_location', 'position_title']);
        });

        Schema::dropIfExists('user_work_location');
        Schema::dropIfExists('work_locations');
    }
};
