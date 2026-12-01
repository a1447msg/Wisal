# البنية التقنية ومخطط قاعدة البيانات

## القرار التقني والإصدارات المعتمدة

| المكوّن | الإصدار | سبب الاختيار |
|---|---|---|
| PHP | 8.2+ (الاستضافة 8.2.36، والتطوير 8.3) | Laravel 12 يدعم 8.2. المنصة مثبّتة في `composer.json` على `platform.php = 8.2.36` حتى تتوافق الحزم مع الاستضافة |
| Laravel | 12.74 | إصدار مستقر ومدعوم. Laravel 13 يتطلب PHP 8.3 وهو غير متوفر على الاستضافة |
| Filament | 5.12.3 | لوحة الإدارة. مستقر ويدعم Laravel 12 وLivewire 4 |
| Livewire | 4.4.10 | يأتي مع Filament |
| Spatie Laravel Permission | 6.25 | أدوار وصلاحيات. الإصدار 8 يتطلب PHP 8.3 |
| mews/purifier (HTMLPurifier 4.19) | 3.4.4 | تنظيف المحتوى الغني |
| pragmarx/google2fa(-qrcode) | 9.1 / 4.0 | التحقق بخطوتين المدمج في Filament |
| Tailwind CSS | 4.3 | تصميم الواجهة العامة |
| Alpine.js | 3.14 | قوائم الجوال والقوائم المنسدلة |
| MySQL / MariaDB | MySQL 8 أو MariaDB 10.6+ | الاختبارات نُفذت على MariaDB 10.11 |

لا توجد حزم تجريبية. كل الإصدارات مثبّتة في `composer.lock` و`package-lock.json`.

## الوحدات (تطبيق واحد)

```
app/
├── Enums/            حالات المحتوى والتسجيل وأنواع المقاطع والحقول
├── Models/           الكيانات + Concerns (ترجمة، نشر، بيانات تجريبية، تنظيف HTML، منطق البرامج/الفعاليات)
├── Services/         منطق العمل المستقل عن الواجهة (يُعاد استخدامه في API أو بوابة مستفيدين لاحقًا)
│   ├── RegistrationService      الاستلام، منع التكرار، القبول مع قفل السعة، سجل الحالات، الموافقات
│   ├── RegistrationFormSchema   قواعد التحقق للنموذج الأساسي + حقول إصدار النموذج
│   ├── Settings                 الإعدادات التحريرية (لا أسرار)
│   ├── Permissions / AccountGuard  الصلاحيات وقواعد منع التصعيد
│   ├── Audit                    سجل العمليات مع حجب الأسرار
│   ├── MediaLibrary / Html       تحقق الملفات وتنظيف HTML
│   ├── CsvExport / ReportService التصدير والتقارير
│   └── BackupService / SystemHealth  النسخ الاحتياطي المشفر وحالة النظام
├── Policies/         التحقق على الخادم لكل سجل
├── Filament/         لوحة الإدارة (Resources, Pages, Widgets, Support)
├── Http/Controllers/Site   الموقع العام (صفحات، قوائم، تسجيل، نماذج، SEO، معاينة)
└── Console/Commands  wisal:create-admin, wisal:backup, wisal:backup-restore, wisal:backup-key, wisal:purge-demo
```

المحتوى، والبرامج والفعاليات، والتسجيلات والمستفيدون، والمستخدمون والصلاحيات، والإعدادات، والتقارير: كل وحدة لها ملف migration وسياسات وموارد إدارة.

## الترجمة (العربية والإنجليزية)
- الحقول القابلة للترجمة أعمدة JSON بصيغة `{"ar": "...", "en": "..."}`، عبر `HasTranslations` وبلا رجوع صامت من الإنجليزية إلى العربية.
- النسخة الإنجليزية تُنشر مستقلة: `en_enabled` مع عنوان إنجليزي معبأ. من دونهما يعرض `/en/...` صفحة «غير متاح بالإنجليزية» مع رابط النسخة العربية، ويرجع الرمز 404.
- نسبة اكتمال الترجمة تظهر في جداول الإدارة.
- المسارات `/ar` و`/en`، والإدارة على `/admin`. RTL وLTR في الموقع واللوحة، ولغة اللوحة حسب تفضيل المستخدم.
- الوقت يُخزَّن بتوقيت UTC ويُعرض بتوقيت `Asia/Riyadh`.

## استخدام JSON (موثّق)
| الجدول.العمود | السبب |
|---|---|
| `*.title/summary/...` | النص بلغتين، ملاصق لسجله |
| `page_blocks.data` | إعدادات المقطع تختلف حسب نوعه |
| `form_fields.options` | خيارات حقل الاختيار وتسمياتها باللغتين |
| `registration_answers.label_snapshot / value_label_snapshot` | لقطة تحفظ معنى الإجابة عند تغيّر النموذج |
| `page_revisions.snapshot` | نسخة كاملة للاستعادة |
| `audit_logs.properties` | تفاصيل العملية بعد حجب الأسرار |
| `settings.value` | قيمة الإعداد |

البيانات التشغيلية كلها علاقات حقيقية بمفاتيح أجنبية: المستفيدون، والتسجيلات، والإجابات، والموافقات، والأحياء، والفئات، والتكليفات.

## مخطط قاعدة البيانات

```mermaid
erDiagram
    users ||--o{ model_has_roles : has
    roles ||--o{ role_has_permissions : grants
    permissions ||--o{ role_has_permissions : ""
    users ||--o{ program_user : "assigned to"
    users ||--o{ event_user : "assigned to"
    users ||--o{ audit_logs : performs

    pages ||--o{ pages : "parent_id (hierarchy)"
    pages ||--o{ page_blocks : contains
    pages ||--o{ page_revisions : history
    pages ||--o{ menu_items : "linked by"
    menu_items ||--o{ menu_items : "dropdown children"
    media ||--o{ pages : og_image
    media ||--o{ programs : image
    media ||--o{ events : image
    media ||--o{ posts : image
    media ||--o{ documents : file

    categories ||--o{ programs : categorises
    categories ||--o{ posts : categorises
    programs ||--o{ events : "has events"
    programs }o--o{ audiences : program_audience
    programs }o--o{ neighborhoods : program_neighborhood
    events }o--o{ audiences : event_audience
    events }o--o{ neighborhoods : event_neighborhood

    forms ||--o{ form_versions : versions
    form_versions ||--o{ form_fields : fields
    forms ||--o{ programs : "uses"
    forms ||--o{ events : "uses"

    beneficiaries ||--o{ registrations : makes
    neighborhoods ||--o{ beneficiaries : lives_in
    age_groups ||--o{ beneficiaries : ""
    registrations }o--|| form_versions : "answered version"
    registrations ||--o{ registration_answers : answers
    registrations ||--o{ registration_status_changes : transitions
    registrations ||--o{ consents : "consentable"
    contact_messages ||--o{ consents : "consentable"
    interest_submissions ||--o{ consents : "consentable"
    programs ||--o{ registrations : "registrable (morph)"
    events ||--o{ registrations : "registrable (morph)"
```

جداول تشغيلية أخرى: `settings`، و`system_heartbeats` (آخر تشغيل للمجدول ومعالج المهام)، و`backup_runs`، و`jobs` و`failed_jobs`، و`notifications` (إشعارات اللوحة)، و`sessions`، و`password_reset_tokens` (الدعوات وإعادة التعيين)، و`cache`.

### قيود وفهارس مهمة
- `registrations.dedupe_key UNIQUE` يمنع تسجيلين نشطين للمستفيد نفسه في البرنامج نفسه، ويصبح NULL عند الرفض أو الإلغاء.
- `registrations.reference UNIQUE` رقم مرجعي عشوائي غير تسلسلي (`WS-XXXXXXXX`).
- `beneficiaries (phone, name_key)` للمطابقة. الجوال وحده ليس هوية فريدة، فالأشقاء يتشاركون جوال ولي الأمر.
- `pages (parent_id, slug) UNIQUE` و`form_versions (form_id, version) UNIQUE` و`form_fields (form_version_id, key) UNIQUE`.
- `registrations.beneficiary_id` و`form_version_id` من نوع RESTRICT، فلا يُفقد تسجيل بحذف.

### منع تجاوز السعة
`RegistrationService::changeStatus` يعمل داخل معاملة. يقفل صف البرنامج أو الفعالية (`SELECT … FOR UPDATE`)، ثم يعدّ المقبولين، ثم يحدّث. يتحقق من ذلك الاختبار `ConcurrentAcceptanceTest`: ثماني عمليات PHP متوازية، كل منها باتصال مستقل بقاعدة البيانات.

## الأمان باختصار
- CSRF عبر Laravel. XSS بالهروب الافتراضي في Blade وتنظيف HTMLPurifier عند الحفظ والعرض. SQL Injection عبر Eloquent واستعلامات مُعلَّمة.
- محاولات الدخول محدودة (Filament)، والنماذج العامة محدودة بخمس محاولات في الدقيقة و50 في اليوم لكل IP، مع honeypot وطابع زمني مشفر.
- التحقق بخطوتين إلزامي في الإنتاج (`WISAL_MFA_REQUIRED=true`). الدعوات روابط لمرة واحدة تنتهي صلاحيتها، ولا كلمات مرور ثابتة.
- الملفات الخاصة على قرص `local` خارج الويب، وتُنزَّل برابط موقّع لعشر دقائق مع تسجيل دخول وفحص سياسة. ملفات SVG والملفات التنفيذية مرفوضة، ونوع الملف يُفحص من محتواه.
- ترويسات أمان، وHSTS على HTTPS، و`noindex` للإدارة والمعاينة وصفحة الاستلام.
- سجل العمليات يحجب كلمات المرور والرموز والأسرار.

## نقاط التوسع (جاهزة ولم تُنفَّذ)
- **API أو بوابة مستفيدين:** `RegistrationService` و`RegistrationFormSchema` مستقلان عن HTTP وFilament.
- **الرسائل النصية وواتساب:** الواجهة `App\Notifications\Channels\MessagingChannel`، مربوطة حاليًا بـ `NullMessagingChannel` (غير مهيأة).
- **التبرعات والمدفوعات والعضويات:** وحدات جديدة بجداول مستقلة. التسجيل مرتبط بـ morph، فيمكن إضافة أنواع جديدة.
- **أقسام ومواقع فرعية:** الصفحات هرمية (`parent_id`). لا يوجد تعدد مستأجرين.
