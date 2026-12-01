<?php

namespace Tests\Feature;

use App\Enums\BlockType;
use App\Enums\ContentStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContentPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_edit_of_page_is_reflected_on_site(): void
    {
        $admin = $this->superAdmin();
        $page = Page::system('about');
        $this->actingAs($admin);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['title.ar' => 'من نحن — نسخة معدلة', 'title.en' => 'About — edited'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/ar/about')->assertOk()->assertSee('من نحن — نسخة معدلة');
        $this->get('/en/about')->assertOk()->assertSee('About — edited')->assertSee('dir="ltr"', false);
        $this->assertSame(2, $page->revisions()->count(), 'a revision is stored on save');
    }

    public function test_new_custom_page_with_blocks_in_both_languages(): void
    {
        $page = Page::query()->create(['slug' => 'board', 'parent_id' => Page::system('about')->id, 'title' => ['ar' => 'مجلس الإدارة', 'en' => 'Board'], 'status' => ContentStatus::Published, 'en_enabled' => true]);
        $page->blocks()->create(['type' => BlockType::RichText, 'data' => ['body' => ['ar' => '<p>نص عربي</p><script>alert(1)</script>', 'en' => '<p>English text</p>']], 'sort' => 0]);

        $this->get('/ar/about/board')->assertOk()->assertSee('نص عربي')->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/en/about/board')->assertOk()->assertSee('English text');
    }

    public function test_drafts_scheduled_and_archived_content_is_not_public(): void
    {
        Page::query()->create(['slug' => 'secret-draft', 'title' => ['ar' => 'مسودة سرية'], 'status' => ContentStatus::Draft]);
        Page::query()->create(['slug' => 'future', 'title' => ['ar' => 'مجدولة'], 'status' => ContentStatus::Published, 'published_at' => now()->addDay()]);
        Page::query()->create(['slug' => 'old', 'title' => ['ar' => 'مؤرشفة'], 'status' => ContentStatus::Archived]);
        $draftProgram = $this->program(['status' => ContentStatus::Draft, 'slug' => 'draft-prog']);
        Post::query()->create(['slug' => 'draft-news', 'title' => ['ar' => 'خبر مسودة'], 'status' => ContentStatus::Draft]);

        $this->get('/ar/secret-draft')->assertNotFound();
        $this->get('/ar/future')->assertNotFound();
        $this->get('/ar/old')->assertNotFound();
        $this->get('/ar/programs/draft-prog')->assertNotFound();
        $this->get('/ar/programs')->assertDontSee($draftProgram->tr('title', 'ar'));
        $this->get('/ar/news/draft-news')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('secret-draft')->assertDontSee('draft-prog');
    }

    public function test_hidden_block_is_not_rendered(): void
    {
        // The seeded "vision/mission" cards are hidden pending approval.
        $this->get('/ar/about')->assertOk()->assertDontSee('[بانتظار اعتماد الجمعية]');
    }

    public function test_english_is_published_independently_and_never_shows_arabic_as_english(): void
    {
        $p = $this->program(['slug' => 'ar-only', 'title' => ['ar' => 'عربي فقط', 'en' => 'Arabic only'], 'en_enabled' => false]);
        $this->get('/ar/programs/ar-only')->assertOk();
        $this->get('/en/programs/ar-only')->assertNotFound()->assertSee('not available in English')->assertSee('/ar/programs/ar-only');
        $this->get('/en/programs')->assertDontSee('Arabic only')->assertDontSee('عربي فقط');

        $p->update(['en_enabled' => true, 'title' => ['ar' => 'عربي فقط', 'en' => '']]);
        $this->get('/en/programs/ar-only')->assertNotFound();
    }

    public function test_editor_without_publish_permission_cannot_publish(): void
    {
        $editor = $this->userWithRole('content_editor');
        $page = Page::query()->create(['slug' => 'draft-x', 'title' => ['ar' => 'مسودة'], 'status' => ContentStatus::Draft]);
        $this->actingAs($editor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['status' => 'published', 'en_enabled' => true])
            ->call('save');

        $this->assertSame(ContentStatus::Draft, $page->fresh()->status);
        $this->assertFalse($page->fresh()->en_enabled);
        $this->assertFalse($editor->can('update', Page::system('about')), 'editor cannot edit live pages');
    }

    public function test_private_preview_requires_signature_and_permission(): void
    {
        $page = Page::query()->create(['slug' => 'prev', 'title' => ['ar' => 'معاينة خاصة'], 'status' => ContentStatus::Draft]);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('preview.page', now()->addMinutes(5), ['page' => $page->id, 'lang' => 'ar']);

        $this->get($url)->assertRedirect(); // guest → login
        $this->actingAs($this->userWithRole('reports_viewer'))->get($url)->assertForbidden();
        $this->actingAs($this->superAdmin())->get($url)->assertOk()->assertSee('معاينة خاصة')->assertSee('noindex', false);
        $this->actingAs($this->superAdmin())->get('/preview/page/' . $page->id . '?lang=ar')->assertForbidden(); // unsigned
    }
}
