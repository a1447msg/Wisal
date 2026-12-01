# منصة جمعية وصال المجتمعية — الإصدار الأول

منصة لجمعية مجتمعية تخدم أهالي وسكان أبحر الشمالية وأبحر الجنوبية في جدة. تتكون من موقع عام بالعربية والإنجليزية، ولوحة إدارة كاملة لإدارة المحتوى والبرامج والفعاليات والتسجيلات والمستفيدين والصلاحيات والهوية.

- **الموقع المنشور (نطاق فرعي مؤقت):** https://wisal.azzam.cc. ينتظر إصدار شهادة SSL، انظر `docs/DEPLOYMENT.md`.
- **لوحة الإدارة:** `/admin`
- **التقنيات:** Laravel 12.74، وFilament 5.12، وLivewire 4.4، وSpatie Permission 6.25، وTailwind 4، وAlpine 3، وMySQL أو MariaDB. التفاصيل في `docs/ARCHITECTURE.md`.

## الوثائق
| الملف | المحتوى |
|---|---|
| `docs/ARCHITECTURE.md` | القرار التقني، والوحدات، ومخطط قاعدة البيانات، واستخدام JSON، والأمان، ونقاط التوسع |
| `docs/PERMISSIONS.md` | مصفوفة الصلاحيات وقواعد الأمان الثابتة |
| `docs/ADMIN_GUIDE_AR.md` | دليل استخدام المدير بالعربية |
| `docs/DEPLOYMENT.md` | النشر، والخطوات المتبقية، والمجدول، والنسخ والاستعادة، والانتقال للنطاق الرئيسي، وتقدير الموارد |
| `docs/TEST_RESULTS.md` | نتائج الاختبارات الآلية واختبار المتصفح |
| `docs/ROADMAP.md` | التوسعات المقترحة للمرحلة الثانية |
| `docs/screenshots/` | صور الواجهات (موقع ولوحة، عربي وإنجليزي، جوال وحاسوب) |

## التشغيل محليًا
```bash
cp .env.example .env            # ثم عدّل: APP_ENV=local, APP_DEBUG=true, APP_URL=http://localhost:8000, بيانات القاعدة
composer install
npm ci && npm run build
php artisan key:generate
php artisan migrate --seed       # بيانات أساسية آمنة للإنتاج: أدوار، وصفحات النظام، وقوائم، وفئات
php artisan db:seed --class=DemoSeeder   # اختياري: بيانات تجريبية موسومة (مرفوض في الإنتاج)
php artisan storage:link
php artisan wisal:create-admin --email=you@example.com   # يطبع رابط تعيين كلمة مرور لمرة واحدة
php artisan serve
```
مفتاح النسخ الاحتياطي يُولَّد بالأمر `php artisan wisal:backup-key`.

## الاختبارات
```bash
# تحتاج قاعدة MySQL أو MariaDB باسم wisal_test (انظر phpunit.xml)
php artisan test
# اختبار المتصفح (Playwright): يتطلب خادمًا محليًا وبيانات تجريبية
node tests/browser/acceptance.js
```

## إنشاء أول مالك تقني بأمان
لا توجد كلمة مرور ثابتة في المشروع. نفّذ `php artisan wisal:create-admin --email=...`، فيُطبع رابط لمرة واحدة ينتهي خلال ثلاثة أيام. عند أول دخول في الإنتاج تُفرض المصادقة الثنائية (`WISAL_MFA_REQUIRED=true`).

## الأوامر المخصصة
| الأمر | الوظيفة |
|---|---|
| `wisal:create-admin` | إنشاء أو ترقية مالك تقني مع رابط تعيين كلمة المرور |
| `wisal:backup` | نسخة مشفرة للقاعدة والملفات، ثم التحقق، ثم حذف النسخ الأقدم |
| `wisal:backup-restore {path} --connection=restore_test` | استعادة نسخة إلى قاعدة معزولة |
| `wisal:backup-key` | توليد مفتاح التشفير |
| `wisal:purge-demo` | حذف كل البيانات التجريبية |
