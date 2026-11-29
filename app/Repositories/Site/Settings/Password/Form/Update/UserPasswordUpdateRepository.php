<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Password\Form\Update;

use App\Http\Requests\Site\Settings\Password\Form\Update\ValidateUserPasswordUpdate;
use App\Models\User;
use App\Repositories\Site\SiteRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

/**
 * Settings → Account: changes the signed-in user's password after checking the current one.
 */
class UserPasswordUpdateRepository extends SiteRepository implements IUserPasswordUpdateRepository
{
    /**
     * Change the password. The session id is renewed afterwards, as after signing in.
     *
     * @param ValidateUserPasswordUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateUserPasswordUpdate $request): JsonResponse
    {
        $user = $request->user('web');
        if (! $user instanceof User) {
            return $this->refused($this->text($request, 'errors.signed_out'));
        }
        $in = $request->validated();
        if (! Hash::check((string) $in['current'], (string) $user?->password)) {
            return $this->fieldError('current', $this->text($request, 'errors.current'));
        }

        return $this->transaction('User_password_update_error', function () use ($user, $in, $request): JsonResponse {
            $user->forceFill(['password' => (string) $in['new']])->save(); // hashed by the model's cast
            $request->session()->regenerate();

            return $this->saved($this->text($request, 'saved'));
        });
    }
}
