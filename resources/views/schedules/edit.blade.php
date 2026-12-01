@extends('layouts.app')

@section('title', 'Edit Jadwal Kelas')

@section('content')
    <div class="mb-5 lg:mb-8">
        <div class="flex items-center gap-2 text-sm text-gray-400 mb-2">
            <a href="{{ route('schedules.index') }}" class="hover:text-primary-600 transition-colors">Jadwal Kelas</a>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="text-gray-600 font-medium">Edit</span>
        </div>
        <h2 class="text-xl lg:text-2xl font-bold text-gray-900">Edit Jadwal Kelas</h2>
        <p class="text-gray-500 mt-0.5 text-sm lg:text-[15px]">Perubahan jadwal otomatis berlaku untuk minggu berikutnya. Durasi mengikuti mata pelajaran (Mengaji 60 menit, lainnya 90 menit).</p>
    </div>

    <div class="max-w-2xl bg-white rounded-xl lg:rounded-2xl border border-gray-100 shadow-sm p-6 lg:p-8">
        <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="student_id" class="block text-sm font-semibold text-gray-700 mb-2">Nama Siswa</label>
                <select name="student_id" id="student_id" required
                        class="w-full px-4 py-3 rounded-xl border-gray-200 focus:border-primary-500 focus:ring-primary-500 transition-all duration-200 @error('student_id') border-danger-500 ring-danger-500 @enderror">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ old('student_id', $schedule->student_id) == $student->id ? 'selected' : '' }}>
                            {{ $student->name }}@if($student->subjects->first()) — {{ $student->subjects->first()->name }}@endif
                        </option>
                    @endforeach
                </select>
                @error('student_id')
                    <p class="mt-2 text-sm text-danger-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <span class="block text-sm font-semibold text-gray-700 mb-2">Mata Pelajaran</span>
                <div id="subject-preview" class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm font-bold text-gray-400">
                    Pilih siswa terlebih dahulu
                </div>
                <p class="mt-1.5 text-xs text-gray-400">Otomatis diambil dari data siswa.</p>
            </div>

            <div>
                <label for="day_of_week" class="block text-sm font-semibold text-gray-700 mb-2">Hari</label>
                <select name="day_of_week" id="day_of_week" required
                        class="w-full px-4 py-3 rounded-xl border-gray-200 focus:border-primary-500 focus:ring-primary-500 transition-all duration-200 @error('day_of_week') border-danger-500 ring-danger-500 @enderror">
                    <option value="">-- Pilih Hari --</option>
                    @foreach($days as $key => $label)
                        <option value="{{ $key }}" {{ old('day_of_week', $schedule->day_of_week) === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('day_of_week')
                    <p class="mt-2 text-sm text-danger-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            @php
                $currentStartTime = old('start_time', substr($schedule->start_time, 0, 5));
                $startTimeOptions = $timeSlots;

                if ($currentStartTime && ! in_array($currentStartTime, $startTimeOptions, true)) {
                    array_unshift($startTimeOptions, $currentStartTime);
                }
            @endphp
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label for="start_time" class="block text-sm font-semibold text-gray-700">Jam Mulai</label>
                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-400">24 Jam</span>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <select name="start_time" id="start_time" required
                            class="w-full pl-12 pr-10 py-3.5 rounded-xl border-2 border-gray-100 bg-gray-50/30 text-base font-bold text-gray-900
                                    focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all cursor-pointer
                                    hover:bg-white hover:border-gray-200 appearance-none @error('start_time') border-danger-500 @enderror">
                        <option value="">-- Pilih Jam --</option>
                        @foreach($startTimeOptions as $slot)
                            <option value="{{ $slot }}" {{ $currentStartTime === $slot ? 'selected' : '' }}>{{ $slot }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
                @error('start_time')
                    <p class="mt-2 text-sm text-danger-600 font-medium">{{ $message }}</p>
                @enderror

                <div class="mt-3">
                    <div class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary-50/70 border border-primary-100">
                        <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-sm font-semibold text-primary-700">Estimasi:</span>
                        <span class="text-sm font-extrabold text-primary-800" id="time-range-display">-</span>
                        <span class="ml-auto text-[11px] font-black text-primary-600" id="duration-display">{{ $duration }} MENIT</span>
                    </div>
                </div>

                <p class="mt-2 text-xs text-gray-400">Format 24 jam tanpa AM/PM. Durasi mengikuti mata pelajaran: <span class="font-bold text-gray-600">Mengaji 60 menit</span>, lainnya 90 menit. Kelas terakhir selesai 16:30; jam mulai menyesuaikan durasi mapel.</p>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        class="flex-1 px-6 py-3.5 rounded-xl bg-primary-600 text-white font-bold shadow-lg shadow-primary-500/25 hover:bg-primary-700 active:scale-[0.99] transition-all duration-200">
                    Perbarui Jadwal
                </button>
                <a href="{{ route('schedules.index') }}"
                   class="px-6 py-3.5 rounded-xl bg-gray-50 text-gray-600 font-bold hover:bg-gray-100 transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>

    @php
        $studentPayload = $students->map(fn ($student) => [
            'id' => $student->id,
            'subject' => $student->subjects->first()?->name,
            'duration' => $student->subjects->first()?->duration_minutes ?? $duration,
        ])->values();
    @endphp

    @push('scripts')
        <script>
            const defaultDurationMinutes = {{ $duration }};
            const studentsData = @json($studentPayload);
            const studentSelect = document.getElementById('student_id');
            const subjectPreview = document.getElementById('subject-preview');
            const startTimeSelect = document.getElementById('start_time');
            const timeRangeDisplay = document.getElementById('time-range-display');
            const durationDisplay = document.getElementById('duration-display');
            const lastEndMinutes = 16 * 60 + 30;
            let selectedDurationMinutes = defaultDurationMinutes;

            function applyStartTimeLimit() {
                Array.from(startTimeSelect.options).forEach((option) => {
                    if (!option.value) {
                        return;
                    }

                    const [hours, minutes] = option.value.split(':').map(Number);
                    const allowed = hours * 60 + minutes + selectedDurationMinutes <= lastEndMinutes;

                    option.hidden = !allowed;
                    option.disabled = !allowed;
                });

                const selectedOption = startTimeSelect.options[startTimeSelect.selectedIndex];

                if (selectedOption && selectedOption.disabled) {
                    startTimeSelect.value = '';
                }
            }

            function updateTimeRangePreview() {
                applyStartTimeLimit();
                const timeValue = startTimeSelect.value;

                if (!timeValue) {
                    timeRangeDisplay.textContent = '-';
                    return;
                }

                const [hours, minutes] = timeValue.split(':').map(Number);
                const totalMinutes = hours * 60 + minutes + selectedDurationMinutes;
                const endHours = String(Math.floor(totalMinutes / 60) % 24).padStart(2, '0');
                const endMinutes = String(totalMinutes % 60).padStart(2, '0');

                timeRangeDisplay.textContent = timeValue + ' — ' + endHours + ':' + endMinutes;
            }

            function updateSubjectPreview() {
                const student = studentsData.find((item) => String(item.id) === String(studentSelect.value));
                const baseClasses = 'w-full px-4 py-3 rounded-xl border text-sm font-bold';

                if (!student) {
                    selectedDurationMinutes = defaultDurationMinutes;
                    durationDisplay.textContent = defaultDurationMinutes + ' MENIT';
                    subjectPreview.textContent = 'Pilih siswa terlebih dahulu';
                    subjectPreview.className = baseClasses + ' border-gray-200 bg-gray-50 text-gray-400';
                    updateTimeRangePreview();
                    return;
                }

                if (!student.subject) {
                    selectedDurationMinutes = defaultDurationMinutes;
                    durationDisplay.textContent = '—';
                    subjectPreview.textContent = 'Siswa belum punya mata pelajaran';
                    subjectPreview.className = baseClasses + ' border-danger-500 bg-danger-50 text-danger-600';
                    updateTimeRangePreview();
                    return;
                }

                selectedDurationMinutes = student.duration;
                durationDisplay.textContent = student.duration + ' MENIT';
                subjectPreview.textContent = student.subject;
                subjectPreview.className = baseClasses + ' border-primary-500 bg-primary-50 text-primary-700';
                updateTimeRangePreview();
            }

            studentSelect.addEventListener('change', updateSubjectPreview);
            startTimeSelect.addEventListener('change', updateTimeRangePreview);
            updateSubjectPreview();
        </script>
    @endpush
@endsection