<?php

namespace Tests\Feature;

use App\Models\DocumentSummary;
use App\Models\Pengguna;
use App\Models\Quiz;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuizEssayTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_essay_quiz(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $topic = Topic::first();

        $response = $this->actingAs($admin)->post(route('admin.quizzes.store'), [
            'topic_id' => $topic->id,
            'type' => 'essay',
            'question' => 'Budi mempunyai 10 permen. Diberikan ke Siti 3 permen. Berapa sisa permen Budi dan tuliskan langkahnya?',
            'correct_answer' => 'Sisa permen Budi adalah 7 buah. Langkah: 10 - 3 = 7.',
            'explanation' => 'Pengurangan 10 dengan 3 menghasilkan 7.',
            'difficulty' => 'mudah',
            'points' => 15,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.quizzes.index'));

        $this->assertDatabaseHas('soal', [
            'topic_id' => $topic->id,
            'type' => 'essay',
            'question' => 'Budi mempunyai 10 permen. Diberikan ke Siti 3 permen. Berapa sisa permen Budi dan tuliskan langkahnya?',
            'options' => null,
            'points' => 15,
        ]);
    }

    public function test_admin_can_generate_ai_essay_quizzes(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->first();
        $topic = Topic::first();

        $response = $this->actingAs($admin)->postJson(route('admin.quizzes.generate-ai'), [
            'topic_id' => $topic->id,
            'type' => 'essay',
            'count' => 2,
            'difficulty' => 'sedang',
            'prompt' => 'Soal cerita tentang pembagian buah apel di kelas',
            'auto_save' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'auto_saved' => true,
            'saved_count' => 2,
        ]);

        $this->assertDatabaseHas('soal', [
            'topic_id' => $topic->id,
            'type' => 'essay',
        ]);
    }

    public function test_admin_generate_ai_uses_python_engine_for_essay_questions(): void
    {
        $this->seed();
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');

        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($this->pythonEssayPayload(2), 200),
        ]);

        $admin = User::where('role', 'admin')->first();
        $topic = Topic::first();

        $document = DocumentSummary::create([
            'user_id' => $admin->id,
            'title' => 'Materi Penjumlahan',
            'original_filename' => 'penjumlahan.txt',
            'file_type' => 'txt',
            'summary' => 'Ringkasan penjumlahan.',
            'extracted_text' => 'Penjumlahan adalah operasi menggabungkan dua kumpulan benda. '
                .'Contohnya, 3 + 4 = 7. Pengurangan adalah operasi mengurangi suatu bilangan. '
                .'Contoh lain, 9 - 2 = 7. Bilangan cacah dipakai untuk menghitung banyak benda.',
            'status' => 'selesai',
        ]);
        $topic->update(['document_summary_id' => $document->id]);

        $response = $this->actingAs($admin)->postJson(route('admin.quizzes.generate-ai'), [
            'topic_id' => $topic->id,
            'type' => 'essay',
            'count' => 2,
            'difficulty' => 'sedang',
            'prompt' => 'Buat soal essay tentang penjumlahan',
            'auto_save' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('saved_count', 2);

        foreach ($response->json('questions') as $question) {
            $this->assertSame('essay', $question['type']);
            $this->assertNull($question['options']);
            $this->assertNotEmpty($question['correct_answer']);
        }

        Http::assertSent(function (Request $request) use ($topic): bool {
            return $request->hasHeader('X-Question-Type', 'essay')
                && $request->hasHeader('X-History-Key', 'topic-'.$topic->id)
                && $request->hasHeader('X-Question-Count', '2');
        });
    }

    public function test_generate_ai_reads_stored_file_when_extracted_text_is_boilerplate(): void
    {
        $this->seed();
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');
        Storage::fake('local');

        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response($this->pythonEssayPayload(2), 200),
        ]);

        $admin = User::where('role', 'admin')->first();
        $topic = Topic::first();

        $contents = "%PDF-1.4 dokumen soal hasil scan\n"
            .str_repeat("Diunduh dari http://contoh.test Soal UN Halaman 1\n", 20);
        Storage::disk('local')->put('documents/soal-scan.pdf', $contents);

        $document = DocumentSummary::create([
            'user_id' => $admin->id,
            'title' => 'Soal Scan',
            'original_filename' => 'soal-scan.pdf',
            'file_type' => 'pdf',
            'file_path' => 'documents/soal-scan.pdf',
            'summary' => 'Ringkasan soal.',
            'extracted_text' => str_repeat(
                "Diunduh dari http://contoh.test Soal UN Halaman 1\n\n",
                20
            ),
            'status' => 'selesai',
        ]);
        $topic->update(['document_summary_id' => $document->id]);

        $response = $this->actingAs($admin)->postJson(route('admin.quizzes.generate-ai'), [
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'count' => 2,
            'difficulty' => 'sedang',
        ]);

        $response->assertOk();

        Http::assertSent(function (Request $request) use ($contents): bool {
            return $request->body() === $contents;
        });
    }

    public function test_python_multiple_choice_questions_map_answers_to_their_displayed_options(): void
    {
        $this->seed();
        config()->set('services.ai.provider', 'openai');
        config()->set('services.ai.quiz_generator', 'python');

        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response([
                'questions' => [
                    [
                        'type' => 'pilihan_ganda',
                        'question' => 'Berapakah hasil 2 + 2?',
                        'options' => ['3', '4', '5', '6'],
                        'answer' => '4',
                        'explanation' => 'Dua ditambah dua hasilnya empat.',
                    ],
                ],
            ], 200),
        ]);

        $admin = User::where('role', 'admin')->firstOrFail();
        $topic = Topic::firstOrFail();
        $this->attachPythonMaterial($admin, $topic);

        $response = $this->actingAs($admin)->postJson(route('admin.quizzes.generate-ai'), [
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'count' => 1,
            'difficulty' => 'mudah',
            'auto_save' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('questions.0.type', 'pilihan_ganda')
            ->assertJsonPath('questions.0.options.A', '3')
            ->assertJsonPath('questions.0.options.B', '4')
            ->assertJsonPath('questions.0.correct_answer', 'B');

        $this->assertDatabaseHas('soal', [
            'topic_id' => $topic->id,
            'question' => 'Berapakah hasil 2 + 2?',
            'correct_answer' => 'B',
        ]);
    }

    public function test_python_multiple_choice_question_is_rejected_when_answer_is_not_visible(): void
    {
        $this->seed();
        config()->set('services.ai.provider', 'mock');
        config()->set('services.ai.quiz_generator', 'python');

        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8765/analyze' => Http::response([
                'questions' => [
                    [
                        'type' => 'pilihan_ganda',
                        'question' => 'Soal dengan jawaban di luar opsi yang ditampilkan.',
                        'options' => ['3', '4', '5', '6', '7'],
                        'answer' => '7',
                    ],
                ],
            ], 200),
        ]);

        $admin = User::where('role', 'admin')->firstOrFail();
        $topic = Topic::firstOrFail();
        $this->attachPythonMaterial($admin, $topic);

        $response = $this->actingAs($admin)->postJson(route('admin.quizzes.generate-ai'), [
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'count' => 1,
            'difficulty' => 'mudah',
            'auto_save' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('saved_count', 1);

        $this->assertDatabaseMissing('soal', [
            'topic_id' => $topic->id,
            'question' => 'Soal dengan jawaban di luar opsi yang ditampilkan.',
        ]);
    }

    private function attachPythonMaterial(User $admin, Topic $topic): void
    {
        $document = DocumentSummary::create([
            'user_id' => $admin->id,
            'title' => 'Materi Penjumlahan',
            'original_filename' => 'penjumlahan.txt',
            'file_type' => 'txt',
            'summary' => 'Ringkasan penjumlahan.',
            'extracted_text' => 'Penjumlahan adalah operasi menggabungkan dua kumpulan benda. '
                .'Contohnya, 3 + 4 = 7. Pengurangan adalah operasi mengurangi suatu bilangan. '
                .'Contoh lain, 9 - 2 = 7. Bilangan cacah dipakai untuk menghitung banyak benda.',
            'status' => 'selesai',
        ]);
        $topic->update(['document_summary_id' => $document->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function pythonEssayPayload(int $count = 2): array
    {
        $questions = [];

        for ($number = 1; $number <= $count; $number++) {
            $questions[] = [
                'number' => $number,
                'grade' => 'Grade 3',
                'material' => 'Addition up to 100',
                'blueprint' => [],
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
            'detected' => ['grade' => 'Grade 3', 'material' => 'Addition up to 100'],
            'summary' => [
                'sentences' => ['Penjumlahan menggabungkan bilangan.'],
                'key_concepts' => ['penjumlahan', 'bilangan'],
                'statistics' => ['sentence_count' => 1],
            ],
            'questions' => $questions,
            'warnings' => [],
        ];
    }

    public function test_student_can_answer_essay_quiz_and_get_evaluation(): void
    {
        $this->seed();

        $student = User::where('email', 'siswa@robomath.id')->firstOrFail();
        $topic = Topic::where('slug', 'bilangan-cacah-sampai-1000')->firstOrFail();

        $quiz = Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'essay',
            'question' => 'Ibu membeli 8 kue bolu dan memberikan 3 kue ke adik. Berapa sisa kue ibu?',
            'options' => null,
            'correct_answer' => 'Sisa kue ibu adalah 5 buah. Caranya 8 - 3 = 5.',
            'explanation' => '8 dikurangi 3 hasilnya 5.',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($student)->postJson(route('siswa.quiz.submit'), [
            'quiz_id' => $quiz->id,
            'answer' => 'Caranya adalah 8 - 3 = 5 kue bolu yang tersisa pada ibu.',
            'time_spent' => 20,
        ]);

        $response->assertOk();
        $response->assertJson([
            'correct' => true,
            'is_essay' => true,
        ]);

        $this->assertDatabaseHas('percobaan_soal', [
            'user_id' => $student->id,
            'quiz_id' => $quiz->id,
            'is_correct' => true,
            'answer' => 'Caranya adalah 8 - 3 = 5 kue bolu yang tersisa pada ibu.',
            'time_spent' => 20,
        ]);

        $attempt = $student->quizAttempts()->where('quiz_id', $quiz->id)->firstOrFail();
        $this->assertNotNull($attempt->sesi_belajar_id);
        $this->assertSame(10, $attempt->sesiBelajar->poin_diperoleh);
        $this->assertSame(140, $student->fresh()->total_score);

        $this->actingAs($student)->get(route('siswa.quiz.result', $topic))->assertOk();
        $this->assertNotNull($attempt->sesiBelajar->fresh()->selesai_pada);
    }

    public function test_pengguna_can_create_and_retrieve_learning_sessions(): void
    {
        $this->seed();

        $student = Pengguna::where('role', 'siswa')->firstOrFail();
        $topic = Topic::firstOrFail();

        $session = $student->sesiBelajar()->create([
            'topic_id' => $topic->id,
            'dimulai_pada' => now(),
        ]);

        $this->assertDatabaseHas('sesi_belajar', [
            'id' => $session->id,
            'user_id' => $student->id,
        ]);
        $this->assertSame($session->id, $student->sesiBelajar()->firstOrFail()->id);
    }

    public function test_student_cannot_answer_quiz_from_a_topic_not_assigned_to_their_class(): void
    {
        $this->seed();

        $student = User::where('role', 'siswa')->firstOrFail();
        $topic = Topic::create([
            'title' => 'Topik Kelas Lain',
            'slug' => 'topik-kelas-lain',
            'description' => 'Tidak ditugaskan ke kelas siswa.',
            'kelas_level' => 3,
            'order' => 99,
            'category' => 'pola',
            'is_active' => true,
            'review_status' => 'approved',
        ]);
        $quiz = Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'question' => 'Berapakah 3 + 3?',
            'options' => ['A' => '6', 'B' => '7'],
            'correct_answer' => 'A',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($student)->postJson(route('siswa.quiz.submit'), [
            'quiz_id' => $quiz->id,
            'answer' => 'A',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseMissing('percobaan_soal', [
            'user_id' => $student->id,
            'quiz_id' => $quiz->id,
        ]);
    }
}
