<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core module: settings, media library, audit log, taxonomies (neighborhoods,
 * audiences, categories, age groups).
 *
 * Translatable text columns are JSON objects of the shape {"ar": "...", "en": "..."}.
 * This is a deliberate, documented use of JSON: it keeps each translatable
 * attribute next to its record while relations stay real foreign keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->index();
            $table->string('key', 100)->unique();
            $table->json('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 20); // public | private
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('title')->nullable();
            $table->json('description')->nullable();
            $table->json('alt')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['disk', 'mime_type']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->nullableMorphs('subject');
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        foreach (['neighborhoods', 'audiences', 'categories', 'age_groups'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->json('name');
                if ($name === 'neighborhoods') {
                    $table->json('area')->nullable(); // e.g. أبحر الشمالية / أبحر الجنوبية, managed by the association
                }
                if ($name === 'categories') {
                    $table->string('scope', 20)->default('program'); // program | post
                }
                $table->unsignedInteger('sort')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_demo')->default(false);
                $table->timestamps();
                $table->index(['is_active', 'sort']);
            });
        }

        Schema::create('system_heartbeats', function (Blueprint $table) {
            $table->string('name', 50)->primary();
            $table->timestamp('last_ran_at')->nullable();
            $table->json('meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_heartbeats');
        foreach (['age_groups', 'categories', 'audiences', 'neighborhoods'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('media');
        Schema::dropIfExists('settings');
    }
};
