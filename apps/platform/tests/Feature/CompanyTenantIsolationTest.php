<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CompanyTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_member_cannot_open_another_company_dashboard(): void
    {
        [$owner, $company] = $this->tenant('first-office');
        [, $otherCompany] = $this->tenant('second-office');

        $this->actingAs($owner)
            ->get(route('company.dashboard', $company))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('company.dashboard', $otherCompany))
            ->assertForbidden();
    }

    public function test_company_cannot_attach_a_vehicle_to_another_tenants_branch_or_group(): void
    {
        [$owner, $company] = $this->tenant('first-office');
        [, $otherCompany] = $this->tenant('second-office');
        $otherBranch = $this->branch($otherCompany);
        $otherGroup = VehicleGroup::query()->create([
            'company_id' => $otherCompany->getKey(),
            'name' => 'Foreign fleet',
            'code' => 'FOREIGN',
            'category' => 'sedan',
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
        ]);

        $this->actingAs($owner)
            ->post(route('company.vehicles.store', $company), [
                'branch_id' => $otherBranch->getKey(),
                'vehicle_group_id' => $otherGroup->getKey(),
                'registration_number' => 'ABC-123',
                'odometer_km' => 0,
            ])
            ->assertSessionHasErrors(['branch_id', 'vehicle_group_id']);

        $this->assertDatabaseMissing('vehicles', ['registration_number' => 'ABC-123']);
    }

    public function test_company_cannot_create_a_maintenance_schedule_for_another_tenants_vehicle(): void
    {
        [$owner, $company] = $this->tenant('first-office');
        [, $otherCompany] = $this->tenant('second-office');
        $foreignVehicle = $this->vehicle($otherCompany, 'XYZ-987');

        $this->actingAs($owner)
            ->post(route('company.maintenance.store', $company), [
                'vehicle_id' => $foreignVehicle->getKey(),
                'type' => 'oil',
                'title' => 'Oil change',
                'interval_km' => 5000,
                'next_due_odometer_km' => 15000,
                'warning_days' => 7,
                'warning_km' => 500,
            ])
            ->assertSessionHasErrors('vehicle_id');

        $this->assertDatabaseMissing('maintenance_schedules', ['vehicle_id' => $foreignVehicle->getKey()]);
    }

    /** @return array{User, Company} */
    private function tenant(string $slug): array
    {
        $owner = User::factory()->create(['status' => 'active']);
        $company = Company::query()->create([
            'legal_name' => $slug,
            'display_name' => $slug,
            'slug' => $slug,
            'status' => Company::STATUS_ACTIVE,
        ]);
        $branch = $this->branch($company);
        $company->users()->attach($owner->getKey(), [
            'branch_id' => $branch->getKey(),
            'is_owner' => true,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return [$owner, $company];
    }

    private function branch(Company $company): Branch
    {
        return Branch::query()->create([
            'company_id' => $company->getKey(),
            'name' => 'Main branch',
            'code' => 'HQ',
            'city' => 'Cairo',
            'country_code' => 'EG',
            'timezone' => 'Africa/Cairo',
        ]);
    }

    private function vehicle(Company $company, string $registrationNumber): Vehicle
    {
        $group = VehicleGroup::query()->create([
            'company_id' => $company->getKey(),
            'name' => 'Sedan',
            'code' => 'SEDAN-'.$company->getKey(),
            'category' => 'sedan',
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
        ]);

        return Vehicle::query()->create([
            'company_id' => $company->getKey(),
            'vehicle_group_id' => $group->getKey(),
            'branch_id' => $company->branches()->firstOrFail()->getKey(),
            'registration_number' => $registrationNumber,
            'odometer_km' => 10000,
            'status' => 'available',
        ]);
    }
}
