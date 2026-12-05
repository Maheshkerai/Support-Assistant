<?php

namespace MaheshKerai\SupportAssistant\Services;

use MaheshKerai\SupportAssistant\Models\Answer;
use MaheshKerai\SupportAssistant\Models\Feedback;
use MaheshKerai\SupportAssistant\Models\Message;

class FeedbackService
{
    /**
     * Identifier of whoever last set a rating. Informational only: ratings are not kept per person.
     */
    public function actorHash(?string $tenantKey, int|string|null $userId, ?string $sessionHash): string
    {
        return hash('sha256', $userId !== null ? 'u|' . $tenantKey . '|' . $userId : 's|' . $sessionHash);
    }

    /**
     * Set, change, or withdraw (null) the single rating of an assistant response. The latest action wins.
     */
    public function record(Message $message, ?int $rating, string $actorHash): void
    {
        $message->getConnection()->transaction(function () use ($message, $rating, $actorHash): void {
            if ($rating === null) {
                Feedback::query()->where('message_id', $message->id)->delete();
            } else {
                Feedback::query()->updateOrCreate(['message_id' => $message->id], [
                    'conversation_id' => $message->conversation_id,
                    'question_message_id' => $message->question_message_id
                        ?? Answer::query()->whereKey($message->answer_id)->value('question_message_id'),
                    'answer_id' => $message->answer_id,
                    'actor_hash' => $actorHash,
                    'rating' => $rating,
                ]);
            }

            // Answer matching reads the status from the stored answer itself.
            Answer::query()->where('answer_message_id', $message->id)->update([
                'likes' => $rating === Feedback::LIKE ? 1 : 0,
                'dislikes' => $rating === Feedback::DISLIKE ? 1 : 0,
            ]);
        });
    }
}
