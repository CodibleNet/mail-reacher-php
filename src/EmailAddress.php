<?php

namespace MailReacher;

class EmailAddress
{
    public function __construct(
        public readonly string $email,
        public readonly ?string $name = null,
    ) {}

    /**
     * @return array{email: string, name?: string}
     */
    public function toArray(): array
    {
        $payload = ['email' => $this->email];

        if ($this->name !== null && $this->name !== '') {
            $payload['name'] = $this->name;
        }

        return $payload;
    }
}
