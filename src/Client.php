<?php
declare(strict_types=1);

namespace Cormak\Video;

use InvalidArgumentException;
use RuntimeException;

final class Client
{
    public function __construct(
        #[\SensitiveParameter] private readonly string $key,
        private readonly ?\Closure $transport = null
    ) {
        if (!preg_match('/^[!-~]+$/D', $key)) {
            throw new InvalidArgumentException('Invalid API key');
        }
    }

    private function call(string $path, ?array $body = null, bool $auth = true, int $timeout = 120): array
    {
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($auth) {
            $headers[] = 'Authorization: Bearer ' . $this->key;
        }
        if (isset($body['request_id'])) {
            $headers[] = 'Idempotency-Key: ' . $body['request_id'];
        }
        if ($this->transport) {
            [$status, $raw] = ($this->transport)($path, $body, $headers);
        } else {
            $ch = curl_init('https://api.cormak.app/v1/' . $path);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $timeout,
            ]);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
            }
            $raw = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($raw === false) {
                throw new RuntimeException('Transport failure ' . curl_errno($ch));
            }
        }
        $data = json_decode($raw, true);
        if ($status < 200 || $status >= 300 || !is_array($data) || isset($data['error'])) {
            $code = $data['error']['code'] ?? 'invalid_response';
            throw new RuntimeException(is_string($code) ? $code : 'API error', $status);
        }
        return $data;
    }

    public function account(): array
    {
        return $this->call('account');
    }

    public function models(): array
    {
        return $this->call('models', null, false);
    }

    public function quote(array $options): array
    {
        $quote = $this->call('quote', ['kind' => 'video'] + array_intersect_key(
            $options, array_flip(['model', 'duration_seconds', 'resolution', 'aspect_ratio', 'audio', 'prompt'])
        ), false);
        if (!is_numeric($quote['credits'] ?? null) || $quote['credits'] < 0) {
            throw new RuntimeException('Invalid quote');
        }
        return $quote;
    }

    public static function image(string $bytes): array
    {
        $mime = @getimagesizefromstring($bytes)['mime'] ?? '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException('Expected JPEG, PNG or WebP');
        }
        return ['mime_type' => $mime, 'data' => base64_encode($bytes)];
    }

    public static function requestId(): string
    {
        $hex = bin2hex(random_bytes(16));
        $hex[12] = '4';
        $hex[16] = dechex(8 + (hexdec($hex[16]) & 3));
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($hex, 4));
    }

    public function submit(array $options, int $maxCredits, string $requestId): array
    {
        if (!preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/iD', $requestId)) {
            throw new InvalidArgumentException('Expected UUID');
        }
        $price = $this->quote($options)['credits'];
        if ($price > $maxCredits) {
            throw new RuntimeException('Credit limit exceeded');
        }
        $job = $this->call('videos', ['request_id' => $requestId] + $options);
        if (empty($job['id'])) {
            throw new RuntimeException('Missing job ID');
        }
        return $job;
    }

    public function status(string $id, int $timeout = 30): array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $id) || $timeout < 1) {
            throw new InvalidArgumentException('Invalid job ID or timeout');
        }
        return $this->call('jobs/' . $id, null, true, $timeout);
    }

    public function wait(string $id, int $seconds = 900): array
    {
        $end = microtime(true) + $seconds;
        while (($left = $end - microtime(true)) > 0) {
            $job = $this->status($id, min(30, (int) ceil($left)));
            switch ($job['status'] ?? '') {
                case 'complete':
                    if (!str_starts_with($job['output']['url'] ?? '', 'https://')) {
                        throw new RuntimeException('Missing HTTPS result');
                    }
                    return $job['output'];
                case 'running':
                    sleep(min(5, (int) ceil($left)));
                    break;
                case 'failed':
                    throw new RuntimeException('Generation failed');
                default:
                    throw new RuntimeException('Unknown generation status');
            }
        }
        throw new RuntimeException('Polling timed out');
    }
}
