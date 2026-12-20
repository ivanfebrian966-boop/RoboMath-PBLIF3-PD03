<?php

namespace Tests\Feature\Admin;

use App\Models\AiRecommendation;
use App\Models\Quiz;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiRecommendationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_review_page_shows_pending_topics_without_their_questions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik Pecahan Baru', 'pending', false);
        $question = 'Soal yang menunggu persetujuan topik';
        $this->createQuiz($topic, $question);

        $response = $this->actingAs($admin)->get(route('admin.ai-recommendations.index'));

        $response->assertSee('Perlu ditinjau')
            ->assertSee($topic->title)
            ->assertSee('Setujui topik')
            ->assertDontSee($question);
    }

    public function test_review_page_lists_approved_topics_with_questions_and_links_to_all_statuses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik yang memiliki soal pending', 'approved', true);
        $this->createQuiz($topic, 'Soal yang perlu ditinjau dari topik aktif');
        $approvedQuiz = $this->createQuiz($topic, 'Soal yang sudah disetujui dari topik aktif');
        $approvedQuiz->update([
            'review_status' => 'approved',
            'is_active' => true,
        ]);
        $reviewUrl = route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => 'pending']);

        $response = $this->actingAs($admin)->get(route('admin.ai-recommendations.index'));

        $response->assertOk()
            ->assertSee('Perlu ditinjau')
            ->assertSee($topic->title)
            ->assertSee('Menunggu')
            ->assertSee('Disetujui')
            ->assertSee('Ditolak')
            ->assertSee('Tinjau 1 soal')
            ->assertSee($reviewUrl, false)
            ->assertSee('Tidak ada topik baru yang menunggu persetujuan.');
    }

    public function test_topics_with_only_approved_or_rejected_questions_remain_visible_in_review_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik dengan riwayat review', 'approved', true);
        $approvedQuestion = $this->createQuiz($topic, 'Soal yang sudah disetujui sebelumnya');
        $approvedQuestion->update([
            'review_status' => 'approved',
            'is_active' => true,
        ]);
        $rejectedQuestion = $this->createQuiz($topic, 'Soal yang sudah ditolak sebelumnya');
        $rejectedQuestion->update(['review_status' => 'rejected']);

        $response = $this->actingAs($admin)->get(route('admin.ai-recommendations.index'));

        $response->assertSee($topic->title)
            ->assertSee('Selesai ditinjau')
            ->assertSee('Lihat riwayat')
            ->assertSee(route('admin.ai-recommendations.topics.show', [
                'topic' => $topic,
                'status' => 'all',
            ]), false);

        $this->get(route('admin.ai-recommendations.topics.show', [
            'topic' => $topic,
            'status' => 'all',
        ]))
            ->assertSee($approvedQuestion->question)
            ->assertSee($rejectedQuestion->question)
            ->assertSee('Disetujui')
            ->assertSee('Ditolak');
    }

    public function test_pending_filter_shows_topics_with_questions_and_new_topics_awaiting_approval(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pendingTopic = $this->createTopic('Topik baru menunggu persetujuan', 'pending', false);
        $this->createQuiz($pendingTopic, 'Soal pada topik baru');

        $activeTopic = $this->createTopic('Topik dengan soal pending', 'approved', true);
        $this->createQuiz($activeTopic, 'Soal pending pada topik aktif');
        $approvedQuiz = $this->createQuiz($activeTopic, 'Soal disetujui pada topik aktif');
        $approvedQuiz->update([
            'review_status' => 'approved',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.ai-recommendations.index', [
            'filter' => 'pending',
        ]));

        $response->assertSee($activeTopic->title)
            ->assertSee($pendingTopic->title)
            ->assertSee('Menunggu')
            ->assertSee('Disetujui')
            ->assertSee('1 soal menunggu');
    }

    public function test_history_filter_shows_only_topics_with_completed_question_reviews(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pendingTopic = $this->createTopic('Topik soal menunggu', 'approved', true);
        $this->createQuiz($pendingTopic, 'Pertanyaan yang menunggu');

        $historyTopic = $this->createTopic('Topik soal selesai ditinjau', 'approved', true);
        $approvedQuestion = $this->createQuiz($historyTopic, 'Pertanyaan yang disetujui');
        $approvedQuestion->update(['review_status' => 'approved', 'is_active' => true]);
        $rejectedQuestion = $this->createQuiz($historyTopic, 'Pertanyaan yang ditolak');
        $rejectedQuestion->update(['review_status' => 'rejected']);

        $this->actingAs($admin)
            ->get(route('admin.ai-recommendations.index', ['filter' => 'history']))
            ->assertSee($historyTopic->title)
            ->assertDontSee($pendingTopic->title)
            ->assertSee('Selesai ditinjau')
            ->assertSee('Lihat riwayat');
    }

    public function test_review_queue_shows_five_topics_per_page_and_preserves_filters_in_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topics = collect(range(1, 6))->map(function (int $number): Topic {
            $topic = $this->createTopic('Topik antrean '.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'approved', true);
            $this->createQuiz($topic, 'Pertanyaan '.$number);

            return $topic;
        });

        $this->actingAs($admin)
            ->get(route('admin.ai-recommendations.index', ['filter' => 'pending', 'kelas' => '3']))
            ->assertSee($topics[0]->title)
            ->assertSee($topics[4]->title)
            ->assertDontSee($topics[5]->title)
            ->assertSee(e(route('admin.ai-recommendations.index', [
                'filter' => 'pending',
                'kelas' => '3',
                'page' => 2,
            ])), false)
            ->assertSee('Kelas 3 SD')
            ->assertSee('Semua kelas');

        $this->get(route('admin.ai-recommendations.index', [
            'filter' => 'pending',
            'kelas' => '3',
            'page' => 2,
        ]))
            ->assertSee($topics[5]->title)
            ->assertDontSee($topics[0]->title);
    }

    public function test_approving_a_topic_opens_its_question_review_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik Perkalian', 'pending', false);
        $quiz = $this->createQuiz($topic, 'Soal yang perlu ditinjau setelah topik disetujui');

        $response = $this->actingAs($admin)
            ->post(route('admin.ai-recommendations.topics.approve', $topic));

        $response->assertRedirect(route('admin.ai-recommendations.topics.show', $topic));
        $this->assertDatabaseHas('topik', [
            'id' => $topic->id,
            'review_status' => 'approved',
            'is_active' => true,
        ]);

        $this->get(route('admin.ai-recommendations.topics.show', $topic))
            ->assertSee('Semua')
            ->assertSee($quiz->question)
            ->assertSee('Setujui semua menunggu')
            ->assertSee('Setujui soal');
    }

    public function test_rejecting_a_question_requires_a_reason_and_keeps_it_pending_when_missing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik alasan penolakan', 'approved', true);
        $quiz = $this->createQuiz($topic, 'Soal yang perlu alasan penolakan');
        $reviewUrl = route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => 'pending']);

        $this->actingAs($admin)
            ->from($reviewUrl)
            ->post(route('admin.ai-recommendations.quizzes.reject', $quiz))
            ->assertRedirect($reviewUrl)
            ->assertSessionHasErrors([
                'admin_notes' => 'Alasan penolakan wajib diisi.',
            ]);

        $this->assertDatabaseHas('soal', [
            'id' => $quiz->id,
            'review_status' => 'pending',
            'admin_notes' => null,
        ]);
    }

    public function test_rejecting_a_question_saves_the_reason_and_opens_its_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik riwayat penolakan', 'approved', true);
        $quiz = $this->createQuiz($topic, 'Soal dengan jawaban kurang tepat');
        $reason = 'Pilihan jawaban tidak sesuai dengan kunci yang ditentukan.';
        $historyUrl = route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => 'rejected']);

        $this->actingAs($admin)
            ->post(route('admin.ai-recommendations.quizzes.reject', $quiz), ['admin_notes' => $reason])
            ->assertRedirect($historyUrl);

        $this->assertDatabaseHas('soal', [
            'id' => $quiz->id,
            'review_status' => 'rejected',
            'is_active' => false,
            'admin_notes' => $reason,
        ]);

        $this->get($historyUrl)
            ->assertSee($quiz->question)
            ->assertSee('Alasan ditolak')
            ->assertSee($reason);
    }

    public function test_bulk_rejection_saves_the_reason_on_every_question_and_shows_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik penolakan massal', 'approved', true);
        $firstQuestion = $this->createQuiz($topic, 'Soal pertama untuk ditolak');
        $secondQuestion = $this->createQuiz($topic, 'Soal kedua untuk ditolak');
        $reason = 'Soal pada topik ini belum sesuai dengan materi.';
        $historyUrl = route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => 'rejected']);

        $this->actingAs($admin)
            ->post(route('admin.ai-recommendations.topics.reject-all', $topic), ['admin_notes' => $reason])
            ->assertRedirect($historyUrl);

        foreach ([$firstQuestion, $secondQuestion] as $question) {
            $this->assertDatabaseHas('soal', [
                'id' => $question->id,
                'review_status' => 'rejected',
                'admin_notes' => $reason,
            ]);
        }

        $this->get($historyUrl)
            ->assertSee($firstQuestion->question)
            ->assertSee($secondQuestion->question)
            ->assertSee($reason);
    }

    public function test_question_review_only_shows_questions_from_the_selected_topic(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik Disetujui', 'approved', true);
        $otherTopic = $this->createTopic('Topik Lain', 'approved', true);

        $quiz = $this->createQuiz($topic, 'Soal untuk topik ini');
        $otherQuiz = $this->createQuiz($otherTopic, 'Soal dari topik lain');

        $response = $this->actingAs($admin)
            ->get(route('admin.ai-recommendations.topics.show', $topic));

        $response->assertSee($quiz->question)
            ->assertDontSee($otherQuiz->question);
    }

    public function test_question_history_shows_six_questions_per_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik riwayat dengan banyak soal', 'approved', true);
        $questions = collect(range(1, 7))->map(function (int $number) use ($topic): Quiz {
            $quiz = $this->createQuiz($topic, 'Soal riwayat '.$number);
            $quiz->update(['review_status' => 'approved', 'is_active' => true]);

            return $quiz;
        });

        $this->actingAs($admin)
            ->get(route('admin.ai-recommendations.topics.show', ['topic' => $topic, 'status' => 'all']))
            ->assertSee($questions[0]->question)
            ->assertSee($questions[5]->question)
            ->assertDontSee($questions[6]->question);

        $this->get(route('admin.ai-recommendations.topics.show', [
            'topic' => $topic,
            'status' => 'all',
            'page' => 2,
        ]))
            ->assertSee($questions[6]->question)
            ->assertDontSee($questions[0]->question);
    }

    public function test_pending_topic_cannot_open_question_review_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik Belum Disetujui', 'pending', false);

        $this->actingAs($admin)
            ->get(route('admin.ai-recommendations.topics.show', $topic))
            ->assertRedirect(route('admin.ai-recommendations.index'))
            ->assertSessionHasErrors('topic');
    }

    public function test_admin_cannot_approve_a_topic_outside_grade_three(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $topic = $this->createTopic('Topik Kelas Lama', 'pending', false);
        $topic->update(['kelas_level' => 4]);

        $this->actingAs($admin)
            ->post(route('admin.ai-recommendations.topics.approve', $topic))
            ->assertSessionHasErrors('topic');

        $this->assertDatabaseHas('topik', [
            'id' => $topic->id,
            'kelas_level' => 4,
            'review_status' => 'pending',
            'is_active' => false,
        ]);
    }

    public function test_review_ai_badge_counts_only_items_available_in_the_review_queue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'siswa']);

        $pendingTopic = $this->createTopic('Topik Menunggu', 'pending', false);
        $this->createQuiz($pendingTopic, 'Soal pada topik yang menunggu');

        $approvedTopic = $this->createTopic('Topik Disetujui', 'approved', true);
        $this->createQuiz($approvedTopic, 'Soal siap direview');

        $otherGradeTopic = $this->createTopic('Topik Kelas Lain', 'approved', true);
        $otherGradeTopic->update(['kelas_level' => 4]);
        $this->createQuiz($otherGradeTopic, 'Soal kelas lain');

        AiRecommendation::create([
            'student_id' => $student->id,
            'topic_id' => $approvedTopic->id,
            'reason' => 'Rekomendasi diagnostik tidak tampil pada antrian Review AI.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSee('bg-rose-500 text-white">2</span>', false);
    }

    private function createTopic(string $title, string $reviewStatus, bool $isActive): Topic
    {
        return Topic::create([
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(8)),
            'description' => 'Topik pengujian review AI.',
            'kelas_level' => 3,
            'order' => 1,
            'category' => 'pola',
            'is_active' => $isActive,
            'review_status' => $reviewStatus,
        ]);
    }

    private function createQuiz(Topic $topic, string $question): Quiz
    {
        return Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'question' => $question,
            'options' => ['A' => 'Pilihan pertama', 'B' => 'Pilihan kedua'],
            'correct_answer' => 'A',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => false,
            'review_status' => 'pending',
        ]);
    }
}
