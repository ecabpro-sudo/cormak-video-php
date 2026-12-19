<?php
use Cormak\Video\Client;
require is_file(__DIR__.'/vendor/autoload.php') ? __DIR__.'/vendor/autoload.php' : dirname(__DIR__, 2).'/autoload.php';

function check(bool $ok): void {
    if (!$ok) throw new LogicException('Check failed');
}
function fails(Closure $fn, int $code = 0): void {
    try { $fn(); } catch (RuntimeException|InvalidArgumentException $e) {
        check($e->getCode() === $code);
        return;
    }
    throw new LogicException('Expected exception');
}
$id = Client::requestId();
$starts = 0;
$c = new Client('test', function ($path, $body, $headers) use ($id, &$starts) {
    check(in_array('Authorization: Bearer test', $headers) === ($path !== 'quote'));
    if ($path === 'videos') {
        ++$starts;
        check($body['request_id'] === $id && in_array("Idempotency-Key: $id", $headers));
        return [202, '{"id":"abc"}'];
    }
    return match ($path) {
        'quote' => [200, '{"credits":7}'],
        'jobs/abc' => [200, '{"status":"complete","output":{"url":"https://example.org/result"}}'],
        'jobs/bad' => [200, '{"status":"failed"}'],
        'account' => [401, '{"error":{"code":"invalid_key"}}'],
    };
});
fails(fn() => $c->submit([], 6, $id));
check($starts === 0);
check($c->submit([], 7, $id)['id'] === 'abc' && $starts === 1);
check($c->wait('abc')['url'] === 'https://example.org/result');
fails(fn() => $c->wait('bad'));
fails(fn() => $c->wait('abc', 0));
fails(fn() => $c->account(), 401);
fails(fn() => Client::image('invalid'));
fails(fn() => new Client("bad\nkey"));
fails(fn() => $c->status('..'));
echo "OK\n";
