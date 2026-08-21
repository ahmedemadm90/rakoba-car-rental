<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Reservations\ReservationStatus;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\MaintenanceSchedule;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CompanyDashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Company $company): View
    {
        $activeReservations = Reservation::query()->whereIn('status', ['confirmed', 'checked_out'])->count();
        $monthlyRevenue = Invoice::query()->where('status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_minor');
        $monthlyExpenses = Expense::query()->whereBetween('incurred_on', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount_minor');

        return view('company.dashboard', [
            'company' => $company,
            'vehicleCount' => Vehicle::query()->count(),
            'availableVehicleCount' => Vehicle::query()->where('status', 'available')->count(),
            'activeReservations' => $activeReservations,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyExpenses' => $monthlyExpenses,
            'latestReservations' => Reservation::query()->with(['customer', 'vehicleGroup'])->latest()->limit(8)->get(),
            'maintenanceDueCount' => MaintenanceSchedule::query()->active()->with('vehicle')->get()
                ->filter(fn (MaintenanceSchedule $schedule) => in_array($schedule->dueStatus(), ['due', 'overdue'], true))
                ->count(),
        ]);
    }

    public function vehicles(Company $company): View
    {
        return view('company.vehicles', [
            'company' => $company,
            'vehicles' => Vehicle::query()->with(['vehicleGroup', 'branch'])->latest()->paginate(20),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'groups' => VehicleGroup::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeVehicle(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('company_id', $this->tenantContext->companyId())],
            'vehicle_group_id' => ['nullable', Rule::exists('vehicle_groups', 'id')->where('company_id', $this->tenantContext->companyId())],
            'group_name' => ['required_without:vehicle_group_id', 'nullable', 'string', 'max:120'],
            'category' => ['required_without:vehicle_group_id', 'nullable', 'string', 'max:64'],
            'make' => ['required_without:vehicle_group_id', 'nullable', 'string', 'max:80'],
            'model' => ['required_without:vehicle_group_id', 'nullable', 'string', 'max:80'],
            'transmission' => ['required_without:vehicle_group_id', 'nullable', 'in:automatic,manual'],
            'fuel_type' => ['required_without:vehicle_group_id', 'nullable', 'in:petrol,diesel,electric,hybrid'],
            'registration_number' => ['required', 'string', 'max:64', Rule::unique('vehicles')->where('company_id', $this->tenantContext->companyId())],
            'vin' => ['nullable', 'string', 'max:64', Rule::unique('vehicles')->where('company_id', $this->tenantContext->companyId())],
            'model_year' => ['nullable', 'integer', 'between:1990,'.(now()->year + 1)],
            'color' => ['nullable', 'string', 'max:32'],
            'odometer_km' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data): void {
            $groupId = $data['vehicle_group_id'] ?? null;
            if (! $groupId) {
                $group = VehicleGroup::query()->create([
                    'name' => $data['group_name'],
                    'code' => 'GRP-'.Str::upper(Str::random(8)),
                    'category' => $data['category'],
                    'make' => $data['make'],
                    'model' => $data['model'],
                    'seats' => 5,
                    'transmission' => $data['transmission'],
                    'fuel_type' => $data['fuel_type'],
                    'is_public' => true,
                    'is_active' => true,
                ]);
                $groupId = $group->getKey();
            }

            Vehicle::query()->create([
                'vehicle_group_id' => $groupId,
                'branch_id' => $data['branch_id'],
                'registration_number' => $data['registration_number'],
                'vin' => $data['vin'] ?? null,
                'model_year' => $data['model_year'] ?? null,
                'odometer_km' => $data['odometer_km'],
                'status' => 'available',
                'color' => $data['color'] ?? null,
            ]);
        });

        return back()->with('success', 'Vehicle added successfully.');
    }

    public function reservations(Company $company): View
    {
        return view('company.reservations', [
            'company' => $company,
            'reservations' => Reservation::query()->with(['customer', 'vehicleGroup', 'pickupBranch', 'returnBranch'])->latest('pickup_at')->paginate(25),
        ]);
    }

    public function updateReservationStatus(Request $request, Company $company, int $reservation): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,checked_out,returned,cancelled']]);
        $record = Reservation::query()->findOrFail($reservation);
        $targetStatus = ReservationStatus::from($data['status']);

        if ($record->status !== $targetStatus && ! $record->status->canTransitionTo($targetStatus)) {
            throw ValidationException::withMessages(['status' => 'This status transition is not allowed.']);
        }

        $record->update([
            'status' => $targetStatus,
            'confirmed_at' => $data['status'] === 'confirmed' ? now() : $record->confirmed_at,
            'checked_out_at' => $data['status'] === 'checked_out' ? now() : $record->checked_out_at,
            'returned_at' => $data['status'] === 'returned' ? now() : $record->returned_at,
            'cancelled_at' => $data['status'] === 'cancelled' ? now() : $record->cancelled_at,
        ]);

        return back()->with('success', 'Reservation status updated.');
    }

    public function customers(Company $company): View
    {
        $customerIds = Reservation::query()->distinct()->pluck('customer_id');

        return view('company.customers', [
            'company' => $company,
            'customers' => User::query()
                ->whereIn('id', $customerIds)
                ->withCount(['customerReservations as company_reservations_count' => fn ($query) => $query->forCompany($company)])
                ->paginate(25),
        ]);
    }

    public function finance(Company $company): View
    {
        return view('company.finance', [
            'company' => $company,
            'revenueMinor' => Invoice::query()->where('status', 'paid')->sum('total_minor'),
            'expenseMinor' => Expense::query()->sum('amount_minor'),
            'expenses' => Expense::query()->with(['branch', 'vehicle', 'recordedBy'])->latest('incurred_on')->paginate(20),
            'branches' => Branch::query()->where('is_active', true)->get(),
            'vehicles' => Vehicle::query()->orderBy('registration_number')->get(),
        ]);
    }

    public function storeExpense(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('company_id', $this->tenantContext->companyId())],
            'vehicle_id' => ['nullable', Rule::exists('vehicles', 'id')->where('company_id', $this->tenantContext->companyId())],
            'category' => ['required', 'in:maintenance,fuel,insurance,licence,cleaning,salary,utilities,other'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'incurred_on' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Expense::query()->create([
            'branch_id' => $data['branch_id'],
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'recorded_by_user_id' => $request->user()->getKey(),
            'category' => $data['category'],
            'currency' => $company->currency,
            'amount_minor' => (int) round(((float) $data['amount']) * 100),
            'incurred_on' => $data['incurred_on'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Expense recorded successfully.');
    }
}
