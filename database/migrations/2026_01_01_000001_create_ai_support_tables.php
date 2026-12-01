<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;
use MaheshKerai\SupportAssistant\Models\BaseModel;

return new class extends Migration {
    public function getConnection(): ?string
    {
        return BaseModel::configuredConnectionName();
    }

    private function schema(): Builder
    {
        $connection = $this->getConnection();

        return $connection !== null ? Schema::connection($connection) : Schema::getFacadeRoot();
    }

    public function up(): void
    {
        $schema = $this->schema();

        $schema->create('ai_support_products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('docs_sitemap_url', 2048)->nullable();
            $table->string('docs_base_url', 2048)->nullable();
            $table->string('docs_version')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_sync_error')->nullable();
            $table->timestamps();
        });

        $schema->create('ai_support_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('ai_support_products')->cascadeOnDelete();
            $table->string('title');
            $table->string('url', 2048);
            $table->char('url_hash', 64);
            $table->longText('content');
            $table->char('content_hash', 64);
            $table->timestamps();
            $table->unique(['product_id', 'url_hash']);
            $table->index(['product_id', 'content_hash']);
        });

        $schema->create('ai_support_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('product_slug')->index();
            $table->string('conversation_uuid', 64)->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('status')->default('open');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        $schema->create('ai_support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_support_conversations')->cascadeOnDelete();
            $table->string('role', 20);
            $table->longText('content');
            $table->json('sources')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamps();
        });

        $schema->create('ai_support_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $schema = $this->schema();

        $schema->dropIfExists('ai_support_messages');
        $schema->dropIfExists('ai_support_conversations');
        $schema->dropIfExists('ai_support_documents');
        $schema->dropIfExists('ai_support_products');
        $schema->dropIfExists('ai_support_settings');
    }
};
