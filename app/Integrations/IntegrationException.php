<?php

namespace App\Integrations;

use RuntimeException;

class IntegrationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $statusCode = null,
        public readonly ?array $body = null,
    ) {
        parent::__construct($message);
    }

    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }

    /** No answer at all (timeout, refused, DNS) */
    public function isConnectionError(): bool
    {
        return $this->statusCode === null;
    }
}
