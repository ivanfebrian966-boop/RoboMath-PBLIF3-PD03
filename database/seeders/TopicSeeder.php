<?php

namespace Database\Seeders;

use App\Models\Topic;
use Illuminate\Database\Seeder;

class TopicSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('curriculum.chapters', []) as $order => $chapter) {
            Topic::updateOrCreate(
                ['slug' => $chapter['slug']],
                [
                    'title' => $chapter['title'],
                    'description' => implode('; ', $chapter['subtopics']),
                    'icon' => $chapter['icon'],
                    'color' => $chapter['color'],
                    'kelas_level' => config('curriculum.grade_level'),
                    'order' => $order + 1,
                    'category' => $chapter['category'],
                    'is_active' => true,
                    'review_status' => 'approved',
                ]
            );
        }
    }
}
