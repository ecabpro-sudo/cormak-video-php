# Budget a three-shot marketing film before spending AI credits

For a shop testing demand, a useful first question is how many attempts fit within the campaign budget. Work backwards from the edit. A twelve-second film might need only three distinct shots.

| Seconds | Camera direction | Reject the take if |
| --- | --- | --- |
| 0–4 | Wide shot of a tea tray by a window | The cup leaves the frame |
| 4–8 | Slow push toward steam above the cup | The handle changes shape |
| 8–12 | Static pack shot with room for a title | The label becomes unreadable |

Keep prices and the final call to action in the edit. Changing a price then costs no new generation. Use a reference photo for the final shot if packaging consistency matters.

## Quote without submitting

After installing [cormak/video](https://packagist.org/packages/cormak/video), save this as budget.php in the Composer project root. Set CORMAK_API_KEY in your environment. This script only requests a quote.

```php
<?php
require 'vendor/autoload.php';
use Cormak\Video\Client;

$client = new Client(getenv('CORMAK_API_KEY'));
$options = [
    'model' => 'veo-3.1-lite', 'resolution' => '720p',
    'duration_seconds' => 4, 'audio' => false,
    'prompt' => 'Wide shot of a tea tray by a window.',
];
$q = $client->quote($options);
if ($q['currency'] !== 'ai_credits' || $q['credits'] <= 0) {
    throw new RuntimeException('Check the pricing unit');
}
$attempts = (int) floor(35 / $q['credits']);
echo "Total attempts: $attempts", PHP_EOL;
echo "Spare takes: ", max(0, $attempts - 3), PHP_EOL;
```

At 7 AI credits per take, 35 buys five attempts with identical settings. If the estimate drops below three attempts, shorten the concept before generating. A single strong close-up can work with a still pack shot and a title card.

## Protect the remaining budget

Quote each changed configuration again. A client-side video cap checks the current quote but cannot freeze a price. Reserve the estimated spend in one database transaction before dispatching concurrent workers. Reconcile actual charges when each job finishes. Keep an uncertain charge reserved while you check its status.

Compare drafts by cost per approved second. Five attempts at seven credits for twelve approved seconds cost about 2.92 credits per usable second. That number includes rejected takes and is more useful for planning the next campaign than the price of one perfect generation.
