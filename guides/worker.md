# Build a PHP video generator that survives a worker restart

A store queues a short clip for a new tea blend. The worker sends the request, then loses the connection before it gets a job ID. A normal queue retry can now buy the same clip twice. The fix starts before the HTTP request.

## Store two different identifiers

Install with `composer require cormak/video`. Use PHP 8.2+ with cURL. The [PHP setup guide](https://cormak.app/developers/php-ai-video-generator) covers access and pricing. Keep the key in CORMAK_API_KEY on the worker.

Create a row per intended take. Give it a unique key on product, shot and take number. Store the immutable prompt and model options, an approved credit cap and a UUID from Client::requestId(). Commit the row before dispatch. Claim the row atomically so two consumers cannot start it at once.

The first ID belongs to your request. The second is returned by the service and lets you check on the work. Keep both.

## Run one queue step

```php
<?php
use Cormak\Video\Client;

function advance(Client $api, array $row, callable $saveJob): array
{
    $id = $row['job_id'] ?? null;
    if ($id === null) {
        $job = $api->submit($row['options'], $row['cap'], $row['request_id']);
        $id = $job['id'];
        $saveJob($row['request_id'], $id);
    }
    return $api->status($id);
}
```

Pass a callback that writes the ID to durable storage before returning. On a running response, release the worker and schedule a status check. On complete, copy the MP4 from output.url to private storage before the link expires. Only mark the row delivered after verifying the stored file.

## Test the failure you expect

In staging, make the callback throw once after submission. Confirm the next attempt uses the original UUID and unchanged payload. If the result remains ambiguous, reconcile with account history before requesting a new take. A 401 needs a corrected key. A 429 needs a delayed retry. A failed job needs review, since repeating an invalid request will not fix its input.

The same pattern works for a new camera angle. Give the angle its own shot ID and preserve approved takes.
