<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\RegistrationMode;
use App\Models\Audience;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faq;
use App\Models\Form;
use App\Models\Neighborhood;
use App\Models\Post;
use App\Models\Program;
use App\Filament\Resources\Forms\FormVersioning;
use Illuminate\Database\Seeder;

/**
 * DEMO DATA ONLY — for local development, screenshots and acceptance testing.
 * Every record is flagged is_demo = true and labelled "تجريبي". Refused in production;
 * additionally, demo rows are filtered out of every query in production.
 * Remove with: php artisan wisal:purge-demo
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder is disabled in production.');

            return;
        }

        $t = fn ($ar, $en) => ['ar' => $ar, 'en' => $en];
        $hoods = [];
        foreach ([['demo-hood-a', 'حي تجريبي أ', 'Demo district A', 'أبحر الشمالية', 'North Abhur'], ['demo-hood-b', 'حي تجريبي ب', 'Demo district B', 'أبحر الجنوبية', 'South Abhur']] as $i => $h) {
            $hoods[] = Neighborhood::query()->updateOrCreate(['slug' => $h[0]], ['name' => $t($h[1], $h[2]), 'area' => $t($h[3], $h[4]), 'sort' => $i, 'is_demo' => true]);
        }
        $cats = [];
        foreach ([['demo-education', 'تعليمي (تجريبي)', 'Education (demo)'], ['demo-social', 'اجتماعي (تجريبي)', 'Social (demo)'], ['demo-health', 'صحي (تجريبي)', 'Health (demo)']] as $i => $c) {
            $cats[] = Category::query()->updateOrCreate(['slug' => $c[0]], ['name' => $t($c[1], $c[2]), 'scope' => 'program', 'sort' => $i, 'is_demo' => true]);
        }

        $form = Form::query()->firstOrCreate(['name' => 'نموذج تجريبي — برنامج أطفال']);
        if (! $form->currentVersion()->exists()) {
            FormVersioning::save($form, [
                ['key' => 'school_grade', 'type' => 'select', 'is_required' => true, 'label' => $t('الصف الدراسي', 'School grade'),
                    'options' => [['value' => 'g1-3', 'label' => $t('الأول – الثالث', 'Grades 1–3')], ['value' => 'g4-6', 'label' => $t('الرابع – السادس', 'Grades 4–6')]]],
                ['key' => 'interests', 'type' => 'multiselect', 'is_required' => false, 'label' => $t('الاهتمامات', 'Interests'),
                    'options' => [['value' => 'reading', 'label' => $t('القراءة', 'Reading')], ['value' => 'sports', 'label' => $t('الرياضة', 'Sports')], ['value' => 'art', 'label' => $t('الفنون', 'Art')]]],
                ['key' => 'health_notes', 'type' => 'textarea', 'is_required' => false, 'label' => $t('ملاحظات يحتاج الفريق معرفتها (اختياري)', 'Notes the team should know (optional)')],
            ]);
        }

        $aud = Audience::query()->pluck('id', 'slug');
        $programs = [
            ['demo-kids-reading', 'program', 'نادي القراءة للأطفال (تجريبي)', 'Kids reading club (demo)', 'لقاءات أسبوعية لتشجيع الأطفال على القراءة.', 'Weekly sessions encouraging children to read.', ['children'], 0, 20, true, $form->id],
            ['demo-youth-skills', 'program', 'مهارات الشباب (تجريبي)', 'Youth skills (demo)', 'ورش لتطوير المهارات الشخصية والمهنية للشباب.', 'Workshops on personal and professional skills.', ['youth', 'girls'], 1, 30, false, null],
            ['demo-family-consult', 'service', 'استشارات أسرية (تجريبي)', 'Family counselling (demo)', 'خدمة استشارية للأسر بمواعيد مسبقة.', 'Counselling service for families by appointment.', ['families', 'women', 'men'], 1, null, false, null],
            ['demo-seniors-visits', 'service', 'زيارات كبار السن (تجريبي)', 'Seniors visits (demo)', 'زيارات ودية دورية لكبار السن.', 'Regular friendly visits to seniors.', ['seniors'], 1, 10, false, null],
        ];
        foreach ($programs as $i => $p) {
            $program = Program::query()->updateOrCreate(['slug' => $p[0]], [
                'kind' => $p[1], 'title' => $t($p[2], $p[3]), 'summary' => $t($p[4], $p[5]),
                'description' => $t('<p>' . $p[4] . ' هذا وصف تجريبي لأغراض العرض فقط.</p>', '<p>' . $p[5] . ' This is demo content.</p>'),
                'conditions' => $t('<ul><li>شرط تجريبي للعرض.</li></ul>', '<ul><li>Demo condition.</li></ul>'),
                'category_id' => $cats[$i % 3]->id, 'capacity' => $p[8], 'registration_mode' => RegistrationMode::Open, 'requires_guardian' => $p[9], 'form_id' => $p[10],
                'location_name' => $t('مقر الجمعية (تجريبي)', 'Association venue (demo)'), 'schedule_text' => $t('كل سبت 4–6 مساءً', 'Saturdays 4–6 pm'),
                'starts_on' => now()->addDays(7), 'ends_on' => now()->addMonths(2),
                'status' => ContentStatus::Published, 'published_at' => now()->subDay(), 'en_enabled' => true, 'is_featured' => $i < 3, 'is_demo' => true, 'sort' => $i,
            ]);
            $program->audiences()->sync($aud->only($p[6])->values());
            $program->neighborhoods()->sync([$hoods[$i % 2]->id]);
        }

        $events = [
            ['demo-open-day', 'اليوم المفتوح للأسر (تجريبي)', 'Family open day (demo)', 10, 50, ['families']],
            ['demo-beach-cleanup', 'حملة تنظيف الشاطئ (تجريبي)', 'Beach clean-up (demo)', 20, 3, ['youth', 'men', 'women']],
            ['demo-past-meetup', 'لقاء تعارف سابق (تجريبي)', 'Past meetup (demo)', -15, null, ['families']],
        ];
        foreach ($events as $i => $e) {
            $start = now()->addDays($e[3])->setTime(16, 0);
            $event = Event::query()->updateOrCreate(['slug' => $e[0]], [
                'title' => $t($e[1], $e[2]), 'summary' => $t('فعالية تجريبية لعرض المنصة.', 'A demo event.'),
                'description' => $t('<p>وصف تجريبي للفعالية.</p>', '<p>Demo event description.</p>'),
                'starts_at' => $start, 'ends_at' => $start->copy()->addHours(3), 'capacity' => $e[4],
                'registration_mode' => $e[3] > 0 ? RegistrationMode::Open : RegistrationMode::Closed, 'waitlist_enabled' => true,
                'location_name' => $t('شاطئ أبحر (تجريبي)', 'Abhur beach (demo)'),
                'status' => ContentStatus::Published, 'published_at' => now()->subDay(), 'en_enabled' => $i !== 1, 'is_demo' => true,
            ]);
            $event->audiences()->sync($aud->only($e[5])->values());
        }

        foreach ([['demo-news-launch', 'إطلاق الموقع التجريبي', 'Demo website launch'], ['demo-news-volunteers', 'دعوة للتطوع (تجريبي)', 'Call for volunteers (demo)']] as $i => $n) {
            Post::query()->updateOrCreate(['slug' => $n[0]], [
                'title' => $t($n[1], $n[2]), 'excerpt' => $t('خبر تجريبي لعرض المركز الإعلامي.', 'A demo news item.'),
                'body' => $t('<p>هذا محتوى تجريبي.</p>', '<p>This is demo content.</p>'),
                'status' => ContentStatus::Published, 'published_at' => now()->subDays($i + 1), 'en_enabled' => true, 'is_demo' => true,
            ]);
        }
        Post::query()->updateOrCreate(['slug' => 'demo-draft-news'], ['title' => $t('خبر مسودة (تجريبي)', 'Draft news (demo)'), 'status' => ContentStatus::Draft, 'is_demo' => true]);

        foreach ([['كيف أسجل في برنامج؟', 'How do I register?', 'افتح صفحة البرنامج واملأ نموذج التسجيل، وستحصل على رقم مرجعي.', 'Open the program page and fill in the form; you will receive a reference number.'],
            ['هل يعني إرسال الطلب أنني قُبلت؟', 'Does submitting mean I am accepted?', 'لا. يراجع الفريق كل طلب ثم يتواصل معك بالقرار.', 'No. The team reviews each request and then contacts you.']] as $i => $f) {
            Faq::query()->updateOrCreate(['question->ar' => $f[0]], ['question' => $t($f[0], $f[1]), 'answer' => $t('<p>' . $f[2] . '</p>', '<p>' . $f[3] . '</p>'), 'is_visible' => true, 'en_enabled' => true, 'is_demo' => true, 'sort' => $i]);
        }

        $this->command?->info('Demo data created (flagged is_demo).');
    }
}
