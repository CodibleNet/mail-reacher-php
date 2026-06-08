<?php

namespace MailReacher;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use MailReacher\Resource\EmailsResource;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

class Client
{
    private ClientInterface $httpClient;

    private RequestFactoryInterface $requestFactory;

    private StreamFactoryInterface $streamFactory;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = 'https://mail-reacher.com',
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $factory = new HttpFactory();
        $this->httpClient = $httpClient ?? new GuzzleClient();
        $this->requestFactory = $requestFactory ?? $factory;
        $this->streamFactory = $streamFactory ?? $factory;
    }

    public function emails(): EmailsResource
    {
        return new EmailsResource(
            $this->apiKey,
            rtrim($this->baseUrl, '/'),
            $this->httpClient,
            $this->requestFactory,
            $this->streamFactory,
        );
    }
}
