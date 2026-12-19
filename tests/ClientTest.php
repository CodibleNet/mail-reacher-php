<?php

namespace MailReacher\Tests;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use MailReacher\Client;
use MailReacher\EmailAddress;
use MailReacher\Exception\ApiException;
use MailReacher\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class ClientTest extends TestCase
{
    public function test_it_sends_an_email_payload_to_the_mail_reacher_api(): void
    {
        $httpClient = new FakeHttpClient([
            new Response(201, [], json_encode([
                'data' => [
                    'id' => 123,
                    'status' => 'queued',
                    'to_email' => 'marie@example.com',
                ],
            ])),
        ]);

        $client = new Client(
            apiKey: 'mr_live_test',
            baseUrl: 'https://mail-reacher.test',
            httpClient: $httpClient,
            requestFactory: new HttpFactory(),
            streamFactory: new HttpFactory(),
        );

        $response = $client->emails()->send([
            'to' => new EmailAddress('marie@example.com', 'Marie'),
            'from' => new EmailAddress('noreply@example.com', 'Vinyls Collection'),
            'reply_to' => 'support@example.com',
            'subject' => 'Bienvenue',
            'html' => '<p>Bonjour Marie</p>',
            'text' => 'Bonjour Marie',
            'metadata' => ['source' => 'phpunit'],
        ]);

        self::assertSame(123, $response['data']['id']);

        $request = $httpClient->lastRequest();
        self::assertInstanceOf(RequestInterface::class, $request);
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://mail-reacher.test/api/emails/send', (string) $request->getUri());
        self::assertSame('Bearer mr_live_test', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));

        $payload = json_decode((string) $request->getBody(), true);
        self::assertEquals([
            'to' => [['email' => 'marie@example.com', 'name' => 'Marie']],
            'from_email' => 'noreply@example.com',
            'from_name' => 'Vinyls Collection',
            'reply_to' => 'support@example.com',
            'subject' => 'Bienvenue',
            'html' => '<p>Bonjour Marie</p>',
            'text' => 'Bonjour Marie',
            'metadata' => ['source' => 'phpunit'],
        ], $payload);
    }

    public function test_it_preserves_the_simulation_guard_and_returns_the_preview_status(): void
    {
        $httpClient = new FakeHttpClient([
            new Response(201, [], '{"data":{"status":"simulated"}}'),
        ]);
        $client = new Client(apiKey: 'example', httpClient: $httpClient);

        $response = $client->emails()->send([
            'expected_mode' => 'simulation',
            'to' => 'ada@example.com',
            'from_email' => 'hello@example.com',
            'subject' => 'Welcome to Sunday Post',
            'html' => '<h1>Welcome, Ada!</h1>',
        ]);

        $request = $httpClient->lastRequest();
        self::assertNotNull($request);
        $payload = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('simulation', $payload['expected_mode']);
        self::assertSame('simulated', $response['data']['status']);
    }

    public function test_it_reports_a_provider_conflict_without_retrying_a_live_send(): void
    {
        $httpClient = new FakeHttpClient([
            new Response(409, [], '{"error":"simulation_required"}'),
        ]);
        $client = new Client(apiKey: 'example', httpClient: $httpClient);

        try {
            $client->emails()->send([
                'expected_mode' => 'simulation',
                'to' => 'ada@example.com',
                'subject' => 'Welcome to Sunday Post',
                'html' => '<h1>Welcome, Ada!</h1>',
            ]);
            self::fail('Expected a simulation conflict.');
        } catch (ApiException $exception) {
            self::assertSame(409, $exception->statusCode());
            self::assertSame('simulation_required', $exception->payload()['error']);
        }
    }

    public function test_it_throws_api_exception_for_non_successful_responses(): void
    {
        $httpClient = new FakeHttpClient([
            new Response(422, [], json_encode([
                'message' => 'The to field is required.',
                'errors' => ['to' => ['The to field is required.']],
            ])),
        ]);

        $client = new Client(
            apiKey: 'mr_live_test',
            baseUrl: 'https://mail-reacher.test',
            httpClient: $httpClient,
            requestFactory: new HttpFactory(),
            streamFactory: new HttpFactory(),
        );

        try {
            $client->emails()->send(['subject' => 'Missing recipient', 'html' => '<p>Hello</p>']);
            self::fail('Expected API exception was not thrown.');
        } catch (ApiException $exception) {
            self::assertSame(422, $exception->statusCode());
            self::assertSame(['to' => ['The to field is required.']], $exception->errors());
            self::assertSame('The to field is required.', $exception->getMessage());
        }
    }
}
