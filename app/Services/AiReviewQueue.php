<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Builder;

class AiReviewQueue
{
    public function pendingTopics(): Builder
    {
        return Topic::query()
            ->where('review_status', 'pending')
            ->where('kelas_level', 3);
    }

    public function reviewableQuizzes(): Builder
    {
        return Quiz::query()->whereHas('topic', fn ($query) => $query
            ->where('review_status', 'approved')
            ->where('is_active', true)
            ->where('kelas_level', 3));
    }

    public function pendingQuizzes(): Builder
    {
        return $this->reviewableQuizzes()->where('review_status', 'pending');
    }

    public function pendingCount(): int
    {
        return $this->pendingTopics()->count() + $this->pendingQuizzes()->count();
    }
}
