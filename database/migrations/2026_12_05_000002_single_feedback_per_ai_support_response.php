<?php

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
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

    private function database(): ConnectionInterface
    {
        return DB::connection($this->getConnection());
    }

    public function up(): void
    {
        $schema = $this->schema();

        // All chats share one conversation, so an answer has to name its question explicitly.
        $schema->table('ai_support_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('question_message_id')->nullable();
        });

        $this->removeSupersededRatings();

        // Add the new unique index before dropping the old one: the message_id foreign key needs an index.
        $schema->table('ai_support_feedback', function (Blueprint $table) {
            $table->unique('message_id');
        });
        $schema->table('ai_support_feedback', function (Blueprint $table) {
            $table->dropUnique(['message_id', 'actor_hash']);
        });

        $this->recountAnswerRatings();
    }

    public function down(): void
    {
        $schema = $this->schema();

        $schema->table('ai_support_feedback', function (Blueprint $table) {
            $table->unique(['message_id', 'actor_hash']);
        });
        $schema->table('ai_support_feedback', function (Blueprint $table) {
            $table->dropUnique(['message_id']);
        });
        $schema->table('ai_support_messages', function (Blueprint $table) {
            $table->dropColumn('question_message_id');
        });
    }

    /**
     * Only the newest rating of a response stays.
     */
    private function removeSupersededRatings(): void
    {
        $database = $this->database();
        $duplicated = $database->table('ai_support_feedback')
            ->select('message_id')
            ->groupBy('message_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('message_id');

        foreach ($duplicated as $messageId) {
            $newest = $database->table('ai_support_feedback')
                ->where('message_id', $messageId)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->value('id');

            $database->table('ai_support_feedback')
                ->where('message_id', $messageId)
                ->where('id', '!=', $newest)
                ->delete();
        }
    }

    /**
     * likes / dislikes now describe one effective status (1 and 0, 0 and 1, or none), not a head count.
     */
    private function recountAnswerRatings(): void
    {
        $database = $this->database();
        $database->table('ai_support_answers')->update(['likes' => 0, 'dislikes' => 0]);

        $rated = $database->table('ai_support_feedback')->whereNotNull('answer_id')->distinct()->pluck('answer_id');

        foreach ($rated as $answerId) {
            $rating = (int) $database->table('ai_support_feedback')
                ->where('answer_id', $answerId)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->value('rating');

            $database->table('ai_support_answers')->where('id', $answerId)->update([
                'likes' => $rating > 0 ? 1 : 0,
                'dislikes' => $rating < 0 ? 1 : 0,
            ]);
        }
    }
};
