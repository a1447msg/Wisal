<?php

namespace Database\Seeders;

use App\Enums\BlockType;
use App\Enums\ContentStatus;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * System pages with starter content derived ONLY from the project brief.
 * No invented figures, partners, testimonials, licence data or addresses.
 * Sections that need the association's approval (vision, mission, values,
 * goals) are seeded HIDDEN with placeholder drafts.
 * Idempotent: existing pages are never overwritten.
 */
class BaseContentSeeder extends Seeder
{
    private function rt(string $ar, string $en): array
    {
        return ['ar' => $ar, 'en' => $en];
    }

    public function run(): void
    {
        $pages = [
            'home' => [['جمعية وصال المجتمعية', 'Wisal Community Association'], 0, [
                [BlockType::Hero, ['heading' => $this->rt('معًا لمجتمع أبحر', 'Together for the Abhur community'), 'text' => $this->rt('جمعية مجتمعية تخدم أهالي وسكان أبحر الشمالية وأبحر الجنوبية في جدة، بخدمات وبرامج وفعاليات للأطفال والشباب والفتيات والرجال والنساء وكبار السن والأسر.', 'A community association serving the residents of North and South Abhur in Jeddah, with services, programs and events for children, youth, girls, men, women, seniors and families.'), 'button_label' => $this->rt('تعرّف على البرامج', 'Explore programs'), 'button_url' => '/programs']],
                [BlockType::FeaturedPrograms, ['heading' => $this->rt('أبرز الخدمات والبرامج', 'Featured services & programs'), 'limit' => 3]],
                [BlockType::UpcomingEvents, ['heading' => $this->rt('الفعاليات القادمة', 'Upcoming events'), 'limit' => 3]],
                [BlockType::Steps, ['heading' => $this->rt('كيف تستفيد؟', 'How to benefit'), 'items' => [
                    ['title' => $this->rt('اختر الخدمة أو الفعالية', 'Choose a service or event'), 'text' => $this->rt('تصفح البرامج والفعاليات المتاحة وفئاتها المستهدفة.', 'Browse the available programs and events and who they are for.')],
                    ['title' => $this->rt('أرسل طلب التسجيل', 'Send a registration request'), 'text' => $this->rt('عبّئ النموذج مباشرة دون الحاجة إلى إنشاء حساب.', 'Fill in the form directly, no account needed.')],
                    ['title' => $this->rt('يراجع الفريق طلبك', 'The team reviews it'), 'text' => $this->rt('تحصل على رقم مرجعي، ويتواصل معك الفريق بعد مراجعة الطلب.', 'You get a reference number; the team contacts you after review.')],
                ]]],
                [BlockType::Cta, ['heading' => $this->rt('شاركنا في خدمة مجتمعنا', 'Help us serve our community'), 'text' => $this->rt('سجّل اهتمامك بالتطوع أو الشراكة مع الجمعية.', 'Register your interest in volunteering or partnering with us.'), 'button_label' => $this->rt('التطوع', 'Volunteer'), 'button_url' => '/volunteer']],
                [BlockType::LatestNews, ['heading' => $this->rt('آخر الأخبار', 'Latest news'), 'limit' => 3]],
                [BlockType::ContactInfo, ['heading' => $this->rt('تواصل معنا', 'Contact us')]],
            ]],
            'about' => [['عن الجمعية', 'About us'], 1, [
                [BlockType::RichText, ['heading' => $this->rt('من نحن', 'Who we are'), 'body' => $this->rt('<p>جمعية وصال المجتمعية جمعية مجتمعية جديدة تخدم أهالي وسكان أبحر الشمالية وأبحر الجنوبية في مدينة جدة، ويشمل نطاقها أحياءً متعددة وفئات المجتمع المختلفة: الأطفال والشباب والفتيات والرجال والنساء وكبار السن والأسر.</p>', '<p>Wisal Community Association is a new community association serving the residents of North and South Abhur in Jeddah. Its scope covers several neighbourhoods and all community groups: children, youth, girls, men, women, seniors and families.</p>')], true],
                [BlockType::Cards, ['heading' => $this->rt('الرؤية والرسالة والقيم والأهداف', 'Vision, mission, values & goals'), 'items' => [
                    ['title' => $this->rt('الرؤية', 'Vision'), 'text' => $this->rt('[بانتظار اعتماد الجمعية]', '[Pending approval]')],
                    ['title' => $this->rt('الرسالة', 'Mission'), 'text' => $this->rt('[بانتظار اعتماد الجمعية]', '[Pending approval]')],
                    ['title' => $this->rt('القيم', 'Values'), 'text' => $this->rt('[بانتظار اعتماد الجمعية]', '[Pending approval]')],
                    ['title' => $this->rt('الأهداف', 'Goals'), 'text' => $this->rt('[بانتظار اعتماد الجمعية]', '[Pending approval]')],
                ]], false],
            ]],
            'programs' => [['الخدمات والبرامج', 'Services & programs'], 2, [], ['تصفح خدمات الجمعية وبرامجها والفئات المستهدفة وحالة التسجيل.', 'Browse our services and programs, who they are for and their registration status.']],
            'events' => [['الفعاليات', 'Events'], 3, [], ['الفعاليات القادمة والسابقة للجمعية.', 'Upcoming and past events.']],
            'news' => [['الأخبار والمركز الإعلامي', 'News & media'], 4, []],
            'volunteer' => [['التطوع', 'Volunteering'], 5, [
                [BlockType::RichText, ['body' => $this->rt('<p>نرحب بأبناء المجتمع الراغبين في التطوع مع الجمعية. سجّل اهتمامك وسيتواصل معك الفريق عند توفر فرص مناسبة.</p>', '<p>We welcome community members who wish to volunteer with us. Register your interest and the team will contact you when suitable opportunities arise.</p>')], true],
            ]],
            'partners' => [['الشراكات', 'Partnerships'], 6, [
                [BlockType::RichText, ['body' => $this->rt('<p>ترحب الجمعية بالشراكات مع الجهات التي تشاركها خدمة مجتمع أبحر. أرسل نبذة عن الشراكة المقترحة وسيتواصل معك الفريق.</p>', '<p>We welcome partnerships with organisations that share our commitment to the Abhur community. Send a short description and the team will contact you.</p>')], true],
            ]],
            'governance' => [['الحوكمة والشفافية', 'Governance & transparency'], 7, [], ['المستندات العامة التي تعتمد الجمعية نشرها.', 'Public documents approved for publication by the association.']],
            'faq' => [['الأسئلة الشائعة', 'FAQ'], 8, []],
            'contact' => [['تواصل معنا', 'Contact us'], 9, []],
            'privacy' => [['سياسة الخصوصية', 'Privacy policy'], 10, [
                [BlockType::RichText, ['body' => $this->rt(
                    '<p><strong>مسودة أولية تحتاج مراجعة الجمعية واعتمادها نظاميًا.</strong></p><h2>البيانات التي نجمعها</h2><p>عند التسجيل في خدمة أو فعالية نجمع: الاسم، ورقم الجوال، والحي، والفئة العمرية، والبريد الإلكتروني اختياريًا، وبيانات ولي الأمر عندما يستهدف البرنامج أطفالًا، وإجابات الأسئلة الخاصة بالبرنامج. لا نطلب الهوية الوطنية أو العنوان التفصيلي.</p><h2>كيف نستخدمها</h2><p>لمعالجة طلبك والتواصل معك بشأنه وإعداد إحصاءات مجمعة. لا نرسل رسائل تسويقية إلا بموافقتك الاختيارية المنفصلة.</p><h2>من يطلع عليها</h2><p>أعضاء فريق الجمعية المخوّلون فقط، وفق صلاحيات محددة ومسجلة.</p><h2>حقوقك</h2><p>يمكنك طلب تصحيح بياناتك أو حذفها بالتواصل مع الجمعية.</p>',
                    '<p><strong>Initial draft — requires the association\'s review and legal approval.</strong></p><h2>Data we collect</h2><p>When you register we collect: name, mobile number, neighbourhood, age group, optional e-mail, guardian details when a program targets children, and answers to program-specific questions. We do not ask for national ID or a detailed address.</p><h2>How we use it</h2><p>To process your request, contact you about it and produce aggregate statistics. We only send marketing messages with your separate, optional consent.</p><h2>Who can access it</h2><p>Only authorised association staff, under defined and logged permissions.</p><h2>Your rights</h2><p>You can ask us to correct or delete your data by contacting the association.</p>'
                )], true],
            ]],
            'terms' => [['شروط الاستخدام', 'Terms of use'], 11, [
                [BlockType::RichText, ['body' => $this->rt(
                    '<p><strong>مسودة أولية تحتاج مراجعة الجمعية واعتمادها.</strong></p><p>باستخدامك هذا الموقع توافق على تقديم بيانات صحيحة في النماذج، وعلى أن إرسال طلب التسجيل لا يعني قبوله؛ إذ يخضع كل طلب لمراجعة فريق الجمعية وفق الشروط والسعة المتاحة.</p>',
                    '<p><strong>Initial draft — requires the association\'s review and approval.</strong></p><p>By using this website you agree to provide accurate information in forms, and acknowledge that submitting a registration request does not mean it is accepted; every request is reviewed by the team according to the conditions and available capacity.</p>'
                )], true],
            ]],
        ];

        $home = null;
        foreach ($pages as $key => $def) {
            [$title, $sort, $blocks] = $def;
            $excerpt = $def[3] ?? null;
            $page = Page::query()->where('system_key', $key)->first();
            if ($page) {
                $home ??= $key === 'home' ? $page : null;

                continue;
            }
            $page = Page::query()->create([
                'system_key' => $key,
                'slug' => $key === 'home' ? 'home' : $key,
                'title' => $this->rt($title[0], $title[1]),
                'excerpt' => $excerpt ? $this->rt($excerpt[0], $excerpt[1]) : null,
                'status' => ContentStatus::Published,
                'published_at' => now(),
                'en_enabled' => true,
                'sort' => $sort,
            ]);
            foreach ($blocks as $i => $b) {
                $page->blocks()->create(['type' => $b[0], 'data' => $b[1], 'is_visible' => $b[2] ?? true, 'sort' => $i]);
            }
            $page->revisions()->create(['snapshot' => $page->toSnapshot(), 'note' => 'seeded']);
        }

        if (MenuItem::query()->exists()) {
            return; // never overwrite menus the association has edited
        }
        $p = fn ($k) => Page::system($k)?->id;
        $header = [
            ['عن الجمعية', 'About', 'about'], ['الخدمات والبرامج', 'Programs', 'programs'], ['الفعاليات', 'Events', 'events'],
            ['المركز الإعلامي', 'News', 'news'], ['شارك معنا', 'Get involved', 'volunteer', [['التطوع', 'Volunteering', 'volunteer'], ['الشراكات', 'Partnerships', 'partners']]],
            ['الحوكمة', 'Governance', 'governance'], ['تواصل معنا', 'Contact', 'contact'],
        ];
        foreach ($header as $i => $h) {
            $item = MenuItem::query()->create(['location' => 'header', 'label' => $this->rt($h[0], $h[1]), 'link_type' => 'page', 'page_id' => isset($h[3]) ? null : $p($h[2]), 'sort' => $i]);
            if (isset($h[3])) {
                $item->update(['link_type' => 'url', 'url' => null]);
                foreach ($h[3] as $j => $c) {
                    MenuItem::query()->create(['location' => 'header', 'parent_id' => $item->id, 'label' => $this->rt($c[0], $c[1]), 'link_type' => 'page', 'page_id' => $p($c[2]), 'sort' => $j]);
                }
            }
        }
        foreach ([['الأسئلة الشائعة', 'FAQ', 'faq'], ['سياسة الخصوصية', 'Privacy', 'privacy'], ['شروط الاستخدام', 'Terms', 'terms'], ['تواصل معنا', 'Contact', 'contact']] as $i => $f) {
            MenuItem::query()->create(['location' => 'footer', 'label' => $this->rt($f[0], $f[1]), 'link_type' => 'page', 'page_id' => $p($f[2]), 'sort' => $i]);
        }
    }
}
