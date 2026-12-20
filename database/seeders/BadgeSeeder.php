<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            [
                'name' => 'Langkah Pertama',
                'slug' => 'langkah-pertama',
                'description' => 'Selesaikan materi matematika pertamamu di RoboMath.',
                'icon' => '🧮',
                'color' => '#10B981',
                'requirement_type' => 'lessons_completed',
                'requirement_value' => 1,
            ],
            [
                'name' => 'Pemburu Jawaban',
                'slug' => 'pencari-jawaban',
                'description' => 'Jawab 5 soal matematika dengan benar.',
                'icon' => '🎯',
                'color' => '#F59E0B',
                'requirement_type' => 'quizzes_correct',
                'requirement_value' => 5,
            ],
            [
                'name' => 'Bintang Matematika',
                'slug' => 'bintang-sekolah',
                'description' => 'Kumpulkan 100 poin dari latihan matematika.',
                'icon' => '⭐',
                'color' => '#F59E0B',
                'requirement_type' => 'score',
                'requirement_value' => 100,
            ],
            [
                'name' => 'Penjelajah Materi',
                'slug' => 'master-logika',
                'description' => 'Selesaikan 5 materi dari bab matematika.',
                'icon' => '📚',
                'color' => '#3B82F6',
                'requirement_type' => 'lessons_completed',
                'requirement_value' => 5,
            ],
            [
                'name' => 'Juara Matematika',
                'slug' => 'raja-algoritma',
                'description' => 'Kumpulkan 500 poin dari latihan matematika.',
                'icon' => '🏆',
                'color' => '#8B5CF6',
                'requirement_type' => 'score',
                'requirement_value' => 500,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::updateOrCreate(['slug' => $badge['slug']], $badge);
        }
    }
}
