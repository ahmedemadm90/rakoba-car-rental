<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceReminder;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use App\Services\MaintenanceReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CompanyMaintenanceController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly MaintenanceReminderService $reminders,
    ) {}

    public function index(Company $company): View
    {
        $activeSchedules = MaintenanceSchedule::query()->active()->with('vehicle')->get();
        $activeSchedules
            ->each(fn (MaintenanceSchedule $schedule) => $this->reminders->refresh($schedule));

        $schedules = MaintenanceSchedule::query()
            ->with(['vehicle.vehicleGroup', 'reminders' => fn ($query) => $query->latest()])
            ->latest()
            ->paginate(20);

        return view('company.maintenance', [
            'company' => $company,
            'schedules' => $schedules,
            'vehicles' => Vehicle::query()->with('vehicleGroup')->orderBy('registration_number')->get(),
            'dueCount' => $activeSchedules->filter(fn ($schedule) => $schedule->dueStatus() === 'due')->count(),
            'overdueCount' => $activeSchedules->filter(fn ($schedule) => $schedule->dueStatus() === 'overdue')->count(),
        ]);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where('company_id', $this->tenantContext->companyId())],
            'type' => ['required', 'in:oil,filters,tires,brakes,battery,fluids,belt,inspection,other'],
            'title' => ['required', 'string', 'max:120'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:3650', 'required_without:interval_km'],
            'interval_km' => ['nullable', 'integer', 'min:1', 'max:500000', 'required_without:interval_days'],
            'last_serviced_on' => ['nullable', 'date'],
            'last_serviced_odometer_km' => ['nullable', 'integer', 'min:0'],
            'next_due_on' => ['nullable', 'date', 'required_without:next_due_odometer_km'],
            'next_due_odometer_km' => ['nullable', 'integer', 'min:0', 'required_without:next_due_on'],
            'warning_days' => ['required', 'integer', 'min:0', 'max:365'],
            'warning_km' => ['required', 'integer', 'min:0', 'max:50000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $schedule = MaintenanceSchedule::query()->create($data);
        $this->reminders->refresh($schedule);

        return back()->with('success', 'تمت إضافة خطة الصيانة والتذكير الدوري.');
    }

    public function complete(Request $request, Company $company, int $schedule): RedirectResponse
    {
        $record = MaintenanceSchedule::query()->with('vehicle')->findOrFail($schedule);
        $data = $request->validate([
            'serviced_on' => ['required', 'date'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'vendor_name' => ['nullable', 'string', 'max:120'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ((int) $data['odometer_km'] < (int) $record->vehicle->odometer_km) {
            throw ValidationException::withMessages(['odometer_km' => 'قراءة العداد لا يمكن أن تقل عن القراءة الحالية.']);
        }

        DB::transaction(function () use ($record, $data, $company): void {
            $servicedOn = CarbonImmutable::parse($data['serviced_on']);
            $odometerKm = (int) $data['odometer_km'];

            MaintenanceRecord::query()->create([
                'vehicle_id' => $record->vehicle_id,
                'maintenance_schedule_id' => $record->getKey(),
                'type' => $record->type,
                'status' => 'completed',
                'vendor_name' => $data['vendor_name'] ?? null,
                'starts_at' => $servicedOn->startOfDay(),
                'ends_at' => $servicedOn->endOfDay(),
                'odometer_km' => $odometerKm,
                'cost_minor' => (int) round(((float) ($data['cost'] ?? 0)) * 100),
                'currency' => $company->currency,
                'notes' => $data['notes'] ?? null,
            ]);

            MaintenanceReminder::query()
                ->where('maintenance_schedule_id', $record->getKey())
                ->where('cycle_number', $record->cycle_number)
                ->update(['status' => 'completed', 'completed_at' => now()]);

            $record->vehicle->update(['odometer_km' => $odometerKm]);
            $record->update([
                'last_serviced_on' => $servicedOn,
                'last_serviced_odometer_km' => $odometerKm,
                'next_due_on' => $record->interval_days ? $servicedOn->copy()->addDays($record->interval_days) : null,
                'next_due_odometer_km' => $record->interval_km ? $odometerKm + $record->interval_km : null,
                'cycle_number' => $record->cycle_number + 1,
            ]);
        });

        return back()->with('success', 'تم تسجيل الصيانة وحساب موعد الدورة التالية تلقائيًا.');
    }
}
