@extends('layouts.app')

@section('title', 'Jadwal Kelas')

@section('content')
    <div class="mb-5 lg:mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl lg:text-2xl font-bold text-gray-900">Jadwal Kelas</h2>
            <p class="text-gray-500 mt-0.5 text-sm lg:text-[15px]">Atur jadwal satu minggu, otomatis berlaku untuk minggu-minggu berikutnya.</p>
        </div>
        <a href="{{ route('schedules.create') }}"
           class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-primary-600 text-white text-sm font-semibold shadow-md shadow-primary-500/20 hover:bg-primary-700 active:scale-[0.98] transition-all duration-200">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Jadwal
        </a>
    </div>

    <div class="mb-5 flex items-start gap-2.5 px-4 py-3 rounded-xl bg-primary-50/60 border border-primary-100 text-primary-700 text-sm">
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p>Cukup atur jadwal untuk satu minggu. Pola yang sama dipakai setiap minggu dan bisa diubah kapan saja.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-7 gap-4">
        @foreach($days as $key => $label)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-col">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-black text-gray-900">{{ $label }}</h3>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                        {{ ($schedules[$key] ?? collect())->count() }} kelas
                    </span>
                </div>
                <div class="space-y-2.5 flex-1">
                    @forelse($schedules[$key] ?? [] as $schedule)
                        <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-primary-700">{{ $schedule->time_range }}</span>
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('schedules.edit', $schedule) }}"
                                       class="p-1.5 rounded-lg text-gray-400 hover:text-primary-600 hover:bg-primary-50 transition-colors" title="Edit jadwal">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('schedules.destroy', $schedule) }}"
                                          onsubmit="return confirm('Hapus jadwal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="p-1.5 rounded-lg text-gray-400 hover:text-danger-500 hover:bg-danger-50 transition-colors" title="Hapus jadwal">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <p class="text-sm font-bold text-gray-900 mt-1.5 truncate">{{ $schedule->student->name }}</p>
                            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-md bg-primary-50 text-primary-700 text-[10px] font-bold">
                                {{ $schedule->subject->name }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 italic py-2">Belum ada jadwal.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endsection