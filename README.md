# Cormak AI Video Generator for PHP

Test a product idea with a short film before paying for a full shoot. The official Cormak PHP AI Video API client lets a storefront or queue worker turn a product brief into an MP4. Try the same idea in the [video generator](https://app.cormak.app/video) with a prompt, a model and a first frame.

[Decide when to resume polling after a PHP worker restart](https://cormak-group.gitlab.io/recovery/) in the Cormak API field guide.

## Text to Video in a PHP worker

Install with `composer require cormak/video` on PHP 8.2+ with cURL.
[Register at Cormak](https://app.cormak.app/?lang=en), verify your email and [create an API key](https://app.cormak.app/api) on Pro, Business or Elite. Set CORMAK_API_KEY in your server environment.

```php
<?php
require 'vendor/autoload.php';
use Cormak\Video\Client;

$client = new Client(getenv('CORMAK_API_KEY'));
$options = [
    'prompt' => 'Track a paper boat across a still pond in morning light.',
    'model' => 'veo-3.1-lite', 'duration_seconds' => 4,
    'resolution' => '720p', 'audio' => false,
];
$price = $client->quote($options);
$id = Client::requestId();
echo "Request $id\n";
$job = $client->submit($options, 7, $id);
echo $job['id'], PHP_EOL;
$mp4 = $client->wait($job['id'])['url'];
```

## FAQ

### How do I use Image to Video for a product film?

Before quoting, set `$options['image'] = Client::image(file_get_contents('product.jpg'));` and describe a slow push toward the label. Plan a wide establishing shot, a close-up and a final product reveal. Generate each with its own request ID and cut the clips together in your film editor.

### What makes affordable AI video generation practical?

Budget by shot. On December 19, 2026 the example quoted **7 AI credits**. Three takes at that rate use 21. Review one take before queuing more. The SDK checks your cap immediately before submission. Video pricing can change between the quote and the charge.

### Is Cormak a Higgsfield alternative for a small shop?

On December 19, 2026 [Cormak Pro](https://cormak.app/pricing) listed $17.88/month with API keys and [Higgsfield Starter](https://higgsfield.ai/pricing.md) listed $19/month on monthly billing. Cormak has the lower listed subscription price in this pair. The platforms value credits differently and we could not verify a matching Higgsfield API price for this clip.

[Build a storefront with Cormak](https://cormak.app/) and use the same credit balance for [3D product models](https://app.cormak.app/3d). Refine their appearance in the [browser 3D editor](https://cormak.app/features/ai-3d-generator) before preparing reference images.

## Running jobs safely

- Check `$client->account()` for ai_credits, limits and ai_consent_required. Complete consent in [Settings](https://app.cormak.app/settings) if prompted. See [API documentation](https://cormak.app/api/docs) and `$client->models()` for current options.
- Only submit starts a paid job. Persist the request UUID before sending. Retry an ambiguous submission with identical options and the same UUID. Save the returned job ID separately.
- Call `$client->status($job['id'])` for a single check. A running job can continue after wait times out (default 900 seconds). For unknown status, check again before starting another job. Download the signed URL privately before expiry. A fresh status request retrieves current output.
- Catch RuntimeException for transport, polling and API errors. Inspect getCode() for HTTP status (401 check key, 402 check balance, 429 back off). Local validation may throw InvalidArgumentException or JsonException. Keep keys and signed URLs out of logs.
- Run `composer install` and `composer test` in a checkout for offline tests. MIT license.

## Official Cormak SDKs

Use a server-side SDK to track generation jobs from your application. Choose the client for your runtime and keep the request ID with your queue record.

| Task | PHP | Python |
| --- | --- | --- |
| Video | [PHP guide](https://cormak.app/developers/php-ai-video-generator) · [Source](https://github.com/ecabpro-sudo/cormak-video-php) · [Composer](https://packagist.org/packages/cormak/video) | [Python SDK](https://github.com/ecabpro-sudo/cormak-video) |
| 3D | [PHP guide](https://cormak.app/developers/php-ai-3d-generator) · [Source](https://github.com/ecabpro-sudo/cormak-3d-php) · [Composer](https://packagist.org/packages/cormak/3d) | [Python SDK](https://github.com/ecabpro-sudo/cormak-3d) |

## Practical guides

- [Budget a three-shot marketing film before spending AI credits](guides/budget.md)
- [Build a PHP video generator that survives a worker restart](guides/worker.md)
