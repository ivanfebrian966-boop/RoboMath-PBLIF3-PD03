<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LessonSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('curriculum.chapters', []) as $order => $chapter) {
            $topic = Topic::where('slug', $chapter['slug'])->firstOrFail();
            $subtopics = collect($chapter['subtopics'])
                ->map(fn (string $subtopic): string => '<li>'.e($subtopic).'</li>')
                ->implode('');

            Lesson::updateOrCreate(
                ['slug' => 'materi-'.$chapter['slug']],
                [
                    'topic_id' => $topic->id,
                    'title' => 'Materi '.$chapter['title'],
                    'content' => '<h2>'.e($chapter['title']).'</h2><ol>'.$subtopics.'</ol>',
                    'order' => $order + 1,
                    'difficulty' => 'mudah',
                    'estimated_minutes' => 15,
                    'is_active' => true,
                ]
            );
        }
    }
}
