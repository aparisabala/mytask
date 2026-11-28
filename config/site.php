<?php

/*
 * The site app (Anchor Plan): its brand, fixed lists and rules, used as config('site.*').
 */
return [
    // The brand. Set the SITE_* values in .env once the domain is live (e.g. SITE_DOMAIN=anchorplan.com).
    'brand' => [
        'name' => env('SITE_NAME') ?: 'Anchor Plan',
        'tagline' => env('SITE_TAGLINE') ?: 'Your 36-month way out of debt.',
        'domain' => env('SITE_DOMAIN') ?: 'anchorplan.com',
        'email' => env('SITE_EMAIL') ?: 'hello@'.(env('SITE_DOMAIN') ?: 'anchorplan.com'),
        'phone' => env('SITE_PHONE', ''),
        'address' => env('SITE_ADDRESS', ''),
        // files under public/
        'logo' => 'images/brand/anchor-plan-logo.svg',
        'logo_light' => 'images/brand/anchor-plan-logo-light.svg',
        'mark' => 'images/brand/anchor-plan-mark.svg',
        'favicon' => 'images/brand/anchor-plan-mark-64.png',
    ],

    'income_categories' => ['Main contract', 'Freelance', 'SaaS', 'YouTube', 'Temporary job', 'Money returned to me', 'Other income'],
    'expense_categories' => ['Family', 'Personal', 'Tools & internet', 'Health', 'Other expense'],

    'job_statuses' => ['applied' => 'Applied', 'interview' => 'Interview', 'offer' => 'Offer', 'hired' => 'Hired', 'rejected' => 'Rejected', 'no_reply' => 'No reply'],
    'job_channels' => ['LinkedIn', 'Wellfound', 'We Work Remotely', 'Remote OK', 'Arc.dev', 'Upwork', 'Referral', 'Direct email', 'Local company', 'Other'],

    'usd_rate_default' => 122, // taka per dollar until changed in Settings

    'scenarios' => ['cons' => 'Slow', 'base' => 'Base', 'strong' => 'Strong'],
    'scenario_notes' => [
        'cons' => 'Slow: your future income arrives 2 months late and 25% lower. Fixed and extra income as planned. Plan for this one emotionally.',
        'base' => 'Base: your income plan exactly as entered.',
        'strong' => "Strong: your future income comes in 20% higher. Nice if it happens, but don't count on it.",
    ],

    'income_kinds' => ['fixed' => 'Fixed', 'extra' => 'Extra', 'future' => 'Future'],

    'account_kinds' => ['bank' => 'Bank', 'mobile' => 'Mobile wallet', 'cash' => 'Cash', 'other' => 'Other'],
    'account_suggestions' => ['BRAC Bank', 'Dutch-Bangla Bank', 'City Bank', 'Islami Bank', 'bKash', 'Nagad', 'Rocket', 'Upay', 'Cash in hand', 'Savings at home'],

    'pay_repeats' => ['once' => 'Once', 'monthly' => 'Every month', 'yearly' => 'Every year'],
    'remind_days_default' => 10,
    'overdue_lookback_days' => 120,

    'lang_months' => 36,
    'study_skills' => ['Vocabulary', 'Listening', 'Speaking', 'Reading', 'Writing', 'Grammar', 'Class or tutor', 'Mock test'],

    // Sign-in: after login_max_fails wrong tries from one IP address, sign-in from it is blocked for login_lock_min minutes.
    'login_max_fails' => 5,
    'login_lock_min' => 15,
    'password_min' => 8,
];
