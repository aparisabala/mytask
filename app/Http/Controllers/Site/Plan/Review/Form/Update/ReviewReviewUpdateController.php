<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Plan\Review\Form\Update;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Plan\Review\Form\Update\ValidateReviewReviewUpdate;
use App\Repositories\Site\Plan\Review\Form\Update\IReviewReviewUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Goals → Plan → Month review: a note and a mood for each plan month (site.sections.plan).
 * Called by PX from public/js/site/plan/calls/reviewReviewUpdate.js.
 */
class ReviewReviewUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private IReviewReviewUpdateRepository $iReviewReviewUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.plan.review.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Save the review of one plan month.
     *
     * @param ValidateReviewReviewUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateReviewReviewUpdate $request): JsonResponse
    {
        return $this->iReviewReviewUpdateRepo->update($request);
    }
}
