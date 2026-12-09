<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApprovedTeacherQuestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_sees_only_active_approved_questions(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $suffix = Str::lower(Str::random(8));
        $topic = Topic::create([
            'title' => 'Pecahan',
            'slug' => "pecahan-{$suffix}",
            'description' => 'Materi pecahan untuk pengujian.',
            'kelas_level' => 4,
            'order' => 1,
            'category' => 'pola',
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'question' => 'Berapa hasil 1/2 + 1/2?',
            'options' => ['1', '2', '1/4'],
            'correct_answer' => '1',
            'explanation' => 'Jumlahnya menjadi satu.',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => true,
            'review_status' => 'approved',
        ]);
        Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'question' => 'Soal ini masih menunggu persetujuan',
            'options' => ['A', 'B'],
            'correct_answer' => 'A',
            'difficulty' => 'sedang',
            'points' => 10,
            'is_active' => true,
            'review_status' => 'pending',
        ]);
        Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'essay',
            'question' => 'Soal essay tidak boleh tampil',
            'options' => null,
            'correct_answer' => 'Jawaban uraian',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($teacher)->get(route('guru.bank-soal.index'));

        $response->assertOk()
            ->assertSee('Berapa hasil 1/2 + 1/2?')
            ->assertSee('Kunci')
            ->assertDontSee('Soal ini masih menunggu persetujuan')
            ->assertDontSee('Soal essay tidak boleh tampil');
    }

    public function test_teacher_can_filter_approved_questions_by_topic_difficulty_and_type(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $suffix = Str::lower(Str::random(8));
        $selectedTopic = Topic::create([
            'title' => 'Perkalian',
            'slug' => "perkalian-{$suffix}",
            'description' => 'Materi perkalian.',
            'kelas_level' => 3,
            'order' => 1,
            'category' => 'pola',
            'is_active' => true,
            'review_status' => 'approved',
        ]);
        $otherTopic = Topic::create([
            'title' => 'Pembagian',
            'slug' => "pembagian-{$suffix}",
            'description' => 'Materi pembagian.',
            'kelas_level' => 3,
            'order' => 2,
            'category' => 'pola',
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        Quiz::create([
            'topic_id' => $selectedTopic->id,
            'type' => 'pilihan_ganda',
            'question' => 'Soal perkalian yang harus muncul',
            'options' => ['6', '7'],
            'correct_answer' => '6',
            'difficulty' => 'sulit',
            'points' => 20,
            'is_active' => true,
            'review_status' => 'approved',
        ]);
        Quiz::create([
            'topic_id' => $otherTopic->id,
            'type' => 'pilihan_ganda',
            'question' => 'Soal pembagian tidak boleh muncul',
            'options' => ['2', '3'],
            'correct_answer' => '2',
            'difficulty' => 'sulit',
            'points' => 20,
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        $response = $this->actingAs($teacher)->get(route('guru.bank-soal.index', [
            'topic_id' => $selectedTopic->id,
            'type' => 'pilihan_ganda',
            'difficulty' => 'sulit',
        ]));

        $response->assertOk()
            ->assertSee('Soal perkalian yang harus muncul')
            ->assertDontSee('Soal pembagian tidak boleh muncul');
    }

    public function test_teacher_can_open_detail_of_an_approved_multiple_choice_question(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $suffix = Str::lower(Str::random(8));
        $topic = Topic::create([
            'title' => 'Pengukuran',
            'slug' => "pengukuran-{$suffix}",
            'description' => 'Materi pengukuran.',
            'kelas_level' => 4,
            'order' => 1,
            'category' => 'pola',
            'is_active' => true,
            'review_status' => 'approved',
        ]);
        $quiz = Quiz::create([
            'topic_id' => $topic->id,
            'type' => 'pilihan_ganda',
            'question' => 'Berapa panjang pensil pada pengukuran ini?',
            'options' => ['10 cm', '12 cm', '15 cm'],
            'correct_answer' => '12 cm',
            'explanation' => 'Bandingkan angka pada penggaris.',
            'difficulty' => 'mudah',
            'points' => 10,
            'is_active' => true,
            'review_status' => 'approved',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.bank-soal.show', $quiz))
            ->assertOk()
            ->assertSee('Berapa panjang pensil pada pengukuran ini?')
            ->assertSee('12 cm')
            ->assertSee('Bandingkan angka pada penggaris.');
    }

    public function test_student_cannot_open_teacher_approved_questions_page(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($student)
            ->get(route('guru.bank-soal.index'))
            ->assertRedirect(route('siswa.dashboard'));
    }
}
