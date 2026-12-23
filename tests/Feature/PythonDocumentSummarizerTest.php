<?php

namespace Tests\Feature;

use App\AI\AIManager;
use App\AI\DTOs\AIChatResponse;
use App\Models\DocumentSummary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PythonDocumentSummarizerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ai.provider', 'python');
    }

    public function test_guest_cannot_upload_document_to_python_engine(): void
    {
        Http::preventStrayRequests();

        $response = $this->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
        ]);

        $response->assertUnauthorized();
    }

    public function test_siswa_cannot_upload_document_to_python_engine(): void
    {
        Http::preventStrayRequests();

        $siswa = User::factory()->create(['role' => 'siswa']);

        $response = $this->actingAs($siswa)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
        ]);

        $response->assertRedirect(route('siswa.dashboard'));
    }

    public function test_admin_upload_renders_python_summary_and_questions(): void
    {
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($this->pythonPayload(), 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $file = UploadedFile::fake()->createWithContent('penjumlahan.txt', $this->materialText());

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'document_file' => $file,
            'custom_title' => 'Penjumlahan Bilangan Cacah sampai 100',
            'kelas_level' => 3,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quiz_count', 5)
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('title', 'Penjumlahan Bilangan Cacah sampai 100')
            ->assertSee('Ringkasan Materi')
            ->assertSee('Penjumlahan menggabungkan bilangan.');

        $this->assertStringContainsString('python', (string) $response->json('provider'));

        $summary = DocumentSummary::firstOrFail();
        $this->assertSame('selesai', $summary->status);
        $this->assertSame(5, $summary->topics()->firstOrFail()->quizzes()->count());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://127.0.0.1:8765/analyze'
                && $request->hasHeader('X-AI-Token', 'algokids-local-secret')
                && $request->hasHeader('X-Filename', 'penjumlahan.txt')
                && $request->hasHeader('X-Question-Count', '5')
                && $request->hasHeader('X-Grade', 'Grade 3')
                && str_contains($request->body(), 'Penjumlahan adalah operasi');
        });
    }

    public function test_streamed_python_progress_is_forwarded_to_browser(): void
    {
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');
        Http::preventStrayRequests();

        $events = [
            [
                'type' => 'progress',
                'phase' => 'read',
                'stage' => 'Membaca dokumen',
                'label' => 'Membaca halaman 2 dari 2',
                'percent' => 15,
                'current' => 2,
                'total' => 2,
                'unit' => 'halaman',
                'speed' => 1.5,
                'eta_seconds' => 12,
                'elapsed_ms' => 800,
            ],
            [
                'type' => 'progress',
                'phase' => 'generate',
                'stage' => 'Menyusun soal',
                'label' => 'Menyusun soal 5 dari 5...',
                'percent' => 90,
                'current' => 5,
                'total' => 5,
                'unit' => 'soal',
                'speed' => 0.8,
                'eta_seconds' => 4,
                'elapsed_ms' => 2400,
            ],
            ['type' => 'result', 'result' => $this->pythonPayload()],
        ];
        $body = implode("\n", array_map(
            static fn (array $event): string => json_encode($event, JSON_UNESCAPED_UNICODE),
            $events
        ))."\n";

        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($body, 200, [
                'Content-Type' => 'application/x-ndjson; charset=utf-8',
            ]),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $file = UploadedFile::fake()->createWithContent('penjumlahan.txt', $this->materialText());

        $response = $this->actingAs($admin)->post(
            route('admin.document-summarizer.summarize'),
            [
                'document_file' => $file,
                'custom_title' => 'Penjumlahan Sampai 10',
            ],
            [
                'Accept' => 'application/x-ndjson',
                'X-Stream-Progress' => '1',
            ]
        );

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/x-ndjson; charset=utf-8');

        $lines = array_values(array_filter(explode("\n", trim((string) $response->streamedContent()))));
        $streamEvents = array_map(
            static fn (string $line): array => json_decode($line, true),
            $lines
        );

        $progressEvents = array_values(array_filter(
            $streamEvents,
            static fn (array $event): bool => ($event['type'] ?? null) === 'progress'
        ));
        $this->assertNotEmpty($progressEvents);
        $this->assertContains('Membaca halaman 2 dari 2', array_column($progressEvents, 'label'));
        $this->assertContains('Menyusun soal 5 dari 5...', array_column($progressEvents, 'label'));

        $percents = array_map(static fn (array $event): float => (float) $event['percent'], $progressEvents);
        $sortedPercents = $percents;
        sort($sortedPercents);
        $this->assertSame($sortedPercents, $percents);
        $this->assertSame(100.0, end($percents));

        $resultEvent = end($streamEvents);
        $this->assertSame('result', $resultEvent['type']);
        $this->assertTrue($resultEvent['result']['success']);
        $this->assertSame(5, $resultEvent['result']['quiz_count']);
        $this->assertSame('selesai', DocumentSummary::firstOrFail()->status);
    }

    public function test_python_engine_rejects_unsupported_upload_format(): void
    {
        Http::preventStrayRequests();

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'document_file' => UploadedFile::fake()->image('gambar.png'),
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('document_file');
        Http::assertNothingSent();
    }

    public function test_direct_text_is_sent_as_txt_to_python_engine(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($this->pythonPayload(), 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'Materi Penjumlahan',
            'custom_prompt' => 'Buat 3 soal tentang penjumlahan',
        ]);

        $response->assertOk()->assertJsonPath('quiz_count', 5);

        Http::assertSent(function (Request $request): bool {
            return $request->hasHeader('X-Filename', 'Materi%20Penjumlahan.txt')
                && $request->hasHeader('X-Question-Count', '3');
        });
    }

    public function test_python_engine_failure_does_not_create_unrelated_local_questions(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response(['error' => 'down'], 500),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'Materi Bilangan',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'Mesin AI Python tidak tersedia. Jalankan ai/start-server.bat lalu coba kembali.'
            );
        $this->assertDatabaseCount('soal', 0);
        $this->assertSame('gagal', DocumentSummary::firstOrFail()->status);
    }

    public function test_python_failure_falls_back_to_the_configured_ai_provider(): void
    {
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response(['error' => 'down'], 500),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->mock(AIManager::class)
            ->shouldReceive('chat')
            ->once()
            ->andReturn(new AIChatResponse(
                "## Paket Soal\n\n### 📝 Soal 1\nBerapakah 3 + 4?\n"
                    ."- A. 5\n- B. 6\n- C. 7\n- D. 8\n\n"
                    ."> **🔑 Kunci Jawaban:** C. 7\n"
                    ."> **💡 Pembahasan:** 3 + 4 = 7.\n\n"
                    ."### 📌 Rangkuman Konsep Kunci\n- Penjumlahan.",
                'openai'
            ));

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'Materi Penjumlahan',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quiz_count', 1);
        $this->assertStringContainsString('openai', (string) $response->json('provider'));
        $this->assertDatabaseCount('soal', 1);
    }

    public function test_python_engine_saves_source_grounded_drafts_for_unmatched_math_material(): void
    {
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');
        Http::preventStrayRequests();
        $payload = $this->pythonPayload();
        $payload['detected']['material'] = 'bilangan kompleks';
        $payload['detected']['material_matched'] = false;
        $payload['warnings'][] = 'Materi belum tercakup dalam dataset kurikulum. Soal draf disusun dari dokumen dan perlu ditinjau guru.';
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($payload, 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->mock(AIManager::class)->shouldNotReceive('chat');

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => 'Bilangan kompleks adalah bilangan dengan bagian real dan imajiner. Bentuknya a + bi, dengan i sebagai akar kuadrat dari -1.',
            'custom_title' => 'Bilangan Kompleks',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quiz_count', 5);
        $this->assertStringContainsString('perlu ditinjau guru', $response->json('summary_markdown'));

        $summary = DocumentSummary::firstOrFail();
        $topic = $summary->topics()->firstOrFail();
        $this->assertSame('selesai', $summary->status);
        $this->assertStringContainsString('perlu ditinjau guru', $topic->description);
        $this->assertSame(5, $topic->quizzes()->where('review_status', 'pending')->count());
    }

    public function test_python_engine_422_returns_validation_error_without_fallback(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response([
                'error' => 'Teks pada PDF tidak dapat dibaca.',
            ], 422),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'PDF Rusak',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Teks pada PDF tidak dapat dibaca.');

        $summary = DocumentSummary::firstOrFail();
        $this->assertSame('gagal', $summary->status);
    }

    public function test_python_engine_non_math_rejection_returns_rejected_422(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response([
                'rejected' => true,
                'error' => 'Dokumen ini terdeteksi bukan materi atau soal Matematika SD.',
            ], 422),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'P3 IMK',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('rejected', true);

        $summary = DocumentSummary::firstOrFail();
        $this->assertSame('gagal', $summary->status);
    }

    public function test_essay_request_is_forwarded_but_rendered_as_multiple_choice(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($this->pythonPayload(3), 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'Materi Penjumlahan',
            'custom_prompt' => 'Buat 3 soal essay tentang penjumlahan',
        ]);

        $response->assertOk()
            ->assertJsonPath('quiz_count', 3)
            ->assertSee('- A. Jawaban 1');
        $this->assertStringNotContainsString('Tipe:** Essay', (string) $response->json('summary_markdown'));

        $this->assertDatabaseHas('soal', [
            'type' => 'pilihan_ganda',
        ]);

        Http::assertSent(function (Request $request): bool {
            return $request->hasHeader('X-Question-Type', 'pilihan_ganda')
                && $request->hasHeader('X-Question-Count', '3')
                && $request->hasHeader('X-Custom-Prompt', rawurlencode('Buat 3 soal essay tentang penjumlahan'));
        });
    }

    public function test_python_engine_essay_response_is_rejected_without_saving_questions(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($this->pythonEssayPayload(1), 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->postJson(route('admin.document-summarizer.summarize'), [
            'direct_text' => $this->materialText(),
            'custom_title' => 'Materi Penjumlahan',
            'custom_prompt' => 'Buat 1 soal essay tentang penjumlahan',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'Mesin AI Python harus menghasilkan soal pilihan ganda dengan empat opsi dan kunci jawaban yang valid.'
            );
        $this->assertDatabaseCount('soal', 0);
        $this->assertSame('gagal', DocumentSummary::firstOrFail()->status);
    }

    private function materialText(): string
    {
        return 'Kelas 3 mempelajari penjumlahan bilangan cacah sampai 100. '
            .'Penjumlahan adalah operasi menggabungkan dua kumpulan benda menjadi satu kumpulan. '
            .'Contohnya, 3 + 4 = 7. Ani memiliki 3 apel dan mendapat 4 apel lagi sehingga menjadi 7 apel.';
    }

    /**
     * @return array<string, mixed>
     */
    private function pythonPayload(int $count = 5): array
    {
        $questions = [];

        for ($number = 1; $number <= $count; $number++) {
            $questions[] = [
                'number' => $number,
                'grade' => 'Grade 3',
                'material' => 'Addition up to 100',
                'blueprint' => [
                    'question_form' => 'Reproduksi',
                    'question_context' => 'Kontekstual',
                    'answer_form' => 'Tertutup',
                    'cognitive_level' => 'Mengingat',
                    'evidence' => 'Pg. 7',
                ],
                'type' => 'pilihan_ganda',
                'question' => "Berapakah hasil penjumlahan pada soal {$number}?",
                'options' => [
                    "Jawaban {$number}",
                    'Jawaban yang salah satu',
                    'Jawaban yang salah dua',
                    'Jawaban yang salah tiga',
                ],
                'answer' => "Jawaban {$number}",
                'explanation' => 'Dihitung dari 3 + 4 = 7.',
                'source' => 'Contohnya, 3 + 4 = 7.',
                'needs_review' => false,
            ];
        }

        return [
            'engine' => 'algokids-extractive-v1',
            'document' => ['filename' => 'penjumlahan.txt', 'extension' => 'txt', 'page_count' => 1],
            'detected' => [
                'grade' => 'Grade 3',
                'material' => 'Addition up to 100',
                'material_matched' => true,
            ],
            'summary' => [
                'sentences' => [
                    'Penjumlahan menggabungkan bilangan.',
                    'Contohnya, 3 + 4 = 7.',
                ],
                'key_concepts' => ['penjumlahan', 'bilangan', 'apel'],
                'statistics' => ['sentence_count' => 4],
            ],
            'questions' => $questions,
            'warnings' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pythonEssayPayload(int $count = 3): array
    {
        $questions = [];

        for ($number = 1; $number <= $count; $number++) {
            $questions[] = [
                'number' => $number,
                'grade' => 'Grade 3',
                'material' => 'Addition up to 100',
                'blueprint' => [
                    'question_form' => 'Reproduksi',
                    'question_context' => 'Kontekstual',
                    'answer_form' => 'Terbuka',
                    'cognitive_level' => 'Memahami',
                    'evidence' => 'Pg. 7',
                ],
                'type' => 'essay',
                'question' => "Jelaskan cara menyelesaikan soal penjumlahan nomor {$number}.",
                'options' => [],
                'answer' => 'Jawaban model dari materi penjumlahan.',
                'explanation' => 'Dijelaskan menggunakan contoh 3 + 4 = 7.',
                'source' => 'Contohnya, 3 + 4 = 7.',
                'needs_review' => false,
            ];
        }

        return [
            'engine' => 'algokids-extractive-v1',
            'document' => ['filename' => 'penjumlahan.txt', 'extension' => 'txt', 'page_count' => 1],
            'detected' => [
                'grade' => 'Grade 3',
                'material' => 'Addition up to 100',
                'material_matched' => true,
            ],
            'summary' => [
                'sentences' => [
                    'Penjumlahan menggabungkan bilangan.',
                    'Contohnya, 3 + 4 = 7.',
                ],
                'key_concepts' => ['penjumlahan', 'bilangan', 'apel'],
                'statistics' => ['sentence_count' => 4],
            ],
            'questions' => $questions,
            'warnings' => [],
        ];
    }
}
