# Mail-Reacher PHP SDK

Preview a transactional email from a PHP script, then send through your own provider with the same API. The official [Mail-Reacher](https://mail-reacher.com/) SDK works with plain PHP, Symfony and Laravel.

[Try a simulation](https://mail-reacher.com/register?intent=simulation&utm_source=partner&utm_medium=referral&utm_campaign=php_sdk_readme) · [API quickstart](https://mail-reacher.com/docs#quickstart) · [Packagist](https://packagist.org/packages/codiblenet/mail-reacher-php)

## Preview an email without delivering it

Install the SDK with Composer. It requires PHP 8.1 or later. Use a [supported PHP release](https://www.php.net/supported-versions.php) with the latest security patches.

```bash
composer require codiblenet/mail-reacher-php
```

In your Mail-Reacher project, choose an active environment **without an assigned provider**. Create a key with the `emails:send` permission and set it as `MAILREACHER_API_KEY` in your process environment. Keep the key out of source control.

Save this as `preview.php` next to `composer.json` and run `php preview.php`.

```php
<?php

use MailReacher\Client;
use MailReacher\EmailAddress;

require __DIR__.'/vendor/autoload.php';

$apiKey = getenv('MAILREACHER_API_KEY') ?: throw new RuntimeException('Set MAILREACHER_API_KEY.');
$client = new Client(apiKey: $apiKey);

$response = $client->emails()->send([
    'expected_mode' => 'simulation',
    'to' => new EmailAddress('ada@example.com', 'Ada'),
    'from' => new EmailAddress('hello@example.com', 'Sunday Post'),
    'subject' => 'Welcome to Sunday Post',
    'html' => '<h1>Welcome, Ada!</h1><p>Your first issue arrives on Sunday.</p>',
]);

echo $response['data']['status'], PHP_EOL;
```

The script prints `simulated`. Open **Email previews** in the project and select **Welcome to Sunday Post** to inspect the rendered HTML. A simulation contacts no recipient and uses no sending quota.

## Switch to live delivery

The assigned provider determines delivery mode. A key prefix or an environment named “Test” cannot guarantee a simulation. The example sets `expected_mode` to `simulation` so the API rejects the request with HTTP 409 (`simulation_required`) if a provider is assigned.

For live delivery, [connect a provider](https://mail-reacher.com/docs#providers) to a separate environment. Use its key, an authorized sender and a recipient address you control. Remove `expected_mode` only when you intend to deliver the message.

## Handle errors

For non-2xx responses the SDK throws `MailReacher\Exception\ApiException`. Read `statusCode()` for the HTTP status, `payload()` for the API response and `errors()` for field validation errors. Avoid logging private message content or keys.

## Laravel

If you use Laravel Mailables or notifications, the [Mail-Reacher Laravel transport](https://github.com/CodibleNet/laravel-mail-reacher) integrates with `Mail::to(...)`.

## Contributing

Run the following from a clone of this repository. The tests use a fake HTTP client.

```bash
composer install
composer audit
composer test
```

[Report an issue](https://github.com/CodibleNet/mail-reacher-php/issues) with your PHP and SDK versions and a redacted example.

Released under the MIT license.
