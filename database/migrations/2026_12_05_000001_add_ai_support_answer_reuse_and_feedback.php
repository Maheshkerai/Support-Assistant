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

        $schema->table('ai_support_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('answer_id')->nullable()->index();
        });

        // Index over existing assistant messages that may be served again. The answer text stays in ai_support_messages.
        $schema->create('ai_support_answers', function (Blueprint $table) {
            $table->id();
            $table->char('scope_hash', 64);
            $table->string('product_slug');
            $table->string('tenant_key', 64);
            $table->foreignId('answer_message_id')->constrained('ai_support_messages')->cascadeOnDelete();
            $table->unsignedBigInteger('question_message_id');
            $table->char('question_hash', 64);
            $table->char('answer_hash', 64);
            $table->json('profile');
            $table->json('documents');
            $table->unsignedBigInteger('corpus_max_document_id');
            $table->string('docs_version')->nullable();
            $table->unsignedInteger('likes')->default(0);
            $table->unsignedInteger('dislikes')->default(0);
            $table->unsignedInteger('reuse_count')->default(0);
            $table->timestamp('last_reused_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['scope_hash', 'question_hash']);
        });

        $schema->create('ai_support_answer_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_id')->constrained('ai_support_answers')->cascadeOnDelete();
            $table->char('scope_hash', 64);
            $table->string('term', 64);
            $table->index(['scope_hash', 'term']);
        });

        $schema->create('ai_support_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_support_conversations')->cascadeOnDelete();
            $table->foreignId('message_id')->constrained('ai_support_messages')->cascadeOnDelete();
            $table->unsignedBigInteger('question_message_id')->nullable();
            // No foreign key: a rating outlives the reusable answer it was given on.
            $table->unsignedBigInteger('answer_id')->nullable();
            $table->char('actor_hash', 64);
            $table->tinyInteger('rating');
            $table->timestamps();
            $table->unique(['message_id', 'actor_hash']);
            $table->index(['answer_id', 'actor_hash']);
        });
    }

    public function down(): void
    {
        $schema = $this->schema();

        $schema->dropIfExists('ai_support_feedback');
        $schema->dropIfExists('ai_support_answer_terms');
        $schema->dropIfExists('ai_support_answers');
        $schema->table('ai_support_messages', function (Blueprint $table) {
            $table->dropIndex(['answer_id']);
            $table->dropColumn('answer_id');
        });
    }
};
