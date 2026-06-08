<?php

namespace MailReacher\Exception;

use RuntimeException;
use Throwable;

class ApiException extends RuntimeException
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, list<string>> $errors
     */
    public function __construct(
        private readonly int $statusCode,
        private readonly array $payload = [],
        private readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($payload['message'] ?? 'Mail Reacher API request failed.', $statusCode, $previous);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->payload;
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
