<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassScheduleController extends Controller
{
    public function index()
    {
        $schedules = ClassSchedule::with(['student', 'subject'])->get();
        $days = ClassSchedule::DAYS;
        $timeSlots = ClassSchedule::timeSlots();

        $timelineStart = ClassSchedule::DAY_START_MINUTES;
        $timelineEnd = ClassSchedule::DAY_END_MINUTES;
        $timelineMinutes = $timelineEnd - $timelineStart;

        $slotsByDay = [];

        foreach (array_keys($days) as $day) {
            $slots = $schedules->where('day_of_week', $day)
                ->groupBy(fn ($schedule) => substr($schedule->start_time, 0, 5)
                    .'|'.substr($schedule->end_time, 0, 5)
                    .'|'.$schedule->subject_id)
                ->map(function ($group) {
                    $first = $group->first();
                    $start = substr($first->start_time, 0, 5);
                    $end = substr($first->end_time, 0, 5);

                    return [
                        'subject_id' => $first->subject_id,
                        'subject' => $first->subject->name,
                        'start' => $start,
                        'end' => $end,
                        'start_minutes' => $this->toMinutes($start),
                        'end_minutes' => $this->toMinutes($end),
                        'students' => $group
                            ->map(fn ($schedule) => [
                                'id' => $schedule->student_id,
                                'schedule_id' => $schedule->id,
                                'name' => $schedule->student->name,
                            ])
                            ->sortBy('name')
                            ->values()
                            ->all(),
                        'ids' => $group->pluck('id')->values()->all(),
                    ];
                })
                ->sortBy('start_minutes')
                ->values();

            $laneEnds = [];

            $slots = $slots->map(function ($slot) use (&$laneEnds) {
                $lane = null;

                foreach ($laneEnds as $index => $endMinutes) {
                    if ($slot['start_minutes'] >= $endMinutes) {
                        $lane = $index;
                        break;
                    }
                }

                if ($lane === null) {
                    $lane = count($laneEnds);
                    $laneEnds[] = 0;
                }

                $laneEnds[$lane] = $slot['end_minutes'];
                $slot['lane'] = $lane;

                return $slot;
            });

            $laneCount = max(1, count($laneEnds));

            $slotsByDay[$day] = $slots->map(function ($slot) use ($laneCount, $timelineStart, $timelineMinutes) {
                $slot['duration'] = $slot['end_minutes'] - $slot['start_minutes'];
                $slot['top'] = (($slot['start_minutes'] - $timelineStart) / $timelineMinutes) * 100;
                $slot['height'] = ($slot['duration'] / $timelineMinutes) * 100;
                $slot['lane_count'] = $laneCount;

                return $slot;
            });
        }

        $monday = Carbon::now()->startOfWeek();
        $weekDates = [];

        foreach (array_keys($days) as $index => $day) {
            $weekDates[$day] = $monday->copy()->addDays($index)->format('j M');
        }

        $weekRange = $monday->format('j M').' - '.$monday->copy()->addDays(6)->format('j M');
        $todayKey = array_keys($days)[(Carbon::now()->dayOfWeek + 6) % 7];
        $activeDay = $slotsByDay[$todayKey]->isNotEmpty()
            ? $todayKey
            : (collect($slotsByDay)->search(fn ($slots) => $slots->isNotEmpty()) ?: $todayKey);

        $studentOptions = Student::with('subjects')->orderBy('name')->get()
            ->map(function ($student) {
                $subject = $student->subjects->first();

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'subject_id' => $subject?->id,
                    'subject' => $subject?->name,
                ];
            })
            ->filter(fn ($student) => $student['subject_id'] !== null)
            ->values();

        return view('schedules.index', compact(
            'slotsByDay',
            'days',
            'weekDates',
            'weekRange',
            'activeDay',
            'todayKey',
            'timeSlots',
            'studentOptions',
            'timelineStart',
            'timelineEnd',
            'timelineMinutes',
        ));
    }

    public function create()
    {
        $students = Student::with('subjects')->orderBy('name')->get();
        $days = ClassSchedule::DAYS;
        $timeSlots = ClassSchedule::timeSlots();
        $duration = ClassSchedule::DEFAULT_DURATION_MINUTES;

        return view('schedules.create', compact('students', 'days', 'timeSlots', 'duration'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateSchedule($request);

        ClassSchedule::create($validated);

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal kelas berhasil ditambahkan. Jadwal ini berlaku setiap minggu.');
    }

    public function edit(ClassSchedule $schedule)
    {
        $schedule->load('student.subjects');
        $students = Student::with('subjects')->orderBy('name')->get();
        $days = ClassSchedule::DAYS;
        $timeSlots = ClassSchedule::timeSlots();
        $duration = ClassSchedule::DEFAULT_DURATION_MINUTES;

        return view('schedules.edit', compact('schedule', 'students', 'days', 'timeSlots', 'duration'));
    }

    public function update(Request $request, ClassSchedule $schedule)
    {
        $validated = $this->validateSchedule($request, $schedule);

        $schedule->update($validated);

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal kelas berhasil diperbarui.');
    }

    public function destroy(ClassSchedule $schedule)
    {
        $schedule->delete();

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal kelas berhasil dihapus.');
    }

    public function updateSlot(Request $request)
    {
        $validated = $request->validate([
            'schedule_ids' => 'required|array|min:1',
            'schedule_ids.*' => 'integer|exists:class_schedules,id',
            'day_of_week' => ['required', Rule::in(array_keys(ClassSchedule::DAYS))],
            'start_time' => ['required', 'date_format:H:i', Rule::in(ClassSchedule::timeSlots())],
        ], [
            'start_time.in' => 'Pilih jam mulai antara 08:00 sampai 15:30 (kelipatan 30 menit).',
        ]);

        $schedules = ClassSchedule::with('subject')
            ->whereIn('id', $validated['schedule_ids'])
            ->get();

        if ($schedules->isEmpty()) {
            return back()->with('error', 'Jadwal tidak ditemukan.');
        }

        if ($schedules->pluck('subject_id')->unique()->count() > 1) {
            throw ValidationException::withMessages([
                'schedule_ids' => 'Satu kelas harus berisi satu mata pelajaran yang sama.',
            ]);
        }

        $subject = $schedules->first()->subject;
        $endTime = $this->resolveEndTime(
            $validated['start_time'],
            $subject->duration_minutes ?? ClassSchedule::DEFAULT_DURATION_MINUTES,
        );

        $excludeIds = $schedules->pluck('id')->all();

        foreach ($schedules as $schedule) {
            $this->assertNoOverlap([
                'student_id' => $schedule->student_id,
                'day_of_week' => $validated['day_of_week'],
                'start_time' => $validated['start_time'],
                'end_time' => $endTime,
            ], $excludeIds);
        }

        foreach ($schedules as $schedule) {
            $schedule->update([
                'day_of_week' => $validated['day_of_week'],
                'start_time' => $validated['start_time'],
                'end_time' => $endTime,
            ]);
        }

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal kelas berhasil dipindahkan.');
    }

    public function destroySlot(Request $request)
    {
        $validated = $request->validate([
            'schedule_ids' => 'required|array|min:1',
            'schedule_ids.*' => 'integer|exists:class_schedules,id',
        ]);

        ClassSchedule::whereIn('id', $validated['schedule_ids'])->delete();

        return redirect()->route('schedules.index')
            ->with('success', 'Kelas pada jadwal berhasil dihapus.');
    }

    private function toMinutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return ((int) $hours) * 60 + (int) $minutes;
    }

    /**
     * Validate the payload and derive the subject from the selected student.
     */
    private function validateSchedule(Request $request, ?ClassSchedule $schedule = null): array
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'day_of_week' => ['required', Rule::in(array_keys(ClassSchedule::DAYS))],
            'start_time' => ['required', 'date_format:H:i', Rule::in(ClassSchedule::timeSlots())],
        ], [
            'start_time.in' => 'Pilih jam mulai antara 08:00 sampai 15:30 (kelipatan 30 menit).',
        ]);

        $student = Student::with('subjects')->findOrFail($validated['student_id']);
        $subject = $student->subjects->first();

        if (! $subject) {
            throw ValidationException::withMessages([
                'student_id' => 'Siswa ini belum memiliki mata pelajaran. Atur dulu di menu Data Siswa.',
            ]);
        }

        $validated['subject_id'] = $subject->id;

        // Duration depends on the subject: Mengaji 60 minutes, other subjects 90 minutes.
        $validated['end_time'] = $this->resolveEndTime(
            $validated['start_time'],
            $subject->duration_minutes ?? ClassSchedule::DEFAULT_DURATION_MINUTES,
        );

        $this->assertNoOverlap($validated, $schedule ? [$schedule->getKey()] : []);

        return $validated;
    }

    private function resolveEndTime(string $startTime, int $durationMinutes): string
    {
        $start = Carbon::createFromFormat('H:i', $startTime);
        $end = $start->copy()->addMinutes($durationMinutes);

        if (! $end->isSameDay($start)) {
            throw ValidationException::withMessages([
                'start_time' => "Jam mulai terlalu malam untuk kelas berdurasi {$durationMinutes} menit.",
            ]);
        }

        if ($this->toMinutes($end->format('H:i')) > ClassSchedule::DAY_END_MINUTES) {
            throw ValidationException::withMessages([
                'start_time' => 'Kelas harus selesai paling lambat 16:30. Pilih jam mulai lebih awal.',
            ]);
        }

        return $end->format('H:i');
    }

    private function assertNoOverlap(array $validated, array $excludeIds = []): void
    {
        $overlap = ClassSchedule::where('student_id', $validated['student_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time'])
            ->when($excludeIds !== [], fn ($query) => $query->whereNotIn('id', $excludeIds))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal bertabrakan dengan jadwal lain siswa ini pada hari yang sama.',
            ]);
        }
    }
}