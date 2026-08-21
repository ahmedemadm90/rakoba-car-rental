<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

final class MaintenanceReminder extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id', 'maintenance_schedule_id', 'vehicle_id', 'uuid', 'cycle_number', 'status',
        'due_on', 'due_odometer_km', 'message', 'first_triggered_at', 'last_triggered_at',
        'acknowledged_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'immutable_date',
            'first_triggered_at' => 'immutable_datetime',
            'last_triggered_at' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::creating(function (self $reminder): void {
            $reminder->uuid ??= (string) Str::ulid();
        });
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'maintenance_schedule_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
