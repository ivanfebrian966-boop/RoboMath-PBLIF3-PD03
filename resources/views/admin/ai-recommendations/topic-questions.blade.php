@extends('layouts.admin')

@section('title', 'Review Soal — '.$topic->title)

@section('content')
<div class="space-y-3 sm:space-y-4">
    <a href="{{ route('admin.ai-recommendations.index') }}" class="inline-flex items-center gap-2 text-[11px] font-black text-[#2F6BEA] transition hover:text-blue-900">
        <span aria-hidden="true">‹</span>
        Kembali ke daftar topik
    </a>

    @php
        $approvedPercent = $totalQuizzesCount > 0 ? ($approvedQuizzesCount / $totalQuizzesCount) * 100 : 0;
        $rejectedPercent = $totalQuizzesCount > 0 ? ($rejectedQuizzesCount / $totalQuizzesCount) * 100 : 0;
        $pendingPercent = $totalQuizzesCount > 0 ? ($pendingQuizzesCount / $totalQuizzesCount) * 100 : 0;
    @endphp

    <header class="flex flex-col gap-4 rounded-[22px] border border-[#F0E7DA] bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="rounded-full bg-[#F3EEE5] px-2.5 py-1 text-[9px] font-bold text-slate-600">Kelas {{ $topic->kelas_level }} SD</span>
                @if($pendingQuizzesCount === 0)
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[9px] font-black text-emerald-800">Selesai ditinjau</span>
                @else
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[9px] font-black text-amber-800">{{ $pendingQuizzesCount }} soal menunggu</span>
                @endif
                <span class="text-[10px] text-slate-500">{{ $topic->category_label }}</span>
            </div>
            <h1 class="mt-1.5 break-words text-lg font-black leading-snug text-slate-900 sm:text-xl">{{ $topic->title }}</h1>
        </div>

        <div class="w-full shrink-0 sm:w-[280px]">
            <div class="mb-1.5 flex items-center justify-between gap-3 text-[10px]">
                <span class="font-semibold text-slate-600">Sudah ditinjau</span>
                <span class="whitespace-nowrap text-sm font-black text-slate-900">{{ $reviewedQuizzesCount }} / {{ $totalQuizzesCount }} soal</span>
            </div>
            <div class="flex h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar"
                 aria-label="Progres review soal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $reviewProgress }}">
                @if($approvedQuizzesCount > 0)
                    <span class="h-full bg-emerald-600" style="width: {{ $approvedPercent }}%"></span>
                @endif
                @if($rejectedQuizzesCount > 0)
                    <span class="h-full bg-rose-500" style="width: {{ $rejectedPercent }}%"></span>
                @endif
                @if($pendingQuizzesCount > 0)
                    <span class="h-full bg-amber-500" style="width: {{ $pendingPercent }}%"></span>
                @endif
            </div>
            <div class="mt-1.5 flex flex-wrap gap-1 text-[9px] font-bold">
                <span class="rounded-full bg-emerald-100 px-2 py-1 text-emerald-800">Disetujui {{ $approvedQuizzesCount }}</span>
                <span class="rounded-full bg-rose-100 px-2 py-1 text-rose-800">Ditolak {{ $rejectedQuizzesCount }}</span>
                <span class="rounded-full bg-amber-100 px-2 py-1 text-amber-800">Menunggu {{ $pendingQuizzesCount }}</span>
            </div>
        </div>
    </header>

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <nav aria-label="Filter status soal" class="flex w-fit flex-wrap items-center gap-1 rounded-full border border-[#F0E7DA] bg-white p-1 text-[10px] shadow-sm sm:text-[11px]">
            @foreach([
                'all' => ['Semua', $totalQuizzesCount],
                'approved' => ['Disetujui', $approvedQuizzesCount],
                'rejected' => ['Ditolak', $rejectedQuizzesCount],
                'pending' => ['Menunggu', $pendingQuizzesCount],
            ] as $status => [$label, $count])
                <a href="{{ route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => $status]) }}"
                   @if($statusFilter === $status) aria-current="page" @endif
                   class="rounded-full px-3 py-2 font-black transition {{ $statusFilter === $status ? 'bg-[#2F6BEA] text-white shadow-sm' : 'text-slate-700 hover:bg-[#FFFAF1]' }}">
                    {{ $label }}
                    <span class="ml-1 rounded-full px-1.5 py-0.5 {{ $statusFilter === $status ? 'bg-white/20 text-white' : 'bg-[#F3EEE5] text-slate-600' }}">{{ $count }}</span>
                </a>
            @endforeach
        </nav>
        <p class="text-[10px] text-slate-500">Tinjau isi soal, pilihan jawaban, kunci, dan pembahasannya.</p>
    </div>

    @if($pendingQuizzesCount > 0 && $statusFilter === 'pending')
        <div class="flex flex-col gap-2 rounded-2xl border border-emerald-100 bg-white p-3 sm:flex-row sm:items-center sm:justify-between sm:px-4">
            <p class="text-[10px] font-semibold text-slate-600">Periksa setiap soal sebelum diterbitkan kepada siswa.</p>
            <form action="{{ route('admin.ai-recommendations.topics.approve-all', $topic) }}" method="POST"
                  onsubmit="return confirm('Setujui dan terbitkan semua {{ $pendingQuizzesCount }} soal yang masih menunggu?');">
                @csrf
                <button type="submit" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-emerald-700 px-4 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                    <span aria-hidden="true">✓</span>
                    Setujui semua menunggu
                </button>
            </form>
        </div>
    @endif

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
        <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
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
                        'approved' => 'bg-emerald-100 text-emerald-800',
                        'rejected' => 'bg-rose-100 text-rose-800',
                        default => 'bg-amber-100 text-amber-800',
                    };
                    $statusLabel = match($quiz->review_status) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu',
                    };
                @endphp
                <article class="flex min-w-0 flex-col gap-3 rounded-[18px] border border-[#F0E7DA] bg-white p-3.5 shadow-sm sm:p-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-xs font-black text-violet-700">
                            {{ $quizzes->firstItem() + $index }}
                        </span>
                        <span class="rounded-full bg-[#F3EEE5] px-2.5 py-1 text-[9px] font-black uppercase tracking-wide text-slate-600">
                            {{ $quiz->type_label }}
                        </span>
                        <span class="ml-auto rounded-full px-2.5 py-1 text-[9px] font-black {{ $statusColor }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <h2 class="text-xs font-black leading-relaxed text-slate-900 sm:text-[13px]">{{ $quiz->question }}</h2>

                    @if(!empty($options))
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            @foreach($options as $option)
                                <div class="flex min-w-0 items-start gap-2 rounded-xl border px-2.5 py-2 text-[10px] leading-relaxed
                                    {{ $option['key'] === $correctAnswer
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                                        : 'border-[#F0E7DA] bg-white text-slate-700' }}">
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#F3EEE5] text-[9px] font-black text-slate-600">
                                        {{ $option['key'] }}
                                    </span>
                                    <span class="min-w-0 flex-1 pt-0.5">{{ $option['text'] }}</span>
                                    @if($option['key'] === $correctAnswer)
                                        <span class="shrink-0 font-black text-emerald-700" aria-label="Jawaban benar">✓</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($quiz->explanation)
                        <div class="rounded-xl bg-[#FAF6EE] px-3 py-2.5 text-[10px] leading-relaxed text-slate-600">
                            <strong class="text-slate-800">Pembahasan ·</strong> {{ Str::limit($quiz->explanation, 240) }}
                        </div>
                    @endif

                    @if($quiz->review_status === 'rejected')
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[10px] leading-relaxed text-rose-800">
                            <strong>Alasan ditolak ·</strong>
                            {{ $quiz->admin_notes ?: 'Alasan penolakan belum dicatat.' }}
                        </div>
                    @endif

                    @if($quiz->review_status === 'pending')
                        <div class="mt-auto flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-start sm:justify-between">
                            <details class="min-w-0 flex-1">
                                <summary class="w-fit cursor-pointer list-none rounded-full border border-rose-200 px-4 py-2 text-[10px] font-black text-rose-700 transition hover:bg-rose-50">
                                    Tolak soal
                                </summary>
                                <form action="{{ route('admin.ai-recommendations.quizzes.reject', $quiz) }}" method="POST" class="mt-2 space-y-2">
                                    @csrf
                                    <label for="rejection-reason-{{ $quiz->id }}" class="block text-[10px] font-bold text-slate-700">
                                        Alasan penolakan <span class="text-rose-600">(wajib)</span>
                                    </label>
                                    <textarea id="rejection-reason-{{ $quiz->id }}" name="admin_notes" rows="2" maxlength="500" required
                                              placeholder="Jelaskan bagian soal yang perlu diperbaiki..."
                                              class="w-full rounded-xl border border-rose-200 bg-white px-3 py-2 text-[10px] leading-relaxed text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-400 focus:ring-2 focus:ring-rose-100">{{ old('admin_notes') }}</textarea>
                                    @error('admin_notes')
                                        <p class="text-[10px] font-semibold text-rose-700">{{ $message }}</p>
                                    @enderror
                                    <button type="submit" class="rounded-full bg-rose-600 px-4 py-2 text-[10px] font-black text-white transition hover:bg-rose-700">
                                        Simpan alasan & tolak
                                    </button>
                                </form>
                            </details>
                            <form action="{{ route('admin.ai-recommendations.quizzes.approve', $quiz) }}" method="POST" class="sm:pt-0.5">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-emerald-700 px-4 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                    <span aria-hidden="true">✓</span>
                                    Setujui soal
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="pt-1 text-[10px]">{{ $quizzes->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
