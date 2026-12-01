<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registrations & beneficiaries module, inbound messages, interest forms
 * and operational records (backups).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('name_key', 191)->index(); // normalized name used for matching
            $table->string('phone', 20)->index();      // E.164-ish normalized: 9665XXXXXXXX
            $table->string('email')->nullable();
            $table->foreignId('neighborhood_id')->nullable()->constrained('neighborhoods')->nullOnDelete();
            $table->foreignId('age_group_id')->nullable()->constrained('age_groups')->nullOnDelete();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 20)->nullable()->index();
            $table->string('guardian_relation', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('anonymized_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            // Phone alone is NOT a unique identity (siblings share a guardian phone).
            $table->index(['phone', 'name_key']);
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->morphs('registrable'); // programs | events
            $table->foreignId('beneficiary_id')->constrained('beneficiaries')->restrictOnDelete();
            $table->foreignId('form_version_id')->nullable()->constrained('form_versions')->restrictOnDelete();
            $table->string('status', 20)->default('new')->index();
            $table->string('submitted_locale', 5)->default('ar');
            $table->text('internal_notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            // Non-null while the registration is "active"; prevents duplicate
            // active registrations of the same beneficiary for the same offering.
            $table->string('dedupe_key', 100)->nullable()->unique();
            $table->string('notification_status', 20)->default('pending'); // pending | sent | skipped | failed
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
            $table->index(['registrable_type', 'registrable_id', 'status']);
        });

        Schema::create('registration_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('form_field_id')->nullable()->constrained('form_fields')->nullOnDelete();
            $table->string('field_key', 60);
            $table->json('label_snapshot');
            $table->text('value')->nullable();
            $table->json('value_label_snapshot')->nullable();
            $table->timestamps();
            $table->unique(['registration_id', 'field_key']);
        });

        Schema::create('registration_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_id')->nullable()->constrained('beneficiaries')->cascadeOnDelete();
            $table->nullableMorphs('consentable'); // registration | contact message | interest
            $table->string('type', 20); // privacy | marketing | guardian
            $table->boolean('granted');
            $table->text('text_snapshot');
            $table->string('text_hash', 64);
            $table->string('locale', 5);
            $table->timestamp('granted_at');
            $table->timestamps();
            $table->index(['type', 'granted']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new')->index(); // new | in_progress | closed
            $table->text('internal_notes')->nullable();
            $table->string('locale', 5)->default('ar');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('interest_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index(); // volunteer | partnership
            $table->string('name');
            $table->string('organization')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->text('internal_notes')->nullable();
            $table->string('locale', 5)->default('ar');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('backup_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20); // running | succeeded | failed
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->boolean('encrypted')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['backup_runs', 'interest_submissions', 'contact_messages', 'consents', 'registration_status_changes', 'registration_answers', 'registrations', 'beneficiaries'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
