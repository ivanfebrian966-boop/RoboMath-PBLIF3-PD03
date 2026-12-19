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

        $response->assertSee('Tahap 1')
            ->assertSee($topic->title)
            ->assertSee('Setujui topik & lihat soal')
            ->assertDontSee($question);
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
            ->assertSee('Tahap 2')
            ->assertSee($quiz->question)
            ->assertSee('Setujui semua menunggu');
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
