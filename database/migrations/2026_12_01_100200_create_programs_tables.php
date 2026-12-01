<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Programs & events module, plus versioned registration forms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('form_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(false);
            $table->timestamp('locked_at')->nullable(); // set once a submission references it
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['form_id', 'version']);
        });

        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_version_id')->constrained('form_versions')->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('type', 20); // text, email, phone, select, multiselect, checkbox
            $table->json('label');
            $table->json('help')->nullable();
            $table->json('options')->nullable(); // [{value, label:{ar,en}}]
            $table->json('validation_message')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['form_version_id', 'key']);
        });

        $offering = function (Blueprint $table, bool $isEvent) {
            $table->id();
            if ($isEvent) {
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            } else {
                $table->string('kind', 20)->default('program'); // service | program
            }
            $table->string('slug', 150)->unique();
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->json('conditions')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->json('location_name')->nullable();
            $table->string('location_url', 500)->nullable();
            if ($isEvent) {
                $table->dateTime('starts_at')->index();
                $table->dateTime('ends_at')->nullable();
            } else {
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
            }
            $table->json('schedule_text')->nullable();
            $table->unsignedInteger('capacity')->nullable(); // null = unlimited
            $table->string('registration_mode', 20)->default('disabled'); // disabled | open | closed
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->boolean('waitlist_enabled')->default(true);
            $table->boolean('requires_guardian')->default(false);
            $table->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
            $table->json('seo_description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->boolean('en_enabled')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        };

        Schema::create('programs', fn (Blueprint $t) => $offering($t, false));
        Schema::create('events', fn (Blueprint $t) => $offering($t, true));

        foreach (['program', 'event'] as $owner) {
            Schema::create("{$owner}_audience", function (Blueprint $table) use ($owner) {
                $table->foreignId("{$owner}_id")->constrained("{$owner}s")->cascadeOnDelete();
                $table->foreignId('audience_id')->constrained('audiences')->cascadeOnDelete();
                $table->primary(["{$owner}_id", 'audience_id']);
            });
            Schema::create("{$owner}_neighborhood", function (Blueprint $table) use ($owner) {
                $table->foreignId("{$owner}_id")->constrained("{$owner}s")->cascadeOnDelete();
                $table->foreignId('neighborhood_id')->constrained('neighborhoods')->cascadeOnDelete();
                $table->primary(["{$owner}_id", 'neighborhood_id']);
            });
            // Staff assigned to manage a specific program / event (scoped access).
            Schema::create("{$owner}_user", function (Blueprint $table) use ($owner) {
                $table->foreignId("{$owner}_id")->constrained("{$owner}s")->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->primary(["{$owner}_id", 'user_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['event', 'program'] as $o) {
            Schema::dropIfExists("{$o}_user");
            Schema::dropIfExists("{$o}_neighborhood");
            Schema::dropIfExists("{$o}_audience");
        }
        Schema::dropIfExists('events');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('form_versions');
        Schema::dropIfExists('forms');
    }
};
