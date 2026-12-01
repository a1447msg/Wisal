<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Media;
use App\Models\Page;
use App\Models\Program;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_is_default_rtl_and_english_is_ltr_with_translated_ui(): void
    {
        $this->get('/')->assertRedirect('/ar');
        $this->get('/ar')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false)->assertSee('تخطَّ إلى المحتوى');
        $this->get('/en')->assertOk()->assertSee('<html lang="en" dir="ltr">', false)->assertSee('Skip to content')->assertDontSee('تخطَّ إلى المحتوى');
        $this->withUnencryptedCookie('wisal_locale', 'en')->get('/')->assertRedirect('/en');
        $this->get('/fr')->assertNotFound();
    }

    public function test_language_switch_points_to_the_corresponding_page(): void
    {
        app(Settings::class)->set(['editorial.noindex' => false]);
        $this->get('/ar/about')->assertSee('href="' . url('/en/about') . '"', false);
        $this->get('/ar/about')->assertSee('hreflang="en" href="' . url('/en/about') . '"', false);
    }

    public function test_empty_sections_are_hidden_on_home(): void
    {
        $html = $this->get('/ar')->assertOk()->getContent();
        $this->assertStringNotContainsString('أبرز الخدمات والبرامج', $html, 'no programs → section hidden');
        $this->assertStringNotContainsString('الفعاليات القادمة', $html);
        $this->assertStringNotContainsString('آخر الأخبار', $html);
        $this->assertStringContainsString('كيف تستفيد؟', $html);

        $this->program(['is_featured' => true]);
        $this->get('/ar')->assertSee('أبرز الخدمات والبرامج');
    }

    public function test_demo_data_is_hidden_in_production(): void
    {
        $this->program(['slug' => 'demo-x', 'title' => ['ar' => 'برنامج تجريبي', 'en' => 'Demo'], 'is_demo' => true]);
        $this->get('/ar/programs')->assertSee('برنامج تجريبي');

        $this->app['env'] = 'production';
        $this->assertSame(0, Program::query()->where('slug', 'demo-x')->count());
        $this->get('/ar/programs')->assertDontSee('برنامج تجريبي');
        $this->get('/ar/programs/demo-x')->assertNotFound();
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        (new \Database\Seeders\DemoSeeder)->run();
        $this->app['env'] = 'testing';
        $this->assertSame(0, Program::query()->count());
    }

    public function test_feature_toggle_hides_page_and_menu_link(): void
    {
        $this->get('/ar/volunteer')->assertOk();
        app(Settings::class)->set(['features.volunteer' => false]);
        $this->get('/ar/volunteer')->assertNotFound();
        $this->get('/ar/about')->assertDontSee(url('/ar/volunteer'));
    }

    public function test_identity_settings_change_tokens_without_code_changes(): void
    {
        app(Settings::class)->set(['identity.color_accent' => '#123456', 'identity.short_name' => ['ar' => 'وصال الجديدة', 'en' => 'New Wisal'], 'identity.font' => 'Tajawal']);
        $this->get('/ar')->assertSee('--color-accent-runtime:#123456', false)->assertSee('وصال الجديدة')->assertSee('family=Tajawal', false);
        // invalid colour values are ignored
        app(Settings::class)->set(['identity.color_accent' => 'red;}</style><script>']);
        $this->get('/ar')->assertDontSee('<script>', false)->assertSee('--color-accent-runtime:#B4501C', false);
    }

    public function test_sitemap_contains_only_published_with_hreflang_and_robots_respects_noindex(): void
    {
        app(Settings::class)->set(['editorial.noindex' => false]);
        $this->program(['slug' => 'live-one']);
        $this->program(['slug' => 'hidden-one', 'status' => ContentStatus::Draft]);
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/ar/programs/live-one', $xml);
        $this->assertStringContainsString('hreflang="en"', $xml);
        $this->assertStringNotContainsString('hidden-one', $xml);
        $this->get('/robots.txt')->assertSee('Sitemap:')->assertSee('Disallow: /admin');
        $this->get('/ar')->assertDontSee('name="robots" content="noindex', false)->assertSee('rel="canonical"', false);

        app(Settings::class)->set(['editorial.noindex' => true]);
        $this->get('/robots.txt')->assertSee("Disallow: /\n");
        $this->get('/ar')->assertSee('noindex', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringNotContainsString('<loc>', $this->get('/sitemap.xml')->getContent());
    }

    public function test_links_and_media_follow_app_url_after_domain_change(): void
    {
        app(Settings::class)->set(['editorial.noindex' => false]);
        $p = $this->program(['slug' => 'domain-test']);
        $m = Media::query()->create(['disk' => 'public', 'path' => 'media/a.jpg', 'original_name' => 'a.jpg', 'mime_type' => 'image/jpeg', 'size' => 1]);
        $p->update(['image_id' => $m->id]);

        foreach (['https://wisal.example.org', 'https://www.wisal-new.sa'] as $domain) {
            config(['app.url' => $domain, 'filesystems.disks.public.url' => $domain . '/storage']);
            \Illuminate\Support\Facades\URL::forceRootUrl($domain);
            \Illuminate\Support\Facades\Storage::forgetDisk('public');
            $html = $this->get($domain . '/ar/programs/domain-test')->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="' . $domain . '/ar/programs/domain-test">', $html);
            $this->assertStringContainsString($domain . '/storage/media/a.jpg', $html);
            $this->assertStringContainsString($domain . '/ar/programs/domain-test', $this->get($domain . '/sitemap.xml')->getContent());
        }
    }

    public function test_contact_and_interest_forms_store_with_consent(): void
    {
        $this->post('/ar/contact', ['name' => 'زائر', 'phone' => '0550001111', 'message' => 'أرغب في الاستفسار', 'privacy_consent' => '1', 'form_ts' => $this->formToken()])->assertSessionHas('form_success');
        $this->post('/ar/interest/volunteer', ['name' => 'متطوع', 'phone' => '0550002222', 'privacy_consent' => '1', 'form_ts' => $this->formToken()])->assertSessionHas('form_success');
        $this->post('/ar/interest/partnership', ['name' => 'شريك', 'phone' => '0550003333', 'privacy_consent' => '1', 'form_ts' => $this->formToken()])->assertSessionHasErrors('organization');
        $this->assertDatabaseCount('contact_messages', 1);
        $this->assertDatabaseCount('interest_submissions', 1);
        $this->assertSame(2, \App\Models\Consent::query()->where('type', 'privacy')->count());
    }

    public function test_security_headers_present(): void
    {
        $this->get('/ar')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
