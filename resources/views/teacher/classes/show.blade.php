@extends('layouts.app')

@section('title', $classRoom->name . ' - Guru RoboMath')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-5 rounded-[2rem] bg-[#007A4D] px-6 py-6 text-white shadow-sm lg:flex-row lg:items-center lg:justify-between lg:px-8">
        <div>
            <a href="{{ route('guru.classes.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-100 transition hover:text-white">
                <span aria-hidden="true">&larr;</span> Kembali ke Kelola Kelas
            </a>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="text-3xl font-black tracking-tight md:text-4xl">{{ $classRoom->name }}</h1>
                <span class="rounded-full bg-white px-4 py-1.5 text-xs font-black text-[#007A4D]">Kelas {{ $classRoom->kelas_level }} SD</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-[1.5rem] bg-white px-5 py-3 text-slate-900 shadow-sm sm:flex-nowrap">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">Kode gabung siswa</p>
                <p class="font-mono text-2xl font-black leading-tight tracking-[0.25em] text-emerald-700">{{ $classRoom->code }}</p>
            </div>
            <button type="button"
                onclick="navigator.clipboard.writeText('{{ $classRoom->code }}').then(() => { this.textContent = 'Tersalin!'; setTimeout(() => this.textContent = 'Salin kode', 1500); })"
                class="inline-flex items-center gap-2 rounded-full bg-slate-900 px-5 py-3 text-sm font-black text-white transition hover:bg-slate-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="9" y="9" width="13" height="13" rx="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                Salin kode
            </button>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 divide-y divide-[#F1E9DD] rounded-[1.7rem] border border-[#E8E1D5] bg-white px-5 shadow-sm md:grid-cols-3 md:divide-x md:divide-y-0 md:px-2">
        <div class="px-4 py-4 md:px-6">
            <p class="text-[11px] font-black uppercase tracking-widest text-slate-500">Siswa terdaftar</p>
            <p class="mt-1 text-4xl font-black text-blue-700">{{ $classRoom->students->count() }}</p>
        </div>
        <div class="px-4 py-4 md:px-6">
            <p class="text-[11px] font-black uppercase tracking-widest text-slate-500">Topik diajarkan</p>
            <p class="mt-1 text-4xl font-black text-emerald-700">{{ $topics->count() }}</p>
        </div>
        <div class="px-4 py-4 md:px-6">
            <p class="text-[11px] font-black uppercase tracking-widest text-amber-800">Soal AI menunggu review</p>
            <div class="mt-1 flex items-baseline gap-3">
                <p class="text-4xl font-black text-amber-700">{{ $pendingCount }}</p>
                <a href="{{ route('admin.ai-recommendations.index') }}" class="text-sm font-black text-amber-800 underline underline-offset-2 transition hover:text-amber-950">
                    Periksa sekarang
                </a>
            </div>
        </div>
    </div>

    {{-- Two-column: Topics + Students --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

        {{-- Left: Topik Pembelajaran --}}
        <div class="overflow-hidden rounded-[2rem] border border-[#E8E1D5] bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 bg-[#E9FBF3] px-5 py-4">
                <h2 class="text-lg font-black text-slate-900">Topik pembelajaran</h2>
                <a href="{{ route('guru.classes.create') }}"
                   class="inline-flex items-center gap-2 rounded-full bg-[#00845F] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                    <span class="text-base leading-none">+</span> Tambah topik
                </a>
            </div>

            <div class="space-y-3 p-4">
                @if($topics->isEmpty())
                    <p class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm font-semibold text-slate-400">Belum ada topik yang ditugaskan.</p>
                @else
                    @foreach($topics as $i => $topic)
                    <div class="flex items-center gap-3 rounded-[1.4rem] border border-[#F0E7D8] bg-[#FCFAF7] p-3.5">
                        <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-sm font-black text-rose-700">
                            {{ $i + 1 }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-black leading-snug text-slate-900">{{ $topic->title }}</p>
                            <p class="mt-1 text-xs font-semibold text-slate-500">Kelas {{ $topic->kelas_level }} · {{ $topic->quizzes_count }} soal disetujui</p>
                        </div>
                        <a href="{{ route('guru.bank-soal.index', ['topic_id' => $topic->id]) }}"
                           class="inline-flex flex-shrink-0 items-center justify-center rounded-full border-2 border-[#EEE5D6] bg-white px-4 py-2 text-xs font-black text-violet-700 transition hover:border-violet-200 hover:bg-violet-50">
                            Lihat soal
                        </a>
                    </div>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- Right: Siswa Terdaftar --}}
        <div class="overflow-hidden rounded-[2rem] border border-[#E8E1D5] bg-white shadow-sm">
            <div class="flex items-center justify-between bg-[#EFF6FF] px-5 py-4">
                <h2 class="text-lg font-black text-slate-900">Siswa terdaftar</h2>
                <span class="rounded-full bg-white px-3 py-1.5 text-xs font-black text-blue-700">{{ $classRoom->students->count() }} siswa</span>
            </div>

            <div class="space-y-3 p-4">
                @if($classRoom->students->isEmpty())
                    <div class="space-y-3 rounded-[1.4rem] border-2 border-dashed border-slate-200 p-8 text-center">
                        <p class="text-base font-black text-slate-700">Belum ada siswa yang bergabung</p>
                        <p class="text-sm text-slate-500">Bagikan kode kelas <span class="font-black text-amber-700">{{ $classRoom->code }}</span> agar siswa bisa masuk.</p>
                        <button type="button"
                            onclick="navigator.clipboard.writeText('{{ $classRoom->code }}').then(() => { this.textContent = 'Tersalin!'; setTimeout(() => this.textContent = 'Salin kode kelas', 1500); })"
                            class="rounded-full bg-slate-900 px-5 py-2.5 text-sm font-black text-white transition hover:bg-slate-700">
                            Salin kode kelas
                        </button>
                    </div>
                @else
                    @foreach($classRoom->students as $index => $student)
                    <div class="flex flex-col gap-3 rounded-[1.4rem] border border-[#F0E7D8] bg-[#FCFAF7] p-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-full bg-amber-500 text-xl font-black text-slate-950">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($student->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-base font-black text-slate-900">{{ $student->name }}</p>
                                <p class="truncate text-sm font-semibold text-slate-500">{{ $student->email }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                            <span class="inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-black text-amber-800">
                                <svg class="h-4 w-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3z"/>
                                </svg>
                                {{ number_format($student->total_score) }}
                            </span>
                            <a href="{{ route('guru.students.show', $student) }}"
                               class="rounded-full bg-slate-900 px-4 py-2.5 text-xs font-black text-white transition hover:bg-slate-700">
                                Lihat rapor
                            </a>
                        </div>
                    </div>
                    @endforeach
                @endif
            </div>
        </div>

    </div>

</div>
@endsection
