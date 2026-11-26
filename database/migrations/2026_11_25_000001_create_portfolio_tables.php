<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('role')->default('user')->index());
        Schema::create('categories', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('slug')->unique();
            $table->text('description')->nullable(); $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title'); $table->string('slug')->unique(); $table->text('short_description');
            foreach (['description', 'challenges', 'solutions', 'features', 'results'] as $field) $table->longText($field)->nullable();
            $table->string('client_name')->nullable(); $table->json('technologies')->nullable();
            $table->string('project_url', 2048)->nullable(); $table->string('thumbnail')->nullable();
            $table->string('status')->default('draft')->index(); $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0); $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable(); $table->timestamp('published_at')->nullable();
            $table->timestamps(); $table->index(['status', 'sort_order']);
        });
        Schema::create('project_images', function (Blueprint $table) {
            $table->id(); $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('image_path'); $table->string('alt_text')->nullable();
            $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('services', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('icon')->default('bi-code-slash');
            $table->text('short_description'); $table->longText('description')->nullable();
            $table->boolean('is_active')->default(true)->index(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id(); $table->string('key')->unique(); $table->longText('value')->nullable(); $table->timestamps();
        });
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->index();
            $table->string('phone')->nullable(); $table->string('subject'); $table->text('message');
            $table->boolean('is_read')->default(false)->index(); $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'settings', 'services', 'project_images', 'projects', 'categories'] as $table) Schema::dropIfExists($table);
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
