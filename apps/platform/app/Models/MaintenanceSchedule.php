<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

final class MaintenanceSchedule extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id', 'vehicle_id', 'uuid', 'type', 'title', 'interval_days', 'interval_km',
        'last_serviced_on', 'last_serviced_odometer_km', 'next_due_on', 'next_due_odometer_km',
        'warning_days', 'warning_km', 'cycle_number', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'last_serviced_on' => 'immutable_date',
            'next_due_on' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        self::creating(function (self $schedule): void {
            $schedule->uuid ??= (string) Str::ulid();
        });
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(MaintenanceReminder::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function dueStatus(?int $odometerKm = null): string
    {
        $odometerKm ??= (int) $this->vehicle?->odometer_km;
        $dateOverdue = $this->next_due_on?->lessThan(today()) ?? false;
        $kmOverdue = $this->next_due_odometer_km !== null && $odometerKm >= $this->next_due_odometer_km;

        if ($dateOverdue || $kmOverdue) {
            return 'overdue';
        }

        $dateDue = $this->next_due_on?->lessThanOrEqualTo(today()->addDays($this->warning_days)) ?? false;
        $kmDue = $this->next_due_odometer_km !== null
            && $odometerKm >= max(0, $this->next_due_odometer_km - $this->warning_km);

        return ($dateDue || $kmDue) ? 'due' : 'upcoming';
    }
}
