@extends('layouts.app')

@section('title', 'Bank Soal Disetujui - Guru RoboMath')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col gap-5 rounded-[2rem] bg-gradient-to-r from-violet-700 via-purple-700 to-indigo-600 px-6 py-7 text-white shadow-sm md:flex-row md:items-center md:justify-between md:px-9">
        <div>
            <p class="text-xs font-black uppercase tracking-widest text-violet-200">Bank soal admin</p>
            <h1 class="text-3xl font-black tracking-tight md:text-4xl">Soal yang sudah disetujui</h1>
            <p class="mt-2 text-sm font-semibold text-violet-100">Daftar soal pilihan ganda aktif yang dapat digunakan pada topik materi kelas.</p>
        </div>
        <a href="{{ route('guru.classes.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-black text-slate-900 shadow transition hover:bg-slate-50">
            <span class="text-lg leading-none">+</span>
            Buat kelas
        </a>
    </div>

    <div class="grid grid-cols-1 divide-y divide-slate-100 rounded-[1.7rem] border border-slate-200 bg-white px-5 shadow-sm md:grid-cols-3 md:divide-x md:divide-y-0 md:px-2">
        <div class="px-4 py-4 md:px-6">
            <p class="text-[11px] font-black uppercase tracking-widest text-slate-500">Soal ditemukan</p>
            <p class="mt-1 text-2xl font-black text-violet-700 sm:text-3xl">{{ $stats['total'] }}</p>
        </div>
        <div class="px-4 py-4 md:px-6">
            <p class="text-[11px] font-black uppercase tracking-widest text-slate-500">Soal mudah</p>
            <p class="mt-1 text-2xl font-black text-blue-700 sm:text-3xl">{{ $stats['mudah'] }}</p>
        </div>
        <div class="px-4 py-4 md:px-6">
            <p class="text-[11px] font-black uppercase tracking-widest text-slate-500">Soal sulit</p>
            <p class="mt-1 text-2xl font-black text-red-700 sm:text-3xl">{{ $stats['sulit'] }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('guru.bank-soal.index') }}"
          class="grid grid-cols-1 gap-3 rounded-[1.7rem] border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-3">
        <div>
            <label for="search" class="mb-1.5 block text-xs font-bold text-slate-600">Cari soal</label>
            <input id="search" name="search" value="{{ $search }}" placeholder="Kata pada soal atau jawaban..."
                   class="w-full rounded-full border border-[#E8E1D5] bg-[#FAF8F4] px-4 py-2.5 text-sm font-medium outline-none focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                   @keyup.debounce.500ms="$el.form.requestSubmit()">
        </div>
        <div>
            <label for="topic_id" class="mb-1.5 block text-xs font-bold text-slate-600">Topik</label>
            <select id="topic_id" name="topic_id" onchange="this.form.requestSubmit()" class="w-full rounded-full border border-[#E8E1D5] bg-[#FAF8F4] px-4 py-2.5 text-sm font-semibold text-slate-700 outline-none focus:border-violet-400">
                <option value="">Semua topik</option>
                @foreach($topics as $topic)
                    <option value="{{ $topic->id }}" {{ (int) $topicFilter === $topic->id ? 'selected' : '' }}>
                        Kelas {{ $topic->kelas_level }} - {{ $topic->title }} ({{ $topic->quizzes_count }} soal)
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="difficulty" class="mb-1.5 block text-xs font-bold text-slate-600">Kesulitan</label>
            <select id="difficulty" name="difficulty" onchange="this.form.requestSubmit()" class="w-full rounded-full border border-[#E8E1D5] bg-[#FAF8F4] px-4 py-2.5 text-sm font-semibold text-slate-700 outline-none focus:border-violet-400">
                <option value="">Semua tingkat</option>
                @foreach(['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'] as $value => $label)
                    <option value="{{ $value }}" {{ $difficultyFilter === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="overflow-hidden rounded-[1.7rem] border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#F7F5FF] px-5 py-4">
            <h2 class="font-black text-slate-800">Daftar soal</h2>
            <div class="flex items-center gap-2">
                @if($topicFilter || $difficultyFilter || $search !== '')
                    <a href="{{ route('guru.bank-soal.index') }}" class="text-xs font-black text-violet-700 hover:text-violet-900">Reset filter</a>
                @endif
                <span class="rounded-full border border-violet-100 bg-white px-3 py-1 text-xs font-black text-violet-700">
                    {{ $quizzes->total() }} soal
                </span>
            </div>
        </div>

        @if($quizzes->isEmpty())
            <div class="p-12 text-center">
                <p class="font-black text-slate-700">Belum ada soal yang sesuai</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah filter atau tunggu admin menyetujui soal baru.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                <thead class="border-b border-slate-100 bg-white">
                    <tr class="text-[11px] font-black uppercase tracking-wider text-slate-500">
                            <th class="w-14 px-5 py-3 text-center">No</th>
                            <th class="px-4 py-3">Soal</th>
                            <th class="px-4 py-3">Topik</th>
                            <th class="px-4 py-3">Tipe</th>
                            <th class="px-4 py-3">Tingkat</th>
                            <th class="px-4 py-3">Poin</th>
                            <th class="px-5 py-3 text-center">Kunci</th>
                            <th class="px-5 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($quizzes as $index => $quiz)
                            <tr class="align-middle border-t border-slate-100 transition hover:bg-violet-50/30">
                                <td class="px-5 py-4 text-center text-xs font-black text-slate-400">
                                    {{ $quizzes->firstItem() + $index }}
                                </td>
                                <td class="max-w-xs px-4 py-4">
                                    <p class="line-clamp-2 text-xs font-black leading-relaxed text-slate-900">{{ strip_tags($quiz->question) }}</p>
                                    <p class="mt-1 text-[11px] font-semibold text-slate-400">
                                        {{ is_array($quiz->options) ? count($quiz->options) : 0 }} pilihan jawaban
                                        @if($quiz->explanation) · ada pembahasan @endif
                                    </p>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="text-xs font-black text-slate-800">{{ $quiz->topic->title ?? '-' }}</p>
                                    <p class="mt-1 text-[11px] font-bold text-slate-400">Kelas {{ $quiz->topic->kelas_level ?? '-' }} SD</p>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-black uppercase text-slate-600">
                                        Pilihan ganda
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-black uppercase {{ $quiz->difficulty === 'mudah' ? 'bg-emerald-100 text-emerald-800' : ($quiz->difficulty === 'sedang' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                        {{ ucfirst($quiz->difficulty) }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-xs font-black text-violet-700">{{ $quiz->points }} poin</span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-xl bg-violet-100 px-2 text-xs font-black text-violet-800">
                                        {{ $quiz->correct_answer }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <a href="{{ route('guru.bank-soal.show', $quiz) }}"
                                       title="Lihat detail soal"
                                       class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-violet-300 hover:bg-violet-50 hover:text-violet-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs font-semibold text-slate-500">
                    @if($quizzes->total() > 0)
                        Menampilkan {{ $quizzes->firstItem() }}–{{ $quizzes->lastItem() }} dari {{ $quizzes->total() }} soal
                    @else
                        Menampilkan 0 soal
                    @endif
                </p>
                <div class="flex items-center justify-end gap-2">
                    @if($quizzes->onFirstPage())
                        <span class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-300" aria-disabled="true">&lsaquo;</span>
                    @else
                        <a href="{{ $quizzes->previousPageUrl() }}" class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-50" aria-label="Halaman sebelumnya">&lsaquo;</a>
                    @endif
                    <span class="flex h-9 min-w-9 items-center justify-center rounded-full bg-slate-900 px-3 text-xs font-black text-white">{{ $quizzes->currentPage() }}</span>
                    @if($quizzes->hasMorePages())
                        <a href="{{ $quizzes->nextPageUrl() }}" class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-50" aria-label="Halaman berikutnya">&rsaquo;</a>
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-300" aria-disabled="true">&rsaquo;</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
