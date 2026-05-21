<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Support;

class TencentCloudSignature
{
    public function sign(string $host, string $action, string $version, array $payload, string $secretId, string $secretKey, int $timestamp): array
    {
        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Host' => $host,
            'X-TC-Action' => $action,
            'X-TC-Timestamp' => (string) $timestamp,
            'X-TC-Version' => $version,
        ];

        $canonicalHeaders = "content-type:application/json; charset=utf-8\nhost:{$host}\n";
        $signedHeaders = 'content-type;host';
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $hashedPayload = hash('sha256', $payloadJson);
        $canonicalRequest = "POST\n/\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$hashedPayload}";

        $date = gmdate('Y-m-d', $timestamp);
        $credentialScope = "{$date}/sms/tc3_request";
        $stringToSign = "TC3-HMAC-SHA256\n{$timestamp}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);

        $secretDate = hash_hmac('sha256', $date, 'TC3' . $secretKey, true);
        $secretService = hash_hmac('sha256', 'sms', $secretDate, true);
        $secretSigning = hash_hmac('sha256', 'tc3_request', $secretService, true);
        $signature = hash_hmac('sha256', $stringToSign, $secretSigning);

        $headers['Authorization'] = sprintf(
            'TC3-HMAC-SHA256 Credential=%s/%s, SignedHeaders=%s, Signature=%s',
            $secretId,
            $credentialScope,
            $signedHeaders,
            $signature
        );

        return [$headers, $payloadJson];
    }
}
