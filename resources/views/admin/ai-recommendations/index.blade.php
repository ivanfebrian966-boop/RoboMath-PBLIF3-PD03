@extends('layouts.admin')

@section('title', 'Review AI - RoboMath')

@section('content')
<div class="space-y-3">
    <header class="flex flex-col gap-4 rounded-[24px] bg-[#2F6BEA] px-5 py-5 text-white shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="max-w-xl">
            <h1 class="text-2xl font-black tracking-tight sm:text-[28px]">Review Konten AI</h1>
            <p class="mt-1.5 text-[11px] font-medium leading-relaxed text-blue-50 sm:text-xs">
                Setujui atau tolak soal buatan AI satu per satu sebelum tampil ke siswa.
            </p>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:w-[340px] sm:shrink-0">
            <div class="rounded-2xl bg-[#1D4ED8]/75 px-3 py-2.5">
                <p class="text-xl font-black leading-none sm:text-2xl">{{ $pendingQuizzesCount }}</p>
                <p class="mt-1 text-[8px] font-black uppercase leading-tight tracking-wide text-blue-50 sm:text-[9px]">Menunggu review</p>
            </div>
            <div class="rounded-2xl bg-[#1D4ED8]/75 px-3 py-2.5">
                <p class="text-xl font-black leading-none sm:text-2xl">{{ $approvedQuizzesCount }}</p>
                <p class="mt-1 text-[8px] font-black uppercase leading-tight tracking-wide text-blue-50 sm:text-[9px]">Disetujui</p>
            </div>
            <div class="rounded-2xl bg-[#1D4ED8]/75 px-3 py-2.5">
                <p class="text-xl font-black leading-none sm:text-2xl">{{ $rejectedQuizzesCount }}</p>
                <p class="mt-1 text-[8px] font-black uppercase leading-tight tracking-wide text-blue-50 sm:text-[9px]">Ditolak</p>
            </div>
        </div>
    </header>

    <div class="flex min-h-5 items-center gap-2 px-1 text-[10px] font-semibold sm:text-[11px]">
        @if($pendingTopicsCount === 0)
            <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white" aria-hidden="true">✓</span>
            <p class="text-slate-500">Tidak ada topik baru yang menunggu persetujuan.</p>
        @else
            <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white" aria-hidden="true">!</span>
            <p class="text-amber-800">{{ $pendingTopicsCount }} topik baru menunggu persetujuan. Buka tab Perlu ditinjau untuk memprosesnya.</p>
        @endif
    </div>

    <section class="space-y-3">
        <div class="flex flex-col gap-2 xl:flex-row xl:items-center xl:justify-between">
            <nav class="flex flex-wrap items-center gap-1.5" aria-label="Filter antrean Review AI">
                @foreach([
                    'pending' => 'Perlu ditinjau',
                    'history' => 'Riwayat',
                    'all' => 'Semua',
                ] as $filter => $label)
                    <a href="{{ route('admin.ai-recommendations.index', ['filter' => $filter, 'q' => $topicSearch, 'kelas' => $classFilter]) }}"
                       @if($queueFilter === $filter) aria-current="page" @endif
                       class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-[10px] font-black transition sm:text-[11px] {{ $queueFilter === $filter ? 'border-[#2F6BEA] bg-[#2F6BEA] text-white shadow-sm' : 'border-[#E8DDCB] bg-white text-slate-700 hover:bg-[#FFFAF1]' }}">
                        {{ $label }}
                        <span class="rounded-full px-1.5 py-0.5 text-[9px] {{ $queueFilter === $filter ? 'bg-white/20 text-white' : 'bg-[#F3EEE5] text-slate-600' }}">
                            {{ $queueCounts[$filter] }}
                        </span>
                    </a>
                @endforeach
            </nav>

            <form action="{{ route('admin.ai-recommendations.index') }}" method="GET" class="flex min-w-0 flex-wrap items-center gap-2">
                <input type="hidden" name="filter" value="{{ $queueFilter }}">
                <label for="topic-search" class="sr-only">Cari topik</label>
                <div class="flex min-w-[190px] flex-1 items-center gap-2 rounded-full border border-[#E8DDCB] bg-white px-3.5 xl:w-[230px] xl:flex-none">
                    <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                        <path d="m20 20-4-4" stroke-linecap="round" stroke-width="1.8" />
                    </svg>
                    <input id="topic-search" type="search" name="q" value="{{ $topicSearch }}"
                           placeholder="Cari topik"
                           class="min-w-0 flex-1 border-0 bg-transparent py-2 text-[11px] text-slate-700 outline-none ring-0 placeholder:text-slate-500 focus:ring-0">
                    <button type="submit" class="sr-only">Cari</button>
                </div>
                <label for="class-filter" class="text-[10px] font-bold text-slate-600">Kelas</label>
                <select id="class-filter" name="kelas" onchange="this.form.submit()"
                        class="rounded-full border border-[#E8DDCB] bg-white py-2 pl-3 pr-8 text-[11px] font-semibold text-slate-700 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                    <option value="all" @selected($classFilter === 'all')>Semua kelas</option>
                    @foreach($classOptions as $grade)
                        <option value="{{ $grade }}" @selected($classFilter === (string) $grade)>Kelas {{ $grade }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if($queueItems->total() === 0)
            <div class="flex min-h-[220px] flex-col items-center justify-center rounded-[20px] border-2 border-dashed border-[#E8DDCB] bg-white px-6 py-8 text-center">
                <p class="text-sm font-bold text-slate-800">
                    @if($topicSearch)
                        Topik tidak ditemukan.
                    @elseif($queueFilter === 'history')
                        Belum ada soal yang selesai ditinjau.
                    @else
                        Tidak ada soal yang menunggu review.
                    @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">Data review AI akan muncul di sini setelah topik dan soal diajukan.</p>
            </div>
        @else
            <div class="space-y-2.5">
                @foreach($queueItems as $topic)
                    @php
                        $topicStats = $quizStatsByTopic[$topic->id] ?? ['pending' => 0, 'approved' => 0, 'rejected' => 0];
                        $isNewTopic = $topic->queue_type === 'new_topic';
                        $totalQuestions = $topicStats['pending'] + $topicStats['approved'] + $topicStats['rejected'];
                        $reviewedQuestions = $topicStats['approved'] + $topicStats['rejected'];
                        $progressPercent = $totalQuestions > 0 ? round(($reviewedQuestions / $totalQuestions) * 100) : 0;
                        $pendingPercent = $totalQuestions > 0 ? ($topicStats['pending'] / $totalQuestions) * 100 : 0;
                        $approvedPercent = $totalQuestions > 0 ? ($topicStats['approved'] / $totalQuestions) * 100 : 0;
                        $rejectedPercent = $totalQuestions > 0 ? ($topicStats['rejected'] / $totalQuestions) * 100 : 0;
                    @endphp
                    <article class="grid min-w-0 grid-cols-1 items-center gap-3 rounded-[20px] border border-[#F0E7DA] bg-white p-3.5 shadow-sm sm:p-4 xl:grid-cols-[minmax(0,1fr)_auto_auto] xl:gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-[#F3EEE5] px-2.5 py-1 text-[9px] font-bold text-slate-600">
                                    Kelas {{ $topic->kelas_level }} SD
                                </span>
                                @if($isNewTopic)
                                    <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[9px] font-black text-blue-800">Topik baru</span>
                                @elseif($topicStats['pending'] > 0)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[9px] font-black text-amber-800">{{ $topicStats['pending'] }} soal menunggu</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[9px] font-black text-emerald-800">Selesai ditinjau</span>
                                @endif
                            </div>

                            <h2 class="mt-1.5 break-words text-sm font-black leading-snug text-slate-900">{{ $topic->title }}</h2>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar"
                                 aria-label="Progres review soal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercent }}">
                                @if($totalQuestions > 0)
                                    <div class="flex h-full w-full">
                                        @if($topicStats['approved'] > 0)
                                            <span class="h-full bg-emerald-600" style="width: {{ $approvedPercent }}%"></span>
                                        @endif
                                        @if($topicStats['pending'] > 0)
                                            <span class="h-full bg-amber-500" style="width: {{ $pendingPercent }}%"></span>
                                        @endif
                                        @if($topicStats['rejected'] > 0)
                                            <span class="h-full bg-rose-500" style="width: {{ $rejectedPercent }}%"></span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $reviewedQuestions }} dari {{ $totalQuestions }} soal sudah ditinjau
                            </p>
                        </div>

                        <div class="grid grid-cols-3 gap-1.5 xl:gap-2">
                            <div class="min-w-[58px] rounded-xl border border-amber-200 bg-[#FFF7DF] px-2 py-2">
                                <p class="text-[8px] font-black uppercase tracking-wide text-amber-800">Menunggu</p>
                                <p class="mt-0.5 text-lg font-black leading-none text-[#A53B12]">{{ $topicStats['pending'] }}</p>
                            </div>
                            <div class="min-w-[58px] rounded-xl border border-emerald-200 bg-[#ECFBF4] px-2 py-2">
                                <p class="text-[8px] font-black uppercase tracking-wide text-emerald-800">Disetujui</p>
                                <p class="mt-0.5 text-lg font-black leading-none text-emerald-700">{{ $topicStats['approved'] }}</p>
                            </div>
                            <div class="min-w-[58px] rounded-xl border border-rose-200 bg-[#FFF1F1] px-2 py-2">
                                <p class="text-[8px] font-black uppercase tracking-wide text-rose-800">Ditolak</p>
                                <p class="mt-0.5 text-lg font-black leading-none text-rose-700">{{ $topicStats['rejected'] }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 xl:min-w-[140px] xl:justify-end">
                            @if($isNewTopic)
                                <form action="{{ route('admin.ai-recommendations.topics.approve', $topic) }}" method="POST" class="min-w-0 flex-1 xl:flex-none">
                                    @csrf
                                    <button type="submit" class="w-full rounded-full bg-[#2F6BEA] px-3.5 py-2.5 text-[10px] font-black text-white transition hover:bg-blue-700">
                                        Setujui topik
                                    </button>
                                </form>
                                <form action="{{ route('admin.ai-recommendations.topics.reject', $topic) }}" method="POST"
                                      onsubmit="return confirm('Tolak topik ini beserta semua soal yang masih menunggu?');">
                                    @csrf
                                    <button type="submit" class="rounded-full border border-rose-200 px-3.5 py-2.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-50">
                                        Tolak
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => $topicStats['pending'] > 0 ? 'pending' : 'all']) }}"
                                   class="inline-flex w-full items-center justify-center gap-1 rounded-full px-3.5 py-2.5 text-[10px] font-black transition {{ $topicStats['pending'] > 0 ? 'bg-[#2F6BEA] text-white hover:bg-blue-700' : 'border border-blue-200 bg-white text-[#2F6BEA] hover:bg-blue-50' }}">
                                    {{ $topicStats['pending'] > 0 ? 'Tinjau '.$topicStats['pending'].' soal →' : 'Lihat riwayat' }}
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="flex flex-col gap-3 pt-1 text-[10px] text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                <p>
                    Menampilkan {{ $queueItems->firstItem() ?? 0 }}–{{ $queueItems->lastItem() ?? 0 }} dari {{ $queueItems->total() }} topik
                </p>
                @if($queueItems->lastPage() > 1)
                    @php
                        $firstVisiblePage = max(1, min($queueItems->currentPage() - 1, $queueItems->lastPage() - 2));
                        $lastVisiblePage = min($queueItems->lastPage(), $firstVisiblePage + 2);
                    @endphp
                    <nav class="flex items-center gap-1" aria-label="Navigasi halaman antrean">
                        @if($queueItems->onFirstPage())
                            <span class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8DDCB] bg-white text-slate-400" aria-disabled="true">‹</span>
                        @else
                            <a href="{{ $queueItems->previousPageUrl() }}" class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8DDCB] bg-white text-slate-600 transition hover:bg-[#FFFAF1]" aria-label="Halaman sebelumnya">‹</a>
                        @endif

                        @foreach($queueItems->getUrlRange($firstVisiblePage, $lastVisiblePage) as $page => $url)
                            @if($page === $queueItems->currentPage())
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#2F6BEA] font-black text-white" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8DDCB] bg-white font-bold text-slate-600 transition hover:bg-[#FFFAF1]">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if($queueItems->hasMorePages())
                            <a href="{{ $queueItems->nextPageUrl() }}" class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8DDCB] bg-white text-slate-600 transition hover:bg-[#FFFAF1]" aria-label="Halaman berikutnya">›</a>
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8DDCB] bg-white text-slate-400" aria-disabled="true">›</span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </section>
</div>
@endsection
