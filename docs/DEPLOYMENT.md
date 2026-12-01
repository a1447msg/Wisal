# دليل النشر والتشغيل والنسخ الاحتياطي والانتقال إلى النطاق الرئيسي

## 1. ما نُشر فعليًا (1 ديسمبر 2026)

| البند | القيمة | الحالة |
|---|---|---|
| النطاق الفرعي | `wisal.azzam.cc` (سجل A إلى 162.254.39.99) | ✅ أُنشئ ويعمل |
| مجلد الويب (document root) | `/home/azzamefa/wisal.azzam.cc` (فيه `index.php` و`.htaccess` والأصول فقط) | ✅ |
| مجلد التطبيق (خارج الويب) | `/home/azzamefa/wisal_app` | ✅ |
| قاعدة البيانات | `azzamefa_wisal`، والمستخدم `azzamefa_wisal`، بمحرك InnoDB | ✅ الجداول والبيانات الأساسية جاهزة |
| PHP | 8.2.36 (LiteSpeed، والـ CLI في `/usr/local/bin/php`) | ✅ |
| قاعدة البيانات على الخادم | MariaDB 11.4 | ✅ |
| `.env` | `APP_ENV=production`، `APP_DEBUG=false`، التحقق بخطوتين إلزامي، البريد `log` (غير مهيأ) | ✅ صلاحيات 600 |
| شهادة SSL | ⚠️ **غير صادرة بعد**. الخادم يقدّم الشهادة العامة `*.web-hosting.com` | ❌ يلزم إجراء منك (انظر 2.1) |
| المجدول (Cron) | `* * * * * schedule:run` أُضيف (مع الإبقاء على cron الموجود)، وأول نسخة احتياطية مشفرة نُفذت وتم التحقق منها | ✅ |
| أول حساب Super Admin | `admin@wisal.azzam.cc` بكلمة مرور مؤقتة سُلّمت للمالك (يجب تغييرها مع البريد بعد أول دخول) | ✅ |

لم يُعدَّل أي موقع أو مجلد أو قاعدة بيانات أخرى في الحساب. ملفات النشر المؤقتة والنسخ الاحتياطية التي أنشأتها أداة الكتابة حُذفت كلها.

## 2. خطوات متبقية تحتاج تنفيذك

### 2.1 إصدار شهادة SSL
ميزة AutoSSL غير مفعلة لهذا الحساب. النطاقات الأخرى (hb وsada وmanara) عليها شهادات Let's Encrypt.
1. cPanel ← **SSL/TLS Status** أو أداة Namecheap «Let's Encrypt/SSL» في cPanel.
2. اختر `wisal.azzam.cc` (و`www.wisal.azzam.cc` إن وُجد) ← Issue/Run.
3. تحقق بالأمر `curl -I https://wisal.azzam.cc/ar`، ويجب ألا يظهر أي تحذير للشهادة.

> حتى تصدر الشهادة سيعرض المتصفح تحذيرًا أمنيًا، لأن الموقع يفرض HTTPS (`.htaccess` و`SESSION_SECURE_COOKIE=true`).

### 2.2 إضافة مهمة المجدول (Cron)
cPanel ← **Cron Jobs** ← Add New Cron Job ← Every minute (`* * * * *`):
```
/usr/local/bin/php /home/azzamefa/wisal_app/artisan schedule:run >> /dev/null 2>&1
```
المجدول وحده يشغّل:
- معالجة مهام الخلفية كل دقيقة (`queue:work --stop-when-empty`)، لأن الاستضافة المشتركة لا تدعم عاملًا دائمًا. **الحد:** قد يتأخر الإشعار حتى دقيقة.
- النسخ الاحتياطي اليومي المشفر الساعة 02:30 بتوقيت الرياض، مع تحقق تلقائي وحذف النسخ الأقدم من 14 يومًا.
- تنظيف رموز الدعوات المنتهية، والمهام الفاشلة القديمة.
- نبضة «آخر تشغيل للمجدول» التي تظهر في صفحة حالة النظام.

### 2.3 إنشاء أول مالك تقني (Super Admin)
لا توجد كلمة مرور ثابتة في المشروع. نفّذ مرة واحدة من cPanel ← **Terminal** (إن توفر):
```
cd ~/wisal_app && /usr/local/bin/php artisan wisal:create-admin --email=YOUR_EMAIL --name="المالك التقني"
```
إن لم يتوفر Terminal، أضف مهمة Cron لمرة واحدة بالأمر نفسه، واجعل المخرجات تُكتب إلى ملف خارج الويب، ثم احذف المهمة:
```
/usr/local/bin/php /home/azzamefa/wisal_app/artisan wisal:create-admin --email=YOUR_EMAIL > /home/azzamefa/wisal_deploy/admin-link.txt 2>&1
```
الأمر يطبع **رابطًا لمرة واحدة صالحًا ثلاثة أيام**. افتحه واختر كلمة المرور (12 حرفًا أو أكثر، فيها حروف وأرقام). عند أول دخول تُطلب **إعداد المصادقة الثنائية** بتطبيق مثل Google Authenticator، فاحفظ رموز الاسترداد. احذف ملف `admin-link.txt` بعد الاستخدام.

### 2.4 مفتاح النسخ الاحتياطي
القيمة `BACKUP_ENCRYPTION_KEY` موجودة في `~/wisal_app/.env`. **انسخها إلى مدير كلمات مرور خارج الخادم**، فبدونها لا يمكن فك أي نسخة احتياطية.

### 2.5 البريد (اختياري)
حاليًا `MAIL_MAILER=log`، فالمنصة لا ترسل بريدًا وتعرض «البريد غير مهيأ» بوضوح. لتفعيله أنشئ صندوقًا مثل `no-reply@...` من cPanel، ثم عدّل `.env`:
```
MAIL_MAILER=smtp
MAIL_HOST=mail.azzam.cc
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=no-reply@...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@...
```
بعدها نفّذ `php artisan config:cache`.

## 3. تحديث المنصة (نشر إصدار جديد)
1. محليًا: `composer install --no-dev -o`، ثم `npm ci && npm run build`، ثم `php artisan test`.
2. فعّل وضع الصيانة على الخادم: `php artisan down --retry=60`.
3. ارفع الملفات المتغيرة إلى `~/wisal_app` (Git Version Control في cPanel، أو File Manager، أو SFTP). لا تستبدل `.env` ولا `storage/`.
4. انسخ محتوى `wisal_app/public` (عدا `index.php` و`.htaccess`) إلى `~/wisal.azzam.cc`.
5. نفّذ: `php artisan migrate --force && php artisan optimize && php artisan filament:optimize && php artisan up`.
6. لا يوجد عامل دائم يحتاج إعادة تشغيل. المجدول يلتقط الكود الجديد في الدقيقة التالية. على VPS نفّذ `php artisan queue:restart`.

### التراجع الآمن عن إصدار فاشل
- قبل كل تحديث خذ نسخة: `php artisan wisal:backup`، وانسخ مجلد التطبيق إلى `wisal_app_prev`.
- عند الفشل: `php artisan down`، ثم أعد `wisal_app_prev` مكانه، ثم استعد قاعدة البيانات من النسخة إن كانت migrations الإصدار الجديد قد غيّرتها (انظر 4)، ثم `php artisan optimize && php artisan up`.
- كل migration يحتوي `down()`، لذا يمكن أيضًا `php artisan migrate:rollback --step=N` إن لم تُفقد بيانات.

## 4. النسخ الاحتياطي والاستعادة
- **ما يُنسخ:** القاعدة كاملة (تفريغ SQL بـ PHP، دون أدوات shell)، وملفات `storage/app/public` و`storage/app/private`.
- **التشفير:** XChaCha20-Poly1305 عبر libsodium بالمفتاح `BACKUP_ENCRYPTION_KEY`. يرفض النظام إنشاء نسخة غير مشفرة.
- **المكان:** `~/wisal_app/storage/app/backups` خارج الويب بصلاحيات 600. يُنصح بنقل نسخة أسبوعيًا خارج الخادم.
- **الاحتفاظ:** `BACKUP_RETENTION_DAYS=14` (قابل للتعديل).
- **التحقق:** بعد كل نسخة تُفك وتُفحص سلامة الأرشيف، وتظهر «آخر نسخة مؤكدة» في صفحة حالة النظام.
- **اختبار الاستعادة في بيئة معزولة:** أنشئ قاعدة فارغة (مثل `azzamefa_wisal_restore`)، ثم ضع اسمها في `RESTORE_DB_DATABASE`، ثم:
  ```
  php artisan wisal:backup-restore storage/app/backups/<file>.zip.enc --connection=restore_test
  ```
  الاستعادة إلى القاعدة الحية تتطلب `--force-live` وكتابة `RESTORE`. اختبار آلي يغطي هذا (`BackupTest`).

## 5. الانتقال لاحقًا إلى النطاق الرئيسي
النطاق لا يُكتب في الكود. كل الروابط وCanonical وSitemap وروابط الوسائط تُولَّد من `APP_URL`، ويتحقق من ذلك الاختبار `test_links_and_media_follow_app_url_after_domain_change`.
1. أضف النطاق الجديد في cPanel (Addon Domain) واجعل مجلده `wisal.azzam.cc`، أو انقل الملفات إلى مجلده الجديد مع تعديل مسار `index.php`.
2. اربط DNS (سجل A أو CNAME) ثم أصدر SSL للنطاق الجديد.
3. في `.env`: `APP_URL=https://NEW-DOMAIN`، ثم `php artisan config:cache`.
4. حوّل النطاق الفرعي القديم بتحويل 301 يحافظ على المسارات. ضع في `wisal.azzam.cc/.htaccess` (أعلى الملف):
   ```
   RewriteEngine On
   RewriteCond %{HTTP_HOST} ^wisal\.azzam\.cc$ [NC]
   RewriteRule ^(.*)$ https://NEW-DOMAIN/$1 [R=301,L]
   ```
5. ألغِ منع الفهرسة من **الإعدادات ← الميزات والنشر** عند اعتماد الإطلاق، ثم أرسل `https://NEW-DOMAIN/sitemap.xml` إلى Google Search Console.
6. ملكية النطاق لا تشترط أن تكون الاستضافة لدى الجهة نفسها. يكفي توجيه DNS.

## 6. فصل البيئات
| البيئة | قاعدة البيانات | APP_ENV | الفهرسة |
|---|---|---|---|
| تطوير | محلية (`wisal`) | `local` | غير مهم |
| تجربة (اقتراح: `staging-wisal.azzam.cc`) | قاعدة مستقلة | `staging` | `WISAL_NOINDEX=true` مع حماية بكلمة مرور (cPanel ← Directory Privacy) |
| إنتاج | `azzamefa_wisal` | `production` | يتحكم بها إعداد «منع الفهرسة» في اللوحة (مفعّل حاليًا حتى الإطلاق) |

البيانات التجريبية لا تُنشأ في الإنتاج: `DemoSeeder` يرفض العمل هناك، وأي سجل `is_demo` يُستبعد تلقائيًا.

## 7. التحقق من متطلبات Namecheap (الاستضافة الحالية)
| المتطلب | النتيجة الفعلية |
|---|---|
| PHP 8.2+ بإضافات pdo_mysql وmbstring وintl وgd وzip وfileinfo وopenssl وcurl وxml وbcmath | ✅ كلها موجودة (فُحصت) |
| `exec`/`proc_open` | ✅ متاحة |
| SSH | لم يُتحقق منه. أداة الربط المتاحة لا توفره، ونافذة Terminal في cPanel قد تكون متاحة |
| Composer على الخادم | ❌ غير موجود. الاعتماديات تُرفع جاهزة داخل `vendor/` |
| مجلد public مستقل | ✅ بفصل `wisal_app` عن مجلد الويب |
| Cron | ✅ متاح (يوجد cron آخر في الحساب) |
| Queue دائم | ❌ غير متاح على الاستضافة المشتركة، والبديل المجدول كل دقيقة موثّق أعلاه |
| MySQL/MariaDB | ✅ MariaDB 11.4. المحرك الافتراضي غير InnoDB، والمنصة تفرض InnoDB صراحة (`DB_ENGINE=InnoDB`) |

**البديل عند النمو:** VPS مُدار عبر Laravel Forge أو Ploi أو Cloudways (Ubuntu، PHP 8.3، MySQL 8، Supervisor لعامل دائم، Redis للكاش والجلسات). البنية لا تحتاج تغييرًا. يكفي ضبط `WISAL_SCHEDULER_RUNS_QUEUE=false` وتشغيل `queue:work` تحت Supervisor.

## 8. تقدير الموارد (مشروط وغير مضمون)
| المورد | المرحلة الأولى (تقدير) | كيف يُقاس قبل الترقية |
|---|---|---|
| التطبيق | حوالي 200 ميجابايت (منها الاعتماديات حوالي 196) | ثابت تقريبًا |
| قاعدة البيانات | أقل من 50 ميجابايت لعشرات الآلاف من التسجيلات | cPanel ← MySQL Databases، أو صفحة حالة النظام |
| الوسائط | يعتمد على رفع الصور (حد 10 ميجابايت للملف) | «حجم الوسائط المرفوعة» في صفحة حالة النظام |
| النسخ الاحتياطية | حجم القاعدة والوسائط مضروبًا في 14 نسخة | `storage/app/backups` |
| المعالجة | الاستضافة الحالية: 2 CPU، 1 جيجابايت ذاكرة، 20 عملية دخول | cPanel ← Resource Usage (حالات CPU/EP faults)، وزمن الاستجابة |

ارقِّ الخطة أو انتقل إلى VPS عند ظهور تجاوزات متكررة في Resource Usage، أو عندما يتجاوز زمن الاستجابة ثانيتين في أوقات فتح التسجيل، أو إذا احتجت عاملًا دائمًا أو إرسال بريد بكميات كبيرة. لا أذكر تكلفة لأني لم أتحقق من أسعار الخطط.

## 9. المراقبة والصيانة
- السجلات اليومية في `storage/logs/laravel-*.log`، مستوى warning، تحتفظ بأسبوعين.
- صفحة **سجل العمليات وحالة النظام ← حالة النظام**: القاعدة، والمجدول، والمهام الفاشلة، والبريد، والنسخ الاحتياطي، ومفتاح التشفير، والبيئة، وDebug.
- تحديث الاعتماديات شهريًا محليًا (`composer update` بعد مراجعة changelog، ثم الاختبارات)، ثم نشرها كما في القسم 3.
- لاحقًا: ربط Sentry أو Flare عبر متغيرات البيئة لمراقبة الأخطاء.
