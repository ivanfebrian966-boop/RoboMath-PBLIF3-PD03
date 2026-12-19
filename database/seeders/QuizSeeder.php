<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Topic;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $quizzes = [
            [
                'topic_slug' => 'bilangan-cacah-sampai-1000',
                'lesson_slug' => 'materi-bilangan-cacah-sampai-1000',
                'question' => 'Lambang bilangan dari tujuh ratus dua puluh tiga adalah ....',
                'options' => ['A' => '273', 'B' => '723', 'C' => '732', 'D' => '327'],
                'correct_answer' => 'B',
                'explanation' => 'Tujuh ratus dua puluh tiga ditulis dengan lambang bilangan 723.',
            ],
            [
                'topic_slug' => 'kalimat-matematika',
                'lesson_slug' => 'materi-kalimat-matematika',
                'question' => 'Bilangan yang ditambah 15 hasilnya 42. Kalimat matematika yang tepat adalah ....',
                'options' => ['A' => 'x + 15 = 42', 'B' => 'x - 15 = 42', 'C' => '15 - x = 42', 'D' => 'x + 42 = 15'],
                'correct_answer' => 'A',
                'explanation' => 'Bilangan yang belum diketahui dapat ditulis sebagai x, lalu ditambah 15 sehingga x + 15 = 42.',
            ],
            [
                'topic_slug' => 'pengukuran-panjang-dan-berat',
                'lesson_slug' => 'materi-pengukuran-panjang-dan-berat',
                'question' => '2 meter sama dengan .... sentimeter.',
                'options' => ['A' => '20', 'B' => '200', 'C' => '2.000', 'D' => '20.000'],
                'correct_answer' => 'B',
                'explanation' => 'Satu meter sama dengan 100 sentimeter, jadi 2 meter sama dengan 200 sentimeter.',
            ],
            [
                'topic_slug' => 'unsur-unsur-bangun-datar',
                'lesson_slug' => 'materi-unsur-unsur-bangun-datar',
                'question' => 'Bangun datar yang memiliki empat sisi sama panjang dan empat sudut siku-siku adalah ....',
                'options' => ['A' => 'Persegi', 'B' => 'Segitiga', 'C' => 'Lingkaran', 'D' => 'Trapesium'],
                'correct_answer' => 'A',
                'explanation' => 'Persegi memiliki empat sisi sama panjang dan empat sudut siku-siku.',
            ],
            [
                'topic_slug' => 'penyajian-data-dalam-tabel',
                'lesson_slug' => 'materi-penyajian-data-dalam-tabel',
                'question' => 'Data banyak buku yang dibaca: 2, 3, 3, 4. Berapa kali angka 3 muncul?',
                'options' => ['A' => '1 kali', 'B' => '2 kali', 'C' => '3 kali', 'D' => '4 kali'],
                'correct_answer' => 'B',
                'explanation' => 'Angka 3 muncul dua kali pada kumpulan data tersebut.',
            ],
        ];

        foreach ($quizzes as $quiz) {
            $topic = Topic::where('slug', $quiz['topic_slug'])->firstOrFail();
            $lesson = Lesson::where('slug', $quiz['lesson_slug'])->firstOrFail();
            unset($quiz['topic_slug'], $quiz['lesson_slug']);

            Quiz::updateOrCreate(
                ['topic_id' => $topic->id, 'question' => $quiz['question']],
                [
                    ...$quiz,
                    'lesson_id' => $lesson->id,
                    'type' => 'pilihan_ganda',
                    'difficulty' => 'mudah',
                    'points' => 10,
                    'is_active' => true,
                    'review_status' => 'approved',
                ]
            );
        }
    }
}
