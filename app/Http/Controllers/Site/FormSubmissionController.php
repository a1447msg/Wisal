<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\InterestSubmission;
use App\Services\Phone;
use App\Services\Settings;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FormSubmissionController extends Controller
{
    public function contact(Request $request, Settings $settings)
    {
        abort_unless($settings->enabled('contact_form'), 404);
        SpamGuard::check($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', fn ($a, $v, $f) => filled($v) && ! Phone::isValid($v) ? $f(__('site.validation.phone')) : null],
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
            'privacy_consent' => ['accepted'],
        ], [], $this->attributes());

        DB::transaction(function () use ($data, $request, $settings) {
            $msg = ContactMessage::query()->create([
                'name' => $data['name'], 'phone' => Phone::normalize($data['phone'] ?? null), 'email' => $data['email'] ?? null,
                'subject' => $data['subject'] ?? null, 'message' => $data['message'], 'status' => 'new',
                'locale' => app()->getLocale(), 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            ]);
            $this->consent($msg, $settings);
        });

        return back()->with('form_success', __('site.contact.sent'));
    }

    public function interest(Request $request, string $type, Settings $settings)
    {
        abort_unless($settings->enabled($type === 'volunteer' ? 'volunteer' : 'partners'), 404);
        SpamGuard::check($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'organization' => [$type === 'partnership' ? 'required' : 'nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', fn ($a, $v, $f) => ! Phone::isValid($v) ? $f(__('site.validation.phone')) : null],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'message' => ['nullable', 'string', 'max:3000'],
            'privacy_consent' => ['accepted'],
        ], [], $this->attributes());

        DB::transaction(function () use ($data, $type, $request, $settings) {
            $sub = InterestSubmission::query()->create([
                'type' => $type, 'name' => $data['name'], 'organization' => $data['organization'] ?? null,
                'phone' => Phone::normalize($data['phone']), 'email' => $data['email'] ?? null, 'message' => $data['message'] ?? null,
                'status' => 'new', 'locale' => app()->getLocale(), 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            ]);
            $this->consent($sub, $settings);
        });

        return back()->with('form_success', __('site.interest.sent'));
    }

    private function consent($model, Settings $settings): void
    {
        $text = $settings->text('consent.privacy_text', null, true) ?? '';
        Consent::query()->create([
            'consentable_type' => $model->getMorphClass(), 'consentable_id' => $model->id, 'type' => 'privacy', 'granted' => true,
            'text_snapshot' => $text, 'text_hash' => hash('sha256', $text), 'locale' => app()->getLocale(), 'granted_at' => now(),
        ]);
    }

    private function attributes(): array
    {
        return [
            'name' => __('site.form.name'), 'phone' => __('site.form.phone'), 'email' => __('site.form.email'),
            'subject' => __('site.form.subject'), 'message' => __('site.form.message'), 'organization' => __('site.form.organization'),
            'privacy_consent' => __('site.form.privacy_consent'),
        ];
    }
}
