<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiRecommendation;
use App\Models\Quiz;
use App\Models\Topic;
use App\Services\AiReviewQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class AiRecommendationController extends Controller
{
    public function index(Request $request, AiReviewQueue $reviewQueue): View
    {
        $topicSearch = $request->query('q');
        if (! is_string($topicSearch)) {
            $topicSearch = '';
        }
        $requestedQueueFilter = $request->query('filter', 'all');
        $queueFilter = match ($requestedQueueFilter) {
            'pending', 'new_topics', 'pending_quizzes' => 'pending',
            'history' => 'history',
            default => 'all',
        };
        $gradeLevel = (int) config('curriculum.grade_level', 3);
        $classOptions = [$gradeLevel];
        $classFilter = $request->query('kelas', 'all');
        if (! is_string($classFilter) || ($classFilter !== 'all' && $classFilter !== (string) $gradeLevel)) {
            $classFilter = 'all';
        }

        $pendingTopicsQuery = $reviewQueue->pendingTopics()
            ->with('documentSummary')
            ->when($classFilter !== 'all', fn ($query) => $query->where('kelas_level', (int) $classFilter))
            ->when($topicSearch, fn ($query, $search) => $query
                ->where('title', 'like', "%{$search}%"));
        $pendingTopicsCount = $reviewQueue->pendingTopics()->count();
        $matchingPendingTopicsCount = (clone $pendingTopicsQuery)->count();

        $reviewableQuizzes = $reviewQueue->reviewableQuizzes();
        $pendingQuizzesCount = (clone $reviewableQuizzes)->where('review_status', 'pending')->count();
        $approvedQuizzesCount = (clone $reviewableQuizzes)->where('review_status', 'approved')->count();
        $rejectedQuizzesCount = (clone $reviewableQuizzes)->where('review_status', 'rejected')->count();
        $reviewableQuizTopicsQuery = Topic::query()
            ->where('kelas_level', $gradeLevel)
            ->where('review_status', 'approved')
            ->where('is_active', true)
            ->when($classFilter !== 'all', fn ($query) => $query->where('kelas_level', (int) $classFilter))
            ->when($topicSearch, fn ($query, $search) => $query
                ->where('title', 'like', "%{$search}%"))
            ->whereHas('quizzes')
            ->select(['id', 'title', 'kelas_level', 'category'])
            ->withCount(['quizzes as pending_quizzes_count' => fn ($query) => $query->where('review_status', 'pending')]);
        $reviewableQuizTopicsCount = (clone $reviewableQuizTopicsQuery)->count();
        $pendingQuizTopicsQuery = (clone $reviewableQuizTopicsQuery)
            ->whereHas('quizzes', fn ($query) => $query->where('review_status', 'pending'));
        $pendingQuizTopicsCount = (clone $pendingQuizTopicsQuery)->count();
        $reviewHistoryTopicsQuery = (clone $reviewableQuizTopicsQuery)
            ->whereHas('quizzes', fn ($query) => $query->whereIn('review_status', ['approved', 'rejected']))
            ->whereDoesntHave('quizzes', fn ($query) => $query->where('review_status', 'pending'));
        $reviewHistoryTopicsCount = (clone $reviewHistoryTopicsQuery)->count();

        $queueCounts = [
            'all' => $matchingPendingTopicsCount + $reviewableQuizTopicsCount,
            'pending' => $matchingPendingTopicsCount + $pendingQuizTopicsCount,
            'history' => $reviewHistoryTopicsCount,
        ];

        $perPage = 5;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $offset = ($page - 1) * $perPage;
        $pendingTopicsOnPage = collect();
        $pendingQuizTopicsOnPage = collect();

        $includesPendingTopics = in_array($queueFilter, ['all', 'pending'], true);
        if ($includesPendingTopics) {
            $topicsRemaining = max(0, $matchingPendingTopicsCount - $offset);
            $topicsLimit = min($perPage, $topicsRemaining);

            if ($topicsLimit > 0) {
                $pendingTopicsOnPage = (clone $pendingTopicsQuery)
                    ->orderBy('kelas_level')
                    ->orderBy('title')
                    ->offset($offset)
                    ->limit($topicsLimit)
                    ->get();
                $pendingTopicsOnPage->each(fn (Topic $topic) => $topic->setAttribute('queue_type', 'new_topic'));
            }
        }

        $quizTopicsQuery = match ($queueFilter) {
            'pending' => $pendingQuizTopicsQuery,
            'history' => $reviewHistoryTopicsQuery,
            default => $reviewableQuizTopicsQuery,
        };
        $quizOffset = $includesPendingTopics
            ? max(0, $offset - $matchingPendingTopicsCount)
            : $offset;
        $quizLimit = $includesPendingTopics
            ? $perPage - $pendingTopicsOnPage->count()
            : $perPage;

        if ($quizLimit > 0) {
            $pendingQuizTopicsOnPage = (clone $quizTopicsQuery)
                ->orderBy('title')
                ->offset($quizOffset)
                ->limit($quizLimit)
                ->get();
            $pendingQuizTopicsOnPage->each(fn (Topic $topic) => $topic->setAttribute(
                'queue_type',
                $topic->pending_quizzes_count > 0 ? 'pending_quizzes' : 'reviewed_quizzes'
            ));
        }

        $queueItems = $pendingTopicsOnPage->concat($pendingQuizTopicsOnPage)->values();
        $queueTopicIds = $queueItems->pluck('id')->unique()->values();
        $queueItems = new LengthAwarePaginator(
            $queueItems,
            $queueCounts[$queueFilter],
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        $quizStatsByTopic = Quiz::whereIn('topic_id', $queueTopicIds)
            ->selectRaw('topic_id, review_status, count(*) as count')
            ->groupBy('topic_id', 'review_status')
            ->get()
            ->groupBy('topic_id')
            ->map(fn ($rows) => [
                'pending' => $rows->where('review_status', 'pending')->sum('count'),
                'approved' => $rows->where('review_status', 'approved')->sum('count'),
                'rejected' => $rows->where('review_status', 'rejected')->sum('count'),
            ]);

        return view('admin.ai-recommendations.index', compact(
            'queueItems',
            'queueFilter',
            'queueCounts',
            'pendingTopicsCount',
            'topicSearch',
            'pendingQuizzesCount',
            'approvedQuizzesCount',
            'rejectedQuizzesCount',
            'quizStatsByTopic',
            'classFilter',
            'classOptions'
        ));
    }

    public function showTopicQuestions(Topic $topic, Request $request): View|RedirectResponse
    {
        if ($topic->kelas_level !== 3 || $topic->review_status !== 'approved' || ! $topic->is_active) {
            return redirect()->route('admin.ai-recommendations.index')
                ->withErrors(['topic' => 'Setujui topik terlebih dahulu untuk meninjau soal di dalamnya.']);
        }

        $statusFilter = $request->query('status', 'pending');
        if (! in_array($statusFilter, ['pending', 'approved', 'rejected', 'all'], true)) {
            $statusFilter = 'pending';
        }

        $quizCounts = $topic->quizzes()
            ->selectRaw('review_status, count(*) as count')
            ->groupBy('review_status')
            ->pluck('count', 'review_status');
        $pendingQuizzesCount = (int) $quizCounts->get('pending', 0);
        $approvedQuizzesCount = (int) $quizCounts->get('approved', 0);
        $rejectedQuizzesCount = (int) $quizCounts->get('rejected', 0);
        $totalQuizzesCount = $pendingQuizzesCount + $approvedQuizzesCount + $rejectedQuizzesCount;
        $reviewedQuizzesCount = $approvedQuizzesCount + $rejectedQuizzesCount;
        $reviewProgress = $totalQuizzesCount > 0
            ? (int) round(($reviewedQuizzesCount / $totalQuizzesCount) * 100)
            : 0;

        $quizzes = $topic->quizzes()
            ->when($statusFilter !== 'all', fn ($query) => $query->where('review_status', $statusFilter))
            ->orderBy('id')
            ->paginate(6)
            ->withQueryString();

        return view('admin.ai-recommendations.topic-questions', compact(
            'topic',
            'statusFilter',
            'pendingQuizzesCount',
            'approvedQuizzesCount',
            'rejectedQuizzesCount',
            'totalQuizzesCount',
            'reviewedQuizzesCount',
            'reviewProgress',
            'quizzes'
        ));
    }

    /**
     * Setujui butir soal AI dan terbitkan langsung ke siswa.
     */
    public function approveQuiz(Quiz $quiz, Request $request)
    {
        if ($quiz->topic->kelas_level !== 3 || $quiz->topic->review_status !== 'approved' || ! $quiz->topic->is_active) {
            return back()->withErrors([
                'topic' => 'Setujui topik terlebih dahulu sebelum menerbitkan soal.',
            ]);
        }

        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $quiz->update([
            'is_active' => true,
            'review_status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_notes' => $request->admin_notes,
        ]);

        $topicName = $quiz->topic->title ?? 'Topik';

        return back()->with('success', "Soal berhasil disetujui dan langsung aktif untuk siswa pada topik \"{$topicName}\"! ✅");
    }

    /**
     * Tolak butir soal AI (tidak dikirim ke siswa).
     */
    public function rejectQuiz(Quiz $quiz, Request $request)
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ], [
            'admin_notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $quiz->update([
            'is_active' => false,
            'review_status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'],
        ]);

        return redirect()
            ->route('admin.ai-recommendations.topics.show', ['topic' => $quiz->topic_id, 'status' => 'rejected'])
            ->with('success', 'Butir soal AI ditolak dan tidak dikirimkan ke siswa. ❌');
    }

    /**
     * Setujui seluruh butir soal pending pada satu topik secara massal.
     */
    public function approveTopicQuizzes(Topic $topic, Request $request)
    {
        if ($topic->kelas_level !== 3 || $topic->review_status !== 'approved' || ! $topic->is_active) {
            return back()->withErrors([
                'topic' => 'Setujui topik terlebih dahulu sebelum menerbitkan soal.',
            ]);
        }

        $count = Quiz::where('topic_id', $topic->id)
            ->where('review_status', 'pending')
            ->update([
                'is_active' => true,
                'review_status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

        return back()->with('success', "🎉 Seluruh ({$count}) butir soal pending pada topik \"{$topic->title}\" berhasil disetujui dan diterbitkan ke siswa!");
    }

    /**
     * Tolak seluruh butir soal pending pada satu topik secara massal.
     */
    public function rejectTopicQuizzes(Topic $topic, Request $request)
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ], [
            'admin_notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $count = Quiz::where('topic_id', $topic->id)
            ->where('review_status', 'pending')
            ->update([
                'is_active' => false,
                'review_status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_notes' => $validated['admin_notes'],
            ]);

        return redirect()
            ->route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => 'rejected'])
            ->with('success', "Seluruh ({$count}) butir soal pending pada topik \"{$topic->title}\" telah ditolak. ❌");
    }

    public function approveTopic(Topic $topic): RedirectResponse
    {
        if ($topic->kelas_level !== 3) {
            return back()->withErrors(['topic' => 'Hanya topik Kelas 3 SD yang dapat disetujui.']);
        }

        $topic->update([
            'is_active' => true,
            'review_status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.ai-recommendations.topics.show', $topic)
            ->with('success', "Topik \"{$topic->title}\" disetujui. Silakan lanjutkan review soal.");
    }

    public function rejectTopic(Topic $topic): RedirectResponse
    {
        $topic->update([
            'is_active' => false,
            'review_status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        Quiz::where('topic_id', $topic->id)
            ->where('review_status', 'pending')
            ->update([
                'is_active' => false,
                'review_status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_notes' => 'Topik sumber ditolak oleh admin.',
            ]);

        return back()->with('success', "Topik \"{$topic->title}\" dan soal pending-nya ditolak.");
    }

    /**
     * Setujui rekomendasi diagnostik remedial siswa.
     */
    public function approve(AiRecommendation $aiRecommendation, Request $request)
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $aiRecommendation->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_notes' => $request->admin_notes,
        ]);

        return back()->with('success', 'Rekomendasi remedial AI disetujui dan diteruskan ke siswa. ✅');
    }

    /**
     * Tolak rekomendasi diagnostik remedial siswa.
     */
    public function reject(AiRecommendation $aiRecommendation, Request $request)
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $aiRecommendation->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_notes' => $request->admin_notes,
        ]);

        return back()->with('success', 'Rekomendasi remedial AI ditolak dan dicatat. ❌');
    }
}
