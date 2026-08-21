<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGroup;
use App\Services\MaintenanceReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MaintenanceReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_schedule_creates_reminder_and_completion_advances_the_cycle(): void
    {
        [$owner, $company, $vehicle] = $this->tenantWithVehicle();
        $schedule = MaintenanceSchedule::query()->create([
            'company_id' => $company->getKey(),
            'vehicle_id' => $vehicle->getKey(),
            'type' => 'oil',
            'title' => 'Engine oil',
            'interval_days' => 180,
            'interval_km' => 5000,
            'next_due_on' => today(),
            'next_due_odometer_km' => 10500,
            'warning_days' => 7,
            'warning_km' => 500,
        ]);

        app(MaintenanceReminderService::class)->refresh($schedule);
        $this->assertDatabaseHas('maintenance_reminders', [
            'maintenance_schedule_id' => $schedule->getKey(),
            'cycle_number' => 1,
            'status' => 'due',
        ]);

        $this->actingAs($owner)
            ->post(route('company.maintenance.complete', [$company, $schedule]), [
                'serviced_on' => today()->toDateString(),
                'odometer_km' => 10500,
                'cost' => 850,
            ])
            ->assertSessionHasNoErrors();

        $schedule->refresh();
        $this->assertSame(2, $schedule->cycle_number);
        $this->assertSame(15500, $schedule->next_due_odometer_km);
        $this->assertDatabaseHas('maintenance_records', [
            'maintenance_schedule_id' => $schedule->getKey(),
            'odometer_km' => 10500,
            'cost_minor' => 85000,
        ]);
    }

    /** @return array{User, Company, Vehicle} */
    private function tenantWithVehicle(): array
    {
        $owner = User::factory()->create(['status' => 'active']);
        $company = Company::query()->create([
            'legal_name' => 'Maintenance Office',
            'display_name' => 'Maintenance Office',
            'slug' => 'maintenance-office',
            'status' => Company::STATUS_ACTIVE,
            'currency' => 'EGP',
        ]);
        $branch = Branch::query()->create([
            'company_id' => $company->getKey(),
            'name' => 'Main branch',
            'code' => 'HQ',
            'city' => 'Cairo',
            'country_code' => 'EG',
            'timezone' => 'Africa/Cairo',
        ]);
        $company->users()->attach($owner->getKey(), [
            'branch_id' => $branch->getKey(),
            'is_owner' => true,
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $group = VehicleGroup::query()->create([
            'company_id' => $company->getKey(),
            'name' => 'Sedan',
            'code' => 'SEDAN',
            'category' => 'sedan',
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
        ]);
        $vehicle = Vehicle::query()->create([
            'company_id' => $company->getKey(),
            'vehicle_group_id' => $group->getKey(),
            'branch_id' => $branch->getKey(),
            'registration_number' => 'ABC-123',
            'odometer_km' => 10000,
            'status' => 'available',
        ]);

        return [$owner, $company, $vehicle];
    }
}
