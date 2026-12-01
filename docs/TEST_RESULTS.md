# نتائج الاختبارات

آخر تشغيل: 1 ديسمبر 2026، على MariaDB 10.11 محليًا وPHP 8.3.6.

## 1. الاختبارات الآلية (PHPUnit)
الأمر: `php artisan test`، على قاعدة `wisal_test` الحقيقية، بلا SQLite.

**النتيجة: 44 اختبارًا ناجحًا، 234 تحققًا، صفر فشل.**

```
 PASS Tests\Unit\PhoneTest
 ✓ saudi formats normalize to international
 PASS Tests\Feature\AuthorizationTest
 ✓ guest and unprivileged users cannot reach admin records or exports 1.30s 
 ✓ assigned officer only sees registrations of assigned programs 0.46s 
 ✓ livewire status action is enforced server side 0.33s 
 ✓ private media requires signature login and permission 0.34s 
 ✓ cannot grant super admin or escalate self 0.41s 
 ✓ cannot grant permissions you do not hold 0.43s 
 ✓ last super admin cannot be disabled or deleted 0.28s 
 ✓ offering with registrations cannot be deleted 0.30s 
 ✓ exports require permission are audited and safe 0.32s 
 ✓ svg and executable uploads are rejected 0.35s 
 ✓ audit log never stores passwords 0.31s 
 PASS Tests\Feature\BackupTest
 ✓ encrypted backup verifies and restores into isolated database 0.62s 
 ✓ backup refuses without key 0.34s 
 PASS Tests\Feature\ConcurrentAcceptanceTest
 ✓ parallel acceptance never exceeds capacity 2.65s 
 PASS Tests\Feature\ContentPublishingTest
 ✓ admin edit of page is reflected on site 1.27s 
 ✓ new custom page with blocks in both languages 0.35s 
 ✓ drafts scheduled and archived content is not public 0.36s 
 ✓ hidden block is not rendered 0.28s 
 ✓ english is published independently and never shows arabic as englis… 0.31s 
 ✓ editor without publish permission cannot publish 0.37s 
 ✓ private preview requires signature and permission 0.32s 
 PASS Tests\Feature\RegistrationTest
 ✓ submission is received not accepted and stores answers consents and… 0.33s 
 ✓ editing a used form creates new version and keeps old answer meanin… 0.30s 
 ✓ duplicate blocked but siblings with same guardian phone allowed 0.30s 
 ✓ guardian fields required when targeting children 0.27s 
 ✓ registration closed or disabled is rejected and button hidden 0.30s 
 ✓ spam honeypot and too fast submissions are rejected 0.29s 
 ✓ public form rate limit 0.48s 
 ✓ mail failure keeps request and does not accept it 0.42s 
 ✓ mail not configured is reported not claimed 0.30s 
 ✓ capacity counts only accepted and blocks over acceptance 0.32s 
 ✓ invalid status transition is refused and history recorded 0.33s 
 PASS Tests\Feature\SiteTest
 ✓ arabic is default rtl and english is ltr with translated ui 0.33s 
 ✓ language switch points to the corresponding page 0.34s 
 ✓ empty sections are hidden on home 0.32s 
 ✓ demo data is hidden in production 0.30s 
 ✓ demo seeder refuses to run in production 0.34s 
 ✓ feature toggle hides page and menu link 0.30s 
 ✓ identity settings change tokens without code changes 0.44s 
 ✓ sitemap contains only published with hreflang and robots respects n… 0.38s 
 ✓ links and media follow app url after domain change 0.36s 
 ✓ contact and interest forms store with consent 0.38s 
 ✓ security headers present 0.31s 
 Tests: 44 passed (234 assertions)
```

### ربط الاختبارات بمعايير القبول
| المعيار المطلوب | الاختبار |
|---|---|
| تعديل محتوى من الإدارة وانعكاسه على الموقع | `ContentPublishingTest::test_admin_edit_of_page_is_reflected_on_site` (عبر Livewire الفعلي) |
| منع ظهور المسودات والمجدول والمؤرشف | `test_drafts_scheduled_and_archived_content_is_not_public`, `test_hidden_block_is_not_rendered` |
| استقلال نشر الإنجليزية | `test_english_is_published_independently_and_never_shows_arabic_as_english` |
| صلاحية نشر مستقلة | `test_editor_without_publish_permission_cannot_publish` |
| المعاينة الخاصة | `test_private_preview_requires_signature_and_permission` |
| منع الوصول غير المصرح للسجلات والملفات والتصدير | `AuthorizationTest`: guest/unprivileged, assigned officer scope, private media, exports |
| إجراءات Livewire على الخادم | `test_livewire_status_action_is_enforced_server_side` |
| منع رفع الصلاحيات ذاتيًا وحماية آخر Super Admin | `test_cannot_grant_super_admin_or_escalate_self`, `test_cannot_grant_permissions_you_do_not_hold`, `test_last_super_admin_cannot_be_disabled_or_deleted` |
| تسجيل طلب مع الموافقات وإجابات إصدار النموذج الصحيح | `test_submission_is_received_not_accepted_and_stores_answers_consents_and_version`, `test_editing_a_used_form_creates_new_version_and_keeps_old_answer_meaning` |
| منع تجاوز السعة عند القبول المتزامن | `ConcurrentAcceptanceTest`: 8 عمليات PHP متوازية (fork) بسعة 3، فقُبل 3 بالضبط ورُفض 5 |
| التمييز بين الاستلام والقبول، وحفظ الطلب عند فشل البريد | `test_mail_failure_keeps_request_and_does_not_accept_it`, `test_mail_not_configured_is_reported_not_claimed` |
| الأشقاء والتكرار وتطبيع الجوال | `test_duplicate_blocked_but_siblings_with_same_guardian_phone_allowed`, `PhoneTest` |
| العربية والإنجليزية وRTL وLTR | `SiteTest::test_arabic_is_default_rtl_and_english_is_ltr_with_translated_ui`, `test_language_switch_points_to_the_corresponding_page` |
| إخفاء البيانات التجريبية والأقسام الفارغة في الإنتاج | `test_demo_data_is_hidden_in_production`, `test_demo_seeder_refuses_to_run_in_production`, `test_empty_sections_are_hidden_on_home` |
| سلامة الروابط والوسائط بعد تغيير النطاق | `test_links_and_media_follow_app_url_after_domain_change` |
| Sitemap وhreflang وrobots ومنع الفهرسة | `test_sitemap_contains_only_published_with_hreflang_and_robots_respects_noindex` |
| النسخ الاحتياطي المشفر والاستعادة إلى قاعدة معزولة | `BackupTest` |
| رفض SVG، وتحييد معادلات CSV، وعدم تسجيل كلمات المرور | `test_svg_and_executable_uploads_are_rejected`, `test_exports_require_permission_are_audited_and_safe`, `test_audit_log_never_stores_passwords` |
| الحد من الإرسال والرسائل الآلية | `test_public_form_rate_limit`, `test_spam_honeypot_and_too_fast_submissions_are_rejected` |

## 2. سيناريو القبول في متصفح حقيقي (Playwright وChromium)
الملف `tests/browser/acceptance.js`، وشُغّل على الخادم المحلي بقاعدة MariaDB:

| الخطوة | النتيجة |
|---|---|
| دخول المالك التقني | ✅ |
| إنشاء صفحة باللغتين ونشرها، وظهورها على `/ar/summer` و`/en/summer` | ✅ |
| إنشاء برنامج باللغتين بتسجيل مفتوح وسعة 2 ونشره | ✅ |
| إنشاء فعالية باللغتين ونشرها | ✅ |
| تسجيل فعلي من جوال (iPhone 13، عربي) والحصول على رقم مرجعي | ✅ |
| فتح الطلب في اللوحة وتغيير حالته إلى «مقبول» | ✅ |
| تصدير CSV يحتوي التسجيل | ✅ |
| تغيير لون الهوية من اللوحة مع المعاينة وظهوره في الموقع | ✅ |
| دعوة مستخدم بدور «محرر محتوى»، وتعيين كلمته من رابط الدعوة، ودخوله، ومنعه من التسجيلات (403) | ✅ |
| أخطاء JavaScript في المتصفح | **لا يوجد** |
| تمرير أفقي على 390px وعلى 1366px | **لا يوجد** |
| اتجاه الصفحة: `rtl` للعربية و`ltr` للإنجليزية | ✅ |

`tests/browser/admin-crawl.js` فتح 43 صفحة في لوحة الإدارة، وكلها أرجعت 200.

## 3. أخطاء اكتُشفت بالاختبارات وأُصلحت
- فلتر التاريخ في صفحة التسجيلات: اسم معامل خاطئ كان يُسقط الصفحة.
- جعل كل مكونات اللوحة مستمرة (persistent) كان يُسقط الجلسة في طلبات Livewire.
- حقن المعاملات بالاسم في Filament (`$query` و`$search`) في قوائم الاختيار والبحث.
- التحميل الكسول (N+1) في صفحة عرض الطلب.
- المحرك الافتراضي للقاعدة على الاستضافة ليس InnoDB، والمنصة تفرض InnoDB الآن.

## 4. ما لم يُختبر أو اختُبر جزئيًا
- **على الخادم الحي:** تحققت من الصفحات العامة وصفحة دخول اللوحة والأصول (رموز 200)، ومن ترويسات الأمان، ومن حجب `.env`. لم أختبر تسجيل الدخول ولا التسجيل على الخادم الحي، لأن حساب الإدارة لم يُنشأ بعد ولأن شهادة SSL غير صادرة.
- **الخط العربي:** في بيئة الاختبار حُجب Google Fonts فظهر خط بديل في الصور. على الاستضافة يُحمَّل خط IBM Plex Sans Arabic.
- **الإرسال الفعلي للبريد:** لم يُختبر، لأن البريد غير مهيأ عمدًا. اختبرت حالتي «غير مهيأ» و«فشل الاتصال».
- **الأداء تحت الحمل والاستعلامات البطيئة:** لم أُجرِ اختبار حمل. منعتُ N+1 في الاختبارات، وأضفت فهارس للأعمدة المستخدمة في التصفية.
- **قارئات الشاشة:** لم أُجرِ تدقيق وصول آليًا كاملًا. الواجهة فيها تسميات حقول، و`aria-describedby` للأخطاء، ورابط تخطي، وتركيز مرئي، وأزرار لمس بارتفاع 44px أو أكثر.
