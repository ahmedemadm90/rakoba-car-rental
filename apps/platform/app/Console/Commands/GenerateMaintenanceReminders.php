<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\MaintenanceReminderService;
use Illuminate\Console\Command;

final class GenerateMaintenanceReminders extends Command
{
    protected $signature = 'maintenance:generate-reminders';

    protected $description = 'Create or refresh due vehicle maintenance reminders';

    public function handle(MaintenanceReminderService $reminders): int
    {
        $count = $reminders->refreshAll();
        $this->info("{$count} maintenance reminder(s) refreshed.");

        return self::SUCCESS;
    }
}
