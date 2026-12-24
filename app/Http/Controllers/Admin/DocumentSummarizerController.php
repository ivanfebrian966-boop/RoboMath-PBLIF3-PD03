<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentSummary;
use App\Models\Quiz;
use App\Models\Topic;
use App\Services\DocumentSummarizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentSummarizerController extends Controller
{
    public function __construct(protected DocumentSummarizerService $summarizerService) {}

    /**
     * Tampilkan halaman utama Ringkasan Dokumen AI.
     */
    public function index(Request $request)
    {
        $search = $request->query('q');
        if (! is_string($search)) {
            $search = '';
        }
        $styleFilter = $request->query('style');
        if (! is_string($styleFilter)) {
            $styleFilter = '';
        }
        $categoryFilter = $request->query('category', 'all');
        $categoryOptions = array_keys(config('curriculum.category_labels', []));
        if (! is_string($categoryFilter) || ($categoryFilter !== 'all' && ! in_array($categoryFilter, $categoryOptions, true))) {
            $categoryFilter = 'all';
        }
        $statusFilter = $request->query('status', 'all');
        $statusOptions = ['selesai', 'ditolak', 'gagal', 'proses'];
        if (! is_string($statusFilter) || ($statusFilter !== 'all' && ! in_array($statusFilter, $statusOptions, true))) {
            $statusFilter = 'all';
        }

        $summariesQuery = DocumentSummary::with(['user', 'topics.quizzes'])
            ->when($search, function ($query, $term) {
                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', "%{$term}%")
                        ->orWhere('original_filename', 'like', "%{$term}%")
                        ->orWhere('summary', 'like', "%{$term}%");
                });
            })
            ->when($styleFilter, function ($query, $style) {
                $query->where('summary_style', $style);
            })
            ->when($categoryFilter !== 'all', function ($query) use ($categoryFilter) {
                $query->whereHas('topics', function ($tq) use ($categoryFilter) {
                    $tq->where('category', $categoryFilter);
                });
            })
            ->when($statusFilter !== 'all', fn ($query) => $query->where('status', $statusFilter))
            ->latest();

        $summaries = $summariesQuery->paginate(5)->withQueryString();

        $totalSummaries = DocumentSummary::count();
        $processingSummariesCount = DocumentSummary::where('status', 'proses')->count();
        $readySummariesCount = DocumentSummary::where('status', 'selesai')->count();
        $totalWordsAnalyzed = DocumentSummary::sum('word_count_original');
        $avgCompression = DocumentSummary::where('word_count_original', '>', 0)
            ->get()
            ->avg('compression_ratio') ?? 0;
        $topics = Topic::query()
            ->where('is_active', true)
            ->where('review_status', 'approved')
            ->where('kelas_level', config('curriculum.grade_level', 3))
            ->orderBy('order')
            ->orderBy('title')
            ->get(['id', 'title', 'kelas_level']);

        return view('admin.document-summarizer.index', compact(
            'summaries',
            'totalSummaries',
            'totalWordsAnalyzed',
            'avgCompression',
            'search',
            'styleFilter',
            'topics',
            'categoryFilter',
            'statusFilter',
            'processingSummariesCount',
            'readySummariesCount'
        ));
    }

    /**
     * Endpoint pemrosesan upload dokumen dan ringkasan AI.
     */
    public function summarize(Request $request): JsonResponse|StreamedResponse
    {
        $maxExecutionTime = (int) ini_get('max_execution_time');
        if ($maxExecutionTime > 0 && $maxExecutionTime < 240) {
            set_time_limit(240);
        }

        $documentRules = [
            'nullable',
            'file',
            'max:20480', // 20MB
        ];

        if (config('services.ai.provider') === 'python'
            || config('services.ai.quiz_generator') === 'python'
        ) {
            $documentRules[] = 'mimes:pdf,docx,txt';
        }

        $request->validate([
            'document_file' => $documentRules,
            'direct_text' => 'nullable|string',
            'custom_title' => 'nullable|string|max:255',
            'custom_prompt' => 'nullable|string|max:2000',
            'summary_style' => 'nullable|string|max:50',
            'summary_length' => 'nullable|string|max:50',
            'focus_topic' => 'nullable|string|max:255',
            'new_topic_title' => 'nullable|string|max:255',
            'kelas_level' => ['nullable', 'integer', 'in:3'],
            'topic_category' => ['nullable', 'in:urutan,percabangan,pengulangan,pola,dekomposisi'],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if (! $request->hasFile('document_file') && empty(trim($request->input('direct_text', '')))) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan unggah berkas dokumen (PDF, DOCX, TXT, MD) atau masukkan teks langsung.',
            ], 422);
        }

        $filePath = null;
        $fileType = 'text';
        $fileSize = 0;
        $originalFilename = 'Input Teks Langsung';
        $extractedText = trim($request->input('direct_text', ''));
        $file = $request->file('document_file');

        if ($file) {
            $originalFilename = $file->getClientOriginalName();
            $fileSize = $file->getSize() ?: 0;
            $fileType = strtolower($file->getClientOriginalExtension());
        } else {
            $fileSize = strlen($extractedText);
        }

        $title = $request->input('custom_title')
            ?: ($file ? pathinfo($originalFilename, PATHINFO_FILENAME) : 'Latihan Soal Materi '.now()->format('d M Y'));
        $topicTitle = trim((string) $request->input('new_topic_title')) ?: $title;

        if ($file) {
            $filePath = $file->store('documents', 'local');
            if (! $filePath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Berkas dokumen gagal disimpan. Silakan coba kembali.',
                ], 500);
            }
        }

        $summaryModel = DocumentSummary::create([
            'user_id' => Auth::id(),
            'title' => $title,
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => $fileSize,
            'file_path' => $filePath,
            'extracted_text' => mb_substr($extractedText, 0, 50000),
            'summary' => 'Dokumen sedang diproses oleh AI.',
            'summary_style' => $request->input('summary_style', 'kuis_latihan'),
            'summary_length' => $request->input('summary_length', '5_soal'),
            'word_count_original' => str_word_count(strip_tags($extractedText)),
            'word_count_summary' => 0,
            'status' => 'proses',
        ]);

        $customPrompt = $request->input('custom_prompt');
        $style = $request->input('summary_style', 'kuis_latihan');
        $length = $request->input('summary_length', ! empty($customPrompt) ? 'kustom' : '5_soal');
        $context = [
            'file' => $file,
            'filePath' => $filePath,
            'originalFilename' => $originalFilename,
            'fileType' => $fileType,
            'fileSize' => $fileSize,
            'extractedText' => $extractedText,
            'title' => $title,
            'customPrompt' => $customPrompt,
            'style' => $style,
            'length' => $length,
        ];

        $wantsStream = $request->header('X-Stream-Progress') === '1'
            || str_contains((string) $request->header('Accept', ''), 'application/x-ndjson');

        if ($wantsStream) {
            return new StreamedResponse(function () use ($summaryModel, $request, $context): void {
                $streamStartedAt = microtime(true);
                $emit = function (array $event): void {
                    echo json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                };

                [$status, $payload] = $this->processSummary($summaryModel, $request, $context, $emit);

                if ($status >= 200 && $status < 300 && ! empty($payload['success'])) {
                    $emit([
                        'type' => 'progress',
                        'phase' => 'done',
                        'stage' => 'Selesai',
                        'label' => 'Paket soal siap digunakan!',
                        'percent' => 100,
                        'elapsed_ms' => (int) round((microtime(true) - $streamStartedAt) * 1000),
                        'eta_seconds' => 0,
                    ]);
                    $emit(['type' => 'result', 'result' => $payload]);
                } else {
                    $emit(['type' => 'error', 'status' => $status, 'payload' => $payload]);
                }
            }, 200, [
                'Content-Type' => 'application/x-ndjson; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        [$status, $payload] = $this->processSummary($summaryModel, $request, $context, null);

        return response()->json($payload, $status);
    }

    /**
     * @param  array{
     *     file: UploadedFile|null,
     *     filePath: string|null,
     *     originalFilename: string,
     *     fileType: string,
     *     fileSize: int,
     *     extractedText: string,
     *     title: string,
     *     customPrompt: string|null,
     *     style: string,
     *     length: string
     * }  $context
     * @param  (callable(array<string, mixed>): void)|null  $emit
     * @return array{0: int, 1: array<string, mixed>}
     */
    protected function processSummary(
        DocumentSummary $summaryModel,
        Request $request,
        array $context,
        ?callable $emit = null
    ): array {
        $file = $context['file'];
        $filePath = $context['filePath'];
        $originalFilename = $context['originalFilename'];
        $fileType = $context['fileType'];
        $fileSize = $context['fileSize'];
        $extractedText = $context['extractedText'];
        $title = $context['title'];
        $customPrompt = $context['customPrompt'];
        $style = $context['style'];
        $length = $context['length'];
        $startedAt = microtime(true);

        $emitStage = function (
            string $phase,
            string $stage,
            string $label,
            float $percent,
            ?int $etaSeconds = null
        ) use ($emit, $startedAt): void {
            if ($emit === null) {
                return;
            }

            $emit([
                'type' => 'progress',
                'phase' => $phase,
                'stage' => $stage,
                'label' => $label,
                'percent' => $percent,
                'elapsed_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'eta_seconds' => $etaSeconds,
            ]);
        };

        $onProgress = null;
        if ($emit !== null) {
            $onProgress = function (array $event) use ($emit): void {
                if (($event['type'] ?? null) === 'progress') {
                    $emit($event);
                }
            };
            $emitStage('prepare', 'Menyiapkan dokumen', 'Mengunggah dan menyiapkan dokumen...', 1);
        }

        try {
            $rawBase64 = null;
            $mimeType = null;

            if ($file) {
                $extracted = $this->summarizerService->extractContent($file);
                $extractedText = $extracted['text'];
                $title = $request->input('custom_title') ?: $extracted['title'];
                $fileType = $extracted['file_type'];
                $fileSize = $extracted['file_size'];
                $rawBase64 = $extracted['raw_base64'] ?? null;
                $mimeType = $extracted['mime_type'] ?? null;
            }

            $wordCountOriginal = str_word_count(strip_tags($extractedText));
            $hasVisionFallback = ! empty($rawBase64) && ! empty($mimeType);
            $canDelegateFileToPython = (
                config('services.ai.quiz_generator') === 'python'
                || config('services.ai.provider') === 'python'
            ) && ! empty($filePath);

            // Only fail if text is insufficient AND neither vision fallback nor Python file extraction is available
            if ((empty($extractedText) || $wordCountOriginal < 5) && ! $hasVisionFallback && ! $canDelegateFileToPython) {
                $summaryModel->update([
                    'title' => $title,
                    'file_type' => $fileType,
                    'file_size' => $fileSize,
                    'extracted_text' => mb_substr($extractedText, 0, 50000),
                    'word_count_original' => $wordCountOriginal,
                    'status' => 'gagal',
                    'error_message' => 'Dokumen tidak memuat teks yang cukup untuk dianalisis oleh AI.',
                ]);

                return [422, [
                    'success' => false,
                    'message' => 'Dokumen tidak memuat teks yang cukup untuk dianalisis oleh AI. Pastikan dokumen teks dapat dibaca (bukan foto/scan gambar buram).',
                ]];
            }

            $summaryModel->update([
                'title' => $title,
                'file_type' => $fileType,
                'file_size' => $fileSize,
                'extracted_text' => mb_substr($extractedText, 0, 50000),
                'word_count_original' => $wordCountOriginal,
            ]);

            $aiResult = $this->summarizerService->summarize(
                text: $extractedText,
                title: $title,
                customPrompt: $customPrompt,
                style: $style,
                length: $length,
                focus: $request->input('focus_topic'),
                user: Auth::user(),
                rawBase64: $rawBase64,
                mimeType: $mimeType,
                filePath: $file && $filePath ? Storage::disk('local')->path($filePath) : null,
                originalFilename: $file ? $originalFilename : null,
                grade: $request->filled('kelas_level')
                    ? 'Grade '.(int) $request->input('kelas_level')
                    : null,
                onProgress: $onProgress
            );

            // The AI (or the keyword guardrail) rejected the document as non-math content.
            if (! empty($aiResult['rejected'])) {
                $summaryModel->update([
                    'title' => $title,
                    'file_type' => $fileType,
                    'file_size' => $fileSize,
                    'extracted_text' => mb_substr($extractedText, 0, 50000),
                    'word_count_original' => $wordCountOriginal,
                    'summary' => $aiResult['summary'],
                    'status' => 'gagal',
                    'error_message' => 'Dokumen tidak berkaitan dengan matematika SD.',
                ]);

                return [422, [
                    'success' => false,
                    'rejected' => true,
                    'message' => 'Dokumen ini tidak terdeteksi sebagai materi matematika SD. RoboMath hanya memproses dokumen matematika (operasi hitung, pecahan, geometri, data, dll). Silakan unggah dokumen matematika yang sesuai.',
                ]];
            }

            $wordCountSummary = $aiResult['word_count'];
            $defaultPoints = max(1, min(100, (int) $request->input('points', 10)));
            $generatedQuizzes = $this->parseQuizzesFromMarkdown(
                $aiResult['summary'],
                'sedang',
                $defaultPoints
            );

            if ($generatedQuizzes === []) {
                throw new \UnexpectedValueException('AI did not produce parseable quiz questions.');
            }

            $emitStage('save', 'Menyimpan paket soal', 'Menyimpan topik dan butir soal ke basis data...', 96, 2);

            [$topic, $generatedQuizCount] = DB::transaction(function () use (
                $summaryModel,
                $aiResult,
                $extractedText,
                $topicTitle,
                $request,
                $generatedQuizzes
            ): array {
                $summaryModel->update([
                    'summary' => $aiResult['summary'],
                    'key_points' => $aiResult['key_points'],
                    'summary_style' => $request->input('summary_style', 'kuis_latihan'),
                    'summary_length' => $request->input('summary_length', '5_soal'),
                    'word_count_summary' => $aiResult['word_count'],
                    'ai_provider' => $aiResult['provider'],
                    'status' => 'selesai',
                    'error_message' => null,
                ]);

                foreach ($this->summarizerService->chunkText($extractedText) as $index => $content) {
                    $summaryModel->chunks()->create([
                        'position' => $index + 1,
                        'content' => $content,
                    ]);
                }

                $description = implode(' ', array_slice($aiResult['key_points'], 0, 5));
                if ($description === '') {
                    $description = Str::limit(strip_tags($aiResult['summary']), 1000);
                }

                $topic = Topic::create([
                    'document_summary_id' => $summaryModel->id,
                    'title' => $topicTitle,
                    'slug' => Str::slug(mb_substr($topicTitle, 0, 180)).'-dokumen-'.$summaryModel->id,
                    'description' => $description,
                    'icon' => '📘',
                    'color' => '#2563EB',
                    'kelas_level' => 3,
                    'order' => (int) Topic::where('kelas_level', 3)->max('order') + 1,
                    'category' => $request->input('topic_category', 'dekomposisi'),
                    'is_active' => false,
                    'review_status' => 'pending',
                ]);

                foreach ($generatedQuizzes as $generatedQuiz) {
                    $topic->quizzes()->create([
                        'document_summary_id' => $summaryModel->id,
                        'type' => $generatedQuiz['type'],
                        'question' => $generatedQuiz['question'],
                        'options' => $generatedQuiz['options'],
                        'correct_answer' => $generatedQuiz['correct_answer'],
                        'explanation' => $generatedQuiz['explanation'],
                        'difficulty' => $generatedQuiz['difficulty'],
                        'points' => $generatedQuiz['points'],
                        'is_active' => false,
                        'review_status' => 'pending',
                    ]);
                }

                return [$topic, count($generatedQuizzes)];
            });

            $emitStage('save', 'Menyimpan paket soal', 'Menyelesaikan penyimpanan paket soal...', 99, 1);
        } catch (\InvalidArgumentException $exception) {
            Log::warning('RoboMath document rejected due to unreadable content.', [
                'document_summary_id' => $summaryModel->id,
                'exception' => $exception->getMessage(),
            ]);

            $summaryModel->update([
                'status' => 'gagal',
                'error_message' => $exception->getMessage(),
            ]);

            return [422, [
                'success' => false,
                'message' => $exception->getMessage(),
            ]];
        } catch (\UnexpectedValueException $exception) {
            Log::warning('RoboMath document processing produced no quiz questions.', [
                'document_summary_id' => $summaryModel->id,
                'exception' => $exception->getMessage(),
            ]);

            $summaryModel->update([
                'status' => 'gagal',
                'error_message' => $exception->getMessage(),
            ]);

            return [422, [
                'success' => false,
                'message' => $exception->getMessage(),
            ]];
        } catch (\Exception $exception) {
            Log::error('RoboMath document workflow failed.', [
                'document_summary_id' => $summaryModel->id,
                'exception' => $exception->getMessage(),
            ]);

            $summaryModel->update([
                'status' => 'gagal',
                'error_message' => 'Gagal memproses dokumen.',
            ]);

            return [500, [
                'success' => false,
                'message' => 'Dokumen gagal diproses oleh sistem. Silakan coba kembali.',
            ]];
        }

        $reductionRatio = $wordCountOriginal > 0
            ? max(0, min(99, (int) round((1 - ($wordCountSummary / $wordCountOriginal)) * 100)))
            : 0;

        return [200, [
            'success' => true,
            'summary_id' => $summaryModel->id,
            'title' => $title,
            'original_filename' => $originalFilename,
            'file_type' => strtoupper($fileType),
            'file_size_formatted' => $summaryModel ? $summaryModel->formatted_file_size : $this->formatBytes($fileSize),
            'word_count_original' => $wordCountOriginal,
            'word_count_summary' => $wordCountSummary,
            'compression_ratio' => $reductionRatio,
            'summary_markdown' => $aiResult['summary'],
            'key_points' => $aiResult['key_points'],
            'provider' => $aiResult['provider'],
            'status' => $summaryModel->status,
            'topic_id' => $topic->id,
            'topic_title' => $topic->title,
            'quiz_count' => $generatedQuizCount,
            'review_url' => route('admin.ai-recommendations.index', [
                'q' => $topic->title,
            ]),
            'created_at' => now()->translatedFormat('d F Y, H:i'),
        ]];
    }

    /**
     * Tampilkan detail riwayat ringkasan spesifik (JSON untuk modal).
     */
    public function show(DocumentSummary $summary): JsonResponse
    {
        return response()->json([
            'id' => $summary->id,
            'title' => $summary->title,
            'original_filename' => $summary->original_filename,
            'file_type' => strtoupper($summary->file_type),
            'file_size' => $summary->formatted_file_size,
            'word_count_original' => $summary->word_count_original,
            'word_count_summary' => $summary->word_count_summary,
            'compression_ratio' => $summary->compression_ratio,
            'summary_style' => $summary->style_label,
            'summary' => $summary->summary,
            'key_points' => $summary->key_points ?? [],
            'ai_provider' => $summary->ai_provider,
            'status' => $summary->status,
            'created_at' => $summary->created_at->translatedFormat('d F Y, H:i'),
            'user_name' => $summary->user?->name ?? 'Admin',
        ]);
    }

    /**
     * Unduh berkas ringkasan dalam format Markdown / Teks.
     */
    public function downloadText(DocumentSummary $summary): StreamedResponse
    {
        $safeTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $summary->title);
        $fileName = "Ringkasan_RoboMath_{$safeTitle}.md";

        $content = "# Ringkasan Dokumen: {$summary->title}\n\n";
        $content .= "- **Berkas Sumber:** {$summary->original_filename} ({$summary->formatted_file_size})\n";
        $content .= "- **Tanggal Ringkas:** {$summary->created_at->format('d/m/Y H:i')}\n";
        $content .= "- **Gaya Ringkasan:** {$summary->style_label}\n";
        $content .= "- **Kata Asli:** {$summary->word_count_original} kata -> **Ringkasan:** {$summary->word_count_summary} kata (Hemat {$summary->compression_ratio}%)\n\n";
        $content .= "---\n\n";
        $content .= $summary->summary."\n\n";

        if (! empty($summary->key_points)) {
            $content .= "\n### 📌 Poin Kunci Utama:\n";
            foreach ($summary->key_points as $index => $point) {
                $num = $index + 1;
                $content .= "{$num}. {$point}\n";
            }
        }

        $content .= "\n\n---\n*Diringkas otomatis oleh Asisten AI RoboMath.*";

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $fileName, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
        ]);
    }

    /**
     * Hapus riwayat ringkasan.
     */
    public function destroy(DocumentSummary $summary)
    {
        if ($summary->file_path && Storage::disk('local')->exists($summary->file_path)) {
            Storage::disk('local')->delete($summary->file_path);
        }

        $summary->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Riwayat ringkasan berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Riwayat ringkasan berhasil dihapus.');
    }

    /**
     * Parse AI-generated quiz markdown and publish questions to student quiz bank.
     */
    public function publishToStudents(Request $request): JsonResponse
    {
        $request->validate([
            'topic_id' => ['required', 'exists:topik,id,kelas_level,3,is_active,1,review_status,approved'],
            'summary_id' => ['nullable', 'exists:dokumen,id'],
            'markdown' => ['required', 'string', 'min:20'],
            'difficulty' => ['nullable', 'in:mudah,sedang,sulit'],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $topic = Topic::findOrFail($request->topic_id);
        $summaryId = $request->input('summary_id');
        $markdown = $request->input('markdown');
        $difficulty = $request->input('difficulty', 'sedang');
        $defaultPoints = (int) $request->input('points', 10);
        $preserveEssay = $request->boolean('as_essay')
            || $request->input('type') === 'essay';

        $quizzes = $this->parseQuizzesFromMarkdown($markdown, $difficulty, $defaultPoints, $preserveEssay);

        if (empty($quizzes)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mendeteksi butir soal dari dokumen. Pastikan dokumen memuat soal dan kunci jawaban yang jelas.',
            ], 422);
        }

        $created = DB::transaction(function () use ($quizzes, $summaryId, $topic): int {
            if ($summaryId) {
                DocumentSummary::whereKey($summaryId)->lockForUpdate()->firstOrFail();
            }

            $pendingQuizzes = $summaryId
                ? Quiz::where('document_summary_id', $summaryId)
                    ->where('review_status', 'pending')
                    ->where('is_active', false)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                : collect();

            foreach ($quizzes as $index => $question) {
                $attributes = [
                    'topic_id' => $topic->id,
                    'lesson_id' => null,
                    'document_summary_id' => $summaryId,
                    'type' => $question['type'],
                    'question' => $question['question'],
                    'options' => $question['options'],
                    'correct_answer' => $question['correct_answer'],
                    'explanation' => $question['explanation'],
                    'difficulty' => $question['difficulty'],
                    'points' => $question['points'],
                    'is_active' => false,
                    'review_status' => 'pending',
                ];
                $pendingQuiz = $pendingQuizzes->get($index);

                if ($pendingQuiz) {
                    $pendingQuiz->update($attributes);

                    continue;
                }

                Quiz::create($attributes);
            }

            foreach ($pendingQuizzes->slice(count($quizzes)) as $unusedQuiz) {
                $unusedQuiz->delete();
            }

            if ($summaryId) {
                $draftTopics = Topic::where('document_summary_id', $summaryId)
                    ->where('id', '!=', $topic->id)
                    ->where('review_status', 'pending')
                    ->where('is_active', false)
                    ->get();

                foreach ($draftTopics as $draftTopic) {
                    if ($draftTopic->quizzes()->doesntExist()) {
                        $draftTopic->delete();
                    }
                }
            }

            return count($quizzes);
        });

        $reviewUrl = route('admin.ai-recommendations.topics.show', [
            'topic' => $topic,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'count' => $created,
            'topic' => $topic->title,
            'review_url' => $reviewUrl,
            'message' => "{$created} butir soal dari modul berhasil diajukan ke halaman Review AI untuk topik \"{$topic->title}\". Silakan tinjau dan setujui agar soal dapat dikirim ke siswa!",
        ]);
    }

    /**
     * Parse structured quiz question blocks and optionally preserve legacy essay submissions.
     *
     * @return array<int, array{type: string, question: string, options: ?array<string,string>, correct_answer: string, explanation: string, difficulty: string, points: int}>
     */
    protected function parseQuizzesFromMarkdown(
        string $markdown,
        string $difficulty,
        int $defaultPoints,
        bool $preserveEssay = false
    ): array {
        $quizzes = [];

        // Match each ### Soal N block
        $pattern = '/###\s*(?:📝|🌟)?\s*Soal\s*(\d+)([\s\S]*?)(?=###\s*(?:📝|🌟)?\s*Soal\s*\d+|###\s*📌|$)/i';
        preg_match_all($pattern, $markdown, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $block = $match[2];

            // Extract question body (lines before options / blockquotes)
            $lines = explode("\n", $block);
            $bodyLines = [];
            $optionLines = [];
            $inOptions = false;

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (empty($trimmed) || preg_match('/^###/i', $trimmed)) {
                    continue;
                }
                if (preg_match('/^(?:[-*]\s*)?([A-D])[\.)\s]\s+(.+)$/i', $trimmed)) {
                    $inOptions = true;
                }
                if ($inOptions) {
                    $optionLines[] = $trimmed;
                } elseif (! preg_match('/^(?:🔑|💡|\*\*🔑|\*\*💡|Kunci|Pembahasan|>)/i', $trimmed)) {
                    $bodyLines[] = preg_replace('/^#+\s*/', '', $trimmed);
                }
            }

            $questionText = trim(preg_replace('/[*_#]/', '', implode(' ', $bodyLines)));
            if (strlen($questionText) < 5) {
                continue;
            }

            // Extract options A–D
            $options = [];
            foreach ($optionLines as $optLine) {
                if (preg_match('/^(?:[-*]\s*)?([A-D])[\.)\s]\s+(.+)$/i', $optLine, $m)) {
                    $letter = strtoupper($m[1]);
                    $text = trim(preg_replace('/[*_]/', '', $m[2]));
                    if ($text && ! isset($options[$letter])) {
                        $options[$letter] = $text;
                    }
                }
            }

            // Extract explanation
            $explanation = '';
            if (preg_match('/(?:💡\s*Pembahasan(?:\s*Seru|\s*&\s*Langkah)?|Pembahasan(?:\s*&\s*Langkah)?)\s*:\s*\*?\*?\s*([^\n\r#]+)/i', $block, $em)) {
                $explanation = trim(preg_replace('/[*_>]/', '', $em[1]));
            }

            // Extract answer key or synthesize four options when the source has none.
            $correctAnswer = '';
            if (count($options) === 4) {
                if (preg_match('/(?:🔑\s*Kunci\s*Jawaban|Kunci\s*Jawaban)\s*:\s*\*?\*?\s*([A-D](?:\s*[-–]\s*\S+)?)/i', $block, $km)) {
                    $correctAnswer = strtoupper(trim(preg_replace('/[*_>\s]/', '', substr($km[1], 0, 1))));
                }
                if (! $correctAnswer || ! isset($options[$correctAnswer])) {
                    $correctAnswer = array_key_first($options);
                }
            } else {
                $rawKey = '';
                if (preg_match('/(?:🔑\s*Kunci\s*Jawaban|Kunci\s*Jawaban)\s*:\s*\*?\*?\s*([^\n\r>]+)/i', $block, $km)) {
                    $rawKey = trim(preg_replace('/[*_>]/', '', $km[1]));
                }
                if (preg_match('/^([A-D])(?:\s*[-.)]\s*|\s*$)/i', $rawKey, $answerLetterMatch)
                    && isset($options[strtoupper($answerLetterMatch[1])])
                ) {
                    $rawKey = $options[strtoupper($answerLetterMatch[1])];
                }
                if (empty($rawKey)) {
                    $rawKey = 'Sesuai dengan pembahasan dan materi konsep pembelajaran.';
                }

                if ($preserveEssay) {
                    $type = 'essay';
                    $options = null;
                    $correctAnswer = $rawKey;
                    $explanation = $explanation !== '' ? $explanation : $rawKey;
                } else {
                    $synthesized = $this->synthesizeOptionsFromRawKey($rawKey);
                    $options = $synthesized['options'];
                    $correctAnswer = $synthesized['correct_answer'];
                    if (empty($explanation)) {
                        $explanation = "Jawaban yang tepat adalah opsi {$correctAnswer}: {$synthesized['correct_text']}.";
                    }
                }
            }

            $quizzes[] = [
                'type' => $preserveEssay && $options === null ? 'essay' : 'pilihan_ganda',
                'question' => $questionText,
                'options' => $options,
                'correct_answer' => $correctAnswer,
                'explanation' => $explanation,
                'difficulty' => $difficulty,
                'points' => $defaultPoints,
            ];
        }

        return $quizzes;
    }

    /**
     * Synthesize 4 plausible multiple-choice options from an essay answer key.
     *
     * @return array{options: array<string,string>, correct_answer: string, correct_text: string}
     */
    protected function synthesizeOptionsFromRawKey(string $rawKey): array
    {
        $cleanKey = trim(preg_replace('/\s+/', ' ', $rawKey));
        $correctText = mb_strlen($cleanKey) > 95 ? mb_substr($cleanKey, 0, 92).'...' : $cleanKey;

        $distractors = [];

        // Check for numbers in answer key to generate numerical distractors
        if (preg_match('/\b(\d+)\b/', $correctText, $numMatch)) {
            $num = (int) $numMatch[1];
            $d1 = max(1, $num - 1);
            $d2 = $num + 1;
            $d3 = $num + 2;
            $distractors[] = preg_replace('/\b'.preg_quote((string) $num, '/').'\b/', (string) $d1, $correctText, 1);
            $distractors[] = preg_replace('/\b'.preg_quote((string) $num, '/').'\b/', (string) $d2, $correctText, 1);
            $distractors[] = preg_replace('/\b'.preg_quote((string) $num, '/').'\b/', (string) $d3, $correctText, 1);
        }

        // Generic distractor pool
        $genericPool = [
            'Belum dapat dipastikan dari data dokumen materi',
            'Hanya sebagian kelompok yang ditugaskan',
            'Semua kelompok bertugas di waktu yang sama',
            'Tidak ada pasangan yang memenuhi kriteria',
            'Informasi berbeda dengan petunjuk di dokumen',
        ];

        foreach ($genericPool as $poolItem) {
            if (count($distractors) >= 3) {
                break;
            }
            if (! in_array($poolItem, $distractors) && $poolItem !== $correctText) {
                $distractors[] = $poolItem;
            }
        }

        // Randomize placement
        $letters = ['A', 'B', 'C', 'D'];
        $correctLetter = $letters[array_rand($letters)];
        $options = [];
        $dIndex = 0;

        foreach ($letters as $letter) {
            if ($letter === $correctLetter) {
                $options[$letter] = $correctText;
            } else {
                $options[$letter] = $distractors[$dIndex++] ?? 'Pilihan jawaban lainnya';
            }
        }

        return [
            'options' => $options,
            'correct_answer' => $correctLetter,
            'correct_text' => $correctText,
        ];
    }

    /**
     * Format bytes into human readable string.
     */
    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
