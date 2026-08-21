<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->ulid('uuid')->unique();
            $table->string('type', 32);
            $table->string('title', 120);
            $table->unsignedInteger('interval_days')->nullable();
            $table->unsignedInteger('interval_km')->nullable();
            $table->date('last_serviced_on')->nullable();
            $table->unsignedBigInteger('last_serviced_odometer_km')->nullable();
            $table->date('next_due_on')->nullable();
            $table->unsignedBigInteger('next_due_odometer_km')->nullable();
            $table->unsignedSmallInteger('warning_days')->default(7);
            $table->unsignedInteger('warning_km')->default(500);
            $table->unsignedInteger('cycle_number')->default(1);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'vehicle_id', 'is_active']);
            $table->index(['company_id', 'next_due_on']);
            $table->index(['company_id', 'next_due_odometer_km']);
        });

        Schema::create('maintenance_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('maintenance_schedule_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->ulid('uuid')->unique();
            $table->unsignedInteger('cycle_number');
            $table->string('status', 24);
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('due_odometer_km')->nullable();
            $table->text('message');
            $table->timestamp('first_triggered_at');
            $table->timestamp('last_triggered_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['maintenance_schedule_id', 'cycle_number']);
            $table->index(['company_id', 'status', 'due_on']);
        });

        Schema::table('maintenance_records', function (Blueprint $table): void {
            $table->foreignId('maintenance_schedule_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained()
                ->nullOnDelete();
            $table->unsignedBigInteger('odometer_km')->nullable()->after('ends_at');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('maintenance_schedule_id');
            $table->dropColumn('odometer_km');
        });

        Schema::dropIfExists('maintenance_reminders');
        Schema::dropIfExists('maintenance_schedules');
    }
};
