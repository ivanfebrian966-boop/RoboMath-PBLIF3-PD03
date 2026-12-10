@extends('layouts.admin')

@section('title', 'Review Soal — '.$topic->title)

@section('content')
<div class="space-y-5 sm:space-y-6">
    <header class="flex flex-col gap-4 rounded-[28px] border border-blue-100 bg-blue-50 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="min-w-0">
            <a href="{{ route('admin.ai-recommendations.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-blue-700 transition hover:text-blue-900">
                <span aria-hidden="true">‹</span>
                Kembali ke daftar topik
            </a>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-black text-slate-900 sm:text-2xl">{{ $topic->title }}</h1>
                <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[10px] font-bold text-blue-700">Kelas {{ $topic->kelas_level }} SD</span>
                <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[10px] font-bold text-rose-700">{{ $topic->category_label }}</span>
                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700">✓ Topik disetujui</span>
            </div>
        </div>

        <div class="flex items-center gap-4 sm:min-w-72">
            <div class="min-w-20 text-right">
                <p class="text-[10px] font-bold text-slate-600">Ditinjau</p>
                <p class="text-sm font-black text-slate-900">{{ $reviewedQuizzesCount }} / {{ $totalQuizzesCount }}</p>
            </div>
            <div class="h-2 flex-1 overflow-hidden rounded-full bg-blue-100">
                <div class="h-full rounded-full bg-blue-600 transition-all" style="width: {{ $reviewProgress }}%"></div>
            </div>

            @if($pendingQuizzesCount > 0)
                <form action="{{ route('admin.ai-recommendations.topics.approve-all', $topic) }}" method="POST"
                      onsubmit="return confirm('Setujui dan terbitkan semua {{ $pendingQuizzesCount }} soal yang masih menunggu?');">
                    @csrf
                    <button type="submit" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                        <span aria-hidden="true">✓</span>
                        <span class="hidden sm:inline">Setujui semua menunggu</span>
                        <span class="sm:hidden">Setujui semua</span>
                    </button>
                </form>
            @endif
        </div>
    </header>

    <div class="flex items-center gap-3 rounded-full border border-slate-200 bg-white px-4 py-3 shadow-sm sm:px-6">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-sm font-black text-white">✓</span>
        <div class="min-w-0">
            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Tahap 1 · Selesai</p>
            <p class="text-sm font-bold text-slate-900">Topik disetujui</p>
        </div>
        <span class="hidden h-0.5 min-w-8 flex-1 bg-emerald-200 sm:block"></span>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-black text-white">2</span>
        <div class="min-w-0">
            <p class="text-[10px] font-black uppercase tracking-wider text-blue-700">Tahap 2 · Aktif</p>
            <p class="text-sm font-bold text-slate-900">Review soal per topik</p>
        </div>
        <span class="ml-auto shrink-0 rounded-full bg-amber-100 px-3 py-1 text-[10px] font-bold text-amber-800">{{ $pendingQuizzesCount }} menunggu</span>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <nav aria-label="Filter status soal" class="flex w-fit flex-wrap items-center gap-1 rounded-full bg-slate-100 p-1 text-xs">
            @foreach([
                'pending' => ['Menunggu', $pendingQuizzesCount],
                'approved' => ['Disetujui', $approvedQuizzesCount],
                'rejected' => ['Ditolak', $rejectedQuizzesCount],
                'all' => ['Semua', $totalQuizzesCount],
            ] as $status => [$label, $count])
                <a href="{{ route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => $status]) }}"
                   @if($statusFilter === $status) aria-current="page" @endif
                   class="rounded-full px-3 py-2 font-bold transition {{ $statusFilter === $status ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    {{ $label }} <span class="ml-1">{{ $count }}</span>
                </a>
            @endforeach
        </nav>
        <p class="text-xs text-slate-500">Tinjau isi soal, pilihan jawaban, kunci, dan pembahasannya.</p>
    </div>

    @if($quizzes->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            @if($totalQuizzesCount === 0)
                <p class="text-sm font-bold text-slate-800">Belum ada soal dalam topik ini.</p>
            @else
                <p class="text-sm font-bold text-slate-800">Tidak ada soal dengan status ini.</p>
                <p class="mt-1 text-xs text-slate-500">Pilih filter status lain untuk melihat soal.</p>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @foreach($quizzes as $index => $quiz)
                @php
                    $options = [];
                    if (is_array($quiz->options)) {
                        $keys = ['A', 'B', 'C', 'D'];
                        $optionIndex = 0;
                        foreach ($quiz->options as $key => $value) {
                            $optionKey = (is_string($key) && strlen($key) === 1 && ctype_alpha($key))
                                ? strtoupper($key)
                                : ($keys[$optionIndex] ?? chr(65 + $optionIndex));
                            $optionText = is_array($value)
                                ? ($value['text'] ?? $value['label'] ?? json_encode($value))
                                : (string) $value;
                            $options[] = ['key' => $optionKey, 'text' => $optionText];
                            $optionIndex++;
                        }
                    }
                    $correctAnswer = strtoupper(trim($quiz->correct_answer ?? 'A'));
                    $statusColor = match($quiz->review_status) {
                        'approved' => 'bg-emerald-100 text-emerald-700',
                        'rejected' => 'bg-rose-100 text-rose-700',
                        default => 'bg-amber-100 text-amber-800',
                    };
                    $statusLabel = match($quiz->review_status) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu',
                    };
                @endphp
                <article class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-xs font-black text-violet-700">
                            {{ $quizzes->firstItem() + $index }}
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                            {{ $quiz->type_label }}
                        </span>
                        <span class="ml-auto rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusColor }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <h2 class="text-sm font-black leading-relaxed text-slate-900">{{ $quiz->question }}</h2>

                    @if(!empty($options))
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach($options as $option)
                                <div class="flex items-start gap-2 rounded-xl border px-3 py-2.5 text-xs leading-relaxed
                                    {{ $option['key'] === $correctAnswer
                                        ? 'border-emerald-500 bg-emerald-50 text-emerald-800'
                                        : 'border-slate-200 bg-white text-slate-700' }}">
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[10px] font-black text-slate-600">
                                        {{ $option['key'] }}
                                    </span>
                                    <span class="pt-0.5">{{ $option['text'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($quiz->explanation)
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2.5 text-xs leading-relaxed text-emerald-800">
                            <strong>Kunci {{ $correctAnswer }}.</strong> {{ Str::limit($quiz->explanation, 180) }}
                        </div>
                    @endif

                    @if($quiz->review_status === 'pending')
                        <div class="mt-auto flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                            <form action="{{ route('admin.ai-recommendations.quizzes.reject', $quiz) }}" method="POST"
                                  onsubmit="return confirm('Tolak soal ini?');">
                                @csrf
                                <button type="submit" class="rounded-full border border-rose-200 px-4 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-50">
                                    Tolak soal
                                </button>
                            </form>
                            <form action="{{ route('admin.ai-recommendations.quizzes.approve', $quiz) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                                    <span aria-hidden="true">✓</span>
                                    Setujui soal
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="pt-2 text-xs">{{ $quizzes->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
