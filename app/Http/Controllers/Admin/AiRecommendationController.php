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
use Illuminate\Support\Facades\Auth;

class AiRecommendationController extends Controller
{
    public function index(Request $request, AiReviewQueue $reviewQueue): View
    {
        $topicSearch = $request->query('q');
        if (! is_string($topicSearch)) {
            $topicSearch = '';
        }
        $pendingTopicsQuery = $reviewQueue->pendingTopics()
            ->with('documentSummary')
            ->when($topicSearch, fn ($query, $search) => $query
                ->where('title', 'like', "%{$search}%"));
        $pendingTopics = $pendingTopicsQuery
            ->orderBy('kelas_level')
            ->orderBy('title')
            ->paginate(6)
            ->withQueryString();
        $pendingTopicsCount = $reviewQueue->pendingTopics()->count();

        $reviewableQuizzes = $reviewQueue->reviewableQuizzes();
        $pendingQuizzesCount = (clone $reviewableQuizzes)->where('review_status', 'pending')->count();
        $approvedQuizzesCount = (clone $reviewableQuizzes)->where('review_status', 'approved')->count();

        $pendingQuizzesByTopic = Quiz::where('review_status', 'pending')
            ->whereHas('topic', fn ($query) => $query->where('kelas_level', 3))
            ->selectRaw('topic_id, count(*) as count')
            ->groupBy('topic_id')
            ->pluck('count', 'topic_id');

        $quizStatsByTopic = Quiz::whereHas('topic', fn ($query) => $query->where('kelas_level', 3))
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
            'pendingTopics',
            'pendingTopicsCount',
            'topicSearch',
            'pendingQuizzesCount',
            'approvedQuizzesCount',
            'pendingQuizzesByTopic',
            'quizStatsByTopic'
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
            ->paginate(4)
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
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $quiz->update([
            'is_active' => false,
            'review_status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_notes' => $request->admin_notes ?: 'Ditolak oleh pengajar.',
        ]);

        return back()->with('success', 'Butir soal AI ditolak dan tidak dikirimkan ke siswa. ❌');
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
        $count = Quiz::where('topic_id', $topic->id)
            ->where('review_status', 'pending')
            ->update([
                'is_active' => false,
                'review_status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_notes' => $request->input('admin_notes', 'Ditolak massal per topik oleh pengajar.'),
            ]);

        return back()->with('success', "Seluruh ({$count}) butir soal pending pada topik \"{$topic->title}\" telah ditolak. ❌");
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
