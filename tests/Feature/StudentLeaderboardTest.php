<?php

namespace Tests\Feature;

use App\Models\ClassRoom;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_topic_progress_uses_current_approved_quizzes_and_attempts(): void
    {
        $student = User::factory()->create([
            'role' => 'siswa',
            'kelas' => 3,
        ]);
        $teacher = User::factory()->create(['role' => 'guru']);
        $classRoom = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Kelas 3A',
            'code' => Str::upper(Str::random(8)),
            'kelas_level' => 3,
        ]);
        $classRoom->students()->attach($student->id);

        $readyTopic = $this->createTopic('Urutan', 1);
        $pendingTopic = $this->createTopic('Topik Belum Direview', 2);
        $classRoom->topics()->attach([$readyTopic->id, $pendingTopic->id]);

        $firstQuiz = $this->createQuiz($readyTopic, 'Soal pertama', 'approved');
        $secondQuiz = $this->createQuiz($readyTopic, 'Soal kedua', 'approved');
        $this->createQuiz($readyTopic, 'Soal menunggu review', 'pending');
        $this->createQuiz($pendingTopic, 'Soal pending saja', 'pending');

        QuizAttempt::create([
            'user_id' => $student->id,
            'quiz_id' => $firstQuiz->id,
            'answer' => 'A',
            'is_correct' => true,
            'points_earned' => 10,
        ]);
        QuizAttempt::create([
            'user_id' => $student->id,
            'quiz_id' => $secondQuiz->id,
            'answer' => 'B',
            'is_correct' => false,
            'points_earned' => 0,
        ]);

        $response = $this->actingAs($student)->get(route('siswa.leaderboard'));

        $response->assertOk()
            ->assertViewHas('totalQuizzes', 2)
            ->assertViewHas('completedQuizzes', 1)
            ->assertViewHas('progressPercent', 50)
            ->assertViewHas('topicProgress', function ($topics) use ($readyTopic): bool {
                return $topics->count() === 1
                    && $topics->first()->is($readyTopic)
                    && $topics->first()->quizzes_count === 2
                    && $topics->first()->completed_count === 1
                    && $topics->first()->percent == 50;
            })
            ->assertSee('Urutan')
            ->assertSee('1 / 2 soal selesai')
            ->assertDontSee('Topik Belum Direview')
            ->assertDontSee('Soal menunggu review');
    }

    private function createTopic(string $title, int $order): Topic
    {
        return Topic::create([
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => 'Topik untuk pengujian progres.',
            'kelas_level' => 3,
            'order' => $order,
            'category' => 'urutan',
            'is_active' => true,
            'review_status' => 'approved',
        ]);
    }

    private function createQuiz(Topic $topic, string $question, string $reviewStatus): Quiz
    {
        return Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'question' => $question,
            'options' => ['A' => 'Pilihan A', 'B' => 'Pilihan B'],
            'correct_answer' => 'A',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => true,
            'review_status' => $reviewStatus,
        ]);
    }
}
