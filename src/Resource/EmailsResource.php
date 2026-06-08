<?php

namespace MailReacher\Resource;

use MailReacher\EmailAddress;
use MailReacher\Exception\ApiException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

class EmailsResource
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function send(array $payload): array
    {
        $payload = $this->normalizePayload($payload);
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        $request = $this->requestFactory
            ->createRequest('POST', $this->baseUrl.'/api/emails/send')
            ->withHeader('Authorization', 'Bearer '.$this->apiKey)
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streamFactory->createStream($body));

        $response = $this->httpClient->sendRequest($request);
        $contents = (string) $response->getBody();
        $decoded = $contents !== '' ? json_decode($contents, true) : [];
        $decoded = is_array($decoded) ? $decoded : [];

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new ApiException(
                $response->getStatusCode(),
                $decoded,
                is_array($decoded['errors'] ?? null) ? $decoded['errors'] : [],
            );
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(array $payload): array
    {
        if (array_key_exists('to', $payload)) {
            $payload['to'] = $this->normalizeRecipients($payload['to']);
        }

        if (($payload['from'] ?? null) instanceof EmailAddress) {
            /** @var EmailAddress $from */
            $from = $payload['from'];
            $payload['from_email'] = $from->email;
            if ($from->name !== null && $from->name !== '') {
                $payload['from_name'] = $from->name;
            }
            unset($payload['from']);
        }

        return array_filter($payload, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param mixed $recipients
     * @return mixed
     */
    private function normalizeRecipients(mixed $recipients): mixed
    {
        if ($recipients instanceof EmailAddress) {
            return [$recipients->toArray()];
        }

        if (is_array($recipients)) {
            return array_map(function (mixed $recipient): mixed {
                if ($recipient instanceof EmailAddress) {
                    return $recipient->toArray();
                }

                return $recipient;
            }, $recipients);
        }

        return $recipients;
    }
}
