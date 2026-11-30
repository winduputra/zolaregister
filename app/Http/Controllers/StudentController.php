<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::with('subjects')
            ->withCount('subjects')
            ->orderBy('name')
            ->paginate(15);

        return view('students.index', compact('students'));
    }

    public function create()
    {
        $subjects = Subject::orderBy('name')->get();

        return view('students.create', compact('subjects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $student = Student::create(['name' => $validated['name']]);
        $student->subjects()->sync([$validated['subject_id']]);

        return redirect()->route('students.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(Student $student)
    {
        $student->load('subjects');
        $subjects = Subject::orderBy('name')->get();

        return view('students.edit', compact('student', 'subjects'));
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $student->update(['name' => $validated['name']]);
        $newSubject = Subject::findOrFail($validated['subject_id']);
        $student->subjects()->sync([$newSubject->id]);

        // Keep existing schedules consistent with the new subject and its duration.
        foreach ($student->classSchedules()->get() as $schedule) {
            $start = Carbon::createFromFormat('H:i', substr($schedule->start_time, 0, 5));

            $schedule->update([
                'subject_id' => $newSubject->id,
                'end_time' => $start->copy()->addMinutes($newSubject->duration_minutes)->format('H:i'),
            ]);
        }

        return redirect()->route('students.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()->route('students.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }
}