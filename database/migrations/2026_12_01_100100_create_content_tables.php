<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Content module: hierarchical pages with ordered blocks, revisions,
 * navigation menus, news posts, governance documents and FAQs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('pages')->restrictOnDelete();
            $table->string('system_key', 40)->nullable()->unique(); // home, about, programs, events ...
            $table->string('slug', 150);
            $table->json('title');
            $table->json('excerpt')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 20)->default('draft')->index(); // draft | published | archived
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('en_enabled')->default(false);
            $table->boolean('show_in_sitemap')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['parent_id', 'slug']);
        });

        Schema::create('page_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('type', 40);
            $table->json('data')->nullable(); // block-type specific bilingual settings
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['page_id', 'sort']);
        });

        Schema::create('page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot');
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['page_id', 'created_at']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('location', 20)->index(); // header | footer
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->json('label');
            $table->string('link_type', 20)->default('page'); // page | url
            $table->foreignId('page_id')->nullable()->constrained('pages')->cascadeOnDelete();
            $table->string('url', 500)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['location', 'parent_id', 'sort']);
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->json('title');
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->json('seo_description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('en_enabled')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->json('description')->nullable();
            $table->string('doc_type', 40)->nullable(); // report, policy, minutes ...
            $table->unsignedSmallInteger('year')->nullable();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->boolean('en_enabled')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->json('question');
            $table->json('answer');
            $table->string('group', 50)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('en_enabled')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['is_visible', 'sort']);
        });
    }

    public function down(): void
    {
        foreach (['faqs', 'documents', 'posts', 'menu_items', 'page_revisions', 'page_blocks', 'pages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
