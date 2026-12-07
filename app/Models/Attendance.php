<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id',
        'site_id',
        'attendance_date',
        'check_in_at',
        'check_out_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function getDurationMinutesAttribute(): ?int
    {
        if (! $this->check_in_at || ! $this->check_out_at) {
            return null;
        }

        return (int) $this->check_in_at->diffInMinutes($this->check_out_at);
    }

    public function getDurationLabelAttribute(): string
    {
        $minutes = $this->duration_minutes;

        if ($minutes === null) {
            return '-';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0) {
            return "{$hours}j {$remainingMinutes}m";
        }

        return "{$remainingMinutes}m";
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->check_in_at && $this->check_out_at) {
            return 'Hadir Lengkap';
        }

        if ($this->check_in_at) {
            return 'Belum Pulang';
        }

        return 'Belum Masuk';
    }

    public function getFormattedDateAttribute(): string
    {
        return Carbon::parse($this->attendance_date)
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    public function getDayNameAttribute(): string
    {
        return Carbon::parse($this->attendance_date)
            ->locale('id')
            ->translatedFormat('l');
    }
}
