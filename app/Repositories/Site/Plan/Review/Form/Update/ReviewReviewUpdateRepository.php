<?php

declare(strict_types=1);

namespace App\Repositories\Site\Plan\Review\Form\Update;

use App\Http\Requests\Site\Plan\Review\Form\Update\ValidateReviewReviewUpdate;
use App\Models\Review;
use App\Repositories\Site\SiteRepository;
use App\Support\Site\Owner;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Plan → Month review. There is one review per user and month, so saving adds it or replaces it.
 */
class ReviewReviewUpdateRepository extends SiteRepository implements IReviewReviewUpdateRepository
{
    /**
     * Save the review of one plan month.
     *
     * @param ValidateReviewReviewUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateReviewReviewUpdate $request): JsonResponse
    {
        $in = $request->validated();
        $mood = $this->num($in, 'mood');
        $row = ['user_id' => Owner::id(), 'm' => (int) $in['m'], 'note' => $this->str($in, 'note'),
            'mood' => $mood === null ? null : (int) $mood, 'updated_at' => date('c')];

        return $this->transaction('Review_update_error', function () use ($row, $request): JsonResponse {
            Review::query()->upsert([$row], ['user_id', 'm'], ['note', 'mood', 'updated_at']);

            return $this->saved($this->text($request, 'saved'));
        });
    }
}
