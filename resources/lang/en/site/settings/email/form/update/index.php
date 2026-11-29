<?php

// Settings → Email reminders (site.settings.email.form.update).
return [
    'saved_on' => 'Saved. Reminders go to :to.',
    'saved_off' => 'Saved. You won’t get reminder emails.',
    'test' => [
        'subject' => ':brand test email',
        'body' => "Email reminders work.\n\nYou'll get one email when a payment is :days days away (or whatever you set for that payment).\n\n— :brand\n",
        'sent' => 'Test email sent to :to. Check the inbox (and spam folder).',
    ],
    'sent' => 'Reminder sent for :n payment.|Reminder sent for :n payments.',
    'nothing_due' => 'Nothing is due for a reminder right now.',
    'errors' => [
        'email' => 'Not a valid email address.',
    ],
];
