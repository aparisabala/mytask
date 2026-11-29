<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site\Settings\Password\Form\Update;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Settings\Password\Form\Update\ValidateUserPasswordUpdate;
use App\Repositories\Site\Settings\Password\Form\Update\IUserPasswordUpdateRepository;
use App\Traits\BaseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Settings → Account: change the signed-in user's password. The form is part of the Settings page.
 */
class UserPasswordUpdateController extends Controller
{
    use BaseTrait;

    public function __construct(private IUserPasswordUpdateRepository $iUserPasswordUpdateRepo)
    {
        $this->middleware(['auth:web']);
        $this->lang = 'site.settings.password.form.update';
        $this->middleware(function ($request, $next) {
            $request->merge(['lang' => $this->lang]);
            return $next($request);
        });
    }

    /**
     * Change the password.
     *
     * @param ValidateUserPasswordUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateUserPasswordUpdate $request): JsonResponse
    {
        return $this->iUserPasswordUpdateRepo->update($request);
    }
}
