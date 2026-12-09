@extends('layouts.app')

@section('title', 'Detail Soal - Guru RoboMath')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col gap-5 rounded-[2rem] bg-gradient-to-r from-violet-700 via-purple-700 to-indigo-600 px-6 py-7 text-white shadow-sm md:flex-row md:items-center md:justify-between md:px-9">
        <div>
            <p class="text-xs font-black uppercase tracking-widest text-violet-200">Detail soal disetujui</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight">Soal Pilihan Ganda</h1>
        </div>
        <a href="{{ route('guru.bank-soal.index') }}"
           class="inline-flex h-10 items-center justify-center rounded-full bg-white/20 px-4 text-sm font-black text-white transition hover:bg-white/30">
            &larr; Kembali
        </a>
    </div>

    <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-6 py-4">
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black uppercase text-emerald-800">Disetujui Admin</span>
            <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase {{ $quiz->difficulty === 'mudah' ? 'bg-emerald-100 text-emerald-800' : ($quiz->difficulty === 'sedang' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                {{ ucfirst($quiz->difficulty) }}
            </span>
            <span class="ml-auto text-sm font-black text-violet-700">{{ $quiz->points }} poin</span>
        </div>

        <div class="space-y-6 p-6">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-slate-400">Topik</p>
                <p class="mt-1 text-base font-black text-slate-900">{{ $quiz->topic->title ?? '-' }}</p>
                <p class="text-xs font-bold text-slate-500">Kelas {{ $quiz->topic->kelas_level ?? '-' }} SD</p>
            </div>

            <div>
                <p class="text-xs font-black uppercase tracking-widest text-slate-400">Pertanyaan</p>
                <p class="mt-2 text-lg font-black leading-relaxed text-slate-900">{{ strip_tags($quiz->question) }}</p>
            </div>

            @if(! empty($quiz->options))
                <div>
                    <p class="mb-2 text-xs font-black uppercase tracking-widest text-slate-400">Pilihan jawaban</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach($quiz->options as $option)
                            <div class="rounded-xl border px-4 py-3 text-sm font-bold {{ $option == $quiz->correct_answer ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-slate-50 text-slate-700' }}">
                                {{ $option }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-2xl border border-blue-100 bg-blue-50 p-4">
                    <p class="text-[10px] font-black uppercase tracking-widest text-blue-500">Kunci jawaban</p>
                    <p class="mt-2 text-base font-black text-blue-900">{{ $quiz->correct_answer }}</p>
                </div>
                @if($quiz->explanation)
                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                        <p class="text-[10px] font-black uppercase tracking-widest text-amber-600">Pembahasan</p>
                        <p class="mt-2 text-sm font-semibold leading-relaxed text-amber-900">{{ $quiz->explanation }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
