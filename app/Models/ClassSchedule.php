<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ClassSchedule extends Model
{
    public const DAYS = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    public const DEFAULT_DURATION_MINUTES = 90;

    /**
     * The tutoring day starts at 08:00; no class may start earlier.
     */
    public const DAY_START_MINUTES = 8 * 60;

    /**
     * The tutoring day ends at 16:30; no class may finish later.
     */
    public const DAY_END_MINUTES = 16 * 60 + 30;

    /**
     * Half-hour slots available for class start time (24-hour format).
     * 15:30 is the latest start because the shortest class lasts 60 minutes.
     *
     * @return array<int, string>
     */
    public static function timeSlots(): array
    {
        $slots = [];

        for ($minutes = self::DAY_START_MINUTES; $minutes <= 15 * 60 + 30; $minutes += 30) {
            $slots[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $slots;
    }

    protected $fillable = [
        'student_id',
        'subject_id',
        'day_of_week',
        'start_time',
        'end_time',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function getDayLabelAttribute(): string
    {
        return self::DAYS[$this->day_of_week] ?? ucfirst($this->day_of_week);
    }

    public function getTimeRangeAttribute(): string
    {
        $start = Carbon::parse($this->start_time)->format('H:i');
        $end = Carbon::parse($this->end_time)->format('H:i');

        return "{$start} - {$end}";
    }
}