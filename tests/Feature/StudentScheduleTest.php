<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin-test@zola.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_create_student_with_subject(): void
    {
        $calistung = Subject::create(['name' => 'Calistung']);

        $response = $this->actingAs($this->admin())->post(route('students.store'), [
            'name' => 'Ahmad Fauzi',
            'subject_id' => $calistung->id,
        ]);

        $response->assertRedirect(route('students.index'));

        $student = Student::where('name', 'Ahmad Fauzi')->firstOrFail();

        $this->assertDatabaseHas('student_subject', [
            'student_id' => $student->id,
            'subject_id' => $calistung->id,
        ]);
        $this->assertCount(1, $student->subjects);
    }

    public function test_schedule_requires_student_with_subject(): void
    {
        $student = Student::create(['name' => 'Siti']);

        $response = $this->actingAs($this->admin())
            ->from(route('schedules.create'))
            ->post(route('schedules.store'), [
                'student_id' => $student->id,
                'day_of_week' => 'senin',
                'start_time' => '08:00',
            ]);

        $response->assertSessionHasErrors('student_id');
        $this->assertDatabaseCount('class_schedules', 0);
    }

    public function test_schedule_subject_is_taken_from_student(): void
    {
        $student = Student::create(['name' => 'Rina']);
        $subject = Subject::create(['name' => 'Mengaji', 'duration_minutes' => 60]);
        $student->subjects()->attach($subject);

        $response = $this->actingAs($this->admin())->post(route('schedules.store'), [
            'student_id' => $student->id,
            'day_of_week' => 'rabu',
            'start_time' => '10:00',
            // Stale/manipulated end times must be ignored: end time follows the subject duration.
            'end_time' => '11:00',
        ]);

        $response->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('class_schedules', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'rabu',
        ]);

        $schedule = ClassSchedule::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('10:00 - 11:00', $schedule->time_range);
    }

    public function test_schedule_ends_after_ninety_minutes_for_other_subjects(): void
    {
        $student = Student::create(['name' => 'Sari']);
        $subject = Subject::create(['name' => 'Calistung']);
        $student->subjects()->attach($subject);

        $this->actingAs($this->admin())->post(route('schedules.store'), [
            'student_id' => $student->id,
            'day_of_week' => 'jumat',
            'start_time' => '13:00',
        ])->assertRedirect(route('schedules.index'));

        $schedule = ClassSchedule::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('13:00 - 14:30', $schedule->time_range);
    }

    public function test_overlapping_schedule_is_rejected(): void
    {
        $student = Student::create(['name' => 'Budi']);
        $subject = Subject::create(['name' => 'Calistung']);
        $student->subjects()->attach($subject);

        ClassSchedule::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $response = $this->actingAs($this->admin())
            ->from(route('schedules.create'))
            ->post(route('schedules.store'), [
                'student_id' => $student->id,
                'day_of_week' => 'senin',
                'start_time' => '09:00',
            ]);

        $response->assertSessionHasErrors('start_time');
        $this->assertDatabaseCount('class_schedules', 1);
    }

    public function test_updating_student_subject_updates_existing_schedules(): void
    {
        $admin = $this->admin();
        $oldSubject = Subject::create(['name' => 'Calistung']);
        $newSubject = Subject::create(['name' => 'Mengaji', 'duration_minutes' => 60]);
        $student = Student::create(['name' => 'Dewi']);
        $student->subjects()->attach($oldSubject);

        ClassSchedule::create([
            'student_id' => $student->id,
            'subject_id' => $oldSubject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $this->actingAs($admin)->put(route('students.update', $student), [
            'name' => 'Dewi',
            'subject_id' => $newSubject->id,
        ])->assertRedirect(route('students.index'));

        $schedule = $student->classSchedules()->firstOrFail();
        $this->assertSame($newSubject->id, $schedule->subject_id);
        $this->assertSame('08:00 - 09:00', $schedule->time_range);
    }

    public function test_subject_change_is_rejected_when_schedule_would_end_after_six_thirty_pm(): void
    {
        $admin = $this->admin();
        $mengaji = Subject::create(['name' => 'Mengaji', 'duration_minutes' => 60]);
        $calistung = Subject::create(['name' => 'Calistung']);
        $student = Student::create(['name' => 'Dewi']);
        $student->subjects()->attach($mengaji);

        ClassSchedule::create([
            'student_id' => $student->id,
            'subject_id' => $mengaji->id,
            'day_of_week' => 'senin',
            'start_time' => '15:30',
            'end_time' => '16:30',
        ]);

        $this->actingAs($admin)->put(route('students.update', $student), [
            'name' => 'Dewi',
            'subject_id' => $calistung->id,
        ])->assertSessionHasErrors('subject_id');

        $schedule = $student->classSchedules()->firstOrFail();
        $this->assertSame($mengaji->id, $schedule->subject_id);
        $this->assertSame('15:30 - 16:30', $schedule->time_range);
        $this->assertTrue($student->subjects()->whereKey($mengaji->id)->exists());
    }

    public function test_admin_can_view_student_and_schedule_pages(): void
    {
        $this->withoutVite();

        $admin = $this->admin();
        $student = Student::create(['name' => 'Dewi']);
        $subject = Subject::create(['name' => 'Calistung']);
        $student->subjects()->attach($subject);

        $schedule = ClassSchedule::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'kamis',
            'start_time' => '13:00',
            'end_time' => '14:30',
        ]);

        $this->actingAs($admin)->get(route('students.index'))
            ->assertOk()
            ->assertSee('md:hidden', false)
            ->assertSee('Tambah', false);
        $this->actingAs($admin)->get(route('students.create'))->assertOk();
        $this->actingAs($admin)->get(route('students.edit', $student))->assertOk();
        $this->actingAs($admin)->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('08:00')
            ->assertDontSee('07:00')
            ->assertSee('background-color: #059669', false);
        $this->actingAs($admin)->get(route('schedules.create'))->assertOk();
        $this->actingAs($admin)->get(route('schedules.edit', $schedule))->assertOk();
    }

    public function test_schedule_forms_use_24_hour_start_time_select_with_automatic_end_time(): void
    {
        $this->withoutVite();

        $admin = $this->admin();
        $student = Student::create(['name' => 'Dewi']);
        $subject = Subject::create(['name' => 'Calistung']);
        $student->subjects()->attach($subject);

        $schedule = ClassSchedule::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'kamis',
            'start_time' => '13:00',
            'end_time' => '14:30',
        ]);

        $this->actingAs($admin)->get(route('schedules.create'))
            ->assertOk()
            ->assertSee('name="start_time"', false)
            ->assertSee('id="time-range-display"', false)
            ->assertSee('id="duration-display"', false)
            ->assertSee('value="08:00"', false)
            ->assertSee('value="15:30"', false)
            ->assertSee('Kelas terakhir selesai 16:30')
            ->assertDontSee('value="07:00"', false)
            ->assertDontSee('value="16:00"', false)
            ->assertSee('90 menit')
            ->assertSee('Mengaji 60 menit')
            ->assertSee('Format 24 jam')
            ->assertDontSee('name="end_time"', false)
            ->assertDontSee('type="time"', false);

        $this->actingAs($admin)->get(route('schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('name="start_time"', false)
            ->assertSee('value="13:00" selected', false)
            ->assertDontSee('name="end_time"', false)
            ->assertDontSee('type="time"', false);
    }

    public function test_schedule_must_end_by_six_thirty_pm(): void
    {
        $admin = $this->admin();
        $calistung = Subject::create(['name' => 'Calistung']);
        $student = Student::create(['name' => 'Sari']);
        $student->subjects()->attach($calistung);

        // 90-minute class at 15:30 would end at 17:00, past the 16:30 cutoff.
        $this->actingAs($admin)->post(route('schedules.store'), [
            'student_id' => $student->id,
            'day_of_week' => 'senin',
            'start_time' => '15:30',
        ])->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('class_schedules', 0);

        // 15:00 is the latest valid start for a 90-minute class.
        $this->actingAs($admin)->post(route('schedules.store'), [
            'student_id' => $student->id,
            'day_of_week' => 'senin',
            'start_time' => '15:00',
        ])->assertRedirect(route('schedules.index'));

        $schedule = ClassSchedule::where('student_id', $student->id)->firstOrFail();

        $this->assertSame('15:00', substr($schedule->start_time, 0, 5));
        $this->assertSame('16:30', substr($schedule->end_time, 0, 5));

        // A 60-minute Mengaji class may still start at 15:30 and finish at 16:30.
        $mengaji = Subject::create(['name' => 'Mengaji', 'duration_minutes' => 60]);
        $mengajiStudent = Student::create(['name' => 'Rina']);
        $mengajiStudent->subjects()->attach($mengaji);

        $this->actingAs($admin)->post(route('schedules.store'), [
            'student_id' => $mengajiStudent->id,
            'day_of_week' => 'senin',
            'start_time' => '15:30',
        ])->assertRedirect(route('schedules.index'));

        $mengajiSchedule = ClassSchedule::where('student_id', $mengajiStudent->id)->firstOrFail();

        $this->assertSame('15:30', substr($mengajiSchedule->start_time, 0, 5));
        $this->assertSame('16:30', substr($mengajiSchedule->end_time, 0, 5));
    }

    public function test_schedule_cannot_start_before_eight_am(): void
    {
        $admin = $this->admin();
        $subject = Subject::create(['name' => 'Calistung']);
        $student = Student::create(['name' => 'Sari']);
        $student->subjects()->attach($subject);

        $this->actingAs($admin)->post(route('schedules.store'), [
            'student_id' => $student->id,
            'day_of_week' => 'senin',
            'start_time' => '07:00',
        ])->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('class_schedules', 0);
    }

    public function test_same_slot_can_hold_multiple_students(): void
    {
        $this->withoutVite();

        $admin = $this->admin();
        $subject = Subject::create(['name' => 'Calistung']);

        $firstStudent = Student::create(['name' => 'Ani']);
        $firstStudent->subjects()->attach($subject);

        $secondStudent = Student::create(['name' => 'Bimo']);
        $secondStudent->subjects()->attach($subject);

        ClassSchedule::create([
            'student_id' => $firstStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        ClassSchedule::create([
            'student_id' => $secondStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $this->actingAs($admin)->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Ani')
            ->assertSee('Bimo')
            ->assertSee('data-students="Ani, Bimo"', false)
            ->assertSee('>1.</span>', false)
            ->assertSee('>2.</span>', false);

        $this->assertDatabaseCount('class_schedules', 2);
    }

    public function test_slot_move_updates_all_students_at_once(): void
    {
        $admin = $this->admin();
        $subject = Subject::create(['name' => 'Calistung']);

        $firstStudent = Student::create(['name' => 'Ani']);
        $firstStudent->subjects()->attach($subject);

        $secondStudent = Student::create(['name' => 'Bimo']);
        $secondStudent->subjects()->attach($subject);

        $firstSchedule = ClassSchedule::create([
            'student_id' => $firstStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $secondSchedule = ClassSchedule::create([
            'student_id' => $secondStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $this->actingAs($admin)->put(route('schedules.slot.update'), [
            'schedule_ids' => [$firstSchedule->id, $secondSchedule->id],
            'day_of_week' => 'selasa',
            'start_time' => '10:00',
        ])->assertRedirect(route('schedules.index'));

        foreach ([$firstSchedule, $secondSchedule] as $schedule) {
            $schedule->refresh();

            $this->assertSame('selasa', $schedule->day_of_week);
            $this->assertSame('10:00', substr($schedule->start_time, 0, 5));
            $this->assertSame('11:30', substr($schedule->end_time, 0, 5));
        }
    }

    public function test_slot_move_is_rejected_when_any_student_overlaps(): void
    {
        $admin = $this->admin();
        $subject = Subject::create(['name' => 'Calistung']);

        $firstStudent = Student::create(['name' => 'Ani']);
        $firstStudent->subjects()->attach($subject);

        $secondStudent = Student::create(['name' => 'Bimo']);
        $secondStudent->subjects()->attach($subject);

        $firstSchedule = ClassSchedule::create([
            'student_id' => $firstStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $secondSchedule = ClassSchedule::create([
            'student_id' => $secondStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        ClassSchedule::create([
            'student_id' => $firstStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'selasa',
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]);

        $this->actingAs($admin)
            ->from(route('schedules.index'))
            ->put(route('schedules.slot.update'), [
                'schedule_ids' => [$firstSchedule->id, $secondSchedule->id],
                'day_of_week' => 'selasa',
                'start_time' => '10:00',
            ])
            ->assertSessionHasErrors('start_time');

        foreach ([$firstSchedule, $secondSchedule] as $schedule) {
            $schedule->refresh();

            $this->assertSame('senin', $schedule->day_of_week);
            $this->assertSame('08:00', substr($schedule->start_time, 0, 5));
        }
    }

    public function test_slot_can_be_deleted_for_all_students(): void
    {
        $admin = $this->admin();
        $subject = Subject::create(['name' => 'Calistung']);

        $firstStudent = Student::create(['name' => 'Ani']);
        $firstStudent->subjects()->attach($subject);

        $secondStudent = Student::create(['name' => 'Bimo']);
        $secondStudent->subjects()->attach($subject);

        $firstSchedule = ClassSchedule::create([
            'student_id' => $firstStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $secondSchedule = ClassSchedule::create([
            'student_id' => $secondStudent->id,
            'subject_id' => $subject->id,
            'day_of_week' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $this->actingAs($admin)->delete(route('schedules.slot.destroy'), [
            'schedule_ids' => [$firstSchedule->id, $secondSchedule->id],
        ])->assertRedirect(route('schedules.index'));

        $this->assertDatabaseCount('class_schedules', 0);
    }
}