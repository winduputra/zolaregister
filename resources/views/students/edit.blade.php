@extends('layouts.app')

@section('title', 'Edit Siswa')

@section('content')
    <div class="mb-5 lg:mb-8">
        <div class="flex items-center gap-2 text-sm text-gray-400 mb-2">
            <a href="{{ route('students.index') }}" class="hover:text-primary-600 transition-colors">Data Siswa</a>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="text-gray-600 font-medium">Edit</span>
        </div>
        <h2 class="text-xl lg:text-2xl font-bold text-gray-900">Edit Siswa</h2>
        <p class="text-gray-500 mt-0.5 text-sm lg:text-[15px]">Perbarui nama atau mata pelajaran siswa.</p>
    </div>

    <div class="max-w-2xl bg-white rounded-xl lg:rounded-2xl border border-gray-100 shadow-sm p-6 lg:p-8">
        <form method="POST" action="{{ route('students.update', $student) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">Nama Siswa</label>
                <input type="text" name="name" id="name" value="{{ old('name', $student->name) }}" placeholder="Contoh: Ahmad Fauzi" required
                       class="w-full px-4 py-3 rounded-xl border-gray-200 focus:border-primary-500 focus:ring-primary-500 transition-all duration-200 @error('name') border-danger-500 ring-danger-500 @enderror">
                @error('name')
                    <p class="mt-2 text-sm text-danger-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="subject_id" class="block text-sm font-semibold text-gray-700 mb-2">Mata Pelajaran</label>
                @php
                    $selectedSubjectId = old('subject_id', $student->subjects->first()?->id);
                @endphp
                <select name="subject_id" id="subject_id" required
                        class="w-full px-4 py-3 rounded-xl border-gray-200 focus:border-primary-500 focus:ring-primary-500 transition-all duration-200 @error('subject_id') border-danger-500 ring-danger-500 @enderror">
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ $selectedSubjectId == $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-gray-400">Satu siswa hanya mengambil satu mata pelajaran.</p>
                @error('subject_id')
                    <p class="mt-2 text-sm text-danger-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        class="flex-1 px-6 py-3.5 rounded-xl bg-primary-600 text-white font-bold shadow-lg shadow-primary-500/25 hover:bg-primary-700 active:scale-[0.99] transition-all duration-200">
                    Perbarui Siswa
                </button>
                <a href="{{ route('students.index') }}"
                   class="px-6 py-3.5 rounded-xl bg-gray-50 text-gray-600 font-bold hover:bg-gray-100 transition-colors text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection