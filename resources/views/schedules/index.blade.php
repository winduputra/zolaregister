@extends('layouts.app')

@section('title', 'Jadwal Kelas')

@section('content')
    @php
        $palette = [
            'Pra Calistung' => [
                'hex' => '#f43f5e',
                'soft_hex' => '#fff1f2',
                'text_hex' => '#be123c',
                'border_hex' => '#fecdd3',
            ],
            'Bahasa Inggris' => [
                'hex' => '#7c3aed',
                'soft_hex' => '#f5f3ff',
                'text_hex' => '#6d28d9',
                'border_hex' => '#ddd6fe',
            ],
            'Semapel' => [
                'hex' => '#b45309',
                'soft_hex' => '#fffbeb',
                'text_hex' => '#b45309',
                'border_hex' => '#fde68a',
            ],
            'Calistung' => [
                'hex' => '#059669',
                'soft_hex' => '#ecfdf5',
                'text_hex' => '#047857',
                'border_hex' => '#a7f3d0',
            ],
            'Mengaji' => [
                'hex' => '#0284c7',
                'soft_hex' => '#f0f9ff',
                'text_hex' => '#0369a1',
                'border_hex' => '#bae6fd',
            ],
        ];

        $fallback = [
            'hex' => '#4c6ef5',
            'soft_hex' => '#f0f4ff',
            'text_hex' => '#4263eb',
            'border_hex' => '#bac8ff',
        ];
    @endphp

    <input type="hidden" id="page-csrf" value="{{ csrf_token() }}">

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between lg:mb-8">
        <div>
            <div class="mb-1 flex items-center gap-2">
                <h2 class="text-xl font-bold text-gray-900 lg:text-2xl">Jadwal Kelas</h2>
                <span class="rounded-full bg-primary-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-primary-700">Mingguan</span>
            </div>
            <p class="text-sm text-gray-500 lg:text-[15px]">
                {{ $weekRange }} · Ketuk kartu untuk edit atau hapus, tombol <span class="font-semibold text-gray-700">+ Anak</span> untuk menambah murid.
            </p>
        </div>
        <a href="{{ route('schedules.create') }}"
           class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-primary-500/20 transition-all duration-200 hover:bg-primary-700 active:scale-[0.98] sm:w-auto">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Jadwal
        </a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl border border-danger-100 bg-danger-50 p-4 text-sm text-danger-600">
            <p class="font-bold">Periksa kembali jadwal:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 flex gap-2 overflow-x-auto pb-1 lg:mb-5">
        @foreach($palette as $subjectName => $colors)
            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold"
                  style="background-color: {{ $colors['soft_hex'] }}; color: {{ $colors['text_hex'] }}; border-color: {{ $colors['border_hex'] }};">
                <span class="h-2 w-2 rounded-full" style="background-color: {{ $colors['hex'] }}"></span>
                {{ $subjectName }}
            </span>
        @endforeach
    </div>

    {{-- Desktop weekly timeline --}}
    <div class="hidden lg:block">
        <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="schedule-scroll overflow-auto">
                <div class="min-w-[950px]">
                    <div class="sticky top-0 z-30 grid border-b border-gray-100 bg-gray-50" style="grid-template-columns: 64px repeat(7, minmax(0, 1fr));">
                        <div class="sticky left-0 z-20 bg-gray-50 px-2 py-3"></div>
                        @foreach($days as $key => $label)
                            <div class="border-l border-gray-100 px-2 py-3 text-center {{ $key === $todayKey ? 'bg-primary-50' : 'bg-gray-50' }}">
                                <p class="text-[11px] font-bold uppercase tracking-wider {{ $key === $todayKey ? 'text-primary-700' : 'text-gray-500' }}">{{ $label }}</p>
                                <p class="text-[11px] font-medium {{ $key === $todayKey ? 'text-primary-600' : 'text-gray-400' }}">{{ $weekDates[$key] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid" style="grid-template-columns: 64px repeat(7, minmax(0, 1fr));">
                        <div class="schedule-canvas sticky left-0 z-20 border-r border-gray-100 bg-white">
                            @for($minutes = $timelineStart; $minutes <= $timelineEnd; $minutes += 30)
                                @php
                                    $timeLabel = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
                                    $labelTransform = $minutes === $timelineStart ? 'translateY(2px)' : ($minutes === $timelineEnd ? 'translateY(-100%)' : 'translateY(-50%)');
                                @endphp
                                <div class="absolute right-2 text-[10px] font-medium text-gray-400" style="top: {{ (($minutes - $timelineStart) / $timelineMinutes) * 100 }}%; transform: {{ $labelTransform }};">
                                    {{ $timeLabel }}
                                </div>
                            @endfor
                        </div>

                        @foreach($days as $key => $label)
                            <div class="schedule-canvas relative border-l border-gray-100 {{ $key === 'sabtu' || $key === 'minggu' ? 'bg-gray-50/40' : '' }}"
                                 style="background-image: linear-gradient(to bottom, rgba(15, 23, 42, 0.05) 1px, transparent 1px); background-size: 100% {{ (30 / $timelineMinutes) * 100 }}%;">
                            @foreach($slotsByDay[$key] as $slot)
                                @php
                                    $colors = $palette[$slot['subject']] ?? $fallback;
                                    $studentNames = collect($slot['students'])->pluck('name');
                                    $slotData = array_merge($slot, [
                                        'day' => $key,
                                        'day_label' => $label,
                                        'colors' => $colors,
                                    ]);
                                @endphp
                                <div class="schedule-slot group absolute cursor-pointer overflow-hidden rounded-xl border border-black/10 p-2 text-left text-white shadow-md transition hover:z-20 hover:shadow-xl"
                                     style="background-color: {{ $colors['hex'] }}; top: {{ $slot['top'] }}%; height: {{ $slot['height'] }}%; left: calc({{ $slot['lane'] * (100 / $slot['lane_count']) }}% + 3px); width: calc({{ 100 / $slot['lane_count'] }}% - 6px);"
                                     data-slot="{{ json_encode($slotData) }}"
                                     data-students="{{ $studentNames->join(', ') }}"
                                     tabindex="0"
                                     role="button"
                                     aria-label="Kelas {{ $slot['subject'] }} {{ $slot['start'] }} sampai {{ $slot['end'] }}">
                                    <p class="truncate text-[12px] font-bold leading-tight xl:text-[13px]">{{ $slot['subject'] }}</p>
                                    <p class="mt-0.5 inline-block max-w-full truncate border-b border-white/40 pb-0.5 text-[10px] font-semibold text-white/90">
                                        {{ $slot['start'] }} - {{ $slot['end'] }}
                                    </p>
                                    @if($studentNames->isNotEmpty())
                                        <ol class="mt-1 space-y-0.5 overflow-hidden pr-1 text-[12px] font-semibold leading-[14px] text-white/95"
                                            style="max-height: calc(100% - 36px);"
                                            title="{{ $studentNames->join(', ') }}">
                                            @foreach($studentNames as $index => $studentName)
                                                <li class="flex gap-1">
                                                    <span class="shrink-0 tabular-nums text-white/70">{{ $index + 1 }}.</span>
                                                    <span class="min-w-0 break-words">{{ $studentName }}</span>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @endif
                                    <button type="button"
                                            data-add-student
                                            class="absolute bottom-1 right-1 flex h-5 w-5 items-center justify-center rounded-full bg-white/25 text-white opacity-0 transition hover:bg-white/40 focus:opacity-100 group-hover:opacity-100"
                                            aria-label="Tambah anak ke kelas ini">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </button>
                                </div>
                            @endforeach

                            @if($slotsByDay[$key]->isEmpty())
                                <div class="absolute inset-x-2 top-4 rounded-xl border border-dashed border-gray-300 bg-white/90 px-2 py-2 text-center text-[10px] font-medium text-gray-400">
                                    Kosong
                                </div>
                            @endif
                        </div>
                    @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile day tabs + stacked cards --}}
    <div class="lg:hidden">
        <div class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1">
            @foreach($days as $key => $label)
                <button type="button"
                        data-day-tab="{{ $key }}"
                        class="day-tab flex min-w-[72px] shrink-0 flex-col items-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-center transition {{ $activeDay === $key ? 'is-active' : '' }}">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-gray-400">{{ $label }}</span>
                    <span class="text-sm font-extrabold text-gray-900">{{ $weekDates[$key] }}</span>
                    <span class="day-count mt-0.5 rounded-full bg-gray-100 px-2 text-[10px] font-bold text-gray-500">{{ $slotsByDay[$key]->count() }}</span>
                </button>
            @endforeach
        </div>

        @foreach($days as $key => $label)
            <div data-day-panel="{{ $key }}" class="{{ $activeDay === $key ? '' : 'hidden' }} space-y-3">
                @forelse($slotsByDay[$key] as $slot)
                    @php
                        $colors = $palette[$slot['subject']] ?? $fallback;
                        $slotData = array_merge($slot, [
                            'day' => $key,
                            'day_label' => $label,
                            'colors' => $colors,
                        ]);
                    @endphp
                    <div class="schedule-slot relative cursor-pointer overflow-hidden rounded-2xl p-4 text-white shadow-md transition active:scale-[0.99]"
                         style="background-color: {{ $colors['hex'] }};"
                         data-slot="{{ json_encode($slotData) }}"
                         tabindex="0"
                         role="button"
                         aria-label="Kelas {{ $slot['subject'] }} {{ $slot['start'] }} sampai {{ $slot['end'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">{{ $slot['subject'] }}</p>
                                <p class="mt-1 text-xs font-semibold text-white/85">{{ $slot['start'] }} - {{ $slot['end'] }}</p>
                            </div>
                            <button type="button"
                                    data-add-student
                                    class="shrink-0 rounded-lg bg-white/20 px-2.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-white/30">
                                + Anak
                            </button>
                        </div>
                        @if(count($slot['students']) > 0)
                            <ol class="mt-3 space-y-1 border-t border-white/15 pt-2">
                                @foreach($slot['students'] as $index => $student)
                                    <li class="flex gap-2 text-[13px] font-semibold text-white/95">
                                        <span class="w-4 shrink-0 text-right tabular-nums text-white/70">{{ $index + 1 }}.</span>
                                        <span class="min-w-0 break-words">{{ $student['name'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-200 bg-white p-6 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-gray-50 text-gray-300">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-700">Belum ada jadwal di hari ini.</p>
                        <p class="mt-1 text-xs text-gray-400">Tambahkan kelas pertama untuk {{ $label }}.</p>
                        <button type="button"
                                data-empty-add
                                data-day="{{ $key }}"
                                class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-primary-50 px-3.5 py-2 text-xs font-bold text-primary-700 transition hover:bg-primary-100">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Tambah Jadwal
                        </button>
                    </div>
                @endforelse
            </div>
        @endforeach

        <p class="mt-4 text-center text-[11px] text-gray-400">Ketuk kartu untuk melihat siswa, memindahkan hari/jam, atau menghapus kelas.</p>
    </div>

    {{-- Add student modal --}}
    <div id="add-student-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="add-student-title">
        <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm" data-close-modal></div>
        <div class="absolute inset-x-0 bottom-0 max-h-[92vh] overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:inset-x-auto sm:bottom-auto sm:left-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-3xl">
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-gray-200 sm:hidden"></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="add-student-title" class="text-lg font-bold text-gray-900">Tambah Anak</h3>
                    <p id="add-context" class="mt-0.5 text-sm text-gray-500">Pilih siswa untuk kelas ini.</p>
                </div>
                <button type="button" data-close-modal class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div id="add-subject-chip" class="mt-3 hidden inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold"></div>

            <form id="add-student-form" method="POST" action="{{ route('schedules.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="day_of_week" id="add-day">
                <input type="hidden" name="start_time" id="add-start">

                <div>
                    <label for="add-student-select" class="mb-2 block text-sm font-semibold text-gray-700">Pilih Siswa</label>
                    <select name="student_id" id="add-student-select" required
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:border-primary-500 focus:ring-primary-500">
                    </select>
                </div>

                <p id="add-empty" class="hidden rounded-xl border border-warning-100 bg-warning-50 px-3 py-2.5 text-xs font-medium text-warning-700">
                    Semua siswa untuk mapel ini sudah ada di kelas. Tambahkan siswa baru di menu Data Siswa.
                </p>

                <button type="submit" id="add-submit"
                        class="w-full rounded-xl bg-primary-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-primary-500/25 transition hover:bg-primary-700 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-40">
                    Tambahkan ke Kelas
                </button>
            </form>
        </div>
    </div>

    {{-- Slot detail modal --}}
    <div id="slot-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="slot-subject">
        <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm" data-close-modal></div>
        <div class="absolute inset-x-0 bottom-0 max-h-[94vh] overflow-y-auto rounded-t-3xl bg-white shadow-2xl sm:inset-x-auto sm:bottom-auto sm:left-1/2 sm:top-1/2 sm:w-full sm:max-w-md sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-3xl">
            <div id="slot-header" class="px-5 py-4 text-white" style="background-color: #4c6ef5;">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 id="slot-subject" class="truncate text-lg font-bold"></h3>
                        <p id="slot-time" class="mt-0.5 text-sm font-medium text-white/85"></p>
                    </div>
                    <button type="button" data-close-modal class="rounded-lg bg-white/15 p-2 text-white transition hover:bg-white/25" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-sm font-bold text-gray-900">
                            Daftar Siswa <span id="slot-count" class="font-semibold text-gray-400"></span>
                        </h4>
                        <button type="button" id="slot-add-btn"
                                class="rounded-lg bg-primary-50 px-3 py-1.5 text-xs font-bold text-primary-700 transition hover:bg-primary-100">
                            + Tambah Anak
                        </button>
                    </div>
                    <ul id="slot-students" class="mt-3 space-y-2"></ul>
                </div>

                <form id="slot-move-form" method="POST" action="{{ route('schedules.slot.update') }}" class="space-y-3 rounded-2xl border border-gray-100 bg-gray-50/60 p-4">
                    @csrf
                    @method('PUT')
                    <div id="slot-move-ids"></div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Pindah Hari / Jam</p>
                    <div class="grid grid-cols-2 gap-2">
                        <select name="day_of_week" id="slot-day"
                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @foreach($days as $dayKey => $dayLabel)
                                <option value="{{ $dayKey }}">{{ $dayLabel }}</option>
                            @endforeach
                        </select>
                        <select name="start_time" id="slot-start"
                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm focus:border-primary-500 focus:ring-primary-500">
                            @foreach($timeSlots as $timeSlot)
                                <option value="{{ $timeSlot }}">{{ $timeSlot }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-[11px] text-gray-400">Jam selesai mengikuti durasi mata pelajaran.</p>
                    <button type="submit"
                            class="w-full rounded-xl bg-primary-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-primary-700">
                        Simpan Perpindahan
                    </button>
                </form>

                <form id="slot-delete-form" method="POST" action="{{ route('schedules.slot.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <div id="slot-delete-ids"></div>
                    <button type="submit"
                            onclick="return confirm('Hapus seluruh kelas ini? Semua siswa di dalamnya akan dilepas dari jadwal.')"
                            class="w-full rounded-xl bg-danger-50 px-4 py-3 text-sm font-bold text-danger-600 transition hover:bg-danger-100">
                        Hapus Kelas Ini
                    </button>
                </form>
            </div>
        </div>
    </div>

    <style>
        .schedule-scroll {
            height: clamp(420px, calc(100vh - 13rem), 860px);
            scrollbar-gutter: stable;
        }
        .schedule-canvas {
            height: 1000px;
        }
        .schedule-slot {
            background-color: #4c6ef5;
        }
        .schedule-slot:hover {
            filter: brightness(0.94);
        }
        .day-tab.is-active {
            background-color: var(--color-primary-600);
            border-color: var(--color-primary-600);
        }
        .day-tab.is-active span {
            color: #ffffff;
        }
        .day-tab.is-active .day-count {
            background-color: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
    </style>
@endsection

@push('scripts')
    <script>
        const fallbackColors = @json($fallback);
        const dayLabels = @json($days);
        const studentOptions = @json($studentOptions);
        const csrfToken = document.getElementById('page-csrf').value;

        const addModal = document.getElementById('add-student-modal');
        const slotModal = document.getElementById('slot-modal');
        const addStudentSelect = document.getElementById('add-student-select');
        const addSubmit = document.getElementById('add-submit');
        const addEmpty = document.getElementById('add-empty');
        const addContext = document.getElementById('add-context');
        const addSubjectChip = document.getElementById('add-subject-chip');

        let activeSlot = null;

        function openModal(modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeModal(modal) {
            modal.classList.add('hidden');

            if (addModal.classList.contains('hidden') && slotModal.classList.contains('hidden')) {
                document.body.classList.remove('overflow-hidden');
            }
        }

        function closeAllModals() {
            closeModal(addModal);
            closeModal(slotModal);
        }

        document.querySelectorAll('[data-close-modal]').forEach((element) => {
            element.addEventListener('click', closeAllModals);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeAllModals();
            }
        });

        function scheduleHomeUrl(scheduleId) {
            return `{{ url('/schedules') }}/${scheduleId}`;
        }

        function fillHiddenIds(containerId, ids) {
            const container = document.getElementById(containerId);
            container.innerHTML = '';

            ids.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'schedule_ids[]';
                input.value = id;
                container.appendChild(input);
            });
        }

        function renderSlotStudents(slot) {
            const list = document.getElementById('slot-students');
            list.innerHTML = '';

            slot.students.forEach((student) => {
                const item = document.createElement('li');
                item.className = 'flex items-center gap-3 rounded-xl border border-gray-100 bg-white px-3 py-2.5';

                const avatar = document.createElement('span');
                avatar.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-600';
                avatar.textContent = student.name.trim().charAt(0).toUpperCase();

                const name = document.createElement('span');
                name.className = 'min-w-0 flex-1 truncate text-sm font-semibold text-gray-800';
                name.textContent = student.name;

                const removeForm = document.createElement('form');
                removeForm.method = 'POST';
                removeForm.action = scheduleHomeUrl(student.schedule_id);
                removeForm.onsubmit = () => confirm(`Hapus ${student.name} dari kelas ini?`);

                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';

                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = csrfToken;

                const removeButton = document.createElement('button');
                removeButton.type = 'submit';
                removeButton.className = 'rounded-lg p-2 text-gray-300 transition hover:bg-danger-50 hover:text-danger-500';
                removeButton.setAttribute('aria-label', `Hapus ${student.name} dari kelas`);
                removeButton.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';

                removeForm.append(methodInput, tokenInput, removeButton);
                item.append(avatar, name, removeForm);
                list.appendChild(item);
            });
        }

        function openSlot(slot) {
            activeSlot = slot;

            const header = document.getElementById('slot-header');
            header.className = 'px-5 py-4 text-white';
            header.style.backgroundColor = slot.colors?.hex ?? '#4c6ef5';

            document.getElementById('slot-subject').textContent = slot.subject ?? 'Kelas';
            document.getElementById('slot-time').textContent = `${slot.day_label ?? ''}, ${slot.start} - ${slot.end}`;
            document.getElementById('slot-count').textContent = `(${slot.students.length})`;

            renderSlotStudents(slot);

            const daySelect = document.getElementById('slot-day');
            daySelect.value = slot.day;

            const startSelect = document.getElementById('slot-start');
            if (![...startSelect.options].some((option) => option.value === slot.start)) {
                startSelect.add(new Option(slot.start, slot.start));
            }

            Array.from(startSelect.options).forEach((option) => {
                if (!option.value) {
                    return;
                }

                const [hours, minutes] = option.value.split(':').map(Number);
                const allowed = hours * 60 + minutes + (slot.duration ?? 90) <= 16 * 60 + 30;

                option.hidden = !allowed;
                option.disabled = !allowed;
            });

            startSelect.value = slot.start;

            fillHiddenIds('slot-move-ids', slot.ids);
            fillHiddenIds('slot-delete-ids', slot.ids);

            openModal(slotModal);
        }

        function openAdd(slot) {
            activeSlot = slot;

            document.getElementById('add-day').value = slot.day;
            document.getElementById('add-start').value = slot.start;

            addContext.textContent = slot.subject
                ? `${slot.subject} · ${slot.day_label ?? ''}, ${slot.start} - ${slot.end}`
                : `${slot.day_label ?? ''}, mulai ${slot.start}`;

            if (slot.subject) {
                addSubjectChip.className = 'mt-3 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold';
                addSubjectChip.style.backgroundColor = slot.colors?.soft_hex ?? '#f0f4ff';
                addSubjectChip.style.color = slot.colors?.text_hex ?? '#4263eb';
                addSubjectChip.style.borderColor = slot.colors?.border_hex ?? '#bac8ff';
                addSubjectChip.textContent = slot.subject;
                addSubjectChip.classList.remove('hidden');
            } else {
                addSubjectChip.classList.add('hidden');
            }

            const takenStudentIds = new Set((slot.students ?? []).map((student) => Number(student.id)));
            const availableStudents = studentOptions.filter((student) => {
                const matchesSubject = slot.subject_id ? student.subject_id === slot.subject_id : true;

                return matchesSubject && !takenStudentIds.has(Number(student.id));
            });

            addStudentSelect.innerHTML = '';

            availableStudents.forEach((student) => {
                const option = document.createElement('option');
                option.value = student.id;
                option.textContent = slot.subject_id ? student.name : `${student.name} — ${student.subject}`;
                addStudentSelect.appendChild(option);
            });

            const hasStudents = availableStudents.length > 0;
            addStudentSelect.disabled = !hasStudents;
            addSubmit.disabled = !hasStudents;
            addEmpty.classList.toggle('hidden', hasStudents);

            if (!hasStudents) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'Tidak ada siswa tersedia';
                addStudentSelect.appendChild(option);
            }

            openModal(addModal);
        }

        document.querySelectorAll('.schedule-slot').forEach((card) => {
            let slot;

            try {
                slot = JSON.parse(card.dataset.slot);
            } catch (error) {
                return;
            }

            card.addEventListener('click', () => openSlot(slot));
            card.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openSlot(slot);
                }
            });

            const addButton = card.querySelector('[data-add-student]');
            if (addButton) {
                addButton.addEventListener('click', (event) => {
                    event.stopPropagation();
                    openAdd(slot);
                });
            }
        });

        document.querySelectorAll('[data-empty-add]').forEach((button) => {
            button.addEventListener('click', () => {
                const day = button.dataset.day;

                openAdd({
                    day,
                    day_label: dayLabels[day] ?? day,
                    start: '08:00',
                    end: '',
                    subject_id: null,
                    subject: null,
                    students: [],
                    ids: [],
                    colors: fallbackColors,
                });
            });
        });

        document.getElementById('slot-add-btn').addEventListener('click', () => {
            if (!activeSlot) {
                return;
            }

            const slot = activeSlot;
            closeModal(slotModal);
            openAdd(slot);
        });

        const dayTabs = document.querySelectorAll('[data-day-tab]');
        const dayPanels = document.querySelectorAll('[data-day-panel]');

        dayTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const day = tab.dataset.dayTab;

                dayTabs.forEach((item) => item.classList.toggle('is-active', item.dataset.dayTab === day));
                dayPanels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.dayPanel !== day));
            });
        });
    </script>
@endpush
