@extends('layouts.admin')

@section('title', 'Review AI - RoboMath')

@section('content')
<div class="space-y-5 sm:space-y-6">
    <header class="flex flex-col gap-5 rounded-[28px] bg-[#2F6BEA] p-6 text-white shadow-[0_8px_20px_rgba(47,107,234,0.28)] sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div>
            <h1 class="text-2xl font-black tracking-tight sm:text-3xl">Review Konten AI</h1>
            <p class="mt-2 max-w-2xl text-xs font-medium leading-relaxed text-blue-50 sm:text-sm">
                Setujui topik lebih dulu. Soal di dalam topik baru bisa ditinjau setelah topiknya disetujui.
            </p>
        </div>
        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="min-w-0 rounded-2xl bg-white/15 px-3 py-2.5 sm:px-4">
                <p class="text-xl font-black leading-none sm:text-2xl">{{ $pendingTopicsCount }}</p>
                <p class="mt-1 text-[9px] font-bold uppercase tracking-wide text-blue-50 sm:text-[10px]">Topik menunggu</p>
            </div>
            <div class="min-w-0 rounded-2xl bg-white/15 px-3 py-2.5 sm:px-4">
                <p class="text-xl font-black leading-none sm:text-2xl">{{ $pendingQuizzesCount }}</p>
                <p class="mt-1 text-[9px] font-bold uppercase tracking-wide text-blue-50 sm:text-[10px]">Soal siap direview</p>
            </div>
            <div class="min-w-0 rounded-2xl bg-white/15 px-3 py-2.5 sm:px-4">
                <p class="text-xl font-black leading-none sm:text-2xl">{{ $approvedQuizzesCount }}</p>
                <p class="mt-1 text-[9px] font-bold uppercase tracking-wide text-blue-50 sm:text-[10px]">Soal disetujui</p>
            </div>
        </div>
    </header>

    <div class="flex items-center gap-3 rounded-full border border-slate-200 bg-white px-4 py-3 shadow-sm sm:px-6">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-black text-white">1</span>
        <div class="min-w-0">
            <p class="text-[10px] font-black uppercase tracking-wider text-blue-700">Tahap 1 · Aktif</p>
            <p class="text-sm font-bold text-slate-900">Setujui topik baru</p>
        </div>
        <span class="rounded-full bg-amber-100 px-3 py-1 text-[10px] font-bold text-amber-800">{{ $pendingTopicsCount }} menunggu</span>
        <span class="hidden h-0.5 min-w-8 flex-1 bg-blue-100 sm:block"></span>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-slate-300 text-sm font-bold text-slate-400">2</span>
        <div class="hidden min-w-0 sm:block">
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Tahap 2 · Menyusul</p>
            <p class="text-sm font-bold text-slate-500">Review soal per topik</p>
        </div>
    </div>

    <section class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-lg font-black text-slate-900">Topik baru yang menunggu persetujuan</h2>
                <p class="mt-1 text-xs text-slate-500">Setujui topik untuk membuka halaman review soal khusus topik tersebut.</p>
            </div>
            <form action="{{ route('admin.ai-recommendations.index') }}" method="GET" class="flex w-full gap-2 sm:max-w-xs">
                <label for="topic-search" class="sr-only">Cari topik</label>
                <input id="topic-search" type="search" name="q" value="{{ $topicSearch }}"
                       placeholder="Cari topik"
                       class="min-w-0 flex-1 rounded-full border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-700 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                <button type="submit" class="rounded-full bg-blue-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-blue-700">
                    Cari
                </button>
            </form>
        </div>

        @if($pendingTopics->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <p class="text-sm font-bold text-slate-800">
                    {{ $topicSearch ? 'Topik tidak ditemukan.' : 'Tidak ada topik baru yang menunggu.' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Topik yang disetujui akan muncul pada tahap review soal.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($pendingTopics as $topic)
                    @php
                        $topicStats = $quizStatsByTopic[$topic->id] ?? ['pending' => 0, 'approved' => 0, 'rejected' => 0];
                    @endphp
                    <article class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[10px] font-bold text-blue-700">
                                Kelas {{ $topic->kelas_level }} SD
                            </span>
                            <span class="rounded-full bg-violet-100 px-2.5 py-1 text-[10px] font-bold text-violet-700">
                                {{ $topic->category_label }}
                            </span>
                        </div>

                        <div class="min-h-12">
                            <h3 class="break-words text-sm font-black leading-snug text-slate-900">{{ $topic->title }}</h3>
                            @if($topic->description)
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500">{{ $topic->description }}</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-xl border border-amber-100 bg-amber-50 px-3 py-2">
                                <p class="text-[9px] font-black uppercase tracking-wide text-amber-800">Menunggu</p>
                                <p class="mt-0.5 text-sm font-black text-amber-700">{{ $topicStats['pending'] }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2">
                                <p class="text-[9px] font-black uppercase tracking-wide text-emerald-800">Disetujui</p>
                                <p class="mt-0.5 text-sm font-black text-emerald-700">{{ $topicStats['approved'] }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-100 bg-rose-50 px-3 py-2">
                                <p class="text-[9px] font-black uppercase tracking-wide text-rose-800">Ditolak</p>
                                <p class="mt-0.5 text-sm font-black text-rose-700">{{ $topicStats['rejected'] }}</p>
                            </div>
                        </div>

                        <div class="mt-auto flex items-center gap-2">
                            <form action="{{ route('admin.ai-recommendations.topics.approve', $topic) }}" method="POST" class="min-w-0 flex-1">
                                @csrf
                                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-full bg-emerald-700 px-3 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                                    <span aria-hidden="true">✓</span>
                                    Setujui topik &amp; lihat soal
                                </button>
                            </form>
                            <form action="{{ route('admin.ai-recommendations.topics.reject', $topic) }}" method="POST"
                                  onsubmit="return confirm('Tolak topik ini beserta semua soal yang masih menunggu?');">
                                @csrf
                                <button type="submit" class="rounded-full border border-rose-200 px-4 py-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-50">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="flex flex-col gap-3 pt-1 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                <p>Menampilkan {{ $pendingTopics->firstItem() }}–{{ $pendingTopics->lastItem() }} dari {{ $pendingTopics->total() }} topik</p>
                <div>{{ $pendingTopics->withQueryString()->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection
