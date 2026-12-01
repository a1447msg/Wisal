<?php

/*
|--------------------------------------------------------------------------
| Wisal platform configuration
|--------------------------------------------------------------------------
| Editorial settings (names, colours, texts, feature toggles) live in the
| `settings` table and are edited from the admin panel. Values here are
| only the defaults used until an administrator changes them.
| Secrets (mail passwords, API keys) NEVER go in the settings table: they
| come from environment variables only.
*/

return [
    'locales' => ['ar', 'en'],
    'default_locale' => 'ar',
    'display_timezone' => env('WISAL_DISPLAY_TIMEZONE', 'Asia/Riyadh'),

    // Prevent indexing (staging, or production before the official launch).
    'noindex' => (bool) env('WISAL_NOINDEX', false),

    // Require two-factor (TOTP app) for every admin account. Keep true in production.
    'mfa_required' => (bool) env('WISAL_MFA_REQUIRED', env('APP_ENV') === 'production'),

    // Expiry (minutes) of invitation links sent to new team members.
    // Shared hosting has no permanent worker: the scheduler processes the queue every minute.
    'scheduler_runs_queue' => (bool) env('WISAL_SCHEDULER_RUNS_QUEUE', true),

    // Minimum seconds between rendering a public form and submitting it (anti-bot).
    'min_form_seconds' => (int) env('WISAL_MIN_FORM_SECONDS', 3),

    'invitation_expire_minutes' => (int) env('WISAL_INVITATION_EXPIRE', 4320),

    // Approved font list selectable from the admin panel (Google Fonts families).
    'fonts' => [
        'IBM Plex Sans Arabic' => 'IBM+Plex+Sans+Arabic:wght@400;500;600;700',
        'Tajawal' => 'Tajawal:wght@400;500;700',
        'Cairo' => 'Cairo:wght@400;500;600;700',
        'Noto Kufi Arabic' => 'Noto+Kufi+Arabic:wght@400;500;600;700',
        'Readex Pro' => 'Readex+Pro:wght@400;500;600;700',
        'Almarai' => 'Almarai:wght@400;700',
    ],

    'radius_options' => ['none' => '0px', 'small' => '6px', 'medium' => '12px', 'large' => '20px'],

    'defaults' => [
        // identity
        'identity.site_name' => ['ar' => 'جمعية وصال المجتمعية', 'en' => 'Wisal Community Association'],
        'identity.short_name' => ['ar' => 'وصال', 'en' => 'Wisal'],
        'identity.tagline' => ['ar' => 'معًا لمجتمع أبحر', 'en' => 'Together for the Abhur community'],
        'identity.logo' => null,
        'identity.logo_alt' => null,
        'identity.favicon' => null,
        'identity.color_primary' => '#0B5563',   // deep sea teal
        'identity.color_secondary' => '#2F7FA3', // sea blue
        'identity.color_accent' => '#B4501C',    // coral/sand – action buttons (AA on white)
        'identity.color_surface' => '#F6F3EC',   // warm sand background
        'identity.font' => 'IBM Plex Sans Arabic',
        'identity.radius' => 'medium',

        // contact (empty until the association provides real data)
        'contact.phone' => null,
        'contact.whatsapp' => null,
        'contact.email' => null,
        'contact.address' => ['ar' => null, 'en' => null],
        'contact.map_url' => null,
        'contact.working_hours' => ['ar' => null, 'en' => null],
        'social.x' => null,
        'social.instagram' => null,
        'social.snapchat' => null,
        'social.tiktok' => null,
        'social.youtube' => null,
        'social.linkedin' => null,

        // registration / consent texts (drafts – require approval by the association)
        'registration.received_message' => [
            'ar' => 'تم استلام طلبك بنجاح. سيراجع فريق الجمعية الطلب ويتواصل معك. استلام الطلب لا يعني قبول التسجيل.',
            'en' => 'Your request has been received. The team will review it and contact you. Receiving a request does not mean the registration is accepted.',
        ],
        'consent.privacy_text' => [
            'ar' => 'أوافق على أن تستخدم جمعية وصال المجتمعية البيانات التي قدمتها لغرض معالجة هذا الطلب والتواصل معي بشأنه، وفق سياسة الخصوصية.',
            'en' => 'I agree that Wisal Community Association may use the data I provided to process this request and contact me about it, in line with the privacy policy.',
        ],
        'consent.marketing_text' => [
            'ar' => 'أرغب (اختياريًا) في استلام رسائل عن برامج الجمعية وفعالياتها القادمة.',
            'en' => '(Optional) I would like to receive messages about upcoming programs and events.',
        ],
        'consent.guardian_text' => [
            'ar' => 'أقر بأنني ولي أمر المشارك أو المسؤول عنه، وأوافق على مشاركته في هذا البرنامج.',
            'en' => 'I confirm I am the parent or legal guardian of the participant and I consent to their participation.',
        ],

        // features
        'features.news' => true,
        'features.volunteer' => true,
        'features.partners' => true,
        'features.governance' => true,
        'features.faq' => true,
        'features.contact_form' => true,
        'features.notify_on_submission' => true,

        // editorial
        'editorial.noindex' => true, // until the association approves launch
        'editorial.admin_notification_email' => null,
        'editorial.retention_days_rejected' => 365,

        // English name is provisional
        'editorial.english_name_provisional' => true,
    ],
];
