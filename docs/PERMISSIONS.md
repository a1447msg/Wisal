# مصفوفة الصلاحيات — Permission matrix

- الصلاحيات بصيغة `{الوحدة}.{الإجراء}`، ومصدرها الوحيد `app/Services/Permissions.php`.
- الأدوار الابتدائية قابلة للتعديل من **المستخدمون والصلاحيات ← الأدوار**. المالك التقني يملك كل الصلاحيات صراحة، ولا يُعدَّل دوره.
- التحقق يتم على الخادم في كل طلب (Policies) وفي كل إجراء Livewire وكل تنزيل وتصدير. إخفاء الأزرار طبقة إضافية فقط.

## قواعد أمان ثابتة (تنطبق على الجميع، بما فيهم المالك التقني)
| القاعدة | مكان التنفيذ |
|---|---|
| لا يعدّل المستخدم أدواره بنفسه، ولا يعطّل حسابه | `AccountGuard::assertCanAssignRoles`, `SyncsAssignments` |
| لا يمنح دور المالك التقني إلا مالك تقني | `AccountGuard` + قائمة الخيارات |
| لا يمنح أحد دورًا أو صلاحية لا يملكها | `AccountGuard::assertCanSetRolePermissions` |
| لا يُعطَّل أو يُحذف آخر مالك تقني نشط | `UserObserver` → `AccountGuard::assertNotLastSuperAdmin` |
| لا يُحذف برنامج أو فعالية لها تسجيلات، والحذف النهائي ممنوع | `OfferingPolicy` |
| تعديل محتوى منشور يتطلب صلاحية النشر | `ModulePolicy::update` + `Publishing::enforce` |
| المسؤول المكلَّف ببرامج محددة يرى تسجيلاتها فقط (إن لم يملك `registrations.view_all`) | `RegistrationPolicy::scopeQuery` |
| لا تُحذف التسجيلات، والبديل حالة «ملغى» | `RegistrationPolicy` |
| حذف بيانات المستفيد عملية مضبوطة (إخفاء الهوية) بصلاحية `beneficiaries.erase` | `BeneficiaryResource::eraseAction` |
| صفحة حالة النظام للمالك التقني فقط | `SystemStatus::canAccess` |

## المصفوفة
| الصلاحية | Super Admin | مدير الجمعية | محرر محتوى | مسؤول برامج | مسؤول تسجيل | قارئ تقارير |
|---|---|---|---|---|---|---|
| `pages.view` | ✓ | ✓ | ✓ |  |  |  |
| `pages.create` | ✓ | ✓ | ✓ |  |  |  |
| `pages.update` | ✓ | ✓ | ✓ |  |  |  |
| `pages.delete` | ✓ | ✓ |  |  |  |  |
| `pages.publish` | ✓ | ✓ |  |  |  |  |
| `menus.view` | ✓ | ✓ | ✓ |  |  |  |
| `menus.update` | ✓ | ✓ | ✓ |  |  |  |
| `media.view` | ✓ | ✓ | ✓ | ✓ |  |  |
| `media.create` | ✓ | ✓ | ✓ | ✓ |  |  |
| `media.update` | ✓ | ✓ | ✓ |  |  |  |
| `media.delete` | ✓ | ✓ |  |  |  |  |
| `media.view_private` | ✓ | ✓ |  |  |  |  |
| `programs.view` | ✓ | ✓ |  | ✓ | ✓ |  |
| `programs.create` | ✓ | ✓ |  | ✓ |  |  |
| `programs.update` | ✓ | ✓ |  | ✓ |  |  |
| `programs.delete` | ✓ | ✓ |  |  |  |  |
| `programs.publish` | ✓ | ✓ |  |  |  |  |
| `events.view` | ✓ | ✓ |  | ✓ | ✓ |  |
| `events.create` | ✓ | ✓ |  | ✓ |  |  |
| `events.update` | ✓ | ✓ |  | ✓ |  |  |
| `events.delete` | ✓ | ✓ |  |  |  |  |
| `events.publish` | ✓ | ✓ |  |  |  |  |
| `forms.view` | ✓ | ✓ |  | ✓ |  |  |
| `forms.create` | ✓ | ✓ |  | ✓ |  |  |
| `forms.update` | ✓ | ✓ |  | ✓ |  |  |
| `forms.delete` | ✓ | ✓ |  |  |  |  |
| `registrations.view` | ✓ | ✓ |  | ✓ | ✓ |  |
| `registrations.view_all` | ✓ | ✓ |  |  | ✓ |  |
| `registrations.update` | ✓ | ✓ |  | ✓ | ✓ |  |
| `registrations.decide` | ✓ | ✓ |  | ✓ | ✓ |  |
| `registrations.export` | ✓ | ✓ |  |  |  |  |
| `beneficiaries.view` | ✓ | ✓ |  | ✓ | ✓ |  |
| `beneficiaries.update` | ✓ | ✓ |  |  | ✓ |  |
| `beneficiaries.export` | ✓ | ✓ |  |  |  |  |
| `beneficiaries.erase` | ✓ |  |  |  |  |  |
| `interests.view` | ✓ | ✓ |  |  | ✓ |  |
| `interests.update` | ✓ | ✓ |  |  | ✓ |  |
| `interests.delete` | ✓ | ✓ |  |  |  |  |
| `interests.export` | ✓ | ✓ |  |  |  |  |
| `posts.view` | ✓ | ✓ | ✓ |  |  |  |
| `posts.create` | ✓ | ✓ | ✓ |  |  |  |
| `posts.update` | ✓ | ✓ | ✓ |  |  |  |
| `posts.delete` | ✓ | ✓ |  |  |  |  |
| `posts.publish` | ✓ | ✓ |  |  |  |  |
| `documents.view` | ✓ | ✓ | ✓ |  |  |  |
| `documents.create` | ✓ | ✓ | ✓ |  |  |  |
| `documents.update` | ✓ | ✓ | ✓ |  |  |  |
| `documents.delete` | ✓ | ✓ |  |  |  |  |
| `documents.publish` | ✓ | ✓ |  |  |  |  |
| `messages.view` | ✓ | ✓ |  |  | ✓ |  |
| `messages.update` | ✓ | ✓ |  |  | ✓ |  |
| `messages.delete` | ✓ | ✓ |  |  |  |  |
| `faqs.view` | ✓ | ✓ | ✓ |  |  |  |
| `faqs.create` | ✓ | ✓ | ✓ |  |  |  |
| `faqs.update` | ✓ | ✓ | ✓ |  |  |  |
| `faqs.delete` | ✓ | ✓ |  |  |  |  |
| `taxonomies.view` | ✓ | ✓ |  | ✓ |  |  |
| `taxonomies.create` | ✓ | ✓ |  |  |  |  |
| `taxonomies.update` | ✓ | ✓ |  |  |  |  |
| `taxonomies.delete` | ✓ | ✓ |  |  |  |  |
| `users.view` | ✓ | ✓ |  |  |  |  |
| `users.create` | ✓ | ✓ |  |  |  |  |
| `users.update` | ✓ | ✓ |  |  |  |  |
| `users.delete` | ✓ |  |  |  |  |  |
| `roles.view` | ✓ | ✓ |  |  |  |  |
| `roles.create` | ✓ |  |  |  |  |  |
| `roles.update` | ✓ |  |  |  |  |  |
| `roles.delete` | ✓ |  |  |  |  |  |
| `settings.view` | ✓ | ✓ |  |  |  |  |
| `settings.update` | ✓ | ✓ |  |  |  |  |
| `reports.view` | ✓ | ✓ |  | ✓ |  | ✓ |
| `reports.export` | ✓ | ✓ |  |  |  |  |
| `audit.view` | ✓ | ✓ |  |  |  |  |
| `system.view` | ✓ |  |  |  |  |  |
