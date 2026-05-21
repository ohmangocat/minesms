<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Support;

class QiniuRequestSignature
{
    public function sign(string $url, string $method, string $body, string $contentType, string $accessKey, string $secretKey): string
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        $toSign = sprintf("%s %s%s\nHost: %s%s", strtoupper($method), $path, $query, $host, $port);
        if ($contentType !== '') {
            $toSign .= "\nContent-Type: {$contentType}";
        }
        $toSign .= "\n\n{$body}";

        $signature = hash_hmac('sha1', $toSign, $secretKey, true);

        return 'Qiniu ' . $accessKey . ':' . $this->base64UrlSafeEncode($signature);
    }

    private function base64UrlSafeEncode(string $data): string
    {
        return str_replace(['+', '/'], ['-', '_'], base64_encode($data));
    }
}
