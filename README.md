# Mail Reacher PHP SDK

PHP SDK for the Mail Reacher API.

## Installation

```bash
composer require codiblenet/mail-reacher-php
```

## Usage

```php
use MailReacher\Client;
use MailReacher\EmailAddress;

$client = new Client(apiKey: $_ENV['MAILREACHER_API_KEY']);

$response = $client->emails()->send([
    'to' => new EmailAddress('marie@example.com', 'Marie'),
    'from' => new EmailAddress('noreply@your-domain.com', 'Your App'),
    'subject' => 'Bienvenue',
    'html' => '<p>Bonjour Marie</p>',
    'text' => 'Bonjour Marie',
    'metadata' => ['source' => 'app'],
]);
```

## Testing

```bash
composer test
```
