<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Media;
use App\Models\Registration;
use App\Models\User;
use App\Services\AccountGuard;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_unprivileged_users_cannot_reach_admin_records_or_exports(): void
    {
        $this->get('/admin/registrations')->assertRedirect('/admin/login');
        $this->get('/admin-export/registrations')->assertRedirect();

        $viewer = $this->userWithRole('reports_viewer');
        $this->actingAs($viewer);
        $this->get('/admin/registrations')->assertForbidden();
        $this->get('/admin/beneficiaries')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/site-settings')->assertForbidden();
        $this->get('/admin/system-status')->assertForbidden();
        $this->get('/admin-export/registrations')->assertForbidden();
        $this->get('/admin-export/beneficiaries')->assertForbidden();
        $this->get('/admin/reports')->assertOk();
    }

    public function test_assigned_officer_only_sees_registrations_of_assigned_programs(): void
    {
        $mine = $this->program(['slug' => 'mine']);
        $other = $this->program(['slug' => 'other']);
        $svc = app(RegistrationService::class);
        $rMine = $svc->submit($mine, $this->registrationPayload(['full_name' => 'مستفيد برنامجي']));
        $rOther = $svc->submit($other, $this->registrationPayload(['full_name' => 'مستفيد آخر', 'phone' => '0567777777']));

        $officer = $this->userWithRole('programs_officer');
        $officer->programs()->attach($mine->id);
        $this->actingAs($officer);

        Livewire::test(ListRegistrations::class)->assertCanSeeTableRecords([$rMine])->assertCanNotSeeTableRecords([$rOther]);
        $this->get('/admin/registrations/' . $rMine->id)->assertOk();
        $this->get('/admin/registrations/' . $rOther->id)->assertNotFound();
        $this->assertFalse($officer->can('decide', $rOther));
        $this->assertTrue($officer->can('decide', $rMine));
        $this->assertFalse($officer->can('update', $other), 'cannot edit unassigned program');
    }

    public function test_livewire_status_action_is_enforced_server_side(): void
    {
        $p = $this->program();
        $r = app(RegistrationService::class)->submit($p, $this->registrationPayload());
        $reader = $this->userWithPermissions(['registrations.view', 'registrations.view_all']); // no "decide"
        $this->actingAs($reader);

        Livewire::test(ViewRegistration::class, ['record' => $r->getRouteKey()])
            ->assertActionHidden('change_status');
        $this->assertFalse($reader->can('decide', $r));
        $this->assertSame(RegistrationStatus::New, $r->fresh()->status);
    }

    public function test_private_media_requires_signature_login_and_permission(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private-media/x.pdf', '%PDF-1.4 test');
        $m = Media::query()->create(['disk' => 'local', 'path' => 'private-media/x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 12]);
        $signed = URL::temporarySignedRoute('media.private', now()->addMinutes(5), ['media' => $m->id]);

        $this->get($signed)->assertRedirect(); // guest
        $this->actingAs($this->userWithPermissions(['media.view']))->get($signed)->assertForbidden();
        $this->actingAs($this->superAdmin())->get('/media/private/' . $m->id)->assertForbidden(); // unsigned
        $this->actingAs($this->superAdmin())->get($signed)->assertOk();
    }

    public function test_cannot_grant_super_admin_or_escalate_self(): void
    {
        $manager = $this->userWithRole('manager');
        $target = $this->userWithRole('content_editor');
        $super = Role::findByName(User::SUPER_ADMIN);

        try {
            AccountGuard::assertCanAssignRoles($manager, $target, [$super->id]);
            $this->fail('manager granted super admin');
        } catch (ValidationException) {
        }
        try {
            AccountGuard::assertCanAssignRoles($manager, $manager, [$super->id]);
            $this->fail('self escalation');
        } catch (ValidationException) {
        }
        // Through the real admin form:
        $this->actingAs($manager);
        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm(['role_ids' => [$super->id]])->call('save')->assertHasErrors(); // UI option filter + server-side AccountGuard
        $this->assertFalse($target->fresh()->isSuperAdmin());
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'X', 'email' => 'x@x.test', 'locale' => 'ar', 'role_ids' => [$super->id]])->call('create')->assertHasErrors();
        $this->assertDatabaseMissing('users', ['email' => 'x@x.test']);
    }

    public function test_cannot_grant_permissions_you_do_not_hold(): void
    {
        $limited = $this->userWithPermissions(['roles.view', 'roles.update', 'pages.view']);
        $role = Role::findByName('reports_viewer');
        $this->actingAs($limited);
        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm(['perm' => ['users' => ['users.delete']]])->call('save')->assertHasErrors();
        $this->assertFalse($role->fresh()->hasPermissionTo('users.delete'));
    }

    public function test_last_super_admin_cannot_be_disabled_or_deleted(): void
    {
        $only = $this->superAdmin();
        try {
            $only->update(['is_active' => false]);
            $this->fail('last super admin disabled');
        } catch (ValidationException) {
        }
        try {
            $only->delete();
            $this->fail('last super admin deleted');
        } catch (ValidationException) {
        }
        $this->assertTrue($only->fresh()->is_active);
        $this->assertNull($only->fresh()->deleted_at);

        $second = $this->superAdmin();
        $only->update(['is_active' => false]); // allowed now
        $this->assertFalse($only->fresh()->is_active);
        $this->expectException(ValidationException::class);
        $second->update(['is_active' => false]);
    }

    public function test_offering_with_registrations_cannot_be_deleted(): void
    {
        $p = $this->program();
        app(RegistrationService::class)->submit($p, $this->registrationPayload());
        $this->assertFalse($this->superAdmin()->can('delete', $p));
        $this->assertFalse($this->superAdmin()->can('forceDelete', $p));
    }

    public function test_exports_require_permission_are_audited_and_safe(): void
    {
        $p = $this->program();
        app(RegistrationService::class)->submit($p, $this->registrationPayload(['full_name' => '=HYPERLINK("x")']));
        $admin = $this->superAdmin();
        $res = $this->actingAs($admin)->get('/admin-export/registrations');
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, 'UTF-8 BOM for Arabic in Excel');
        $this->assertStringContainsString("'=HYPERLINK", $csv, 'formula injection neutralised');
        $this->assertDatabaseHas('audit_logs', ['action' => 'export.registrations', 'user_id' => $admin->id]);
    }

    public function test_svg_and_executable_uploads_are_rejected(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->expectException(\InvalidArgumentException::class);
        try {
            \App\Services\MediaLibrary::register('public', 'media/evil.svg');
        } finally {
            Storage::disk('public')->assertMissing('media/evil.svg');
        }
    }

    public function test_audit_log_never_stores_passwords(): void
    {
        $u = $this->superAdmin();
        $this->actingAs($u);
        $u->update(['password' => 'Another-secret-99']);
        $log = \App\Models\AuditLog::query()->where('action', 'user.updated')->latest('id')->first();
        $this->assertStringNotContainsString('Another-secret-99', json_encode($log->properties));
        $this->assertStringNotContainsString(\App\Models\User::find($u->id)->password, json_encode(\App\Models\AuditLog::all()->toArray()));
    }
}
