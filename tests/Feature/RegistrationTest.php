<?php

namespace Tests\Feature;

use App\Enums\RegistrationMode;
use App\Enums\RegistrationStatus;
use App\Filament\Resources\Forms\FormVersioning;
use App\Models\Beneficiary;
use App\Models\Form;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function formWithFields(): Form
    {
        $form = Form::query()->create(['name' => 'T']);
        FormVersioning::save($form, [
            ['key' => 'grade', 'type' => 'select', 'is_required' => true, 'label' => ['ar' => 'الصف', 'en' => 'Grade'], 'options' => [['value' => 'a', 'label' => ['ar' => 'أول', 'en' => 'First']]]],
            ['key' => 'notes', 'type' => 'text', 'is_required' => false, 'label' => ['ar' => 'ملاحظات', 'en' => 'Notes']],
        ]);

        return $form;
    }

    public function test_submission_is_received_not_accepted_and_stores_answers_consents_and_version(): void
    {
        $form = $this->formWithFields();
        $p = $this->program(['form_id' => $form->id]);

        $res = $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['answers' => ['grade' => 'a', 'notes' => 'لا شيء'], 'marketing_consent' => '1']));
        $res->assertRedirect('/ar/registration/received');

        $r = Registration::query()->with(['answers', 'consents', 'statusChanges'])->sole();
        $this->assertSame(RegistrationStatus::New, $r->status, 'received only');
        $this->assertNull($r->decided_at);
        $this->assertSame($form->currentVersion->id, $r->form_version_id);
        $this->assertNotNull($r->formVersion->locked_at, 'used version gets locked');
        $this->assertSame('أول', $r->answers->firstWhere('field_key', 'grade')->displayValue('ar'));
        $this->assertEqualsCanonicalizing(['privacy', 'marketing'], $r->consents->pluck('type')->all());
        $this->assertTrue($r->consents->firstWhere('type', 'marketing')->granted);
        $this->assertNotEmpty($r->consents->firstWhere('type', 'privacy')->text_snapshot);
        $this->assertSame('966551234567', $r->beneficiary->phone, 'phone normalized');
        $this->assertCount(1, $r->statusChanges);

        $this->followRedirects($res)->assertSee($r->reference)->assertSee('استلام الطلب لا يعني قبول التسجيل');
        // Reference page is session-bound: no personal data via the reference alone.
        $this->flushSession();
        $this->get('/ar/registration/received?reference=' . $r->reference)->assertRedirect('/ar')->assertDontSee('سارة');
    }

    public function test_editing_a_used_form_creates_new_version_and_keeps_old_answer_meaning(): void
    {
        $form = $this->formWithFields();
        $p = $this->program(['form_id' => $form->id]);
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['answers' => ['grade' => 'a']]));
        $old = Registration::query()->sole();

        $state = FormVersioning::fieldsState($form);
        $state[0]['label'] = ['ar' => 'المرحلة الدراسية', 'en' => 'Stage'];
        $state[0]['options'] = [['value' => 'b', 'label' => ['ar' => 'ثاني', 'en' => 'Second']]];
        $v2 = FormVersioning::save($form, $state);

        $this->assertSame(2, $v2->version);
        $this->assertNotSame($old->form_version_id, $v2->id);
        $answer = $old->answers()->first();
        $this->assertSame('الصف', $answer->label('ar'), 'label snapshot preserved');
        $this->assertSame('أول', $answer->displayValue('ar'), 'option label snapshot preserved');
    }

    public function test_duplicate_blocked_but_siblings_with_same_guardian_phone_allowed(): void
    {
        $p = $this->program(['requires_guardian' => true]);
        $g = ['guardian_name' => 'محمد علي', 'guardian_phone' => '0551112222', 'guardian_relation' => 'الأب', 'guardian_consent' => '1', 'phone' => '0551112222'];

        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload($g + ['full_name' => 'علي محمد']))->assertRedirect('/ar/registration/received');
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload($g + ['full_name' => 'ليان محمد']))->assertRedirect('/ar/registration/received');
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload($g + ['full_name' => 'علي  محمد', 'phone' => '+966 55 111 2222']))->assertSessionHasErrors('full_name');

        $this->assertSame(2, Registration::query()->count());
        $this->assertSame(2, Beneficiary::query()->count(), 'siblings are distinct beneficiaries');
        $this->assertSame(2, \App\Models\Consent::query()->where('type', 'guardian')->count());
    }

    public function test_guardian_fields_required_when_targeting_children(): void
    {
        $p = $this->program(['requires_guardian' => true]);
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload())
            ->assertSessionHasErrors(['guardian_name', 'guardian_phone', 'guardian_consent']);
        $this->assertSame(0, Registration::query()->count());
    }

    public function test_registration_closed_or_disabled_is_rejected_and_button_hidden(): void
    {
        $p = $this->program(['registration_mode' => RegistrationMode::Closed]);
        $this->get("/ar/programs/{$p->slug}")->assertOk()->assertDontSee('id="register"', false)->assertSee('التسجيل مغلق');
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload())->assertSessionHasErrors('registration');

        $d = $this->program(['registration_mode' => RegistrationMode::Disabled]);
        $this->get("/ar/programs/{$d->slug}")->assertDontSee('سجّل الآن');
        $this->assertSame(0, Registration::query()->count());
    }

    public function test_spam_honeypot_and_too_fast_submissions_are_rejected(): void
    {
        $p = $this->program();
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['website' => 'http://spam']))->assertSessionHasErrors('form');
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['form_ts' => 'tampered']))->assertSessionHasErrors('form');
        $this->assertSame(0, Registration::query()->count());
    }

    public function test_public_form_rate_limit(): void
    {
        $p = $this->program();
        for ($i = 0; $i < 5; $i++) {
            $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['full_name' => 'شخص رقم ' . $i, 'phone' => '05500000' . sprintf('%02d', $i)]));
        }
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['full_name' => 'شخص زائد']))->assertStatus(429);
    }

    public function test_mail_failure_keeps_request_and_does_not_accept_it(): void
    {
        config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);
        $p = $this->program();
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['email' => 'person@example.com']))->assertRedirect('/ar/registration/received');

        $r = Registration::query()->sole();
        $this->assertSame(RegistrationStatus::New, $r->status);
        $this->assertSame('failed', $r->notification_status);
    }

    public function test_mail_not_configured_is_reported_not_claimed(): void
    {
        config(['mail.default' => 'log']);
        $p = $this->program();
        $this->post("/ar/programs/{$p->slug}/register", $this->registrationPayload(['email' => 'person@example.com']));
        $this->assertSame('skipped', Registration::query()->sole()->notification_status);
    }

    public function test_capacity_counts_only_accepted_and_blocks_over_acceptance(): void
    {
        $p = $this->program(['capacity' => 1]);
        $svc = app(RegistrationService::class);
        $a = $svc->submit($p, $this->registrationPayload(['full_name' => 'الأول']));
        $b = $svc->submit($p, $this->registrationPayload(['full_name' => 'الثاني', 'phone' => '0559999999']));
        $this->assertSame('open', $p->fresh()->registrationState(), 'pending requests do not consume seats');

        $svc->changeStatus($a, RegistrationStatus::Accepted, $this->superAdmin());
        $this->assertSame('waitlist', $p->fresh()->registrationState());
        $this->expectException(\App\Exceptions\CapacityExceededException::class);
        $svc->changeStatus($b, RegistrationStatus::Accepted, $this->superAdmin());
    }

    public function test_invalid_status_transition_is_refused_and_history_recorded(): void
    {
        $p = $this->program();
        $svc = app(RegistrationService::class);
        $r = $svc->submit($p, $this->registrationPayload());
        $admin = $this->superAdmin();
        $svc->changeStatus($r, RegistrationStatus::UnderReview, $admin, 'checking');
        $svc->changeStatus($r, RegistrationStatus::Rejected, $admin);
        $this->assertSame(3, $r->statusChanges()->count());
        $this->assertNull($r->fresh()->dedupe_key, 'rejected frees the duplicate slot');

        $this->expectException(\DomainException::class);
        $svc->changeStatus($r->fresh(), RegistrationStatus::Accepted, $admin);
    }
}
