<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MaintenanceReminder;
use App\Models\MaintenanceSchedule;

final class MaintenanceReminderService
{
    public function refresh(MaintenanceSchedule $schedule): ?MaintenanceReminder
    {
        $schedule->loadMissing('vehicle');
        $status = $schedule->dueStatus();

        if (! $schedule->is_active || $status === 'upcoming') {
            return null;
        }

        $dueParts = array_filter([
            $schedule->next_due_on ? 'بتاريخ '.$schedule->next_due_on->format('Y-m-d') : null,
            $schedule->next_due_odometer_km !== null ? 'عند '.number_format($schedule->next_due_odometer_km).' كم' : null,
        ]);

        return MaintenanceReminder::query()->updateOrCreate(
            [
                'maintenance_schedule_id' => $schedule->getKey(),
                'cycle_number' => $schedule->cycle_number,
            ],
            [
                'company_id' => $schedule->company_id,
                'vehicle_id' => $schedule->vehicle_id,
                'status' => $status,
                'due_on' => $schedule->next_due_on,
                'due_odometer_km' => $schedule->next_due_odometer_km,
                'message' => $schedule->title.' للسيارة '.$schedule->vehicle->registration_number.' '.implode(' أو ', $dueParts),
                'first_triggered_at' => MaintenanceReminder::query()
                    ->where('maintenance_schedule_id', $schedule->getKey())
                    ->where('cycle_number', $schedule->cycle_number)
                    ->value('first_triggered_at') ?? now(),
                'last_triggered_at' => now(),
            ],
        );
    }

    public function refreshAll(): int
    {
        $generated = 0;

        MaintenanceSchedule::query()
            ->withoutGlobalScopes()
            ->with('vehicle')
            ->active()
            ->chunkById(200, function ($schedules) use (&$generated): void {
                foreach ($schedules as $schedule) {
                    if ($this->refresh($schedule)) {
                        $generated++;
                    }
                }
            });

        return $generated;
    }
}
