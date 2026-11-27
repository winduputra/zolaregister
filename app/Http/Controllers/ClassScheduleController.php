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
        $schedules = ClassSchedule::with(['student', 'subject'])
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $days = ClassSchedule::DAYS;

        return view('schedules.index', compact('schedules', 'days'));
    }

    public function create()
    {
        $students = Student::with('subjects')->orderBy('name')->get();
        $days = ClassSchedule::DAYS;
        $timeSlots = ClassSchedule::timeSlots();
        $duration = ClassSchedule::DURATION_MINUTES;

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
        $duration = ClassSchedule::DURATION_MINUTES;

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
            'start_time.in' => 'Pilih jam mulai antara 07:00 sampai 21:30 (kelipatan 30 menit).',
        ]);

        // Class duration is fixed, so the end time is always derived from the start time.
        $validated['end_time'] = $this->resolveEndTime($validated['start_time']);

        $student = Student::with('subjects')->findOrFail($validated['student_id']);
        $subject = $student->subjects->first();

        if (! $subject) {
            throw ValidationException::withMessages([
                'student_id' => 'Siswa ini belum memiliki mata pelajaran. Atur dulu di menu Data Siswa.',
            ]);
        }

        $validated['subject_id'] = $subject->id;

        $this->assertNoOverlap($validated, $schedule);

        return $validated;
    }

    private function resolveEndTime(string $startTime): string
    {
        $start = Carbon::createFromFormat('H:i', $startTime);
        $end = $start->copy()->addMinutes(ClassSchedule::DURATION_MINUTES);

        if (! $end->isSameDay($start)) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam mulai terlalu malam untuk kelas berdurasi 90 menit.',
            ]);
        }

        return $end->format('H:i');
    }

    private function assertNoOverlap(array $validated, ?ClassSchedule $schedule = null): void
    {
        $overlap = ClassSchedule::where('student_id', $validated['student_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time'])
            ->when($schedule, fn ($query) => $query->where('id', '!=', $schedule->getKey()))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal bertabrakan dengan jadwal lain siswa ini pada hari yang sama.',
            ]);
        }
    }
}