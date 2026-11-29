<?php

declare(strict_types=1);

namespace App\Repositories\Site\Settings\Email\Form\Update;

use App\Http\Requests\Site\Settings\Email\Form\Update\ValidateSettingEmailUpdate;
use App\Models\Setting;
use App\Repositories\Site\SiteRepository;
use App\Services\Site\Mailer;
use App\Services\Site\Payments;
use App\Services\Site\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Settings → Email reminders: the reminder switch and address, a test email, and sending due reminders now.
 * The mail server itself is set by the site admin in .env (see App\Services\Site\Mailer).
 */
class SettingEmailUpdateRepository extends SiteRepository implements ISettingEmailUpdateRepository
{
    /**
     * Save the reminder switch and address. Saving clears any wait after a failed send, so the next run tries again.
     *
     * @param ValidateSettingEmailUpdate $request
     * @return JsonResponse
     */
    public function update(ValidateSettingEmailUpdate $request): JsonResponse
    {
        $in = $request->validated();
        $on = ($in['reminders_on'] ?? null) === '1';

        return $this->transaction('Setting_email_update_error', function () use ($in, $on, $request): JsonResponse {
            Setting::put('reminders_on', $on ? '1' : '0');
            Setting::put('remind_to', trim((string) ($in['remind_to'] ?? '')));
            Setting::put('reminders_retry_at', '0');
            Settings::flush(); // Mailer::config() below reads the address just saved

            return $this->saved($on ? $this->text($request, 'saved_on', ['to' => (string) (Mailer::config()['to'] ?? '')]) : $this->text($request, 'saved_off'));
        });
    }

    /**
     * Send a test email to the reminder address.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function test(Request $request): JsonResponse
    {
        $to = (string) (Mailer::config()['to'] ?? '');
        $days = (int) config('site.remind_days_default');
        try {
            Mailer::send($to, $this->text($request, 'test.subject', ['brand' => brand()]), $this->text($request, 'test.body', ['days' => $days, 'brand' => brand()]));
        } catch (RuntimeException $e) {
            return $this->refused($e->getMessage());
        }

        return $this->saved($this->text($request, 'test.sent', ['to' => $to]));
    }

    /**
     * Send the reminders that are due now.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendReminders(Request $request): JsonResponse
    {
        try {
            $sent = (int) Payments::sendDueReminders();
        } catch (RuntimeException $e) {
            return $this->refused($e->getMessage());
        }
        Setting::put('reminders_error', '');

        return $this->saved($sent > 0 ? $this->text($request, 'sent', ['n' => $sent], $sent) : $this->text($request, 'nothing_due'));
    }
}
