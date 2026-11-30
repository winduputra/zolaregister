@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    <div class="mb-5 lg:mb-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl lg:text-2xl font-bold text-gray-900">Data Siswa</h2>
            <p class="text-gray-500 mt-0.5 text-sm lg:text-[15px]">Kelola data siswa dan mata pelajaran yang diambil.</p>
        </div>
        <a href="{{ route('students.create') }}"
           class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-primary-600 text-white text-sm font-semibold shadow-md shadow-primary-500/20 hover:bg-primary-700 active:scale-[0.98] transition-all duration-200 w-full sm:w-auto shrink-0 whitespace-nowrap">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah<span class="hidden sm:inline"> Siswa</span>
        </a>
    </div>

    {{-- Desktop table --}}
    <div class="hidden md:block bg-white rounded-xl lg:rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50">
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider w-16">No</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama Siswa</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Mata Pelajaran</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($students as $index => $student)
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-6 py-4 text-sm text-gray-400">{{ $students->firstItem() + $index }}</td>
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-gray-900">{{ $student->name }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($student->subjects as $subject)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-primary-50 text-primary-700 text-xs font-bold">{{ $subject->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('students.edit', $student) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-primary-50 text-primary-600 text-sm font-bold hover:bg-primary-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('students.destroy', $student) }}"
                                          onsubmit="return confirm('Hapus data siswa ini? Jadwal terkait juga akan terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-danger-50 text-danger-600 text-sm font-bold hover:bg-danger-100 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-16 h-16 rounded-2xl bg-gray-50 flex items-center justify-center">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </div>
                                    <p class="text-gray-400 text-sm font-medium">Belum ada data siswa.</p>
                                    <a href="{{ route('students.create') }}" class="text-primary-600 text-sm font-bold hover:underline">Tambah siswa pertama</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile cards --}}
    <div class="md:hidden space-y-3">
        @forelse($students as $index => $student)
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gray-50 text-xs font-bold text-gray-400">
                        {{ $students->firstItem() + $index }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[15px] font-bold text-gray-900 break-words">{{ $student->name }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @forelse($student->subjects as $subject)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-primary-50 text-primary-700 text-xs font-bold">{{ $subject->name }}</span>
                            @empty
                                <span class="text-xs font-medium text-gray-400">Belum ada mata pelajaran</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex gap-2 border-t border-gray-50 pt-3">
                    <a href="{{ route('students.edit', $student) }}"
                       class="inline-flex flex-1 items-center justify-center gap-1.5 px-3 py-2.5 rounded-lg bg-primary-50 text-primary-600 text-sm font-bold hover:bg-primary-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </a>
                    <form method="POST" action="{{ route('students.destroy', $student) }}" class="flex-1"
                          onsubmit="return confirm('Hapus data siswa ini? Jadwal terkait juga akan terhapus.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-1.5 px-3 py-2.5 rounded-lg bg-danger-50 text-danger-600 text-sm font-bold hover:bg-danger-100 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-12 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-50">
                    <svg class="h-7 w-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <p class="mt-3 text-sm font-medium text-gray-400">Belum ada data siswa.</p>
                <a href="{{ route('students.create') }}" class="mt-1 inline-block text-sm font-bold text-primary-600 hover:underline">Tambah siswa pertama</a>
            </div>
        @endforelse
    </div>

    @if($students->hasPages())
        <div class="mt-5">
            {{ $students->links() }}
        </div>
    @endif
@endsection