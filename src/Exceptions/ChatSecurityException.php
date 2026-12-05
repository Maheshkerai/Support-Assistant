<?php

namespace MaheshKerai\SupportAssistant\Exceptions;

use RuntimeException;

class ChatSecurityException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 403,
        public readonly string $errorCode = 'security_error',
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
