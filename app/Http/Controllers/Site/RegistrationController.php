<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Program;
use App\Services\RegistrationService;
use App\Services\Settings;
use App\Support\SpamGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(private RegistrationService $service) {}

    public function program(Request $request, string $slug)
    {
        return $this->submit($request, Program::query()->where('slug', $slug)->firstOrFail());
    }

    public function event(Request $request, string $slug)
    {
        return $this->submit($request, Event::query()->where('slug', $slug)->firstOrFail());
    }

    private function submit(Request $request, Model $offering)
    {
        $locale = app()->getLocale();
        abort_unless($offering->isAvailableIn($locale), 404);
        SpamGuard::check($request);

        $registration = $this->service->submit($offering, $request->except(['_token', 'website', 'form_ts']), $locale, $request->ip());

        // Only the reference is flashed; no personal data in the URL.
        return redirect()->route('registration.received', ['locale' => $locale])
            ->with('registration_reference', $registration->reference)
            ->with('registration_title', $offering->tr('title', $locale));
    }

    public function received(Settings $settings)
    {
        $reference = session('registration_reference');
        if (! $reference) {
            return redirect()->route('home', ['locale' => app()->getLocale()]);
        }

        return response()->view('site.registration-received', [
            'reference' => $reference,
            'title' => session('registration_title'),
            'message' => $settings->text('registration.received_message', null, true),
            'seo' => ['title' => __('site.registration.received_title'), 'noindex' => true],
            'alternateUrl' => null,
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }
}
