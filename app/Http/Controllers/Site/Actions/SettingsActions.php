<?php

namespace App\Http\Controllers\Site\Actions;

use App\Exceptions\Site\UserError;
use App\Http\Controllers\Site\SiteController;
use App\Services\Site\Users;
use App\Support\Site\Input;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Settings: plan start and money rules, your password. */
class SettingsActions extends SiteController
{
    public function save()
    {
        $start = Input::month('start', true, 'Choose a start month.');
        set_setting('start', $start);
        set_setting('buffer_share', (string) (Input::num('buffer_share', 0, 100) / 100));
        set_setting('allowance_share', (string) (Input::num('allowance_share', 0, 100) / 100));
        set_setting('allowance_threshold', (string) Input::num('allowance_threshold', 0));
        set_setting('usd_rate', (string) Input::num('usd_rate', 1, 1000));
        set_setting('start_confirmed', '1');

        return $this->done('Settings saved.');
    }

    /** Get started checklist: hide it, or tick "Add what you owe" for someone with no debts. */
    public function setup()
    {
        if (Input::raw('step') === 'no_debts') {
            set_setting('no_debts', '1');

            return $this->done('Noted: no debts. You can still add one any time on Debts.');
        }
        set_setting('setup_hidden', '1');

        return $this->done('Checklist hidden. Everything in it is still on Money, Debts and Settings.');
    }

    public function changePassword(Request $request)
    {
        $u = $request->user('web');
        if (! Hash::check(Input::raw('current'), $u->password)) {
            throw new UserError('Your current password is wrong.');
        }
        $new = Input::raw('new');
        Users::checkPassword($new);
        if ($new !== Input::raw('new2')) {
            throw new UserError('The two new passwords don’t match.');
        }
        $u->forceFill(['password' => $new])->save(); // hashed by the model
        $request->session()->regenerate();

        return $this->done('Password changed.');
    }
}
