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
     * Half-hour slots available for class start time (24-hour format).
     *
     * @return array<int, string>
     */
    public static function timeSlots(): array
    {
        $slots = [];

        for ($hour = 7; $hour <= 21; $hour++) {
            foreach (['00', '30'] as $minute) {
                $slots[] = sprintf('%02d:%s', $hour, $minute);
            }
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